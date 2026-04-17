@extends('layouts.storefront')

@section('title', $product->name . ' — Multiloja')

@section('content')
    @php
        $rp = $product->resolvedPrices();
        $hasPix = $rp['pix'] !== null && $rp['pix'] > 0;
        $hasFull = $rp['full'] !== null && $rp['full'] > 0;
        $hasDiscount = $hasPix && $hasFull && $rp['pix'] < $rp['full'];
        $discount = $hasDiscount ? round((1 - $rp['pix'] / $rp['full']) * 100) : 0;
        $freeShip = $hasPix && $rp['pix'] >= (float) config('shipping.free_shipping.min_amount', 249.9);
        $images = $product->allImageUrls();
        $inventory = $product->latestInventory;
        $canSell = $product->active && (!$inventory || $inventory->canSell());
        $qty = $inventory && $inventory->quantity_observed !== null ? $inventory->effectiveQuantity() : null;
        $pixParts = $hasPix ? explode('.', number_format($rp['pix'], 2, '.', '.')) : ['0','00'];
        $variations = $product->activeVariations;
        $hasVariations = $variations->isNotEmpty();

        // A product is a "single product" if it has 0 or 1 variation (PADRÃO/UNICA/etc.)
        $isSingleProduct = !$hasVariations || ($variations->count() === 1);

        // When product has variations, canSell depends on variation-level stock
        if ($hasVariations) {
            $canSell = $product->active && $variations->contains(fn($v) => $v->canSell());
        }

        // For single-variation products, auto-select that variation (no UI needed)
        $autoVariation = null;
        if ($isSingleProduct && $hasVariations) {
            $autoVariation = $variations->first();
        }

        // Filter out variations that can't be sold for display purposes
        $sellableVariations = $variations->filter(fn($v) => $v->canSell());

        // Cover image for variation cards fallback
        $coverImg = $product->coverImageUrl();
    @endphp

    <div class="ml-breadcrumb">
        <a href="{{ route('storefront.home') }}">Início</a>
        <span class="sep">›</span>
        <a href="{{ route('storefront.products.index') }}">Catálogo</a>
        @if($product->storeCategory)
            <span class="sep">›</span>
            <a href="{{ route('storefront.products.index', ['category' => $product->store_category_id]) }}">{{ $product->storeCategory->name }}</a>
        @endif
        <span class="sep">›</span>
        <span style="color:var(--ml-gray-600)">{{ Str::limit($product->name, 60) }}</span>
    </div>

    <div class="ml-card mb-16">
        <div class="pdp-grid">
            {{-- ═══ GALLERY ═══ --}}
            <div class="pdp-gallery{{ count($images) > 1 ? ' pdp-gallery-multi' : '' }}">
                {{-- Thumbnails sidebar (desktop) --}}
                @if(count($images) > 1)
                <div class="pdp-thumbs-col" id="thumbs-col">
                    @foreach($images as $i => $img)
                        <div class="pdp-thumb{{ $i === 0 ? ' pdp-thumb-active' : '' }}" data-index="{{ $i }}" onclick="Gallery.select({{ $i }})">
                            <img src="{{ $img }}" alt="" loading="lazy">
                        </div>
                    @endforeach
                </div>
                @endif

                {{-- Main image --}}
                <div class="pdp-main-img-wrap" id="main-img-wrap">
                    @if($hasDiscount && $discount >= 5)
                        <span class="pdp-discount-badge">-{{ $discount }}%</span>
                    @endif
                    @if(isset($images[0]))
                        <img src="{{ $images[0] }}" alt="{{ $product->name }}" id="main-img" class="pdp-main-img">
                    @else
                        <svg width="64" height="64" viewBox="0 0 24 24" fill="var(--ml-gray-300)"><path d="M21 19V5c0-1.1-.9-2-2-2H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2zM8.5 13.5l2.5 3.01L14.5 12l4.5 6H5l3.5-4.5z"/></svg>
                    @endif
                    @if(count($images) > 1)
                        <button class="pdp-nav pdp-nav-prev" onclick="Gallery.prev()" aria-label="Anterior">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M15.41 7.41L14 6l-6 6 6 6 1.41-1.41L10.83 12z"/></svg>
                        </button>
                        <button class="pdp-nav pdp-nav-next" onclick="Gallery.next()" aria-label="Próxima">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M10 6L8.59 7.41 13.17 12l-4.58 4.59L10 18l6-6z"/></svg>
                        </button>
                        <div class="pdp-counter" id="img-counter">1 / {{ count($images) }}</div>
                    @endif
                </div>

                {{-- Thumbnails row (mobile) --}}
                @if(count($images) > 1)
                <div class="pdp-thumbs-row" id="thumbs-row">
                    @foreach($images as $i => $img)
                        <div class="pdp-thumb{{ $i === 0 ? ' pdp-thumb-active' : '' }}" data-index="{{ $i }}" onclick="Gallery.select({{ $i }})">
                            <img src="{{ $img }}" alt="" loading="lazy">
                        </div>
                    @endforeach
                </div>
                @endif
            </div>

            {{-- ═══ PRODUCT INFO ═══ --}}
            <div class="pdp-info">
                @if($product->brand)
                    <div class="pdp-brand">{{ $product->brand }}</div>
                @endif

                <h1 class="pdp-title">{{ $product->name }}</h1>

                {{-- Price block --}}
                <div class="pdp-price-box" id="price-box">
                    @if($hasPix)
                        @if($hasDiscount)
                            <div class="pdp-price-original">
                                <span class="ml-price-original">R$ {{ number_format($rp['full'], 2, ',', '.') }}</span>
                                <span class="pdp-discount-tag">-{{ $discount }}%</span>
                            </div>
                        @endif
                        <div class="pdp-price-pix">
                            R$&nbsp;<span class="pdp-price-main" id="price-main">{{ $pixParts[0] }}</span><span class="pdp-price-cents" id="price-cents">,{{ $pixParts[1] }}</span>
                        </div>
                        <div class="pdp-pix-label">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="var(--ml-green)"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/></svg>
                            no Pix
                        </div>
                        @if($rp['installments'] && $rp['installment_value'])
                            <div class="pdp-installments" id="installments-text">
                                ou <strong>{{ $rp['installments'] }}x R$ {{ number_format($rp['installment_value'], 2, ',', '.') }}</strong> sem juros
                            </div>
                        @endif
                        @if($rp['boleto'] && $rp['boleto'] > 0)
                            <div class="pdp-boleto" id="boleto-text">ou <strong>R$ {{ number_format($rp['boleto'], 2, ',', '.') }}</strong> no boleto</div>
                        @endif
                        @if($hasFull && $rp['card'] && $rp['card'] > 0 && $rp['card'] !== $rp['pix'])
                            <div class="pdp-card" id="card-text">ou R$ {{ number_format($rp['card'], 2, ',', '.') }} no cartão</div>
                        @endif
                    @elseif($hasFull)
                        <div class="pdp-price-pix">
                            R$&nbsp;<span class="pdp-price-main">{{ number_format($rp['full'], 0, ',', '.') }}</span><span class="pdp-price-cents">,{{ substr(number_format($rp['full'], 2, '.', ''), -2) }}</span>
                        </div>
                    @endif
                </div>

                {{-- Shipping --}}
                <div class="pdp-shipping-box">
                    <div class="pdp-shipping-icon" style="background:{{ $freeShip ? 'var(--ml-green-light)' : 'var(--ml-gray-50)' }}">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="{{ $freeShip ? 'var(--ml-green)' : 'var(--ml-gray-500)' }}"><path d="M18 18.5c.83 0 1.5-.67 1.5-1.5s-.67-1.5-1.5-1.5-1.5.67-1.5 1.5.67 1.5 1.5 1.5zm1.5-9H17V12h4.46L19.5 9.5zM6 18.5c.83 0 1.5-.67 1.5-1.5S6.83 15.5 6 15.5 4.5 16.17 4.5 17 5.17 18.5 6 18.5zM20 8l3 4v5h-2c0 1.66-1.34 3-3 3s-3-1.34-3-3H9c0 1.66-1.34 3-3 3s-3-1.34-3-3H1V6c0-1.11.89-2 2-2h14v4h3z"/></svg>
                    </div>
                    <div>
                        @if($freeShip)
                            <div style="font-weight:700;color:var(--ml-green);font-size:14px">Frete grátis</div>
                            <div style="font-size:12px;color:var(--ml-gray-400)">para todo o Brasil</div>
                        @else
                            <div style="font-weight:600;color:var(--ml-gray-700);font-size:14px">Envio para todo o Brasil</div>
                            <div style="font-size:12px;color:var(--ml-gray-400)">Frete calculado no checkout</div>
                        @endif
                    </div>
                </div>

                {{-- ═══ VARIATIONS (2-step: Color → Size) ═══ --}}
                @if($hasVariations && !$isSingleProduct)
                @php
                    // Detect "COLOR - SIZE" pattern vs single attribute
                    $hasColorSize = $variations->contains(fn($v) => str_contains($v->name, ' - '));
                    $colorGroups = collect();
                    $sizeList = collect();

                    if ($hasColorSize) {
                        // Group by color, extract sizes
                        foreach ($variations as $v) {
                            $parts = explode(' - ', $v->name, 2);
                            $color = trim($parts[0]);
                            $size = isset($parts[1]) ? trim($parts[1]) : null;
                            if (!$colorGroups->has($color)) {
                                $colorGroups[$color] = [
                                    'image' => $v->image_url ?: $coverImg,
                                    'sizes' => collect(),
                                ];
                            }
                            $colorGroups[$color]['sizes']->push([
                                'id' => $v->id,
                                'size' => $size,
                                'canSell' => $v->canSell(),
                            ]);
                            if ($size && !$sizeList->contains($size)) {
                                $sizeList->push($size);
                            }
                        }
                    }
                @endphp

                <div class="pdp-variations" id="variations-wrap">
                    @if($hasColorSize && $colorGroups->count() > 1)
                        {{-- ── Color Swatches ── --}}
                        <div class="pdp-opt-section">
                            <label class="pdp-opt-label">
                                Cor: <span class="pdp-opt-value" id="color-label">—</span>
                            </label>
                            <div class="pdp-color-swatches" id="color-swatches">
                                @foreach($colorGroups as $color => $group)
                                    @php $colorHasStock = $group['sizes']->contains(fn($s) => $s['canSell']); @endphp
                                    <button type="button"
                                            class="pdp-swatch{{ !$colorHasStock ? ' pdp-swatch-out' : '' }}"
                                            data-color="{{ $color }}"
                                            title="{{ $color }}"
                                            {{ !$colorHasStock ? 'disabled' : '' }}
                                            onclick="Variations.pickColor(this)">
                                        <img src="{{ $group['image'] }}" alt="{{ $color }}" loading="lazy">
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        {{-- ── Size Buttons ── --}}
                        @if($sizeList->isNotEmpty())
                        <div class="pdp-opt-section" id="size-section" style="display:none">
                            <label class="pdp-opt-label">
                                Tamanho: <span class="pdp-opt-value" id="size-label">—</span>
                            </label>
                            <div class="pdp-size-buttons" id="size-buttons">
                                {{-- Populated by JS --}}
                            </div>
                        </div>
                        @endif

                    @elseif($hasColorSize && $colorGroups->count() === 1)
                        {{-- Single color with sizes — only show sellable sizes --}}
                        <div class="pdp-opt-section">
                            <label class="pdp-opt-label">
                                Tamanho: <span class="pdp-opt-value" id="size-label">—</span>
                            </label>
                            <div class="pdp-size-buttons" id="size-buttons-flat">
                                @foreach($colorGroups->first()['sizes'] as $s)
                                    @if($s['canSell'])
                                    <button type="button"
                                            class="pdp-size-btn"
                                            data-id="{{ $s['id'] }}"
                                            onclick="Variations.pickFlat(this)">
                                        {{ $s['size'] }}
                                    </button>
                                    @endif
                                @endforeach
                            </div>
                        </div>

                    @else
                        {{-- Single-attribute variations — only show sellable --}}
                        <div class="pdp-opt-section">
                            <label class="pdp-opt-label">
                                Opção: <span class="pdp-opt-value" id="option-label">—</span>
                            </label>
                            <div class="pdp-color-swatches" id="flat-swatches">
                                @foreach($variations as $v)
                                    @if($v->canSell())
                                    <button type="button"
                                            class="pdp-swatch"
                                            data-id="{{ $v->id }}"
                                            title="{{ $v->name }}"
                                            onclick="Variations.pickFlat(this)">
                                        <img src="{{ $v->image_url ?: $coverImg }}" alt="{{ $v->name }}" loading="lazy">
                                        <span class="pdp-swatch-label">{{ $v->name }}</span>
                                    </button>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div class="pdp-var-error" id="var-error" style="display:none">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                        Selecione todas as opções para continuar
                    </div>
                </div>
                @endif

                {{-- Stock --}}
                <div class="pdp-stock" id="stock-badge">
                    @if($canSell)
                        <span class="ml-badge ml-badge-green">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg>
                            Disponível
                        </span>
                        @if($qty !== null && $qty <= 5)
                            <span class="pdp-low-stock">Últimas {{ $qty }} un.</span>
                        @endif
                    @else
                        <span class="ml-badge ml-badge-red">Indisponível</span>
                    @endif
                </div>

                {{-- Add to cart --}}
                @if($canSell)
                <form action="{{ route('storefront.cart.items.store', $product) }}" method="POST" id="cart-form" onsubmit="return Variations.validateForm()">
                    @csrf
                    <input type="hidden" name="variation_id" id="variation-id" value="{{ $autoVariation?->id }}">
                    <input type="hidden" name="variant_preference" id="variant-pref" value="{{ $autoVariation?->name }}">

                    <div class="pdp-qty-row">
                        <label class="pdp-qty-label">Quantidade:</label>
                        <div class="pdp-qty">
                            <button type="button" onclick="Qty.dec()" class="pdp-qty-btn">−</button>
                            <input type="number" name="quantity" value="1" min="1" max="{{ $qty ?? 20 }}" id="qty-input" class="pdp-qty-input">
                            <button type="button" onclick="Qty.inc()" class="pdp-qty-btn">+</button>
                        </div>
                    </div>

                    <button type="submit" class="pdp-buy-btn">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M7 18c-1.1 0-1.99.9-1.99 2S5.9 22 7 22s2-.9 2-2-.9-2-2-2zM1 2v2h2l3.6 7.59-1.35 2.45c-.16.28-.25.61-.25.96 0 1.1.9 2 2 2h12v-2H7.42c-.14 0-.25-.11-.25-.25l.03-.12.9-1.63h7.45c.75 0 1.41-.41 1.75-1.03l3.58-6.49A1.003 1.003 0 0 0 20 4H5.21l-.94-2H1zm16 16c-1.1 0-1.99.9-1.99 2s.89 2 1.99 2 2-.9 2-2-.9-2-2-2z"/></svg>
                        Comprar agora
                    </button>
                </form>
                @endif

                {{-- Meta --}}
                @if($product->supplier_code || $product->supplier_ref)
                <div class="pdp-meta">
                    @if($product->supplier_code) Cód: {{ $product->supplier_code }} @endif
                    @if($product->supplier_ref) &bull; Ref: {{ $product->supplier_ref }} @endif
                </div>
                @endif
            </div>
        </div>
    </div>

    {{-- DESCRIPTION --}}
    @if($product->description)
    <div class="ml-card mb-16">
        <div class="ml-card-body">
            <h2 style="font-size:18px;font-weight:700;margin-bottom:16px;color:var(--ml-gray-800)">Descrição do produto</h2>
            <div style="color:var(--ml-gray-600);line-height:1.8;white-space:pre-wrap;font-size:14px">{{ $product->description }}</div>
        </div>
    </div>
    @endif

    {{-- RELATED PRODUCTS --}}
    @if($relatedProducts->isNotEmpty())
    <div style="margin-bottom:16px">
        <h2 class="ml-section-title">Quem viu também comprou</h2>
        <div class="ml-product-grid">
            @foreach($relatedProducts as $related)
                @include('storefront.partials.product-card', ['product' => $related])
            @endforeach
        </div>
    </div>
    @endif

    {{-- Lightbox --}}
    <div class="pdp-lightbox" id="lightbox" onclick="Lightbox.close()">
        <button class="pdp-lightbox-close" onclick="Lightbox.close()" aria-label="Fechar">&times;</button>
        <img src="" alt="" id="lightbox-img" onclick="event.stopPropagation()">
        @if(count($images) > 1)
            <button class="pdp-lightbox-nav pdp-lightbox-prev" onclick="event.stopPropagation();Lightbox.prev()" aria-label="Anterior">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="currentColor"><path d="M15.41 7.41L14 6l-6 6 6 6 1.41-1.41L10.83 12z"/></svg>
            </button>
            <button class="pdp-lightbox-nav pdp-lightbox-next" onclick="event.stopPropagation();Lightbox.next()" aria-label="Próxima">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="currentColor"><path d="M10 6L8.59 7.41 13.17 12l-4.58 4.59L10 18l6-6z"/></svg>
            </button>
        @endif
    </div>

    <style>
    /* ═══ PDP Grid ═══ */
    .pdp-grid{display:grid;grid-template-columns:1fr 1fr;gap:0}
    .pdp-gallery{padding:24px;border-right:1px solid var(--ml-gray-100);display:flex;flex-direction:column;gap:12px}
    .pdp-gallery-multi{display:grid;grid-template-columns:72px 1fr;gap:12px}
    .pdp-info{padding:28px 32px;display:flex;flex-direction:column}

    /* ═══ Gallery ═══ */
    .pdp-thumbs-col{display:flex;flex-direction:column;gap:8px;max-height:500px;overflow-y:auto;scrollbar-width:thin;scrollbar-color:var(--ml-gray-300) transparent}
    .pdp-thumbs-col::-webkit-scrollbar{width:4px}
    .pdp-thumbs-col::-webkit-scrollbar-thumb{background:var(--ml-gray-300);border-radius:4px}
    .pdp-thumbs-row{display:none}
    .pdp-thumb{width:64px;height:64px;min-width:64px;min-height:64px;border-radius:var(--ml-radius-md);border:2px solid var(--ml-gray-200);overflow:hidden;cursor:pointer;background:var(--ml-gray-50);display:flex;align-items:center;justify-content:center;transition:border-color .2s,box-shadow .2s}
    .pdp-thumb:hover{border-color:var(--ml-primary);box-shadow:0 0 0 2px var(--ml-primary-50)}
    .pdp-thumb-active{border-color:var(--ml-primary)!important;box-shadow:0 0 0 2px var(--ml-primary-50)}
    .pdp-thumb img{width:100%;height:100%;object-fit:contain;padding:4px}

    .pdp-main-img-wrap{position:relative;aspect-ratio:1;background:var(--ml-gray-50);border-radius:var(--ml-radius-lg);overflow:hidden;display:flex;align-items:center;justify-content:center;cursor:zoom-in}
    .pdp-main-img{max-width:100%;max-height:100%;object-fit:contain;padding:20px;transition:opacity .3s ease}
    .pdp-discount-badge{position:absolute;top:12px;left:12px;background:var(--ml-green);color:#fff;font-size:13px;font-weight:700;padding:4px 12px;border-radius:8px;z-index:2}
    .pdp-nav{position:absolute;top:50%;transform:translateY(-50%);width:36px;height:36px;border-radius:50%;background:rgba(255,255,255,.9);border:1px solid var(--ml-gray-200);display:flex;align-items:center;justify-content:center;cursor:pointer;opacity:0;transition:opacity .2s;z-index:3;color:var(--ml-gray-700)}
    .pdp-main-img-wrap:hover .pdp-nav{opacity:1}
    .pdp-nav:hover{background:#fff;box-shadow:var(--ml-shadow-md)}
    .pdp-nav-prev{left:10px}
    .pdp-nav-next{right:10px}
    .pdp-counter{position:absolute;bottom:10px;right:12px;background:rgba(0,0,0,.5);color:#fff;font-size:12px;font-weight:600;padding:2px 10px;border-radius:12px;z-index:2}

    /* ═══ Product Info ═══ */
    .pdp-brand{font-size:12px;color:var(--ml-gray-400);font-weight:600;text-transform:uppercase;letter-spacing:.5px;margin-bottom:6px}
    .pdp-title{font-size:22px;font-weight:600;color:var(--ml-gray-800);line-height:1.35;margin-bottom:20px}

    /* Price */
    .pdp-price-box{padding:20px;background:var(--ml-gray-50);border-radius:var(--ml-radius-lg);margin-bottom:16px;border:1px solid var(--ml-gray-100)}
    .pdp-price-original{display:flex;align-items:center;gap:8px;margin-bottom:6px}
    .pdp-discount-tag{background:var(--ml-green);color:#fff;font-size:11px;font-weight:700;padding:2px 8px;border-radius:6px}
    .pdp-price-pix{font-size:14px;font-weight:700;color:var(--ml-gray-800);margin-bottom:2px}
    .pdp-price-main{font-size:36px;font-weight:800}
    .pdp-price-cents{font-size:18px;font-weight:700;vertical-align:super}
    .pdp-pix-label{font-size:13px;color:var(--ml-green);font-weight:600;display:flex;align-items:center;gap:4px}
    .pdp-installments{margin-top:10px;font-size:14px;color:var(--ml-gray-600)}
    .pdp-installments strong{color:var(--ml-gray-800)}
    .pdp-boleto{margin-top:4px;font-size:13px;color:var(--ml-gray-500)}
    .pdp-card{margin-top:4px;font-size:12px;color:var(--ml-gray-400)}

    /* Shipping */
    .pdp-shipping-box{padding:14px 16px;border:1.5px solid var(--ml-gray-200);border-radius:var(--ml-radius-lg);margin-bottom:16px;display:flex;align-items:center;gap:12px}
    .pdp-shipping-icon{width:40px;height:40px;border-radius:10px;display:flex;align-items:center;justify-content:center;flex-shrink:0}

    /* ═══ Variations — 2-step selector ═══ */
    .pdp-variations{margin-bottom:16px}
    .pdp-opt-section{margin-bottom:14px}
    .pdp-opt-label{display:flex;align-items:center;gap:6px;font-size:13px;font-weight:600;color:var(--ml-gray-600);margin-bottom:10px;text-transform:uppercase;letter-spacing:.3px}
    .pdp-opt-value{font-weight:700;color:var(--ml-gray-800);text-transform:none;letter-spacing:0}

    /* Color swatches */
    .pdp-color-swatches{display:flex;flex-wrap:wrap;gap:8px}
    .pdp-swatch{position:relative;width:56px;height:56px;border-radius:12px;border:2.5px solid var(--ml-gray-200);background:#fff;padding:0;cursor:pointer;overflow:hidden;transition:all .2s;display:flex;flex-direction:column;align-items:center}
    .pdp-swatch:hover:not(:disabled){border-color:var(--ml-gray-400);transform:scale(1.08)}
    .pdp-swatch.pdp-swatch-active{border-color:var(--ml-primary);box-shadow:0 0 0 3px rgba(37,99,235,.18)}
    .pdp-swatch:disabled,.pdp-swatch.pdp-swatch-out{opacity:.35;cursor:not-allowed;filter:grayscale(.5)}
    .pdp-swatch img{width:100%;height:100%;object-fit:contain;padding:3px}
    .pdp-swatch-label{display:none}

    /* Swatches with label (flat single-attribute) */
    #flat-swatches .pdp-swatch{width:auto;min-width:72px;height:auto;padding-bottom:4px;border-radius:12px}
    #flat-swatches .pdp-swatch img{width:56px;height:56px;border-radius:8px;padding:2px}
    #flat-swatches .pdp-swatch-label{display:block;font-size:10px;font-weight:700;color:var(--ml-gray-700);margin-top:2px;line-height:1.2;text-align:center;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:68px}

    /* Size buttons */
    .pdp-size-buttons{display:flex;flex-wrap:wrap;gap:8px}
    .pdp-size-btn{min-width:48px;height:40px;padding:0 16px;border:2px solid var(--ml-gray-200);border-radius:10px;background:#fff;font-size:14px;font-weight:700;color:var(--ml-gray-700);cursor:pointer;transition:all .15s;font-family:var(--ml-font);display:flex;align-items:center;justify-content:center}
    .pdp-size-btn:hover:not(:disabled){border-color:var(--ml-gray-400);background:var(--ml-gray-50)}
    .pdp-size-btn.pdp-size-active{border-color:var(--ml-primary);background:var(--ml-primary);color:#fff;box-shadow:0 2px 8px rgba(37,99,235,.25)}
    .pdp-size-btn:disabled,.pdp-size-btn.pdp-size-out{opacity:.3;cursor:not-allowed;text-decoration:line-through;color:var(--ml-gray-400)}

    .pdp-var-error{font-size:13px;color:var(--ml-red);margin-top:10px;font-weight:500;display:flex;align-items:center;gap:6px}

    /* Stock */
    .pdp-stock{display:flex;align-items:center;gap:8px;margin-bottom:16px}
    .pdp-low-stock{font-size:12px;color:var(--ml-orange);font-weight:600}

    /* Qty + Buy */
    .pdp-qty-row{display:flex;align-items:center;gap:14px;margin-bottom:14px}
    .pdp-qty-label{font-size:14px;font-weight:600;color:var(--ml-gray-700);white-space:nowrap}
    .pdp-qty{display:inline-flex;align-items:center;border:1.5px solid var(--ml-gray-200);border-radius:var(--ml-radius-md);overflow:hidden}
    .pdp-qty-btn{width:38px;height:38px;border:none;background:var(--ml-gray-50);font-size:18px;font-weight:600;cursor:pointer;color:var(--ml-gray-700);display:flex;align-items:center;justify-content:center;transition:background .15s}
    .pdp-qty-btn:hover{background:var(--ml-gray-100)}
    .pdp-qty-input{width:48px;height:38px;border:none;border-left:1.5px solid var(--ml-gray-200);border-right:1.5px solid var(--ml-gray-200);text-align:center;font-size:15px;font-weight:600;font-family:var(--ml-font);-moz-appearance:textfield}
    .pdp-qty-input::-webkit-inner-spin-button,.pdp-qty-input::-webkit-outer-spin-button{-webkit-appearance:none}

    .pdp-buy-btn{width:100%;height:52px;border:none;border-radius:var(--ml-radius-lg);background:var(--ml-primary);color:#fff;font-size:16px;font-weight:700;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:10px;transition:background .2s,transform .15s;font-family:var(--ml-font)}
    .pdp-buy-btn:hover{background:var(--ml-primary-dark)}
    .pdp-buy-btn:active{transform:scale(.98)}

    /* Meta */
    .pdp-meta{margin-top:16px;padding-top:16px;border-top:1px solid var(--ml-gray-100);font-size:12px;color:var(--ml-gray-400)}

    /* ═══ Lightbox ═══ */
    .pdp-lightbox{position:fixed;inset:0;z-index:9999;background:rgba(0,0,0,.85);display:none;align-items:center;justify-content:center;backdrop-filter:blur(4px)}
    .pdp-lightbox.active{display:flex}
    .pdp-lightbox-close{position:absolute;top:16px;right:20px;width:40px;height:40px;border-radius:50%;border:none;background:rgba(255,255,255,.15);color:#fff;font-size:24px;cursor:pointer;display:flex;align-items:center;justify-content:center;transition:background .2s;z-index:10}
    .pdp-lightbox-close:hover{background:rgba(255,255,255,.3)}
    .pdp-lightbox img{max-width:90vw;max-height:85vh;object-fit:contain;border-radius:var(--ml-radius-lg)}
    .pdp-lightbox-nav{position:absolute;top:50%;transform:translateY(-50%);width:44px;height:44px;border-radius:50%;border:none;background:rgba(255,255,255,.15);color:#fff;cursor:pointer;display:flex;align-items:center;justify-content:center;transition:background .2s}
    .pdp-lightbox-nav:hover{background:rgba(255,255,255,.3)}
    .pdp-lightbox-prev{left:16px}
    .pdp-lightbox-next{right:16px}

    /* ═══ Responsive ═══ */
    @media(max-width:768px){
        .pdp-grid{grid-template-columns:1fr!important}
        .pdp-gallery,.pdp-gallery-multi{display:flex!important;flex-direction:column!important;padding:16px!important;border-right:none!important;border-bottom:1px solid var(--ml-gray-100);gap:10px}
        .pdp-thumbs-col{display:none!important}
        .pdp-thumbs-row{display:flex!important;gap:8px;overflow-x:auto;padding-bottom:4px;-webkit-overflow-scrolling:touch}
        .pdp-thumbs-row .pdp-thumb{width:56px;height:56px;min-width:56px;min-height:56px}
        .pdp-info{padding:20px 16px!important}
        .pdp-title{font-size:18px}
        .pdp-price-main{font-size:30px}
        .pdp-price-cents{font-size:16px}
        .pdp-buy-btn{height:48px;font-size:15px}
    }
    </style>

    <script>
    (function() {
        const images = @json($images);
        const variationsData = {!! $variationsJson !!};
        const isSingleProduct = {{ $isSingleProduct ? 'true' : 'false' }};
        let currentImg = 0;
        let selectedVar = {{ $autoVariation ? $autoVariation->id : 'null' }};
        let selectedColor = null;
        let selectedSize = null;

        // Build color→sizes map from variationsData (only sellable entries)
        const colorMap = {};
        const isColorSize = variationsData.some(v => v.name.includes(' - '));
        if (isColorSize) {
            variationsData.forEach(v => {
                const parts = v.name.split(' - ');
                const color = parts[0].trim();
                const size = parts[1] ? parts[1].trim() : null;
                if (!colorMap[color]) colorMap[color] = [];
                colorMap[color].push({ id: v.id, size, canSell: v.can_sell, variation: v });
            });
        }

        // ── Gallery ──
        window.Gallery = {
            select(idx) {
                if (idx < 0 || idx >= images.length) return;
                currentImg = idx;
                const mainImg = document.getElementById('main-img');
                if (mainImg) {
                    mainImg.style.opacity = '0';
                    setTimeout(() => {
                        mainImg.src = images[idx];
                        mainImg.style.opacity = '1';
                    }, 150);
                }
                document.querySelectorAll('.pdp-thumb').forEach(t => {
                    const i = parseInt(t.dataset.index);
                    t.classList.toggle('pdp-thumb-active', i === idx);
                });
                const counter = document.getElementById('img-counter');
                if (counter) counter.textContent = (idx + 1) + ' / ' + images.length;
                const activeThumb = document.querySelector('.pdp-thumbs-col .pdp-thumb[data-index="' + idx + '"]');
                if (activeThumb) activeThumb.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
            },
            next() { this.select((currentImg + 1) % images.length); },
            prev() { this.select((currentImg - 1 + images.length) % images.length); }
        };

        // Open lightbox on main image click
        const mainWrap = document.getElementById('main-img-wrap');
        if (mainWrap) {
            mainWrap.addEventListener('click', function(e) {
                if (e.target.closest('.pdp-nav')) return;
                Lightbox.open(currentImg);
            });
        }

        // ── Lightbox ──
        window.Lightbox = {
            open(idx) {
                const lb = document.getElementById('lightbox');
                const img = document.getElementById('lightbox-img');
                if (!lb || !img) return;
                img.src = images[idx];
                lb.classList.add('active');
                document.body.style.overflow = 'hidden';
            },
            close() {
                const lb = document.getElementById('lightbox');
                if (lb) lb.classList.remove('active');
                document.body.style.overflow = '';
            },
            next() {
                currentImg = (currentImg + 1) % images.length;
                document.getElementById('lightbox-img').src = images[currentImg];
                Gallery.select(currentImg);
            },
            prev() {
                currentImg = (currentImg - 1 + images.length) % images.length;
                document.getElementById('lightbox-img').src = images[currentImg];
                Gallery.select(currentImg);
            }
        };

        document.addEventListener('keydown', function(e) {
            const lb = document.getElementById('lightbox');
            if (lb && lb.classList.contains('active')) {
                if (e.key === 'Escape') Lightbox.close();
                if (e.key === 'ArrowRight') Lightbox.next();
                if (e.key === 'ArrowLeft') Lightbox.prev();
            }
        });

        // ── Variations (2-step color → size) ──
        window.Variations = {
            pickColor(btn) {
                const color = btn.dataset.color;
                const wasActive = btn.classList.contains('pdp-swatch-active');

                // Deselect all swatches
                document.querySelectorAll('#color-swatches .pdp-swatch').forEach(s => s.classList.remove('pdp-swatch-active'));
                this.hideError();

                if (wasActive) {
                    selectedColor = null;
                    selectedSize = null;
                    selectedVar = null;
                    this.clearSelection();
                    const sec = document.getElementById('size-section');
                    if (sec) sec.style.display = 'none';
                    const lbl = document.getElementById('color-label');
                    if (lbl) lbl.textContent = '—';
                    return;
                }

                btn.classList.add('pdp-swatch-active');
                selectedColor = color;
                selectedSize = null;
                selectedVar = null;

                const lbl = document.getElementById('color-label');
                if (lbl) lbl.textContent = color;

                // Update main image to color image
                const v = variationsData.find(x => x.name.startsWith(color + ' - '));
                if (v && v.image_url) {
                    const mainImg = document.getElementById('main-img');
                    if (mainImg) mainImg.src = v.image_url;
                }

                // Render size buttons for this color
                this.renderSizes(color);
            },

            renderSizes(color) {
                const sizes = colorMap[color] || [];
                const sec = document.getElementById('size-section');
                const wrap = document.getElementById('size-buttons');
                if (!sec || !wrap) return;

                wrap.innerHTML = '';
                sizes.forEach(s => {
                    // Hide unavailable sizes entirely
                    if (!s.canSell) return;

                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'pdp-size-btn';
                    btn.dataset.id = s.id;
                    btn.textContent = s.size;
                    btn.addEventListener('click', () => this.pickSize(btn));
                    wrap.appendChild(btn);
                });

                sec.style.display = '';
                const sizeLbl = document.getElementById('size-label');
                if (sizeLbl) sizeLbl.textContent = '—';

                // Clear previous size selection
                this.clearSelection();
            },

            pickSize(btn) {
                if (btn.disabled) return;

                const id = parseInt(btn.dataset.id);
                const wasActive = btn.classList.contains('pdp-size-active');

                document.querySelectorAll('.pdp-size-btn').forEach(b => b.classList.remove('pdp-size-active'));
                this.hideError();

                if (wasActive) {
                    selectedSize = null;
                    selectedVar = null;
                    this.clearSelection();
                    const sizeLbl = document.getElementById('size-label');
                    if (sizeLbl) sizeLbl.textContent = '—';
                    return;
                }

                btn.classList.add('pdp-size-active');
                selectedVar = id;
                selectedSize = btn.textContent.trim();

                const sizeLbl = document.getElementById('size-label');
                if (sizeLbl) sizeLbl.textContent = selectedSize;

                this.applySelection(id);
            },

            // For single-attribute (no color-size split)
            pickFlat(btn) {
                if (btn.disabled) return;

                const id = parseInt(btn.dataset.id);
                const wasActive = btn.classList.contains('pdp-swatch-active') || btn.classList.contains('pdp-size-active');

                document.querySelectorAll('#flat-swatches .pdp-swatch, #size-buttons-flat .pdp-size-btn').forEach(b => {
                    b.classList.remove('pdp-swatch-active');
                    b.classList.remove('pdp-size-active');
                });
                this.hideError();

                if (wasActive) {
                    selectedVar = null;
                    this.clearSelection();
                    const optLbl = document.getElementById('option-label') || document.getElementById('size-label');
                    if (optLbl) optLbl.textContent = '—';
                    return;
                }

                if (btn.classList.contains('pdp-swatch')) {
                    btn.classList.add('pdp-swatch-active');
                } else {
                    btn.classList.add('pdp-size-active');
                }
                selectedVar = id;

                const v = variationsData.find(x => x.id === id);
                const optLbl = document.getElementById('option-label') || document.getElementById('size-label');
                if (optLbl && v) optLbl.textContent = v.name;

                this.applySelection(id);
            },

            applySelection(id) {
                document.getElementById('variation-id').value = id;
                const v = variationsData.find(x => x.id === id);
                if (!v) return;

                document.getElementById('variant-pref').value = v.name;
                this.updatePrices(v);

                if (v.image_url) {
                    const mainImg = document.getElementById('main-img');
                    if (mainImg) mainImg.src = v.image_url;
                }
            },

            clearSelection() {
                document.getElementById('variation-id').value = '';
                document.getElementById('variant-pref').value = '';
                this.resetPrices();
                this.updateStock(null);
            },

            updatePrices(v) {
                const p = v.prices;
                if (!p) return;

                const pixVal = p.pix || p.full || 0;
                if (pixVal > 0) {
                    const parts = pixVal.toFixed(2).split('.');
                    const mainEl = document.getElementById('price-main');
                    const centsEl = document.getElementById('price-cents');
                    if (mainEl) mainEl.textContent = parseInt(parts[0]).toLocaleString('pt-BR');
                    if (centsEl) centsEl.textContent = ',' + parts[1];
                }

                const instEl = document.getElementById('installments-text');
                if (instEl && p.installments && p.installment_value) {
                    instEl.innerHTML = 'ou <strong>' + p.installments + 'x R$ ' + p.installment_value.toFixed(2).replace('.', ',') + '</strong> sem juros';
                }

                const boletoEl = document.getElementById('boleto-text');
                if (boletoEl && p.boleto > 0) {
                    boletoEl.innerHTML = 'ou <strong>R$ ' + p.boleto.toFixed(2).replace('.', ',') + '</strong> no boleto';
                }

                const cardEl = document.getElementById('card-text');
                if (cardEl && p.card > 0) {
                    cardEl.textContent = 'ou R$ ' + p.card.toFixed(2).replace('.', ',') + ' no cartão';
                }

                this.updateStock(v);
            },

            updateStock(v) {
                const stockEl = document.getElementById('stock-badge');
                if (!stockEl) return;

                if (!v) {
                    // Show general availability
                    const anyAvail = variationsData.some(x => x.can_sell);
                    if (anyAvail) {
                        stockEl.innerHTML = '<span class="ml-badge ml-badge-green"><svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg> Disponível</span>';
                    } else {
                        stockEl.innerHTML = '<span class="ml-badge ml-badge-red">Indisponível</span>';
                    }
                    return;
                }

                if (v.can_sell) {
                    let html = '<span class="ml-badge ml-badge-green"><svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg> Disponível</span>';
                    if (v.stock !== null && v.stock <= 5) html += ' <span class="pdp-low-stock">Últimas ' + v.stock + ' un.</span>';
                    stockEl.innerHTML = html;
                } else {
                    stockEl.innerHTML = '<span class="ml-badge ml-badge-red">Indisponível</span>';
                }
            },

            resetPrices() {
                @if($hasPix)
                    const mainEl = document.getElementById('price-main');
                    const centsEl = document.getElementById('price-cents');
                    if (mainEl) mainEl.textContent = @json($pixParts[0]);
                    if (centsEl) centsEl.textContent = ',' + @json($pixParts[1]);
                @endif
            },

            hideError() {
                const errEl = document.getElementById('var-error');
                if (errEl) errEl.style.display = 'none';
            },

            validateForm() {
                if (!isSingleProduct && variationsData.length > 0 && !selectedVar) {
                    const errEl = document.getElementById('var-error');
                    if (errEl) errEl.style.display = 'flex';
                    document.getElementById('variations-wrap')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    return false;
                }
                return true;
            }
        };

        // ── Quantity ──
        window.Qty = {
            inc() {
                const input = document.getElementById('qty-input');
                if (input && parseInt(input.value) < parseInt(input.max)) input.value = parseInt(input.value) + 1;
            },
            dec() {
                const input = document.getElementById('qty-input');
                if (input && parseInt(input.value) > 1) input.value = parseInt(input.value) - 1;
            }
        };
    })();
    </script>
@endsection
