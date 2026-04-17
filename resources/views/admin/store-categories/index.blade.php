@extends('layouts.admin')

@section('title', 'Categorias da Loja — Admin Multiloja')
@section('page-title', 'Categorias da Loja')

@section('content')
    {{-- TOP BAR --}}
    <div class="d-flex" style="justify-content:space-between;align-items:center;margin-bottom:16px;flex-wrap:wrap;gap:12px">
        <div style="font-size:13px;color:var(--adm-gray-600)">
            <strong>{{ $categories->total() }}</strong> categoria{{ $categories->total() !== 1 ? 's' : '' }}
        </div>
        <a href="{{ route('admin.store-categories.create') }}" class="adm-btn adm-btn-primary">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z"/></svg>
            Nova Categoria
        </a>
    </div>

    {{-- FILTERS --}}
    <form method="GET" action="{{ route('admin.store-categories.index') }}" class="adm-card mb-16">
        <div class="adm-card-body" style="display:flex;gap:12px;align-items:center;flex-wrap:wrap">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Buscar por nome..." class="adm-input" style="flex:1;min-width:200px">
            <button type="submit" class="adm-btn adm-btn-primary">Filtrar</button>
            @if(request()->hasAny(['search']))
                <a href="{{ route('admin.store-categories.index') }}" class="adm-btn adm-btn-light">Limpar</a>
            @endif
        </div>
    </form>

    {{-- TABLE --}}
    <div class="adm-card">
        <div class="adm-card-body" style="padding:0;overflow-x:auto">
            <table class="adm-table">
                <thead>
                    <tr>
                        <th style="width:60px">Pos.</th>
                        <th>Nome</th>
                        <th style="width:150px">Categoria Pai</th>
                        <th style="width:100px">Produtos</th>
                        <th style="width:120px">Mapeamentos</th>
                        <th style="width:70px">Status</th>
                        <th style="width:100px">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($categories as $cat)
                        <tr>
                            <td style="text-align:center;font-weight:600;color:var(--adm-gray-600)">{{ $cat->position }}</td>
                            <td>
                                <div style="font-weight:600">{{ $cat->name }}</div>
                                <div style="font-size:12px;color:var(--adm-gray-300)">{{ $cat->slug }}</div>
                            </td>
                            <td>{{ $cat->parent?->name ?? '—' }}</td>
                            <td style="text-align:center">
                                <span class="adm-badge {{ $cat->products_count > 0 ? 'adm-badge-blue' : 'adm-badge-gray' }}">{{ $cat->products_count }}</span>
                            </td>
                            <td style="text-align:center">
                                <span class="adm-badge adm-badge-gray">{{ $cat->mappings_count ?? $cat->loadCount('mappings')->mappings_count }}</span>
                            </td>
                            <td style="text-align:center">
                                <button type="button"
                                    class="adm-toggle {{ $cat->active ? 'active' : '' }}"
                                    data-url="{{ route('admin.store-categories.toggle', $cat) }}"
                                    onclick="toggleActive(this)">
                                    <span class="adm-toggle-dot"></span>
                                </button>
                            </td>
                            <td>
                                <div class="d-flex gap-4">
                                    <a href="{{ route('admin.store-categories.edit', $cat) }}" class="adm-btn adm-btn-sm adm-btn-light" title="Editar">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25zM20.71 7.04c.39-.39.39-1.02 0-1.41l-2.34-2.34a.9959.9959 0 0 0-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83z"/></svg>
                                    </a>
                                    <form method="POST" action="{{ route('admin.store-categories.destroy', $cat) }}" onsubmit="return confirm('Remover esta categoria?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="adm-btn adm-btn-sm adm-btn-danger" title="Remover">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/></svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align:center;padding:32px;color:var(--adm-gray-300)">Nenhuma categoria encontrada.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($categories->hasPages())
        <div style="margin-top:16px;display:flex;justify-content:center">
            {{ $categories->withQueryString()->links() }}
        </div>
    @endif
@endsection

@section('scripts')
<script>
function toggleActive(btn) {
    fetch(btn.dataset.url, {
        method: 'PATCH',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        }
    })
    .then(r => r.json())
    .then(data => {
        btn.classList.toggle('active', data.active);
    });
}
</script>
@endsection
