<?php

namespace App\Console\Commands;

use App\Models\CategoryMapping;
use App\Models\Product;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SyncStoreCategoriesCommand extends Command
{
    protected $signature = 'store-categories:sync {--dry-run : Show what would be updated without making changes}';

    protected $description = 'Sync products store_category_id based on category_mappings (supplier → store category)';

    public function handle(): int
    {
        $mappings = CategoryMapping::with('storeCategory')->get();

        if ($mappings->isEmpty()) {
            $this->warn('Nenhum mapeamento de categoria encontrado.');
            return self::SUCCESS;
        }

        $dryRun = $this->option('dry-run');
        $updated = 0;

        // Group mappings: supplier_category_id → store_category_id
        $map = $mappings->groupBy('supplier_category_id')
            ->map(fn ($group) => $group->first()->store_category_id);

        $this->info('Mapeamentos encontrados: ' . $map->count());

        DB::transaction(function () use ($map, $dryRun, &$updated) {
            foreach ($map as $supplierCatId => $storeCatId) {
                $query = Product::where('category_id', $supplierCatId)
                    ->where(function ($q) use ($storeCatId) {
                        $q->whereNull('store_category_id')
                          ->orWhere('store_category_id', '!=', $storeCatId);
                    });

                $count = $query->count();

                if ($count > 0) {
                    $this->line("  Categoria fornecedor #{$supplierCatId} → Loja #{$storeCatId}: {$count} produto(s)");

                    if (! $dryRun) {
                        $query->update(['store_category_id' => $storeCatId]);
                    }

                    $updated += $count;
                }
            }
        });

        $verb = $dryRun ? 'seriam atualizados' : 'atualizados';
        $this->info("{$updated} produto(s) {$verb}.");

        return self::SUCCESS;
    }
}
