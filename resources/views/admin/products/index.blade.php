@extends('layouts.admin')

@section('title', 'Produtos — Admin Multiloja')
@section('page-title', 'Produtos')

@section('content')
    {{-- TOP BAR --}}
    <div class="d-flex" style="justify-content:space-between;align-items:center;margin-bottom:16px;flex-wrap:wrap;gap:12px">
        <div style="font-size:13px;color:var(--adm-gray-600)">
            <strong>{{ $products->total() }}</strong> produto{{ $products->total() !== 1 ? 's' : '' }}
        </div>
        <a href="{{ route('admin.products.create') }}" class="adm-btn adm-btn-primary">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z"/></svg>
            Novo Produto
        </a>
    </div>

    {{-- FILTERS --}}
    <form method="GET" action="{{ route('admin.products.index') }}" class="adm-card mb-16">
        <div class="adm-card-body" style="display:flex;gap:12px;align-items:center;flex-wrap:wrap">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Buscar por nome, código ou marca..." class="adm-input" style="flex:1;min-width:200px">
            <select name="category" class="adm-input adm-select" style="width:auto;min-width:160px">
                <option value="">Todas categorias</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" {{ request('category') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                @endforeach
            </select>
            <select name="status" class="adm-input adm-select" style="width:auto;min-width:120px">
                <option value="">Todo status</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Ativos</option>
                <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inativos</option>
            </select>
            <select name="stock" class="adm-input adm-select" style="width:auto;min-width:120px">
                <option value="">Todo estoque</option>
                <option value="in_stock" {{ request('stock') === 'in_stock' ? 'selected' : '' }}>Em estoque</option>
                <option value="out_of_stock" {{ request('stock') === 'out_of_stock' ? 'selected' : '' }}>Esgotado</option>
            </select>
            <select name="source" class="adm-input adm-select" style="width:auto;min-width:120px">
                <option value="">Toda fonte</option>
                <option value="manual" {{ request('source') === 'manual' ? 'selected' : '' }}>Manual</option>
                <option value="sync" {{ request('source') === 'sync' ? 'selected' : '' }}>Scraping</option>
            </select>
            <button type="submit" class="adm-btn adm-btn-primary">Filtrar</button>
            @if(request()->hasAny(['search', 'category', 'status', 'stock', 'source']))
                <a href="{{ route('admin.products.index') }}" class="adm-btn adm-btn-light">Limpar</a>
            @endif
        </div>
    </form>

    {{-- TABLE --}}
    <div class="adm-card">
        <div class="adm-card-body" style="padding:0;overflow-x:auto">
            <table class="adm-table prod-table">
                <thead>
                    <tr>
                        <th style="width:52px"></th>
                        <th>Produto</th>
                        <th style="width:100px">Código</th>
                        <th style="width:130px">Categoria</th>
                        <th style="width:100px">Preço PIX</th>
                        <th style="width:100px">Preço Cheio</th>
                        <th style="width:80px">Variações</th>
                        <th style="width:80px">Estoque</th>
                        <th style="width:70px">Status</th>
                        <th style="width:70px">Fonte</th>
                        <th style="width:80px">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($products as $product)
                        @php
                            $p = $product->latestPrice;
                            $inv = $product->latestInventory;
                            $img = $product->coverImage?->url ?? ($product->coverImageUrl());
                        @endphp
                        <tr data-id="{{ $product->id }}">
                            <td>
                                <div class="prod-thumb">
                                    @if($img)
                                        <img src="{{ $img }}" alt="" loading="lazy">
                                    @else
                                        <svg width="20" height="20" viewBox="0 0 24 24" fill="var(--adm-gray-200)"><path d="M21 19V5c0-1.1-.9-2-2-2H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2zM8.5 13.5l2.5 3.01L14.5 12l4.5 6H5l3.5-4.5z"/></svg>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <a href="{{ route('admin.products.edit', $product) }}" class="prod-name-link">{{ $product->name }}</a>
                                @if($product->brand)
                                    <div class="prod-brand">{{ $product->brand }}</div>
                                @endif
                            </td>
                            <td class="text-sm" style="font-family:monospace">{{ $product->supplier_code ?? '—' }}</td>
                            <td class="text-sm">{{ $product->category->name ?? '—' }}</td>
                            <td>
                                <span class="editable-price" data-field="price_pix" data-product="{{ $product->id }}">
                                    {{ $p ? 'R$ '.number_format((float) $p->price_pix, 2, ',', '.') : '—' }}
                                </span>
                            </td>
                            <td>
                                <span class="editable-price" data-field="price_full" data-product="{{ $product->id }}">
                                    {{ $p ? 'R$ '.number_format((float) $p->price_full, 2, ',', '.') : '—' }}
                                </span>
                            </td>
                            <td class="text-sm" style="text-align:center">
                                {{ $product->product_variations_count }}
                            </td>
                            <td>
                                @if($inv && $inv->available)
                                    <span class="adm-badge adm-badge-green">Sim</span>
                                @elseif($inv)
                                    <span class="adm-badge adm-badge-red">Não</span>
                                @else
                                    <span class="adm-badge adm-badge-gray">N/D</span>
                                @endif
                            </td>
                            <td>
                                <button type="button" class="prod-toggle-btn {{ $product->active ? 'active' : '' }}"
                                        onclick="toggleActive({{ $product->id }}, this)"
                                        title="{{ $product->active ? 'Desativar' : 'Ativar' }}">
                                    <span class="prod-toggle-dot"></span>
                                </button>
                            </td>
                            <td>
                                @if($product->managed_manually)
                                    <span class="adm-badge adm-badge-blue">Manual</span>
                                @else
                                    <span class="adm-badge adm-badge-gray">Sync</span>
                                @endif
                            </td>
                            <td>
                                <a href="{{ route('admin.products.edit', $product) }}" class="pf-icon-btn" title="Editar">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25zM20.71 7.04c.39-.39.39-1.02 0-1.41l-2.34-2.34c-.39-.39-1.02-.39-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83z"/></svg>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" style="text-align:center;padding:40px;color:var(--adm-gray-600)">
                                Nenhum produto encontrado.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- PAGINATION --}}
    @if($products->hasPages())
        <div style="padding:20px 0;display:flex;justify-content:center">
            {{ $products->links('pagination::simple-default') }}
        </div>
    @endif

    {{-- INLINE PRICE EDIT MODAL --}}
    <div id="price-modal" class="pm-overlay" style="display:none">
        <div class="pm-box">
            <div class="pm-header">
                <h3>Editar preços</h3>
                <button type="button" class="pm-close" onclick="closePriceModal()">&times;</button>
            </div>
            <form id="price-form" class="pm-body">
                <input type="hidden" id="pm-product-id">
                <div class="pm-field">
                    <label>Preço PIX</label>
                    <input type="text" id="pm-price-pix" class="adm-input" inputmode="decimal" placeholder="0,00">
                </div>
                <div class="pm-field">
                    <label>Preço Cartão</label>
                    <input type="text" id="pm-price-card" class="adm-input" inputmode="decimal" placeholder="0,00">
                </div>
                <div class="pm-field">
                    <label>Preço Cheio</label>
                    <input type="text" id="pm-price-full" class="adm-input" inputmode="decimal" placeholder="0,00">
                </div>
                <div id="pm-error" style="display:none;color:var(--adm-red);font-size:13px;padding:8px 0"></div>
                <div class="pm-actions">
                    <button type="button" class="adm-btn adm-btn-light" onclick="closePriceModal()">Cancelar</button>
                    <button type="submit" class="adm-btn adm-btn-primary" id="pm-save-btn">Salvar</button>
                </div>
            </form>
        </div>
    </div>

    <style>
    .prod-table td{vertical-align:middle}
    .prod-thumb{width:40px;height:40px;border-radius:6px;background:var(--adm-gray-50);overflow:hidden;display:flex;align-items:center;justify-content:center}
    .prod-thumb img{width:100%;height:100%;object-fit:contain;padding:2px}
    .prod-name-link{font-weight:500;font-size:13px;max-width:260px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;display:block;color:var(--adm-gray-800)}
    .prod-name-link:hover{color:var(--adm-primary)}
    .prod-brand{font-size:11px;color:var(--adm-gray-600);margin-top:1px}
    .editable-price{cursor:pointer;padding:3px 6px;border-radius:4px;transition:background .15s;font-size:13px;font-weight:500;display:inline-block}
    .editable-price:hover{background:rgba(52,131,250,.08);color:var(--adm-primary)}

    /* Toggle button */
    .prod-toggle-btn{width:36px;height:20px;border-radius:10px;border:none;background:var(--adm-gray-200);position:relative;cursor:pointer;transition:background .2s;padding:0}
    .prod-toggle-btn.active{background:var(--adm-green)}
    .prod-toggle-dot{width:16px;height:16px;border-radius:50%;background:#fff;position:absolute;top:2px;left:2px;transition:transform .2s}
    .prod-toggle-btn.active .prod-toggle-dot{transform:translateX(16px)}

    /* Icon button */
    .pf-icon-btn{background:none;border:1px solid var(--adm-gray-200);border-radius:6px;padding:6px;cursor:pointer;color:var(--adm-gray-700);transition:all .15s;display:inline-flex}
    .pf-icon-btn:hover{border-color:var(--adm-primary);color:var(--adm-primary);background:rgba(52,131,250,.05)}

    /* Modal */
    .pm-overlay{position:fixed;inset:0;background:rgba(0,0,0,.4);display:flex;align-items:center;justify-content:center;z-index:200;padding:16px}
    .pm-box{background:#fff;border-radius:12px;width:100%;max-width:400px;box-shadow:0 8px 32px rgba(0,0,0,.15)}
    .pm-header{display:flex;justify-content:space-between;align-items:center;padding:16px 20px;border-bottom:1px solid var(--adm-gray-100)}
    .pm-header h3{font-size:16px;font-weight:600;margin:0}
    .pm-close{background:none;border:none;font-size:24px;cursor:pointer;color:var(--adm-gray-600);line-height:1}
    .pm-body{padding:20px}
    .pm-field{margin-bottom:14px}
    .pm-field label{display:block;font-size:13px;font-weight:500;color:var(--adm-gray-700);margin-bottom:4px}
    .pm-actions{display:flex;gap:8px;justify-content:flex-end;margin-top:16px}
    </style>
@endsection

@push('scripts')
<script>
const csrfToken = '{{ csrf_token() }}';
const priceModal = document.getElementById('price-modal');

// ── Inline price edit ──
document.querySelectorAll('.editable-price').forEach(el => {
    el.addEventListener('click', function() {
        const productId = this.dataset.product;
        const row = this.closest('tr');
        const cells = row.querySelectorAll('.editable-price');
        const values = {};
        cells.forEach(c => { values[c.dataset.field] = c.textContent.trim().replace('R$ ', ''); });

        document.getElementById('pm-product-id').value = productId;
        document.getElementById('pm-price-pix').value = values.price_pix || '';
        document.getElementById('pm-price-card').value = values.price_card || '';
        document.getElementById('pm-price-full').value = values.price_full || '';
        document.getElementById('pm-error').style.display = 'none';
        priceModal.style.display = 'flex';
    });
});

function closePriceModal() { priceModal.style.display = 'none'; }
priceModal.addEventListener('click', e => { if (e.target === priceModal) closePriceModal(); });

function parseBrl(str) {
    return parseFloat(str.replace(/\./g, '').replace(',', '.')) || 0;
}

document.getElementById('price-form').addEventListener('submit', async function(e) {
    e.preventDefault();
    const productId = document.getElementById('pm-product-id').value;
    const priceFull = parseBrl(document.getElementById('pm-price-full').value);
    const pricePix = parseBrl(document.getElementById('pm-price-pix').value);
    const priceCard = parseBrl(document.getElementById('pm-price-card').value);
    const errorEl = document.getElementById('pm-error');
    const saveBtn = document.getElementById('pm-save-btn');

    if (priceFull <= 0) {
        errorEl.textContent = 'Preço cheio é obrigatório.';
        errorEl.style.display = 'block';
        return;
    }

    saveBtn.disabled = true;
    saveBtn.textContent = 'Salvando...';

    try {
        const resp = await fetch('/admin/produtos/' + productId, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
            body: JSON.stringify({
                price_full: priceFull,
                price_pix: pricePix || null,
                price_card: priceCard || null,
            }),
        });
        const data = await resp.json();
        if (!resp.ok) {
            errorEl.textContent = data.message || 'Erro ao salvar.';
            errorEl.style.display = 'block';
            return;
        }

        const row = document.querySelector('tr[data-id="' + productId + '"]');
        if (row) {
            const pixEl = row.querySelector('[data-field="price_pix"]');
            const fullEl = row.querySelector('[data-field="price_full"]');
            if (pixEl) pixEl.textContent = 'R$ ' + data.price_pix;
            if (fullEl) fullEl.textContent = 'R$ ' + data.price_full;
        }
        closePriceModal();
    } catch (err) {
        errorEl.textContent = 'Falha na conexão.';
        errorEl.style.display = 'block';
    } finally {
        saveBtn.disabled = false;
        saveBtn.textContent = 'Salvar';
    }
});

// ── Toggle active ──
async function toggleActive(productId, btn) {
    try {
        const resp = await fetch(`/admin/produtos/${productId}/toggle`, {
            method: 'PATCH',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
        });
        const data = await resp.json();
        if (data.success) {
            btn.classList.toggle('active', data.active);
            btn.title = data.active ? 'Desativar' : 'Ativar';
        }
    } catch (err) { console.error('Toggle failed', err); }
}
</script>
@endpush
