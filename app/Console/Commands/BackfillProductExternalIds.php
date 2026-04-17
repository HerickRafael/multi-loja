<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\ProductVariation;
use App\Models\Supplier;
use App\Services\Scraping\ScrapingOrchestrator;
use App\Services\Supplier\Litoral\LitoralProductExtractor;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class BackfillProductExternalIds extends Command
{
    protected $signature = 'multiloja:backfill-external-ids
        {--limit=0 : Maximo de produtos a processar (0=todos)}
        {--delay=250 : Delay entre requisicoes em ms}
        {--dry-run : Apenas simula, sem salvar}';

    protected $description = 'Recupera external_id e corrige SKUs truncados dos produtos Litoral a partir do HTML real das paginas';

    public function handle(): int
    {
        $supplier = Supplier::query()
            ->where('slug', 'litoral')
            ->first();

        if (! $supplier) {
            $this->error('Fornecedor Litoral nao encontrado.');

            return self::FAILURE;
        }

        $extractor = new LitoralProductExtractor();
        $orchestrator = app(ScrapingOrchestrator::class);
        $limit = max(0, (int) $this->option('limit'));
        $delay = max(0, (int) $this->option('delay'));
        $dryRun = (bool) $this->option('dry-run');

        $query = Product::query()
            ->where('supplier_id', $supplier->id)
            ->whereNull('external_id')
            ->whereNotNull('url')
            ->with(['productVariations:id,product_id,sku'])
            ->orderBy('id');

        $total = $limit > 0 ? min($limit, (clone $query)->count()) : $query->count();

        if ($total === 0) {
            $this->info('Nenhum produto pendente de backfill.');

            return self::SUCCESS;
        }

        $this->info("Backfill de external_id em {$total} produtos...");
        if ($dryRun) {
            $this->warn('Modo dry-run ativo: nenhuma alteracao sera salva.');
        }

        $stats = [
            'processed' => 0,
            'updated_external_id' => 0,
            'updated_variations' => 0,
            'resolved_from_existing' => 0,
            'resolved_from_html' => 0,
            'conflicts' => 0,
            'unresolved' => 0,
            'errors' => 0,
        ];

        $bar = $this->output->createProgressBar($total);
        $bar->start();

        $query->chunkById(50, function ($products) use ($extractor, $orchestrator, $delay, $dryRun, &$stats, $bar, $total) {
                foreach ($products as $product) {
                    if ($stats['processed'] >= $total) {
                        return false;
                    }

                    try {
                        $currentVariations = is_array($product->variations) ? $product->variations : [];
                        $externalId = $this->inferExternalIdFromExistingData($product, $currentVariations, $extractor)
                            ?? $extractor->extractExternalIdFromUrl((string) $product->url);
                        $html = null;

                        if ($externalId) {
                            $stats['resolved_from_existing']++;
                        }

                        if (! $externalId) {
                            $response = Http::timeout(30)
                                ->withUserAgent('MultilojaBot/1.0')
                                ->withHeaders([
                                    'Accept' => 'text/html,application/xhtml+xml',
                                    'Accept-Language' => 'pt-BR,pt;q=0.9',
                                ])
                                ->withOptions([
                                    'allow_redirects' => [
                                        'max' => 10,
                                        'track_redirects' => true,
                                    ],
                                ])
                                ->get($product->url);

                            $effectiveUri = method_exists($response, 'effectiveUri') ? $response->effectiveUri() : null;
                            $effectiveUrl = $effectiveUri ? (string) $effectiveUri : (string) $product->url;

                            if (! $response->successful() || $this->isUnsupportedRedirectTarget($effectiveUrl)) {
                                if (! $dryRun && $product->active) {
                                    $product->active = false;
                                    $product->save();
                                }

                                $stats['unresolved']++;
                                $stats['processed']++;
                                $bar->advance();

                                if ($delay > 0) {
                                    usleep($delay * 1000);
                                }

                                continue;
                            }

                            $html = $response->body();

                            $externalId = $extractor->extractExternalIdFromHtml($html);

                            if ($externalId) {
                                $stats['resolved_from_html']++;
                            }
                        }

                        if (! $externalId) {
                            $stats['unresolved']++;
                            $stats['processed']++;
                            $bar->advance();

                            if ($delay > 0) {
                                usleep($delay * 1000);
                            }

                            continue;
                        }

                        $conflictingProductId = Product::query()
                            ->where('supplier_id', $product->supplier_id)
                            ->where('external_id', $externalId)
                            ->where('id', '!=', $product->id)
                            ->value('id');

                        if ($conflictingProductId) {
                            $stats['conflicts']++;
                            Log::warning("[BackfillExternalIds] Conflict for product {$product->id}: external_id {$externalId} already used by product {$conflictingProductId}");

                            if (! $dryRun) {
                                $product->active = false;
                                $product->save();
                            }

                            $stats['processed']++;
                            $bar->advance();

                            if ($delay > 0) {
                                usleep($delay * 1000);
                            }

                            continue;
                        }

                        $variationsToPersist = $currentVariations;

                        if ($html !== null) {
                            $freshVariations = $extractor->extractVariationsFromDom($html, $externalId);
                            if (! empty($freshVariations)) {
                                $variationsToPersist = $freshVariations;
                            }
                        }

                        if (empty($variationsToPersist)) {
                            $variationsToPersist = $this->variationsPayloadFromRelations($product->id);
                        }

                        $variationsToPersist = $extractor->normalizeVariationSkus($variationsToPersist, $externalId) ?? [];

                        if (! $dryRun) {
                            $dirty = false;

                            if ($product->external_id !== $externalId) {
                                $product->external_id = $externalId;
                                $dirty = true;
                                $stats['updated_external_id']++;
                            }

                            if (! empty($variationsToPersist) && $product->variations !== $variationsToPersist) {
                                $product->variations = $variationsToPersist;
                                $dirty = true;
                                $stats['updated_variations']++;
                            }

                            if ($dirty) {
                                $product->save();
                            }

                            if (! empty($variationsToPersist)) {
                                $orchestrator->syncProductVariations($product, $variationsToPersist);
                            } else {
                                $this->normalizeRelationalVariationSkus($product->id, $externalId, $stats);
                            }
                        }
                    } catch (\Throwable $e) {
                        $stats['errors']++;
                        Log::warning("[BackfillExternalIds] Error for product {$product->id}: {$e->getMessage()}");
                    }

                    $stats['processed']++;
                    $bar->advance();

                    if ($delay > 0) {
                        usleep($delay * 1000);
                    }
                }

                gc_collect_cycles();
            }, 'id');

        $bar->finish();
        $this->newLine(2);

        $this->table(
            ['Metrica', 'Valor'],
            [
                ['Processados', $stats['processed']],
                ['external_id atualizados', $stats['updated_external_id']],
                ['variations/SKUs corrigidos', $stats['updated_variations']],
                ['Resolvidos por dados existentes', $stats['resolved_from_existing']],
                ['Resolvidos por HTML', $stats['resolved_from_html']],
                ['Conflitos ignorados', $stats['conflicts']],
                ['Nao resolvidos', $stats['unresolved']],
                ['Erros', $stats['errors']],
            ],
        );

        return self::SUCCESS;
    }

    private function inferExternalIdFromExistingData(Product $product, array $jsonVariations, LitoralProductExtractor $extractor): ?string
    {
        $candidates = [];

        foreach ($jsonVariations as $variation) {
            if (is_array($variation) && ! empty($variation['sku']) && is_string($variation['sku'])) {
                $candidates[] = $variation['sku'];
            }
        }

        $product->productVariations->each(function (ProductVariation $variation) use (&$candidates) {
            if (is_string($variation->sku) && $variation->sku !== '') {
                $candidates[] = $variation->sku;
            }
        });

        foreach ($candidates as $sku) {
            if (preg_match('/^(\d+)-\d+-\d+$/', trim($sku), $matches)) {
                return $matches[1];
            }
        }

        return $extractor->extractExternalIdFromUrl((string) $product->url);
    }

    private function variationsPayloadFromRelations(int $productId): array
    {
        return ProductVariation::query()
            ->where('product_id', $productId)
            ->orderBy('position')
            ->get()
            ->map(fn (ProductVariation $variation) => [
                'sku' => $variation->sku,
                'name' => $variation->name,
                'image' => $variation->image_url,
                'price' => $variation->price_full,
                'available' => $variation->stock_available,
                'stock' => $variation->stock_quantity,
            ])
            ->all();
    }

    private function normalizeRelationalVariationSkus(int $productId, string $externalId, array &$stats): void
    {
        $variations = ProductVariation::query()
            ->where('product_id', $productId)
            ->get();

        foreach ($variations as $variation) {
            $sku = trim((string) $variation->sku);

            if ($sku !== '' && preg_match('/^\d+-\d+$/', $sku)) {
                $variation->sku = "{$externalId}-{$sku}";
                $variation->save();
                $stats['updated_variations']++;
            }
        }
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
}