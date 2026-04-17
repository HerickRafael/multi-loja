<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Fornecedores Registrados
    |--------------------------------------------------------------------------
    |
    | Cada fornecedor possui um adapter dedicado. A chave é o slug único.
    | O sistema trata TODOS os fornecedores como fontes externas não confiáveis.
    |
    */

    'adapters' => [
        'litoral' => [
            'name'     => 'Litoral Moda Intima',
            'driver'   => \App\Services\Supplier\Litoral\LitoralAdapter::class,
            'enabled'  => env('LITORAL_ENABLED', true),
            'base_url' => env('LITORAL_BASE_URL', 'https://www.litoralmodaintima.com.br'),

            'crawl' => [
                'delay_ms'       => (int) env('LITORAL_CRAWL_DELAY_MS', 1500),
                'max_concurrent' => 1,
                'user_agent'     => 'MultilojaBot/1.0 (+https://multiloja.com.br/bot)',
                'respect_robots' => true,
                'sitemap_urls'   => [
                    'categories' => '/sitemap/category.xml',
                    'products'   => '/sitemap/product.xml',
                ],
            ],

            'shipping' => [
                'enabled'      => env('LITORAL_SHIPPING_ENABLED', false),
                'compare_only' => env('LITORAL_SHIPPING_COMPARE_ONLY', true),
            ],

            'extractors' => [
                'product'  => \App\Services\Supplier\Litoral\LitoralProductExtractor::class,
                'category' => \App\Services\Supplier\Litoral\LitoralCategoryExtractor::class,
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Padrões globais de crawling
    |--------------------------------------------------------------------------
    */

    'defaults' => [
        'timeout_seconds'   => 30,
        'retries'           => 2,
        'retry_delay_ms'    => 3000,
        'cache_ttl_minutes' => 60,
    ],
];
