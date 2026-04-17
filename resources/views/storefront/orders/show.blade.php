@extends('layouts.storefront')

@section('title', 'Pedido #' . substr($order->uuid, 0, 8) . ' — Multiloja')

@section('content')
    @php
        $statusColors = [
            'new' => 'var(--ml-primary)',
            'awaiting_payment' => '#f59e0b',
            'paid' => 'var(--ml-green)',
            'sent_to_supplier' => 'var(--ml-primary)',
            'accepted_by_supplier' => 'var(--ml-primary)',
            'invoiced' => 'var(--ml-primary)',
            'shipped' => '#7c3aed',
            'delivered' => 'var(--ml-green)',
            'canceled' => 'var(--ml-red)',
            'operational_failure' => 'var(--ml-red)',
        ];
        $statusLabels = [
            'new' => 'Novo',
            'awaiting_payment' => 'Aguardando pagamento',
            'paid' => 'Pago',
            'sent_to_supplier' => 'Enviado ao fornecedor',
            'accepted_by_supplier' => 'Aceito pelo fornecedor',
            'invoiced' => 'Faturado',
            'shipped' => 'Enviado',
            'delivered' => 'Entregue',
            'canceled' => 'Cancelado',
            'operational_failure' => 'Falha operacional',
        ];
        $statusIcons = [
            'new' => '<circle cx="12" cy="12" r="10" fill="none" stroke="currentColor" stroke-width="2"/><path d="M12 6v6l4 2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>',
            'awaiting_payment' => '<circle cx="12" cy="12" r="10" fill="none" stroke="currentColor" stroke-width="2"/><path d="M12 6v6l4 2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>',
            'paid' => '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" fill="none" stroke="currentColor" stroke-width="2"/><polyline points="22 4 12 14.01 9 11.01" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>',
            'shipped' => '<rect x="1" y="3" width="15" height="13" rx="2" fill="none" stroke="currentColor" stroke-width="2"/><path d="M16 8h4l3 3v5h-7V8z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><circle cx="5.5" cy="18.5" r="2.5" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="18.5" cy="18.5" r="2.5" fill="none" stroke="currentColor" stroke-width="2"/>',
            'delivered' => '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" fill="none" stroke="currentColor" stroke-width="2"/><polyline points="22 4 12 14.01 9 11.01" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>',
            'canceled' => '<circle cx="12" cy="12" r="10" fill="none" stroke="currentColor" stroke-width="2"/><line x1="15" y1="9" x2="9" y2="15" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><line x1="9" y1="9" x2="15" y2="15" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>',
        ];
        $color = $statusColors[$order->status] ?? 'var(--ml-gray-500)';
        $label = $statusLabels[$order->status] ?? ucfirst($order->status);
    @endphp

    <div class="ml-breadcrumb">
        <a href="{{ route('storefront.home') }}">Início</a>
        <span class="sep">›</span>
        <span style="color:var(--ml-gray-700)">Pedido</span>
    </div>

    {{-- HEADER --}}
    <div class="ml-card mb-16">
        <div class="ml-card-body d-flex" style="justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px">
            <div>
                <h1 style="font-size:22px;font-weight:700;margin-bottom:4px;letter-spacing:-.3px">Pedido #{{ substr($order->uuid, 0, 8) }}</h1>
                <div class="text-sm text-muted">{{ $order->placed_at ? $order->placed_at->format('d/m/Y H:i') : $order->created_at->format('d/m/Y H:i') }}</div>
            </div>
            <span class="order-status-badge" style="--status-color:{{ $color }}">
                @if(isset($statusIcons[$order->status]))
                    <svg width="16" height="16" viewBox="0 0 24 24" style="color:{{ $color }};flex-shrink:0">{!! $statusIcons[$order->status] !!}</svg>
                @endif
                {{ $label }}
            </span>
        </div>
    </div>

    <div class="order-grid">
        {{-- MAIN --}}
        <div>
            {{-- ITEMS --}}
            <div class="ml-card mb-16">
                <div class="ml-card-body" style="padding:0">
                    <div style="padding:16px 20px;border-bottom:1px solid var(--ml-gray-100)">
                        <h2 style="font-size:16px;font-weight:700">Itens do pedido ({{ $order->items->count() }})</h2>
                    </div>
                    @foreach($order->items as $item)
                        <div style="display:grid;grid-template-columns:64px 1fr auto;gap:12px;align-items:center;padding:16px 20px;{{ !$loop->first ? 'border-top:1px solid var(--ml-gray-100)' : '' }}">
                            <div style="width:64px;height:64px;border-radius:var(--ml-radius);background:var(--ml-gray-50);display:flex;align-items:center;justify-content:center;overflow:hidden;border:1px solid var(--ml-gray-100)">
                                @if($item->image_url)
                                    <img src="{{ $item->image_url }}" style="max-width:100%;max-height:100%;object-fit:contain;padding:4px">
                                @else
                                    <svg width="24" height="24" fill="var(--ml-gray-300)" viewBox="0 0 24 24"><path d="M21 19V5c0-1.1-.9-2-2-2H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2zM8.5 13.5l2.5 3.01L14.5 12l4.5 6H5l3.5-4.5z"/></svg>
                                @endif
                            </div>
                            <div style="min-width:0">
                                <div style="font-size:14px;color:var(--ml-gray-800);overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $item->product_name }}</div>
                                @if($item->variant_preference)
                                    <div class="text-xs text-muted">{{ $item->variant_preference }}</div>
                                @endif
                                <div class="text-xs text-muted">{{ $item->quantity }} × R$ {{ number_format((float) $item->unit_price, 2, ',', '.') }}</div>
                            </div>
                            <div style="font-weight:600;white-space:nowrap;font-size:15px">R$ {{ number_format((float) $item->total_price, 2, ',', '.') }}</div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- TIMELINE --}}
            @if($order->events && $order->events->isNotEmpty())
            <div class="ml-card mb-16">
                <div class="ml-card-body">
                    <h2 style="font-size:16px;font-weight:700;margin-bottom:16px">Histórico do pedido</h2>
                    <div class="ml-timeline">
                        @foreach($order->events->sortByDesc('created_at') as $event)
                            <div class="ml-timeline-item">
                                <div class="ml-timeline-dot" style="background:{{ $statusColors[$event->to_status ?? ''] ?? 'var(--ml-gray-400)' }}"></div>
                                <div>
                                    <div style="font-weight:500;font-size:14px">{{ $statusLabels[$event->to_status ?? ''] ?? $event->to_status ?? $event->type }}</div>
                                    @if($event->note)<div class="text-xs text-muted">{{ $event->note }}</div>@endif
                                    <div class="text-xs text-muted">{{ $event->created_at->format('d/m/Y H:i') }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
            @endif
        </div>

        {{-- SIDEBAR --}}
        <div>
            {{-- FINANCIAL --}}
            <div class="ml-card mb-16">
                <div class="ml-card-body">
                    <h3 style="font-size:16px;font-weight:700;margin-bottom:12px">Valores</h3>
                    <div class="d-flex" style="justify-content:space-between;margin-bottom:8px"><span class="text-muted">Subtotal</span><span style="font-weight:500">R$ {{ number_format((float) $order->subtotal_amount, 2, ',', '.') }}</span></div>
                    <div class="d-flex" style="justify-content:space-between;margin-bottom:8px"><span class="text-muted">Frete</span><span style="font-weight:500">R$ {{ number_format((float) $order->shipping_amount, 2, ',', '.') }}</span></div>
                    <hr style="margin:12px 0;border:none;border-top:1.5px solid var(--ml-gray-100)">
                    <div class="d-flex" style="justify-content:space-between;align-items:baseline"><span style="font-weight:700;font-size:18px">Total</span><span style="font-weight:800;font-size:22px;color:var(--ml-gray-900)">R$ {{ number_format((float) $order->total_amount, 2, ',', '.') }}</span></div>
                    @if($order->shipping_service)
                        <div class="text-xs text-muted mt-4">{{ $order->shipping_service }}{{ $order->shipping_provider ? ' · ' . $order->shipping_provider : '' }}</div>
                    @endif
                </div>
            </div>

            {{-- PAYMENT --}}
            @if($order->payments && $order->payments->isNotEmpty())
            <div class="ml-card mb-16">
                <div class="ml-card-body">
                    <h3 style="font-size:16px;font-weight:700;margin-bottom:12px">Pagamento</h3>
                    @foreach($order->payments as $payment)
                        <div style="padding:12px 14px;background:var(--ml-gray-50);border-radius:var(--ml-radius);margin-bottom:8px;border:1px solid var(--ml-gray-100)">
                            <div class="d-flex" style="justify-content:space-between;align-items:center">
                                <span class="text-sm" style="font-weight:600">{{ ucfirst($payment->provider) }}</span>
                                <span class="ml-badge" style="font-size:11px;{{ $payment->status === 'paid' ? 'background:var(--ml-green);color:#fff' : 'background:#fef3c7;color:#92400e' }}">{{ ucfirst($payment->status) }}</span>
                            </div>
                            <div class="text-sm" style="margin-top:4px">R$ {{ number_format((float) $payment->amount, 2, ',', '.') }}</div>
                            @if($payment->checkout_url && $payment->status !== 'paid')
                                <a href="{{ $payment->checkout_url }}" target="_blank" class="ml-btn ml-btn-success ml-btn-full" style="margin-top:8px;font-size:13px">Pagar agora</a>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
            @endif

            {{-- ADDRESS --}}
            @if($order->shippingAddress)
            <div class="ml-card mb-16">
                <div class="ml-card-body">
                    <h3 style="font-size:16px;font-weight:700;margin-bottom:8px">Endereço de entrega</h3>
                    <div class="text-sm" style="color:var(--ml-gray-700);line-height:1.6">
                        @if($order->shippingAddress->recipient_name)
                            <strong>{{ $order->shippingAddress->recipient_name }}</strong><br>
                        @endif
                        {{ $order->shippingAddress->oneLine() }}
                    </div>
                </div>
            </div>
            @endif

            {{-- CUSTOMER --}}
            <div class="ml-card">
                <div class="ml-card-body">
                    <h3 style="font-size:16px;font-weight:700;margin-bottom:8px">Cliente</h3>
                    <div class="text-sm" style="line-height:1.6">
                        <div><strong>{{ $order->customer_name }}</strong></div>
                        <div class="text-muted">{{ $order->customer_email }}</div>
                        @if($order->customer_phone)<div class="text-muted">{{ $order->customer_phone }}</div>@endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <style>
        .order-grid{display:grid;grid-template-columns:1fr 380px;gap:24px;align-items:start}
        .order-status-badge{display:inline-flex;align-items:center;gap:6px;font-size:14px;font-weight:600;padding:8px 18px;border-radius:var(--ml-radius);background:color-mix(in srgb,var(--status-color) 10%,transparent);color:var(--status-color);border:1.5px solid color-mix(in srgb,var(--status-color) 20%,transparent)}
        .ml-timeline{position:relative;padding-left:28px}
        .ml-timeline::before{content:'';position:absolute;left:7px;top:8px;bottom:8px;width:2px;background:var(--ml-gray-200);border-radius:1px}
        .ml-timeline-item{position:relative;margin-bottom:20px}
        .ml-timeline-item:last-child{margin-bottom:0}
        .ml-timeline-dot{position:absolute;left:-28px;top:4px;width:16px;height:16px;border-radius:50%;border:2.5px solid #fff;box-shadow:0 0 0 2px var(--ml-gray-200)}
        @media(max-width:900px){.order-grid{grid-template-columns:1fr}}
    </style>
@endsection
