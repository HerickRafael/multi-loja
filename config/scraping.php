<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Proxies
    |--------------------------------------------------------------------------
    | Lista de proxies disponíveis. Pode ser complementada pela env PROXY_URLS
    | (separado por vírgula). Formato: protocol://host:port
    | tier: 'datacenter' ou 'residential'
    */
    'proxies' => [
        // ['url' => 'http://proxy1:8080', 'tier' => 'datacenter'],
    ],

    'proxy_urls' => env('PROXY_URLS', ''),

    /*
    |--------------------------------------------------------------------------
    | Proxy Cooldown
    |--------------------------------------------------------------------------
    | Tempo em segundos que um proxy fica em cooldown após falha.
    */
    'proxy_cooldown_seconds' => (int) env('PROXY_COOLDOWN_SECONDS', 300),

    /*
    |--------------------------------------------------------------------------
    | Rate Limits (requests por minuto por domínio)
    |--------------------------------------------------------------------------
    */
    'default_rate_limit' => (int) env('SCRAPING_RATE_LIMIT', 30),

    'rate_limits' => [
        'www.lfrota.com.br' => (int) env('LITORAL_RATE_LIMIT', 30),
    ],

    /*
    |--------------------------------------------------------------------------
    | Timeouts
    |--------------------------------------------------------------------------
    */
    'timeout_checkout' => (int) env('SCRAPING_TIMEOUT_CHECKOUT', 3),
    'timeout_batch' => (int) env('SCRAPING_TIMEOUT_BATCH', 15),

    /*
    |--------------------------------------------------------------------------
    | Retry
    |--------------------------------------------------------------------------
    */
    'max_retries' => (int) env('SCRAPING_MAX_RETRIES', 2),

    /*
    |--------------------------------------------------------------------------
    | Job Backoff (segundos) — usado por ExtractProductJob e CrawlSupplierJob
    |--------------------------------------------------------------------------
    */
    'job_backoff' => [10, 30, 90],

];
