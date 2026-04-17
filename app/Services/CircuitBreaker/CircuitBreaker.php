<?php

namespace App\Services\CircuitBreaker;

use App\Enums\CircuitState;
use App\Models\CircuitBreakerState;
use Illuminate\Support\Facades\Log;

/**
 * Circuit Breaker genérico para proteger integrações externas.
 *
 * Estados:
 * - CLOSED:    tudo normal, requisições passam
 * - OPEN:      muitas falhas → bloqueia requisições por N segundos
 * - HALF_OPEN: testando se o serviço voltou → permite poucas requisições
 *
 * Quando abrir (CLOSED → OPEN):
 *   failure_count >= threshold
 *
 * Quando testar (OPEN → HALF_OPEN):
 *   Passou recovery_timeout desde abertura
 *
 * Quando fechar (HALF_OPEN → CLOSED):
 *   N sucessos consecutivos em half_open
 *
 * Quando reabrir (HALF_OPEN → OPEN):
 *   Qualquer falha em half_open
 */
class CircuitBreaker
{
    private readonly int $failureThreshold;
    private readonly int $recoveryTimeout;
    private readonly int $halfOpenMaxAttempts;
    private readonly int $backoffBase;
    private readonly int $backoffMax;
    private readonly int $backoffJitter;

    public function __construct()
    {
        $this->failureThreshold   = (int) config('CB_FAILURE_THRESHOLD', env('CB_FAILURE_THRESHOLD', 5));
        $this->recoveryTimeout    = (int) config('CB_RECOVERY_TIMEOUT_SECONDS', env('CB_RECOVERY_TIMEOUT_SECONDS', 300));
        $this->halfOpenMaxAttempts = (int) config('CB_HALF_OPEN_MAX_ATTEMPTS', env('CB_HALF_OPEN_MAX_ATTEMPTS', 2));
        $this->backoffBase        = (int) config('CB_BACKOFF_BASE_SECONDS', env('CB_BACKOFF_BASE_SECONDS', 30));
        $this->backoffMax         = (int) config('CB_BACKOFF_MAX_SECONDS', env('CB_BACKOFF_MAX_SECONDS', 600));
        $this->backoffJitter      = (int) config('CB_BACKOFF_JITTER_SECONDS', env('CB_BACKOFF_JITTER_SECONDS', 15));
    }

    /**
     * Executa uma callable protegida pelo circuit breaker.
     *
     * @param  string    $serviceKey  Identificador do serviço
     * @param  callable  $action      Ação a executar se circuito OK
     * @param  callable|null $fallback  Fallback se circuito aberto
     * @return array{result: mixed, source: string} result + source (realtime|fallback)
     */
    public function execute(string $serviceKey, callable $action, ?callable $fallback = null): array
    {
        if (! $this->isAvailable($serviceKey)) {
            Log::info("[CircuitBreaker] Circuit OPEN for {$serviceKey}, using fallback");

            if ($fallback !== null) {
                return ['result' => $fallback(), 'source' => 'fallback'];
            }

            throw new \RuntimeException("Service {$serviceKey} is unavailable (circuit open) and no fallback provided.");
        }

        try {
            $result = $action();
            $this->recordSuccess($serviceKey);

            return ['result' => $result, 'source' => 'realtime'];
        } catch (\Throwable $e) {
            $this->recordFailure($serviceKey, $e->getMessage());

            if ($fallback !== null) {
                Log::warning("[CircuitBreaker] Action failed for {$serviceKey}, using fallback", [
                    'error' => $e->getMessage(),
                ]);

                return ['result' => $fallback(), 'source' => 'fallback'];
            }

            throw $e;
        }
    }

    /**
     * Verifica se o serviço pode receber requisições.
     */
    public function isAvailable(string $serviceKey): bool
    {
        $state = $this->getState($serviceKey);

        return match ($state->state) {
            CircuitState::CLOSED    => true,
            CircuitState::HALF_OPEN => $state->success_count < $this->halfOpenMaxAttempts,
            CircuitState::OPEN      => $this->shouldTransitionToHalfOpen($state),
        };
    }

    /**
     * Registra sucesso de uma requisição.
     */
    public function recordSuccess(string $serviceKey): void
    {
        $state = $this->getState($serviceKey);
        $state->total_requests++;

        match ($state->state) {
            CircuitState::CLOSED => $state->update([
                'failure_count'  => 0,
                'success_count'  => $state->success_count + 1,
                'total_requests' => $state->total_requests,
            ]),

            CircuitState::HALF_OPEN => $this->handleHalfOpenSuccess($state),

            CircuitState::OPEN => null, // não deveria chegar aqui
        };
    }

    /**
     * Registra falha de uma requisição.
     */
    public function recordFailure(string $serviceKey, string $error = ''): void
    {
        $state = $this->getState($serviceKey);
        $state->total_requests++;

        $errorData = [
            'message'   => mb_substr($error, 0, 500),
            'timestamp' => now()->toIso8601String(),
        ];

        match ($state->state) {
            CircuitState::CLOSED    => $this->handleClosedFailure($state, $errorData),
            CircuitState::HALF_OPEN => $this->transitionToOpen($state, $errorData),
            CircuitState::OPEN      => null,
        };
    }

    /**
     * Retorna o estado atual de um serviço.
     */
    public function getStatus(string $serviceKey): array
    {
        $state = $this->getState($serviceKey);

        return [
            'service_key'    => $serviceKey,
            'state'          => $state->state->value,
            'failure_count'  => $state->failure_count,
            'success_count'  => $state->success_count,
            'total_requests' => $state->total_requests,
            'last_failure'   => $state->last_failure_at?->toIso8601String(),
            'opened_at'      => $state->opened_at?->toIso8601String(),
        ];
    }

    /**
     * Reset manual (admin).
     */
    public function reset(string $serviceKey): void
    {
        $this->getState($serviceKey)->update([
            'state'           => CircuitState::CLOSED,
            'failure_count'   => 0,
            'success_count'   => 0,
            'last_failure_at' => null,
            'opened_at'       => null,
            'half_opened_at'  => null,
            'last_error'      => null,
        ]);

        Log::info("[CircuitBreaker] Manual reset", ['service' => $serviceKey]);
    }

    // ─── Internal ────────────────────────────────────────────────

    private function getState(string $serviceKey): CircuitBreakerState
    {
        return CircuitBreakerState::firstOrCreate(
            ['service_key' => $serviceKey],
            ['state' => CircuitState::CLOSED],
        );
    }

    private function handleClosedFailure(CircuitBreakerState $state, array $errorData): void
    {
        $newCount = $state->failure_count + 1;

        if ($newCount >= $this->failureThreshold) {
            $this->transitionToOpen($state, $errorData);
        } else {
            $state->update([
                'failure_count'  => $newCount,
                'total_requests' => $state->total_requests,
                'last_failure_at' => now(),
                'last_error'     => $errorData,
            ]);
        }
    }

    private function handleHalfOpenSuccess(CircuitBreakerState $state): void
    {
        $newSuccessCount = $state->success_count + 1;

        if ($newSuccessCount >= $this->halfOpenMaxAttempts) {
            // Recuperou → fechar circuito
            $state->update([
                'state'          => CircuitState::CLOSED,
                'failure_count'  => 0,
                'success_count'  => 0,
                'total_requests' => $state->total_requests,
                'opened_at'      => null,
                'half_opened_at' => null,
            ]);

            Log::info("[CircuitBreaker] Circuit closed (recovered)", ['service' => $state->service_key]);
        } else {
            $state->update([
                'success_count'  => $newSuccessCount,
                'total_requests' => $state->total_requests,
            ]);
        }
    }

    private function transitionToOpen(CircuitBreakerState $state, array $errorData): void
    {
        $state->update([
            'state'           => CircuitState::OPEN,
            'failure_count'   => $state->failure_count + 1,
            'success_count'   => 0,
            'total_requests'  => $state->total_requests,
            'last_failure_at' => now(),
            'opened_at'       => now(),
            'last_error'      => $errorData,
        ]);

        Log::warning("[CircuitBreaker] Circuit OPENED", [
            'service'  => $state->service_key,
            'failures' => $state->failure_count + 1,
            'error'    => $errorData['message'] ?? '',
        ]);
    }

    private function shouldTransitionToHalfOpen(CircuitBreakerState $state): bool
    {
        if ($state->opened_at === null) {
            return false;
        }

        $delay = $this->getRecoveryDelay($state);

        if ($state->opened_at->addSeconds($delay)->isPast()) {
            $state->update([
                'state'          => CircuitState::HALF_OPEN,
                'success_count'  => 0,
                'half_opened_at' => now(),
            ]);

            Log::info("[CircuitBreaker] Circuit half-opened (testing)", [
                'service' => $state->service_key,
                'delay_used' => $delay,
            ]);

            return true;
        }

        return false;
    }

    /**
     * Exponential backoff com jitter para recovery.
     * min(base * 2^(failures-threshold), max) + random(0, jitter)
     */
    private function getRecoveryDelay(CircuitBreakerState $state): int
    {
        $attempt = max(0, $state->failure_count - $this->failureThreshold);
        $exponential = min(
            $this->backoffBase * (2 ** $attempt),
            $this->backoffMax,
        );
        $jitter = $this->backoffJitter > 0 ? random_int(0, $this->backoffJitter) : 0;

        return (int) $exponential + $jitter;
    }
}
