@extends('layouts.admin')

@section('title', 'Logs de Integração — Admin Multiloja')
@section('page-title', 'Logs de Integração')

@section('content')
<form method="GET" action="{{ route('admin.logs.index') }}" class="adm-card">
    <div class="adm-card-body" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
        <input type="text" name="search" value="{{ request('search') }}" class="adm-input" style="flex:1;min-width:240px" placeholder="Buscar em URL, ação ou erro">
        <select name="type" class="adm-input adm-select" style="width:auto;min-width:160px">
            <option value="">Todo tipo</option>
            <option value="catalog" {{ request('type') === 'catalog' ? 'selected' : '' }}>catalog</option>
            <option value="shipping" {{ request('type') === 'shipping' ? 'selected' : '' }}>shipping</option>
            <option value="payment" {{ request('type') === 'payment' ? 'selected' : '' }}>payment</option>
        </select>
        <select name="status" class="adm-input adm-select" style="width:auto;min-width:140px">
            <option value="">Todo status</option>
            <option value="success" {{ request('status') === 'success' ? 'selected' : '' }}>success</option>
            <option value="failure" {{ request('status') === 'failure' ? 'selected' : '' }}>failure</option>
        </select>
        <select name="supplier" class="adm-input adm-select" style="width:auto;min-width:180px">
            <option value="">Todos fornecedores</option>
            @foreach($suppliers as $supplier)
                <option value="{{ $supplier->slug }}" {{ request('supplier') === $supplier->slug ? 'selected' : '' }}>{{ $supplier->name }}</option>
            @endforeach
        </select>
        <button class="adm-btn adm-btn-primary" type="submit">Filtrar</button>
        @if(request()->hasAny(['search', 'type', 'status', 'supplier']))
            <a href="{{ route('admin.logs.index') }}" class="adm-btn adm-btn-light">Limpar</a>
        @endif
    </div>
</form>

<div class="adm-card">
    <div class="adm-card-header">Resumo 24h</div>
    <div class="adm-card-body" style="padding:0;overflow-x:auto">
        <table class="adm-table">
            <thead><tr><th>Tipo</th><th>Status</th><th>Total</th><th>Latência média</th></tr></thead>
            <tbody>
                @forelse($summary24h as $s)
                    <tr>
                        <td>{{ $s->integration_type }}</td>
                        <td><span class="adm-badge {{ $s->status === 'success' ? 'adm-badge-green' : 'adm-badge-red' }}">{{ $s->status }}</span></td>
                        <td>{{ $s->total }}</td>
                        <td>{{ $s->avg_ms ? round((float) $s->avg_ms).'ms' : '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-muted">Sem logs nas últimas 24h.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="adm-card">
    <div class="adm-card-header">{{ $logs->total() }} registros</div>
    <div class="adm-card-body" style="padding:0;overflow-x:auto">
        <table class="adm-table">
            <thead>
                <tr>
                    <th>Quando</th>
                    <th>Fornecedor</th>
                    <th>Tipo</th>
                    <th>Ação</th>
                    <th>Status</th>
                    <th>HTTP</th>
                    <th>Tempo</th>
                    <th>URL</th>
                    <th>Erro</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td class="text-xs text-muted">{{ $log->created_at->format('d/m/Y H:i:s') }}</td>
                        <td>{{ $log->supplier?->name ?? '—' }}</td>
                        <td>{{ $log->integration_type }}</td>
                        <td>{{ $log->action }}</td>
                        <td><span class="adm-badge {{ $log->status === 'success' ? 'adm-badge-green' : 'adm-badge-red' }}">{{ $log->status }}</span></td>
                        <td>{{ $log->http_status ?? '—' }}</td>
                        <td>{{ $log->response_time_ms ? $log->response_time_ms.'ms' : '—' }}</td>
                        <td class="text-xs" style="max-width:240px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="{{ $log->url }}">{{ $log->url }}</td>
                        <td class="text-xs" style="max-width:320px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="{{ $log->error_message }}">{{ $log->error_message ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-muted">Nenhum log encontrado com os filtros aplicados.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if($logs->hasPages())
    <div style="padding:16px 0;display:flex;justify-content:center">
        {{ $logs->links('pagination::simple-default') }}
    </div>
@endif
@endsection
