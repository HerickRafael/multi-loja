<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#ffffff">
    <title>@yield('title', 'Multiloja — Seu marketplace de moda íntima')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --ml-primary:#2563eb;--ml-primary-dark:#1d4ed8;--ml-primary-light:#eff6ff;--ml-primary-50:#dbeafe;
            --ml-green:#16a34a;--ml-green-light:#f0fdf4;--ml-green-dark:#15803d;
            --ml-red:#ef4444;--ml-red-light:#fef2f2;
            --ml-orange:#f97316;--ml-orange-light:#fff7ed;
            --ml-yellow:#fbbf24;
            --ml-gray-50:#f9fafb;--ml-gray-100:#f3f4f6;--ml-gray-200:#e5e7eb;--ml-gray-300:#d1d5db;
            --ml-gray-400:#9ca3af;--ml-gray-500:#6b7280;--ml-gray-600:#4b5563;--ml-gray-700:#374151;
            --ml-gray-800:#1f2937;--ml-gray-900:#111827;
            --ml-white:#fff;--ml-bg:#f3f4f6;
            --ml-shadow-xs:0 1px 2px rgba(0,0,0,.05);
            --ml-shadow-sm:0 1px 3px rgba(0,0,0,.07),0 1px 2px rgba(0,0,0,.04);
            --ml-shadow-md:0 4px 6px -1px rgba(0,0,0,.07),0 2px 4px -2px rgba(0,0,0,.05);
            --ml-shadow-lg:0 10px 15px -3px rgba(0,0,0,.08),0 4px 6px -4px rgba(0,0,0,.04);
            --ml-shadow-xl:0 20px 25px -5px rgba(0,0,0,.08),0 8px 10px -6px rgba(0,0,0,.04);
            --ml-radius-sm:6px;--ml-radius-md:10px;--ml-radius-lg:14px;--ml-radius-xl:20px;
            --ml-max-width:1280px;
            --ml-font:'Inter',-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;
            --ml-transition:cubic-bezier(.4,0,.2,1);

            /* legacy aliases */
            --ml-blue:var(--ml-primary);--ml-blue-dark:var(--ml-primary-dark);--ml-blue-light:var(--ml-primary-light);
        }
        *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
        html{scroll-behavior:smooth;-webkit-font-smoothing:antialiased;-moz-osx-font-smoothing:grayscale}
        body{font-family:var(--ml-font);font-size:14px;line-height:1.5;color:var(--ml-gray-900);background:var(--ml-bg);min-height:100vh;min-height:100dvh;display:flex;flex-direction:column}
        a{color:var(--ml-primary);text-decoration:none;transition:color .15s var(--ml-transition)}a:hover{color:var(--ml-primary-dark)}
        img{max-width:100%;height:auto;display:block}

        /* ── Header ──────────────────────────────────── */
        .ml-header{background:var(--ml-white);position:sticky;top:0;z-index:100;border-bottom:1px solid var(--ml-gray-200);backdrop-filter:blur(12px);background:rgba(255,255,255,.92)}
        .ml-header-inner{max-width:var(--ml-max-width);margin:0 auto;padding:12px 16px;display:flex;align-items:center;gap:12px}
        .ml-logo{font-size:22px;font-weight:800;color:var(--ml-gray-900);text-decoration:none;white-space:nowrap;letter-spacing:-.6px}
        .ml-logo:hover{text-decoration:none;color:var(--ml-gray-900)}
        .ml-logo span{color:var(--ml-primary)}

        .ml-search-bar{flex:1;max-width:560px;position:relative}
        .ml-search-bar form{display:flex}
        .ml-search-bar input{flex:1;height:42px;padding:0 16px;border:1.5px solid var(--ml-gray-200);border-radius:var(--ml-radius-lg) 0 0 var(--ml-radius-lg);font-size:14px;font-family:var(--ml-font);background:var(--ml-gray-50);outline:none;transition:all .2s var(--ml-transition)}
        .ml-search-bar input::placeholder{color:var(--ml-gray-400)}
        .ml-search-bar input:focus{border-color:var(--ml-primary);background:var(--ml-white);box-shadow:0 0 0 3px rgba(37,99,235,.1)}
        .ml-search-bar button{width:46px;height:42px;border:1.5px solid var(--ml-gray-200);border-left:none;background:var(--ml-white);border-radius:0 var(--ml-radius-lg) var(--ml-radius-lg) 0;cursor:pointer;display:flex;align-items:center;justify-content:center;transition:all .15s}
        .ml-search-bar button:hover{background:var(--ml-primary);border-color:var(--ml-primary)}
        .ml-search-bar button:hover svg{fill:var(--ml-white)}
        .ml-search-bar button svg{width:18px;height:18px;fill:var(--ml-gray-500);transition:fill .15s}

        .ml-header-nav{display:flex;align-items:center;gap:4px;margin-left:auto}
        .ml-header-link{position:relative;display:flex;align-items:center;gap:6px;padding:8px 14px;border-radius:var(--ml-radius-md);font-size:13px;font-weight:500;color:var(--ml-gray-700);text-decoration:none;white-space:nowrap;transition:all .15s var(--ml-transition)}
        .ml-header-link:hover{background:var(--ml-gray-100);text-decoration:none;color:var(--ml-gray-900)}
        .ml-header-link svg{width:22px;height:22px}
        .ml-cart-badge{position:absolute;top:2px;right:4px;background:var(--ml-primary);color:#fff;font-size:10px;font-weight:700;min-width:18px;height:18px;border-radius:9px;display:inline-flex;align-items:center;justify-content:center;padding:0 5px;box-shadow:0 2px 4px rgba(37,99,235,.3)}

        .ml-user-menu{position:relative}
        .ml-user-trigger{cursor:pointer;background:none;border:none;font-family:inherit}
        .ml-user-dropdown{display:none;position:absolute;right:0;top:calc(100% + 6px);min-width:200px;background:var(--ml-white);border-radius:var(--ml-radius-lg);box-shadow:0 8px 24px rgba(0,0,0,.12);border:1px solid var(--ml-gray-100);padding:6px;z-index:1000}
        .ml-user-menu.open .ml-user-dropdown{display:block}
        .ml-dropdown-item{display:flex;align-items:center;gap:10px;padding:9px 12px;border-radius:var(--ml-radius-md);font-size:13px;font-weight:500;color:var(--ml-gray-700);text-decoration:none;transition:all .15s;background:none;border:none;width:100%;font-family:inherit;cursor:pointer}
        .ml-dropdown-item:hover{background:var(--ml-gray-50);color:var(--ml-gray-900);text-decoration:none}
        .ml-dropdown-admin{color:var(--ml-primary)}
        .ml-dropdown-admin:hover{background:rgba(37,99,235,.06)}
        .ml-dropdown-logout{color:var(--ml-error)}
        .ml-dropdown-logout:hover{background:rgba(239,68,68,.06)}
        .ml-dropdown-sep{height:1px;background:var(--ml-gray-100);margin:4px 0}

        .ml-subheader{background:var(--ml-white);border-bottom:1px solid var(--ml-gray-100)}
        .ml-subheader-inner{max-width:var(--ml-max-width);margin:0 auto;padding:0 16px;display:flex;align-items:center;gap:2px;overflow-x:auto;scrollbar-width:none;-webkit-overflow-scrolling:touch}
        .ml-subheader-inner::-webkit-scrollbar{display:none}
        .ml-cat-link{padding:10px 14px;font-size:13px;color:var(--ml-gray-600);white-space:nowrap;text-decoration:none;border-bottom:2px solid transparent;transition:all .2s var(--ml-transition);font-weight:500}
        .ml-cat-link:hover{color:var(--ml-primary);text-decoration:none;border-bottom-color:var(--ml-primary)}
        .ml-cat-link.active{color:var(--ml-primary);font-weight:600;border-bottom-color:var(--ml-primary)}

        .ml-main{max-width:var(--ml-max-width);margin:0 auto;padding:20px 16px;width:100%}

        /* ── Cards ────────────────────────────────────── */
        .ml-card{background:var(--ml-white);border-radius:var(--ml-radius-lg);box-shadow:var(--ml-shadow-sm);overflow:hidden;border:1px solid var(--ml-gray-100)}
        .ml-card-body{padding:20px}
        .ml-card-section{padding:20px;border-bottom:1px solid var(--ml-gray-100)}
        .ml-card-section:last-child{border-bottom:none}

        .ml-breadcrumb{display:flex;align-items:center;gap:6px;font-size:12px;color:var(--ml-gray-400);padding:8px 0 16px;flex-wrap:wrap}
        .ml-breadcrumb a{color:var(--ml-gray-500);transition:color .15s}.ml-breadcrumb a:hover{color:var(--ml-primary)}
        .ml-breadcrumb .sep{color:var(--ml-gray-300)}

        /* ── Product Grid ─────────────────────────────── */
        .ml-product-grid{display:grid;grid-template-columns:repeat(2,1fr);gap:10px}
        @media(min-width:600px){.ml-product-grid{grid-template-columns:repeat(3,1fr);gap:14px}}
        @media(min-width:900px){.ml-product-grid{grid-template-columns:repeat(4,1fr);gap:16px}}
        @media(min-width:1100px){.ml-product-grid{grid-template-columns:repeat(5,1fr);gap:16px}}

        .ml-product-card{background:var(--ml-white);border-radius:var(--ml-radius-lg);border:1px solid var(--ml-gray-100);overflow:hidden;transition:all .25s var(--ml-transition);display:flex;flex-direction:column}
        .ml-product-card:hover{box-shadow:var(--ml-shadow-lg);border-color:var(--ml-gray-200);transform:translateY(-2px)}
        .ml-product-card-img{aspect-ratio:1;overflow:hidden;background:var(--ml-white);display:flex;align-items:center;justify-content:center;position:relative}
        .ml-product-card-img img{width:100%;height:100%;object-fit:contain;transition:transform .4s var(--ml-transition);padding:16px}
        .ml-product-card:hover .ml-product-card-img img{transform:scale(1.06)}
        .ml-product-card-body{padding:12px 14px 16px;flex:1;display:flex;flex-direction:column;border-top:1px solid var(--ml-gray-50)}
        .ml-product-card-title{font-size:13px;font-weight:400;color:var(--ml-gray-700);line-height:1.4;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;margin-bottom:10px;min-height:2.8em}
        .ml-product-card-title a{color:inherit;text-decoration:none}.ml-product-card-title a:hover{color:var(--ml-primary);text-decoration:none}

        .ml-price-current{font-size:22px;font-weight:700;color:var(--ml-gray-900);line-height:1.2}
        .ml-price-current .cents{font-size:13px;vertical-align:super;font-weight:600}
        .ml-price-original{font-size:12px;color:var(--ml-gray-400);text-decoration:line-through;margin-bottom:2px}
        .ml-price-discount{font-size:11px;font-weight:700;color:var(--ml-green);margin-left:6px;background:var(--ml-green-light);padding:1px 6px;border-radius:4px}
        .ml-installments{font-size:11px;color:var(--ml-gray-500);margin-top:4px}
        .ml-installments strong{color:var(--ml-green);font-weight:600}
        .ml-pix-label{font-size:11px;font-weight:600;color:var(--ml-green);margin-top:2px;display:flex;align-items:center;gap:4px}
        .ml-free-shipping{display:inline-flex;align-items:center;gap:4px;font-size:11px;font-weight:600;color:var(--ml-green);margin-top:8px;padding:3px 8px;background:var(--ml-green-light);border-radius:4px}
        .ml-free-shipping svg{width:14px;height:14px;fill:var(--ml-green)}

        .ml-product-list-item{background:var(--ml-white);border-bottom:1px solid var(--ml-gray-100);display:flex;gap:16px;padding:16px;transition:background .15s}
        .ml-product-list-item:first-child{border-radius:var(--ml-radius-lg) var(--ml-radius-lg) 0 0}
        .ml-product-list-item:last-child{border-radius:0 0 var(--ml-radius-lg) var(--ml-radius-lg);border-bottom:none}
        .ml-product-list-item:only-child{border-radius:var(--ml-radius-lg)}
        .ml-product-list-item:hover{background:var(--ml-gray-50)}
        .ml-product-list-img{width:160px;min-width:160px;aspect-ratio:1;background:var(--ml-gray-50);border-radius:var(--ml-radius-md);overflow:hidden;display:flex;align-items:center;justify-content:center}
        .ml-product-list-img img{width:100%;height:100%;object-fit:contain;padding:8px}
        .ml-product-list-body{flex:1;display:flex;flex-direction:column;justify-content:center}

        /* ── Buttons ──────────────────────────────────── */
        .ml-btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:12px 24px;font-size:15px;font-weight:600;font-family:var(--ml-font);border:none;border-radius:var(--ml-radius-md);cursor:pointer;text-decoration:none;transition:all .2s var(--ml-transition);white-space:nowrap;line-height:1;-webkit-tap-highlight-color:transparent}
        .ml-btn:hover{text-decoration:none;transform:translateY(-1px)}
        .ml-btn:active{transform:translateY(0)}
        .ml-btn-primary{background:var(--ml-primary);color:var(--ml-white);box-shadow:0 1px 3px rgba(37,99,235,.3)}.ml-btn-primary:hover{background:var(--ml-primary-dark);color:var(--ml-white);box-shadow:0 4px 12px rgba(37,99,235,.3)}
        .ml-btn-secondary{background:var(--ml-primary-light);color:var(--ml-primary)}.ml-btn-secondary:hover{background:var(--ml-primary-50);color:var(--ml-primary-dark)}
        .ml-btn-light{background:var(--ml-white);color:var(--ml-primary);border:1.5px solid var(--ml-primary)}.ml-btn-light:hover{background:var(--ml-primary-light)}
        .ml-btn-success{background:var(--ml-green);color:var(--ml-white);box-shadow:0 1px 3px rgba(22,163,74,.3)}.ml-btn-success:hover{background:var(--ml-green-dark);color:var(--ml-white)}
        .ml-btn-sm{padding:8px 16px;font-size:13px}
        .ml-btn-full{width:100%}
        .ml-btn-round{border-radius:100px}

        .ml-badge{display:inline-flex;align-items:center;gap:4px;padding:3px 8px;font-size:11px;font-weight:600;border-radius:6px;letter-spacing:.2px}
        .ml-badge-blue{background:var(--ml-primary-light);color:var(--ml-primary)}
        .ml-badge-green{background:var(--ml-green-light);color:var(--ml-green)}
        .ml-badge-red{background:var(--ml-red-light);color:var(--ml-red)}
        .ml-badge-orange{background:var(--ml-orange-light);color:var(--ml-orange)}
        .ml-badge-gray{background:var(--ml-gray-100);color:var(--ml-gray-600)}

        /* ── Forms ────────────────────────────────────── */
        .ml-input,.ml-select,.ml-textarea{width:100%;height:46px;padding:0 14px;border:1.5px solid var(--ml-gray-200);border-radius:var(--ml-radius-md);font-size:14px;font-family:var(--ml-font);color:var(--ml-gray-900);background:var(--ml-white);outline:none;transition:all .2s var(--ml-transition)}
        .ml-input:focus,.ml-select:focus,.ml-textarea:focus{border-color:var(--ml-primary);box-shadow:0 0 0 3px rgba(37,99,235,.1)}
        .ml-input.error,.ml-select.error,.ml-textarea.error{border-color:var(--ml-red)}
        .ml-textarea{height:auto;min-height:80px;padding:12px 14px;resize:vertical}
        .ml-select{appearance:none;background-image:url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3e%3cpath fill='%236b7280' d='M6 8L1 3h10z'/%3e%3c/svg%3e");background-repeat:no-repeat;background-position:right 14px center;padding-right:36px}

        .ml-label{display:block;font-size:13px;font-weight:600;color:var(--ml-gray-700);margin-bottom:6px}
        .ml-field{margin-bottom:16px}
        .ml-field-error{font-size:12px;color:var(--ml-red);margin-top:4px}
        .ml-field-row{display:grid;grid-template-columns:1fr 1fr;gap:12px}
        .ml-field-row-3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px}

        /* ── Alerts ───────────────────────────────────── */
        .ml-alert{padding:14px 16px;border-radius:var(--ml-radius-md);font-size:14px;margin-bottom:16px;display:flex;align-items:flex-start;gap:10px;border:1px solid transparent}
        .ml-alert-success{background:var(--ml-green-light);color:var(--ml-green-dark);border-color:rgba(22,163,74,.15)}
        .ml-alert-error{background:var(--ml-red-light);color:var(--ml-red);border-color:rgba(239,68,68,.15)}
        .ml-alert-info{background:var(--ml-primary-light);color:var(--ml-primary);border-color:rgba(37,99,235,.15)}
        .ml-alert-warning{background:var(--ml-orange-light);color:var(--ml-orange);border-color:rgba(249,115,22,.15)}

        /* ── Pagination ──────────────────────────────── */
        .ml-pagination{display:flex;align-items:center;justify-content:center;gap:4px;padding:24px 0}
        .ml-pagination a,.ml-pagination span{display:inline-flex;align-items:center;justify-content:center;min-width:38px;height:38px;padding:0 8px;border-radius:var(--ml-radius-md);font-size:14px;font-weight:500;color:var(--ml-primary);text-decoration:none;transition:all .15s}
        .ml-pagination a:hover{background:var(--ml-primary-light);text-decoration:none}
        .ml-pagination .current{background:var(--ml-primary);color:var(--ml-white);font-weight:600;box-shadow:0 1px 3px rgba(37,99,235,.3)}
        .ml-pagination .disabled{color:var(--ml-gray-300);pointer-events:none}

        /* ── QTY / Radio ─────────────────────────────── */
        .ml-qty{display:inline-flex;align-items:center;border:1.5px solid var(--ml-gray-200);border-radius:var(--ml-radius-md);overflow:hidden}
        .ml-qty button{width:40px;height:40px;border:none;background:var(--ml-gray-50);cursor:pointer;font-size:18px;color:var(--ml-primary);display:flex;align-items:center;justify-content:center;transition:background .15s;-webkit-tap-highlight-color:transparent}
        .ml-qty button:hover{background:var(--ml-gray-200)}
        .ml-qty button:active{background:var(--ml-gray-300)}
        .ml-qty input{width:48px;height:40px;border:none;text-align:center;font-size:15px;font-weight:600;font-family:var(--ml-font);outline:none;-moz-appearance:textfield}
        .ml-qty input::-webkit-inner-spin-button,.ml-qty input::-webkit-outer-spin-button{-webkit-appearance:none}

        .ml-radio-option{display:flex;align-items:center;gap:12px;padding:14px 16px;border:1.5px solid var(--ml-gray-200);border-radius:var(--ml-radius-md);cursor:pointer;transition:all .2s var(--ml-transition);margin-bottom:8px}
        .ml-radio-option:hover{border-color:var(--ml-primary)}
        .ml-radio-option:has(input:checked){border-color:var(--ml-primary);background:var(--ml-primary-light)}
        .ml-radio-option input[type="radio"]{accent-color:var(--ml-primary);width:18px;height:18px}

        /* ── Section / Divider ───────────────────────── */
        .ml-divider{border:none;border-top:1px solid var(--ml-gray-200);margin:16px 0}
        .ml-section-title{font-size:20px;font-weight:700;color:var(--ml-gray-900);margin-bottom:16px;letter-spacing:-.3px}
        .ml-section-subtitle{font-size:14px;color:var(--ml-gray-500);margin-top:-12px;margin-bottom:16px}

        .ml-status{display:inline-flex;align-items:center;gap:4px;font-size:12px;font-weight:600}
        .ml-status-paid{color:var(--ml-green)}.ml-status-pending{color:var(--ml-orange)}.ml-status-canceled{color:var(--ml-red)}.ml-status-shipped{color:var(--ml-primary)}

        .ml-empty{text-align:center;padding:48px 20px}
        .ml-empty svg{width:80px;height:80px;fill:var(--ml-gray-300);margin-bottom:16px}
        .ml-empty h3{font-size:20px;font-weight:600;color:var(--ml-gray-700);margin-bottom:8px}
        .ml-empty p{color:var(--ml-gray-500);font-size:14px;margin-bottom:20px}

        /* ── Footer ───────────────────────────────────── */
        .ml-footer{background:var(--ml-white);border-top:1px solid var(--ml-gray-200);margin-top:auto}
        .ml-footer-inner{max-width:var(--ml-max-width);margin:0 auto;padding:28px 16px;display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap}
        .ml-footer-copy{font-size:12px;color:var(--ml-gray-400)}
        .ml-footer-links{display:flex;gap:20px}.ml-footer-links a{font-size:13px;color:var(--ml-gray-500);font-weight:500;transition:color .15s}.ml-footer-links a:hover{color:var(--ml-primary)}

        /* ── Two-col / Sidebar ────────────────────────── */
        .ml-two-col{display:grid;grid-template-columns:1fr;gap:16px;align-items:start}
        @media(min-width:900px){.ml-two-col{grid-template-columns:1fr 380px}}

        .ml-with-sidebar{display:grid;grid-template-columns:1fr;gap:16px;align-items:start}
        @media(min-width:900px){.ml-with-sidebar{grid-template-columns:240px 1fr}}

        .ml-sidebar{position:sticky;top:100px}
        .ml-sidebar-title{font-size:15px;font-weight:700;color:var(--ml-gray-800);margin-bottom:12px}
        .ml-sidebar-list{list-style:none}
        .ml-sidebar-list li{margin-bottom:2px}
        .ml-sidebar-list a{display:flex;align-items:center;justify-content:space-between;padding:9px 12px;font-size:14px;color:var(--ml-gray-600);text-decoration:none;border-radius:var(--ml-radius-sm);transition:all .15s}
        .ml-sidebar-list a:hover{background:var(--ml-gray-50);text-decoration:none;color:var(--ml-gray-800)}
        .ml-sidebar-list a.active{color:var(--ml-primary);font-weight:600;background:var(--ml-primary-light)}
        .ml-sidebar-count{font-size:12px;color:var(--ml-gray-400)}

        /* ── Timeline ─────────────────────────────────── */
        .ml-timeline{position:relative;padding-left:24px}
        .ml-timeline::before{content:'';position:absolute;left:7px;top:4px;bottom:4px;width:2px;background:var(--ml-gray-200)}
        .ml-timeline-item{position:relative;padding-bottom:20px}.ml-timeline-item:last-child{padding-bottom:0}
        .ml-timeline-dot{position:absolute;left:-20px;top:4px;width:12px;height:12px;border-radius:50%;background:var(--ml-primary);border:2px solid var(--ml-white);box-shadow:0 0 0 2px var(--ml-primary)}
        .ml-timeline-title{font-weight:600;font-size:14px;color:var(--ml-gray-800)}
        .ml-timeline-desc{font-size:13px;color:var(--ml-gray-600);margin-top:2px}
        .ml-timeline-time{font-size:12px;color:var(--ml-gray-400);margin-top:4px}

        /* ── Table ────────────────────────────────────── */
        .ml-table{width:100%;border-collapse:collapse}
        .ml-table th{text-align:left;padding:12px 16px;font-size:12px;font-weight:600;color:var(--ml-gray-500);text-transform:uppercase;letter-spacing:.5px;border-bottom:1px solid var(--ml-gray-200);background:var(--ml-gray-50)}
        .ml-table td{padding:14px 16px;font-size:14px;border-bottom:1px solid var(--ml-gray-100);vertical-align:middle}
        .ml-table tbody tr{transition:background .15s}.ml-table tbody tr:hover{background:var(--ml-gray-50)}

        /* ── Skeleton / Loading ───────────────────────── */
        @keyframes ml-shimmer{0%{background-position:-200% 0}100%{background-position:200% 0}}
        .ml-skeleton{background:linear-gradient(90deg,var(--ml-gray-100) 25%,var(--ml-gray-50) 50%,var(--ml-gray-100) 75%);background-size:200% 100%;animation:ml-shimmer 1.5s ease-in-out infinite;border-radius:var(--ml-radius-sm)}
        .ml-skeleton-text{height:14px;margin-bottom:8px;width:80%}
        .ml-skeleton-text:last-child{width:60%}
        .ml-skeleton-box{height:48px}

        /* ── Utilities ────────────────────────────────── */
        .d-flex{display:flex}.align-center{align-items:center}.justify-between{justify-content:space-between}
        .gap-4{gap:4px}.gap-8{gap:8px}.gap-12{gap:12px}.gap-16{gap:16px}.gap-24{gap:24px}
        .flex-1{flex:1}.flex-col{flex-direction:column}.flex-wrap{flex-wrap:wrap}
        .mt-4{margin-top:4px}.mt-8{margin-top:8px}.mt-12{margin-top:12px}.mt-16{margin-top:16px}.mt-24{margin-top:24px}
        .mb-8{margin-bottom:8px}.mb-16{margin-bottom:16px}.mb-24{margin-bottom:24px}
        .p-16{padding:16px}.p-20{padding:20px}.p-24{padding:24px}
        .text-center{text-align:center}.text-sm{font-size:13px}.text-xs{font-size:12px}
        .text-muted{color:var(--ml-gray-500)}.text-success{color:var(--ml-green)}.text-danger{color:var(--ml-red)}
        .fw-500{font-weight:500}.fw-600{font-weight:600}
        .truncate{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}

        /* ── Mobile-first responsive ─────────────────── */
        @media(max-width:768px){
            .ml-header-inner{flex-wrap:wrap;padding:10px 12px}
            .ml-search-bar{order:3;flex-basis:100%;max-width:100%}
            .ml-header-link span{display:none}
            .ml-field-row,.ml-field-row-3{grid-template-columns:1fr}
        }
        @media(max-width:600px){
            .ml-main{padding:12px}
            .ml-product-card-body{padding:10px 12px 14px}
            .ml-product-card-title{font-size:12px;min-height:2.4em}
            .ml-price-current{font-size:18px}
            .ml-section-title{font-size:18px}
        }
    </style>
    @yield('head')
</head>
<body>
    @php
        $headerCart = null;
        $headerCartCount = 0;
        try {
            $headerCartService = app(\App\Services\Checkout\CartService::class);
            $headerCart = $headerCartService->currentCart();
            $headerCartCount = $headerCart->itemCount();
        } catch (\Throwable $e) {}
        $navCategories = \App\Models\StoreCategory::withCount(['products' => fn($q) => $q->where('active', true)])
            ->where('active', true)
            ->orderBy('position')
            ->get()
            ->filter(fn($c) => $c->products_count > 0)
            ->take(10);
    @endphp

    <header class="ml-header">
        <div class="ml-header-inner">
            <a href="{{ route('storefront.home') }}" class="ml-logo">Multi<span>loja</span></a>
            <div class="ml-search-bar">
                <form action="{{ route('storefront.products.index') }}" method="GET">
                    <input type="text" name="q" placeholder="Buscar produtos..." value="{{ request('q') }}" autocomplete="off">
                    <button type="submit"><svg viewBox="0 0 24 24"><path d="M15.5 14h-.79l-.28-.27A6.47 6.47 0 0 0 16 9.5 6.5 6.5 0 1 0 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z"/></svg></button>
                </form>
            </div>
            <nav class="ml-header-nav">
                @auth
                    <div class="ml-user-menu">
                        <button class="ml-header-link ml-user-trigger" onclick="this.parentElement.classList.toggle('open')">
                            <svg viewBox="0 0 24 24"><path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z" fill="currentColor"/></svg>
                            <span>{{ Str::before(Auth::user()->name, ' ') }}</span>
                            <svg width="12" height="12" viewBox="0 0 24 24" style="margin-left:-2px"><path d="M7 10l5 5 5-5z" fill="currentColor"/></svg>
                        </button>
                        <div class="ml-user-dropdown">
                            <a href="{{ route('account.index') }}" class="ml-dropdown-item">
                                <svg width="16" height="16" viewBox="0 0 24 24"><path d="M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z" fill="currentColor"/></svg>
                                Minha Conta
                            </a>
                            <a href="{{ route('account.orders') }}" class="ml-dropdown-item">
                                <svg width="16" height="16" viewBox="0 0 24 24"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-5 14H7v-2h7v2zm3-4H7v-2h10v2zm0-4H7V7h10v2z" fill="currentColor"/></svg>
                                Meus Pedidos
                            </a>
                            <a href="{{ route('account.profile') }}" class="ml-dropdown-item">
                                <svg width="16" height="16" viewBox="0 0 24 24"><path d="M19.14 12.94c.04-.31.06-.63.06-.94 0-.32-.02-.64-.07-.94l2.03-1.58a.49.49 0 00.12-.61l-1.92-3.32a.49.49 0 00-.59-.22l-2.39.96c-.5-.38-1.03-.7-1.62-.94l-.36-2.54a.484.484 0 00-.48-.41h-3.84c-.24 0-.43.17-.47.41l-.36 2.54c-.59.24-1.13.57-1.62.94l-2.39-.96c-.22-.08-.47 0-.59.22L2.74 8.87c-.12.21-.08.47.12.61l2.03 1.58c-.05.3-.07.62-.07.94s.02.64.07.94l-2.03 1.58a.49.49 0 00-.12.61l1.92 3.32c.12.22.37.29.59.22l2.39-.96c.5.38 1.03.7 1.62.94l.36 2.54c.05.24.24.41.48.41h3.84c.24 0 .44-.17.47-.41l.36-2.54c.59-.24 1.13-.56 1.62-.94l2.39.96c.22.08.47 0 .59-.22l1.92-3.32c.12-.22.07-.47-.12-.61l-2.01-1.58zM12 15.6c-1.98 0-3.6-1.62-3.6-3.6s1.62-3.6 3.6-3.6 3.6 1.62 3.6 3.6-1.62 3.6-3.6 3.6z" fill="currentColor"/></svg>
                                Meus Dados
                            </a>
                            @if(Auth::user()->is_admin)
                            <div class="ml-dropdown-sep"></div>
                            <a href="{{ route('admin.dashboard') }}" class="ml-dropdown-item ml-dropdown-admin">
                                <svg width="16" height="16" viewBox="0 0 24 24"><path d="M12 1L3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4z" fill="currentColor"/></svg>
                                Painel Admin
                            </a>
                            @endif
                            <div class="ml-dropdown-sep"></div>
                            <form method="POST" action="{{ route('logout') }}" style="margin:0">
                                @csrf
                                <button type="submit" class="ml-dropdown-item ml-dropdown-logout">
                                    <svg width="16" height="16" viewBox="0 0 24 24"><path d="M17 7l-1.41 1.41L18.17 11H8v2h10.17l-2.58 2.58L17 17l5-5zM4 5h8V3H4c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h8v-2H4V5z" fill="currentColor"/></svg>
                                    Sair
                                </button>
                            </form>
                        </div>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="ml-header-link">
                        <svg viewBox="0 0 24 24"><path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z" fill="currentColor"/></svg>
                        <span>Entrar</span>
                    </a>
                @endauth
                <a href="{{ route('storefront.cart.show') }}" class="ml-header-link">
                    <svg viewBox="0 0 24 24"><path d="M7 18c-1.1 0-1.99.9-1.99 2S5.9 22 7 22s2-.9 2-2-.9-2-2-2zM1 2v2h2l3.6 7.59-1.35 2.45c-.16.28-.25.61-.25.96 0 1.1.9 2 2 2h12v-2H7.42c-.14 0-.25-.11-.25-.25l.03-.12.9-1.63h7.45c.75 0 1.41-.41 1.75-1.03l3.58-6.49A1.003 1.003 0 0 0 20 4H5.21l-.94-2H1zm16 16c-1.1 0-1.99.9-1.99 2s.89 2 1.99 2 2-.9 2-2-.9-2-2-2z" fill="currentColor"/></svg>
                    <span>Carrinho</span>
                    @if($headerCartCount > 0)<span class="ml-cart-badge">{{ $headerCartCount }}</span>@endif
                </a>
            </nav>
        </div>
    </header>

    @if($navCategories->isNotEmpty())
    <div class="ml-subheader">
        <div class="ml-subheader-inner">
            <a href="{{ route('storefront.products.index') }}" class="ml-cat-link {{ !request('category') ? 'active' : '' }}">Todos</a>
            @foreach($navCategories as $cat)
                <a href="{{ route('storefront.products.index', ['category' => $cat->id]) }}" class="ml-cat-link {{ request('category') == $cat->id ? 'active' : '' }}">{{ $cat->name }}</a>
            @endforeach
        </div>
    </div>
    @endif

    <div class="ml-main" style="padding-bottom:0">
        @if(session('success'))
            <div class="ml-alert ml-alert-success">
                <svg width="20" height="20" viewBox="0 0 24 24"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z" fill="currentColor"/></svg>
                {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="ml-alert ml-alert-error">{{ session('error') }}</div>
        @endif
        @if($errors->any())
            <div class="ml-alert ml-alert-error">
                <div>@foreach($errors->all() as $err)<div>{{ $err }}</div>@endforeach</div>
            </div>
        @endif
    </div>

    <main class="ml-main">@yield('content')</main>

    <footer class="ml-footer">
        <div class="ml-footer-inner">
            <span class="ml-footer-copy">&copy; {{ date('Y') }} Multiloja</span>
            <div class="ml-footer-links">
                <a href="{{ route('storefront.home') }}">Início</a>
                <a href="{{ route('storefront.products.index') }}">Produtos</a>
            </div>
        </div>
    </footer>
    @yield('scripts')
    <script>document.addEventListener('click',function(e){document.querySelectorAll('.ml-user-menu.open').forEach(function(m){if(!m.contains(e.target))m.classList.remove('open')})});</script>
</body>
</html>
