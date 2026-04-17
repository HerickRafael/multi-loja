@extends('layouts.storefront')

@section('title', 'Checkout — Multiloja')

@section('content')
    <div class="ml-breadcrumb">
        <a href="{{ route('storefront.home') }}">Início</a>
        <span class="sep">›</span>
        <a href="{{ route('storefront.cart.show') }}">Carrinho</a>
        <span class="sep">›</span>
        <span style="color:var(--ml-gray-700)">Checkout</span>
    </div>

    <h1 style="font-size:22px;font-weight:700;margin-bottom:20px;letter-spacing:-.3px">Finalizar compra</h1>

    <form action="{{ route('storefront.checkout.store') }}" method="POST" id="checkout-form">
        @csrf
        <div class="checkout-grid">
            {{-- MAIN --}}
            <div>
                {{-- CUSTOMER DATA --}}
                <div class="ml-card mb-16">
                    <div class="ml-card-body">
                        <h2 style="font-size:18px;font-weight:600;margin-bottom:16px">
                            <span style="display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;border-radius:50%;background:var(--ml-primary);color:#fff;font-size:14px;font-weight:700;margin-right:8px">1</span>
                            Dados pessoais
                        </h2>
                        <div class="checkout-fields">
                            <div class="ml-field" style="grid-column:1/-1">
                                <label class="ml-label">Nome completo *</label>
                                <input type="text" name="name" value="{{ old('name', $form['name'] ?? '') }}" required class="ml-input" placeholder="Seu nome completo">
                                @error('name') <span class="ml-field-error">{{ $message }}</span> @enderror
                            </div>
                            <div class="ml-field">
                                <label class="ml-label">E-mail *</label>
                                <input type="email" name="email" value="{{ old('email', $form['email'] ?? '') }}" required class="ml-input" placeholder="seu@email.com">
                                @error('email') <span class="ml-field-error">{{ $message }}</span> @enderror
                            </div>
                            <div class="ml-field">
                                <label class="ml-label">Telefone *</label>
                                <input type="tel" name="phone" value="{{ old('phone', $form['phone'] ?? '') }}" required class="ml-input" placeholder="(00) 00000-0000">
                                @error('phone') <span class="ml-field-error">{{ $message }}</span> @enderror
                            </div>
                            <div class="ml-field">
                                <label class="ml-label">CPF *</label>
                                <input type="text" name="document" value="{{ old('document', $form['document'] ?? '') }}" required class="ml-input" placeholder="000.000.000-00">
                                @error('document') <span class="ml-field-error">{{ $message }}</span> @enderror
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ADDRESS --}}
                <div class="ml-card mb-16">
                    <div class="ml-card-body">
                        <h2 style="font-size:18px;font-weight:600;margin-bottom:16px">
                            <span style="display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;border-radius:50%;background:var(--ml-primary);color:#fff;font-size:14px;font-weight:700;margin-right:8px">2</span>
                            Endereço de entrega
                        </h2>
                        <div class="checkout-fields">
                            <div class="ml-field" style="max-width:180px">
                                <label class="ml-label">CEP *</label>
                                <input type="text" name="zip_code" value="{{ old('zip_code', $form['zip_code'] ?? '') }}" required class="ml-input" placeholder="00000-000" maxlength="9">
                                @error('zip_code') <span class="ml-field-error">{{ $message }}</span> @enderror
                            </div>
                            <div class="ml-field" style="grid-column:1/-1">
                                <label class="ml-label">Rua / Logradouro *</label>
                                <input type="text" name="street" value="{{ old('street', $form['street'] ?? '') }}" required class="ml-input">
                                @error('street') <span class="ml-field-error">{{ $message }}</span> @enderror
                            </div>
                            <div class="ml-field" style="max-width:120px">
                                <label class="ml-label">Número *</label>
                                <input type="text" name="number" value="{{ old('number', $form['number'] ?? '') }}" required class="ml-input">
                                @error('number') <span class="ml-field-error">{{ $message }}</span> @enderror
                            </div>
                            <div class="ml-field">
                                <label class="ml-label">Complemento</label>
                                <input type="text" name="complement" value="{{ old('complement', $form['complement'] ?? '') }}" class="ml-input" placeholder="Apto, bloco...">
                                @error('complement') <span class="ml-field-error">{{ $message }}</span> @enderror
                            </div>
                            <div class="ml-field">
                                <label class="ml-label">Bairro *</label>
                                <input type="text" name="neighborhood" value="{{ old('neighborhood', $form['neighborhood'] ?? '') }}" required class="ml-input">
                                @error('neighborhood') <span class="ml-field-error">{{ $message }}</span> @enderror
                            </div>
                            <div class="ml-field">
                                <label class="ml-label">Cidade *</label>
                                <input type="text" name="city" value="{{ old('city', $form['city'] ?? '') }}" required class="ml-input">
                                @error('city') <span class="ml-field-error">{{ $message }}</span> @enderror
                            </div>
                            <div class="ml-field" style="max-width:100px">
                                <label class="ml-label">UF *</label>
                                <input type="text" name="state" value="{{ old('state', $form['state'] ?? '') }}" required class="ml-input" maxlength="2" placeholder="SP">
                                @error('state') <span class="ml-field-error">{{ $message }}</span> @enderror
                            </div>
                        </div>
                    </div>
                </div>

                {{-- SHIPPING --}}
                <div class="ml-card mb-16">
                    <div class="ml-card-body">
                        <h2 style="font-size:18px;font-weight:600;margin-bottom:16px">
                            <span style="display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;border-radius:50%;background:var(--ml-primary);color:#fff;font-size:14px;font-weight:700;margin-right:8px">3</span>
                            Frete
                        </h2>

                        @if($quoteError)
                            <div class="ml-alert ml-alert-danger mb-16">{{ $quoteError }}</div>
                        @endif

                        @if(empty($quoteState['quotes'] ?? []))
                            <p class="text-muted mb-12">Preencha o CEP e clique para calcular o frete.</p>
                            <button type="submit" formaction="{{ route('storefront.checkout.quote') }}" class="ml-btn ml-btn-secondary">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" style="margin-right:6px"><path d="M18 18.5c.83 0 1.5-.67 1.5-1.5s-.67-1.5-1.5-1.5-1.5.67-1.5 1.5.67 1.5 1.5 1.5zm1.5-9H17V12h4.46L19.5 9.5zM6 18.5c.83 0 1.5-.67 1.5-1.5S6.83 15.5 6 15.5 4.5 16.17 4.5 17 5.17 18.5 6 18.5zM20 8l3 4v5h-2c0 1.66-1.34 3-3 3s-3-1.34-3-3H9c0 1.66-1.34 3-3 3s-3-1.34-3-3H1V6c0-1.11.89-2 2-2h14v4h3z"/></svg>
                                Calcular frete
                            </button>
                        @else
                            <div style="display:flex;flex-direction:column;gap:8px">
                                @foreach(($quoteState['quotes'] ?? []) as $option)
                                    @php
                                        $key = $option['key'] ?? null;
                                    @endphp
                                    @if(! $key)
                                        @continue
                                    @endif
                                    <label class="ml-radio-option {{ old('selected_shipping_key', $form['selected_shipping_key'] ?? '') === $key ? 'active' : '' }}">
                                        <input type="radio" name="selected_shipping_key" value="{{ $key }}" {{ old('selected_shipping_key', $form['selected_shipping_key'] ?? '') === $key ? 'checked' : '' }} required onchange="this.closest('form').querySelectorAll('.ml-radio-option').forEach(o=>o.classList.remove('active'));this.closest('.ml-radio-option').classList.add('active')">
                                        <div style="flex:1">
                                            <div style="font-weight:600">{{ $option['service'] ?? $option['service_name'] ?? $option['carrier'] ?? $key }}</div>
                                            <div class="text-xs text-muted">{{ $option['days'] ?? $option['delivery_days'] ?? '?' }} dias úteis</div>
                                        </div>
                                        <div style="font-weight:600;font-size:16px;color:var(--ml-gray-800)">
                                            @if(((float) ($option['price'] ?? 0)) == 0)
                                                <span style="color:var(--ml-green)">Grátis</span>
                                            @else
                                                R$ {{ number_format((float) ($option['price'] ?? 0), 2, ',', '.') }}
                                            @endif
                                        </div>
                                    </label>
                                @endforeach
                            </div>
                            <button type="submit" formaction="{{ route('storefront.checkout.quote') }}" class="ml-btn ml-btn-light" style="margin-top:8px;font-size:12px">Recalcular</button>
                        @endif
                    </div>
                </div>

                {{-- NOTES --}}
                <div class="ml-card mb-16">
                    <div class="ml-card-body">
                        <h2 style="font-size:18px;font-weight:600;margin-bottom:16px">
                            <span style="display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;border-radius:50%;background:var(--ml-primary);color:#fff;font-size:14px;font-weight:700;margin-right:8px">4</span>
                            Observações
                        </h2>
                        <textarea name="notes" class="ml-input" rows="3" placeholder="Alguma observação para o pedido?">{{ old('notes', $form['notes'] ?? '') }}</textarea>
                    </div>
                </div>
            </div>

            {{-- SIDEBAR SUMMARY --}}
            <div>
                <div class="ml-card" style="position:sticky;top:140px">
                    <div class="ml-card-body">
                        <h3 style="font-size:18px;font-weight:600;margin-bottom:16px">Resumo do pedido</h3>

                        <div style="max-height:240px;overflow-y:auto;margin-bottom:16px">
                            @foreach($cart->items as $item)
                                <div class="d-flex gap-8 mb-8" style="align-items:center">
                                    <div style="width:48px;height:48px;min-width:48px;border-radius:var(--ml-radius-sm);background:var(--ml-gray-50);overflow:hidden;display:flex;align-items:center;justify-content:center">
                                        @if($item->image_url)
                                            <img src="{{ $item->image_url }}" style="width:100%;height:100%;object-fit:contain;padding:4px">
                                        @endif
                                    </div>
                                    <div style="min-width:0;flex:1">
                                        <div class="text-xs" style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $item->product_name }}</div>
                                        <div class="text-xs text-muted">{{ $item->quantity }} × R$ {{ number_format((float) $item->unit_price, 2, ',', '.') }}</div>
                                    </div>
                                    <div class="text-sm" style="white-space:nowrap;font-weight:500">R$ {{ number_format((float) $item->total_price, 2, ',', '.') }}</div>
                                </div>
                            @endforeach
                        </div>

                        <hr style="margin:12px 0;border:none;border-top:1px solid var(--ml-gray-200)">

                        <div class="d-flex" style="justify-content:space-between;margin-bottom:6px">
                            <span class="text-muted">Subtotal</span>
                            <span>R$ {{ number_format((float) $cart->subtotal(), 2, ',', '.') }}</span>
                        </div>
                        <div class="d-flex" style="justify-content:space-between;margin-bottom:6px">
                            <span class="text-muted">Frete</span>
                            @php
                                $selectedQuote = collect($quoteState['quotes'] ?? [])->firstWhere('key', old('selected_shipping_key', $form['selected_shipping_key'] ?? null));
                            @endphp
                            <span class="text-sm text-muted">
                                @if($selectedQuote)
                                    R$ {{ number_format((float) ($selectedQuote['price'] ?? 0), 2, ',', '.') }}
                                @elseif(!empty($quoteState['quotes'] ?? []))
                                    selecione acima
                                @else
                                    a calcular
                                @endif
                            </span>
                        </div>
                        <hr style="margin:12px 0;border:none;border-top:1px solid var(--ml-gray-200)">
                        <div class="d-flex" style="justify-content:space-between;margin-bottom:20px">
                            <span style="font-size:18px;font-weight:600">Total</span>
                            @php
                                $shippingAmount = (float) ($selectedQuote['price'] ?? 0);
                                $totalWithShipping = (float) $cart->subtotal() + $shippingAmount;
                            @endphp
                            <span style="font-size:22px;font-weight:600">R$ {{ number_format($totalWithShipping, 2, ',', '.') }}</span>
                        </div>

                        <button type="submit" class="ml-btn ml-btn-success ml-btn-full" style="height:48px;font-size:16px" {{ empty($quoteState['quotes'] ?? []) ? 'disabled' : '' }}>
                            Criar pedido
                        </button>
                        <p class="text-xs text-muted" style="margin-top:8px;text-align:center">Ao confirmar, você será redirecionado para o pagamento</p>
                    </div>
                </div>
            </div>
        </div>
    </form>

    <style>
        .checkout-grid{display:grid;grid-template-columns:1fr 380px;gap:24px;align-items:start}
        .checkout-fields{display:grid;grid-template-columns:1fr 1fr;gap:12px}
        .ml-radio-option{display:flex;align-items:center;gap:12px;padding:14px 16px;border:1.5px solid var(--ml-gray-200);border-radius:var(--ml-radius-md);cursor:pointer;transition:all .2s}
        .ml-radio-option:hover{border-color:var(--ml-primary)}
        .ml-radio-option.active{border-color:var(--ml-primary);background:var(--ml-primary-light)}
        .ml-radio-option input[type="radio"]{width:18px;height:18px;accent-color:var(--ml-primary)}
        .ml-field-error{display:block;color:var(--ml-red);font-size:12px;margin-top:4px}
        @media(max-width:900px){
            .checkout-grid{grid-template-columns:1fr}
            .checkout-fields{grid-template-columns:1fr}
        }
    </style>
@endsection
