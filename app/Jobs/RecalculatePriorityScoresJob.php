<?php

namespace App\Jobs;

use App\Services\Inventory\PriorityScoreEngine;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class RecalculatePriorityScoresJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $timeout = 300;

    public function handle(PriorityScoreEngine $engine): void
    {
        Log::info('[PriorityScores] Starting recalculation');

        $stats = $engine->recalculateAll();

        Log::info('[PriorityScores] Recalculation complete', $stats);
    }

    public function tags(): array
    {
        return ['priority-scores'];
    }
}
