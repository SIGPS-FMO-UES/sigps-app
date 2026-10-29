@php
    $nombre = auth()->user()->nombre_completo ?? 'Usuario';
    $rolNombre = auth()->user()->hasRole('jefe_ups') ? 'Jefatura UPS' : 'Auxiliar UPS';
    $iniciales = collect(explode(' ', $nombre))->filter()->take(2)->map(fn ($parte) => mb_substr($parte, 0, 1))->implode('');
@endphp
<aside class="sidebar" aria-label="Navegación principal">
    <div class="sidebar-header">
        <a class="brand-link" href="{{ route('ups.dashboard', [], false) }}" aria-label="Inicio UPS">
            <img src="/images/auth/logo-fmo.jpeg" alt="FMO-UES">
            <span class="brand-copy">UES FMO SGPS</span>
        </a>
        <button class="sidebar-toggle" type="button" aria-controls="sidebar-nav" aria-expanded="true" aria-label="Contraer menú" title="Contraer menú">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m14 18-6-6 6-6"/></svg>
        </button>
    </div>
    <nav class="side-nav" id="sidebar-nav" aria-label="Módulos UPS">
        <a class="nav-item {{ request()->routeIs('ups.dashboard') ? 'active' : '' }}" href="{{ route('ups.dashboard', [], false) }}" @if(request()->routeIs('ups.dashboard')) aria-current="page" @endif aria-label="Dashboard" title="Dashboard">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="8" height="8" rx="1.5"></rect><rect x="13" y="3" width="8" height="5" rx="1.5"></rect><rect x="13" y="10" width="8" height="11" rx="1.5"></rect><rect x="3" y="13" width="8" height="8" rx="1.5"></rect></svg>
            <span>Dashboard</span>
        </a>
        <a class="nav-item {{ request()->routeIs('ups.estudiantes.*') ? 'active' : '' }}" href="{{ route('ups.estudiantes.index', [], false) }}" aria-label="Estudiantes" title="Estudiantes">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="3.5"></circle><path d="M5 20a7 7 0 0 1 14 0"></path></svg>
            <span>Estudiantes</span>
        </a>
        <details class="nav-group" @if(request()->routeIs('ups.proyectos.*', 'ups.prorrogas.*', 'ups.plazos.*')) open @endif>
            <summary class="nav-group-toggle {{ request()->routeIs('ups.proyectos.*', 'ups.prorrogas.*', 'ups.plazos.*') ? 'active' : '' }}" aria-label="Proyectos y seguimiento" title="Proyectos y seguimiento">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 3 9 5-9 5-9-5 9-5Z"></path><path d="m3 8 9 5 9-5M3 8v9l9 5 9-5V8M12 13v9"></path></svg>
                <span>Proyectos</span>
            </summary>
            <div class="nav-subnav">
                <a class="nav-child {{ request()->routeIs('ups.proyectos.*') ? 'active' : '' }}" href="{{ route('ups.proyectos.index', [], false) }}">Proyectos</a>
                <a class="nav-child {{ request()->routeIs('ups.prorrogas.*') ? 'active' : '' }}" href="{{ route('ups.prorrogas.index', [], false) }}">Prórrogas</a>
                <a class="nav-child {{ request()->routeIs('ups.plazos.*') ? 'active' : '' }}" href="{{ route('ups.plazos.index', [], false) }}">Plazos</a>
            </div>
        </details>
        <a class="nav-item {{ request()->routeIs('ups.memorias.*') ? 'active' : '' }}" href="{{ route('ups.memorias.index', [], false) }}" aria-label="Memorias" title="Memorias">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 3h9l5 5v13H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z"></path><path d="M14 3v6h6M8 13h8M8 17h8"></path></svg>
            <span>Memorias</span>
        </a>
        @canany(['estadisticas.consultar', 'estadisticas.exportar'])
            <a class="nav-item {{ request()->routeIs('ups.estadisticas.*') ? 'active' : '' }}" href="{{ route('ups.estadisticas.index', [], false) }}" aria-label="Estadísticas" title="Estadísticas">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 20V10m8 10V4m8 16v-7M2 20h20"></path></svg>
                <span>Estadísticas</span>
            </a>
        @endcanany
        @if(auth()->user()->hasRole('jefe_ups'))
            <details class="nav-group" @if(request()->routeIs('admin.*')) open @endif>
                <summary class="nav-group-toggle {{ request()->routeIs('admin.*') ? 'active' : '' }}" aria-label="Administración" title="Administración">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="3"></circle><path d="M5 20a7 7 0 0 1 14 0M19 8h3M20.5 6.5v3"></path></svg>
                    <span>Administración</span>
                </summary>
                <div class="nav-subnav">
                    <a class="nav-child {{ request()->routeIs('admin.usuarios.*') ? 'active' : '' }}" href="{{ route('admin.usuarios.index', [], false) }}">Usuarios</a>
                    <a class="nav-child {{ request()->routeIs('admin.auditoria.*') ? 'active' : '' }}" href="{{ route('admin.auditoria.index', [], false) }}">Auditoría administrativa</a>
                    <a class="nav-child {{ request()->routeIs('admin.areas.*') ? 'active' : '' }}" href="{{ route('admin.areas.index', [], false) }}">Áreas de conocimiento</a>
                    <a class="nav-child {{ request()->routeIs('admin.catalogos.*', 'admin.carreras.*', 'admin.departamentos.*') ? 'active' : '' }}" href="{{ route('admin.catalogos.index', [], false) }}">Carreras y departamentos</a>
                    <a class="nav-child {{ request()->routeIs('admin.plantillas.*') ? 'active' : '' }}" href="{{ route('admin.plantillas.index', [], false) }}">Plantillas oficiales</a>
                </div>
            </details>
        @endif
    </nav>
    <div class="sidebar-spacer"></div>
    <div class="user-avatar" data-initials="{{ $iniciales }}" aria-label="Usuario: {{ $nombre }}">
        <div class="user-meta">
            <span class="user-name">{{ $nombre }}</span>
            <span class="user-role">{{ $rolNombre }}</span>
        </div>
        <form class="sidebar-logout-form" method="POST" action="{{ route('logout', [], false) }}">
            @csrf
            <button class="sidebar-logout" type="submit" aria-label="Cerrar sesión" title="Cerrar sesión">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
            </button>
        </form>
    </div>
</aside>