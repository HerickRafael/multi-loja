<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Supplier extends Model
{
    protected $fillable = [
        'slug',
        'name',
        'base_url',
        'enabled',
        'shipping_enabled',
        'shipping_compare_only',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'enabled'              => 'boolean',
            'shipping_enabled'     => 'boolean',
            'shipping_compare_only' => 'boolean',
            'meta'                 => 'array',
        ];
    }

    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function scrapingJobs(): HasMany
    {
        return $this->hasMany(ScrapingJob::class);
    }

    public function integrationLogs(): HasMany
    {
        return $this->hasMany(IntegrationLog::class);
    }
}
