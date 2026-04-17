<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class StoreCategory extends Model
{
    protected $fillable = [
        'slug',
        'name',
        'description',
        'image_url',
        'parent_id',
        'position',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'active'   => 'boolean',
            'position' => 'integer',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('position');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'store_category_id');
    }

    public function mappings(): HasMany
    {
        return $this->hasMany(CategoryMapping::class, 'store_category_id');
    }

    public function supplierCategories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'category_mappings', 'store_category_id', 'supplier_category_id')
            ->withTimestamps();
    }

    public function scopeActive($query)
    {
        return $query->where('active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('position')->orderBy('name');
    }
}
