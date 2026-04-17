<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CategoryMapping extends Model
{
    protected $fillable = [
        'store_category_id',
        'supplier_category_id',
    ];

    public function storeCategory(): BelongsTo
    {
        return $this->belongsTo(StoreCategory::class, 'store_category_id');
    }

    public function supplierCategory(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'supplier_category_id');
    }
}
