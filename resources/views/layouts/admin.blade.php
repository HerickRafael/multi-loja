<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin — Multiloja')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }
        :root {
            --adm-sidebar: 260px;
            --adm-topbar: 56px;
            --adm-primary: #3483fa;
            --adm-primary-dark: #2968c8;
            --adm-green: #00a650;
            --adm-orange: #ff7733;
            --adm-red: #e53935;
            --adm-gray-50: #f5f5f5;
            --adm-gray-100: #ebebeb;
            --adm-gray-200: #d5d5d5;
            --adm-gray-300: #b5b5b5;
            --adm-gray-600: #666;
            --adm-gray-700: #444;
            --adm-gray-800: #222;
            --adm-sidebar-bg: #1a1a2e;
            --adm-sidebar-text: #bbb;
            --adm-sidebar-active: #fff;
            --adm-radius: 8px;
            --adm-shadow: 0 1px 4px rgba(0,0,0,.08);
        }
        body { font-family:'Inter',sans-serif; font-size:14px; color:var(--adm-gray-800); background:#f0f0f5; min-height:100vh; }
        a { color:var(--adm-primary); text-decoration:none; }

        /* SIDEBAR */
        .adm-sidebar {
            position:fixed; left:0; top:0; bottom:0; width:var(--adm-sidebar);
            background:var(--adm-sidebar-bg); color:var(--adm-sidebar-text);
            display:flex; flex-direction:column; z-index:100;
            transition:transform .25s;
        }
        .adm-sidebar-logo {
            padding:20px 24px; font-size:20px; font-weight:700;
            color:#fff; border-bottom:1px solid rgba(255,255,255,.08);
            display:flex; align-items:center; gap:10px;
        }
        .adm-sidebar-logo span { color:var(--adm-primary); }
        .adm-sidebar-nav { flex:1; padding:16px 0; overflow-y:auto; }
        .adm-nav-section { padding:0 24px; margin-bottom:8px; font-size:10px; font-weight:600; text-transform:uppercase; letter-spacing:1px; color:rgba(255,255,255,.3); }
        .adm-nav-item {
            display:flex; align-items:center; gap:10px; padding:10px 24px;
            font-size:14px; color:var(--adm-sidebar-text); transition:all .15s; cursor:pointer;
        }
        .adm-nav-item:hover { background:rgba(255,255,255,.06); color:#fff; }
        .adm-nav-item.active { background:rgba(52,131,250,.15); color:#fff; font-weight:500; border-right:3px solid var(--adm-primary); }
        .adm-nav-item svg { width:20px; height:20px; fill:currentColor; opacity:.7; }

        /* TOPBAR */
        .adm-topbar {
            position:fixed; top:0; left:var(--adm-sidebar); right:0; height:var(--adm-topbar);
            background:#fff; border-bottom:1px solid var(--adm-gray-100);
            display:flex; align-items:center; justify-content:space-between;
            padding:0 24px; z-index:90;
        }
        .adm-topbar-title { font-size:16px; font-weight:600; }
        .adm-topbar-actions { display:flex; align-items:center; gap:12px; }
        .adm-topbar-actions a { font-size:13px; color:var(--adm-gray-600); }
        .adm-topbar-actions a:hover { color:var(--adm-primary); }

        /* MAIN CONTENT */
        .adm-main {
            margin-left:var(--adm-sidebar); margin-top:var(--adm-topbar);
            padding:24px; min-height:calc(100vh - var(--adm-topbar));
        }

        /* CARD */
        .adm-card { background:#fff; border-radius:var(--adm-radius); box-shadow:var(--adm-shadow); margin-bottom:16px; }
        .adm-card-header { padding:16px 20px; border-bottom:1px solid var(--adm-gray-100); font-weight:600; font-size:15px; display:flex; align-items:center; justify-content:space-between; }
        .adm-card-body { padding:20px; }

        /* KPI */
        .adm-kpi-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(200px,1fr)); gap:16px; margin-bottom:24px; }
        .adm-kpi { background:#fff; border-radius:var(--adm-radius); box-shadow:var(--adm-shadow); padding:20px; }
        .adm-kpi-label { font-size:12px; color:var(--adm-gray-600); text-transform:uppercase; letter-spacing:.5px; margin-bottom:4px; }
        .adm-kpi-value { font-size:28px; font-weight:700; color:var(--adm-gray-800); }
        .adm-kpi-sub { font-size:12px; color:var(--adm-gray-300); margin-top:2px; }

        /* TABLE */
        .adm-table { width:100%; border-collapse:collapse; }
        .adm-table th { text-align:left; font-size:11px; font-weight:600; text-transform:uppercase; letter-spacing:.5px; color:var(--adm-gray-600); padding:10px 16px; border-bottom:2px solid var(--adm-gray-100); }
        .adm-table td { padding:12px 16px; border-bottom:1px solid var(--adm-gray-100); font-size:13px; vertical-align:middle; }
        .adm-table tbody tr:hover { background:var(--adm-gray-50); }

        /* BADGES */
        .adm-badge { display:inline-block; padding:3px 10px; border-radius:12px; font-size:11px; font-weight:600; }
        .adm-badge-blue { background:rgba(52,131,250,.1); color:var(--adm-primary); }
        .adm-badge-green { background:rgba(0,166,80,.1); color:var(--adm-green); }
        .adm-badge-orange { background:rgba(255,119,51,.1); color:var(--adm-orange); }
        .adm-badge-red { background:rgba(229,57,53,.1); color:var(--adm-red); }
        .adm-badge-gray { background:var(--adm-gray-50); color:var(--adm-gray-600); }

        /* BUTTONS */
        .adm-btn { display:inline-flex; align-items:center; justify-content:center; gap:6px; padding:8px 16px; border:none; border-radius:6px; font-size:13px; font-weight:500; cursor:pointer; transition:all .15s; font-family:inherit; }
        .adm-btn-primary { background:var(--adm-primary); color:#fff; }
        .adm-btn-primary:hover { background:var(--adm-primary-dark); }
        .adm-btn-light { background:var(--adm-gray-50); color:var(--adm-gray-700); border:1px solid var(--adm-gray-200); }
        .adm-btn-light:hover { background:var(--adm-gray-100); }
        .adm-btn-success { background:var(--adm-green); color:#fff; }
        .adm-btn-success:hover { background:#009544; }

        /* FORM */
        .adm-input { width:100%; padding:8px 12px; border:1px solid var(--adm-gray-200); border-radius:6px; font-size:13px; font-family:inherit; outline:none; transition:border-color .15s; }
        .adm-input:focus { border-color:var(--adm-primary); box-shadow:0 0 0 3px rgba(52,131,250,.1); }
        .adm-select { appearance:none; background:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath d='M6 8L1 3h10z' fill='%23666'/%3E%3C/svg%3E") no-repeat right 10px center; padding-right:32px; }

        /* UTILITIES */
        .text-muted { color:var(--adm-gray-600); }
        .text-xs { font-size:12px; }
        .text-sm { font-size:13px; }
        .d-flex { display:flex; }
        .gap-8 { gap:8px; }
        .gap-12 { gap:12px; }
        .gap-16 { gap:16px; }
        .mb-8 { margin-bottom:8px; }
        .mb-16 { margin-bottom:16px; }
        .mb-24 { margin-bottom:24px; }
        .mt-16 { margin-top:16px; }

        /* MOBILE */
        .adm-menu-toggle { display:none; background:none; border:none; cursor:pointer; }
        @media(max-width:900px) {
            .adm-sidebar { transform:translateX(-100%); }
            .adm-sidebar.open { transform:translateX(0); }
            .adm-topbar { left:0; }
            .adm-main { margin-left:0; }
            .adm-menu-toggle { display:block; }
        }
    </style>
</head>
<body>
    {{-- SIDEBAR --}}
    <aside class="adm-sidebar" id="sidebar">
        <div class="adm-sidebar-logo">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="#3483fa"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-7 3c1.93 0 3.5 1.57 3.5 3.5S13.93 13 12 13s-3.5-1.57-3.5-3.5S10.07 6 12 6zm7 13H5v-.23c0-.62.28-1.2.76-1.58C7.47 15.82 9.64 15 12 15s4.53.82 6.24 2.19c.48.38.76.97.76 1.58V19z"/></svg>
            Multi<span>Loja</span>
        </div>
        <nav class="adm-sidebar-nav">
            <div class="adm-nav-section" style="margin-top:8px">Principal</div>
            <a href="{{ route('admin.dashboard') }}" class="adm-nav-item {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24"><path d="M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z"/></svg>
                Dashboard
            </a>
            <a href="{{ route('admin.products.index') }}" class="adm-nav-item {{ request()->routeIs('admin.products.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24"><path d="M18 2H6c-1.1 0-2 .9-2 2v16c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2zm-1 14H7v-2h10v2zm0-4H7v-2h10v2zm0-4H7V6h10v2z"/></svg>
                Produtos
            </a>
            <a href="{{ route('admin.store-categories.index') }}" class="adm-nav-item {{ request()->routeIs('admin.store-categories.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24"><path d="M10 10.02h5V21h-5zM17 21h3c1.1 0 2-.9 2-2v-9h-5v11zm3-18H5c-1.1 0-2 .9-2 2v3h19V5c0-1.1-.9-2-2-2zM3 19c0 1.1.9 2 2 2h3V10H3v9z"/></svg>
                Categorias
            </a>
            <a href="{{ route('admin.inventory.index') }}" class="adm-nav-item {{ request()->routeIs('admin.inventory.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24"><path d="M20 2H4c-1 0-2 .9-2 2v3.01c0 .72.43 1.34 1 1.69V20c0 1.1 1.1 2 2 2h14c.9 0 2-.9 2-2V8.7c.57-.35 1-.97 1-1.69V4c0-1.1-1-2-2-2zm-5 12H9v-2h6v2zm5-7H4V4h16v3z"/></svg>
                Estoque
            </a>

            <div class="adm-nav-section" style="margin-top:20px">Vendas</div>
            <a href="{{ route('admin.orders.index') }}" class="adm-nav-item {{ request()->routeIs('admin.orders.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24"><path d="M18 17H6v-2h12v2zm0-4H6v-2h12v2zm0-4H6V7h12v2zM3 22l1.5-1.5L6 22l1.5-1.5L9 22l1.5-1.5L12 22l1.5-1.5L15 22l1.5-1.5L18 22l1.5-1.5L21 22V2l-1.5 1.5L18 2l-1.5 1.5L15 2l-1.5 1.5L12 2l-1.5 1.5L9 2 7.5 3.5 6 2 4.5 3.5 3 2v20z"/></svg>
                Pedidos
            </a>

            <div class="adm-nav-section" style="margin-top:20px">Operação</div>
            <a href="{{ route('admin.suppliers.index') }}" class="adm-nav-item {{ request()->routeIs('admin.suppliers.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24"><path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5s-3 1.34-3 3 1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5C15 14.17 10.33 13 8 13zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.98 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/></svg>
                Fornecedores
            </a>
            <a href="{{ route('admin.shipping.index') }}" class="adm-nav-item {{ request()->routeIs('admin.shipping.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24"><path d="M20 8h-3V4H3c-1.1 0-2 .9-2 2v11h2a3 3 0 006 0h6a3 3 0 006 0h2v-5l-3-4zM6 18.5A1.5 1.5 0 117.5 17 1.5 1.5 0 016 18.5zM19.5 17a1.5 1.5 0 11-1.5 1.5 1.5 1.5 0 011.5-1.5zM17 10V9.5h2.2l1.5 2H17z"/></svg>
                Frete
            </a>
            <a href="{{ route('admin.logs.index') }}" class="adm-nav-item {{ request()->routeIs('admin.logs.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24"><path d="M3 5h18v2H3V5zm0 6h18v2H3v-2zm0 6h12v2H3v-2z"/></svg>
                Logs
            </a>

            <div class="adm-nav-section" style="margin-top:20px">Configuração</div>
            <a href="{{ route('admin.settings.index') }}" class="adm-nav-item {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24"><path d="M19.14,12.94c0.04-0.3,0.06-0.61,0.06-0.94c0-0.32-0.02-0.64-0.07-0.94l2.03-1.58c0.18-0.14,0.23-0.41,0.12-0.61 l-1.92-3.32c-0.12-0.22-0.37-0.29-0.59-0.22l-2.39,0.96c-0.5-0.38-1.03-0.7-1.62-0.94L14.4,2.81c-0.04-0.24-0.24-0.41-0.48-0.41 h-3.84c-0.24,0-0.43,0.17-0.47,0.41L9.25,5.35C8.66,5.59,8.12,5.92,7.63,6.29L5.24,5.33c-0.22-0.08-0.47,0-0.59,0.22L2.74,8.87 C2.62,9.08,2.66,9.34,2.86,9.48l2.03,1.58C4.84,11.36,4.8,11.69,4.8,12s0.02,0.64,0.07,0.94l-2.03,1.58 c-0.18,0.14-0.23,0.41-0.12,0.61l1.92,3.32c0.12,0.22,0.37,0.29,0.59,0.22l2.39-0.96c0.5,0.38,1.03,0.7,1.62,0.94l0.36,2.54 c0.05,0.24,0.24,0.41,0.48,0.41h3.84c0.24,0,0.44-0.17,0.47-0.41l0.36-2.54c0.59-0.24,1.13-0.56,1.62-0.94l2.39,0.96 c0.22,0.08,0.47,0,0.59-0.22l1.92-3.32c0.12-0.22,0.07-0.47-0.12-0.61L19.14,12.94z M12,15.6c-1.98,0-3.6-1.62-3.6-3.6 s1.62-3.6,3.6-3.6s3.6,1.62,3.6,3.6S13.98,15.6,12,15.6z"/></svg>
                Configurações
            </a>

            <div class="adm-nav-section" style="margin-top:20px">Links</div>
            <a href="{{ route('storefront.home') }}" class="adm-nav-item" target="_blank">
                <svg viewBox="0 0 24 24"><path d="M19 19H5V5h7V3H5c-1.11 0-2 .9-2 2v14c0 1.1.89 2 2 2h14c1.1 0 2-.9 2-2v-7h-2v7zM14 3v2h3.59l-9.83 9.83 1.41 1.41L19 6.41V10h2V3h-7z"/></svg>
                Ver loja
            </a>
        </nav>
    </aside>

    {{-- TOPBAR --}}
    <header class="adm-topbar">
        <div class="d-flex gap-12" style="align-items:center">
            <button class="adm-menu-toggle" onclick="document.getElementById('sidebar').classList.toggle('open')">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="var(--adm-gray-700)"><path d="M3 18h18v-2H3v2zm0-5h18v-2H3v2zm0-7v2h18V6H3z"/></svg>
            </button>
            <span class="adm-topbar-title">@yield('page-title', 'Admin')</span>
        </div>
        <div class="adm-topbar-actions">
            <a href="{{ route('storefront.home') }}" target="_blank">🏪 Loja</a>
        </div>
    </header>

    {{-- MAIN --}}
    <main class="adm-main">
        @if(session('success'))
            <div style="padding:12px 16px;background:rgba(0,166,80,.08);border:1px solid rgba(0,166,80,.2);border-radius:var(--adm-radius);color:var(--adm-green);margin-bottom:16px;font-size:13px">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div style="padding:12px 16px;background:rgba(229,57,53,.08);border:1px solid rgba(229,57,53,.2);border-radius:var(--adm-radius);color:var(--adm-red);margin-bottom:16px;font-size:13px">{{ session('error') }}</div>
        @endif
        @yield('content')
    </main>

    @stack('scripts')
</body>
</html>
