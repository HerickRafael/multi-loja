@extends('layouts.storefront')

@section('title', 'Meus Dados — Multiloja')

@section('content')
<style>
    .acc-wrap{max-width:640px;margin:0 auto}
    .acc-breadcrumb{display:flex;align-items:center;gap:8px;font-size:13px;color:var(--ml-gray-400);margin-bottom:20px}
    .acc-breadcrumb a{color:var(--ml-gray-500);text-decoration:none}
    .acc-breadcrumb a:hover{color:var(--ml-primary);text-decoration:underline}
    .acc-page-title{font-size:20px;font-weight:700;color:var(--ml-gray-900);margin-bottom:24px}

    .pf-card{background:var(--ml-white);border:1px solid var(--ml-gray-100);border-radius:var(--ml-radius-lg);margin-bottom:20px;overflow:hidden}
    .pf-card-title{padding:14px 20px;font-size:14px;font-weight:700;color:var(--ml-gray-900);background:var(--ml-gray-50);border-bottom:1px solid var(--ml-gray-100)}
    .pf-card-body{padding:20px}

    .pf-field{margin-bottom:16px}
    .pf-field:last-child{margin-bottom:0}
    .pf-label{display:block;font-size:12px;font-weight:600;color:var(--ml-gray-600);margin-bottom:6px;text-transform:uppercase;letter-spacing:.4px}
    .pf-input{width:100%;padding:10px 14px;border:1px solid var(--ml-gray-200);border-radius:var(--ml-radius-md);font-size:14px;color:var(--ml-gray-900);background:var(--ml-white);transition:border-color .15s,box-shadow .15s;font-family:inherit;box-sizing:border-box}
    .pf-input:focus{outline:none;border-color:var(--ml-primary);box-shadow:0 0 0 3px rgba(37,99,235,.1)}
    .pf-input:read-only{background:var(--ml-gray-50);color:var(--ml-gray-500)}
    .pf-row{display:grid;grid-template-columns:1fr 1fr;gap:16px}

    .pf-btn{display:inline-flex;align-items:center;justify-content:center;padding:10px 24px;background:var(--ml-primary);color:#fff;border:none;border-radius:var(--ml-radius-md);font-size:14px;font-weight:600;cursor:pointer;transition:all .15s;font-family:inherit}
    .pf-btn:hover{background:#1d4ed8;box-shadow:0 4px 12px rgba(37,99,235,.25)}
    .pf-btn-secondary{background:var(--ml-gray-100);color:var(--ml-gray-700)}
    .pf-btn-secondary:hover{background:var(--ml-gray-200);box-shadow:none}
    .pf-actions{display:flex;justify-content:flex-end;gap:10px;margin-top:20px}

    .pf-alert{padding:12px 16px;border-radius:var(--ml-radius-md);font-size:13px;font-weight:500;margin-bottom:16px}
    .pf-alert-success{background:#d1fae5;color:#065f46;border:1px solid #a7f3d0}
    .pf-alert-error{background:#fee2e2;color:#991b1b;border:1px solid #fecaca}

    .pf-error{font-size:12px;color:var(--ml-error);margin-top:4px}

    @media(max-width:480px){.pf-row{grid-template-columns:1fr}}
</style>

<div class="acc-wrap">
    <div class="acc-breadcrumb">
        <a href="{{ route('account.index') }}">Minha Conta</a>
        <span>›</span>
        <span>Meus Dados</span>
    </div>

    <h1 class="acc-page-title">Meus Dados</h1>

    @if(session('success'))
        <div class="pf-alert pf-alert-success">{{ session('success') }}</div>
    @endif

    {{-- Dados pessoais --}}
    <form method="POST" action="{{ route('account.profile.update') }}">
        @csrf
        @method('PATCH')
        <div class="pf-card">
            <div class="pf-card-title">Informações Pessoais</div>
            <div class="pf-card-body">
                <div class="pf-field">
                    <label class="pf-label">Nome Completo</label>
                    <input type="text" name="name" value="{{ old('name', $customer->name) }}" class="pf-input" required>
                    @error('name')<div class="pf-error">{{ $message }}</div>@enderror
                </div>
                <div class="pf-row">
                    <div class="pf-field">
                        <label class="pf-label">E-mail</label>
                        <input type="email" value="{{ $customer->email }}" class="pf-input" readonly>
                    </div>
                    <div class="pf-field">
                        <label class="pf-label">Telefone</label>
                        <input type="text" name="phone" value="{{ old('phone', $customer->phone) }}" class="pf-input" placeholder="(11) 99999-9999">
                        @error('phone')<div class="pf-error">{{ $message }}</div>@enderror
                    </div>
                </div>
                <div class="pf-actions">
                    <button type="submit" class="pf-btn">Salvar Alterações</button>
                </div>
            </div>
        </div>
    </form>

    {{-- Alterar senha --}}
    <form method="POST" action="{{ route('account.password.update') }}">
        @csrf
        @method('PATCH')
        <div class="pf-card">
            <div class="pf-card-title">Alterar Senha</div>
            <div class="pf-card-body">
                <div class="pf-field">
                    <label class="pf-label">Senha Atual</label>
                    <input type="password" name="current_password" class="pf-input" required>
                    @error('current_password')<div class="pf-error">{{ $message }}</div>@enderror
                </div>
                <div class="pf-row">
                    <div class="pf-field">
                        <label class="pf-label">Nova Senha</label>
                        <input type="password" name="password" class="pf-input" required minlength="6">
                        @error('password')<div class="pf-error">{{ $message }}</div>@enderror
                    </div>
                    <div class="pf-field">
                        <label class="pf-label">Confirmar Nova Senha</label>
                        <input type="password" name="password_confirmation" class="pf-input" required minlength="6">
                    </div>
                </div>
                <div class="pf-actions">
                    <button type="submit" class="pf-btn">Alterar Senha</button>
                </div>
            </div>
        </div>
    </form>

    <div style="text-align:center;padding:10px 0">
        <a href="{{ route('account.index') }}" style="font-size:13px;color:var(--ml-gray-500);text-decoration:none">← Voltar para Minha Conta</a>
    </div>
</div>
@endsection
