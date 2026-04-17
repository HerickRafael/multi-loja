@php
    $imageUrls = $product->allImageUrls();
    $image = $imageUrls[0] ?? null;
    $rp = $product->resolvedPrices();
    $hasPix = $rp['pix'] !== null && $rp['pix'] > 0;
    $hasFull = $rp['full'] !== null && $rp['full'] > 0;
    $hasDiscount = $hasPix && $hasFull && $rp['pix'] < $rp['full'];
    $discount = $hasDiscount ? round((1 - $rp['pix'] / $rp['full']) * 100) : 0;
    $freeShip = $hasPix && $rp['pix'] >= (float) config('shipping.free_shipping.min_amount', 249.9);
    $pixParts = $hasPix ? explode('.', number_format($rp['pix'], 2, '.', '.')) : ['0','00'];
@endphp

<div class="ml-product-card">
    <a href="{{ route('storefront.products.show', [$product->id, $product->slug]) }}">
        <div class="ml-product-card-img">
            @if($hasDiscount && $discount >= 5)
                <span style="position:absolute;top:8px;left:8px;background:var(--ml-green);color:#fff;font-size:11px;font-weight:700;padding:2px 8px;border-radius:6px;z-index:2">-{{ $discount }}%</span>
            @endif
            @if($image)
                <img src="{{ $image }}" alt="{{ $product->name }}" loading="lazy">
            @else
                <svg width="48" height="48" viewBox="0 0 24 24" fill="var(--ml-gray-300)"><path d="M21 19V5c0-1.1-.9-2-2-2H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2zM8.5 13.5l2.5 3.01L14.5 12l4.5 6H5l3.5-4.5z"/></svg>
            @endif
        </div>
    </a>
    <div class="ml-product-card-body">
        <div class="ml-product-card-title">
            <a href="{{ route('storefront.products.show', [$product->id, $product->slug]) }}">{{ $product->name }}</a>
        </div>

        @if($hasPix)
            @if($hasDiscount)
                <div class="d-flex align-center gap-4" style="margin-bottom:2px">
                    <span class="ml-price-original">R$ {{ number_format($rp['full'], 2, ',', '.') }}</span>
                </div>
            @endif
            <div class="ml-price-current">
                R$ {{ $pixParts[0] }}<span class="cents">{{ $pixParts[1] }}</span>
            </div>
            <div class="ml-pix-label">
                <svg width="12" height="12" viewBox="0 0 512 512" fill="var(--ml-green)"><path d="M242.4 292.5C247.8 287.1 257.1 287.1 262.5 292.5L339.5 369.5C344.9 374.9 344.9 384.1 339.5 389.5C334.1 394.9 324.9 394.9 319.5 389.5L242.4 312.5C237.1 307.1 237.1 297.8 242.4 292.5zM172.5 222.5C177.8 217.1 187.1 217.1 192.5 222.5L269.5 299.5C274.9 304.9 274.9 314.1 269.5 319.5L192.5 396.5C187.1 401.9 177.8 401.9 172.5 396.5C167.1 391.1 167.1 381.8 172.5 376.5L239.5 309.5L172.5 242.5C167.1 237.1 167.1 227.8 172.5 222.5z"/></svg>
                no Pix
            </div>
            @if($rp['installments'] && $rp['installment_value'])
                <div class="ml-installments">
                    em <strong>{{ $rp['installments'] }}x R$ {{ number_format($rp['installment_value'], 2, ',', '.') }}</strong> s/ juros
                </div>
            @endif
        @elseif($hasFull)
            <div class="ml-price-current">R$ {{ number_format($rp['full'], 2, ',', '.') }}</div>
        @else
            <div class="text-sm text-muted">Preço indisponível</div>
        @endif

        @if($freeShip)
            <div class="ml-free-shipping">
                <svg viewBox="0 0 24 24"><path d="M18 18.5c.83 0 1.5-.67 1.5-1.5s-.67-1.5-1.5-1.5-1.5.67-1.5 1.5.67 1.5 1.5 1.5zm1.5-9H17V12h4.46L19.5 9.5zM6 18.5c.83 0 1.5-.67 1.5-1.5S6.83 15.5 6 15.5 4.5 16.17 4.5 17 5.17 18.5 6 18.5zM20 8l3 4v5h-2c0 1.66-1.34 3-3 3s-3-1.34-3-3H9c0 1.66-1.34 3-3 3s-3-1.34-3-3H1V6c0-1.11.89-2 2-2h14v4h3zM3 6v9h.76c.55-.61 1.35-1 2.24-1s1.69.39 2.24 1H15V6H3z"/></svg>
                Frete grátis
            </div>
        @endif
    </div>
</div>
