<?php

namespace App\Models;

use App\Enums\StockConfidence;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventorySnapshot extends Model
{
    protected $fillable = [
        'product_id',
        'variation',
        'available',
        'quantity_observed',
        'confidence',
        'source',
        'signals',
        'extractor_version',
    ];

    protected function casts(): array
    {
        return [
            'available'         => 'boolean',
            'quantity_observed' => 'integer',
            'confidence'        => StockConfidence::class,
            'signals'           => 'array',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function canSell(): bool
    {
        return $this->available && $this->confidence->canSell();
    }

    public function effectiveQuantity(): int
    {
        if (! $this->available || $this->quantity_observed === null) {
            return 0;
        }

        return max(0, (int) floor($this->quantity_observed * $this->confidence->safetyBufferMultiplier()));
    }
}
