@extends('layouts.admin')

@section('title', 'Frete — Admin Multiloja')
@section('page-title', 'Frete')

@section('content')
@php
    $total24h = (int) $providers->sum('total');
    $success24h = (int) $providers->sum('success_count');
    $rate24h = $total24h > 0 ? round(($success24h / $total24h) * 100, 1) : 100;
@endphp

<div class="adm-kpi-grid" style="grid-template-columns:repeat(3,1fr)">
    <div class="adm-kpi"><div class="adm-kpi-value">{{ $total24h }}</div><div class="adm-kpi-label">Cotações 24h</div></div>
    <div class="adm-kpi"><div class="adm-kpi-value">{{ $rate24h }}%</div><div class="adm-kpi-label">Taxa de sucesso</div></div>
    <div class="adm-kpi"><div class="adm-kpi-value">{{ $shippingCb->count() }}</div><div class="adm-kpi-label">Circuit breakers</div></div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:16px" class="ship-grid">
    <div class="adm-card">
        <div class="adm-card-header">Teste rápido de frete</div>
        <div class="adm-card-body">
            <form method="POST" action="{{ route('admin.shipping.test') }}" style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
                @csrf
                <div>
                    <label class="text-xs text-muted">CEP destino (8 dígitos)</label>
                    <input class="adm-input" name="zip_code" value="{{ old('zip_code') }}" placeholder="95590000" required>
                </div>
                <div>
                    <label class="text-xs text-muted">Peso (kg)</label>
                    <input class="adm-input" name="weight_kg" type="number" step="0.001" min="0.01" value="{{ old('weight_kg', '0.4') }}" required>
                </div>
                <div>
                    <label class="text-xs text-muted">Preço</label>
                    <input class="adm-input" name="price" type="number" step="0.01" min="0" value="{{ old('price', '99.90') }}" required>
                </div>
                <div>
                    <label class="text-xs text-muted">Quantidade</label>
                    <input class="adm-input" name="quantity" type="number" min="1" value="{{ old('quantity', '1') }}" required>
                </div>
                <div style="grid-column:1 / -1">
                    <button class="adm-btn adm-btn-primary" type="submit">Executar teste</button>
                </div>
            </form>

            @if($testResult)
                <hr style="margin:14px 0;border:none;border-top:1px solid var(--adm-gray-100)">
                @if($testResult['ok'])
                    <div class="text-sm" style="font-weight:600;margin-bottom:8px">Resultado ({{ $testResult['provider'] ?? 'n/a' }})</div>
                    <div style="max-height:220px;overflow:auto">
                        <table class="adm-table">
                            <thead><tr><th>Serviço</th><th>Preço</th><th>Dias</th></tr></thead>
                            <tbody>
                                @forelse(($testResult['quotes'] ?? []) as $q)
                                    <tr>
                                        <td>{{ $q['service_name'] ?? ($q['service'] ?? 'Serviço') }}</td>
                                        <td>R$ {{ number_format((float) ($q['price'] ?? 0), 2, ',', '.') }}</td>
                                        <td>{{ $q['delivery_days'] ?? '—' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="text-muted">Sem cotações retornadas.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="adm-badge adm-badge-red">Falha no teste: {{ $testResult['error'] ?? 'Erro desconhecido' }}</div>
                @endif
            @endif
        </div>
    </div>

    <div class="adm-card">
        <div class="adm-card-header">Circuit breakers de frete</div>
        <div class="adm-card-body" style="padding:0;overflow:auto;max-height:340px">
            <table class="adm-table">
                <thead><tr><th>Serviço</th><th>Estado</th><th></th></tr></thead>
                <tbody>
                    @forelse($shippingCb as $cb)
                        <tr>
                            <td style="font-family:monospace">{{ $cb->service_key }}</td>
                            <td>
                                <span class="adm-badge {{ $cb->state->value === 'closed' ? 'adm-badge-green' : ($cb->state->value === 'open' ? 'adm-badge-red' : 'adm-badge-orange') }}">{{ $cb->state->value }}</span>
                            </td>
                            <td>
                                <form method="POST" action="{{ route('admin.shipping.cb.reset', ['serviceKey' => $cb->service_key]) }}">
                                    @csrf
                                    <button class="adm-btn adm-btn-light" style="padding:4px 8px">Resetar</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-muted">Sem registros.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="adm-card">
    <div class="adm-card-header">Desempenho por provider (24h)</div>
    <div class="adm-card-body" style="padding:0;overflow-x:auto">
        <table class="adm-table">
            <thead><tr><th>Provider</th><th>Total</th><th>Sucesso</th><th>Taxa</th><th>Latência média</th></tr></thead>
            <tbody>
                @forelse($providers as $p)
                    @php $rate = (int) $p->total > 0 ? round(((int)$p->success_count / (int)$p->total) * 100, 1) : 0; @endphp
                    <tr>
                        <td>{{ $p->provider }}</td>
                        <td>{{ $p->total }}</td>
                        <td>{{ $p->success_count }}</td>
                        <td>{{ $rate }}%</td>
                        <td>{{ $p->avg_ms ? round((float)$p->avg_ms) . 'ms' : '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-muted">Sem cotações nas últimas 24h.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="adm-card">
    <div class="adm-card-header">Serviços mais usados (24h)</div>
    <div class="adm-card-body" style="padding:0;overflow-x:auto">
        <table class="adm-table">
            <thead><tr><th>Serviço</th><th>Total</th><th>Preço médio</th><th>Prazo médio</th></tr></thead>
            <tbody>
                @forelse($services as $s)
                    <tr>
                        <td>{{ $s->service_name }}</td>
                        <td>{{ $s->total }}</td>
                        <td>R$ {{ number_format((float) $s->avg_price, 2, ',', '.') }}</td>
                        <td>{{ round((float) $s->avg_days, 1) }} dias</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-muted">Sem dados.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="adm-card">
    <div class="adm-card-header">Cotações recentes</div>
    <div class="adm-card-body" style="padding:0;overflow-x:auto;max-height:360px;overflow-y:auto">
        <table class="adm-table">
            <thead><tr><th>Quando</th><th>Provider</th><th>Serviço</th><th>CEP</th><th>Preço</th><th>Status</th><th>Tempo</th></tr></thead>
            <tbody>
                @forelse($recentQuotes as $q)
                    <tr>
                        <td class="text-xs text-muted">{{ $q->created_at->format('d/m H:i') }}</td>
                        <td>{{ $q->provider }}</td>
                        <td>{{ $q->service_name }}</td>
                        <td>{{ $q->zip_destination }}</td>
                        <td>{{ $q->success ? ('R$ '.number_format((float) $q->price, 2, ',', '.')) : '—' }}</td>
                        <td><span class="adm-badge {{ $q->success ? 'adm-badge-green' : 'adm-badge-red' }}">{{ $q->success ? 'OK' : 'Erro' }}</span></td>
                        <td>{{ $q->response_time_ms ? $q->response_time_ms.'ms' : '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-muted">Sem histórico de cotações.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<style>
@media(max-width:900px){.ship-grid{grid-template-columns:1fr !important}}
</style>
@endsection
