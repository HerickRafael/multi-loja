<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScrapingJob extends Model
{
    protected $fillable = [
        'supplier_id',
        'url',
        'page_type',
        'status',
        'content_hash',
        'attempts',
        'max_attempts',
        'last_error',
        'last_attempted_at',
        'next_attempt_at',
    ];

    protected function casts(): array
    {
        return [
            'attempts'          => 'integer',
            'max_attempts'      => 'integer',
            'last_attempted_at' => 'datetime',
            'next_attempt_at'   => 'datetime',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function shouldRetry(): bool
    {
        return $this->status === 'failed'
            && $this->attempts < $this->max_attempts;
    }

    public function markProcessing(): void
    {
        $this->update([
            'status'            => 'processing',
            'attempts'          => $this->attempts + 1,
            'last_attempted_at' => now(),
        ]);
    }

    public function markDone(string $contentHash): void
    {
        $this->update([
            'status'       => 'done',
            'content_hash' => $contentHash,
            'last_error'   => null,
        ]);
    }

    public function markFailed(string $error): void
    {
        $shouldRetry = $this->attempts < $this->max_attempts;

        $this->update([
            'status'          => $shouldRetry ? 'pending' : 'failed',
            'last_error'      => $error,
            'next_attempt_at' => now()->addMinutes(5 * $this->attempts),
        ]);
    }
}
