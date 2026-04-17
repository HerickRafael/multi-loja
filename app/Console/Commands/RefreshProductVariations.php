<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\Supplier;
use App\Services\Scraping\ScrapingOrchestrator;
use App\Services\Supplier\Litoral\LitoralProductExtractor;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class RefreshProductVariations extends Command
{
    protected $signature = 'multiloja:refresh-variations {--limit=0 : Max products to process (0=all)} {--delay=1500 : Delay between requests in ms}';

    protected $description = 'Re-fetch product pages from Litoral to extract rich variation data (names, images, prices, availability)';

    public function handle(): int
    {
        $supplier = Supplier::where('slug', 'litoral')->where('enabled', true)->first();

        if (! $supplier) {
            $this->error('Litoral supplier not found or disabled.');

            return self::FAILURE;
        }

        $extractor = new LitoralProductExtractor();
        $orchestrator = app(ScrapingOrchestrator::class);
        $limit = (int) $this->option('limit');
        $delay = (int) $this->option('delay');

        $query = Product::where('supplier_id', $supplier->id)
            ->where('active', true)
            ->whereNotNull('url')
            ->orderBy('id');

        $total = $limit > 0 ? min($limit, $query->count()) : $query->count();
        $this->info("Processing {$total} products for variation refresh...");

        $bar = $this->output->createProgressBar($total);
        $bar->start();

        $processed = 0;
        $updated = 0;
        $deactivated = 0;
        $errors = 0;

        $query->when($limit > 0, fn ($q) => $q->limit($limit))
            ->chunk(50, function ($products) use ($extractor, $orchestrator, $delay, &$processed, &$updated, &$errors, $bar, $total) {
                foreach ($products as $product) {
                    if ($total > 0 && $processed >= $total) {
                        return false;
                    }

                    try {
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
                        $effectiveUrl = $effectiveUri ? (string) $effectiveUri : $product->url;

                        if (! $response->successful() || $this->isUnsupportedRedirectTarget($effectiveUrl)) {
                            if ($product->active) {
                                $product->active = false;
                                $product->save();
                                $deactivated++;
                            }

                            $processed++;
                            $bar->advance();

                            usleep($delay * 1000);
                            continue;
                        }

                        $html = $response->body();

                        // Lightweight: extract only variations from inline JS (no full DOM parse)
                        $externalId = $extractor->extractExternalIdFromUrl($effectiveUrl)
                            ?? $extractor->extractExternalIdFromHtml($html);

                        if (! $extractor->isValidProductPage($html)) {
                            if ($product->active) {
                                $product->active = false;
                                $product->save();
                                $deactivated++;
                            }

                            $processed++;
                            $bar->advance();

                            usleep($delay * 1000);
                            continue;
                        }

                        $variations = $extractor->extractVariationsFromDom($html, $externalId) ?? [];
                        $variations = $extractor->normalizeVariationSkus($variations, $externalId) ?? [];
                        unset($html);

                        if ($externalId && $product->external_id !== $externalId) {
                            $product->external_id = $externalId;
                        }

                        if (! empty($variations)) {
                            // Update JSON column
                            $product->variations = $variations;

                            $product->save();

                            // Sync relational table
                            $orchestrator->syncProductVariations($product, $variations);
                            $updated++;
                        } elseif ($product->isDirty('external_id')) {
                            $product->save();
                        }
                    } catch (\Throwable $e) {
                        $errors++;
                        Log::warning("[RefreshVariations] Error for product {$product->id}: {$e->getMessage()}");
                    }

                    $processed++;
                    $bar->advance();

                    usleep($delay * 1000);
                }

                // Free memory between chunks
                gc_collect_cycles();
            });

        $bar->finish();
        $this->newLine(2);
        $this->info("Done! Processed: {$processed}, Updated: {$updated}, Deactivated: {$deactivated}, Errors: {$errors}");

        return self::SUCCESS;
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
