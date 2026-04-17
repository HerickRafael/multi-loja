@extends('layouts.storefront')

@section('title', 'Pedido #' . Str::upper(Str::substr($order->uuid, 0, 8)) . ' — Multiloja')

@section('content')
<style>
    .acc-wrap{max-width:960px;margin:0 auto}
    .acc-breadcrumb{display:flex;align-items:center;gap:8px;font-size:13px;color:var(--ml-gray-400);margin-bottom:20px;flex-wrap:wrap}
    .acc-breadcrumb a{color:var(--ml-gray-500);text-decoration:none}
    .acc-breadcrumb a:hover{color:var(--ml-primary);text-decoration:underline}

    .od-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:24px;flex-wrap:wrap;gap:12px}
    .od-header h1{font-size:20px;font-weight:700;color:var(--ml-gray-900)}
    .od-header-meta{display:flex;align-items:center;gap:12px;font-size:13px;color:var(--ml-gray-500)}

    .acc-status{display:inline-block;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:600;text-transform:capitalize}
    .acc-status.novo{background:#dbeafe;color:#1d4ed8}
    .acc-status.aguardando_pagamento{background:#fef3c7;color:#92400e}
    .acc-status.pago{background:#d1fae5;color:#065f46}
    .acc-status.enviado_ao_fornecedor,.acc-status.aceito_pelo_fornecedor{background:#e0e7ff;color:#3730a3}
    .acc-status.faturado{background:#ede9fe;color:#5b21b6}
    .acc-status.enviado{background:#cffafe;color:#155e75}
    .acc-status.entregue{background:#d1fae5;color:#065f46}
    .acc-status.cancelado,.acc-status.falha_operacional{background:#fee2e2;color:#991b1b}

    .od-grid{display:grid;grid-template-columns:1fr 320px;gap:20px}
    .od-card{background:var(--ml-white);border:1px solid var(--ml-gray-100);border-radius:var(--ml-radius-lg);overflow:hidden}
    .od-card-title{padding:14px 18px;font-size:13px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--ml-gray-500);background:var(--ml-gray-50);border-bottom:1px solid var(--ml-gray-100)}

    .od-item{display:flex;gap:14px;padding:14px 18px;border-bottom:1px solid var(--ml-gray-50);align-items:center}
    .od-item:last-child{border-bottom:none}
    .od-item-img{width:56px;height:56px;border-radius:var(--ml-radius-md);object-fit:cover;background:var(--ml-gray-50);flex-shrink:0}
    .od-item-info{flex:1;min-width:0}
    .od-item-name{font-size:13px;font-weight:600;color:var(--ml-gray-900);overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
    .od-item-variant{font-size:12px;color:var(--ml-gray-500);margin-top:2px}
    .od-item-qty{font-size:12px;color:var(--ml-gray-400);margin-top:2px}
    .od-item-price{font-size:14px;font-weight:700;color:var(--ml-gray-900);white-space:nowrap}

    .od-summary{padding:18px}
    .od-summary-row{display:flex;justify-content:space-between;font-size:13px;color:var(--ml-gray-600);padding:4px 0}
    .od-summary-row.total{font-size:15px;font-weight:700;color:var(--ml-gray-900);border-top:1px solid var(--ml-gray-100);padding-top:10px;margin-top:6px}

    .od-sidebar-section{padding:16px 18px;border-bottom:1px solid var(--ml-gray-50)}
    .od-sidebar-section:last-child{border-bottom:none}
    .od-sidebar-label{font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.5px;color:var(--ml-gray-400);margin-bottom:6px}
    .od-sidebar-value{font-size:13px;color:var(--ml-gray-700);line-height:1.5}

    .od-timeline{padding:18px}
    .od-event{display:flex;gap:12px;padding-bottom:16px;position:relative}
    .od-event:last-child{padding-bottom:0}
    .od-event::before{content:'';position:absolute;left:7px;top:18px;bottom:0;width:2px;background:var(--ml-gray-100)}
    .od-event:last-child::before{display:none}
    .od-event-dot{width:16px;height:16px;border-radius:50%;background:var(--ml-primary);flex-shrink:0;margin-top:2px;border:3px solid rgba(37,99,235,.15);position:relative;z-index:1}
    .od-event-content{flex:1}
    .od-event-title{font-size:13px;font-weight:600;color:var(--ml-gray-900)}
    .od-event-desc{font-size:12px;color:var(--ml-gray-500);margin-top:2px}
    .od-event-time{font-size:11px;color:var(--ml-gray-400);margin-top:2px}

    .od-payment{padding:16px 18px}
    .od-pay-row{display:flex;justify-content:space-between;font-size:13px;color:var(--ml-gray-600);padding:4px 0}

    @media(max-width:768px){
        .od-grid{grid-template-columns:1fr}
    }
</style>

<div class="acc-wrap">
    <div class="acc-breadcrumb">
        <a href="{{ route('account.index') }}">Minha Conta</a>
        <span>›</span>
        <a href="{{ route('account.orders') }}">Pedidos</a>
        <span>›</span>
        <span>#{{ Str::upper(Str::substr($order->uuid, 0, 8)) }}</span>
    </div>

    <div class="od-header">
        <h1>Pedido #{{ Str::upper(Str::substr($order->uuid, 0, 8)) }}</h1>
        <div class="od-header-meta">
            <span>{{ $order->created_at->format('d/m/Y H:i') }}</span>
            <span class="acc-status {{ $order->status }}">{{ str_replace('_', ' ', $order->status) }}</span>
        </div>
    </div>

    <div class="od-grid">
        <div>
            {{-- Itens --}}
            <div class="od-card" style="margin-bottom:20px">
                <div class="od-card-title">Itens do Pedido</div>
                @foreach($order->items as $item)
                <div class="od-item">
                    <img src="{{ $item->image_url ?: asset('img/placeholder.png') }}" alt="" class="od-item-img">
                    <div class="od-item-info">
                        <div class="od-item-name">{{ $item->product_name }}</div>
                        @if($item->variation_name)
                        <div class="od-item-variant">{{ $item->variation_name }}</div>
                        @endif
                        <div class="od-item-qty">Qtd: {{ $item->quantity }} × R$ {{ number_format($item->unit_price, 2, ',', '.') }}</div>
                    </div>
                    <div class="od-item-price">R$ {{ number_format($item->total_price, 2, ',', '.') }}</div>
                </div>
                @endforeach
                <div class="od-summary">
                    <div class="od-summary-row">
                        <span>Subtotal</span>
                        <span>R$ {{ number_format($order->subtotal_amount, 2, ',', '.') }}</span>
                    </div>
                    <div class="od-summary-row">
                        <span>Frete</span>
                        <span>{{ $order->shipping_amount > 0 ? 'R$ ' . number_format($order->shipping_amount, 2, ',', '.') : 'Grátis' }}</span>
                    </div>
                    <div class="od-summary-row total">
                        <span>Total</span>
                        <span>R$ {{ number_format($order->total_amount, 2, ',', '.') }}</span>
                    </div>
                </div>
            </div>

            {{-- Timeline --}}
            @if($order->events->count())
            <div class="od-card">
                <div class="od-card-title">Histórico</div>
                <div class="od-timeline">
                    @foreach($order->events as $event)
                    <div class="od-event">
                        <div class="od-event-dot"></div>
                        <div class="od-event-content">
                            <div class="od-event-title">{{ $event->title }}</div>
                            @if($event->description)
                            <div class="od-event-desc">{{ $event->description }}</div>
                            @endif
                            <div class="od-event-time">{{ $event->created_at->format('d/m/Y H:i') }}</div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif
        </div>

        {{-- Sidebar --}}
        <div>
            <div class="od-card" style="margin-bottom:20px">
                <div class="od-card-title">Informações</div>
                <div class="od-sidebar-section">
                    <div class="od-sidebar-label">Cliente</div>
                    <div class="od-sidebar-value">
                        {{ $order->customer_name }}<br>
                        @if($order->customer_email){{ $order->customer_email }}<br>@endif
                        @if($order->customer_phone){{ $order->customer_phone }}@endif
                    </div>
                </div>
                @if($order->shippingAddress)
                <div class="od-sidebar-section">
                    <div class="od-sidebar-label">Endereço de Entrega</div>
                    <div class="od-sidebar-value">
                        {{ $order->shippingAddress->street }}, {{ $order->shippingAddress->number }}
                        @if($order->shippingAddress->complement)<br>{{ $order->shippingAddress->complement }}@endif
                        <br>{{ $order->shippingAddress->neighborhood }}
                        <br>{{ $order->shippingAddress->city }} - {{ $order->shippingAddress->state }}
                        <br>CEP {{ $order->shippingAddress->zipcode }}
                    </div>
                </div>
                @endif
                @if($order->shipping_service)
                <div class="od-sidebar-section">
                    <div class="od-sidebar-label">Frete</div>
                    <div class="od-sidebar-value">{{ $order->shipping_provider }} — {{ $order->shipping_service }}</div>
                </div>
                @endif
            </div>

            {{-- Pagamentos --}}
            @if($order->payments->count())
            <div class="od-card">
                <div class="od-card-title">Pagamento</div>
                <div class="od-payment">
                    @foreach($order->payments as $payment)
                    <div class="od-pay-row">
                        <span>{{ ucfirst($payment->method ?? $payment->provider) }}</span>
                        <span>R$ {{ number_format($payment->amount, 2, ',', '.') }}</span>
                    </div>
                    <div class="od-pay-row">
                        <span style="color:var(--ml-gray-400)">Status</span>
                        <span class="acc-status {{ $payment->status }}">{{ $payment->status }}</span>
                    </div>
                    @if($payment->paid_at)
                    <div class="od-pay-row">
                        <span style="color:var(--ml-gray-400)">Pago em</span>
                        <span>{{ $payment->paid_at->format('d/m/Y H:i') }}</span>
                    </div>
                    @endif
                    @endforeach
                </div>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
