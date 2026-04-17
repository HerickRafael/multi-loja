@extends('layouts.storefront')

@section('title', 'Minha Conta — Multiloja')

@section('content')
<style>
    .acc-wrap{max-width:960px;margin:0 auto}
    .acc-greeting{margin-bottom:24px}
    .acc-greeting h1{font-size:22px;font-weight:700;color:var(--ml-gray-900)}
    .acc-greeting p{font-size:14px;color:var(--ml-gray-500);margin-top:4px}
    .acc-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:14px;margin-bottom:32px}
    .acc-card{background:var(--ml-white);border:1px solid var(--ml-gray-100);border-radius:var(--ml-radius-lg);padding:20px;text-decoration:none;color:inherit;transition:all .2s;display:flex;align-items:center;gap:14px}
    .acc-card:hover{border-color:var(--ml-primary);box-shadow:0 4px 12px rgba(37,99,235,.1);text-decoration:none;color:inherit}
    .acc-card-icon{width:42px;height:42px;border-radius:10px;display:flex;align-items:center;justify-content:center;flex-shrink:0}
    .acc-card-icon svg{width:22px;height:22px}
    .acc-card-icon.blue{background:rgba(37,99,235,.08);color:var(--ml-primary)}
    .acc-card-icon.green{background:rgba(34,197,94,.08);color:#16a34a}
    .acc-card-icon.purple{background:rgba(139,92,246,.08);color:#7c3aed}
    .acc-card-icon.red{background:rgba(239,68,68,.08);color:var(--ml-error)}
    .acc-card-text h3{font-size:14px;font-weight:600;color:var(--ml-gray-900)}
    .acc-card-text p{font-size:12px;color:var(--ml-gray-500);margin-top:2px}

    .acc-section-title{font-size:16px;font-weight:700;color:var(--ml-gray-900);margin-bottom:14px;display:flex;align-items:center;justify-content:space-between}
    .acc-section-title a{font-size:13px;font-weight:500;color:var(--ml-primary);text-decoration:none}
    .acc-section-title a:hover{text-decoration:underline}

    .acc-orders-table{width:100%;background:var(--ml-white);border:1px solid var(--ml-gray-100);border-radius:var(--ml-radius-lg);overflow:hidden}
    .acc-orders-table table{width:100%;border-collapse:collapse}
    .acc-orders-table th{text-align:left;padding:12px 16px;font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.5px;color:var(--ml-gray-500);background:var(--ml-gray-50);border-bottom:1px solid var(--ml-gray-100)}
    .acc-orders-table td{padding:12px 16px;font-size:13px;color:var(--ml-gray-700);border-bottom:1px solid var(--ml-gray-50)}
    .acc-orders-table tr:last-child td{border-bottom:none}
    .acc-orders-table tr:hover td{background:var(--ml-gray-50)}
    .acc-order-link{color:var(--ml-primary);font-weight:600;text-decoration:none}
    .acc-order-link:hover{text-decoration:underline}
    .acc-empty{text-align:center;padding:40px 20px;color:var(--ml-gray-400);font-size:14px}

    .acc-status{display:inline-block;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:600;text-transform:capitalize}
    .acc-status.novo{background:#dbeafe;color:#1d4ed8}
    .acc-status.aguardando_pagamento{background:#fef3c7;color:#92400e}
    .acc-status.pago{background:#d1fae5;color:#065f46}
    .acc-status.enviado_ao_fornecedor,.acc-status.aceito_pelo_fornecedor{background:#e0e7ff;color:#3730a3}
    .acc-status.faturado{background:#ede9fe;color:#5b21b6}
    .acc-status.enviado{background:#cffafe;color:#155e75}
    .acc-status.entregue{background:#d1fae5;color:#065f46}
    .acc-status.cancelado,.acc-status.falha_operacional{background:#fee2e2;color:#991b1b}

    @media(max-width:640px){
        .acc-grid{grid-template-columns:1fr 1fr}
        .acc-orders-table{overflow-x:auto}
        .acc-orders-table table{min-width:500px}
    }
</style>

<div class="acc-wrap">
    <div class="acc-greeting">
        <h1>Olá, {{ Str::before($customer->name, ' ') }}!</h1>
        <p>Gerencie sua conta, pedidos e dados pessoais.</p>
    </div>

    <div class="acc-grid">
        <a href="{{ route('account.orders') }}" class="acc-card">
            <div class="acc-card-icon blue">
                <svg viewBox="0 0 24 24"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-5 14H7v-2h7v2zm3-4H7v-2h10v2zm0-4H7V7h10v2z" fill="currentColor"/></svg>
            </div>
            <div class="acc-card-text">
                <h3>Meus Pedidos</h3>
                <p>Acompanhe suas compras</p>
            </div>
        </a>
        <a href="{{ route('account.profile') }}" class="acc-card">
            <div class="acc-card-icon green">
                <svg viewBox="0 0 24 24"><path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z" fill="currentColor"/></svg>
            </div>
            <div class="acc-card-text">
                <h3>Meus Dados</h3>
                <p>Nome, telefone e senha</p>
            </div>
        </a>
        <a href="{{ route('storefront.products.index') }}" class="acc-card">
            <div class="acc-card-icon purple">
                <svg viewBox="0 0 24 24"><path d="M19 6h-2c0-2.76-2.24-5-5-5S7 3.24 7 6H5c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V8c0-1.1-.9-2-2-2zm-7-3c1.66 0 3 1.34 3 3H9c0-1.66 1.34-3 3-3zm7 17H5V8h14v12z" fill="currentColor"/></svg>
            </div>
            <div class="acc-card-text">
                <h3>Continuar Comprando</h3>
                <p>Veja nossos produtos</p>
            </div>
        </a>
        <form method="POST" action="{{ route('logout') }}" style="margin:0">
            @csrf
            <button type="submit" class="acc-card" style="cursor:pointer;width:100%;text-align:left">
                <div class="acc-card-icon red">
                    <svg viewBox="0 0 24 24"><path d="M17 7l-1.41 1.41L18.17 11H8v2h10.17l-2.58 2.58L17 17l5-5zM4 5h8V3H4c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h8v-2H4V5z" fill="currentColor"/></svg>
                </div>
                <div class="acc-card-text">
                    <h3>Sair</h3>
                    <p>Encerrar sessão</p>
                </div>
            </button>
        </form>
    </div>

    <div class="acc-section-title">
        <span>Pedidos Recentes</span>
        @if($recentOrders->count())
            <a href="{{ route('account.orders') }}">Ver todos →</a>
        @endif
    </div>

    <div class="acc-orders-table">
        @if($recentOrders->count())
            <table>
                <thead>
                    <tr>
                        <th>Pedido</th>
                        <th>Data</th>
                        <th>Status</th>
                        <th>Itens</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($recentOrders as $order)
                    <tr>
                        <td><a href="{{ route('account.orders.show', $order->uuid) }}" class="acc-order-link">#{{ Str::upper(Str::substr($order->uuid, 0, 8)) }}</a></td>
                        <td>{{ $order->created_at->format('d/m/Y') }}</td>
                        <td><span class="acc-status {{ $order->status }}">{{ str_replace('_', ' ', $order->status) }}</span></td>
                        <td>{{ $order->items->count() }}</td>
                        <td><strong>R$ {{ number_format($order->total_amount, 2, ',', '.') }}</strong></td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <div class="acc-empty">
                <p>Você ainda não fez nenhum pedido.</p>
                <a href="{{ route('storefront.products.index') }}" style="color:var(--ml-primary);font-weight:600">Explorar Produtos →</a>
            </div>
        @endif
    </div>
</div>
@endsection
