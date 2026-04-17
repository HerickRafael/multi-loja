<?php

namespace App\Enums;

enum StockConfidence: string
{
    case HIGH   = 'high';
    case MEDIUM = 'medium';
    case LOW    = 'low';

    public function canSell(): bool
    {
        return match ($this) {
            self::HIGH   => true,
            self::MEDIUM => true,
            self::LOW    => (bool) config('inventory.low_confidence_sell', false),
        };
    }

    public function safetyBufferMultiplier(): float
    {
        return match ($this) {
            self::HIGH   => 1.0 - (config('inventory.safety_buffer_percent', 20) / 100),
            self::MEDIUM => 1.0 - (config('inventory.safety_buffer_percent', 20) / 100) - 0.10,
            self::LOW    => 0.0,
        };
    }
}
