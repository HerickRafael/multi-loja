<?php

namespace App\Services\Scraping;

use App\Models\Category;
use App\Models\InventorySnapshot;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductPrice;
use App\Models\ProductVariation;
use App\Models\ScrapingJob;
use App\Models\Supplier;
use App\Services\Inventory\PriorityScoreEngine;
use App\Services\Scraping\ResilientHttpClient;
use App\Services\Supplier\SupplierAdapterManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Orquestrador do ciclo completo de scraping:
 *
 * 1. Descoberta (sitemap / categorias) → fila de URLs
 * 2. Crawling (HTTP GET) → HTML bruto
 * 3. Extração (DOM parsing) → dados estruturados
 * 4. Persistência → banco normalizado
 * 5. Detecção de drift (content hash + version)
 */
class ScrapingOrchestrator
{
    public function __construct(
        private readonly SupplierAdapterManager $adapters,
        private readonly ?ResilientHttpClient $httpClient = null,
    ) {}

    // ─── Fase 1: Descoberta ──────────────────────────────────────

    /**
     * Descobre URLs de produtos e categorias, criando scraping jobs pendentes.
     */
    public function discover(string $supplierSlug): array
    {
        $adapter  = $this->adapters->adapter($supplierSlug);
        $supplier = Supplier::where('slug', $supplierSlug)->firstOrFail();

        $stats = ['categories' => 0, 'products' => 0];

        // Categorias via sitemap
        $categories = $adapter->discoverCategories();
        foreach ($categories as $cat) {
            ScrapingJob::firstOrCreate(
                ['supplier_id' => $supplier->id, 'url' => $cat['url']],
                ['page_type' => 'category', 'status' => 'pending'],
            );
            $stats['categories']++;
        }

        // Produtos via sitemap
        $products = $adapter->discoverProducts();
        foreach ($products as $prod) {
            ScrapingJob::firstOrCreate(
                ['supplier_id' => $supplier->id, 'url' => $prod['url']],
                ['page_type' => 'product', 'status' => 'pending'],
            );
            $stats['products']++;
        }

        Log::info("[Scraping] Discovery complete for {$supplierSlug}", $stats);

        return $stats;
    }

    // ─── Fase 2+3+4: Processar um job ──────────────────────────

    /**
     * Processa um ScrapingJob individual: faz crawl, extrai e persiste.
     */
    public function processJob(ScrapingJob $job): void
    {
        $supplier = $job->supplier;
        $adapter  = $this->adapters->adapter($supplier->slug);

        $job->markProcessing();

        try {
            $fetchResult = $this->fetchPage($job->url, $supplier->slug);
            $html = $fetchResult['html'];
            $effectiveUrl = $fetchResult['effective_url'];

            if ($job->page_type === 'product' && $this->isUnsupportedRedirectTarget($effectiveUrl)) {
                $this->deactivateProductByUrl($supplier, $job->url, 'redirected_to_non_product_page');
                throw new \RuntimeException("Redirected to non-product page: {$effectiveUrl}");
            }

            match ($job->page_type) {
                'product'  => $this->processProduct($adapter, $supplier, $job, $html, $effectiveUrl),
                'category' => $this->processCategory($adapter, $supplier, $job, $html),
                default    => throw new \RuntimeException("Unknown page type: {$job->page_type}"),
            };
        } catch (\Throwable $e) {
            $message = $e->getMessage();

            if (str_contains($message, 'HTTP 404')) {
                $this->deactivateProductByUrl($supplier, $job->url, 'http_404');
            }

            // Redirects/invalid product pages are expected lifecycle events for stale supplier URLs.
            // Mark as done to avoid permanent false-positive failures in dashboard/import progress.
            if (
                str_contains($message, 'Redirected to non-product page:')
                || str_contains($message, 'Invalid product page for')
                || str_contains($message, 'HTTP 404 for')
            ) {
                $job->markDone('ignored:' . md5($message));

                Log::warning('[Scraping] Job ignored as stale URL', [
                    'job_id' => $job->id,
                    'url' => $job->url,
                    'reason' => $message,
                ]);

                return;
            }

            $job->markFailed($message);

            Log::error("[Scraping] Job failed", [
                'job_id' => $job->id,
                'url'    => $job->url,
                'error'  => $message,
            ]);
        }
    }

    /**
     * Busca o próximo lote de jobs pendentes e os processa.
     * Usa priority scores para ordenar quando disponível.
     */
    public function processBatch(string $supplierSlug, int $limit = 50): int
    {
        $supplier = Supplier::where('slug', $supplierSlug)->firstOrFail();

        // Try priority-based ordering first
        $priorityProductIds = [];
        try {
            $engine = app(PriorityScoreEngine::class);
            $priorityProductIds = $engine->getNextBatch($limit);
        } catch (\Throwable) {
            // Priority engine not available — fallback to default ordering
        }

                $query = ScrapingJob::query()
                        ->where('scraping_jobs.supplier_id', $supplier->id)
                        ->where('scraping_jobs.status', 'pending')
                        ->whereColumn('scraping_jobs.attempts', '<', 'scraping_jobs.max_attempts')
            ->where(function ($q) {
                                $q->whereNull('scraping_jobs.next_attempt_at')
                                    ->orWhere('scraping_jobs.next_attempt_at', '<=', now());
            });

        if (! empty($priorityProductIds)) {
            // Join with products to match by priority order
            $query->leftJoin('products', function ($join) use ($supplier) {
                $join->on('scraping_jobs.url', '=', 'products.url')
                     ->where('products.supplier_id', '=', $supplier->id);
            })
            ->orderByRaw(
                "CASE WHEN products.id = ANY(?) THEN 0 ELSE 1 END",
                ['{' . implode(',', $priorityProductIds) . '}']
            )
            ->orderByRaw("CASE WHEN scraping_jobs.page_type = 'product' THEN 0 ELSE 1 END")
            ->select('scraping_jobs.*');
        } else {
            $query->orderByRaw("CASE WHEN scraping_jobs.page_type = 'product' THEN 0 ELSE 1 END")
                ->orderBy('scraping_jobs.id');
        }

        $jobs = $query->limit($limit)->get();

        $config  = config("suppliers.adapters.{$supplierSlug}.crawl", []);
        $delayMs = $config['delay_ms'] ?? 1500;

        $processed = 0;

        foreach ($jobs as $job) {
            $this->processJob($job);
            $processed++;

            // Respeitar delay entre requests
            if ($processed < $jobs->count()) {
                usleep($delayMs * 1000);
            }
        }

        // Update next_sync_at for processed products
        if (! empty($priorityProductIds) && $processed > 0) {
            $this->updateNextSyncTimes($priorityProductIds);
        }

        return $processed;
    }

    /**
     * Update next_sync_at for processed product scores.
     */
    private function updateNextSyncTimes(array $productIds): void
    {
        try {
            $scores = \App\Models\ProductScore::whereIn('product_id', $productIds)->get();
            foreach ($scores as $score) {
                $score->update([
                    'next_sync_at' => now()->addMinutes($score->syncIntervalMinutes()),
                ]);
            }
        } catch (\Throwable) {
            // Non-critical operation
        }
    }

    // ─── Processamento por tipo ──────────────────────────────────

    private function processProduct($adapter, Supplier $supplier, ScrapingJob $job, string $html, string $effectiveUrl): void
    {
        $data = $adapter->extractProduct($job->url, $html);

        if (($data['is_valid_product_page'] ?? true) !== true) {
            $this->deactivateProductByUrl($supplier, $job->url, 'invalid_product_page');
            throw new \RuntimeException("Invalid product page for {$job->url}");
        }

        $canonicalUrl = $this->normalizeComparableUrl($effectiveUrl);
        if ($canonicalUrl === '') {
            $canonicalUrl = $this->normalizeComparableUrl($job->url);
        }

        // Detectar drift: se o hash mudou, os dados são novos
        $isNew = $job->content_hash !== $data['content_hash'];

        DB::transaction(function () use ($supplier, $job, $data, $canonicalUrl) {
            // Resolver categoria
            $categoryId = null;
            if ($data['category_slug'] !== null) {
                $parsedUrl = parse_url($canonicalUrl);
                $categoryUrl = ($parsedUrl['scheme'] ?? 'https') . '://' . ($parsedUrl['host'] ?? '') . '/' . $data['category_slug'];

                $category = Category::firstOrCreate(
                    [
                        'supplier_id' => $supplier->id,
                        'slug' => $data['category_slug'],
                    ],
                    [
                        'name' => $data['category_name'] ?? Str::headline(str_replace('-', ' ', $data['category_slug'])),
                        'url' => $categoryUrl,
                        'active' => true,
                    ],
                );
                $categoryId = $category->id;
            }

            if (! empty($data['external_id'])) {
                $conflictingProduct = Product::query()
                    ->where('supplier_id', $supplier->id)
                    ->where('external_id', $data['external_id'])
                    ->where('url', '!=', $canonicalUrl)
                    ->first();

                if ($conflictingProduct) {
                    $conflictingProduct->active = false;
                    $conflictingProduct->external_id = null;
                    $conflictingProduct->save();

                    Log::warning('[Scraping] Duplicate external_id deactivated', [
                        'external_id' => $data['external_id'],
                        'kept_url' => $canonicalUrl,
                        'deactivated_product_id' => $conflictingProduct->id,
                        'deactivated_url' => $conflictingProduct->url,
                    ]);
                }
            }

            // Upsert produto
            $product = Product::updateOrCreate(
                ['supplier_id' => $supplier->id, 'url' => $canonicalUrl],
                [
                    'external_id'       => $data['external_id'],
                    'slug'              => $data['slug'],
                    'name'              => $data['name'],
                    'supplier_code'     => $data['supplier_code'],
                    'supplier_ref'      => $data['supplier_ref'],
                    'brand'             => $data['brand'],
                    'description'       => $data['description'],
                    'category_id'       => $categoryId,
                    'images'            => $data['images'],
                    'variations'        => $data['variations'],
                    'content_hash'      => $data['content_hash'],
                    'extractor_version' => $data['extractor_version'],
                    'active'            => $data['stock']['available'],
                ],
            );

            // Salvar snapshot de preço
            ProductPrice::create([
                'product_id'        => $product->id,
                'price_full'        => $data['price']['full'],
                'price_pix'         => $data['price']['pix'],
                'price_boleto'      => $data['price']['boleto'],
                'price_card'        => $data['price']['card'],
                'installments'      => $data['price']['installments'],
                'installment_value' => $data['price']['installment_value'],
                'source'            => 'dom',
                'extractor_version' => $data['extractor_version'],
            ]);

            // Salvar snapshot de inventário
            InventorySnapshot::create([
                'product_id'        => $product->id,
                'available'         => $data['stock']['available'],
                'quantity_observed' => $data['stock']['quantity'],
                'confidence'        => $data['stock']['confidence'],
                'source'            => 'dom',
                'signals'           => $data['stock']['signals'],
                'extractor_version' => $data['extractor_version'],
            ]);

            // Sync relational product_images from JSON array
            $this->syncProductImages($product, $data['images'] ?? []);

            // Sync relational product_variations from rich variations array
            $this->syncProductVariations($product, $data['variations'] ?? []);

            $jobUrl = $this->normalizeComparableUrl($job->url);
            if ($jobUrl !== '' && $jobUrl !== $canonicalUrl) {
                $redirectAliasProduct = Product::query()
                    ->where('supplier_id', $supplier->id)
                    ->where('url', $job->url)
                    ->where('id', '!=', $product->id)
                    ->first();

                if ($redirectAliasProduct) {
                    $redirectAliasProduct->active = false;
                    $redirectAliasProduct->save();
                }
            }
        });

        $job->markDone($data['content_hash']);

        if ($isNew) {
            Log::info("[Scraping] Product updated", [
                'url'  => $job->url,
                'name' => $data['name'],
            ]);
        }
    }

    /**
     * Sync product_images relational table from images array.
     */
    private function syncProductImages(Product $product, array $images): void
    {
        if (empty($images)) {
            return;
        }

        // Delete existing external images and re-insert (cheap for scraped data)
        ProductImage::where('product_id', $product->id)
            ->where('disk', 'external')
            ->delete();

        $rows = [];
        foreach ($images as $position => $url) {
            $rows[] = [
                'product_id' => $product->id,
                'path'       => $url,
                'disk'       => 'external',
                'alt'        => null,
                'position'   => $position,
                'is_cover'   => $position === 0,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        ProductImage::insert($rows);
    }

    /**
     * Sync product_variations relational table from rich variations array.
     */
    public function syncProductVariations(Product $product, ?array $variations): void
    {
        if (empty($variations)) {
            return;
        }

        $incomingSkus = [];
        $position = 0;

        foreach ($variations as $v) {
            // Support both rich objects (new) and plain strings (legacy)
            if (is_string($v)) {
                $sku = $v;
                $name = $v;
                $imageUrl = null;
                $price = null;
                $available = true;
            } elseif (is_array($v)) {
                $sku = $v['sku'] ?? $v['name'] ?? null;
                $name = $v['name'] ?? $v['sku'] ?? 'Variação';
                $imageUrl = $v['image'] ?? null;
                $price = isset($v['price']) ? (float) $v['price'] : null;
                $available = $v['available'] ?? true;
            } else {
                continue;
            }

            if (! $sku && ! $name) {
                continue;
            }

            $incomingSkus[] = $sku;

            $stockQty = $v['stock'] ?? ($available ? 0 : 0);
            $stockAvailable = $v['available'] ?? true;

            ProductVariation::updateOrCreate(
                [
                    'product_id' => $product->id,
                    'sku'        => $sku,
                ],
                [
                    'name'            => $name,
                    'image_url'       => $imageUrl,
                    'price_full'      => $price,
                    'stock_quantity'   => is_int($stockQty) ? $stockQty : 0,
                    'stock_available'  => (bool) $stockAvailable,
                    'position'        => $position,
                    'active'          => true,
                ],
            );

            $position++;
        }

        // Remove stale variations: null-SKU leftovers + SKUs no longer in scrape
        ProductVariation::where('product_id', $product->id)
            ->where(function ($q) use ($incomingSkus) {
                $q->whereNull('sku')
                  ->orWhere('sku', '');
                if (! empty($incomingSkus)) {
                    $q->orWhereNotIn('sku', array_filter($incomingSkus));
                }
            })
            ->delete();
    }

    private function processCategory($adapter, Supplier $supplier, ScrapingJob $job, string $html): void
    {
        $products = $adapter->extractCategoryProducts($job->url, $html);

        // Criar jobs para novos produtos encontrados na categoria
        foreach ($products as $prod) {
            ScrapingJob::firstOrCreate(
                ['supplier_id' => $supplier->id, 'url' => $prod['url']],
                ['page_type' => 'product', 'status' => 'pending'],
            );
        }

        // Persistir/atualizar a categoria
        $slug = basename(parse_url($job->url, PHP_URL_PATH) ?? '');
        Category::updateOrCreate(
            ['supplier_id' => $supplier->id, 'slug' => $slug],
            [
                'name' => $this->extractCategoryName($html, $slug),
                'url'  => $job->url,
            ],
        );

        $contentHash = md5(json_encode(array_column($products, 'url')));
        $job->markDone($contentHash);

        Log::info("[Scraping] Category processed", [
            'url'      => $job->url,
            'products' => count($products),
        ]);
    }

    // ─── HTTP Fetch ──────────────────────────────────────────────

    private function fetchPage(string $url, string $supplierSlug): array
    {
        $timeout = (int) config('suppliers.defaults.timeout_seconds', 30);

        if ($this->httpClient !== null) {
            $response = $this->httpClient->get($url, $timeout);
        } else {
            $config    = config("suppliers.adapters.{$supplierSlug}.crawl", []);
            $userAgent = $config['user_agent'] ?? 'MultilojaBot/1.0';

            $response = \Illuminate\Support\Facades\Http::timeout($timeout)
                ->withUserAgent($userAgent)
                ->withHeaders([
                    'Accept'          => 'text/html,application/xhtml+xml',
                    'Accept-Language' => 'pt-BR,pt;q=0.9',
                ])
                ->withOptions([
                    'allow_redirects' => [
                        'max' => 10,
                        'track_redirects' => true,
                    ],
                ])
                ->get($url);
        }

        if (! $response->successful()) {
            throw new \RuntimeException("HTTP {$response->status()} for {$url}");
        }

        $effectiveUri = method_exists($response, 'effectiveUri') ? $response->effectiveUri() : null;
        $effectiveUrl = $effectiveUri ? (string) $effectiveUri : $url;

        return [
            'html' => $response->body(),
            'effective_url' => $effectiveUrl,
        ];
    }

    private function isUnsupportedRedirectTarget(string $url): bool
    {
        $path = parse_url($url, PHP_URL_PATH);
        if (! is_string($path)) {
            return false;
        }

        $normalizedPath = '/' . ltrim($path, '/');

        return $normalizedPath === '/404'
            || str_starts_with($normalizedPath, '/fornecedor/');
    }

    private function deactivateProductByUrl(Supplier $supplier, string $url, string $reason): void
    {
        $product = Product::query()
            ->where('supplier_id', $supplier->id)
            ->where('url', $url)
            ->first();

        if (! $product) {
            return;
        }

        if ($product->active) {
            $product->active = false;
            $product->save();
        }

        Log::warning('[Scraping] Product deactivated', [
            'product_id' => $product->id,
            'url' => $url,
            'reason' => $reason,
        ]);
    }

    private function normalizeComparableUrl(string $url): string
    {
        $url = trim($url);
        if ($url === '') {
            return '';
        }

        $parts = parse_url($url);
        if (! is_array($parts) || ! isset($parts['host'])) {
            return rtrim($url, '/');
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? 'https'));
        $host = strtolower((string) $parts['host']);
        $path = '/' . ltrim((string) ($parts['path'] ?? '/'), '/');
        $path = rtrim($path, '/');

        if ($path === '') {
            $path = '/';
        }

        return "{$scheme}://{$host}{$path}";
    }

    private function extractCategoryName(string $html, string $fallbackSlug): string
    {
        try {
            $dom = new Crawler($html);

            foreach (['h1', '.page-title', '.titulo', 'title'] as $selector) {
                $node = $dom->filter($selector);
                if ($node->count() === 0) {
                    continue;
                }

                $name = trim(preg_replace('/\s+/', ' ', $node->first()->text('')) ?? '');
                if ($name === '') {
                    continue;
                }

                if ($selector === 'title') {
                    $name = trim(preg_split('/[\-|\\|]/', $name)[0] ?? $name);
                }

                if ($name !== '') {
                    return $name;
                }
            }
        } catch (\Throwable) {
            // Mantem fallback se o HTML vier incompleto.
        }

        return Str::headline(str_replace('-', ' ', $fallbackSlug));
    }
}
