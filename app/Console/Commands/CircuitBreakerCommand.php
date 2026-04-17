<?php

namespace App\Console\Commands;

use App\Enums\CircuitState;
use App\Models\CircuitBreakerState;
use App\Services\CircuitBreaker\CircuitBreaker;
use Illuminate\Console\Command;

class CircuitBreakerCommand extends Command
{
    protected $signature = 'multiloja:circuit-breaker
        {action=status : Ação: status, reset, list}
        {--service= : Service key específica (ex: shipping:frenet)}';

    protected $description = 'Gerencia os circuit breakers do sistema';

    public function handle(CircuitBreaker $circuitBreaker): int
    {
        return match ($this->argument('action')) {
            'status' => $this->showStatus($circuitBreaker),
            'reset'  => $this->resetBreaker($circuitBreaker),
            'list'   => $this->listAll(),
            default  => $this->invalidAction(),
        };
    }

    private function showStatus(CircuitBreaker $circuitBreaker): int
    {
        $serviceKey = $this->option('service');

        if (! $serviceKey) {
            $this->error('--service é obrigatório para action=status');
            return self::FAILURE;
        }

        $status = $circuitBreaker->getStatus($serviceKey);

        $this->table(
            ['Campo', 'Valor'],
            collect($status)->map(fn ($v, $k) => [$k, is_bool($v) ? ($v ? 'Sim' : 'Não') : $v])->values()->toArray()
        );

        return self::SUCCESS;
    }

    private function resetBreaker(CircuitBreaker $circuitBreaker): int
    {
        $serviceKey = $this->option('service');

        if (! $serviceKey) {
            $this->error('--service é obrigatório para action=reset');
            return self::FAILURE;
        }

        if (! $this->confirm("Resetar circuit breaker para '{$serviceKey}'?")) {
            return self::SUCCESS;
        }

        $circuitBreaker->reset($serviceKey);
        $this->info("Circuit breaker '{$serviceKey}' resetado para CLOSED.");

        return self::SUCCESS;
    }

    private function listAll(): int
    {
        $breakers = CircuitBreakerState::all();

        if ($breakers->isEmpty()) {
            $this->info('Nenhum circuit breaker registrado.');
            return self::SUCCESS;
        }

        $this->table(
            ['Service Key', 'Estado', 'Falhas', 'Última Falha', 'Último Sucesso'],
            $breakers->map(fn ($cb) => [
                $cb->service_key,
                $cb->state->value,
                $cb->failure_count,
                $cb->last_failure_at?->diffForHumans() ?? '-',
                $cb->last_success_at?->diffForHumans() ?? '-',
            ])->toArray()
        );

        return self::SUCCESS;
    }

    private function invalidAction(): int
    {
        $this->error("Ação inválida. Use: status, reset, list");
        return self::FAILURE;
    }
}
