<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShippingQuote extends Model
{
    protected $fillable = [
        'product_id',
        'provider',
        'service_name',
        'zip_destination',
        'zip_origin',
        'price',
        'delivery_days',
        'weight_kg',
        'is_free',
        'success',
        'error_message',
        'response_time_ms',
    ];

    protected function casts(): array
    {
        return [
            'price'            => 'decimal:2',
            'weight_kg'        => 'decimal:3',
            'delivery_days'    => 'integer',
            'is_free'          => 'boolean',
            'success'          => 'boolean',
            'response_time_ms' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
