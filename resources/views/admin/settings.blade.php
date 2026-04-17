@extends('layouts.admin')

@section('title', 'Configurações — Admin Multiloja')
@section('page-title', 'Configurações')

@section('content')
    <div style="max-width:640px">
        {{-- MARGIN SECTION --}}
        <div class="adm-card mb-16">
            <div class="adm-card-header">Margem de lucro</div>
            <div class="adm-card-body">
                <p style="font-size:14px;color:var(--adm-gray-600);margin-bottom:16px">
                    A margem é aplicada sobre os preços extraídos do fornecedor. Com margem 0%, os preços da loja são iguais aos do fornecedor.
                </p>

                <form action="{{ route('admin.settings.update') }}" method="POST">
                    @csrf
                    @method('PATCH')

                    <div style="margin-bottom:16px">
                        <label style="display:block;font-size:14px;font-weight:500;color:var(--adm-gray-700);margin-bottom:6px">
                            Margem (%)
                        </label>
                        <div style="display:flex;align-items:center;gap:8px">
                            <input
                                type="number"
                                name="margin_percent"
                                value="{{ old('margin_percent', $margin_percent) }}"
                                min="0"
                                max="500"
                                step="0.1"
                                style="width:120px;height:44px;padding:0 14px;border:1px solid var(--adm-gray-200);border-radius:var(--adm-radius);font-size:16px;font-family:inherit;outline:none"
                                required
                            >
                            <span style="font-size:14px;color:var(--adm-gray-600)">%</span>
                        </div>
                        @error('margin_percent')
                            <div style="font-size:12px;color:var(--adm-red);margin-top:4px">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- PREVIEW --}}
                    <div style="padding:16px;background:var(--adm-gray-50);border-radius:var(--adm-radius);margin-bottom:16px">
                        <div style="font-size:13px;font-weight:600;color:var(--adm-gray-700);margin-bottom:8px">Exemplo de impacto</div>
                        <table style="width:100%;font-size:13px;border-collapse:collapse">
                            <thead>
                                <tr>
                                    <th style="text-align:left;padding:4px 8px;color:var(--adm-gray-600)">Preço fornecedor</th>
                                    <th style="text-align:right;padding:4px 8px;color:var(--adm-gray-600)">Preço loja</th>
                                </tr>
                            </thead>
                            <tbody id="margin-preview">
                                <tr><td style="padding:4px 8px">R$ 10,00</td><td style="text-align:right;padding:4px 8px;font-weight:600" id="p10">—</td></tr>
                                <tr><td style="padding:4px 8px">R$ 50,00</td><td style="text-align:right;padding:4px 8px;font-weight:600" id="p50">—</td></tr>
                                <tr><td style="padding:4px 8px">R$ 100,00</td><td style="text-align:right;padding:4px 8px;font-weight:600" id="p100">—</td></tr>
                            </tbody>
                        </table>
                    </div>

                    <button type="submit" class="adm-btn adm-btn-primary">Salvar margem</button>
                </form>
            </div>
        </div>

        {{-- INFO --}}
        <div class="adm-card">
            <div class="adm-card-header">Informações do sistema</div>
            <div class="adm-card-body">
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;font-size:13px">
                    <div style="color:var(--adm-gray-600)">Margem atual</div>
                    <div style="font-weight:600">{{ $margin_percent }}%</div>
                    <div style="color:var(--adm-gray-600)">Env disponível</div>
                    <div style="font-weight:600">{{ $env_file_exists ? 'Sim' : 'Não' }}</div>
                    <div style="color:var(--adm-gray-600)">Laravel</div>
                    <div style="font-weight:600">{{ app()->version() }}</div>
                    <div style="color:var(--adm-gray-600)">PHP</div>
                    <div style="font-weight:600">{{ phpversion() }}</div>
                </div>
            </div>
        </div>
    </div>

    <script>
    (function() {
        const input = document.querySelector('input[name="margin_percent"]');
        function update() {
            const m = parseFloat(input.value) || 0;
            const fmt = v => 'R$ ' + v.toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            document.getElementById('p10').textContent = fmt(10 * (1 + m / 100));
            document.getElementById('p50').textContent = fmt(50 * (1 + m / 100));
            document.getElementById('p100').textContent = fmt(100 * (1 + m / 100));
        }
        input.addEventListener('input', update);
        update();
    })();
    </script>
@endsection
