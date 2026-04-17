<?php

namespace App\Console\Commands;

use App\Models\ScrapingJob;
use Illuminate\Console\Command;

class ResetStaleScrapingJobsCommand extends Command
{
    protected $signature = 'multiloja:reset-stale-scraping
        {--minutes=20 : Considera stale jobs em processing acima desse tempo}
        {--limit=500 : Limite maximo de jobs a processar por execucao}';

    protected $description = 'Reativa scraping jobs presos em processing por muito tempo';

    public function handle(): int
    {
        $minutes = max(1, (int) $this->option('minutes'));
        $limit = max(1, (int) $this->option('limit'));
        $cutoff = now()->subMinutes($minutes);

        $jobs = ScrapingJob::query()
            ->where('status', 'processing')
            ->whereNotNull('last_attempted_at')
            ->where('last_attempted_at', '<=', $cutoff)
            ->orderBy('last_attempted_at')
            ->limit($limit)
            ->get();

        if ($jobs->isEmpty()) {
            $this->info('Nenhum job stale encontrado.');

            return self::SUCCESS;
        }

        $resetToPending = 0;
        $markedFailed = 0;

        foreach ($jobs as $job) {
            if ($job->attempts < $job->max_attempts) {
                $job->update([
                    'status' => 'pending',
                    'last_error' => 'Resetado automaticamente: job preso em processing',
                    'next_attempt_at' => now(),
                ]);
                $resetToPending++;
            } else {
                $job->update([
                    'status' => 'failed',
                    'last_error' => 'Finalizado automaticamente: excedeu tentativas apos stale processing',
                    'next_attempt_at' => null,
                ]);
                $markedFailed++;
            }
        }

        $this->table(
            ['Metrica', 'Valor'],
            [
                ['Stale encontrados', $jobs->count()],
                ['Reativados para pending', $resetToPending],
                ['Marcados como failed', $markedFailed],
            ],
        );

        return self::SUCCESS;
    }
}
