@extends('layouts.admin')

@section('title', ($product ? 'Editar' : 'Novo') . ' Produto — Admin Multiloja')
@section('page-title', $product ? 'Editar Produto' : 'Novo Produto')

@section('content')
<div class="pf-top-bar">
    <a href="{{ route('admin.products.index') }}" class="adm-btn adm-btn-light">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M20 11H7.83l5.59-5.59L12 4l-8 8 8 8 1.41-1.41L7.83 13H20v-2z"/></svg>
        Voltar
    </a>
    @if($product)
        <div class="d-flex gap-8">
            <span class="adm-badge {{ $product->active ? 'adm-badge-green' : 'adm-badge-red' }}">
                {{ $product->active ? 'Ativo' : 'Inativo' }}
            </span>
            @if($product->managed_manually)
                <span class="adm-badge adm-badge-blue">Manual</span>
            @else
                <span class="adm-badge adm-badge-gray">Scraping</span>
            @endif
        </div>
    @endif
</div>

{{-- ═══ MAIN FORM ═══ --}}
<form method="POST"
      action="{{ $product ? route('admin.products.update', $product) : route('admin.products.store') }}"
      id="product-form">
    @csrf
    @if($product) @method('PUT') @endif

    {{-- ── Section 1: Info ── --}}
    <div class="adm-card mb-16">
        <div class="adm-card-header">Informações do Produto</div>
        <div class="adm-card-body">
            <div class="pf-grid-2">
                <div class="pf-field">
                    <label for="name">Nome *</label>
                    <input type="text" name="name" id="name" class="adm-input" required
                           value="{{ old('name', $product?->name) }}" placeholder="Nome do produto">
                    @error('name') <span class="pf-error">{{ $message }}</span> @enderror
                </div>
                <div class="pf-field">
                    <label for="slug">Slug</label>
                    <input type="text" name="slug" id="slug" class="adm-input"
                           value="{{ old('slug', $product?->slug) }}" placeholder="auto-gerado se vazio">
                </div>
            </div>
            <div class="pf-grid-3">
                <div class="pf-field">
                    <label for="brand">Marca</label>
                    <input type="text" name="brand" id="brand" class="adm-input"
                           value="{{ old('brand', $product?->brand) }}">
                </div>
                <div class="pf-field">
                    <label for="category_locked">Categoria (Litoral)</label>
                    <input
                        type="text"
                        id="category_locked"
                        class="adm-input"
                        value="{{ $product?->category?->name ?? 'Definida automaticamente pelo fornecedor/sincronização' }}"
                        readonly
                    >
                    <input type="hidden" name="category_id" value="{{ old('category_id', $product?->category_id) }}">
                    <p class="text-xs text-muted" style="margin-top:6px">Essa categoria não pode ser alterada manualmente nesta tela.</p>
                </div>
                <div class="pf-field">
                    <label for="store_category_id">Categoria da Loja</label>
                    <select name="store_category_id" id="store_category_id" class="adm-input adm-select">
                        <option value="">Nenhuma</option>
                        @foreach($storeCategories as $sc)
                            <option value="{{ $sc->id }}" {{ old('store_category_id', $product?->store_category_id) == $sc->id ? 'selected' : '' }}>
                                {{ $sc->name }}
                            </option>
                        @endforeach
                    </select>
                    @php
                        $selectedStoreCategoryId = (int) old('store_category_id', $product?->store_category_id ?? 0);
                        $selectedMappings = $selectedStoreCategoryId > 0
                            ? ($storeCategoryMappings[$selectedStoreCategoryId] ?? [])
                            : [];
                    @endphp
                    <div id="store-category-mapping-box" style="margin-top:8px;padding:8px 10px;background:var(--adm-gray-50);border-radius:6px;border:1px solid var(--adm-gray-100);min-height:36px">
                        <div style="font-size:11px;font-weight:600;color:var(--adm-gray-600);text-transform:uppercase;letter-spacing:.4px;margin-bottom:4px">Categorias Litoral vinculadas</div>
                        <div id="store-category-mapping-list" style="display:flex;flex-wrap:wrap;gap:4px;align-items:center">
                            @if(!empty($selectedMappings))
                                @foreach($selectedMappings as $m)
                                    <span class="adm-badge adm-badge-blue" style="font-size:11px">{{ $m }}</span>
                                @endforeach
                            @else
                                <span style="font-size:12px;color:var(--adm-gray-300);font-style:italic">Nenhum mapeamento para esta categoria.</span>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="pf-field">
                    <label for="supplier_id">Fornecedor</label>
                    <select name="supplier_id" id="supplier_id" class="adm-input adm-select">
                        <option value="">Nenhum</option>
                        @foreach($suppliers as $sup)
                            <option value="{{ $sup->id }}" {{ old('supplier_id', $product?->supplier_id) == $sup->id ? 'selected' : '' }}>
                                {{ $sup->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="pf-field">
                <label for="description">Descrição</label>
                <textarea name="description" id="description" class="adm-input" rows="4" placeholder="Descrição do produto...">{{ old('description', $product?->description) }}</textarea>
            </div>
            <div class="pf-field" style="margin-top:12px">
                <label class="pf-switch">
                    <input type="hidden" name="active" value="0">
                    <input type="checkbox" name="active" value="1"
                           {{ old('active', $product?->active ?? true) ? 'checked' : '' }}>
                    <span class="pf-switch-slider"></span>
                    <span class="pf-switch-label">Produto ativo</span>
                </label>
            </div>
        </div>
    </div>

    {{-- ── Section 2: Prices ── --}}
    <div class="adm-card mb-16">
        <div class="adm-card-header">Preços Base</div>
        <div class="adm-card-body">
            @php $lp = $product?->latestPrice; @endphp
            <div class="pf-grid-3">
                <div class="pf-field">
                    <label for="price_pix">Preço PIX (R$)</label>
                    <input type="text" name="price_pix" id="price_pix" class="adm-input pf-money"
                           value="{{ old('price_pix', $lp ? number_format((float)$lp->price_pix, 2, ',', '.') : '') }}"
                           inputmode="decimal" placeholder="0,00">
                </div>
                <div class="pf-field">
                    <label for="price_card">Preço Cartão (R$)</label>
                    <input type="text" name="price_card" id="price_card" class="adm-input pf-money"
                           value="{{ old('price_card', $lp ? number_format((float)$lp->price_card, 2, ',', '.') : '') }}"
                           inputmode="decimal" placeholder="0,00">
                </div>
                <div class="pf-field">
                    <label for="price_full">Preço Cheio (R$)</label>
                    <input type="text" name="price_full" id="price_full" class="adm-input pf-money"
                           value="{{ old('price_full', $lp ? number_format((float)$lp->price_full, 2, ',', '.') : '') }}"
                           inputmode="decimal" placeholder="0,00">
                </div>
            </div>
            <p class="text-xs text-muted" style="margin-top:8px">Preços base são usados quando variações não possuem preço próprio.</p>
        </div>
    </div>

    <button type="submit" class="adm-btn adm-btn-primary" style="padding:10px 32px;font-size:14px">
        {{ $product ? 'Salvar Alterações' : 'Criar Produto' }}
    </button>
</form>

@if($product)
    {{-- ═══ IMAGES SECTION ═══ --}}
    <div class="adm-card mb-16" style="margin-top:24px" id="images-section">
        <div class="adm-card-header">
            Imagens
            <span class="text-sm text-muted" id="images-count">{{ $product->productImages->count() }} imagem(ns)</span>
        </div>
        <div class="adm-card-body">
            {{-- Upload area --}}
            <div class="pf-dropzone" id="dropzone">
                <svg width="40" height="40" viewBox="0 0 24 24" fill="var(--adm-gray-300)"><path d="M19.35 10.04C18.67 6.59 15.64 4 12 4 9.11 4 6.6 5.64 5.35 8.04 2.34 8.36 0 10.91 0 14c0 3.31 2.69 6 6 6h13c2.76 0 5-2.24 5-5 0-2.64-2.05-4.78-4.65-4.96zM14 13v4h-4v-4H7l5-5 5 5h-3z"/></svg>
                <p>Arraste imagens aqui ou <strong>clique para selecionar</strong></p>
                <p class="text-xs text-muted">JPG, PNG, WebP — Máx 5MB cada, até 20 imagens</p>
                <input type="file" id="file-input" multiple accept="image/jpeg,image/png,image/webp" style="display:none">
            </div>

            {{-- Image grid --}}
            <div class="pf-images-grid" id="images-grid">
                @foreach($product->productImages as $img)
                    <div class="pf-img-card" data-id="{{ $img->id }}">
                        <div class="pf-img-thumb">
                            <img src="{{ $img->url }}" alt="{{ $img->alt }}">
                        </div>
                        <div class="pf-img-actions">
                            @if($img->is_cover)
                                <span class="adm-badge adm-badge-blue" style="font-size:10px">Capa</span>
                            @endif
                            <button type="button" class="pf-img-delete" onclick="deleteImage({{ $img->id }})" title="Remover">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/></svg>
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
            <p class="text-xs text-muted" style="margin-top:8px">Arraste os cards para reordenar. A primeira imagem é a capa.</p>
        </div>
    </div>

    {{-- ═══ VARIATIONS SECTION ═══ --}}
    <div class="adm-card mb-16" id="variations-section">
        <div class="adm-card-header">
            Variações
            <button type="button" class="adm-btn adm-btn-primary" style="padding:5px 12px;font-size:12px" onclick="openVariationModal()">
                + Adicionar
            </button>
        </div>
        <div class="adm-card-body" style="padding:0;overflow-x:auto">
            <table class="adm-table" id="variations-table">
                <thead>
                    <tr>
                        <th>Nome</th>
                        <th style="width:100px">SKU</th>
                        <th style="width:100px">Preço PIX</th>
                        <th style="width:100px">Preço Cheio</th>
                        <th style="width:80px">Estoque</th>
                        <th style="width:70px">Status</th>
                        <th style="width:100px">Ações</th>
                    </tr>
                </thead>
                <tbody id="variations-body">
                    @foreach($product->productVariations as $var)
                        <tr data-var-id="{{ $var->id }}">
                            <td>
                                <strong>{{ $var->name }}</strong>
                                @if($var->attributes)
                                    <div class="text-xs text-muted">
                                        @foreach($var->attributes as $k => $v)
                                            {{ ucfirst($k) }}: {{ $v }}{{ !$loop->last ? ' · ' : '' }}
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td class="text-sm" style="font-family:monospace">{{ $var->sku ?? '—' }}</td>
                            <td>{{ $var->price_pix ? 'R$ '.number_format((float)$var->price_pix, 2, ',', '.') : '—' }}</td>
                            <td>{{ $var->price_full ? 'R$ '.number_format((float)$var->price_full, 2, ',', '.') : '—' }}</td>
                            <td>{{ $var->stock_quantity ?? '—' }}</td>
                            <td>
                                <span class="adm-badge {{ $var->active ? 'adm-badge-green' : 'adm-badge-red' }}">
                                    {{ $var->active ? 'Ativo' : 'Inativo' }}
                                </span>
                            </td>
                            <td>
                                <div class="d-flex gap-8">
                                    <button type="button" class="pf-icon-btn" onclick='editVariation(@json($var))' title="Editar">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25zM20.71 7.04c.39-.39.39-1.02 0-1.41l-2.34-2.34c-.39-.39-1.02-.39-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83z"/></svg>
                                    </button>
                                    <button type="button" class="pf-icon-btn pf-icon-btn-danger" onclick="deleteVariation({{ $var->id }})" title="Remover">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/></svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @if($product->productVariations->isEmpty())
                <div id="no-variations" style="text-align:center;padding:32px;color:var(--adm-gray-600);font-size:13px">
                    Nenhuma variação cadastrada.
                </div>
            @endif
        </div>
    </div>

    {{-- ═══ DANGER ZONE ═══ --}}
    <div class="adm-card" style="border:1px solid rgba(229,57,53,.2)">
        <div class="adm-card-header" style="color:var(--adm-red)">Zona de Perigo</div>
        <div class="adm-card-body d-flex gap-12" style="align-items:center;flex-wrap:wrap">
            <form method="POST" action="{{ route('admin.products.destroy', $product) }}"
                  onsubmit="return confirm('Tem certeza que deseja excluir este produto? Esta ação é irreversível.')">
                @csrf @method('DELETE')
                <button type="submit" class="adm-btn" style="background:var(--adm-red);color:#fff">
                    Excluir Produto
                </button>
            </form>
        </div>
    </div>

    {{-- ═══ VARIATION MODAL ═══ --}}
    <div id="var-modal" class="pm-overlay" style="display:none">
        <div class="pm-box" style="max-width:560px">
            <div class="pm-header">
                <h3 id="var-modal-title">Nova Variação</h3>
                <button type="button" class="pm-close" onclick="closeVarModal()">&times;</button>
            </div>
            <form id="var-form" class="pm-body">
                <input type="hidden" id="var-id">
                <div class="pf-grid-2">
                    <div class="pf-field">
                        <label>Nome *</label>
                        <input type="text" id="var-name" class="adm-input" required placeholder="Ex: P - Preto">
                    </div>
                    <div class="pf-field">
                        <label>SKU</label>
                        <input type="text" id="var-sku" class="adm-input" placeholder="Código único">
                    </div>
                </div>
                <div class="pf-grid-2" style="margin-top:12px">
                    <div class="pf-field">
                        <label>Preço PIX (R$)</label>
                        <input type="text" id="var-price-pix" class="adm-input pf-money" inputmode="decimal" placeholder="Herda base">
                    </div>
                    <div class="pf-field">
                        <label>Preço Cheio (R$)</label>
                        <input type="text" id="var-price-full" class="adm-input pf-money" inputmode="decimal" placeholder="Herda base">
                    </div>
                </div>
                <div class="pf-grid-2" style="margin-top:12px">
                    <div class="pf-field">
                        <label>Preço Cartão (R$)</label>
                        <input type="text" id="var-price-card" class="adm-input pf-money" inputmode="decimal" placeholder="Herda base">
                    </div>
                    <div class="pf-field">
                        <label>Preço Boleto (R$)</label>
                        <input type="text" id="var-price-boleto" class="adm-input pf-money" inputmode="decimal" placeholder="Herda base">
                    </div>
                </div>
                <div class="pf-grid-3" style="margin-top:12px">
                    <div class="pf-field">
                        <label>Estoque</label>
                        <input type="number" id="var-stock" class="adm-input" min="0" placeholder="0">
                    </div>
                    <div class="pf-field">
                        <label>Peso (g)</label>
                        <input type="number" id="var-weight" class="adm-input" min="0" placeholder="0">
                    </div>
                    <div class="pf-field">
                        <label>URL da Imagem</label>
                        <input type="url" id="var-image" class="adm-input" placeholder="https://...">
                    </div>
                </div>
                <div class="pf-field" style="margin-top:12px">
                    <label class="pf-switch">
                        <input type="checkbox" id="var-active" checked>
                        <span class="pf-switch-slider"></span>
                        <span class="pf-switch-label">Variação ativa</span>
                    </label>
                </div>
                <div id="var-error" style="display:none;color:var(--adm-red);font-size:13px;padding:8px 0"></div>
                <div class="pm-actions">
                    <button type="button" class="adm-btn adm-btn-light" onclick="closeVarModal()">Cancelar</button>
                    <button type="submit" class="adm-btn adm-btn-primary" id="var-save-btn">Salvar</button>
                </div>
            </form>
        </div>
    </div>
@endif

<style>
.pf-top-bar{display:flex;justify-content:space-between;align-items:center;margin-bottom:20px}
.pf-grid-2{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.pf-grid-3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px}
.pf-field{margin-bottom:12px}
.pf-field label{display:block;font-size:13px;font-weight:500;color:var(--adm-gray-700);margin-bottom:4px}
.pf-field textarea{resize:vertical}
.pf-error{display:block;color:var(--adm-red);font-size:12px;margin-top:3px}

/* Toggle switch */
.pf-switch{display:inline-flex;align-items:center;gap:10px;cursor:pointer;user-select:none}
.pf-switch input{position:absolute;opacity:0;width:0;height:0}
.pf-switch-slider{width:36px;height:20px;background:var(--adm-gray-200);border-radius:10px;position:relative;transition:background .2s}
.pf-switch-slider::after{content:'';position:absolute;width:16px;height:16px;border-radius:50%;background:#fff;top:2px;left:2px;transition:transform .2s}
.pf-switch input:checked+.pf-switch-slider{background:var(--adm-primary)}
.pf-switch input:checked+.pf-switch-slider::after{transform:translateX(16px)}
.pf-switch-label{font-size:13px;color:var(--adm-gray-700)}

/* Dropzone */
.pf-dropzone{border:2px dashed var(--adm-gray-200);border-radius:var(--adm-radius);padding:32px;text-align:center;cursor:pointer;transition:border-color .2s,background .2s;margin-bottom:16px}
.pf-dropzone:hover,.pf-dropzone.dragover{border-color:var(--adm-primary);background:rgba(52,131,250,.03)}
.pf-dropzone p{margin:8px 0 0;font-size:13px;color:var(--adm-gray-600)}

/* Image grid */
.pf-images-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(120px,1fr));gap:12px}
.pf-img-card{border:1px solid var(--adm-gray-100);border-radius:8px;overflow:hidden;position:relative;cursor:grab;transition:box-shadow .15s}
.pf-img-card:hover{box-shadow:0 2px 8px rgba(0,0,0,.1)}
.pf-img-card.dragging{opacity:.5}
.pf-img-thumb{width:100%;aspect-ratio:1;background:var(--adm-gray-50);display:flex;align-items:center;justify-content:center;overflow:hidden}
.pf-img-thumb img{width:100%;height:100%;object-fit:contain;padding:4px}
.pf-img-actions{display:flex;justify-content:space-between;align-items:center;padding:6px 8px;background:#fff}
.pf-img-delete{background:none;border:none;cursor:pointer;color:var(--adm-red);padding:4px;border-radius:4px;transition:background .15s}
.pf-img-delete:hover{background:rgba(229,57,53,.1)}

/* Variation icon buttons */
.pf-icon-btn{background:none;border:1px solid var(--adm-gray-200);border-radius:6px;padding:6px;cursor:pointer;color:var(--adm-gray-700);transition:all .15s;display:inline-flex}
.pf-icon-btn:hover{border-color:var(--adm-primary);color:var(--adm-primary);background:rgba(52,131,250,.05)}
.pf-icon-btn-danger:hover{border-color:var(--adm-red);color:var(--adm-red);background:rgba(229,57,53,.05)}

/* Modal reuse */
.pm-overlay{position:fixed;inset:0;background:rgba(0,0,0,.4);display:flex;align-items:center;justify-content:center;z-index:200;padding:16px}
.pm-box{background:#fff;border-radius:12px;width:100%;max-width:400px;box-shadow:0 8px 32px rgba(0,0,0,.15)}
.pm-header{display:flex;justify-content:space-between;align-items:center;padding:16px 20px;border-bottom:1px solid var(--adm-gray-100)}
.pm-header h3{font-size:16px;font-weight:600;margin:0}
.pm-close{background:none;border:none;font-size:24px;cursor:pointer;color:var(--adm-gray-600);line-height:1}
.pm-body{padding:20px}
.pm-actions{display:flex;gap:8px;justify-content:flex-end;margin-top:16px}

@media(max-width:768px){
    .pf-grid-2,.pf-grid-3{grid-template-columns:1fr}
    .pf-images-grid{grid-template-columns:repeat(auto-fill,minmax(90px,1fr))}
}
</style>

@push('scripts')
<script>
(function () {
    const mappings = @json($storeCategoryMappings ?? []);
    const select = document.getElementById('store_category_id');
    const output = document.getElementById('store-category-mapping-list');

    if (!select || !output) return;

    function renderMappings() {
        const selectedId = select.value;
        const names = (mappings[selectedId] || []).filter((v, i, a) => a.indexOf(v) === i); // dedupe
        output.innerHTML = names.length
            ? names.map(n => `<span class="adm-badge adm-badge-blue" style="font-size:11px">${n}</span>`).join('')
            : '<span style="font-size:12px;color:var(--adm-gray-300);font-style:italic">Nenhum mapeamento para esta categoria.</span>';
    }

    select.addEventListener('change', renderMappings);
    renderMappings();
})();
</script>
@endpush

@if($product)
@push('scripts')
<script>
const PRODUCT_ID = {{ $product->id }};
const CSRF = '{{ csrf_token() }}';

// ── Money mask ──
document.querySelectorAll('.pf-money').forEach(el => {
    el.addEventListener('blur', function() {
        let v = this.value.replace(/[^\d,\.]/g, '').replace(',', '.');
        if (v && !isNaN(parseFloat(v))) {
            this.value = parseFloat(v).toFixed(2).replace('.', ',');
        }
    });
});

function parseBrl(str) {
    if (!str) return null;
    return parseFloat(str.replace(/\./g, '').replace(',', '.')) || null;
}

// ── Image Upload ──
const dropzone = document.getElementById('dropzone');
const fileInput = document.getElementById('file-input');
const imagesGrid = document.getElementById('images-grid');

dropzone.addEventListener('click', () => fileInput.click());
dropzone.addEventListener('dragover', e => { e.preventDefault(); dropzone.classList.add('dragover'); });
dropzone.addEventListener('dragleave', () => dropzone.classList.remove('dragover'));
dropzone.addEventListener('drop', e => {
    e.preventDefault();
    dropzone.classList.remove('dragover');
    if (e.dataTransfer.files.length) uploadFiles(e.dataTransfer.files);
});
fileInput.addEventListener('change', () => { if (fileInput.files.length) uploadFiles(fileInput.files); });

async function uploadFiles(files) {
    const fd = new FormData();
    for (const f of files) fd.append('images[]', f);

    try {
        const resp = await fetch(`/admin/produtos/${PRODUCT_ID}/imagens`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
            body: fd,
        });
        const data = await resp.json();
        if (!resp.ok) { alert(data.message || 'Erro no upload'); return; }

        data.images.forEach(img => {
            const card = document.createElement('div');
            card.className = 'pf-img-card';
            card.dataset.id = img.id;
            card.innerHTML = `
                <div class="pf-img-thumb"><img src="${img.url}" alt=""></div>
                <div class="pf-img-actions">
                    ${img.is_cover ? '<span class="adm-badge adm-badge-blue" style="font-size:10px">Capa</span>' : '<span></span>'}
                    <button type="button" class="pf-img-delete" onclick="deleteImage(${img.id})" title="Remover">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/></svg>
                    </button>
                </div>`;
            imagesGrid.appendChild(card);
            initDragForCard(card);
        });
        updateImageCount();
    } catch (err) {
        alert('Falha no upload: ' + err.message);
    }
    fileInput.value = '';
}

async function deleteImage(id) {
    if (!confirm('Remover esta imagem?')) return;
    try {
        const resp = await fetch(`/admin/produtos/${PRODUCT_ID}/imagens/${id}`, {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
        });
        if (resp.ok) {
            document.querySelector(`.pf-img-card[data-id="${id}"]`)?.remove();
            updateImageCount();
        }
    } catch (err) { alert('Erro ao remover imagem'); }
}

function updateImageCount() {
    const count = imagesGrid.querySelectorAll('.pf-img-card').length;
    document.getElementById('images-count').textContent = count + ' imagem(ns)';
}

// ── Image Drag & Drop reorder ──
let dragSrc = null;
function initDragForCard(card) {
    card.setAttribute('draggable', true);
    card.addEventListener('dragstart', function(e) {
        dragSrc = this;
        this.classList.add('dragging');
        e.dataTransfer.effectAllowed = 'move';
    });
    card.addEventListener('dragover', function(e) { e.preventDefault(); e.dataTransfer.dropEffect = 'move'; });
    card.addEventListener('drop', function(e) {
        e.preventDefault();
        if (dragSrc !== this) {
            const parent = this.parentNode;
            const srcIdx = [...parent.children].indexOf(dragSrc);
            const tgtIdx = [...parent.children].indexOf(this);
            if (srcIdx < tgtIdx) { parent.insertBefore(dragSrc, this.nextSibling); }
            else { parent.insertBefore(dragSrc, this); }
            saveImageOrder();
        }
    });
    card.addEventListener('dragend', function() { this.classList.remove('dragging'); });
}
document.querySelectorAll('.pf-img-card').forEach(initDragForCard);

async function saveImageOrder() {
    const order = [...imagesGrid.querySelectorAll('.pf-img-card')].map(c => parseInt(c.dataset.id));
    try {
        await fetch(`/admin/produtos/${PRODUCT_ID}/imagens/reorder`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
            body: JSON.stringify({ order }),
        });
        // Update cover badge
        imagesGrid.querySelectorAll('.adm-badge-blue').forEach(b => b.remove());
        const first = imagesGrid.querySelector('.pf-img-card .pf-img-actions');
        if (first) {
            const badge = document.createElement('span');
            badge.className = 'adm-badge adm-badge-blue';
            badge.style.fontSize = '10px';
            badge.textContent = 'Capa';
            first.prepend(badge);
        }
    } catch (err) { console.error('Reorder failed', err); }
}

// ── Variations ──
const varModal = document.getElementById('var-modal');

function openVariationModal(data) {
    const isEdit = !!data;
    document.getElementById('var-modal-title').textContent = isEdit ? 'Editar Variação' : 'Nova Variação';
    document.getElementById('var-id').value = isEdit ? data.id : '';
    document.getElementById('var-name').value = isEdit ? data.name : '';
    document.getElementById('var-sku').value = isEdit && data.sku ? data.sku : '';
    document.getElementById('var-price-pix').value = isEdit && data.price_pix ? parseFloat(data.price_pix).toFixed(2).replace('.', ',') : '';
    document.getElementById('var-price-full').value = isEdit && data.price_full ? parseFloat(data.price_full).toFixed(2).replace('.', ',') : '';
    document.getElementById('var-price-card').value = isEdit && data.price_card ? parseFloat(data.price_card).toFixed(2).replace('.', ',') : '';
    document.getElementById('var-price-boleto').value = isEdit && data.price_boleto ? parseFloat(data.price_boleto).toFixed(2).replace('.', ',') : '';
    document.getElementById('var-stock').value = isEdit && data.stock_quantity != null ? data.stock_quantity : '';
    document.getElementById('var-weight').value = isEdit && data.weight_grams ? data.weight_grams : '';
    document.getElementById('var-image').value = isEdit && data.image_url ? data.image_url : '';
    document.getElementById('var-active').checked = isEdit ? !!data.active : true;
    document.getElementById('var-error').style.display = 'none';
    varModal.style.display = 'flex';
}

function editVariation(data) { openVariationModal(data); }

function closeVarModal() { varModal.style.display = 'none'; }
varModal.addEventListener('click', e => { if (e.target === varModal) closeVarModal(); });

document.getElementById('var-form').addEventListener('submit', async function(e) {
    e.preventDefault();
    const varId = document.getElementById('var-id').value;
    const isEdit = !!varId;
    const errorEl = document.getElementById('var-error');
    const saveBtn = document.getElementById('var-save-btn');

    const payload = {
        name: document.getElementById('var-name').value,
        sku: document.getElementById('var-sku').value || null,
        price_pix: parseBrl(document.getElementById('var-price-pix').value),
        price_full: parseBrl(document.getElementById('var-price-full').value),
        price_card: parseBrl(document.getElementById('var-price-card').value),
        price_boleto: parseBrl(document.getElementById('var-price-boleto').value),
        stock_quantity: parseInt(document.getElementById('var-stock').value) || 0,
        stock_available: true,
        weight_grams: parseInt(document.getElementById('var-weight').value) || null,
        image_url: document.getElementById('var-image').value || null,
        active: document.getElementById('var-active').checked,
    };

    if (!payload.name) {
        errorEl.textContent = 'Nome é obrigatório.';
        errorEl.style.display = 'block';
        return;
    }

    saveBtn.disabled = true;
    saveBtn.textContent = 'Salvando...';

    try {
        const url = isEdit
            ? `/admin/produtos/${PRODUCT_ID}/variacoes/${varId}`
            : `/admin/produtos/${PRODUCT_ID}/variacoes`;
        const resp = await fetch(url, {
            method: isEdit ? 'PUT' : 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
            body: JSON.stringify(payload),
        });
        const data = await resp.json();
        if (!resp.ok) {
            errorEl.textContent = data.message || Object.values(data.errors || {}).flat().join(', ') || 'Erro ao salvar.';
            errorEl.style.display = 'block';
            return;
        }

        const v = data.variation;
        const noVarEl = document.getElementById('no-variations');
        if (noVarEl) noVarEl.remove();

        if (isEdit) {
            const row = document.querySelector(`tr[data-var-id="${v.id}"]`);
            if (row) row.outerHTML = variationRow(v);
        } else {
            document.getElementById('variations-body').insertAdjacentHTML('beforeend', variationRow(v));
        }
        closeVarModal();
    } catch (err) {
        errorEl.textContent = 'Falha na conexão.';
        errorEl.style.display = 'block';
    } finally {
        saveBtn.disabled = false;
        saveBtn.textContent = 'Salvar';
    }
});

function variationRow(v) {
    const attrs = v.attributes ? Object.entries(v.attributes).map(([k,val]) => `${k.charAt(0).toUpperCase()+k.slice(1)}: ${val}`).join(' · ') : '';
    return `<tr data-var-id="${v.id}">
        <td><strong>${esc(v.name)}</strong>${attrs ? `<div class="text-xs text-muted">${esc(attrs)}</div>` : ''}</td>
        <td class="text-sm" style="font-family:monospace">${v.sku || '—'}</td>
        <td>${v.price_pix ? 'R$ '+parseFloat(v.price_pix).toFixed(2).replace('.',',') : '—'}</td>
        <td>${v.price_full ? 'R$ '+parseFloat(v.price_full).toFixed(2).replace('.',',') : '—'}</td>
        <td>${v.stock_quantity != null ? v.stock_quantity : '—'}</td>
        <td><span class="adm-badge ${v.active ? 'adm-badge-green' : 'adm-badge-red'}">${v.active ? 'Ativo' : 'Inativo'}</span></td>
        <td><div class="d-flex gap-8">
            <button type="button" class="pf-icon-btn" onclick='editVariation(${JSON.stringify(v)})' title="Editar">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25zM20.71 7.04c.39-.39.39-1.02 0-1.41l-2.34-2.34c-.39-.39-1.02-.39-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83z"/></svg>
            </button>
            <button type="button" class="pf-icon-btn pf-icon-btn-danger" onclick="deleteVariation(${v.id})" title="Remover">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/></svg>
            </button>
        </div></td></tr>`;
}

function esc(str) {
    const d = document.createElement('div');
    d.textContent = str;
    return d.innerHTML;
}

async function deleteVariation(id) {
    if (!confirm('Remover esta variação?')) return;
    try {
        const resp = await fetch(`/admin/produtos/${PRODUCT_ID}/variacoes/${id}`, {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
        });
        if (resp.ok) {
            document.querySelector(`tr[data-var-id="${id}"]`)?.remove();
        }
    } catch (err) { alert('Erro ao remover variação'); }
}
</script>
@endpush
@endif
@endsection
