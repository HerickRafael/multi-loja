<?php

return [

    'cart' => [
        'session_key' => env('STOREFRONT_CART_SESSION_KEY', 'storefront_cart_token'),
        'abandon_after_hours' => (int) env('STOREFRONT_CART_ABANDON_AFTER_HOURS', 72),
    ],

    'catalog' => [
        'default_weight_kg' => (float) env('DEFAULT_PRODUCT_WEIGHT_KG', 0.300),
        'default_width_cm' => (int) env('DEFAULT_PRODUCT_WIDTH_CM', 16),
        'default_height_cm' => (int) env('DEFAULT_PRODUCT_HEIGHT_CM', 4),
        'default_length_cm' => (int) env('DEFAULT_PRODUCT_LENGTH_CM', 24),
    ],

    /*
    |--------------------------------------------------------------------------
    | Margem de Lucro (%)
    |--------------------------------------------------------------------------
    | Margem aplicada sobre os preços do fornecedor.
    | Ex: 30 = adiciona 30% ao preço original.
    | Pode ser sobrescrito por produto via preço manual (source='manual').
    */
    'margin_percent' => (float) env('MULTILOJA_MARGIN_PERCENT', 0),

    'payments' => [
        'mercado_pago' => [
            'enabled' => (bool) env('MERCADO_PAGO_ENABLED', false),
            'access_token' => env('MERCADO_PAGO_ACCESS_TOKEN'),
            'public_key' => env('MERCADO_PAGO_PUBLIC_KEY'),
            'webhook_token' => env('MERCADO_PAGO_WEBHOOK_TOKEN'),
            'statement_descriptor' => env('MERCADO_PAGO_STATEMENT_DESCRIPTOR', 'MULTILOJA'),
            'sponsor_id' => env('MERCADO_PAGO_SPONSOR_ID'),
        ],
    ],
];