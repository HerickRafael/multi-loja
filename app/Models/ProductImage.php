<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class ProductImage extends Model
{
    protected $fillable = [
        'product_id',
        'path',
        'disk',
        'alt',
        'position',
        'is_cover',
    ];

    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'is_cover' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Resolve the public URL for this image.
     * External URLs (from scraping) are returned as-is.
     * Local uploads use Storage::url().
     */
    public function getUrlAttribute(): string
    {
        if ($this->disk === 'external') {
            return $this->path;
        }

        return Storage::disk($this->disk)->url($this->path);
    }

    public function scopeCover($query)
    {
        return $query->where('is_cover', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('position');
    }
}
