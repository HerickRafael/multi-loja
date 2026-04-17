<?php

namespace App\Console\Commands;

use App\Jobs\ExtractProductJob;
use App\Models\Category;
use App\Models\Product;
use App\Models\ScrapingJob;
use App\Models\Supplier;
use Database\Seeders\SupplierSeeder;
use App\Services\Scraping\ScrapingOrchestrator;
use App\Services\Supplier\SupplierAdapterManager;
use Illuminate\Console\Command;

class CrawlCommand extends Command
{
    protected $signature = 'multiloja:crawl
        {supplier : Slug do fornecedor (ex: litoral)}
        {--sync : Executar de forma síncrona ao invés de jobs na fila}
        {--batch=20 : Tamanho do lote para modo síncrono}
        {--max-jobs=0 : Numero maximo de jobs a processar nesta execucao (0 = sem limite)}
        {--discover-only : Apenas descobrir URLs, não extrair}';

    protected $description = 'Inicia o crawl de um fornecedor — descoberta de URLs e extração de produtos';

    public function handle(SupplierAdapterManager $adapterManager, ScrapingOrchestrator $orchestrator): int
    {
        $slug = $this->argument('supplier');
        $supplier = $this->ensureSupplier($slug);

        if (! $supplier) {
            $this->error("Fornecedor '{$slug}' não encontrado.");
            return self::FAILURE;
        }

        if (! $supplier->enabled) {
            $this->error("Fornecedor '{$slug}' está desabilitado.");
            return self::FAILURE;
        }

        // Fase 1: Discovery
        $this->info("Descobrindo URLs de {$slug}...");
        $stats = $orchestrator->discover($slug);
        $this->info(sprintf(
            '%d jobs preparados (%d categorias, %d produtos).',
            array_sum($stats),
            $stats['categories'],
            $stats['products'],
        ));

        if ($this->option('discover-only')) {
            return self::SUCCESS;
        }

        $maxJobs = max(0, (int) $this->option('max-jobs'));

        // Fase 2: Extração
        if ($this->option('sync')) {
            $batch = max(1, (int) $this->option('batch'));
            $this->info("Processando em modo sincrono (batch={$batch})...");

            $processed = 0;

            do {
                $remaining = $maxJobs > 0 ? $maxJobs - $processed : $batch;
                if ($remaining <= 0) {
                    break;
                }

                $limit = $maxJobs > 0 ? min($batch, $remaining) : $batch;
                $currentBatch = $orchestrator->processBatch($slug, $limit);
                $processed += $currentBatch;

                if ($currentBatch === 0) {
                    break;
                }
            } while ($maxJobs === 0 || $processed < $maxJobs);

            $this->reportSummary($supplier, $processed);
        } else {
            $pendingJobs = ScrapingJob::where('supplier_id', $supplier->id)
                ->where('status', 'pending')
                ->orderBy('id')
                ->when($maxJobs > 0, fn ($query) => $query->limit($maxJobs))
                ->pluck('id');

            foreach ($pendingJobs as $jobId) {
                ExtractProductJob::dispatch($jobId)->onQueue('scraping');
            }

            $this->info("{$pendingJobs->count()} jobs enviados para a queue 'scraping'.");
        }

        return self::SUCCESS;
    }

    private function ensureSupplier(string $slug): ?Supplier
    {
        $supplier = Supplier::where('slug', $slug)->first();

        if ($supplier) {
            return $supplier;
        }

        if (config("suppliers.adapters.{$slug}") === null) {
            return null;
        }

        $this->callSilent('db:seed', [
            '--class' => SupplierSeeder::class,
            '--force' => true,
        ]);

        return Supplier::where('slug', $slug)->first();
    }

    private function reportSummary(Supplier $supplier, int $processed): void
    {
        $pending = ScrapingJob::where('supplier_id', $supplier->id)
            ->where('status', 'pending')
            ->count();

        $products = Product::where('supplier_id', $supplier->id)->count();
        $categories = Category::where('supplier_id', $supplier->id)->count();

        $this->info("{$processed} jobs processados nesta execucao.");
        $this->line("Catalogo local: {$products} produtos, {$categories} categorias, {$pending} jobs pendentes.");
    }
}
