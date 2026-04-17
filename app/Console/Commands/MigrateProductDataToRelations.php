<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariation;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class MigrateProductDataToRelations extends Command
{
    protected $signature = 'multiloja:migrate-product-data
                            {--dry-run : Show what would be migrated without persisting}';

    protected $description = 'Migrate JSONB images[] and variations[] from products table to dedicated relational tables';

    public function handle(): int
    {
        $dryRun = $this->option('dry-run');
        $label = $dryRun ? '[DRY-RUN] ' : '';

        $total = Product::count();
        $this->info("{$label}Processing {$total} products...");

        $imagesCreated = 0;
        $variationsCreated = 0;
        $skippedImages = 0;
        $skippedVariations = 0;

        // Get product IDs that already have migrated data
        $existingImageProductIds = ProductImage::distinct()->pluck('product_id')->flip()->all();
        $existingVariationProductIds = ProductVariation::distinct()->pluck('product_id')->flip()->all();

        Product::select(['id', 'images', 'variations'])
            ->chunkById(500, function ($products) use (
                $dryRun, &$imagesCreated, &$variationsCreated,
                &$skippedImages, &$skippedVariations,
                $existingImageProductIds, $existingVariationProductIds
            ) {
                $imageBatch = [];
                $variationBatch = [];
                $now = now()->toDateTimeString();

                foreach ($products as $product) {
                    // ── Images ──
                    $images = is_array($product->images) ? $product->images : [];
                    if (! empty($images)) {
                        if (isset($existingImageProductIds[$product->id])) {
                            $skippedImages += count($images);
                        } else {
                            foreach ($images as $position => $url) {
                                if (! is_string($url) || trim($url) === '') {
                                    continue;
                                }
                                $imageBatch[] = [
                                    'product_id' => $product->id,
                                    'path'       => $url,
                                    'disk'       => 'external',
                                    'alt'        => null,
                                    'position'   => $position,
                                    'is_cover'   => $position === 0,
                                    'created_at' => $now,
                                    'updated_at' => $now,
                                ];
                                $imagesCreated++;
                            }
                        }
                    }

                    // ── Variations ──
                    $variations = is_array($product->variations) ? $product->variations : [];
                    if (! empty($variations)) {
                        if (isset($existingVariationProductIds[$product->id])) {
                            $skippedVariations += count($variations);
                        } else {
                            foreach ($variations as $position => $variant) {
                                $name = is_string($variant) ? trim($variant) : '';
                                if ($name === '') {
                                    continue;
                                }

                                $attributes = $this->parseVariantName($name);

                                $variationBatch[] = [
                                    'product_id'     => $product->id,
                                    'sku'            => null,
                                    'name'           => $name,
                                    'attributes'     => json_encode($attributes),
                                    'stock_quantity' => 0,
                                    'stock_available' => true,
                                    'position'       => $position,
                                    'active'         => true,
                                    'created_at'     => $now,
                                    'updated_at'     => $now,
                                ];
                                $variationsCreated++;
                            }
                        }
                    }
                }

                // Bulk insert
                if (! $dryRun && ! empty($imageBatch)) {
                    foreach (array_chunk($imageBatch, 1000) as $chunk) {
                        DB::table('product_images')->insert($chunk);
                    }
                }
                if (! $dryRun && ! empty($variationBatch)) {
                    foreach (array_chunk($variationBatch, 1000) as $chunk) {
                        DB::table('product_variations')->insert($chunk);
                    }
                }

                $this->output->write('.');
            });

        $this->newLine();
        $this->info("{$label}Done!");
        $this->table(
            ['Metric', 'Count'],
            [
                ['Images created', $imagesCreated],
                ['Images skipped (already exist)', $skippedImages],
                ['Variations created', $variationsCreated],
                ['Variations skipped (already exist)', $skippedVariations],
            ]
        );

        return self::SUCCESS;
    }

    /**
     * Attempt to parse a variant name like "P-Preto", "Tamanho M", "Azul" into structured attributes.
     */
    private function parseVariantName(string $name): array
    {
        $attributes = [];

        // Pattern: "SIZE-COLOR" (e.g., "P-Preto", "GG-Azul")
        if (preg_match('/^([A-Z]{1,3})-(.+)$/i', $name, $matches)) {
            $attributes['tamanho'] = strtoupper(trim($matches[1]));
            $attributes['cor'] = trim($matches[2]);

            return $attributes;
        }

        // Pattern: "Tamanho X" or "Cor X"
        if (preg_match('/^(tamanho|tam)\s+(.+)$/i', $name, $matches)) {
            $attributes['tamanho'] = strtoupper(trim($matches[2]));

            return $attributes;
        }

        if (preg_match('/^(cor|color)\s+(.+)$/i', $name, $matches)) {
            $attributes['cor'] = trim($matches[2]);

            return $attributes;
        }

        // Known size patterns
        if (preg_match('/^(PP|P|M|G|GG|XG|XXG|XGG|U|\d{1,3})$/i', $name)) {
            $attributes['tamanho'] = strtoupper($name);

            return $attributes;
        }

        // Fallback: store as generic "opcao"
        $attributes['opcao'] = $name;

        return $attributes;
    }
}
