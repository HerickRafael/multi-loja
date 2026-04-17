<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Segurança de Estoque
    |--------------------------------------------------------------------------
    */

    // Percentual de buffer de segurança (HIGH=20%, MEDIUM=30%)
    'safety_buffer_percent' => (int) env('INVENTORY_SAFETY_BUFFER_PERCENT', 20),

    // Permitir venda com confiança LOW?
    'low_confidence_sell' => (bool) env('INVENTORY_LOW_SELL', false),

    /*
    |--------------------------------------------------------------------------
    | Cache e Refresh
    |--------------------------------------------------------------------------
    */

    // TTL do cache de estoque em tempo real (minutos)
    'stock_cache_ttl_minutes' => (int) env('INVENTORY_CACHE_TTL', 15),

    // Após quantos minutos o snapshot é considerado desatualizado
    'stale_after_minutes' => (int) env('INVENTORY_STALE_AFTER', 30),

    /*
    |--------------------------------------------------------------------------
    | JIT Checkout Verification
    |--------------------------------------------------------------------------
    */

    // Timeout da verificação JIT no checkout (segundos)
    'jit_timeout_seconds' => (int) env('INVENTORY_JIT_TIMEOUT', 3),

    // Idade máxima do snapshot para aceitar fallback no checkout (minutos)
    'jit_max_fallback_age_minutes' => (int) env('INVENTORY_JIT_MAX_FALLBACK_AGE', 120),

    /*
    |--------------------------------------------------------------------------
    | Safety Stock Estatístico
    |--------------------------------------------------------------------------
    */

    // Z-score para cálculo de safety stock (1.65 = 95% service level)
    'z_score' => (float) env('INVENTORY_Z_SCORE', 1.65),

    // Lead time em dias (tempo entre detecção e reposição)
    'lead_time_days' => (float) env('INVENTORY_LEAD_TIME_DAYS', 1.0),

    // Janela de dias para cálculo do desvio padrão
    'demand_history_window_days' => (int) env('INVENTORY_DEMAND_WINDOW', 30),

    // Mínimo de dias de histórico para usar fórmula estatística (senão usa regra dos 50%)
    'min_history_days' => (int) env('INVENTORY_MIN_HISTORY_DAYS', 14),

    /*
    |--------------------------------------------------------------------------
    | Priority Queue / ABC Classification
    |--------------------------------------------------------------------------
    */

    'priority_weights' => [
        'value'      => (float) env('PRIORITY_W_VALUE', 0.5),
        'effort'     => (float) env('PRIORITY_W_EFFORT', 0.2),
        'operational' => (float) env('PRIORITY_W_OPERATIONAL', 0.3),
    ],

    'abc_thresholds' => [
        'a_percentile' => 15,  // Top 15% = Category A
        'b_percentile' => 50,  // 15-50% = Category B
    ],

    'sync_intervals_minutes' => [
        'A' => (int) env('SYNC_INTERVAL_A', 10),
        'B' => (int) env('SYNC_INTERVAL_B', 60),
        'C' => (int) env('SYNC_INTERVAL_C', 360),
    ],
];
