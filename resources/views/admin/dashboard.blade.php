@extends('layouts.admin')

@section('title', 'Centro de Comando — Admin Multiloja')
@section('page-title', 'Centro de Comando')

@section('content')

{{-- ═══════════════════════════════════════════════════════ --}}
{{--  NAV TABS — Quick navigation between modules          --}}
{{-- ═══════════════════════════════════════════════════════ --}}
<div class="dash-nav mb-24">
    <a href="#scraping-health" class="dash-nav-item active" onclick="switchModule(this,'scraping-health')">🔧 Infraestrutura</a>
    <a href="#stock-intel" class="dash-nav-item" onclick="switchModule(this,'stock-intel')">📦 Estoque</a>
    <a href="#price-intel" class="dash-nav-item" onclick="switchModule(this,'price-intel')">💰 Preços</a>
    <a href="#ecommerce-kpis" class="dash-nav-item" onclick="switchModule(this,'ecommerce-kpis')">📊 E-commerce</a>
    <div class="dash-controls">
        <select id="range-selector" class="dash-select" onchange="handleRangeChange(this.value)" title="Período global do dashboard">
            <option value="24h" {{ $selectedRange === '24h' ? 'selected' : '' }}>24h</option>
            <option value="7d" {{ $selectedRange === '7d' ? 'selected' : '' }}>7 dias</option>
            <option value="30d" {{ $selectedRange === '30d' ? 'selected' : '' }}>30 dias</option>
        </select>
        <button id="critical-only-toggle" class="dash-toggle-btn" type="button" onclick="toggleCriticalOnly(this)" title="Mostrar apenas alertas críticos">
            Somente críticos
        </button>
    </div>
    <span class="dash-nav-live" id="live-indicator" title="Atualizando a cada 30s">● LIVE</span>
</div>

{{-- ═══════════════════════════════════════════════════════ --}}
{{--  MODULE 1 — Saúde do Scraping & Infraestrutura        --}}
{{-- ═══════════════════════════════════════════════════════ --}}
<section id="scraping-health" class="dash-module">

    {{-- KPIs Infra --}}
    <div class="adm-kpi-grid" style="grid-template-columns:repeat(4,1fr)">
        <div class="adm-kpi">
            <div class="adm-kpi-icon" style="background:rgba(0,166,80,.1);color:var(--adm-green)">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg>
            </div>
            <div>
                <div class="adm-kpi-value" data-live="scraping-success-rate">{{ $scrapingHealth['success_rate_24h'] }}%</div>
                <div class="adm-kpi-label">Taxa Sucesso ({{ strtoupper($selectedRange) }})</div>
            </div>
        </div>
        <div class="adm-kpi">
            <div class="adm-kpi-icon" style="background:rgba(52,131,250,.1);color:var(--adm-primary)">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M11.99 2C6.47 2 2 6.48 2 12s4.47 10 9.99 10C17.52 22 22 17.52 22 12S17.52 2 11.99 2zM12 20c-4.42 0-8-3.58-8-8s3.58-8 8-8 8 3.58 8 8-3.58 8-8 8zm.5-13H11v6l5.25 3.15.75-1.23-4.5-2.67z"/></svg>
            </div>
            <div>
                <div class="adm-kpi-value" data-live="jit-latency">{{ $jitMetrics['avg_latency_ms'] }}<small style="font-size:14px">ms</small></div>
                <div class="adm-kpi-label">Latência JIT</div>
                <div class="adm-kpi-sub">P95: {{ $jitMetrics['p95_latency_ms'] }}ms</div>
            </div>
        </div>
        <div class="adm-kpi">
            <div class="adm-kpi-icon" style="background:rgba(255,119,51,.1);color:var(--adm-orange)">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M4 6H2v14c0 1.1.9 2 2 2h14v-2H4V6zm16-4H8c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2zm-1 9H9V9h10v2zm-4 4H9v-2h6v2zm4-8H9V5h10v2z"/></svg>
            </div>
            <div>
                <div class="adm-kpi-value" data-live="scraping-queue">{{ $scrapingHealth['pending'] }}</div>
                <div class="adm-kpi-label">Jobs na Fila</div>
                <div class="adm-kpi-sub">{{ $scrapingHealth['processing'] }} processando</div>
            </div>
        </div>
        <div class="adm-kpi">
            <div class="adm-kpi-icon" style="background:rgba(124,58,237,.1);color:#7c3aed">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/></svg>
            </div>
            <div>
                <div class="adm-kpi-value" data-live="proxy-count" data-total="{{ $proxyHealth['total'] }}">{{ $proxyHealth['available'] }}<small style="font-size:14px">/{{ $proxyHealth['total'] }}</small></div>
                <div class="adm-kpi-label">Proxies Ativos</div>
                @if($proxyHealth['in_cooldown'] > 0)
                    <div class="adm-kpi-sub" style="color:var(--adm-orange)">{{ $proxyHealth['in_cooldown'] }} em cooldown</div>
                @endif
            </div>
        </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px" class="dash-two-col">
        {{-- Circuit Breaker Panel --}}
        <div class="adm-card">
            <div class="adm-card-header">
                <span>Circuit Breakers</span>
                <span class="text-xs text-muted" data-live="cb-timestamp">atualizado agora</span>
            </div>
            <div class="adm-card-body" id="cb-panel">
                @if(empty($circuitBreakers))
                    <div class="text-muted text-sm" style="padding:16px 0;text-align:center">Nenhum circuit breaker registrado</div>
                @else
                    @foreach($circuitBreakers as $cb)
                        <div class="cb-row" data-cb-key="{{ $cb['service_key'] }}">
                            <span class="cb-light cb-light--{{ $cb['state'] }}"></span>
                            <div class="cb-info">
                                <div class="cb-name">{{ $cb['service_key'] }}</div>
                                <div class="cb-meta text-xs text-muted">
                                    @if($cb['state'] === 'closed')
                                        Operacional · {{ $cb['success_count'] ?? 0 }} acessos
                                    @elseif($cb['state'] === 'open')
                                        Aberto {{ $cb['opened_at'] ?? '' }} · {{ $cb['failure_count'] }} falhas
                                    @else
                                        Testando retorno · {{ $cb['failure_count'] }} falhas
                                    @endif
                                </div>
                            </div>
                            <span class="adm-badge adm-badge-{{ $cb['state'] === 'closed' ? 'green' : ($cb['state'] === 'open' ? 'red' : 'orange') }}">
                                {{ $cb['state'] === 'closed' ? 'Fechado' : ($cb['state'] === 'open' ? 'Aberto' : 'Semi-aberto') }}
                            </span>
                        </div>
                    @endforeach
                @endif
            </div>
        </div>

        {{-- JIT Metrics + Sparkline --}}
        <div class="adm-card">
            <div class="adm-card-header">
                <span>Métricas JIT ({{ strtoupper($selectedRange) }})</span>
                <span class="adm-badge adm-badge-{{ $jitMetrics['success_rate'] >= 95 ? 'green' : ($jitMetrics['success_rate'] >= 80 ? 'orange' : 'red') }}">
                    {{ $jitMetrics['success_rate'] }}% sucesso
                </span>
            </div>
            <div class="adm-card-body">
                <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:16px">
                    <div class="stat-mini">
                        <div class="stat-mini-value">{{ $jitMetrics['avg_latency_ms'] }}<small>ms</small></div>
                        <div class="stat-mini-label">Média</div>
                    </div>
                    <div class="stat-mini">
                        <div class="stat-mini-value">{{ $jitMetrics['p95_latency_ms'] }}<small>ms</small></div>
                        <div class="stat-mini-label">P95</div>
                    </div>
                    <div class="stat-mini">
                        <div class="stat-mini-value">{{ $jitMetrics['total_syncs'] }}</div>
                        <div class="stat-mini-label">Total Syncs</div>
                    </div>
                    <div class="stat-mini">
                        <div class="stat-mini-value">{{ $jitMetrics['fallback_rate'] }}%</div>
                        <div class="stat-mini-label">Fallback</div>
                    </div>
                </div>
                <div style="height:120px">
                    <canvas id="chart-jit-latency"></canvas>
                </div>
            </div>
        </div>
    </div>

    {{-- Crawl Progress --}}
    @if(!empty($crawlProgress) && ($crawlProgress['pending'] ?? 0) > 0)
    <div class="adm-card mb-16" style="border-left:4px solid var(--adm-primary)">
        <div class="adm-card-body" style="display:flex;align-items:center;gap:16px;flex-wrap:wrap">
            <div style="flex:1;min-width:200px">
                <div style="font-weight:600;margin-bottom:4px">Importação em andamento</div>
                <div class="text-sm text-muted">{{ $crawlProgress['done'] ?? 0 }} / {{ $crawlProgress['total'] ?? 0 }} ({{ $crawlProgress['percent'] ?? 0 }}%)</div>
            </div>
            <div style="flex:2;min-width:200px">
                <div style="height:8px;background:var(--adm-gray-100);border-radius:4px;overflow:hidden">
                    <div style="height:100%;width:{{ $crawlProgress['percent'] ?? 0 }}%;background:var(--adm-primary);border-radius:4px;transition:width .3s"></div>
                </div>
            </div>
            <div class="text-sm" style="white-space:nowrap">
                @if(($crawlProgress['failed'] ?? 0) > 0)
                    <span style="color:var(--adm-red)">{{ $crawlProgress['failed'] }} falhas</span> ·
                @endif
                {{ $crawlProgress['pending'] ?? 0 }} pendentes
            </div>
        </div>
    </div>
    @endif

    {{-- Recent Scraping Failures --}}
    @if($scrapingHealth['recent_failures']->isNotEmpty())
    <div class="adm-card">
        <div class="adm-card-header">
            <span>Falhas Recentes de Scraping</span>
            <span class="adm-badge adm-badge-red">{{ $scrapingHealth['failed'] }} total</span>
        </div>
        <div class="adm-card-body" style="padding:0">
            <table class="adm-table">
                <thead><tr><th>URL</th><th>Erro</th><th>Tentativas</th><th>Quando</th></tr></thead>
                <tbody>
                    @foreach($scrapingHealth['recent_failures'] as $f)
                    <tr>
                        <td class="text-xs" style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="{{ $f['url'] }}">{{ Str::limit($f['url'], 40) }}</td>
                        <td class="text-xs" style="color:var(--adm-red)">{{ $f['error'] }}</td>
                        <td>{{ $f['attempts'] }}</td>
                        <td class="text-xs text-muted">{{ $f['at'] }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

</section>

{{-- ═══════════════════════════════════════════════════════ --}}
{{--  MODULE 2 — Estoque Inteligente                        --}}
{{-- ═══════════════════════════════════════════════════════ --}}
<section id="stock-intel" class="dash-module" style="display:none">

    {{-- KPIs Estoque --}}
    <div class="adm-kpi-grid" style="grid-template-columns:repeat(auto-fit,minmax(160px,1fr))">
        <div class="adm-kpi"><div><div class="adm-kpi-value">{{ $inventorySummary['total_products'] }}</div><div class="adm-kpi-label">Monitorados</div></div></div>
        <div class="adm-kpi"><div><div class="adm-kpi-value" style="color:var(--adm-green)">{{ $inventorySummary['in_stock'] }}</div><div class="adm-kpi-label">Em Estoque</div></div></div>
        <div class="adm-kpi"><div><div class="adm-kpi-value" style="color:var(--adm-red)">{{ $inventorySummary['out_of_stock'] }}</div><div class="adm-kpi-label">Sem Estoque</div></div></div>
        <div class="adm-kpi"><div><div class="adm-kpi-value" style="color:var(--adm-orange)">{{ $inventorySummary['low_stock'] }}</div><div class="adm-kpi-label">Estoque Baixo</div></div></div>
        <div class="adm-kpi"><div><div class="adm-kpi-value">{{ $inventorySummary['never_synced'] }}</div><div class="adm-kpi-label">Nunca Sync</div></div></div>
        <div class="adm-kpi"><div><div class="adm-kpi-value" style="color:var(--adm-red)" data-live="alerts-critical">{{ $inventorySummary['alerts_critical'] }}</div><div class="adm-kpi-label">Alertas Críticos</div></div></div>
    </div>

    <div style="display:grid;grid-template-columns:2fr 1fr;gap:16px" class="dash-two-col">
        {{-- Safety Stock Table --}}
        <div class="adm-card">
            <div class="adm-card-header">
                <span>Estoque de Segurança (Buffer)</span>
                <div class="d-flex gap-8">
                    <button class="adm-btn adm-btn-light" type="button" style="padding:4px 10px;font-size:11px" onclick="exportSafetyStockCsv()">Exportar CSV</button>
                    <button class="ss-pill active" onclick="filterABC(this,'all')">Todos</button>
                    <button class="ss-pill" onclick="filterABC(this,'A')">A</button>
                    <button class="ss-pill" onclick="filterABC(this,'B')">B</button>
                    <button class="ss-pill" onclick="filterABC(this,'C')">C</button>
                </div>
            </div>
            <div class="adm-card-body" style="padding:0;max-height:420px;overflow-y:auto">
                <table class="adm-table" id="safety-stock-table">
                    <thead>
                        <tr>
                            <th class="sortable" data-col="name" onclick="sortTable(this)">Produto ↕</th>
                            <th class="sortable" data-col="real" onclick="sortTable(this)" style="text-align:right">Real ↕</th>
                            <th class="sortable" data-col="margin" onclick="sortTable(this)" style="text-align:right">Margem ↕</th>
                            <th class="sortable" data-col="virtual" onclick="sortTable(this)" style="text-align:right">Virtual ↕</th>
                            <th>Método</th>
                            <th>ABC</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($safetyStockTable as $row)
                        <tr data-abc="{{ $row['abc'] }}">
                            <td style="max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="{{ $row['name'] }}">{{ Str::limit($row['name'], 30) }}</td>
                            <td style="text-align:right;font-weight:600">{{ $row['real_stock'] }}</td>
                            <td style="text-align:right;color:var(--adm-orange)">−{{ $row['safety_margin'] }}</td>
                            <td style="text-align:right;font-weight:700;color:{{ $row['virtual_stock'] > 0 ? 'var(--adm-green)' : 'var(--adm-red)' }}">{{ $row['virtual_stock'] }}</td>
                            <td><span class="adm-badge adm-badge-gray" style="font-size:10px">{{ $row['method'] }}</span></td>
                            <td><span class="abc-badge abc-badge--{{ strtolower($row['abc']) }}">{{ $row['abc'] }}</span></td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- ABC Distribution Chart + Alerts --}}
        <div>
            <div class="adm-card mb-16">
                <div class="adm-card-header">Distribuição ABC</div>
                <div class="adm-card-body" style="display:flex;align-items:center;justify-content:center">
                    <div style="width:180px;height:180px">
                        <canvas id="chart-abc"></canvas>
                    </div>
                    <div style="margin-left:16px">
                        <div class="text-sm mb-8"><span class="abc-badge abc-badge--a">A</span> {{ $inventorySummary['abc_a'] }} produtos</div>
                        <div class="text-sm mb-8"><span class="abc-badge abc-badge--b">B</span> {{ $inventorySummary['abc_b'] }} produtos</div>
                        <div class="text-sm"><span class="abc-badge abc-badge--c">C</span> {{ $inventorySummary['abc_c'] }} produtos</div>
                    </div>
                </div>
            </div>

            {{-- Alerts Panel --}}
            <div class="adm-card">
                <div class="adm-card-header">
                    <span>Alertas de Ruptura</span>
                    <div class="d-flex gap-8">
                        @if($activeAlerts['critical'] > 0)
                            <span class="adm-badge adm-badge-red">{{ $activeAlerts['critical'] }} críticos</span>
                        @endif
                        @if($activeAlerts['warning'] > 0)
                            <span class="adm-badge adm-badge-orange">{{ $activeAlerts['warning'] }} avisos</span>
                        @endif
                    </div>
                </div>
                <div class="adm-card-body" style="padding:0;max-height:220px;overflow-y:auto" id="alerts-panel">
                    @forelse($activeAlerts['items'] as $alert)
                        <div class="alert-row" style="display:flex;align-items:center;gap:10px;padding:10px 20px;border-bottom:1px solid var(--adm-gray-100)">
                            <span class="cb-light cb-light--{{ $alert['severity'] === 'critical' ? 'open' : ($alert['severity'] === 'warning' ? 'half_open' : 'closed') }}"></span>
                            <div style="flex:1;min-width:0">
                                <div class="text-sm" style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $alert['message'] }}</div>
                                <div class="text-xs text-muted">{{ $alert['created_at'] }}</div>
                            </div>
                            <button class="adm-btn adm-btn-light" style="padding:3px 8px;font-size:11px" onclick="resolveAlert({{ $alert['id'] }},this)">Resolver</button>
                        </div>
                    @empty
                        <div style="padding:24px;text-align:center" class="text-muted text-sm">Nenhum alerta ativo 🎉</div>
                    @endforelse
                </div>
                @if($activeAlerts['total'] > 15)
                    <div style="padding:8px 20px;text-align:center;border-top:1px solid var(--adm-gray-100)">
                        <a href="{{ route('admin.inventory.index') }}" class="text-sm">Ver todos os {{ $activeAlerts['total'] }} alertas →</a>
                    </div>
                @endif
            </div>
        </div>
    </div>

</section>

{{-- ═══════════════════════════════════════════════════════ --}}
{{--  MODULE 3 — Inteligência de Preços                     --}}
{{-- ═══════════════════════════════════════════════════════ --}}
<section id="price-intel" class="dash-module" style="display:none">

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px" class="dash-two-col">
        {{-- Price Changes --}}
        <div class="adm-card">
            <div class="adm-card-header">
                <span>Últimas Mudanças de Preço ({{ strtoupper($selectedRange) }})</span>
                <span class="adm-badge adm-badge-blue">{{ count($priceChanges) }} alterações</span>
            </div>
            <div class="adm-card-body" style="padding:0">
                @if(empty($priceChanges))
                    <div style="padding:32px;text-align:center" class="text-muted text-sm">Nenhuma variação de preço detectada</div>
                @else
                    <table class="adm-table">
                        <thead><tr><th>Produto</th><th style="text-align:right">Anterior</th><th style="text-align:right">Atual</th><th style="text-align:right">Variação</th></tr></thead>
                        <tbody>
                            @foreach($priceChanges as $pc)
                            <tr>
                                <td style="max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ Str::limit($pc['product_name'], 25) }}</td>
                                <td style="text-align:right" class="text-muted">R$ {{ number_format($pc['previous_pix'], 2, ',', '.') }}</td>
                                <td style="text-align:right;font-weight:600">R$ {{ number_format($pc['current_pix'], 2, ',', '.') }}</td>
                                <td style="text-align:right">
                                    <span class="adm-badge adm-badge-{{ $pc['variation_pct'] < 0 ? 'green' : 'red' }}">
                                        {{ $pc['variation_pct'] > 0 ? '+' : '' }}{{ $pc['variation_pct'] }}%
                                    </span>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>

        {{-- Price History Chart --}}
        <div class="adm-card">
            <div class="adm-card-header">
                <span>Flutuação de Preços ({{ strtoupper($selectedRange) }})</span>
                @if(!empty($priceHistory))
                <select id="price-chart-select" onchange="updatePriceChart(this.value)" style="font-size:12px;padding:4px 8px;border:1px solid var(--adm-gray-200);border-radius:4px">
                    @foreach($priceHistory as $i => $ds)
                        <option value="{{ $i }}">{{ $ds['product_name'] }}</option>
                    @endforeach
                </select>
                @endif
            </div>
            <div class="adm-card-body">
                @if(empty($priceHistory))
                    <div style="padding:32px;text-align:center" class="text-muted text-sm">Dados insuficientes para gráfico</div>
                @else
                    <div style="height:220px">
                        <canvas id="chart-price-history"></canvas>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- High Demand vs Low Stock --}}
    <div class="adm-card mt-16">
        <div class="adm-card-header">
            <span>Demanda Alta × Estoque Baixo — Risco de Ruptura</span>
        </div>
        <div class="adm-card-body" style="padding:0">
            @if(empty($demandVsStock))
                <div style="padding:32px;text-align:center" class="text-muted text-sm">Sem dados de demanda suficientes</div>
            @else
                <table class="adm-table">
                    <thead><tr><th>Produto</th><th style="text-align:right">Vendas 30d</th><th style="text-align:right">Estoque Atual</th><th>Disponível</th><th>Risco</th></tr></thead>
                    <tbody>
                        @foreach($demandVsStock as $item)
                        @php
                            $ratio = $item->current_stock > 0 ? $item->demand_30d / $item->current_stock : 999;
                            $risk = $ratio > 5 ? 'Crítico' : ($ratio > 2 ? 'Alto' : ($ratio > 1 ? 'Médio' : 'Baixo'));
                            $riskColor = $ratio > 5 ? 'red' : ($ratio > 2 ? 'orange' : ($ratio > 1 ? 'blue' : 'green'));
                        @endphp
                        <tr>
                            <td style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ Str::limit($item->name, 35) }}</td>
                            <td style="text-align:right;font-weight:600">{{ $item->demand_30d }}</td>
                            <td style="text-align:right;font-weight:600;color:{{ $item->current_stock <= 3 ? 'var(--adm-red)' : 'inherit' }}">{{ $item->current_stock }}</td>
                            <td>
                                @if($item->available)
                                    <span class="adm-badge adm-badge-green">Sim</span>
                                @else
                                    <span class="adm-badge adm-badge-red">Não</span>
                                @endif
                            </td>
                            <td><span class="adm-badge adm-badge-{{ $riskColor }}">{{ $risk }}</span></td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>

</section>

{{-- ═══════════════════════════════════════════════════════ --}}
{{--  MODULE 4 — KPIs E-commerce & Operações                --}}
{{-- ═══════════════════════════════════════════════════════ --}}
<section id="ecommerce-kpis" class="dash-module" style="display:none">

    {{-- KPIs --}}
    <div class="adm-kpi-grid" style="grid-template-columns:repeat(4,1fr)">
        <div class="adm-kpi">
            <div class="adm-kpi-icon" style="background:rgba(0,166,80,.1);color:var(--adm-green)">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M11.8 10.9c-2.27-.59-3-1.2-3-2.15 0-1.09 1.01-1.85 2.7-1.85 1.78 0 2.44.85 2.5 2.1h2.21c-.07-1.72-1.12-3.3-3.21-3.81V3h-3v2.16c-1.94.42-3.5 1.68-3.5 3.61 0 2.31 1.91 3.46 4.7 4.13 2.5.6 3 1.48 3 2.41 0 .69-.49 1.79-2.7 1.79-2.06 0-2.87-.92-2.98-2.1h-2.2c.12 2.19 1.76 3.42 3.68 3.83V21h3v-2.15c1.95-.37 3.5-1.5 3.5-3.55 0-2.84-2.43-3.81-4.7-4.4z"/></svg>
            </div>
            <div>
                <div class="adm-kpi-value">R$ {{ number_format($ecommerceKpis['revenue_30d'], 0, ',', '.') }}</div>
                <div class="adm-kpi-label">Receita 30d</div>
                <div class="adm-kpi-sub">7d: R$ {{ number_format($ecommerceKpis['revenue_7d'], 0, ',', '.') }}</div>
            </div>
        </div>
        <div class="adm-kpi">
            <div class="adm-kpi-icon" style="background:rgba(52,131,250,.1);color:var(--adm-primary)">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M7 18c-1.1 0-1.99.9-1.99 2S5.9 22 7 22s2-.9 2-2-.9-2-2-2zM1 2v2h2l3.6 7.59-1.35 2.45c-.16.28-.25.61-.25.96 0 1.1.9 2 2 2h12v-2H7.42c-.14 0-.25-.11-.25-.25l.03-.12.9-1.63h7.45c.75 0 1.41-.41 1.75-1.03l3.58-6.49c.08-.14.12-.31.12-.48 0-.55-.45-1-1-1H5.21l-.94-2H1zm16 16c-1.1 0-1.99.9-1.99 2s.89 2 1.99 2 2-.9 2-2-.9-2-2-2z"/></svg>
            </div>
            <div>
                <div class="adm-kpi-value">R$ {{ number_format($ecommerceKpis['aov'], 2, ',', '.') }}</div>
                <div class="adm-kpi-label">Ticket Médio (AOV)</div>
                <div class="adm-kpi-sub">{{ $ecommerceKpis['paid_orders_30d'] }} pedidos pagos</div>
            </div>
        </div>
        <div class="adm-kpi">
            <div class="adm-kpi-icon" style="background:rgba(245,158,11,.1);color:#f59e0b">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M16 6l2.29 2.29-4.88 4.88-4-4L2 16.59 3.41 18l6-6 4 4 6.3-6.29L22 12V6z"/></svg>
            </div>
            <div>
                <div class="adm-kpi-value">{{ $ecommerceKpis['conversion_rate'] }}%</div>
                <div class="adm-kpi-label">Taxa Conversão</div>
            </div>
        </div>
        <div class="adm-kpi">
            <div class="adm-kpi-icon" style="background:rgba(229,57,53,.1);color:var(--adm-red)">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M18 17H6v-2h12v2zm0-4H6v-2h12v2zm0-4H6V7h12v2zM3 22l1.5-1.5L6 22l1.5-1.5L9 22l1.5-1.5L12 22l1.5-1.5L15 22l1.5-1.5L18 22l1.5-1.5L21 22V2l-1.5 1.5L18 2l-1.5 1.5L15 2l-1.5 1.5L12 2l-1.5 1.5L9 2 7.5 3.5 6 2 4.5 3.5 3 2v20z"/></svg>
            </div>
            <div>
                <div class="adm-kpi-value">{{ $ecommerceKpis['orders_today'] }}</div>
                <div class="adm-kpi-label">Pedidos Hoje</div>
            </div>
        </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px" class="dash-two-col">
        {{-- Order Funnel --}}
        <div class="adm-card">
            <div class="adm-card-header">Funil de Pedidos</div>
            <div class="adm-card-body">
                <div style="height:260px">
                    <canvas id="chart-order-funnel"></canvas>
                </div>
            </div>
        </div>

        {{-- Daily Sales --}}
        <div class="adm-card">
            <div class="adm-card-header">Vendas Diárias ({{ strtoupper($selectedRange) }})</div>
            <div class="adm-card-body">
                @if(empty($demandTrends))
                    <div style="padding:32px;text-align:center" class="text-muted text-sm">Sem dados de vendas</div>
                @else
                    <div style="height:260px">
                        <canvas id="chart-daily-sales"></canvas>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Cart Abandonment + Recent Orders --}}
    <div style="display:grid;grid-template-columns:1fr 2fr;gap:16px;margin-top:16px" class="dash-two-col">
        <div class="adm-card">
            <div class="adm-card-header">Abandono de Carrinho</div>
            <div class="adm-card-body" style="text-align:center">
                <div style="font-size:48px;font-weight:700;color:{{ $cartAbandonment['rate'] > 70 ? 'var(--adm-red)' : ($cartAbandonment['rate'] > 50 ? 'var(--adm-orange)' : 'var(--adm-green)') }}">{{ $cartAbandonment['rate'] }}%</div>
                <div class="text-sm text-muted mb-8">Taxa de abandono (30d)</div>
                <div class="text-xs text-muted">{{ $cartAbandonment['abandoned'] }} abandonados / {{ $cartAbandonment['total_carts'] }} total</div>
            </div>
        </div>

        <div class="adm-card">
            <div class="adm-card-header">
                <span>Pedidos Recentes</span>
                <a href="{{ route('admin.orders.index') }}" class="text-sm">Ver todos →</a>
            </div>
            <div class="adm-card-body" style="padding:0">
                @if($recentOrders->isEmpty())
                    <div style="padding:32px;text-align:center" class="text-muted">Nenhum pedido ainda</div>
                @else
                    @php
                        $badgeMap = [
                            'novo' => 'blue', 'aguardando_pagamento' => 'orange', 'pago' => 'green',
                            'enviado_ao_fornecedor' => 'blue', 'aceito_pelo_fornecedor' => 'blue',
                            'faturado' => 'blue', 'enviado' => 'blue', 'entregue' => 'green',
                            'cancelado' => 'red', 'falha_operacional' => 'red',
                        ];
                        $labelMap = [
                            'novo' => 'Novo', 'aguardando_pagamento' => 'Aguardando', 'pago' => 'Pago',
                            'enviado_ao_fornecedor' => 'Enviado', 'aceito_pelo_fornecedor' => 'Aceito',
                            'faturado' => 'Faturado', 'enviado' => 'Despachado', 'entregue' => 'Entregue',
                            'cancelado' => 'Cancelado', 'falha_operacional' => 'Falha',
                        ];
                    @endphp
                    <table class="adm-table">
                        <thead><tr><th>Pedido</th><th>Total</th><th>Status</th><th></th></tr></thead>
                        <tbody>
                            @foreach($recentOrders->take(6) as $order)
                            <tr>
                                <td style="font-weight:500;font-family:monospace;font-size:12px">#{{ substr($order->uuid, 0, 8) }}</td>
                                <td style="white-space:nowrap">R$ {{ number_format((float)$order->total_amount, 2, ',', '.') }}</td>
                                <td><span class="adm-badge adm-badge-{{ $badgeMap[$order->status] ?? 'gray' }}">{{ $labelMap[$order->status] ?? $order->status }}</span></td>
                                <td><a href="{{ route('admin.orders.show', $order) }}" class="adm-btn adm-btn-light" style="padding:3px 8px;font-size:11px">Ver</a></td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>
    </div>

</section>

{{-- ═══════════════════════════════════════════════════════ --}}
{{--  STYLES                                                --}}
{{-- ═══════════════════════════════════════════════════════ --}}
<style>
/* Nav tabs */
.dash-nav { display:flex; gap:4px; align-items:center; background:#fff; border-radius:var(--adm-radius); box-shadow:var(--adm-shadow); padding:6px; }
.dash-nav-item { padding:8px 16px; border-radius:6px; font-size:13px; font-weight:500; color:var(--adm-gray-600); cursor:pointer; transition:all .15s; text-decoration:none; }
.dash-nav-item:hover { background:var(--adm-gray-50); color:var(--adm-gray-800); }
.dash-nav-item.active { background:var(--adm-primary); color:#fff; }
.dash-nav-live { margin-left:auto; font-size:11px; font-weight:600; color:var(--adm-green); letter-spacing:.5px; animation:pulse-live 2s ease-in-out infinite; }
.dash-controls { display:flex; align-items:center; gap:8px; margin-left:auto; }
.dash-select { padding:6px 8px; border:1px solid var(--adm-gray-200); border-radius:6px; background:#fff; font-size:12px; }
.dash-toggle-btn { padding:6px 10px; border:1px solid var(--adm-gray-200); border-radius:6px; background:#fff; font-size:12px; font-weight:600; color:var(--adm-gray-700); cursor:pointer; }
.dash-toggle-btn.is-active { background:rgba(229,57,53,.1); color:var(--adm-red); border-color:rgba(229,57,53,.25); }
@keyframes pulse-live { 0%,100%{opacity:1} 50%{opacity:.4} }

/* KPI overrides */
.adm-kpi { display:flex; align-items:center; gap:14px; }
.adm-kpi-icon { width:48px; height:48px; border-radius:12px; display:flex; align-items:center; justify-content:center; flex-shrink:0; }

/* Stat mini */
.stat-mini { padding:12px; background:var(--adm-gray-50); border-radius:8px; text-align:center; }
.stat-mini-value { font-size:20px; font-weight:700; }
.stat-mini-label { font-size:11px; color:var(--adm-gray-600); margin-top:2px; }

/* Circuit breaker */
.cb-row { display:flex; align-items:center; gap:12px; padding:12px 0; border-bottom:1px solid var(--adm-gray-100); }
.cb-row:last-child { border-bottom:none; }
.cb-light { width:12px; height:12px; border-radius:50%; flex-shrink:0; }
.cb-light--closed { background:var(--adm-green); box-shadow:0 0 6px rgba(0,166,80,.4); }
.cb-light--open { background:var(--adm-red); box-shadow:0 0 6px rgba(229,57,53,.4); animation:pulse-cb .8s ease-in-out infinite; }
.cb-light--half_open { background:var(--adm-orange); box-shadow:0 0 6px rgba(255,119,51,.4); }
@keyframes pulse-cb { 0%,100%{opacity:1;transform:scale(1)} 50%{opacity:.6;transform:scale(1.2)} }
.cb-info { flex:1; min-width:0; }
.cb-name { font-weight:600; font-size:13px; }
.cb-meta { margin-top:2px; }

/* ABC badges */
.abc-badge { display:inline-block; width:24px; height:24px; line-height:24px; text-align:center; border-radius:6px; font-size:11px; font-weight:700; }
.abc-badge--a { background:rgba(0,166,80,.1); color:var(--adm-green); }
.abc-badge--b { background:rgba(255,119,51,.1); color:var(--adm-orange); }
.abc-badge--c { background:var(--adm-gray-50); color:var(--adm-gray-600); }
.abc-badge--— { background:var(--adm-gray-50); color:var(--adm-gray-300); }

/* Safety stock pills */
.ss-pill { padding:4px 12px; border-radius:12px; font-size:11px; font-weight:600; border:1px solid var(--adm-gray-200); background:#fff; cursor:pointer; transition:all .15s; }
.ss-pill:hover { border-color:var(--adm-primary); }
.ss-pill.active { background:var(--adm-primary); color:#fff; border-color:var(--adm-primary); }

/* Sortable headers */
.sortable { cursor:pointer; user-select:none; }
.sortable:hover { color:var(--adm-primary); }

/* Responsive */
@media(max-width:900px) {
    .dash-two-col { grid-template-columns:1fr !important; }
    .adm-kpi-grid { grid-template-columns:repeat(2,1fr) !important; }
    .dash-nav { flex-wrap:wrap; }
    .dash-controls { width:100%; order:1; margin-left:0; }
    .dash-nav-live { margin-left:0; }
}
</style>

@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    initCharts();
    initPolling();
});

function handleRangeChange(value) {
    const url = new URL(window.location.href);
    url.searchParams.set('range', value);
    window.location.href = url.toString();
}

// ─── Module Switching ───────────────────────────────────
function switchModule(el, id) {
    document.querySelectorAll('.dash-module').forEach(m => m.style.display = 'none');
    document.querySelectorAll('.dash-nav-item').forEach(n => n.classList.remove('active'));
    document.getElementById(id).style.display = '';
    el.classList.add('active');
}

// ─── Charts ─────────────────────────────────────────────
const chartColors = {
    primary: '#3483fa', green: '#00a650', orange: '#ff7733', red: '#e53935',
    gray: '#b5b5b5', purple: '#7c3aed'
};

let charts = {};
const priceHistoryDatasets = @json($priceHistory);

function initCharts() {
    // JIT Latency Sparkline
    const jitData = @json($jitMetrics['latency_series']);
    if (jitData.length > 0 && document.getElementById('chart-jit-latency')) {
        charts.jitLatency = new Chart(document.getElementById('chart-jit-latency'), {
            type: 'line',
            data: {
                labels: jitData.map((_, i) => ''),
                datasets: [{
                    data: jitData,
                    borderColor: chartColors.primary,
                    backgroundColor: 'rgba(52,131,250,.08)',
                    fill: true, tension: .4, pointRadius: 0, borderWidth: 2
                }]
            },
            options: { responsive:true, maintainAspectRatio:false, plugins:{ legend:{display:false} },
                scales: { x:{display:false}, y:{display:true, ticks:{font:{size:10}}, grid:{color:'rgba(0,0,0,.04)'}} } }
        });
    }

    // ABC Doughnut
    const abcData = @json([$inventorySummary['abc_a'], $inventorySummary['abc_b'], $inventorySummary['abc_c']]);
    if (document.getElementById('chart-abc')) {
        charts.abc = new Chart(document.getElementById('chart-abc'), {
            type: 'doughnut',
            data: {
                labels: ['A', 'B', 'C'],
                datasets: [{ data: abcData, backgroundColor: [chartColors.green, chartColors.orange, chartColors.gray], borderWidth: 0 }]
            },
            options: { responsive:true, maintainAspectRatio:false, cutout:'65%', plugins:{ legend:{display:false} } }
        });
    }

    // Price History
    if (priceHistoryDatasets.length > 0 && document.getElementById('chart-price-history')) {
        const ds = priceHistoryDatasets[0];
        charts.priceHistory = new Chart(document.getElementById('chart-price-history'), {
            type: 'line',
            data: {
                labels: ds.prices.map(p => p.date),
                datasets: [
                    { label:'PIX', data:ds.prices.map(p => p.pix), borderColor:chartColors.green, tension:.3, pointRadius:2, borderWidth:2 },
                    { label:'Cartão', data:ds.prices.map(p => p.card), borderColor:chartColors.primary, tension:.3, pointRadius:2, borderWidth:2 },
                    { label:'Cheio', data:ds.prices.map(p => p.full), borderColor:chartColors.gray, tension:.3, pointRadius:2, borderWidth:2 },
                ]
            },
            options: { responsive:true, maintainAspectRatio:false,
                plugins:{ legend:{position:'bottom', labels:{boxWidth:12, font:{size:11}}} },
                scales: { y:{ticks:{callback:v=>'R$'+v.toFixed(0)}, grid:{color:'rgba(0,0,0,.04)'}}, x:{ticks:{font:{size:10}}} } }
        });
    }

    // Order Funnel
    const ordersByStatus = @json($ecommerceKpis['orders_by_status']);
    const funnelLabels = ['Novo','Aguardando','Pago','Enviado Forn.','Aceito Forn.','Faturado','Despachado','Entregue','Cancelado','Falha'];
    const funnelKeys = ['novo','aguardando_pagamento','pago','enviado_ao_fornecedor','aceito_pelo_fornecedor','faturado','enviado','entregue','cancelado','falha_operacional'];
    const funnelColors = [chartColors.primary,'#f59e0b',chartColors.green,chartColors.primary,'#3b82f6','#6366f1','#8b5cf6',chartColors.green,chartColors.red,'#dc2626'];
    if (document.getElementById('chart-order-funnel')) {
        charts.orderFunnel = new Chart(document.getElementById('chart-order-funnel'), {
            type: 'bar',
            data: {
                labels: funnelLabels,
                datasets: [{
                    data: funnelKeys.map(k => ordersByStatus[k] || 0),
                    backgroundColor: funnelColors,
                    borderRadius: 4
                }]
            },
            options: { indexAxis:'y', responsive:true, maintainAspectRatio:false,
                plugins:{ legend:{display:false} },
                scales: { x:{grid:{color:'rgba(0,0,0,.04)'}}, y:{ticks:{font:{size:11}}} } }
        });
    }

    // Daily Sales
    const demandTrends = @json($demandTrends);
    if (demandTrends.length > 0 && document.getElementById('chart-daily-sales')) {
        charts.dailySales = new Chart(document.getElementById('chart-daily-sales'), {
            type: 'bar',
            data: {
                labels: demandTrends.map(d => d.date),
                datasets: [
                    { label:'Vendas', data:demandTrends.map(d => d.sold), backgroundColor:'rgba(0,166,80,.6)', borderRadius:3 },
                    { label:'Devoluções', data:demandTrends.map(d => d.returned), backgroundColor:'rgba(229,57,53,.4)', borderRadius:3 }
                ]
            },
            options: { responsive:true, maintainAspectRatio:false,
                plugins:{ legend:{position:'bottom', labels:{boxWidth:12, font:{size:11}}} },
                scales: { x:{ticks:{font:{size:10}}, grid:{display:false}}, y:{grid:{color:'rgba(0,0,0,.04)'}} } }
        });
    }
}

function updatePriceChart(index) {
    const ds = priceHistoryDatasets[index];
    if (!ds || !charts.priceHistory) return;
    charts.priceHistory.data.labels = ds.prices.map(p => p.date);
    charts.priceHistory.data.datasets[0].data = ds.prices.map(p => p.pix);
    charts.priceHistory.data.datasets[1].data = ds.prices.map(p => p.card);
    charts.priceHistory.data.datasets[2].data = ds.prices.map(p => p.full);
    charts.priceHistory.update();
}

// ─── Polling (30s) ──────────────────────────────────────
let pollTimer = null;
function initPolling() {
    pollTimer = setInterval(fetchLiveData, 30000);
}

function fetchLiveData() {
    fetch('{{ route('admin.dashboard.live') }}', { headers:{'Accept':'application/json'} })
        .then(r => r.json())
        .then(data => {
            // Circuit Breakers
            if (data.circuit_breakers) {
                data.circuit_breakers.forEach(cb => {
                    const row = document.querySelector(`[data-cb-key="${cb.service_key}"]`);
                    if (!row) return;
                    const light = row.querySelector('.cb-light');
                    light.className = 'cb-light cb-light--' + cb.state;
                    const badge = row.querySelector('.adm-badge');
                    badge.className = 'adm-badge adm-badge-' + (cb.state==='closed'?'green':(cb.state==='open'?'red':'orange'));
                    badge.textContent = cb.state==='closed'?'Fechado':(cb.state==='open'?'Aberto':'Semi-aberto');
                });
            }

            // Scraping metrics
            if (data.scraping) {
                updateLiveEl('scraping-queue', data.scraping.pending);
            }

            // JIT
            if (data.jit) {
                updateLiveEl('jit-latency', data.jit.avg_ms + 'ms');
            }

            // Alerts
            if (data.alerts) {
                updateLiveEl('alerts-critical', data.alerts.critical);
            }

            // Proxy
            if (data.proxy) {
                const proxyEl = document.querySelector('[data-live="proxy-count"]');
                if (proxyEl) {
                    const total = Number(proxyEl.dataset.total || 0);
                    proxyEl.innerHTML = `${data.proxy.available}<small style="font-size:14px">/${total}</small>`;
                }
            }

            if (data.timestamp) {
                const cbTs = document.querySelector('[data-live="cb-timestamp"]');
                if (cbTs) {
                    const time = new Date(data.timestamp);
                    cbTs.textContent = 'atualizado às ' + time.toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' });
                }
            }

            // Pulse indicator
            const indicator = document.getElementById('live-indicator');
            if (indicator) { indicator.style.opacity = '1'; setTimeout(() => indicator.style.opacity = '', 300); }
        })
        .catch(() => {});
}

function updateLiveEl(key, value) {
    const el = document.querySelector(`[data-live="${key}"]`);
    if (el) el.textContent = value;
}

// ─── Safety Stock Table Sort ────────────────────────────
function sortTable(th) {
    const table = document.getElementById('safety-stock-table');
    const tbody = table.querySelector('tbody');
    const rows = Array.from(tbody.querySelectorAll('tr'));
    const col = th.dataset.col;
    const colMap = { name:0, real:1, margin:2, virtual:3 };
    const idx = colMap[col] ?? 0;
    const isNumeric = col !== 'name';
    const asc = th.dataset.dir !== 'asc';
    th.dataset.dir = asc ? 'asc' : 'desc';

    rows.sort((a, b) => {
        let va = a.cells[idx].textContent.trim();
        let vb = b.cells[idx].textContent.trim();
        if (isNumeric) { va = parseFloat(va.replace(/[^\d.-]/g,'')) || 0; vb = parseFloat(vb.replace(/[^\d.-]/g,'')) || 0; }
        if (va < vb) return asc ? -1 : 1;
        if (va > vb) return asc ? 1 : -1;
        return 0;
    });

    rows.forEach(r => tbody.appendChild(r));
}

// ─── ABC Filter ─────────────────────────────────────────
function filterABC(btn, category) {
    document.querySelectorAll('.ss-pill').forEach(p => p.classList.remove('active'));
    btn.classList.add('active');

    const rows = document.querySelectorAll('#safety-stock-table tbody tr');
    rows.forEach(r => {
        r.style.display = (category === 'all' || r.dataset.abc === category) ? '' : 'none';
    });
}

function toggleCriticalOnly(btn) {
    const isActive = btn.classList.toggle('is-active');
    document.querySelectorAll('#alerts-panel .alert-row').forEach(row => {
        const isCritical = row.querySelector('.cb-light')?.classList.contains('cb-light--open');
        row.style.display = (!isActive || isCritical) ? '' : 'none';
    });
}

function exportSafetyStockCsv() {
    const table = document.getElementById('safety-stock-table');
    if (!table) return;

    const headers = Array.from(table.querySelectorAll('thead th'))
        .map(th => `"${th.textContent.replace('↕', '').trim()}"`);
    const rows = Array.from(table.querySelectorAll('tbody tr'))
        .filter(row => row.style.display !== 'none')
        .map(row => Array.from(row.cells)
            .map(cell => `"${cell.textContent.replace(/\s+/g, ' ').trim().replace(/"/g, '""')}"`)
            .join(','));

    const csvContent = [headers.join(','), ...rows].join('\n');
    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    const selectedRange = document.getElementById('range-selector')?.value || 'range';
    a.href = url;
    a.download = `estoque-seguranca-${selectedRange}.csv`;
    a.style.display = 'none';
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(url);
}

// ─── Alert Resolve ──────────────────────────────────────
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

function resolveAlert(id, btn) {
    btn.disabled = true;
    btn.textContent = '...';
    fetch(`/admin/estoque/alertas/${id}/resolver`, {
        method:'POST',
        headers:{ 'Content-Type':'application/json', 'X-CSRF-TOKEN':csrfToken, 'Accept':'application/json' }
    })
    .then(r => r.json())
    .then(() => { btn.closest('.alert-row').style.display = 'none'; })
    .catch(() => { btn.disabled = false; btn.textContent = 'Resolver'; });
}
</script>
@endpush
