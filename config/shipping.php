<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Provedor Principal de Frete (interno / autoritativo)
    |--------------------------------------------------------------------------
    |
    | Este é o sistema que DECIDE o frete no checkout.
    | O fornecedor NUNCA decide — apenas compara.
    |
    */

    'primary_provider' => env('SHIPPING_PRIMARY_PROVIDER', 'litoral'),

    'providers' => [

        'litoral' => [
            'driver'   => \App\Services\Shipping\Providers\LitoralShippingProvider::class,
            'enabled'  => env('LITORAL_SHIPPING_ENABLED', true),
            'base_url' => env('LITORAL_BASE_URL', 'https://www.litoralmodaintima.com.br'),
            'timeout'  => (int) env('LITORAL_SHIPPING_TIMEOUT', 6),
            'max_items_for_quote' => (int) env('LITORAL_SHIPPING_MAX_ITEMS_FOR_QUOTE', 3),
        ],

        'frenet' => [
            'driver'     => \App\Services\Shipping\Providers\FrenetProvider::class,
            'token'      => env('FRENET_TOKEN'),
            'seller_cep' => env('FRENET_SELLER_CEP', '11450240'),
            'timeout'    => 6,
        ],

        'correios' => [
            'driver'     => \App\Services\Shipping\Providers\CorreiosProvider::class,
            'cnpj'       => env('CORREIOS_CNPJ'),
            'contract'   => env('CORREIOS_CONTRACT'),
            'password'   => env('CORREIOS_PASSWORD'),
            'sender_cep' => env('CORREIOS_SENDER_CEP', '11450240'),
            'timeout'    => 4,
        ],

        'contingency' => [
            'driver' => \App\Services\Shipping\Providers\ContingencyProvider::class,
            'enabled' => env('SHIPPING_CONTINGENCY_ENABLED', true),
            'economy_label' => env('SHIPPING_CONTINGENCY_ECONOMY_LABEL', 'Entrega economica operacional'),
            'express_label' => env('SHIPPING_CONTINGENCY_EXPRESS_LABEL', 'Entrega expressa operacional'),
            'economy_base' => (float) env('SHIPPING_CONTINGENCY_ECONOMY_BASE', 19.90),
            'express_base' => (float) env('SHIPPING_CONTINGENCY_EXPRESS_BASE', 31.90),
            'economy_days' => (int) env('SHIPPING_CONTINGENCY_ECONOMY_DAYS', 5),
            'express_days' => (int) env('SHIPPING_CONTINGENCY_EXPRESS_DAYS', 3),
            'per_item' => (float) env('SHIPPING_CONTINGENCY_PER_ITEM', 2.50),
            'per_item_express' => (float) env('SHIPPING_CONTINGENCY_PER_ITEM_EXPRESS', 3.50),
            'per_additional_kg' => (float) env('SHIPPING_CONTINGENCY_PER_ADDITIONAL_KG', 7.50),
            'per_additional_kg_express' => (float) env('SHIPPING_CONTINGENCY_PER_ADDITIONAL_KG_EXPRESS', 10.50),
            'regional_surcharge' => (float) env('SHIPPING_CONTINGENCY_REGIONAL_SURCHARGE', 3.50),
            'regional_surcharge_express' => (float) env('SHIPPING_CONTINGENCY_REGIONAL_SURCHARGE_EXPRESS', 4.50),
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Fallback Order
    |--------------------------------------------------------------------------
    |
    | Se o provider principal falhar, tenta o próximo na lista.
    | Se TODOS falharem → checkout bloqueado.
    |
    */

    'fallback_order' => ['litoral', 'contingency', 'frenet', 'correios'],

    /*
    |--------------------------------------------------------------------------
    | Supplier Shipping (opcional / comparação)
    |--------------------------------------------------------------------------
    */

    'supplier_comparison' => [
        'enabled'             => env('LITORAL_SHIPPING_ENABLED', false),
        'log_divergence'      => true,
        'divergence_threshold' => 20, // porcentagem de diferença que gera alerta
    ],

    /*
    |--------------------------------------------------------------------------
    | Frete Grátis
    |--------------------------------------------------------------------------
    */

    'free_shipping' => [
        'enabled'       => true,
        'min_amount'    => 249.90,
        'service_codes' => ['PAC'], // apenas PAC grátis acima do mínimo
    ],
];
