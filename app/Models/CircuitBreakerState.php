<?php

namespace App\Models;

use App\Enums\CircuitState;
use Illuminate\Database\Eloquent\Model;

class CircuitBreakerState extends Model
{
    protected $fillable = [
        'service_key',
        'state',
        'failure_count',
        'success_count',
        'total_requests',
        'last_failure_at',
        'opened_at',
        'half_opened_at',
        'last_error',
    ];

    protected function casts(): array
    {
        return [
            'state'           => CircuitState::class,
            'failure_count'   => 'integer',
            'success_count'   => 'integer',
            'total_requests'  => 'integer',
            'last_failure_at' => 'datetime',
            'opened_at'       => 'datetime',
            'half_opened_at'  => 'datetime',
            'last_error'      => 'array',
        ];
    }
}
