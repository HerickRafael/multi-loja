<?php

namespace App\Models;

use App\Services\Pricing\PriceResolver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductVariation extends Model
{
    protected $fillable = [
        'product_id',
        'sku',
        'name',
        'attributes',
        'price_pix',
        'price_full',
        'price_card',
        'price_boleto',
        'installments',
        'installment_value',
        'stock_quantity',
        'stock_available',
        'weight_grams',
        'image_url',
        'position',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'attributes'      => 'array',
            'price_pix'       => 'decimal:2',
            'price_full'      => 'decimal:2',
            'price_card'      => 'decimal:2',
            'price_boleto'    => 'decimal:2',
            'installment_value' => 'decimal:2',
            'installments'    => 'integer',
            'stock_quantity'  => 'integer',
            'stock_available' => 'boolean',
            'weight_grams'    => 'integer',
            'position'        => 'integer',
            'active'          => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Whether this variation has its own price override.
     */
    public function hasPriceOverride(): bool
    {
        return $this->price_pix !== null
            || $this->price_full !== null
            || $this->price_card !== null;
    }

    /**
     * Resolve prices for this variation.
     * If the variation has price overrides, use them; otherwise fall back to the product's base prices.
     */
    public function resolvedPrices(): array
    {
        return app(PriceResolver::class)->resolveForVariation($this->product, $this);
    }

    /**
     * Effective stock (with safety buffer applied).
     */
    public function effectiveStock(): ?int
    {
        if (! $this->stock_available) {
            return 0;
        }

        // If stock_quantity is not tracked (null with stock_available=true),
        // it means the supplier didn't provide per-variation stock.
        // Return null to indicate "available but quantity unknown".
        if ($this->stock_quantity === null) {
            return null;
        }

        // Zero stock means out of stock
        if ($this->stock_quantity === 0) {
            return 0;
        }

        // Apply a 10% safety buffer for manually-managed variations
        $buffer = max(1, (int) ceil($this->stock_quantity * 0.10));

        return max(0, $this->stock_quantity - $buffer);
    }

    /**
     * Can this variation be sold?
     */
    public function canSell(): bool
    {
        if (! $this->active) {
            return false;
        }

        // If stock is explicitly unavailable
        if ($this->stock_available === false) {
            return false;
        }

        $stock = $this->effectiveStock();

        // null means stock not tracked individually → consider sellable
        // > 0 means has measured stock
        return $stock === null || $stock > 0;
    }

    public function scopeActive($query)
    {
        return $query->where('active', true);
    }

    public function scopeInStock($query)
    {
        return $query->where('stock_available', true)->where('stock_quantity', '>', 0);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('position');
    }
}
