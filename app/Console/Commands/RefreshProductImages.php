<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Supplier;
use App\Services\Supplier\Litoral\LitoralProductExtractor;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class RefreshProductImages extends Command
{
    protected $signature = 'multiloja:refresh-images {--limit=0 : Max products to process (0=all)} {--delay=1500 : Delay between requests in ms}';

    protected $description = 'Re-fetch product pages from Litoral to extract all gallery images';

    public function handle(): int
    {
        $supplier = Supplier::where('slug', 'litoral')->where('enabled', true)->first();

        if (! $supplier) {
            $this->error('Litoral supplier not found or disabled.');

            return self::FAILURE;
        }

        $extractor = new LitoralProductExtractor();
        $limit = (int) $this->option('limit');
        $delay = (int) $this->option('delay');

        $query = Product::where('supplier_id', $supplier->id)
            ->where('active', true)
            ->whereNotNull('url')
            ->orderBy('id');

        $total = $limit > 0 ? min($limit, $query->count()) : $query->count();
        $this->info("Processing {$total} products...");

        $bar = $this->output->createProgressBar($total);
        $bar->start();

        $processed = 0;
        $updated = 0;
        $errors = 0;

        $query->when($limit > 0, fn ($q) => $q->limit($limit))
            ->chunk(50, function ($products) use ($extractor, $delay, &$processed, &$updated, &$errors, $bar, $total) {
                foreach ($products as $product) {
                    if ($total > 0 && $processed >= $total) {
                        return false;
                    }

                    try {
                        $html = Http::timeout(30)
                            ->withUserAgent('MultilojaBot/1.0')
                            ->withHeaders([
                                'Accept' => 'text/html,application/xhtml+xml',
                                'Accept-Language' => 'pt-BR,pt;q=0.9',
                            ])
                            ->get($product->url)
                            ->body();

                        $data = $extractor->extract($product->url, $html);
                        $images = $data['images'] ?? [];

                        $oldCount = is_array($product->images) ? count($product->images) : 0;

                        if (count($images) > 0) {
                            // Update JSON column
                            $product->update(['images' => $images]);

                            // Sync relational table
                            ProductImage::where('product_id', $product->id)
                                ->where('disk', 'external')
                                ->delete();

                            $rows = [];
                            foreach ($images as $pos => $url) {
                                $rows[] = [
                                    'product_id' => $product->id,
                                    'path' => $url,
                                    'disk' => 'external',
                                    'alt' => null,
                                    'position' => $pos,
                                    'is_cover' => $pos === 0,
                                    'created_at' => now(),
                                    'updated_at' => now(),
                                ];
                            }

                            ProductImage::insert($rows);

                            if (count($images) > $oldCount) {
                                $updated++;
                            }
                        }
                    } catch (\Throwable $e) {
                        $errors++;
                        Log::warning("[RefreshImages] Error for product {$product->id}: {$e->getMessage()}");
                    }

                    $processed++;
                    $bar->advance();

                    // Rate limiting
                    usleep($delay * 1000);
                }
            });

        $bar->finish();
        $this->newLine(2);
        $this->info("Done! Processed: {$processed}, Updated: {$updated}, Errors: {$errors}");

        return self::SUCCESS;
    }
}
