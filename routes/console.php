<?php

use App\Jobs\RecalculatePriorityScoresJob;
use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Console Routes — Scheduled Tasks
|--------------------------------------------------------------------------
*/

// Descoberta de novos produtos com maior frequencia
Schedule::command('multiloja:crawl litoral --discover-only')
    ->everyFifteenMinutes()
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/crawl.log'));

// Processamento continuo dos jobs pendentes em lotes pequenos
Schedule::command('multiloja:crawl litoral --sync --batch=30 --max-jobs=120')
    ->everyMinute()
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/crawl.log'));

// Sync de inventário a cada 2 horas (recalcula confiança)
Schedule::job(new \App\Jobs\SyncInventoryJob('litoral'))
    ->everyTwoHours()
    ->withoutOverlapping();

// Sync real de estoque com o fornecedor a cada 3 horas
Schedule::command('multiloja:sync-stock litoral --delay=600')
    ->cron('0 */3 * * *')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/sync-stock.log'));

// Recalcular priority scores a cada hora
Schedule::command('multiloja:recalculate-scores')
    ->hourly()
    ->withoutOverlapping();

// Health check do circuit breaker a cada 5 minutos
Schedule::command('multiloja:circuit-breaker-check')
    ->everyFiveMinutes()
    ->withoutOverlapping();

// Retry de scraping jobs falhados a cada 30 minutos
Schedule::command('multiloja:retry-failed-scraping')
    ->everyThirtyMinutes()
    ->withoutOverlapping();

// Recuperar jobs presos em processing para evitar importacao travada
Schedule::command('multiloja:reset-stale-scraping --minutes=20 --limit=500')
    ->everyTenMinutes()
    ->withoutOverlapping();

// Cleanup de carrinhos abandonados (diário)
Schedule::command('multiloja:cleanup-abandoned-carts')
    ->daily()
    ->at('03:00')
    ->withoutOverlapping();
