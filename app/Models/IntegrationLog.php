<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IntegrationLog extends Model
{
    protected $fillable = [
        'supplier_id',
        'integration_type',
        'action',
        'status',
        'url',
        'response_time_ms',
        'http_status',
        'error_message',
        'context',
    ];

    protected function casts(): array
    {
        return [
            'response_time_ms' => 'integer',
            'http_status'      => 'integer',
            'context'          => 'array',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }
}
