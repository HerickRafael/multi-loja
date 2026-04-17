<?php

namespace App\Jobs;

use App\Services\Scraping\ScrapingOrchestrator;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class CrawlSupplierJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $timeout = 300;

    /**
     * Backoff progressivo com jitter.
     */
    public function backoff(): array
    {
        $base = config('scraping.job_backoff', [10, 30, 90]);

        return array_map(function (int $seconds) {
            $jitter = (int) ($seconds * 0.2);
            return $seconds + random_int(-$jitter, $jitter);
        }, $base);
    }

    public function __construct(
        private readonly string $supplierSlug,
    ) {}

    public function handle(ScrapingOrchestrator $orchestrator): void
    {
        Log::info("[CrawlSupplier] Iniciando discovery para {$this->supplierSlug}");

        $stats = $orchestrator->discover($this->supplierSlug);

        Log::info("[CrawlSupplier] Discovery concluido", [
            'supplier' => $this->supplierSlug,
            'categories' => $stats['categories'],
            'products' => $stats['products'],
            'total' => array_sum($stats),
        ]);
    }

    public function tags(): array
    {
        return ['crawl', "supplier:{$this->supplierSlug}"];
    }
}
