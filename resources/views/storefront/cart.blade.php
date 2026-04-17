@extends('layouts.storefront')

@section('title', 'Carrinho — Multiloja')

@section('content')
    <div class="ml-breadcrumb">
        <a href="{{ route('storefront.home') }}">Início</a>
        <span class="sep">›</span>
        <span style="color:var(--ml-gray-700)">Carrinho</span>
    </div>

    @if($cart->itemCount() === 0)
        <div class="cart-empty">
            <div class="cart-empty-icon">
                <svg width="48" height="48" viewBox="0 0 24 24" fill="var(--ml-gray-300)"><path d="M7 18c-1.1 0-1.99.9-1.99 2S5.9 22 7 22s2-.9 2-2-.9-2-2-2zM1 2v2h2l3.6 7.59-1.35 2.45c-.16.28-.25.61-.25.96 0 1.1.9 2 2 2h12v-2H7.42c-.14 0-.25-.11-.25-.25l.03-.12.9-1.63h7.45c.75 0 1.41-.41 1.75-1.03l3.58-6.49c.08-.14.12-.31.12-.48 0-.55-.45-1-1-1H5.21l-.94-2H1zm16 16c-1.1 0-1.99.9-1.99 2s.89 2 1.99 2 2-.9 2-2-.9-2-2-2z"/></svg>
            </div>
            <h2>Seu carrinho está vazio</h2>
            <p>Adicione produtos para começar suas compras</p>
            <a href="{{ route('storefront.products.index') }}" class="cart-btn cart-btn-primary">Explorar produtos</a>
        </div>
    @else
        <div class="cart-layout">
            {{-- ITEMS --}}
            <div class="cart-items">
                <div class="cart-card">
                    <div class="cart-card-header">
                        <h1>Carrinho <span class="cart-count">({{ $cart->itemCount() }} {{ $cart->itemCount() === 1 ? 'item' : 'itens' }})</span></h1>
                    </div>
                    @foreach($cart->items as $i => $item)
                        <div class="cart-item{{ $i > 0 ? ' cart-item-border' : '' }}">
                            <a href="{{ route('storefront.products.show', [$item->product_id, $item->product_slug]) }}" class="cart-item-img">
                                @if($item->image_url)
                                    <img src="{{ $item->image_url }}" alt="{{ $item->product_name }}">
                                @else
                                    <svg width="28" height="28" viewBox="0 0 24 24" fill="var(--ml-gray-300)"><path d="M21 19V5c0-1.1-.9-2-2-2H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2zM8.5 13.5l2.5 3.01L14.5 12l4.5 6H5l3.5-4.5z"/></svg>
                                @endif
                            </a>
                            <div class="cart-item-body">
                                <a href="{{ route('storefront.products.show', [$item->product_id, $item->product_slug]) }}" class="cart-item-name">{{ $item->product_name }}</a>
                                @if($item->variant_preference)
                                    <span class="cart-item-variant">{{ $item->variant_preference }}</span>
                                @endif
                                <div class="cart-item-price-mobile">R$ {{ number_format((float) $item->total_price, 2, ',', '.') }}</div>
                                <div class="cart-item-actions">
                                    <form action="{{ route('storefront.cart.items.update', $item->id) }}" method="POST">
                                        @csrf @method('PATCH')
                                        <div class="cart-qty">
                                            <button type="button" onclick="let i=this.parentNode.querySelector('input');i.stepDown();this.closest('form').submit()">−</button>
                                            <input type="number" name="quantity" value="{{ $item->quantity }}" min="1" max="10" onchange="this.closest('form').submit()">
                                            <button type="button" onclick="let i=this.parentNode.querySelector('input');i.stepUp();this.closest('form').submit()">+</button>
                                        </div>
                                    </form>
                                    <form action="{{ route('storefront.cart.items.destroy', $item->id) }}" method="POST">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="cart-remove">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/></svg>
                                            Remover
                                        </button>
                                    </form>
                                </div>
                            </div>
                            <div class="cart-item-price-desktop">
                                <span class="cart-price-value">R$ {{ number_format((float) $item->total_price, 2, ',', '.') }}</span>
                                @if($item->quantity > 1)
                                    <span class="cart-price-unit">{{ $item->quantity }} × R$ {{ number_format((float) $item->unit_price, 2, ',', '.') }}</span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                <a href="{{ route('storefront.products.index') }}" class="cart-keep-shopping">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M20 11H7.83l5.59-5.59L12 4l-8 8 8 8 1.41-1.41L7.83 13H20v-2z"/></svg>
                    Continuar comprando
                </a>
            </div>

            {{-- SIDEBAR --}}
            <div class="cart-sidebar">
                <div class="cart-card cart-summary">
                    <div class="cart-card-header"><h2>Resumo da compra</h2></div>
                    <div class="cart-summary-body">
                        <div class="cart-summary-row">
                            <span>Subtotal</span>
                            <span style="font-weight:600">R$ {{ number_format((float) ($pricingSummary['subtotal_full'] ?? $cart->subtotal()), 2, ',', '.') }}</span>
                        </div>

                        {{-- SHIPPING CALCULATOR --}}
                        <div class="cart-shipping-section">
                            <label class="cart-shipping-label">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="var(--ml-primary)"><path d="M18 18.5c.83 0 1.5-.67 1.5-1.5s-.67-1.5-1.5-1.5-1.5.67-1.5 1.5.67 1.5 1.5 1.5zm1.5-9H17V12h4.46L19.5 9.5zM6 18.5c.83 0 1.5-.67 1.5-1.5S6.83 15.5 6 15.5 4.5 16.17 4.5 17 5.17 18.5 6 18.5zM20 8l3 4v5h-2c0 1.66-1.34 3-3 3s-3-1.34-3-3H9c0 1.66-1.34 3-3 3s-3-1.34-3-3H1V6c0-1.11.89-2 2-2h14v4h3zM3 6v9h.76c.55-.61 1.35-1 2.24-1s1.69.39 2.24 1H15V6H3z"/></svg>
                                Calcular frete
                            </label>
                            <div class="cart-cep-row">
                                <input type="text" id="cep-input" placeholder="00000-000" maxlength="9" inputmode="numeric">
                                <button type="button" id="calc-freight-btn" class="cart-btn cart-btn-outline">
                                    <span class="calc-btn-text">OK</span>
                                </button>
                            </div>
                            <a href="https://buscacepinter.correios.com.br/app/endereco/index.php" target="_blank" rel="noopener" class="cart-cep-help">Não sei meu CEP</a>

                            {{-- SHIPPING SKELETON/LOADING --}}
                            <div id="shipping-loading" style="display:none">
                                <div class="ship-loading-container">
                                    <div class="ship-loading-header">
                                        <div class="ship-loading-truck">
                                            <svg width="24" height="24" viewBox="0 0 24 24" fill="var(--ml-primary)"><path d="M18 18.5c.83 0 1.5-.67 1.5-1.5s-.67-1.5-1.5-1.5-1.5.67-1.5 1.5.67 1.5 1.5 1.5zm1.5-9H17V12h4.46L19.5 9.5zM6 18.5c.83 0 1.5-.67 1.5-1.5S6.83 15.5 6 15.5 4.5 16.17 4.5 17 5.17 18.5 6 18.5zM20 8l3 4v5h-2c0 1.66-1.34 3-3 3s-3-1.34-3-3H9c0 1.66-1.34 3-3 3s-3-1.34-3-3H1V6c0-1.11.89-2 2-2h14v4h3zM3 6v9h.76c.55-.61 1.35-1 2.24-1s1.69.39 2.24 1H15V6H3z"/></svg>
                                        </div>
                                        <div class="ship-loading-text">
                                            <span class="ship-loading-title">Consultando transportadoras</span>
                                            <span class="ship-loading-subtitle">Buscando as melhores opções...</span>
                                        </div>
                                    </div>
                                    <div class="ship-loading-progress">
                                        <div class="ship-loading-bar"></div>
                                    </div>
                                    <div class="ship-skeleton-options">
                                        <div class="ship-skeleton-opt">
                                            <div class="ml-skeleton" style="width:18px;height:18px;border-radius:50%;flex-shrink:0"></div>
                                            <div style="flex:1">
                                                <div class="ml-skeleton" style="width:70%;height:12px;margin-bottom:6px"></div>
                                                <div class="ml-skeleton" style="width:50%;height:10px"></div>
                                            </div>
                                            <div class="ml-skeleton" style="width:60px;height:14px;flex-shrink:0"></div>
                                        </div>
                                        <div class="ship-skeleton-opt">
                                            <div class="ml-skeleton" style="width:18px;height:18px;border-radius:50%;flex-shrink:0"></div>
                                            <div style="flex:1">
                                                <div class="ml-skeleton" style="width:60%;height:12px;margin-bottom:6px"></div>
                                                <div class="ml-skeleton" style="width:40%;height:10px"></div>
                                            </div>
                                            <div class="ml-skeleton" style="width:48px;height:14px;flex-shrink:0"></div>
                                        </div>
                                        <div class="ship-skeleton-opt">
                                            <div class="ml-skeleton" style="width:18px;height:18px;border-radius:50%;flex-shrink:0"></div>
                                            <div style="flex:1">
                                                <div class="ml-skeleton" style="width:55%;height:12px;margin-bottom:6px"></div>
                                                <div class="ml-skeleton" style="width:45%;height:10px"></div>
                                            </div>
                                            <div class="ml-skeleton" style="width:52px;height:14px;flex-shrink:0"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div id="shipping-error" class="cart-shipping-error" style="display:none"></div>
                            <div id="shipping-results" style="display:none">
                                <div id="shipping-options"></div>
                            </div>
                        </div>

                        <div class="cart-summary-row">
                            <span>Frete</span>
                            <span id="shipping-total-label" class="cart-shipping-pending">A calcular</span>
                        </div>

                        <div class="cart-summary-divider"></div>

                        <div class="cart-summary-row">
                            <span>Total</span>
                            <span id="cart-total">R$ {{ number_format((float) ($pricingSummary['subtotal_full'] ?? $cart->subtotal()), 2, ',', '.') }}</span>
                        </div>

                        <div class="cart-summary-row cart-summary-discount-row">
                            <span>Desconto no PIX</span>
                            <span id="cart-pix-discount" class="cart-pix-discount">- R$ {{ number_format((float) ($pricingSummary['pix_discount'] ?? 0), 2, ',', '.') }}</span>
                        </div>

                        <div class="cart-summary-row cart-summary-total cart-summary-total-pix">
                            <span>Total no PIX</span>
                            <span id="cart-total-pix">R$ {{ number_format((float) ($pricingSummary['subtotal_pix'] ?? $cart->subtotal()), 2, ',', '.') }}</span>
                        </div>

                        <a href="{{ route('storefront.checkout.show') }}" class="cart-btn cart-btn-primary cart-btn-full">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/></svg>
                            Continuar compra
                        </a>

                        <div class="cart-trust-badges">
                            <div class="cart-trust-item">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="var(--ml-green)"><path d="M12 1L3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4zm-2 16l-4-4 1.41-1.41L10 14.17l6.59-6.59L18 9l-8 8z"/></svg>
                                <span>Compra segura</span>
                            </div>
                            <div class="cart-trust-item">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="var(--ml-green)"><path d="M18 18.5c.83 0 1.5-.67 1.5-1.5s-.67-1.5-1.5-1.5-1.5.67-1.5 1.5.67 1.5 1.5 1.5zm1.5-9H17V12h4.46L19.5 9.5zM6 18.5c.83 0 1.5-.67 1.5-1.5S6.83 15.5 6 15.5 4.5 16.17 4.5 17 5.17 18.5 6 18.5zM20 8l3 4v5h-2c0 1.66-1.34 3-3 3s-3-1.34-3-3H9c0 1.66-1.34 3-3 3s-3-1.34-3-3H1V6c0-1.11.89-2 2-2h14v4h3z"/></svg>
                                <span>Entrega rastreada</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- MOBILE STICKY CTA --}}
        <div class="cart-mobile-cta">
            <div class="cart-mobile-cta-inner">
                <div class="cart-mobile-cta-total">
                    <span>Total no PIX</span>
                    <strong id="cart-total-mobile">R$ {{ number_format((float) ($pricingSummary['subtotal_pix'] ?? $cart->subtotal()), 2, ',', '.') }}</strong>
                </div>
                <a href="{{ route('storefront.checkout.show') }}" class="cart-btn cart-btn-primary">Comprar</a>
            </div>
        </div>
    @endif

    <style>
    /* ── Cart Page – Mobile-First Modern ─────────────── */
    .cart-empty{text-align:center;padding:56px 20px;background:#fff;border-radius:var(--ml-radius-xl);border:1px solid var(--ml-gray-100)}
    .cart-empty-icon{width:80px;height:80px;margin:0 auto 20px;border-radius:20px;background:var(--ml-gray-50);display:flex;align-items:center;justify-content:center}
    .cart-empty h2{font-size:20px;font-weight:600;color:var(--ml-gray-800);margin-bottom:6px}
    .cart-empty p{font-size:14px;color:var(--ml-gray-500);margin-bottom:24px}

    .cart-layout{display:flex;flex-direction:column;gap:16px}
    .cart-card{background:#fff;border-radius:var(--ml-radius-lg);border:1px solid var(--ml-gray-100);overflow:hidden}
    .cart-card-header{padding:18px 18px 14px}
    .cart-card-header h1,.cart-card-header h2{font-size:17px;font-weight:700;color:var(--ml-gray-900);margin:0}
    .cart-count{font-weight:500;color:var(--ml-gray-400);font-size:14px}

    /* Item */
    .cart-item{display:grid;grid-template-columns:80px 1fr;gap:12px;padding:14px 18px}
    .cart-item-border{border-top:1px solid var(--ml-gray-100)}
    .cart-item-img{width:80px;height:80px;border-radius:var(--ml-radius-md);background:var(--ml-gray-50);overflow:hidden;display:flex;align-items:center;justify-content:center;flex-shrink:0}
    .cart-item-img img{width:100%;height:100%;object-fit:contain;padding:6px}
    .cart-item-body{min-width:0;display:flex;flex-direction:column;gap:4px}
    .cart-item-name{font-size:14px;color:var(--ml-gray-800);text-decoration:none;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;line-height:1.4;font-weight:500}
    .cart-item-name:hover{color:var(--ml-primary)}
    .cart-item-variant{font-size:12px;color:var(--ml-gray-400)}
    .cart-item-price-mobile{font-size:18px;font-weight:700;color:var(--ml-gray-900);margin:2px 0}
    .cart-item-price-desktop{display:none}
    .cart-item-actions{display:flex;align-items:center;gap:12px;margin-top:4px;flex-wrap:wrap}

    /* Qty */
    .cart-qty{display:inline-flex;align-items:center;border:1.5px solid var(--ml-gray-200);border-radius:var(--ml-radius-md);overflow:hidden}
    .cart-qty button{width:40px;height:40px;border:none;background:#fff;font-size:18px;color:var(--ml-primary);cursor:pointer;display:flex;align-items:center;justify-content:center;-webkit-tap-highlight-color:transparent;transition:background .15s}
    .cart-qty button:active{background:var(--ml-gray-100)}
    .cart-qty input{width:40px;height:40px;border:none;border-left:1px solid var(--ml-gray-200);border-right:1px solid var(--ml-gray-200);text-align:center;font-size:15px;font-weight:600;font-family:inherit;outline:none;-moz-appearance:textfield}
    .cart-qty input::-webkit-inner-spin-button,.cart-qty input::-webkit-outer-spin-button{-webkit-appearance:none}

    .cart-remove{display:inline-flex;align-items:center;gap:4px;background:none;border:none;font-size:13px;color:var(--ml-gray-400);cursor:pointer;padding:6px 0;font-family:inherit;transition:color .15s}
    .cart-remove:hover{color:var(--ml-red)}

    .cart-keep-shopping{display:inline-flex;align-items:center;gap:6px;font-size:13px;color:var(--ml-primary);padding:10px 0;text-decoration:none;font-weight:600}
    .cart-keep-shopping:hover{text-decoration:underline}

    /* Summary */
    .cart-summary-body{padding:0 18px 18px}
    .cart-summary-row{display:flex;justify-content:space-between;align-items:center;padding:8px 0;font-size:14px;color:var(--ml-gray-600)}
    .cart-summary-discount-row{font-size:13px;color:var(--ml-gray-500)}
    .cart-pix-discount{font-weight:700;color:var(--ml-green)}
    .cart-summary-total{font-size:20px;font-weight:800;color:var(--ml-gray-900);padding:12px 0}
    .cart-summary-total-pix{padding-top:6px}
    .cart-summary-divider{height:1px;background:var(--ml-gray-100);margin:8px 0}
    .cart-shipping-pending{font-size:13px;color:var(--ml-gray-300);font-style:italic}

    /* Trust badges */
    .cart-trust-badges{display:flex;justify-content:center;gap:16px;margin-top:14px;padding-top:14px;border-top:1px solid var(--ml-gray-100)}
    .cart-trust-item{display:flex;align-items:center;gap:5px;font-size:11px;color:var(--ml-gray-500);font-weight:500}

    /* Shipping */
    .cart-shipping-section{padding:14px 0;border-top:1px solid var(--ml-gray-100);border-bottom:1px solid var(--ml-gray-100);margin:10px 0}
    .cart-shipping-label{display:flex;align-items:center;gap:6px;font-size:14px;font-weight:700;color:var(--ml-gray-700);margin-bottom:10px}
    .cart-cep-row{display:flex;gap:6px}
    .cart-cep-row input{flex:1;height:46px;padding:0 14px;border:1.5px solid var(--ml-gray-200);border-radius:var(--ml-radius-md);font-size:15px;font-family:inherit;outline:none;transition:all .2s}
    .cart-cep-row input:focus{border-color:var(--ml-primary);box-shadow:0 0 0 3px rgba(37,99,235,.1)}
    .cart-cep-help{font-size:11px;color:var(--ml-primary);display:inline-block;margin-top:4px;font-weight:500}

    /* ── Shipping Loading / Skeleton ─────────────── */
    .ship-loading-container{margin-top:14px;padding:16px;background:var(--ml-primary-light);border-radius:var(--ml-radius-lg);border:1px solid rgba(37,99,235,.1);animation:ship-fade-in .3s ease}
    @keyframes ship-fade-in{from{opacity:0;transform:translateY(6px)}to{opacity:1;transform:translateY(0)}}
    .ship-loading-header{display:flex;align-items:center;gap:12px;margin-bottom:14px}
    .ship-loading-truck{width:42px;height:42px;border-radius:12px;background:var(--ml-white);display:flex;align-items:center;justify-content:center;animation:ship-truck-bounce 1s ease-in-out infinite}
    @keyframes ship-truck-bounce{0%,100%{transform:translateX(0)}50%{transform:translateX(4px)}}
    .ship-loading-text{display:flex;flex-direction:column;gap:2px}
    .ship-loading-title{font-size:13px;font-weight:700;color:var(--ml-primary-dark)}
    .ship-loading-subtitle{font-size:11px;color:var(--ml-primary);opacity:.7}
    .ship-loading-progress{height:3px;background:rgba(37,99,235,.1);border-radius:2px;overflow:hidden;margin-bottom:14px}
    .ship-loading-bar{height:100%;width:0;background:linear-gradient(90deg,var(--ml-primary),#6366f1);border-radius:2px;animation:ship-progress 8s ease-in-out forwards}
    @keyframes ship-progress{0%{width:0}15%{width:20%}40%{width:45%}60%{width:60%}80%{width:80%}100%{width:95%}}
    .ship-skeleton-options{display:flex;flex-direction:column;gap:10px}
    .ship-skeleton-opt{display:flex;align-items:center;gap:10px;padding:10px 12px;background:var(--ml-white);border-radius:var(--ml-radius-md);border:1px solid rgba(37,99,235,.08)}

    .cart-shipping-error{margin-top:10px;padding:12px 14px;background:var(--ml-red-light);border-radius:var(--ml-radius-md);font-size:13px;color:var(--ml-red);border:1px solid rgba(239,68,68,.1);display:flex;align-items:center;gap:8px}

    .ship-opt{display:flex;align-items:center;gap:10px;padding:12px;border:1.5px solid var(--ml-gray-200);border-radius:var(--ml-radius-md);cursor:pointer;transition:all .2s;margin-top:8px;-webkit-tap-highlight-color:transparent}
    .ship-opt:hover{border-color:var(--ml-primary);background:var(--ml-primary-light)}
    .ship-opt.active{border-color:var(--ml-primary);background:var(--ml-primary-light)}
    .ship-opt input[type=radio]{accent-color:var(--ml-primary);width:18px;height:18px;margin:0;flex-shrink:0}
    .ship-opt-info{flex:1;min-width:0}
    .ship-opt-name{font-size:13px;font-weight:600;color:var(--ml-gray-800)}
    .ship-opt-days{font-size:11px;color:var(--ml-gray-400)}
    .ship-opt-price{font-size:15px;font-weight:800;white-space:nowrap;color:var(--ml-gray-800)}
    .ship-opt-price.free{color:var(--ml-green)}

    /* Buttons */
    .cart-btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;height:50px;padding:0 24px;border:none;border-radius:var(--ml-radius-md);font-size:15px;font-weight:700;font-family:inherit;cursor:pointer;text-decoration:none;transition:all .2s;-webkit-tap-highlight-color:transparent}
    .cart-btn-primary{background:var(--ml-primary);color:#fff;box-shadow:0 2px 8px rgba(37,99,235,.25)}.cart-btn-primary:hover{background:var(--ml-primary-dark);color:#fff;box-shadow:0 4px 12px rgba(37,99,235,.3);transform:translateY(-1px)}
    .cart-btn-outline{background:#fff;color:var(--ml-primary);border:1.5px solid var(--ml-primary);height:46px;padding:0 16px;font-size:14px;font-weight:700;border-radius:var(--ml-radius-md)}
    .cart-btn-outline:hover{background:var(--ml-primary-light)}
    .cart-btn-full{width:100%;margin-top:12px}

    /* Mobile sticky CTA */
    .cart-mobile-cta{position:fixed;bottom:0;left:0;right:0;background:#fff;border-top:1px solid var(--ml-gray-200);padding:10px 16px;z-index:50;box-shadow:0 -4px 12px rgba(0,0,0,.06)}
    .cart-mobile-cta-inner{display:flex;align-items:center;justify-content:space-between;gap:12px;max-width:var(--ml-max-width);margin:0 auto}
    .cart-mobile-cta-total span{font-size:12px;color:var(--ml-gray-400);display:block}
    .cart-mobile-cta-total strong{font-size:18px;color:var(--ml-gray-900);font-weight:800}
    .cart-mobile-cta .cart-btn{height:46px;padding:0 28px;font-size:15px}

    /* ── Desktop (≥ 768px) ──────────────────────────── */
    @media(min-width:768px){
        .cart-layout{flex-direction:row;align-items:flex-start}
        .cart-items{flex:1;min-width:0}
        .cart-sidebar{width:380px;flex-shrink:0;position:sticky;top:100px}
        .cart-item{grid-template-columns:100px 1fr auto;gap:16px;padding:16px 20px}
        .cart-item-img{width:100px;height:100px}
        .cart-item-name{-webkit-line-clamp:1;white-space:nowrap;text-overflow:ellipsis;display:block;overflow:hidden}
        .cart-item-price-mobile{display:none}
        .cart-item-price-desktop{display:flex;flex-direction:column;align-items:flex-end;justify-content:center;white-space:nowrap}
        .cart-price-value{font-size:20px;font-weight:600;color:var(--ml-gray-900)}
        .cart-price-unit{font-size:12px;color:var(--ml-gray-400);margin-top:2px}
        .cart-card-header{padding:20px 20px 14px}
        .cart-card-header h1{font-size:20px}
        .cart-mobile-cta{display:none}
    }
    </style>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const cepInput = document.getElementById('cep-input');
        const calcBtn = document.getElementById('calc-freight-btn');
        if (!cepInput || !calcBtn) return;

        const loadingEl = document.getElementById('shipping-loading');
        const errorEl = document.getElementById('shipping-error');
        const resultsEl = document.getElementById('shipping-results');
        const optionsEl = document.getElementById('shipping-options');
        const shippingLabel = document.getElementById('shipping-total-label');
        const cartTotal = document.getElementById('cart-total');
        const cartTotalPix = document.getElementById('cart-total-pix');
        const cartTotalMobile = document.getElementById('cart-total-mobile');
        const subtotalFull = {{ (float) ($pricingSummary['subtotal_full'] ?? $cart->subtotal()) }};
        const subtotalPix = {{ (float) ($pricingSummary['subtotal_pix'] ?? $cart->subtotal()) }};

        cepInput.addEventListener('input', function() {
            let v = this.value.replace(/\D/g, '').slice(0, 8);
            if (v.length > 5) v = v.slice(0, 5) + '-' + v.slice(5);
            this.value = v;
        });

        cepInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') { e.preventDefault(); calcBtn.click(); }
        });

        calcBtn.addEventListener('click', async function() {
            const cep = cepInput.value.replace(/\D/g, '');
            if (cep.length !== 8) {
                showError('Digite um CEP válido com 8 dígitos.');
                return;
            }

            // Show skeleton loading
            loadingEl.style.display = 'block';
            errorEl.style.display = 'none';
            resultsEl.style.display = 'none';
            calcBtn.disabled = true;
            calcBtn.style.opacity = '.6';

            try {
                const resp = await fetch('{{ route("storefront.cart.quote") }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
                    body: JSON.stringify({ zip_code: cep }),
                });
                const data = await resp.json();
                if (!resp.ok || data.error) {
                    showError(data.error || 'Erro ao calcular frete.');
                    return;
                }
                renderOptions(data.quotes || []);
            } catch (err) {
                showError('Falha na conexão. Tente novamente.');
            } finally {
                loadingEl.style.display = 'none';
                calcBtn.disabled = false;
                calcBtn.style.opacity = '1';
            }
        });

        function showError(msg) {
            loadingEl.style.display = 'none';
            errorEl.innerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>' + esc(msg);
            errorEl.style.display = 'flex';
            resultsEl.style.display = 'none';
        }

        function renderOptions(quotes) {
            if (!quotes.length) { showError('Nenhuma opção de frete para este CEP.'); return; }
            optionsEl.innerHTML = '';
            quotes.forEach(function(q, idx) {
                const div = document.createElement('div');
                div.className = 'ship-opt' + (idx === 0 ? ' active' : '');
                div.style.animation = 'ship-fade-in .3s ease ' + (idx * 0.08) + 's both';
                div.innerHTML =
                    '<input type="radio" name="ship" value="' + idx + '"' + (idx === 0 ? ' checked' : '') + '>' +
                    '<div class="ship-opt-info"><div class="ship-opt-name">' + esc(q.service) + '</div>' +
                    '<div class="ship-opt-days">' + q.days + ' dia' + (q.days !== 1 ? 's úteis' : ' útil') + '</div></div>' +
                    '<div class="ship-opt-price' + (q.is_free ? ' free' : '') + '">' + (q.is_free ? 'Grátis' : 'R$ ' + fmt(q.price)) + '</div>';
                div.addEventListener('click', function() {
                    div.querySelector('input').checked = true;
                    document.querySelectorAll('.ship-opt').forEach(o => o.classList.remove('active'));
                    div.classList.add('active');
                    setTotal(q);
                });
                optionsEl.appendChild(div);
                if (idx === 0) setTotal(q);
            });
            resultsEl.style.display = 'block';
        }

        function setTotal(q) {
            const s = q.is_free ? 0 : q.price;
            shippingLabel.innerHTML = q.is_free
                ? '<span style="color:var(--ml-green);font-weight:700">Grátis</span>'
                : '<span style="font-weight:600;color:var(--ml-gray-800)">R$ ' + fmt(s) + '</span>';
            shippingLabel.classList.remove('cart-shipping-pending');
            const totalFull = 'R$ ' + fmt(subtotalFull + s);
            const totalPix = 'R$ ' + fmt(subtotalPix + s);

            cartTotal.textContent = totalFull;
            if (cartTotalPix) cartTotalPix.textContent = totalPix;
            if (cartTotalMobile) cartTotalMobile.textContent = totalPix;
        }

        function fmt(v) { return v.toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, '.'); }
        function esc(s) { const d = document.createElement('div'); d.textContent = s; return d.innerHTML; }
    });
    </script>
@endsection
