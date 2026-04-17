<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Collection;

class Product extends Model
{
    protected $fillable = [
        'supplier_id',
        'category_id',
        'store_category_id',
        'external_id',
        'slug',
        'url',
        'name',
        'supplier_code',
        'supplier_ref',
        'brand',
        'description',
        'images',
        'variations',
        'content_hash',
        'extractor_version',
        'active',
        'managed_manually',
    ];

    protected function casts(): array
    {
        return [
            'images'            => 'array',
            'variations'         => 'array',
            'active'             => 'boolean',
            'managed_manually'   => 'boolean',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function storeCategory(): BelongsTo
    {
        return $this->belongsTo(StoreCategory::class);
    }

    public function prices(): HasMany
    {
        return $this->hasMany(ProductPrice::class);
    }

    public function latestPrice(): HasOne
    {
        return $this->hasOne(ProductPrice::class)->latestOfMany();
    }

    public function inventorySnapshots(): HasMany
    {
        return $this->hasMany(InventorySnapshot::class);
    }

    public function latestInventory(): HasOne
    {
        return $this->hasOne(InventorySnapshot::class)->latestOfMany();
    }

    // ── New relational images & variations ────────────────────────

    public function productImages(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('position');
    }

    public function coverImage(): HasOne
    {
        return $this->hasOne(ProductImage::class)
            ->where('is_cover', true)
            ->latest('id');
    }

    public function productVariations(): HasMany
    {
        return $this->hasMany(ProductVariation::class)->orderBy('position');
    }

    public function activeVariations(): HasMany
    {
        return $this->hasMany(ProductVariation::class)
            ->where('active', true)
            ->orderBy('position');
    }

    // ── Helpers ───────────────────────────────────────────────────

    /**
     * Can this product be sold?
     * Products with variations: at least one variation must be sellable.
     * Products without variations: rely on latest inventory snapshot.
     */
    public function canSell(): bool
    {
        if (! $this->active) {
            return false;
        }

        $variations = $this->relationLoaded('activeVariations')
            ? $this->activeVariations
            : $this->activeVariations()->get();

        if ($variations->isNotEmpty()) {
            return $variations->contains(fn (ProductVariation $v) => $v->canSell());
        }

        $inventory = $this->relationLoaded('latestInventory')
            ? $this->latestInventory
            : $this->latestInventory()->first();

        return ! $inventory || $inventory->canSell();
    }

    /**
     * Scope: only products that can be sold.
     * Filters out products where all variations are dead OR base inventory is unavailable.
     * A variation is sellable when stock_available=true AND (stock_quantity is null OR stock_quantity >= 2).
     */
    public function scopeSellable($query)
    {
        return $query->where(function ($q) {
            $q->whereHas('activeVariations', fn ($vq) => $vq
                ->where('stock_available', true)
                ->where(function ($sq) {
                    // qty null = not tracked, considered available
                    // qty >= 2 = survives 10% safety buffer
                    $sq->whereNull('stock_quantity')
                       ->orWhere('stock_quantity', '>=', 2);
                })
            )
            ->orWhere(function ($nq) {
                $nq->whereDoesntHave('activeVariations')
                   ->where(function ($iq) {
                       $iq->whereDoesntHave('latestInventory')
                          ->orWhereHas('latestInventory', fn ($inv) => $inv
                              ->where('available', true));
                   });
            });
        });
    }

    public function hasVariations(): bool
    {
        if ($this->relationLoaded('productVariations')) {
            return $this->productVariations->isNotEmpty();
        }

        return $this->productVariations()->exists();
    }

    /**
     * All displayable image URLs (prefers relational images, falls back to JSONB).
     */
    public function allImageUrls(): array
    {
        if ($this->relationLoaded('productImages') && $this->productImages->isNotEmpty()) {
            return $this->productImages->map(fn (ProductImage $img) => $img->url)->all();
        }

        if ($this->productImages()->exists()) {
            return $this->productImages()->ordered()->pluck('path')->all();
        }

        return is_array($this->images) ? $this->images : [];
    }

    /**
     * Cover image URL.
     */
    public function coverImageUrl(): ?string
    {
        $urls = $this->allImageUrls();

        return $urls[0] ?? null;
    }

    /**
     * Resolve preços finais com margem aplicada.
     */
    public function resolvedPrices(?ProductVariation $variation = null): array
    {
        if ($variation) {
            return app(\App\Services\Pricing\PriceResolver::class)->resolveForVariation($this, $variation);
        }

        return app(\App\Services\Pricing\PriceResolver::class)->resolve($this);
    }
}
