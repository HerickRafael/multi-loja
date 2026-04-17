<?php

namespace App\Console\Commands;

use App\Models\CircuitBreakerState;
use App\Services\CircuitBreaker\CircuitBreaker;
use Illuminate\Console\Command;

class CircuitBreakerCheckCommand extends Command
{
    protected $signature = 'multiloja:circuit-breaker-check';
    protected $description = 'Verifica saúde dos circuit breakers e tenta recuperar os abertos';

    public function handle(CircuitBreaker $circuitBreaker): int
    {
        $states = CircuitBreakerState::where('state', '!=', 'closed')->get();

        if ($states->isEmpty()) {
            $this->info('All circuit breakers are closed.');
            return self::SUCCESS;
        }

        foreach ($states as $state) {
            $this->line("Checking {$state->service_key}: {$state->state} (failures: {$state->failure_count})");

            // If half-open timeout has passed, the next real request will test it
            // Here we just log the status for visibility
            if ($state->state === 'open' && $state->last_failure_at) {
                $recoveryDelay = config('circuit_breaker.recovery_time', 300);
                $readyAt = $state->last_failure_at->addSeconds($recoveryDelay);

                if (now()->gte($readyAt)) {
                    $this->info("  → Ready for half-open probe");
                } else {
                    $this->warn("  → Recovery at {$readyAt->format('H:i:s')}");
                }
            }
        }

        return self::SUCCESS;
    }
}
