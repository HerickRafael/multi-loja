<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockAlert extends Model
{
    protected $fillable = [
        'product_id', 'type', 'severity', 'message', 'context', 'resolved', 'resolved_at',
    ];

    protected $casts = [
        'context'     => 'array',
        'resolved'    => 'boolean',
        'resolved_at' => 'datetime',
    ];

    public const TYPE_LOW_STOCK = 'low_stock';
    public const TYPE_OUT_OF_STOCK = 'out_of_stock';
    public const TYPE_BACK_IN_STOCK = 'back_in_stock';
    public const TYPE_PRICE_CHANGE = 'price_change';
    public const TYPE_SYNC_FAILED = 'sync_failed';

    public const SEVERITY_INFO = 'info';
    public const SEVERITY_WARNING = 'warning';
    public const SEVERITY_CRITICAL = 'critical';

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function scopeUnresolved($query)
    {
        return $query->where('resolved', false);
    }

    public function scopeCritical($query)
    {
        return $query->where('severity', self::SEVERITY_CRITICAL);
    }

    public function resolve(): void
    {
        $this->update(['resolved' => true, 'resolved_at' => now()]);
    }
}
