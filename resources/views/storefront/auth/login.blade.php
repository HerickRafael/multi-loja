@extends('layouts.storefront')

@section('title', 'Entrar — Multiloja')

@section('content')
<div class="auth-container">
    <div class="auth-card">
        <div class="auth-header">
            <h1>Entrar na sua conta</h1>
            <p>Acesse seus pedidos e dados</p>
        </div>

        <form method="POST" action="{{ route('login') }}">
            @csrf
            <div class="auth-field">
                <label for="email">E-mail</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus
                       placeholder="seu@email.com" class="{{ $errors->has('email') ? 'auth-input-error' : '' }}">
                @error('email')<span class="auth-error">{{ $message }}</span>@enderror
            </div>

            <div class="auth-field">
                <label for="password">Senha</label>
                <input type="password" id="password" name="password" required placeholder="••••••••">
                @error('password')<span class="auth-error">{{ $message }}</span>@enderror
                <div class="auth-recover-link">
                    <a href="{{ route('password.request') }}">Esqueci minha senha</a>
                </div>
            </div>

            <div class="auth-remember">
                <label class="auth-checkbox">
                    <input type="checkbox" name="remember" {{ old('remember') ? 'checked' : '' }}>
                    <span>Lembrar de mim</span>
                </label>
            </div>

            <button type="submit" class="auth-btn">Entrar</button>
        </form>

        <div class="auth-footer">
            Não tem conta? <a href="{{ route('register') }}">Criar conta grátis</a>
        </div>
    </div>
</div>

<style>
.auth-container{display:flex;justify-content:center;padding:40px 16px;min-height:60vh;align-items:flex-start}
.auth-card{width:100%;max-width:420px;background:#fff;border-radius:16px;box-shadow:0 1px 3px rgba(0,0,0,.06),0 8px 24px rgba(0,0,0,.06);padding:36px 32px;border:1px solid var(--ml-gray-100)}
.auth-header{text-align:center;margin-bottom:28px}
.auth-header h1{font-size:22px;font-weight:700;color:var(--ml-gray-800);margin-bottom:6px}
.auth-header p{font-size:14px;color:var(--ml-gray-500)}
.auth-field{margin-bottom:18px}
.auth-field label{display:block;font-size:13px;font-weight:600;color:var(--ml-gray-700);margin-bottom:6px}
.auth-field input{width:100%;height:44px;padding:0 14px;border:1.5px solid var(--ml-gray-200);border-radius:10px;font-size:14px;font-family:var(--ml-font);color:var(--ml-gray-800);transition:border-color .2s,box-shadow .2s;background:#fff;box-sizing:border-box}
.auth-field input:focus{outline:none;border-color:var(--ml-primary);box-shadow:0 0 0 3px rgba(37,99,235,.1)}
.auth-input-error{border-color:var(--ml-red)!important}
.auth-error{display:block;font-size:12px;color:var(--ml-red);margin-top:4px;font-weight:500}
.auth-recover-link{margin-top:8px;text-align:right}
.auth-recover-link a{font-size:12px;color:var(--ml-primary);text-decoration:none;font-weight:600}
.auth-recover-link a:hover{text-decoration:underline}
.auth-remember{margin-bottom:20px}
.auth-checkbox{display:flex;align-items:center;gap:8px;font-size:13px;color:var(--ml-gray-600);cursor:pointer}
.auth-checkbox input{width:16px;height:16px;accent-color:var(--ml-primary)}
.auth-btn{width:100%;height:48px;border:none;border-radius:12px;background:var(--ml-primary);color:#fff;font-size:15px;font-weight:700;cursor:pointer;font-family:var(--ml-font);transition:background .2s,transform .1s}
.auth-btn:hover{background:var(--ml-primary-dark)}
.auth-btn:active{transform:scale(.98)}
.auth-footer{text-align:center;margin-top:24px;font-size:14px;color:var(--ml-gray-500);padding-top:20px;border-top:1px solid var(--ml-gray-100)}
.auth-footer a{color:var(--ml-primary);font-weight:600;text-decoration:none}
.auth-footer a:hover{text-decoration:underline}
</style>
@endsection
