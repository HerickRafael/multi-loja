<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductPrice extends Model
{
    protected $fillable = [
        'product_id',
        'price_full',
        'price_pix',
        'price_boleto',
        'price_card',
        'installments',
        'installment_value',
        'source',
        'extractor_version',
    ];

    protected function casts(): array
    {
        return [
            'price_full'        => 'decimal:2',
            'price_pix'         => 'decimal:2',
            'price_boleto'      => 'decimal:2',
            'price_card'        => 'decimal:2',
            'installment_value' => 'decimal:2',
            'installments'      => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
