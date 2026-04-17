<?php

namespace App\Jobs;

use App\Models\ScrapingJob;
use App\Services\Scraping\ScrapingOrchestrator;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ExtractProductJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 120;

    /**
     * Backoff progressivo com jitter: 10s, 30s, 90s ± 20%.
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
        private readonly int $scrapingJobId,
    ) {}

    public function handle(ScrapingOrchestrator $orchestrator): void
    {
        $scrapingJob = ScrapingJob::findOrFail($this->scrapingJobId);

        if ($scrapingJob->status !== 'pending') {
            Log::info("[ExtractProduct] ScrapingJob #{$this->scrapingJobId} não está pending, ignorando.");
            return;
        }

        $orchestrator->processJob($scrapingJob);
    }

    public function failed(\Throwable $exception): void
    {
        $scrapingJob = ScrapingJob::find($this->scrapingJobId);

        if ($scrapingJob) {
            $scrapingJob->markFailed($exception->getMessage());
        }

        Log::error("[ExtractProduct] ScrapingJob #{$this->scrapingJobId} falhou definitivamente: {$exception->getMessage()}");
    }

    public function tags(): array
    {
        return ['extract', "scraping_job:{$this->scrapingJobId}"];
    }
}
