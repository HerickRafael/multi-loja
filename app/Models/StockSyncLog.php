<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockSyncLog extends Model
{
    protected $fillable = [
        'product_id', 'quantity_before', 'quantity_after',
        'confidence_before', 'confidence_after',
        'available_before', 'available_after',
        'variants_data', 'response_time_ms',
        'source', 'success', 'error_message',
    ];

    protected $casts = [
        'variants_data'    => 'array',
        'available_before' => 'boolean',
        'available_after'  => 'boolean',
        'success'          => 'boolean',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
