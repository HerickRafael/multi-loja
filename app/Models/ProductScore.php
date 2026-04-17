<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductScore extends Model
{
    protected $fillable = [
        'product_id',
        'value_score',
        'effort_score',
        'operational_impact',
        'priority_score',
        'abc_category',
        'next_sync_at',
        'recalculated_at',
    ];

    protected function casts(): array
    {
        return [
            'value_score' => 'float',
            'effort_score' => 'float',
            'operational_impact' => 'float',
            'priority_score' => 'float',
            'next_sync_at' => 'datetime',
            'recalculated_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Get sync interval in minutes based on ABC category.
     */
    public function syncIntervalMinutes(): int
    {
        $intervals = config('inventory.sync_intervals_minutes', [
            'A' => 10, 'B' => 60, 'C' => 360,
        ]);

        return $intervals[$this->abc_category] ?? 360;
    }
}
