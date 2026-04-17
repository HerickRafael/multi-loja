@extends('layouts.storefront')

@section('title', 'Multiloja — Produtos')

@section('content')
    <div class="ml-breadcrumb">
        <a href="{{ route('storefront.home') }}">Início</a>
        <span class="sep">›</span>
        <span>{{ $currentCategory ? $currentCategory->name : 'Todos os produtos' }}</span>
    </div>

    <div class="ml-with-sidebar">
        {{-- SIDEBAR --}}
        <aside class="ml-sidebar">
            <div class="ml-card p-16">
                <div class="ml-sidebar-title">Categorias</div>
                <ul class="ml-sidebar-list">
                    <li>
                        <a href="{{ route('storefront.products.index', array_filter(['q' => request('q')])) }}" class="{{ !$currentCategory ? 'active' : '' }}">
                            Todas <span class="ml-sidebar-count">({{ $products->total() }})</span>
                        </a>
                    </li>
                    @foreach($categories as $cat)
                    <li>
                        <a href="{{ route('storefront.products.index', array_filter(['category' => $cat->id, 'q' => request('q')])) }}" class="{{ $currentCategory && $currentCategory->id === $cat->id ? 'active' : '' }}">
                            {{ $cat->name }} <span class="ml-sidebar-count">({{ $cat->active_products_count }})</span>
                        </a>
                    </li>
                    @endforeach
                </ul>
            </div>
        </aside>

        {{-- MAIN LIST --}}
        <div>
            <div class="d-flex align-center justify-between mb-16 flex-wrap gap-8">
                <h1 style="font-size:20px;font-weight:700;letter-spacing:-.3px">
                    @if($search)
                        Resultados para "{{ $search }}"
                    @elseif($currentCategory)
                        {{ $currentCategory->name }}
                    @else
                        Todos os produtos
                    @endif
                    <span class="text-sm text-muted fw-500">({{ $products->total() }} resultados)</span>
                </h1>
            </div>

            @if($products->isNotEmpty())
                <div class="ml-product-grid">
                    @foreach($products as $product)
                        @include('storefront.partials.product-card', ['product' => $product])
                    @endforeach
                </div>

                @if($products->hasPages())
                    <div class="ml-pagination">
                        @if($products->onFirstPage())
                            <span class="disabled">‹ Anterior</span>
                        @else
                            <a href="{{ $products->previousPageUrl() }}">‹ Anterior</a>
                        @endif

                        @foreach($products->getUrlRange(max(1,$products->currentPage()-3), min($products->lastPage(),$products->currentPage()+3)) as $page => $url)
                            @if($page == $products->currentPage())
                                <span class="current">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}">{{ $page }}</a>
                            @endif
                        @endforeach

                        @if($products->hasMorePages())
                            <a href="{{ $products->nextPageUrl() }}">Próxima ›</a>
                        @else
                            <span class="disabled">Próxima ›</span>
                        @endif
                    </div>
                @endif
            @else
                <div class="ml-card">
                    <div class="ml-empty">
                        <svg viewBox="0 0 24 24"><path d="M15.5 14h-.79l-.28-.27A6.47 6.47 0 0 0 16 9.5 6.5 6.5 0 1 0 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z"/></svg>
                        <h3>Nenhum produto encontrado</h3>
                        <p>Tente buscar por outro termo ou selecione uma categoria diferente.</p>
                        <a href="{{ route('storefront.products.index') }}" class="ml-btn ml-btn-secondary ml-btn-sm">Ver todos os produtos</a>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection
