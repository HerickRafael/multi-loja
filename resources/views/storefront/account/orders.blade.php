@extends('layouts.storefront')

@section('title', 'Meus Pedidos — Multiloja')

@section('content')
<style>
    .acc-wrap{max-width:960px;margin:0 auto}
    .acc-breadcrumb{display:flex;align-items:center;gap:8px;font-size:13px;color:var(--ml-gray-400);margin-bottom:20px}
    .acc-breadcrumb a{color:var(--ml-gray-500);text-decoration:none}
    .acc-breadcrumb a:hover{color:var(--ml-primary);text-decoration:underline}
    .acc-page-title{font-size:20px;font-weight:700;color:var(--ml-gray-900);margin-bottom:20px}

    .acc-orders-table{width:100%;background:var(--ml-white);border:1px solid var(--ml-gray-100);border-radius:var(--ml-radius-lg);overflow:hidden}
    .acc-orders-table table{width:100%;border-collapse:collapse}
    .acc-orders-table th{text-align:left;padding:12px 16px;font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.5px;color:var(--ml-gray-500);background:var(--ml-gray-50);border-bottom:1px solid var(--ml-gray-100)}
    .acc-orders-table td{padding:12px 16px;font-size:13px;color:var(--ml-gray-700);border-bottom:1px solid var(--ml-gray-50)}
    .acc-orders-table tr:last-child td{border-bottom:none}
    .acc-orders-table tr:hover td{background:var(--ml-gray-50)}
    .acc-order-link{color:var(--ml-primary);font-weight:600;text-decoration:none}
    .acc-order-link:hover{text-decoration:underline}
    .acc-empty{text-align:center;padding:48px 20px;color:var(--ml-gray-400);font-size:14px}

    .acc-status{display:inline-block;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:600;text-transform:capitalize}
    .acc-status.novo{background:#dbeafe;color:#1d4ed8}
    .acc-status.aguardando_pagamento{background:#fef3c7;color:#92400e}
    .acc-status.pago{background:#d1fae5;color:#065f46}
    .acc-status.enviado_ao_fornecedor,.acc-status.aceito_pelo_fornecedor{background:#e0e7ff;color:#3730a3}
    .acc-status.faturado{background:#ede9fe;color:#5b21b6}
    .acc-status.enviado{background:#cffafe;color:#155e75}
    .acc-status.entregue{background:#d1fae5;color:#065f46}
    .acc-status.cancelado,.acc-status.falha_operacional{background:#fee2e2;color:#991b1b}

    .acc-pagination{display:flex;justify-content:center;margin-top:20px}
    .acc-pagination nav{display:flex;gap:4px}
    .acc-pagination .page-link{padding:8px 14px;border-radius:var(--ml-radius-md);font-size:13px;font-weight:500;color:var(--ml-gray-600);border:1px solid var(--ml-gray-200);text-decoration:none;transition:all .15s}
    .acc-pagination .page-link:hover{background:var(--ml-gray-50);border-color:var(--ml-gray-300)}
    .acc-pagination .active .page-link{background:var(--ml-primary);color:#fff;border-color:var(--ml-primary)}
    .acc-pagination .disabled .page-link{opacity:.4;pointer-events:none}

    @media(max-width:640px){
        .acc-orders-table{overflow-x:auto}
        .acc-orders-table table{min-width:540px}
    }
</style>

<div class="acc-wrap">
    <div class="acc-breadcrumb">
        <a href="{{ route('account.index') }}">Minha Conta</a>
        <span>›</span>
        <span>Meus Pedidos</span>
    </div>

    <h1 class="acc-page-title">Meus Pedidos</h1>

    <div class="acc-orders-table">
        @if($orders->count())
            <table>
                <thead>
                    <tr>
                        <th>Pedido</th>
                        <th>Data</th>
                        <th>Status</th>
                        <th>Itens</th>
                        <th>Total</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($orders as $order)
                    <tr>
                        <td><a href="{{ route('account.orders.show', $order->uuid) }}" class="acc-order-link">#{{ Str::upper(Str::substr($order->uuid, 0, 8)) }}</a></td>
                        <td>{{ $order->created_at->format('d/m/Y H:i') }}</td>
                        <td><span class="acc-status {{ $order->status }}">{{ str_replace('_', ' ', $order->status) }}</span></td>
                        <td>{{ $order->items->count() }} {{ $order->items->count() === 1 ? 'item' : 'itens' }}</td>
                        <td><strong>R$ {{ number_format($order->total_amount, 2, ',', '.') }}</strong></td>
                        <td><a href="{{ route('account.orders.show', $order->uuid) }}" class="acc-order-link">Ver →</a></td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <div class="acc-empty">
                <p>Você ainda não tem pedidos.</p>
                <a href="{{ route('storefront.products.index') }}" style="color:var(--ml-primary);font-weight:600;margin-top:8px;display:inline-block">Explorar Produtos →</a>
            </div>
        @endif
    </div>

    @if($orders->hasPages())
    <div class="acc-pagination">
        {{ $orders->links() }}
    </div>
    @endif
</div>
@endsection
