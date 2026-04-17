<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductDemandHistory extends Model
{
    protected $table = 'product_demand_history';

    protected $fillable = [
        'product_id',
        'date',
        'quantity_sold',
        'quantity_returned',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'quantity_sold' => 'integer',
            'quantity_returned' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Net demand for the day (sales minus returns).
     */
    public function netDemand(): int
    {
        return max(0, $this->quantity_sold - $this->quantity_returned);
    }
}
