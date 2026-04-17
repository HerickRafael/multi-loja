@extends('layouts.admin')

@section('title', 'Estoque — Admin Multiloja')
@section('page-title', 'Gestão de Estoque')

@section('content')
    {{-- KPI CARDS --}}
    <div class="adm-kpi-grid" style="grid-template-columns:repeat(auto-fit,minmax(150px,1fr))">
        <div class="adm-kpi inv-kpi">
            <div class="inv-kpi-value">{{ $stats['total_products'] }}</div>
            <div class="inv-kpi-label">Total produtos</div>
        </div>
        <div class="adm-kpi inv-kpi">
            <div class="inv-kpi-value" style="color:var(--adm-green)">{{ $stats['in_stock'] }}</div>
            <div class="inv-kpi-label">Em estoque</div>
        </div>
        <div class="adm-kpi inv-kpi">
            <div class="inv-kpi-value" style="color:var(--adm-red)">{{ $stats['out_of_stock'] }}</div>
            <div class="inv-kpi-label">Sem estoque</div>
        </div>
        <div class="adm-kpi inv-kpi">
            <div class="inv-kpi-value" style="color:var(--adm-orange)">{{ $stats['low_stock'] }}</div>
            <div class="inv-kpi-label">Estoque baixo</div>
        </div>
        <div class="adm-kpi inv-kpi">
            <div class="inv-kpi-value" style="color:var(--adm-gray-600)">{{ $stats['never_synced'] }}</div>
            <div class="inv-kpi-label">Nunca sincronizado</div>
        </div>
        <div class="adm-kpi inv-kpi">
            <div class="inv-kpi-value">{{ $stats['syncs_today'] }}</div>
            <div class="inv-kpi-label">Syncs hoje</div>
            @if($stats['syncs_failed_today'] > 0)
                <div class="text-xs" style="color:var(--adm-red)">{{ $stats['syncs_failed_today'] }} falhas</div>
            @endif
        </div>
    </div>

    {{-- FILTERS --}}
    <form method="GET" action="{{ route('admin.inventory.index') }}" class="adm-card mb-16">
        <div class="adm-card-body" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
            <input type="text" name="search" value="{{ $search }}" placeholder="Buscar produto..." class="adm-input" style="flex:1;min-width:200px">
            <div class="inv-filter-pills">
                <a href="{{ route('admin.inventory.index', ['search' => $search]) }}" class="inv-pill {{ $filter === 'all' ? 'active' : '' }}">Todos</a>
                <a href="{{ route('admin.inventory.index', ['filter' => 'in_stock', 'search' => $search]) }}" class="inv-pill {{ $filter === 'in_stock' ? 'active' : '' }}">Em estoque</a>
                <a href="{{ route('admin.inventory.index', ['filter' => 'out_of_stock', 'search' => $search]) }}" class="inv-pill {{ $filter === 'out_of_stock' ? 'active' : '' }}">Sem estoque</a>
                <a href="{{ route('admin.inventory.index', ['filter' => 'low_stock', 'search' => $search]) }}" class="inv-pill {{ $filter === 'low_stock' ? 'active' : '' }}">Estoque baixo</a>
                <a href="{{ route('admin.inventory.index', ['filter' => 'never_synced', 'search' => $search]) }}" class="inv-pill {{ $filter === 'never_synced' ? 'active' : '' }}">Nunca sincronizado</a>
            </div>
            <button type="submit" class="adm-btn adm-btn-primary">Filtrar</button>
        </div>
    </form>

    <div class="inv-layout">
        {{-- MAIN TABLE --}}
        <div>
            <div class="adm-card">
                <div class="adm-card-header">
                    <span>{{ $products->total() }} produtos</span>
                    <button type="button" class="adm-btn adm-btn-primary" style="font-size:12px;padding:6px 12px" id="sync-selected-btn" disabled onclick="syncSelected()">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor" style="vertical-align:-2px"><path d="M17.65 6.35A7.958 7.958 0 0012 4c-4.42 0-7.99 3.58-7.99 8s3.57 8 7.99 8c3.73 0 6.84-2.55 7.73-6h-2.08A5.99 5.99 0 0112 18c-3.31 0-6-2.69-6-6s2.69-6 6-6c1.66 0 3.14.69 4.22 1.78L13 11h7V4l-2.35 2.35z"/></svg>
                        Sincronizar selecionados
                    </button>
                </div>
                <div class="adm-card-body" style="padding:0;overflow-x:auto">
                    <table class="adm-table inv-table">
                        <thead>
                            <tr>
                                <th style="width:36px"><input type="checkbox" id="select-all" onchange="toggleAll(this)"></th>
                                <th style="width:48px"></th>
                                <th>Produto</th>
                                <th style="width:80px">Qtd</th>
                                <th style="width:100px">Status</th>
                                <th style="width:90px">Confiança</th>
                                <th style="width:110px">Última sync</th>
                                <th style="width:60px"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($products as $product)
                                @php
                                    $inv = $product->latestInventory;
                                    $img = is_array($product->images) && count($product->images) > 0 ? $product->images[0] : null;
                                    $qty = $inv?->quantity_observed;
                                    $isLow = $inv && $inv->available && $qty !== null && $qty <= 3 && $qty > 0;
                                @endphp
                                <tr data-id="{{ $product->id }}">
                                    <td><input type="checkbox" class="row-check" value="{{ $product->id }}" onchange="updateSyncBtn()"></td>
                                    <td>
                                        <div class="prod-thumb">
                                            @if($img)
                                                <img src="{{ $img }}" alt="">
                                            @else
                                                <svg width="18" height="18" viewBox="0 0 24 24" fill="var(--adm-gray-200)"><path d="M21 19V5c0-1.1-.9-2-2-2H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2zM8.5 13.5l2.5 3.01L14.5 12l4.5 6H5l3.5-4.5z"/></svg>
                                            @endif
                                        </div>
                                    </td>
                                    <td>
                                        <div class="prod-name">{{ $product->name }}</div>
                                        <div class="text-xs text-muted">{{ $product->supplier_code ?? '' }} {{ $product->brand ? '· ' . $product->brand : '' }}</div>
                                    </td>
                                    <td>
                                        @if($inv)
                                            <span style="font-weight:700;font-size:16px;{{ $isLow ? 'color:var(--adm-orange)' : ($inv->available ? 'color:var(--adm-green)' : 'color:var(--adm-red)') }}">{{ $qty !== null ? $qty : '—' }}</span>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($inv && $inv->available && !$isLow)
                                            <span class="adm-badge adm-badge-green">Em estoque</span>
                                        @elseif($isLow)
                                            <span class="adm-badge adm-badge-orange">Baixo</span>
                                        @elseif($inv)
                                            <span class="adm-badge adm-badge-red">Esgotado</span>
                                        @else
                                            <span class="adm-badge adm-badge-gray">N/D</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($inv)
                                            @php
                                                $rawConfidence = $inv->confidence;
                                                if ($rawConfidence instanceof \UnitEnum) {
                                                    $rawConfidence = $rawConfidence instanceof \BackedEnum
                                                        ? $rawConfidence->value
                                                        : $rawConfidence->name;
                                                }
                                                $conf = strtolower((string) ($rawConfidence ?? ''));
                                            @endphp
                                            <span class="inv-conf inv-conf-{{ $conf }}">{{ strtoupper($conf) }}</span>
                                        @else
                                            <span class="text-muted text-xs">—</span>
                                        @endif
                                    </td>
                                    <td class="text-xs text-muted">
                                        {{ $inv?->created_at?->diffForHumans() ?? 'Nunca' }}
                                    </td>
                                    <td>
                                        <button type="button" class="adm-btn adm-btn-light" style="padding:4px 8px;font-size:11px" onclick="showDetail({{ $product->id }})">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zM12 17c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z"/></svg>
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" style="text-align:center;padding:40px" class="text-muted">Nenhum produto encontrado</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @if($products->hasPages())
                <div style="padding:16px 0;display:flex;justify-content:center">
                    {{ $products->links('pagination::simple-default') }}
                </div>
            @endif
        </div>

        {{-- SIDEBAR: Alerts + Recent Syncs --}}
        <div class="inv-sidebar">
            {{-- ALERTS --}}
            <div class="adm-card mb-16">
                <div class="adm-card-header">
                    <span>Alertas ({{ $alerts->count() }})</span>
                    @if($alerts->isNotEmpty())
                        <button type="button" class="text-xs" style="background:none;border:none;color:var(--adm-primary);cursor:pointer" onclick="resolveAllAlerts()">Resolver todos</button>
                    @endif
                </div>
                <div class="adm-card-body" style="padding:0;max-height:360px;overflow-y:auto">
                    @forelse($alerts as $alert)
                        <div class="inv-alert inv-alert-{{ $alert->severity }}">
                            <div class="inv-alert-dot"></div>
                            <div style="flex:1;min-width:0">
                                <div class="text-sm" style="font-weight:500">{{ Str::limit($alert->message, 60) }}</div>
                                <div class="text-xs text-muted">{{ $alert->created_at->diffForHumans() }}</div>
                            </div>
                            <button type="button" class="inv-alert-resolve" onclick="resolveAlert({{ $alert->id }}, this)" title="Resolver">&times;</button>
                        </div>
                    @empty
                        <div style="padding:24px;text-align:center" class="text-muted text-sm">Sem alertas pendentes</div>
                    @endforelse
                </div>
            </div>

            {{-- RECENT SYNCS --}}
            <div class="adm-card">
                <div class="adm-card-header">Syncs recentes</div>
                <div class="adm-card-body" style="padding:0;max-height:400px;overflow-y:auto">
                    @forelse($recentSyncs as $sync)
                        <div style="display:flex;align-items:center;gap:8px;padding:8px 16px;border-bottom:1px solid var(--adm-gray-100)">
                            @if($sync->success)
                                <span style="color:var(--adm-green)">●</span>
                            @else
                                <span style="color:var(--adm-red)">●</span>
                            @endif
                            <div style="flex:1;min-width:0">
                                <div class="text-xs" style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $sync->product?->name ?? 'Produto #' . $sync->product_id }}</div>
                                <div class="text-xs text-muted">
                                    {{ $sync->quantity_before ?? '?' }} → {{ $sync->quantity_after ?? '?' }}
                                    @if($sync->response_time_ms) · {{ $sync->response_time_ms }}ms @endif
                                </div>
                            </div>
                            <div class="text-xs text-muted">{{ $sync->created_at->diffForHumans() }}</div>
                        </div>
                    @empty
                        <div style="padding:24px;text-align:center" class="text-muted text-sm">Nenhum sync realizado ainda</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    {{-- DETAIL MODAL --}}
    <div id="detail-modal" class="pm-overlay" style="display:none">
        <div class="pm-box" style="max-width:600px">
            <div class="pm-header">
                <h3 id="detail-title">Detalhe do Produto</h3>
                <button type="button" class="pm-close" onclick="closeDetail()">&times;</button>
            </div>
            <div id="detail-body" class="pm-body">
                <div style="text-align:center;padding:20px" class="text-muted">Carregando...</div>
            </div>
        </div>
    </div>

    <style>
        .inv-layout{display:grid;grid-template-columns:1fr 340px;gap:16px;align-items:start}
        .inv-kpi{flex-direction:column;align-items:center;text-align:center;padding:16px}
        .inv-kpi-value{font-size:26px;font-weight:700}
        .inv-kpi-label{font-size:11px;color:var(--adm-gray-600);text-transform:uppercase;letter-spacing:.5px;margin-top:2px}
        .inv-filter-pills{display:flex;gap:6px;flex-wrap:wrap}
        .inv-pill{padding:5px 12px;border-radius:20px;font-size:12px;font-weight:500;background:var(--adm-gray-50);color:var(--adm-gray-700);border:1px solid var(--adm-gray-200);transition:all .15s}
        .inv-pill:hover{background:var(--adm-gray-100)}
        .inv-pill.active{background:var(--adm-primary);color:#fff;border-color:var(--adm-primary)}
        .inv-conf{font-size:10px;font-weight:700;padding:2px 8px;border-radius:4px;letter-spacing:.5px}
        .inv-conf-high{background:rgba(0,166,80,.1);color:var(--adm-green)}
        .inv-conf-medium{background:rgba(245,158,11,.1);color:#f59e0b}
        .inv-conf-low{background:rgba(229,57,53,.1);color:var(--adm-red)}
        .inv-alert{display:flex;align-items:center;gap:8px;padding:10px 16px;border-bottom:1px solid var(--adm-gray-100)}
        .inv-alert-dot{width:8px;height:8px;border-radius:50%;flex-shrink:0}
        .inv-alert-critical .inv-alert-dot{background:var(--adm-red)}
        .inv-alert-warning .inv-alert-dot{background:var(--adm-orange)}
        .inv-alert-info .inv-alert-dot{background:var(--adm-primary)}
        .inv-alert-resolve{background:none;border:none;font-size:18px;cursor:pointer;color:var(--adm-gray-300);padding:0 4px;line-height:1}
        .inv-alert-resolve:hover{color:var(--adm-gray-700)}
        .inv-table .prod-thumb{width:36px;height:36px;border-radius:6px;background:var(--adm-gray-50);overflow:hidden;display:flex;align-items:center;justify-content:center}
        .inv-table .prod-thumb img{width:100%;height:100%;object-fit:contain;padding:2px}
        .inv-table .prod-name{font-weight:500;font-size:13px;max-width:240px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}

        .pm-overlay{position:fixed;inset:0;background:rgba(0,0,0,.4);display:flex;align-items:center;justify-content:center;z-index:200;padding:16px}
        .pm-box{background:#fff;border-radius:12px;width:100%;box-shadow:0 8px 32px rgba(0,0,0,.15);max-height:90vh;overflow:hidden;display:flex;flex-direction:column}
        .pm-header{display:flex;justify-content:space-between;align-items:center;padding:16px 20px;border-bottom:1px solid var(--adm-gray-100)}
        .pm-header h3{font-size:16px;font-weight:600;margin:0}
        .pm-close{background:none;border:none;font-size:24px;cursor:pointer;color:var(--adm-gray-600);line-height:1}
        .pm-body{padding:20px;overflow-y:auto}

        .detail-section{margin-bottom:20px}
        .detail-section h4{font-size:13px;font-weight:600;text-transform:uppercase;letter-spacing:.5px;color:var(--adm-gray-600);margin-bottom:8px;padding-bottom:6px;border-bottom:1px solid var(--adm-gray-100)}
        .detail-row{display:flex;justify-content:space-between;padding:4px 0;font-size:13px}
        .detail-row .label{color:var(--adm-gray-600)}
        .detail-row .value{font-weight:500}
        .variant-row{display:grid;grid-template-columns:1fr 60px 60px;gap:8px;padding:6px 0;border-bottom:1px solid var(--adm-gray-50);font-size:13px}
        .variant-row:last-child{border-bottom:none}
        .history-item{display:flex;align-items:center;gap:8px;padding:4px 0;font-size:12px}

        @media(max-width:1000px){.inv-layout{grid-template-columns:1fr} .inv-sidebar{order:-1}}
    </style>

    <script>
        const csrfToken = '{{ csrf_token() }}';

        function toggleAll(el) {
            document.querySelectorAll('.row-check').forEach(c => c.checked = el.checked);
            updateSyncBtn();
        }

        function updateSyncBtn() {
            const checked = document.querySelectorAll('.row-check:checked').length;
            document.getElementById('sync-selected-btn').disabled = checked === 0;
        }

        async function syncSelected() {
            const ids = [...document.querySelectorAll('.row-check:checked')].map(c => parseInt(c.value));
            if (ids.length === 0) return;

            const btn = document.getElementById('sync-selected-btn');
            btn.disabled = true;
            btn.textContent = 'Sincronizando...';

            try {
                const resp = await fetch('{{ route("admin.inventory.sync") }}', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json'},
                    body: JSON.stringify({product_ids: ids}),
                });
                const data = await resp.json();
                if (data.success) {
                    const s = data.stats;
                    alert(`Sincronização completa!\n✓ ${s.success} sucesso\n✗ ${s.failed} falhas\n📦 ${s.in_stock} em estoque\n🚫 ${s.out_of_stock} sem estoque`);
                    location.reload();
                }
            } catch (e) {
                alert('Erro ao sincronizar: ' + e.message);
            } finally {
                btn.disabled = false;
                btn.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor" style="vertical-align:-2px"><path d="M17.65 6.35A7.958 7.958 0 0012 4c-4.42 0-7.99 3.58-7.99 8s3.57 8 7.99 8c3.73 0 6.84-2.55 7.73-6h-2.08A5.99 5.99 0 0112 18c-3.31 0-6-2.69-6-6s2.69-6 6-6c1.66 0 3.14.69 4.22 1.78L13 11h7V4l-2.35 2.35z"/></svg> Sincronizar selecionados';
            }
        }

        async function showDetail(productId) {
            const modal = document.getElementById('detail-modal');
            const body = document.getElementById('detail-body');
            modal.style.display = 'flex';
            body.innerHTML = '<div style="text-align:center;padding:20px" class="text-muted">Carregando...</div>';

            try {
                const resp = await fetch('/admin/estoque/produto/' + productId, {
                    headers: {'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken},
                });
                const data = await resp.json();
                renderDetail(data);
            } catch (e) {
                body.innerHTML = '<div style="color:var(--adm-red);padding:20px">Erro ao carregar: ' + e.message + '</div>';
            }
        }

        function renderDetail(data) {
            const body = document.getElementById('detail-body');
            document.getElementById('detail-title').textContent = data.product.name;

            let html = '';

            // Inventory status
            html += '<div class="detail-section">';
            html += '<h4>Status do Estoque</h4>';
            if (data.inventory) {
                const inv = data.inventory;
                html += '<div class="detail-row"><span class="label">Disponível</span><span class="value">' + (inv.available ? '✅ Sim' : '❌ Não') + '</span></div>';
                html += '<div class="detail-row"><span class="label">Quantidade</span><span class="value">' + (inv.quantity ?? 0) + '</span></div>';
                html += '<div class="detail-row"><span class="label">Confiança</span><span class="value">' + inv.confidence + '</span></div>';
                html += '<div class="detail-row"><span class="label">Fonte</span><span class="value">' + inv.source + '</span></div>';
                html += '<div class="detail-row"><span class="label">Atualizado</span><span class="value">' + inv.updated_at + '</span></div>';
            } else {
                html += '<div class="text-muted text-sm">Nunca sincronizado</div>';
            }
            html += '</div>';

            // Variants
            if (data.variants && data.variants.length > 0) {
                html += '<div class="detail-section">';
                html += '<h4>Variantes (' + data.variants.length + ')</h4>';
                html += '<div class="variant-row" style="font-weight:600;font-size:11px;text-transform:uppercase;color:var(--adm-gray-600)">';
                html += '<span>Opção</span><span>Estoque</span><span>Status</span></div>';
                data.variants.forEach(v => {
                    const stock = v.stock || 0;
                    const statusHtml = stock > 0
                        ? '<span class="adm-badge adm-badge-green" style="font-size:10px">' + stock + '</span>'
                        : '<span class="adm-badge adm-badge-red" style="font-size:10px">0</span>';
                    html += '<div class="variant-row">';
                    html += '<span>' + (v.option_name || v.key) + '</span>';
                    html += '<span style="font-weight:600">' + stock + '</span>';
                    html += '<span>' + statusHtml + '</span>';
                    html += '</div>';
                });
                html += '</div>';
            }

            // History
            if (data.history && data.history.length > 0) {
                html += '<div class="detail-section">';
                html += '<h4>Histórico de sync</h4>';
                data.history.slice(0, 10).forEach(h => {
                    const icon = h.available ? '🟢' : '🔴';
                    html += '<div class="history-item">';
                    html += '<span>' + icon + '</span>';
                    html += '<span style="flex:1">' + h.date + ' — Qtd: ' + (h.quantity ?? '?') + ' (' + h.confidence + ')</span>';
                    if (h.response_ms) html += '<span class="text-muted">' + h.response_ms + 'ms</span>';
                    html += '</div>';
                });
                html += '</div>';
            }

            // Sync button
            html += '<div style="margin-top:16px;text-align:center">';
            html += '<button type="button" class="adm-btn adm-btn-primary" onclick="syncAndRefresh(' + data.product.id + ')">Sincronizar agora</button>';
            html += '</div>';

            body.innerHTML = html;
        }

        async function syncAndRefresh(productId) {
            try {
                await fetch('{{ route("admin.inventory.sync") }}', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json'},
                    body: JSON.stringify({product_ids: [productId]}),
                });
                showDetail(productId);
            } catch (e) {
                alert('Erro: ' + e.message);
            }
        }

        function closeDetail() { document.getElementById('detail-modal').style.display = 'none'; }
        document.getElementById('detail-modal').addEventListener('click', function(e) { if (e.target === this) closeDetail(); });

        async function resolveAlert(id, el) {
            try {
                await fetch('/admin/estoque/alertas/' + id + '/resolver', {
                    method: 'POST',
                    headers: {'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json'},
                });
                el.closest('.inv-alert').remove();
            } catch (e) { /* ignore */ }
        }

        async function resolveAllAlerts() {
            if (!confirm('Resolver todos os alertas?')) return;
            try {
                await fetch('{{ route("admin.inventory.resolve-all") }}', {
                    method: 'POST',
                    headers: {'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json'},
                });
                location.reload();
            } catch (e) { /* ignore */ }
        }
    </script>
@endsection
