@extends('layouts.storefront')

@section('title', 'Multiloja — Moda íntima com os melhores preços')

@section('content')
    {{-- HERO BANNER --}}
    <div style="position:relative;overflow:hidden;background:linear-gradient(135deg,#1e40af 0%,#3b82f6 50%,#6366f1 100%);color:#fff;padding:48px 32px;border-radius:var(--ml-radius-xl);margin-bottom:24px">
        <div style="position:absolute;top:-40px;right:-40px;width:200px;height:200px;background:rgba(255,255,255,.06);border-radius:50%"></div>
        <div style="position:absolute;bottom:-60px;right:80px;width:300px;height:300px;background:rgba(255,255,255,.04);border-radius:50%"></div>
        <div style="position:relative;max-width:560px">
            <div style="font-size:12px;font-weight:600;letter-spacing:1px;text-transform:uppercase;opacity:.8;margin-bottom:8px">Marketplace</div>
            <h1 style="font-size:32px;font-weight:800;margin-bottom:12px;line-height:1.15;letter-spacing:-.5px">Moda íntima com os melhores preços</h1>
            <p style="font-size:15px;opacity:.85;margin-bottom:24px;line-height:1.6">Frete calculado na hora, pagamento seguro via Mercado Pago e entrega para todo o Brasil.</p>
            <a href="{{ route('storefront.products.index') }}" class="ml-btn" style="background:#fff;color:#1e40af;font-weight:700;box-shadow:0 4px 14px rgba(0,0,0,.15)">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="#1e40af"><path d="M15.5 14h-.79l-.28-.27A6.47 6.47 0 0 0 16 9.5 6.5 6.5 0 1 0 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z"/></svg>
                Explorar produtos
            </a>
        </div>
    </div>

    {{-- STATS STRIP --}}
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:12px;margin-bottom:32px">
        <div style="background:var(--ml-white);border-radius:var(--ml-radius-lg);border:1px solid var(--ml-gray-100);padding:16px 18px;display:flex;align-items:center;gap:14px">
            <div style="width:44px;height:44px;border-radius:12px;background:var(--ml-primary-light);display:flex;align-items:center;justify-content:center;flex-shrink:0">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="var(--ml-primary)"><path d="M18 6h-2c0-2.21-1.79-4-4-4S8 3.79 8 6H6c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V8c0-1.1-.9-2-2-2zm-6-2c1.1 0 2 .9 2 2h-4c0-1.1.9-2 2-2zm6 16H6V8h2v2c0 .55.45 1 1 1s1-.45 1-1V8h4v2c0 .55.45 1 1 1s1-.45 1-1V8h2v12z"/></svg>
            </div>
            <div>
                <div style="font-size:26px;font-weight:800;color:var(--ml-gray-900);letter-spacing:-.5px">{{ $metrics['products'] }}</div>
                <div style="font-size:12px;color:var(--ml-gray-500);font-weight:500">produtos</div>
            </div>
        </div>
        <div style="background:var(--ml-white);border-radius:var(--ml-radius-lg);border:1px solid var(--ml-gray-100);padding:16px 18px;display:flex;align-items:center;gap:14px">
            <div style="width:44px;height:44px;border-radius:12px;background:var(--ml-green-light);display:flex;align-items:center;justify-content:center;flex-shrink:0">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="var(--ml-green)"><path d="M10 10.02h5V21h-5zM17 21h3c1.1 0 2-.9 2-2v-9h-5v11zm3-18H5c-1.1 0-2 .9-2 2v3h19V5c0-1.1-.9-2-2-2zM3 19c0 1.1.9 2 2 2h3V10H3v9z"/></svg>
            </div>
            <div>
                <div style="font-size:26px;font-weight:800;color:var(--ml-gray-900);letter-spacing:-.5px">{{ $metrics['categories'] }}</div>
                <div style="font-size:12px;color:var(--ml-gray-500);font-weight:500">categorias</div>
            </div>
        </div>
        <div style="background:var(--ml-white);border-radius:var(--ml-radius-lg);border:1px solid var(--ml-gray-100);padding:16px 18px;display:flex;align-items:center;gap:14px">
            <div style="width:44px;height:44px;border-radius:12px;background:var(--ml-green-light);display:flex;align-items:center;justify-content:center;flex-shrink:0">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="var(--ml-green)"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/></svg>
            </div>
            <div>
                <div style="font-size:14px;font-weight:700;color:var(--ml-green)">Atualizado</div>
                <div style="font-size:12px;color:var(--ml-gray-500)">{{ $metrics['last_sync'] ? \Carbon\Carbon::parse($metrics['last_sync'])->diffForHumans() : 'N/D' }}</div>
            </div>
        </div>
    </div>

    {{-- CATEGORIES --}}
    @if($categories->isNotEmpty())
    <div style="margin-bottom:32px">
        <h2 class="ml-section-title">Categorias</h2>
        <div style="display:flex;gap:8px;flex-wrap:wrap">
            @foreach($categories as $cat)
                <a href="{{ route('storefront.products.index', ['category' => $cat->id]) }}" class="ml-btn ml-btn-secondary ml-btn-sm ml-btn-round" style="font-weight:500">
                    {{ $cat->name }} <span style="opacity:.6;font-size:11px;margin-left:2px">({{ $cat->active_products_count }})</span>
                </a>
            @endforeach
        </div>
    </div>
    @endif

    {{-- FEATURED PRODUCTS --}}
    @if($featuredProducts->isNotEmpty())
    <div style="margin-bottom:32px">
        <div class="d-flex align-center justify-between mb-16">
            <h2 class="ml-section-title" style="margin-bottom:0">Destaques</h2>
            <a href="{{ route('storefront.products.index') }}" style="font-size:13px;font-weight:600;color:var(--ml-primary)">Ver todos →</a>
        </div>
        <div class="ml-product-grid">
            @foreach($featuredProducts as $product)
                @include('storefront.partials.product-card', ['product' => $product])
            @endforeach
        </div>
    </div>
    @endif
@endsection
