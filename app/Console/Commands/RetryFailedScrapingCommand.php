<?php

namespace App\Console\Commands;

use App\Models\ScrapingJob;
use App\Services\Scraping\ScrapingOrchestrator;
use Illuminate\Console\Command;

class RetryFailedScrapingCommand extends Command
{
    protected $signature = 'multiloja:retry-failed-scraping
        {--limit=20 : Máximo de jobs a reprocessar}';

    protected $description = 'Reprocessa scraping jobs que falharam (max 3 tentativas)';

    public function handle(ScrapingOrchestrator $orchestrator): int
    {
        $limit = (int) $this->option('limit');

        $jobs = ScrapingJob::where('status', 'failed')
            ->where('attempts', '<', 3)
            ->where(function ($q) {
                $q->whereNull('next_attempt_at')
                  ->orWhere('next_attempt_at', '<=', now());
            })
            ->orderBy('updated_at')
            ->limit($limit)
            ->get();

        if ($jobs->isEmpty()) {
            $this->info('No failed jobs to retry.');
            return self::SUCCESS;
        }

        $this->info("Retrying {$jobs->count()} failed scraping jobs...");

        $success = 0;
        foreach ($jobs as $job) {
            $job->update([
                'status' => 'pending',
                'next_attempt_at' => null,
            ]);
            $success++;
        }

        $this->info("Reset {$success} jobs to pending.");

        return self::SUCCESS;
    }
}
