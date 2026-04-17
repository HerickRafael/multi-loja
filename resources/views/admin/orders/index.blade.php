@extends('layouts.admin')

@section('title', 'Pedidos — Admin Multiloja')
@section('page-title', 'Pedidos')

@section('content')
    {{-- STATUS TABS --}}
    <div class="adm-card mb-16">
        <div class="adm-card-body" style="padding:8px 16px;display:flex;gap:6px;flex-wrap:wrap;align-items:center">
            @php
                $tabs = [
                    '' => ['label' => 'Todos', 'count' => collect($statusCounts)->sum()],
                    'aguardando_pagamento' => ['label' => 'Aguardando Pagamento', 'count' => $statusCounts['aguardando_pagamento'] ?? 0],
                    'pago' => ['label' => 'Pago', 'count' => $statusCounts['pago'] ?? 0],
                    'enviado' => ['label' => 'Enviado', 'count' => $statusCounts['enviado'] ?? 0],
                    'entregue' => ['label' => 'Entregue', 'count' => $statusCounts['entregue'] ?? 0],
                    'cancelado' => ['label' => 'Cancelado', 'count' => $statusCounts['cancelado'] ?? 0],
                ];
            @endphp
            @foreach($tabs as $key => $tab)
                <a href="{{ route('admin.orders.index', ['status' => $key, 'search' => request('search')]) }}"
                   class="inv-pill {{ request('status', '') === $key ? 'active' : '' }}">
                    {{ $tab['label'] }}
                    <span style="opacity:.7">({{ $tab['count'] }})</span>
                </a>
            @endforeach
        </div>
    </div>

    {{-- SEARCH --}}
    <form method="GET" action="{{ route('admin.orders.index') }}" class="mb-16" style="display:flex;gap:8px">
        <input type="hidden" name="status" value="{{ request('status') }}">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Buscar por UUID, nome ou email..." class="adm-input" style="flex:1;max-width:400px">
        <button type="submit" class="adm-btn adm-btn-primary">Buscar</button>
    </form>

    {{-- ORDERS TABLE --}}
    <div class="adm-card">
        <div class="adm-card-header">{{ $orders->total() }} pedidos</div>
        <div class="adm-card-body" style="padding:0;overflow-x:auto">
            <table class="adm-table">
                <thead>
                    <tr>
                        <th>Pedido</th>
                        <th>Cliente</th>
                        <th>Itens</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Pagamento</th>
                        <th>Data</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orders as $order)
                        @php
                            $statusColors = [
                                'novo' => 'adm-badge-gray',
                                'aguardando_pagamento' => 'adm-badge-orange',
                                'pago' => 'adm-badge-green',
                                'enviado_ao_fornecedor' => 'adm-badge-blue',
                                'aceito_pelo_fornecedor' => 'adm-badge-blue',
                                'faturado' => 'adm-badge-blue',
                                'enviado' => 'adm-badge-blue',
                                'entregue' => 'adm-badge-green',
                                'cancelado' => 'adm-badge-red',
                                'falha_operacional' => 'adm-badge-red',
                            ];
                            $statusLabels = [
                                'novo' => 'Novo',
                                'aguardando_pagamento' => 'Aguardando pagamento',
                                'pago' => 'Pago',
                                'enviado_ao_fornecedor' => 'Enviado ao fornecedor',
                                'aceito_pelo_fornecedor' => 'Aceito pelo fornecedor',
                                'faturado' => 'Faturado',
                                'enviado' => 'Enviado',
                                'entregue' => 'Entregue',
                                'cancelado' => 'Cancelado',
                                'falha_operacional' => 'Falha operacional',
                            ];
                            $payLabels = [
                                'pix'  => 'PIX',
                                'credit_card' => 'Cartão',
                                'boleto' => 'Boleto',
                            ];
                        @endphp
                        <tr>
                            <td>
                                <span style="font-weight:600;font-size:13px">{{ Str::limit($order->uuid, 8, '...') }}</span>
                            </td>
                            <td>
                                <div class="text-sm" style="font-weight:500">{{ $order->customer_name ?? '—' }}</div>
                                <div class="text-xs text-muted">{{ $order->customer_email ?? '' }}</div>
                            </td>
                            <td><span class="text-sm">{{ $order->items_count ?? $order->items->count() }}</span></td>
                            <td><span style="font-weight:600">R$ {{ number_format((float) $order->total_amount, 2, ',', '.') }}</span></td>
                            <td>
                                <span class="adm-badge {{ $statusColors[$order->status] ?? 'adm-badge-gray' }}">
                                    {{ $statusLabels[$order->status] ?? ucfirst($order->status) }}
                                </span>
                            </td>
                            <td class="text-sm">{{ $payLabels[$order->payment_method] ?? ucfirst($order->payment_method ?? '—') }}</td>
                            <td class="text-xs text-muted">{{ $order->created_at->format('d/m/Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align:center;padding:40px" class="text-muted">Nenhum pedido encontrado</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($orders->hasPages())
        <div style="padding:16px 0;display:flex;justify-content:center">
            {{ $orders->links('pagination::simple-default') }}
        </div>
    @endif

    <style>
        .inv-pill{padding:5px 12px;border-radius:20px;font-size:12px;font-weight:500;background:var(--adm-gray-50);color:var(--adm-gray-700);border:1px solid var(--adm-gray-200);transition:all .15s}
        .inv-pill:hover{background:var(--adm-gray-100)}
        .inv-pill.active{background:var(--adm-primary);color:#fff;border-color:var(--adm-primary)}
    </style>
@endsection
