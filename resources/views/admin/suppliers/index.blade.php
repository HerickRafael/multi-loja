@extends('layouts.admin')

@section('title', 'Fornecedores — Admin Multiloja')
@section('page-title', 'Fornecedores')

@section('content')
<div class="adm-card">
    <div class="adm-card-header">Fornecedores cadastrados</div>
    <div class="adm-card-body" style="padding:0;overflow-x:auto">
        <table class="adm-table">
            <thead>
                <tr>
                    <th>Fornecedor</th>
                    <th>Produtos</th>
                    <th>Categorias</th>
                    <th>Catálogo</th>
                    <th>Frete</th>
                    <th>Comparar apenas</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($suppliers as $supplier)
                    <tr>
                        <td>
                            <div style="font-weight:600">{{ $supplier->name }}</div>
                            <div class="text-xs text-muted">{{ $supplier->slug }}</div>
                        </td>
                        <td>{{ $supplier->products_count }}</td>
                        <td>{{ $supplier->categories_count }}</td>
                        <td>
                            <span class="adm-badge {{ $supplier->enabled ? 'adm-badge-green' : 'adm-badge-red' }}">
                                {{ $supplier->enabled ? 'Ativo' : 'Desativado' }}
                            </span>
                        </td>
                        <td>
                            <span class="adm-badge {{ $supplier->shipping_enabled ? 'adm-badge-green' : 'adm-badge-gray' }}">
                                {{ $supplier->shipping_enabled ? 'Ativo' : 'Desligado' }}
                            </span>
                        </td>
                        <td>
                            <span class="adm-badge {{ $supplier->shipping_compare_only ? 'adm-badge-orange' : 'adm-badge-blue' }}">
                                {{ $supplier->shipping_compare_only ? 'Sim' : 'Não' }}
                            </span>
                        </td>
                        <td>
                            <form action="{{ route('admin.suppliers.update', $supplier) }}" method="POST" class="d-flex gap-8" style="align-items:center">
                                @csrf
                                @method('PATCH')
                                <label class="text-xs"><input type="hidden" name="enabled" value="0"><input type="checkbox" name="enabled" value="1" {{ $supplier->enabled ? 'checked' : '' }}> Catálogo</label>
                                <label class="text-xs"><input type="hidden" name="shipping_enabled" value="0"><input type="checkbox" name="shipping_enabled" value="1" {{ $supplier->shipping_enabled ? 'checked' : '' }}> Frete</label>
                                <label class="text-xs"><input type="hidden" name="shipping_compare_only" value="0"><input type="checkbox" name="shipping_compare_only" value="1" {{ $supplier->shipping_compare_only ? 'checked' : '' }}> Compare only</label>
                                <button class="adm-btn adm-btn-primary" type="submit" style="padding:6px 10px">Salvar</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" style="text-align:center" class="text-muted">Nenhum fornecedor cadastrado.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="adm-card">
    <div class="adm-card-header">Circuit breakers de fornecedores e frete</div>
    <div class="adm-card-body" style="padding:0;overflow-x:auto">
        <table class="adm-table">
            <thead>
                <tr>
                    <th>Serviço</th>
                    <th>Estado</th>
                    <th>Falhas</th>
                    <th>Total req</th>
                    <th>Última falha</th>
                </tr>
            </thead>
            <tbody>
                @forelse($cbStates as $cb)
                    <tr>
                        <td style="font-family:monospace">{{ $cb->service_key }}</td>
                        <td>
                            <span class="adm-badge {{ $cb->state->value === 'closed' ? 'adm-badge-green' : ($cb->state->value === 'open' ? 'adm-badge-red' : 'adm-badge-orange') }}">
                                {{ $cb->state->value }}
                            </span>
                        </td>
                        <td>{{ $cb->failure_count }}</td>
                        <td>{{ $cb->total_requests }}</td>
                        <td class="text-xs text-muted">{{ $cb->last_failure_at?->diffForHumans() ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" style="text-align:center" class="text-muted">Sem registros de circuit breaker.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
