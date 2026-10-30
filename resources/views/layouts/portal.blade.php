<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sistema de Proyección Social') · UPS</title>
    <style>
        :root{font-family:Inter,ui-sans-serif,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;color:#202a38;background:#f7f8fa;font-synthesis:none;text-rendering:optimizeLegibility;-webkit-font-smoothing:antialiased;--navy:#18283a;--navy2:#26394e;--sidebar-bg:#fff;--sidebar-hover:#991b32;--sidebar-active:#991b32;--red:#991b32;--pale:#fbecef;--border:#dee3ea;--line:#e2e8f0;--muted:#5a6677;--white:#fff;--ink:#1f2937;--sidebar-width:226px;--font-2xs:clamp(10px,0.65rem + 0.12vw,11.5px);--font-xs:clamp(11px,0.72rem + 0.16vw,12.5px);--font-sm:clamp(12px,0.78rem + 0.22vw,13.5px);--font-base:clamp(13px,0.84rem + 0.28vw,15px);--font-md:clamp(14px,0.92rem + 0.35vw,16.5px)}
        @media(min-width:1600px){:root{--font-2xs:11px;--font-xs:12.5px;--font-sm:13.5px;--font-base:15px;--font-md:16.5px}}
        html.sidebar-collapsed{--sidebar-width:68px}*{box-sizing:border-box}body{min-width:360px;min-height:100vh;margin:0;color:#202a38;background:#f7f8fa;font-size:13px}button,input{font:inherit}button:focus-visible,a:focus-visible,input:focus-visible{outline:2px solid var(--red);outline-offset:2px}
        .sidebar{position:fixed;z-index:10;inset:0 auto 0 0;display:flex;width:var(--sidebar-width);flex-direction:column;padding:clamp(14px,2vh,20px) 12px;color:var(--ink);background:#fff;border-right:1px solid var(--line);transition:width .2s ease,padding .2s ease,background-color .2s ease}.sidebar-header{display:flex;width:100%;align-items:center}.brand-link{display:flex;min-width:0;min-height:48px;flex:1;align-items:center;gap:10px;padding:0 4px;color:#fff;text-decoration:none}.brand-link img{display:block;width:clamp(36px,3.2vw,42px);height:clamp(36px,3.2vw,42px);object-fit:contain;background:#fff}.brand-copy{color:var(--ink);font-size:var(--font-xs);font-weight:700;letter-spacing:.05em;line-height:1.35}.sidebar-toggle{position:absolute;z-index:12;top:25px;right:-28px;display:grid;width:28px;height:32px;flex:0 0 28px;place-items:center;border:1px solid var(--line);border-radius:0 7px 7px 0;color:var(--sidebar-active);background:#fff;box-shadow:2px 2px 6px #1725361a;cursor:pointer;transition:color .2s ease,background-color .2s ease,border-color .2s ease}.sidebar-toggle:hover{color:#fff;background:var(--sidebar-active);border-color:var(--sidebar-active)}.sidebar-toggle svg{width:16px;height:16px;transition:transform .2s ease}
        .side-nav{display:flex;width:100%;min-height:0;flex-direction:column;gap:6px;margin-top:clamp(14px,2vh,22px);overflow-y:auto;scrollbar-width:thin}.nav-item{display:flex;width:100%;min-height:clamp(38px,4vh,44px);align-items:center;gap:14px;padding:0 10px;border:0;border-radius:7px;color:#5a6677;background:transparent;text-align:left;text-decoration:none}.nav-item svg{width:clamp(18px,1.4vw,20px);height:clamp(18px,1.4vw,20px);flex:0 0 auto}.nav-item span{font-size:var(--font-sm);font-weight:500}.nav-item:hover,.nav-item.active{color:#fff;background:var(--sidebar-active)}.nav-item:hover svg,.nav-item.active svg{color:#fff}.nav-item[aria-disabled="true"]{cursor:not-allowed;opacity:.75}
        .nav-group{width:100%;flex:0 0 auto}.nav-group-toggle{display:flex;min-height:clamp(38px,4vh,44px);align-items:center;gap:14px;padding:0 10px;border-radius:7px;color:#5a6677;cursor:pointer;list-style:none}.nav-group-toggle::-webkit-details-marker{display:none}.nav-group-toggle::after{width:7px;height:7px;margin-left:auto;border-right:1.5px solid currentColor;border-bottom:1.5px solid currentColor;content:"";transform:rotate(45deg) translateY(-2px)}.nav-group[open]>.nav-group-toggle::after{transform:rotate(225deg) translate(-1px,-1px)}.nav-group-toggle:hover,.nav-group-toggle.active,.nav-group[open]>.nav-group-toggle{color:#fff;background:var(--sidebar-active)}.nav-group-toggle svg{width:clamp(18px,1.4vw,20px);height:clamp(18px,1.4vw,20px);flex:0 0 auto}.nav-group-toggle span{font-size:var(--font-sm);font-weight:500}.nav-subnav{display:grid;gap:3px;margin:3px 0 4px 19px;padding-left:9px;border-left:1px solid var(--line)}.nav-child{display:flex;min-height:clamp(30px,3.2vh,34px);align-items:center;padding:0 9px;border-radius:7px;color:#5a6677;font-size:var(--font-xs);text-decoration:none}.nav-child:hover,.nav-child.active{color:#fff;background:var(--sidebar-active)}
        .sidebar-spacer{flex:1}.user-avatar{display:flex;width:100%;min-height:clamp(40px,4.4vh,46px);align-items:center;gap:10px;margin:0 0 6px;padding:0 9px;border-top:1px solid var(--line);color:var(--ink);font-size:var(--font-xs);font-weight:600}.user-avatar::before{display:grid;width:clamp(26px,2.5vw,30px);height:clamp(26px,2.5vw,30px);flex:0 0 auto;place-items:center;border-radius:50%;color:var(--navy);background:#dce3eb;content:attr(data-initials);font-size:var(--font-2xs)}.user-name{min-width:0;overflow:hidden;color:var(--ink);font-size:var(--font-xs);line-height:1.4;text-overflow:ellipsis}.sidebar-logout{margin-left:auto;padding:5px 8px;border:1px solid var(--line);border-radius:6px;color:var(--sidebar-active);background:#fff;font-size:var(--font-2xs);font-weight:600;cursor:pointer}.sidebar-logout:hover{border-color:var(--sidebar-active);color:#fff;background:var(--sidebar-active)}
        html.sidebar-collapsed .sidebar{padding-right:8px;padding-left:8px;border-right-color:#e4e7ec;background:#fff}html.sidebar-collapsed .brand-link{justify-content:center;padding:0}html.sidebar-collapsed .brand-link img{width:36px;height:36px;background:#fff}html.sidebar-collapsed .brand-copy,html.sidebar-collapsed .nav-item span,html.sidebar-collapsed .nav-group-toggle span,html.sidebar-collapsed .user-name{display:none}html.sidebar-collapsed .sidebar-toggle{color:var(--sidebar-active);border-color:#e4e7ec;background:#fff}html.sidebar-collapsed .sidebar-toggle:hover{background:#fbecef}html.sidebar-collapsed .sidebar-toggle svg{transform:rotate(180deg)}html.sidebar-collapsed .side-nav{align-items:center}html.sidebar-collapsed .nav-item{justify-content:center;padding:0;color:#7d8795}html.sidebar-collapsed .nav-item:hover,html.sidebar-collapsed .nav-item.active{color:#fff;background:var(--sidebar-active)}html.sidebar-collapsed .nav-item:hover svg,html.sidebar-collapsed .nav-item.active svg{color:#fff}html.sidebar-collapsed .nav-group{width:100%}html.sidebar-collapsed .nav-group-toggle{justify-content:center;padding:0;color:#7d8795}html.sidebar-collapsed .nav-group-toggle::after,html.sidebar-collapsed .nav-subnav{display:none}html.sidebar-collapsed .nav-group-toggle.active{color:#fff;background:var(--sidebar-active)}html.sidebar-collapsed .user-avatar{justify-content:center;padding:0;border-color:#e4e7ec}html.sidebar-collapsed .sidebar-logout{display:none}
        .main{min-height:100vh;margin-left:var(--sidebar-width);padding:27px 32px 40px;transition:margin-left .2s ease}.page-head{display:flex;align-items:flex-start;justify-content:space-between;gap:20px;margin-bottom:24px}.page-head h1{margin:0;color:#1b2c40;font-size:25px;letter-spacing:-.025em}.page-head p{margin:7px 0 0;color:var(--muted);font-size:13px}.actions{display:flex;align-items:center;gap:9px}.card{margin-bottom:18px;border:1px solid var(--border);border-radius:11px;background:#fff;box-shadow:0 3px 14px #17283a08}.card-head{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:18px 20px 13px}.card-head h2{margin:0;color:#233247;font-size:15px}.card-body{padding:18px 20px}.filters{display:flex;flex-wrap:wrap;align-items:end;gap:12px}.field{display:grid;min-width:155px;flex:1;gap:6px}.field label{color:#36465b;font-size:12px;font-weight:650}.field input,.field select,.field textarea{width:100%;min-height:40px;padding:9px 11px;border:1px solid #d8e0e9;border-radius:7px;background:#fff;color:#243347;font:inherit;font-size:13px}.field textarea{min-height:90px;resize:vertical}
        .btn{display:inline-flex;min-height:39px;align-items:center;justify-content:center;gap:7px;padding:0 14px;border:1px solid #d8e0e9;border-radius:7px;color:#344459;background:#fff;font:inherit;font-size:12px;font-weight:650;text-decoration:none;cursor:pointer}.btn:hover{background:#f8fafc}.btn:disabled{cursor:not-allowed;opacity:.55}.btn-primary{border-color:var(--red);color:#fff;background:var(--red)}.btn-primary:hover{background:#86142d}.btn-soft{border-color:#f4d4dc;color:var(--red);background:var(--pale)}.btn-small{min-height:31px;padding:0 10px;font-size:11px}.table-wrap{overflow:auto}.table{width:100%;border-collapse:collapse;text-align:left}.table th{padding:11px 14px;border-block:1px solid var(--border);color:#6c7989;background:#f9fafb;font-size:10px;letter-spacing:.045em;text-transform:uppercase;white-space:nowrap}.table td{padding:13px 14px;border-bottom:1px solid #edf0f4;color:#566476;font-size:12px;vertical-align:middle}.table tr:last-child td{border-bottom:0}.table td strong{color:#223247;font-weight:650}.table a{color:var(--red);font-weight:650;text-decoration:none}.table a:hover{text-decoration:underline}.table a.btn{text-decoration:none!important;font-weight:650}.table a.btn:hover{text-decoration:none!important}.table a.btn-primary{color:#ffffff!important;background:var(--red)!important;border-color:var(--red)!important}.table a.btn-primary:hover{color:#ffffff!important;background:#86142d!important;border-color:#86142d!important}.table a.btn-soft{color:var(--red)!important;background:var(--pale)!important;border-color:#f4d4dc!important}.table a.btn-soft:hover{color:#86142d!important;background:#f8dce3!important}.table a.btn:not(.btn-primary):not(.btn-soft){color:#344459!important;background:#fff;border-color:#d8e0e9}.table a.btn:not(.btn-primary):not(.btn-soft):hover{color:#1e293b!important;background:#f8fafc;border-color:#cbd5e1}.muted{color:var(--muted)}.badge{display:inline-flex;align-items:center;padding:5px 9px;border-radius:999px;color:#58687a;background:#edf1f5;font-size:10px;font-weight:700;white-space:nowrap}.badge-success{color:#287448;background:#e8f6ee}.badge-warning{color:#95650b;background:#fff4db}.badge-danger{color:#ad3040;background:#fdebed}.badge-info{color:#32659e;background:#eaf2fd}.empty{padding:38px 20px!important;color:#798696!important;text-align:center!important}.pagination{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:15px 20px;border-top:1px solid var(--border);color:var(--muted);font-size:12px}.pagination nav{display:flex;gap:5px}.pagination nav a,.pagination nav span{display:inline-flex;min-width:30px;min-height:30px;align-items:center;justify-content:center;padding:0 8px;border:1px solid var(--border);border-radius:6px;color:#35465b;text-decoration:none}.pagination nav span[aria-current]{color:#fff;background:var(--navy)}
        .alert{margin-bottom:16px;padding:12px 15px;border:1px solid #b8e4c9;border-radius:8px;color:#27623d;background:#eefaf2;font-size:13px}.alert-error{border-color:#f1c4cb;color:#9e2c3e;background:#fff2f3}.grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:15px}.detail-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:14px}.detail{padding:14px;border:1px solid #e9edf2;border-radius:8px;background:#fbfcfd}.detail small{display:block;margin-bottom:6px;color:var(--muted);font-size:10px;text-transform:uppercase;letter-spacing:.05em}.detail strong{color:#243449;font-size:13px}.row-title{display:flex;align-items:center;gap:9px}.status{display:inline-flex;align-items:center;gap:7px}.status:before{width:7px;height:7px;border-radius:50%;background:currentColor;content:""}.notice{padding:14px 16px;border:1px solid #f2d89b;border-radius:8px;color:#755413;background:#fff9e9;font-size:12px;line-height:1.55}.notice strong{display:block;margin-bottom:4px}.form-actions{display:flex;justify-content:flex-end;gap:9px;padding-top:8px}.check-list{display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:8px;max-height:260px;overflow:auto;padding:4px}.check-option{display:flex;align-items:center;gap:10px;padding:10px;border:1px solid var(--border);border-radius:7px;font-size:12px}.check-option input{accent-color:var(--red)}
        @media(max-width:1000px){.main{padding:24px 20px}}@media(max-width:650px){.main{padding:22px 14px}.page-head{flex-direction:column}.grid{grid-template-columns:1fr}.filters .field{min-width:calc(50% - 8px)}.table th,.table td{padding-inline:10px}.pagination{align-items:flex-start;flex-direction:column}}
        .brand-copy{font-size:var(--font-sm);letter-spacing:.015em;line-height:1.2;white-space:nowrap}
        .user-avatar{min-height:52px;align-items:center;gap:9px;margin-bottom:0;padding:7px 4px 0}
        .user-avatar::before{width:32px;height:32px;color:#42536a;background:#edf1f5;font-size:var(--font-xs);font-weight:700}
        .user-meta{display:flex;min-width:0;flex:1;flex-direction:column;gap:2px}
        .user-name{font-size:var(--font-sm);font-weight:650;line-height:1.25}
        .user-role{overflow:hidden;color:var(--muted);font-size:var(--font-xs);font-weight:500;line-height:1.25;text-overflow:ellipsis;white-space:nowrap}
        .sidebar-logout-form{flex:0 0 auto;margin:0}
        .sidebar-logout{display:grid;width:30px;height:30px;place-items:center;margin-left:0;padding:0;border-color:transparent;color:var(--muted);background:transparent;font-size:0}
        .sidebar-logout svg{width:16px;height:16px}
        .sidebar-logout:hover{border-color:#f1d6dc;color:var(--sidebar-active);background:var(--pale)}
        html.sidebar-collapsed .user-meta{display:none}
        @include('layouts.partials.sidebar-styles')
    </style>
</head>
<body>
@include('layouts.partials.sidebar')
<main class="main">
    <header class="page-head"><div><h1>@yield('heading', 'Sistema de Proyección Social')</h1><p>@yield('subtitle', 'Unidad de Proyección Social · FMO-UES')</p></div><div class="actions">@yield('page-actions')</div></header>
    @if(session('success'))<div class="alert" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-error" role="alert">Revisa el formulario: {{ $errors->first() }}</div>@endif
    @yield('content')
</main>
<script>
(() => {
    const root = document.documentElement;
    const sidebarToggle = document.querySelector('.sidebar-toggle');
    const preferenceKey = 'sigps-ups-sidebar-collapsed';
    const legacyKey = 'sigps-sidebar-collapsed';

    if (!sidebarToggle) {
        return;
    }

    try {
        const savedPreference = localStorage.getItem(preferenceKey) ?? localStorage.getItem(legacyKey);
        const prefersCollapsedByDefault = window.matchMedia('(max-width: 1180px)').matches;
        if (savedPreference === 'true' || window.matchMedia('(max-width: 650px)').matches || (savedPreference === null && prefersCollapsedByDefault)) {
            root.classList.add('sidebar-collapsed');
        }
    } catch (error) {
        // Fallback si localStorage no está disponible
    }

    const navGroups = [...document.querySelectorAll('.nav-group')];

    const updateToggle = () => {
        const collapsed = root.classList.contains('sidebar-collapsed') && !root.classList.contains('sidebar-group-expanded');
        sidebarToggle.setAttribute('aria-expanded', String(!collapsed));
        sidebarToggle.setAttribute('aria-label', collapsed ? 'Expandir menú' : 'Contraer menú');
        sidebarToggle.setAttribute('title', collapsed ? 'Expandir menú' : 'Contraer menú');
    };

    const updateExpandedGroup = () => {
        root.classList.toggle('sidebar-group-expanded', navGroups.some(group => group.open));
        updateToggle();
    };

    navGroups.forEach(group => group.addEventListener('toggle', updateExpandedGroup));
    updateExpandedGroup();

    sidebarToggle.addEventListener('click', () => {
        const isExpanded = !root.classList.contains('sidebar-collapsed') || root.classList.contains('sidebar-group-expanded');

        if (isExpanded) {
            root.classList.add('sidebar-collapsed');
            navGroups.forEach(group => {
                group.open = false;
            });
            root.classList.remove('sidebar-group-expanded');
        } else if (window.matchMedia('(max-width: 650px)').matches) {
            root.classList.add('sidebar-collapsed');
            navGroups.forEach(group => {
                group.open = true;
            });
        } else {
            root.classList.remove('sidebar-collapsed');
        }

        updateExpandedGroup();
        try {
            const state = String(root.classList.contains('sidebar-collapsed'));
            localStorage.setItem(preferenceKey, state);
            localStorage.setItem(legacyKey, state);
        } catch (error) {
            // Ignorar errores de almacenamiento
        }
    });
})();
</script>
<style>
    :root {
        --font-2xs: clamp(12px, .72rem + .1vw, 13px);
        --font-xs: clamp(13px, .8rem + .15vw, 14.5px);
        --font-sm: clamp(14px, .875rem + .18vw, 16px);
        --font-base: clamp(16px, 1rem + .2vw, 18px);
        --font-md: clamp(18px, 1.1rem + .25vw, 21px);
        --font-lg: clamp(20px, 1.2rem + .35vw, 24px);
    }

    body {
        min-width: 320px;
        font-size: var(--font-base);
        line-height: 1.55;
    }

    .main {
        padding: clamp(24px, 2.2vw, 40px) clamp(20px, 2.4vw, 44px) 48px;
    }

    .page-head h1 {
        font-size: clamp(28px, 1.6rem + .8vw, 36px);
    }

    .page-head p,
    .card-head p {
        font-size: var(--font-sm) !important;
        line-height: 1.55;
    }

    .card-head h2 {
        font-size: var(--font-md) !important;
    }

    .field label,
    .table td,
    .notice,
    .alert,
    .btn {
        font-size: var(--font-sm) !important;
    }

    .field input,
    .field select,
    .field textarea {
        min-height: 44px;
        font-size: var(--font-base) !important;
    }

    .table th,
    .muted,
    .badge,
    .pagination,
    .detail small,
    .check-option,
    .field small,
    .card-head .badge {
        font-size: var(--font-xs) !important;
    }

    .btn {
        min-height: 44px;
    }

    .table-wrap {
        overflow-x: auto;
    }

    @media (min-width: 1600px) {
        .main {
            padding-right: clamp(44px, 3vw, 64px);
            padding-left: clamp(44px, 3vw, 64px);
        }
    }

    @media (max-width: 650px) {
        :root,
        html.sidebar-collapsed {
            --sidebar-width: 56px;
        }

        .sidebar {
            padding-right: 7px;
            padding-left: 7px;
        }

        .brand-copy,
        .nav-item span,
        .nav-group-toggle span,
        .nav-group-toggle::after,
        .nav-subnav,
        .user-name,
        .sidebar-logout {
            display: none;
        }

        .brand-link,
        .nav-item,
        .nav-group-toggle,
        .user-avatar {
            justify-content: center;
            padding-right: 0;
            padding-left: 0;
        }

        .main {
            padding: 22px 12px 32px;
        }

        .page-head {
            flex-direction: column;
            gap: 12px;
            margin-bottom: 18px;
        }

        .actions {
            width: 100%;
            flex-wrap: wrap;
        }

        .filters .field {
            min-width: 100%;
        }

        .form-actions {
            flex-wrap: wrap;
        }

        .card-head {
            align-items: flex-start;
            flex-wrap: wrap;
            padding: 16px;
        }

        .card-body {
            padding: 16px;
        }

        .pagination {
            gap: 12px;
        }
    }
</style>
</body>
</html>
