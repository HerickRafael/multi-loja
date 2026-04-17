<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    public const STATUS_NEW = 'novo';
    public const STATUS_AWAITING_PAYMENT = 'aguardando_pagamento';
    public const STATUS_PAID = 'pago';
    public const STATUS_SENT_TO_SUPPLIER = 'enviado_ao_fornecedor';
    public const STATUS_ACCEPTED_BY_SUPPLIER = 'aceito_pelo_fornecedor';
    public const STATUS_INVOICED = 'faturado';
    public const STATUS_SHIPPED = 'enviado';
    public const STATUS_DELIVERED = 'entregue';
    public const STATUS_CANCELED = 'cancelado';
    public const STATUS_OPERATIONAL_FAILURE = 'falha_operacional';

    protected $fillable = [
        'uuid',
        'customer_id',
        'cart_id',
        'shipping_address_id',
        'billing_address_id',
        'status',
        'customer_name',
        'customer_email',
        'customer_phone',
        'currency',
        'subtotal_amount',
        'shipping_amount',
        'total_amount',
        'shipping_provider',
        'shipping_service',
        'shipping_payload',
        'notes',
        'placed_at',
    ];

    protected function casts(): array
    {
        return [
            'subtotal_amount' => 'decimal:2',
            'shipping_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'shipping_payload' => 'array',
            'placed_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }

    public function shippingAddress(): BelongsTo
    {
        return $this->belongsTo(Address::class, 'shipping_address_id');
    }

    public function billingAddress(): BelongsTo
    {
        return $this->belongsTo(Address::class, 'billing_address_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(OrderEvent::class)->latest();
    }

    public static function availableStatuses(): array
    {
        return [
            self::STATUS_NEW,
            self::STATUS_AWAITING_PAYMENT,
            self::STATUS_PAID,
            self::STATUS_SENT_TO_SUPPLIER,
            self::STATUS_ACCEPTED_BY_SUPPLIER,
            self::STATUS_INVOICED,
            self::STATUS_SHIPPED,
            self::STATUS_DELIVERED,
            self::STATUS_CANCELED,
            self::STATUS_OPERATIONAL_FAILURE,
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }
}