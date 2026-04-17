@extends('layouts.admin')

@section('title', ($category ? 'Editar' : 'Nova') . ' Categoria — Admin Multiloja')
@section('page-title', $category ? 'Editar Categoria' : 'Nova Categoria')

@section('content')
<div style="margin-bottom:16px">
    <a href="{{ route('admin.store-categories.index') }}" class="adm-btn adm-btn-light">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M20 11H7.83l5.59-5.59L12 4l-8 8 8 8 1.41-1.41L7.83 13H20v-2z"/></svg>
        Voltar
    </a>
</div>

<form method="POST"
      action="{{ $category ? route('admin.store-categories.update', $category) : route('admin.store-categories.store') }}">
    @csrf
    @if($category) @method('PUT') @endif

    {{-- Info --}}
    <div class="adm-card mb-16">
        <div class="adm-card-header">Informações da Categoria</div>
        <div class="adm-card-body">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
                <div>
                    <label for="name" style="display:block;font-size:13px;font-weight:600;margin-bottom:4px">Nome *</label>
                    <input type="text" name="name" id="name" class="adm-input" required
                           value="{{ old('name', $category?->name) }}" placeholder="Nome da categoria">
                    @error('name') <span style="color:var(--adm-red);font-size:12px">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label for="slug" style="display:block;font-size:13px;font-weight:600;margin-bottom:4px">Slug</label>
                    <input type="text" name="slug" id="slug" class="adm-input"
                           value="{{ old('slug', $category?->slug) }}" placeholder="auto-gerado se vazio">
                    @error('slug') <span style="color:var(--adm-red);font-size:12px">{{ $message }}</span> @enderror
                </div>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px;margin-top:12px">
                <div>
                    <label for="parent_id" style="display:block;font-size:13px;font-weight:600;margin-bottom:4px">Categoria Pai</label>
                    <select name="parent_id" id="parent_id" class="adm-input adm-select">
                        <option value="">Nenhuma (raiz)</option>
                        @foreach($parents as $p)
                            <option value="{{ $p->id }}" {{ old('parent_id', $category?->parent_id) == $p->id ? 'selected' : '' }}>
                                {{ $p->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="position" style="display:block;font-size:13px;font-weight:600;margin-bottom:4px">Posição</label>
                    <input type="number" name="position" id="position" class="adm-input" min="0"
                           value="{{ old('position', $category?->position ?? 0) }}">
                </div>
                <div>
                    <label for="image_url" style="display:block;font-size:13px;font-weight:600;margin-bottom:4px">URL da Imagem</label>
                    <input type="url" name="image_url" id="image_url" class="adm-input"
                           value="{{ old('image_url', $category?->image_url) }}" placeholder="https://...">
                    @error('image_url') <span style="color:var(--adm-red);font-size:12px">{{ $message }}</span> @enderror
                </div>
            </div>
            <div style="margin-top:12px">
                <label for="description" style="display:block;font-size:13px;font-weight:600;margin-bottom:4px">Descrição</label>
                <textarea name="description" id="description" class="adm-input" rows="3" placeholder="Descrição opcional...">{{ old('description', $category?->description) }}</textarea>
            </div>
            <div style="margin-top:12px">
                <label style="display:flex;align-items:center;gap:8px;cursor:pointer">
                    <input type="hidden" name="active" value="0">
                    <input type="checkbox" name="active" value="1"
                           {{ old('active', $category?->active ?? true) ? 'checked' : '' }}
                           style="width:18px;height:18px">
                    <span style="font-size:13px;font-weight:500">Categoria ativa</span>
                </label>
            </div>
        </div>
    </div>

    {{-- Supplier Category Mapping --}}
    <div class="adm-card mb-16">
        <div class="adm-card-header">Mapeamento de Categorias do Fornecedor (Litoral)</div>
        <div class="adm-card-body">
            <p style="font-size:13px;color:var(--adm-gray-600);margin-bottom:12px">
                Selecione quais categorias do fornecedor Litoral correspondem a esta categoria da loja.
                Produtos dessas categorias poderão ser sincronizados automaticamente.
            </p>
            <div style="margin-bottom:8px">
                <input type="text" id="supplier-cat-search" class="adm-input" placeholder="Filtrar categorias do fornecedor..." style="max-width:400px">
            </div>
            <div style="max-height:300px;overflow-y:auto;border:1px solid var(--adm-gray-100);border-radius:var(--adm-radius);padding:8px">
                @foreach($supplierCategories as $sc)
                    <label class="supplier-cat-item" data-name="{{ mb_strtolower($sc->name) }}" style="display:flex;align-items:center;gap:8px;padding:4px 8px;cursor:pointer;border-radius:4px">
                        <input type="checkbox" name="supplier_category_ids[]" value="{{ $sc->id }}"
                               {{ in_array($sc->id, old('supplier_category_ids', $mappedIds)) ? 'checked' : '' }}
                               style="width:16px;height:16px;flex-shrink:0">
                        <span style="font-size:13px">{{ $sc->name }}</span>
                        <span style="font-size:11px;color:var(--adm-gray-300);margin-left:auto">ID {{ $sc->id }}</span>
                    </label>
                @endforeach
            </div>
        </div>
    </div>

    <div style="display:flex;gap:12px">
        <button type="submit" class="adm-btn adm-btn-primary">
            {{ $category ? 'Salvar Alterações' : 'Criar Categoria' }}
        </button>
        <a href="{{ route('admin.store-categories.index') }}" class="adm-btn adm-btn-light">Cancelar</a>
    </div>
</form>
@endsection

@section('scripts')
<script>
document.getElementById('supplier-cat-search').addEventListener('input', function() {
    const q = this.value.toLowerCase();
    document.querySelectorAll('.supplier-cat-item').forEach(el => {
        el.style.display = el.dataset.name.includes(q) ? '' : 'none';
    });
});
</script>
@endsection
