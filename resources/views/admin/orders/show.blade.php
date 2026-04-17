@extends('layouts.admin')

@section('title', 'Pedido #' . substr($order->uuid, 0, 8) . ' — Admin')
@section('page-title', 'Pedido #' . substr($order->uuid, 0, 8))

@section('content')
    @php
        $statusColors = [
            'novo' => 'blue', 'aguardando_pagamento' => 'orange', 'pago' => 'green',
            'enviado_ao_fornecedor' => 'blue', 'aceito_pelo_fornecedor' => 'blue',
            'faturado' => 'blue', 'enviado' => 'blue', 'entregue' => 'green',
            'cancelado' => 'red', 'falha_operacional' => 'red',
        ];
        $statusLabels = [
            'novo' => 'Novo', 'aguardando_pagamento' => 'Aguardando pagamento', 'pago' => 'Pago',
            'enviado_ao_fornecedor' => 'Enviado ao fornecedor', 'aceito_pelo_fornecedor' => 'Aceito pelo fornecedor',
            'faturado' => 'Faturado', 'enviado' => 'Enviado', 'entregue' => 'Entregue',
            'cancelado' => 'Cancelado', 'falha_operacional' => 'Falha operacional',
        ];
        $allStatuses = $statuses;
    @endphp

    {{-- HEADER --}}
    <div class="d-flex mb-24" style="justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px">
        <div>
            <a href="{{ route('admin.dashboard') }}" class="text-sm text-muted" style="display:inline-flex;align-items:center;gap:4px;margin-bottom:8px">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M20 11H7.83l5.59-5.59L12 4l-8 8 8 8 1.41-1.41L7.83 13H20v-2z"/></svg>
                Voltar ao dashboard
            </a>
            <h1 style="font-size:22px;font-weight:600">Pedido #{{ substr($order->uuid, 0, 8) }}</h1>
            <div class="text-sm text-muted">{{ $order->placed_at ? $order->placed_at->format('d/m/Y H:i') : $order->created_at->format('d/m/Y H:i') }}</div>
        </div>
        <span class="adm-badge adm-badge-{{ $statusColors[$order->status] ?? 'gray' }}" style="font-size:14px;padding:8px 16px">{{ $statusLabels[$order->status] ?? ucfirst($order->status) }}</span>
    </div>

    <div style="display:grid;grid-template-columns:1fr 360px;gap:20px;align-items:start" class="order-detail-grid">
        {{-- MAIN --}}
        <div>
            {{-- UPDATE STATUS --}}
            <div class="adm-card mb-16">
                <div class="adm-card-header">Atualizar status</div>
                <div class="adm-card-body">
                    <form action="{{ route('admin.orders.update-status', $order) }}" method="POST">
                        @csrf @method('PATCH')
                        <div class="d-flex gap-12" style="flex-wrap:wrap;align-items:end">
                            <div style="flex:1;min-width:200px">
                                <label style="display:block;font-size:12px;font-weight:500;margin-bottom:4px;color:var(--adm-gray-600)">Novo status</label>
                                <select name="status" class="adm-input adm-select" required>
                                    @foreach($allStatuses as $st)
                                        <option value="{{ $st }}" {{ $order->status === $st ? 'selected' : '' }}>{{ $statusLabels[$st] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div style="flex:2;min-width:200px">
                                <label style="display:block;font-size:12px;font-weight:500;margin-bottom:4px;color:var(--adm-gray-600)">Nota (opcional)</label>
                                <input type="text" name="note" class="adm-input" placeholder="Observação sobre a atualização">
                            </div>
                            <button type="submit" class="adm-btn adm-btn-primary">Atualizar</button>
                        </div>
                        @error('status') <div style="color:var(--adm-red);font-size:12px;margin-top:4px">{{ $message }}</div> @enderror
                    </form>
                </div>
            </div>

            {{-- ITEMS --}}
            <div class="adm-card mb-16">
                <div class="adm-card-header">Itens ({{ $order->items->count() }})</div>
                <div class="adm-card-body" style="padding:0">
                    <table class="adm-table">
                        <thead>
                            <tr>
                                <th></th>
                                <th>Produto</th>
                                <th>Cód</th>
                                <th>Qtd</th>
                                <th>Unitário</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($order->items as $item)
                                <tr>
                                    <td style="width:48px">
                                        <div style="width:40px;height:40px;border-radius:4px;background:var(--adm-gray-50);overflow:hidden;display:flex;align-items:center;justify-content:center">
                                            @if($item->image_url)
                                                <img src="{{ $item->image_url }}" style="width:100%;height:100%;object-fit:contain;padding:2px">
                                            @endif
                                        </div>
                                    </td>
                                    <td>
                                        <div style="font-weight:500">{{ Str::limit($item->product_name, 50) }}</div>
                                        @if($item->variant_preference)<div class="text-xs text-muted">{{ $item->variant_preference }}</div>@endif
                                    </td>
                                    <td class="text-sm text-muted" style="font-family:monospace">{{ $item->supplier_code ?? '—' }}</td>
                                    <td>{{ $item->quantity }}</td>
                                    <td style="white-space:nowrap">R$ {{ number_format((float) $item->unit_price, 2, ',', '.') }}</td>
                                    <td style="white-space:nowrap;font-weight:500">R$ {{ number_format((float) $item->total_price, 2, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- TIMELINE --}}
            @if($order->events && $order->events->isNotEmpty())
            <div class="adm-card mb-16">
                <div class="adm-card-header">Histórico</div>
                <div class="adm-card-body">
                    <div style="position:relative;padding-left:28px">
                        <div style="position:absolute;left:8px;top:8px;bottom:8px;width:2px;background:var(--adm-gray-100)"></div>
                        @foreach($order->events->sortByDesc('created_at') as $event)
                            @php $evColor = $statusColors[$event->to_status ?? ''] ?? 'gray'; @endphp
                            <div style="position:relative;margin-bottom:20px">
                                <div style="position:absolute;left:-28px;top:4px;width:16px;height:16px;border-radius:50%;background:var(--adm-{{ $evColor }},var(--adm-gray-300));border:3px solid #fff;box-shadow:0 0 0 2px var(--adm-gray-100)"></div>
                                <div class="d-flex gap-8" style="align-items:baseline;flex-wrap:wrap">
                                    <span class="adm-badge adm-badge-{{ $evColor }}">{{ $statusLabels[$event->to_status ?? ''] ?? $event->type ?? 'Evento' }}</span>
                                    <span class="text-xs text-muted">{{ $event->created_at->format('d/m/Y H:i') }}</span>
                                </div>
                                @if($event->note)
                                    <div class="text-sm text-muted" style="margin-top:4px">{{ $event->note }}</div>
                                @endif
                                @if($event->from_status)
                                    <div class="text-xs text-muted" style="margin-top:2px">{{ $statusLabels[$event->from_status] ?? $event->from_status }} → {{ $statusLabels[$event->to_status ?? ''] ?? $event->to_status }}</div>
                                @endif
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
            <div class="adm-card mb-16">
                <div class="adm-card-header">Financeiro</div>
                <div class="adm-card-body">
                    <div class="d-flex" style="justify-content:space-between;margin-bottom:8px"><span class="text-muted">Subtotal</span><span>R$ {{ number_format((float) $order->subtotal_amount, 2, ',', '.') }}</span></div>
                    <div class="d-flex" style="justify-content:space-between;margin-bottom:8px"><span class="text-muted">Frete</span><span>R$ {{ number_format((float) $order->shipping_amount, 2, ',', '.') }}</span></div>
                    <hr style="margin:10px 0;border:none;border-top:1px solid var(--adm-gray-100)">
                    <div class="d-flex" style="justify-content:space-between"><span style="font-size:18px;font-weight:600">Total</span><span style="font-size:20px;font-weight:700">R$ {{ number_format((float) $order->total_amount, 2, ',', '.') }}</span></div>
                    @if($order->shipping_service)
                        <div class="text-xs text-muted" style="margin-top:8px">
                            Frete: {{ $order->shipping_service }}
                            @if($order->shipping_provider) · {{ $order->shipping_provider }} @endif
                        </div>
                    @endif
                </div>
            </div>

            {{-- PAYMENTS --}}
            @if($order->payments && $order->payments->isNotEmpty())
            <div class="adm-card mb-16">
                <div class="adm-card-header">Pagamentos</div>
                <div class="adm-card-body">
                    @foreach($order->payments as $payment)
                        <div style="padding:10px;background:var(--adm-gray-50);border-radius:6px;margin-bottom:8px">
                            <div class="d-flex" style="justify-content:space-between;align-items:center">
                                <span style="font-weight:500">{{ ucfirst($payment->provider) }}</span>
                                <span class="adm-badge {{ $payment->status === 'paid' ? 'adm-badge-green' : 'adm-badge-orange' }}">{{ ucfirst($payment->status) }}</span>
                            </div>
                            <div class="text-sm" style="margin-top:4px">R$ {{ number_format((float) $payment->amount, 2, ',', '.') }}</div>
                            @if($payment->external_id)
                                <div class="text-xs text-muted" style="margin-top:2px;font-family:monospace">{{ $payment->external_id }}</div>
                            @endif
                            @if($payment->checkout_url)
                                <a href="{{ $payment->checkout_url }}" target="_blank" class="text-xs" style="display:block;margin-top:4px">Link de pagamento ↗</a>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
            @endif

            {{-- CUSTOMER --}}
            <div class="adm-card mb-16">
                <div class="adm-card-header">Cliente</div>
                <div class="adm-card-body">
                    <div style="font-weight:500;margin-bottom:4px">{{ $order->customer_name }}</div>
                    <div class="text-sm text-muted">{{ $order->customer_email }}</div>
                    @if($order->customer_phone)
                        <div class="text-sm text-muted">{{ $order->customer_phone }}</div>
                    @endif
                </div>
            </div>

            {{-- ADDRESS --}}
            @if($order->shippingAddress)
            <div class="adm-card mb-16">
                <div class="adm-card-header">Endereço</div>
                <div class="adm-card-body">
                    @if($order->shippingAddress->recipient_name)
                        <div style="font-weight:500;margin-bottom:4px">{{ $order->shippingAddress->recipient_name }}</div>
                    @endif
                    <div class="text-sm text-muted" style="line-height:1.6">{{ $order->shippingAddress->oneLine() }}</div>
                </div>
            </div>
            @endif

            {{-- NOTES --}}
            @if($order->notes)
            <div class="adm-card">
                <div class="adm-card-header">Observações</div>
                <div class="adm-card-body">
                    <div class="text-sm" style="white-space:pre-wrap">{{ $order->notes }}</div>
                </div>
            </div>
            @endif
        </div>
    </div>

    <style>
        @media(max-width:900px) {
            .order-detail-grid { grid-template-columns:1fr !important; }
        }
    </style>
@endsection
