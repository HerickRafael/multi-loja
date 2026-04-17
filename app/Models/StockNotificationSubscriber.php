<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockNotificationSubscriber extends Model
{
    protected $fillable = [
        'product_id',
        'customer_id',
        'email',
        'notified_at',
    ];

    protected $casts = [
        'notified_at' => 'datetime',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * Subscribers aguardando notificação para um produto.
     */
    public function scopePending($query)
    {
        return $query->whereNull('notified_at');
    }
}
