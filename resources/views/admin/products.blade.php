@extends('layouts.admin')

@section('title', 'Produtos — Admin Multiloja')
@section('page-title', 'Produtos')

@section('content')
    {{-- FILTERS --}}
    <form method="GET" action="{{ route('admin.products.index') }}" class="adm-card mb-16">
        <div class="adm-card-body" style="display:flex;gap:12px;align-items:center;flex-wrap:wrap">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Buscar por nome, código ou marca..." class="adm-input" style="flex:1;min-width:200px">
            <select name="category" class="adm-input adm-select" style="width:auto;min-width:180px">
                <option value="">Todas categorias</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" {{ request('category') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                @endforeach
            </select>
            <button type="submit" class="adm-btn adm-btn-primary">Filtrar</button>
            @if(request('search') || request('category'))
                <a href="{{ route('admin.products.index') }}" class="adm-btn adm-btn-light">Limpar</a>
            @endif
        </div>
    </form>

    {{-- STATS --}}
    <div class="d-flex gap-12 mb-16" style="flex-wrap:wrap">
        <div style="font-size:13px;color:var(--adm-gray-600)">
            <strong>{{ $products->total() }}</strong> produto{{ $products->total() !== 1 ? 's' : '' }} encontrado{{ $products->total() !== 1 ? 's' : '' }}
        </div>
    </div>

    {{-- TABLE --}}
    <div class="adm-card">
        <div class="adm-card-body" style="padding:0;overflow-x:auto">
            <table class="adm-table prod-table">
                <thead>
                    <tr>
                        <th style="width:60px"></th>
                        <th>Produto</th>
                        <th style="width:100px">Código</th>
                        <th style="width:130px">Categoria</th>
                        <th style="width:110px">Preço PIX</th>
                        <th style="width:110px">Preço Cartão</th>
                        <th style="width:110px">Preço Cheio</th>
                        <th style="width:90px">Estoque</th>
                        <th style="width:70px">Fonte</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($products as $product)
                        @php
                            $p = $product->latestPrice;
                            $inv = $product->latestInventory;
                            $img = is_array($product->images) && count($product->images) > 0 ? $product->images[0] : null;
                        @endphp
                        <tr data-id="{{ $product->id }}">
                            <td>
                                <div class="prod-thumb">
                                    @if($img)
                                        <img src="{{ $img }}" alt="">
                                    @else
                                        <svg width="20" height="20" viewBox="0 0 24 24" fill="var(--adm-gray-200)"><path d="M21 19V5c0-1.1-.9-2-2-2H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2zM8.5 13.5l2.5 3.01L14.5 12l4.5 6H5l3.5-4.5z"/></svg>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <div class="prod-name">{{ $product->name }}</div>
                                @if($product->brand)
                                    <div class="prod-brand">{{ $product->brand }}</div>
                                @endif
                            </td>
                            <td class="text-sm" style="font-family:monospace">{{ $product->supplier_code ?? '—' }}</td>
                            <td class="text-sm">{{ $product->category->name ?? '—' }}</td>
                            <td>
                                <span class="editable-price" data-field="price_pix" data-product="{{ $product->id }}">
                                    {{ $p ? number_format((float) $p->price_pix, 2, ',', '.') : '—' }}
                                </span>
                            </td>
                            <td>
                                <span class="editable-price" data-field="price_card" data-product="{{ $product->id }}">
                                    {{ $p ? number_format((float) $p->price_card, 2, ',', '.') : '—' }}
                                </span>
                            </td>
                            <td>
                                <span class="editable-price" data-field="price_full" data-product="{{ $product->id }}">
                                    {{ $p ? number_format((float) $p->price_full, 2, ',', '.') : '—' }}
                                </span>
                            </td>
                            <td>
                                @if($inv && $inv->available)
                                    <span class="adm-badge adm-badge-green">Em estoque</span>
                                @elseif($inv)
                                    <span class="adm-badge adm-badge-red">Esgotado</span>
                                @else
                                    <span class="adm-badge adm-badge-gray">N/D</span>
                                @endif
                            </td>
                            <td>
                                @if($p && $p->source === 'manual')
                                    <span class="adm-badge adm-badge-blue">Manual</span>
                                @elseif($p)
                                    <span class="adm-badge adm-badge-gray">Sync</span>
                                @else
                                    <span class="adm-badge adm-badge-gray">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" style="text-align:center;padding:40px;color:var(--adm-gray-600)">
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

    {{-- EDIT MODAL --}}
    <div id="price-modal" class="pm-overlay" style="display:none">
        <div class="pm-box">
            <div class="pm-header">
                <h3>Editar preços</h3>
                <button type="button" class="pm-close" onclick="closeModal()">&times;</button>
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
                    <button type="button" class="adm-btn adm-btn-light" onclick="closeModal()">Cancelar</button>
                    <button type="submit" class="adm-btn adm-btn-primary" id="pm-save-btn">Salvar</button>
                </div>
            </form>
        </div>
    </div>

    <style>
    .prod-table td{vertical-align:middle}
    .prod-thumb{width:44px;height:44px;border-radius:6px;background:var(--adm-gray-50);overflow:hidden;display:flex;align-items:center;justify-content:center}
    .prod-thumb img{width:100%;height:100%;object-fit:contain;padding:2px}
    .prod-name{font-weight:500;font-size:13px;max-width:280px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
    .prod-brand{font-size:11px;color:var(--adm-gray-600);margin-top:1px}
    .editable-price{cursor:pointer;padding:4px 8px;border-radius:4px;transition:background .15s;font-size:13px;font-weight:500;display:inline-block}
    .editable-price:hover{background:rgba(52,131,250,.08);color:var(--adm-primary)}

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

    <script>
    const csrfToken = '{{ csrf_token() }}';
    const modal = document.getElementById('price-modal');

    document.querySelectorAll('.editable-price').forEach(el => {
        el.addEventListener('click', function() {
            const productId = this.dataset.product;
            const row = this.closest('tr');
            const cells = row.querySelectorAll('.editable-price');
            const values = {};
            cells.forEach(c => { values[c.dataset.field] = c.textContent.trim(); });

            document.getElementById('pm-product-id').value = productId;
            document.getElementById('pm-price-pix').value = values.price_pix || '';
            document.getElementById('pm-price-card').value = values.price_card || '';
            document.getElementById('pm-price-full').value = values.price_full || '';
            document.getElementById('pm-error').style.display = 'none';
            modal.style.display = 'flex';
        });
    });

    function closeModal() { modal.style.display = 'none'; }
    modal.addEventListener('click', function(e) { if (e.target === modal) closeModal(); });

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
                method: 'PATCH',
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

            // Update table cells
            const row = document.querySelector('tr[data-id="' + productId + '"]');
            if (row) {
                row.querySelector('[data-field="price_pix"]').textContent = data.price_pix;
                row.querySelector('[data-field="price_card"]').textContent = data.price_card;
                row.querySelector('[data-field="price_full"]').textContent = data.price_full;
                // Update source badge
                const sourceCell = row.querySelector('td:last-child');
                sourceCell.innerHTML = '<span class="adm-badge adm-badge-blue">Manual</span>';
            }
            closeModal();
        } catch (err) {
            errorEl.textContent = 'Falha na conexão.';
            errorEl.style.display = 'block';
        } finally {
            saveBtn.disabled = false;
            saveBtn.textContent = 'Salvar';
        }
    });
    </script>
@endsection
