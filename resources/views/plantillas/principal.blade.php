{{-- Datos que usa toda la plantilla: usuario conectado, su empresa, nombre y color de la aplicación --}}
@php
$usuarioAutenticado = auth()->user();
$empresa = $usuarioAutenticado->empresa;
$nombreAplicacion = $empresa?->nombre_aplicacion ?: config('app.name');
$colorPrincipal = $empresa?->color_principal ?: '#0d6efd';
@endphp
<!doctype html>
<html lang="es">
{{-- Cabecera: datos que no se ven (título de la pestaña, estilos, código de seguridad) --}}

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    {{-- Título de la pestaña: el de cada pantalla + nombre de la aplicación --}}
    <title>@yield('title', 'Panel') · {{ $nombreAplicacion }}</title>
    {{-- Hoja de estilos del proyecto (public/css/app.css) con versión automática para evitar caché --}}
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    {{-- Color principal de la empresa --}}
    <style>
        :root {
            --primary: {
                    {
                    $colorPrincipal
                }
            }

            ;
        }
    </style>
</head>

<body>
    <div class="app-shell">

        {{-- MENÚ LATERAL --}}
        <aside class="sidebar">

            {{-- Logo (primera letra) y nombre de la aplicación --}}
            <div class="sidebar-brand">
                <div class="brand-mark">{{ mb_strtoupper(mb_substr($nombreAplicacion, 0, 1)) }}</div>
                <div>
                    <strong>{{ $nombreAplicacion }}</strong>
                    <small>Gestión de formación</small>
                </div>
            </div>

            {{-- Enlaces del menú: Inicio y Configuración  --}}
            <div class="nav-label">Principal</div>
            <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                <span class="nav-icon">⌂</span> Inicio
            </a>

            <a class="nav-link {{ request()->routeIs('settings.*') ? 'active' : '' }}"
                href="{{ route('settings.profile') }}">
                <span class="nav-icon">⚙</span> Configuración
            </a>

            {{-- Sección de Administración del menú. --}}
            @canany(['empresas.ver', 'empresas.editar', 'usuarios.ver', 'permisos.editar'])
            <div class="nav-label">Administración</div>
            @endcanany

            @can('empresas.editar')
            <a class="nav-link {{ request()->routeIs('organizacion.*') ? 'active' : '' }}" href="{{ route('organizacion.edit') }}">
                <span class="nav-icon">◎</span> Organización
            </a>
            @endcan

            @can('empresas.ver')
            <a class="nav-link {{ request()->routeIs('empresas.*') ? 'active' : '' }}" href="{{ route('empresas.index') }}">
                <span class="nav-icon">▦</span> Empresas
            </a>
            @endcan

            @can('usuarios.ver')
            <a class="nav-link {{ request()->routeIs('usuarios.*') ? 'active' : '' }}" href="{{ route('usuarios.index') }}">
                <span class="nav-icon">☺</span> Usuarios
            </a>
            @endcan

            @can('permisos.editar')
            <a class="nav-link {{ request()->routeIs('permisos.*') ? 'active' : '' }}" href="{{ route('permisos.index') }}">
                <span class="nav-icon">✔</span> Permisos
            </a>
            @endcan

            @can('centros.ver')
            <a class="nav-link {{ request()->routeIs('contactos.centros.*') ? 'active' : '' }}"
                href="{{ route('contactos.centros.index') }}">
                <span class="nav-icon">⌂</span> Centros
            </a>
            @endcan

            {{-- Sección de Facturación. Solo para quien puede ver la facturación. --}}
            @can('facturas.ver')
            <div class="nav-label">Facturación</div>
            <a class="nav-link {{ request()->routeIs('facturas.*') ? 'active' : '' }}" href="{{ route('facturas.index') }}">
                <span class="nav-icon">▤</span> Facturas
            </a>
            <a class="nav-link {{ request()->routeIs('tarifas.*') ? 'active' : '' }}" href="{{ route('tarifas.index') }}">
                <span class="nav-icon">€</span> Tarifas
            </a>
            <a class="nav-link {{ request()->routeIs('descuentos.*') ? 'active' : '' }}" href="{{ route('descuentos.index') }}">
                <span class="nav-icon">%</span> Descuentos
            </a>
            @endcan

            {{-- Así cuentas/admin ven "Liquidaciones" y el profesor ve "Mis liquidaciones". --}}
            @can('liquidaciones.editar')
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('liquidaciones.index') || request()->routeIs('liquidaciones.create') || request()->routeIs('liquidaciones.show') || request()->routeIs('liquidaciones.horas.*') ? 'active' : '' }}" href="{{ route('liquidaciones.index') }}">
                        <span class="nav-icon">🧾</span> Liquidaciones
                    </a>
                </li>
            @endcan
            @can('liquidaciones.profesor')
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('liquidaciones.profesor.*') ? 'active' : '' }}" href="{{ route('liquidaciones.profesor.index') }}">
                        <span class="nav-icon">📄</span> Mis liquidaciones
                    </a>
                </li>
            @endcan

            <a class="nav-link {{ request()->routeIs('pagos.*') ? 'active' : '' }}" href="{{ route('pagos.index') }}">
                <span class="nav-icon">✓</span> Pagos
            </a>


            {{-- NUEVO: sección de Alumnos y tutores del menú. --}}
            <div class="nav-label">Alumnos y tutores</div>
            {{-- Enlace al listado de alumnos. 'alumnos.*' lo marca en todas
            sus pantallas. --}}
            <a class="nav-link {{ request()->routeIs('alumnos.*') ? 'active'
            : '' }}" href="{{ route('alumnos.index') }}">
                <span class="nav-icon">☺</span> Alumnos
            </a>

            {{-- NUEVO: enlace al listado de tutores. --}}
            <a class="nav-link {{ request()->routeIs('tutores.*') ? 'active' : '' }}" href="{{ route('tutores.index') }}">
                <span class="nav-icon">♥</span> Tutores
            </a>
            {{-- SCRUM-514: en resources/views/plantillas/principal.blade.php, en la sección "Alumnos y tutores",
     pega esto DEBAJO del enlace de Tutores (el que termina en "♥</span> Tutores" + </a>). --}}

            {{-- NUEVO (SCRUM-514): catálogo de colegios. --}}
            @can('alumnos.ver')
            <a class="nav-link {{ request()->routeIs('colegios.*') ? 'active' : '' }}" href="{{ route('colegios.index') }}">
                <span class="nav-icon">⌂</span> Colegios
            </a>
            @endcan

            {{-- NUEVO: enlace al historial de inscripciones. --}}
            <a class="nav-link {{ request()->routeIs('inscripciones.*') ? 'active' : '' }}" href="{{ route('inscripciones.index') }}">
                <span class="nav-icon">✓</span> Inscripciones
            </a>
            {{-- NUEVO: ocupación de cursos y grupos (plazas, inscritos y alumnos de cada grupo). --}}
            <a class="nav-link {{ request()->routeIs('ocupacion.*') ? 'active' : '' }}" href="{{ route('ocupacion.index') }}">
                <span class="nav-icon">▦</span> Ocupación
            </a>


            {{-- NUEVO: sección de Profesorado del menú. --}}
            <div class="nav-label">Profesorado</div>
            <a class="nav-link {{ request()->routeIs('profesores.*') ?
                'active' : '' }}" href="{{ route('profesores.index') }}">
                <span class="nav-icon">✎</span> Profesores
            </a>

            {{-- NUEVO: sección de Oferta formativa del menú. --}}
            <div class="nav-label">Oferta formativa</div>

            <a class="nav-link {{ request()->routeIs('cursos.*') ? 'active' : '' }}" href="{{ route('cursos.index') }}">
                <span class="nav-icon">▤</span> Cursos
            </a>
            <a class="nav-link {{ request()->routeIs('modulos.*') ? 'active' : '' }}" href="{{ route('modulos.index') }}">
                <span class="nav-icon">▦</span> Módulos
            </a>
            <a class="nav-link {{ request()->routeIs('categorias_curso.*') ? 'active' : '' }}" href="{{ route('categorias_curso.index') }}">
                <span class="nav-icon">◆</span> Categorías de curso
            </a>
            <a class="nav-link {{ request()->routeIs('materias.*') ? 'active' : '' }}" href="{{ route('materias.index') }}">
                <span class="nav-icon">✎</span> Materias
            </a>


            {{-- Sección de Grupos --}}
            <div class="nav-label">Grupos</div>
            <a class="nav-link {{ request()->routeIs('grupos.*') ? 'active' : '' }}"
                href="{{ route('grupos.index') }}">
                <span class="nav-icon">▣</span> Grupos
            </a>
            @can('sesiones.ver')
            <a class="nav-link {{ request()->routeIs('sesiones.*') ? 'active' : '' }}"
                href="{{ route('sesiones.index') }}">
                <span class="nav-icon">â–¦</span> Sesiones
            </a>
            @endcan
            @canany(['reservas.ver', 'reservas.editar'])
            <a class="nav-link {{ request()->routeIs('reservas.*') ? 'active' : '' }}"
                href="{{ route('reservas.periodicas.create') }}">
                <span class="nav-icon">▦</span> Reservas
            </a>
            @endcanany

            {{-- Sección de Temporadas --}}
            <div class="nav-label">Temporadas</div>
            <a class="nav-link {{ request()->routeIs('temporadas.*') ? 'active' : '' }}"
                href="{{ route('temporadas.index') }}">
                <span class="nav-icon">▦</span> Temporadas
            </a>



            {{-- Parte de abajo del menú: datos del usuario conectado y botón de cerrar sesión --}}
            <div class="sidebar-bottom">
                {{-- Nombre y correo del usuario --}}
                <div class="user-mini">
                    <strong>{{ $usuarioAutenticado->nombre }}</strong>
                    <small>{{ $usuarioAutenticado->correo_electronico }}</small>
                </div>
                {{-- Botón de cerrar sesión (formulario POST a la ruta logout, con @csrf) --}}
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="nav-link logout-button" type="submit">
                        <span class="nav-icon">↪</span> Cerrar sesión
                    </button>
                </form>
            </div>
        </aside>

        {{-- ZONA PRINCIPAL (a la derecha del menú) --}}
        <main class="main">

            {{-- Barra superior: título de la pantalla y nombre de la empresa --}}
            <header class="topbar">
                <div class="topbar-title">@yield('topbar', 'Inicio')</div>
                {{-- Buscador global (mejora 2): se puede usar desde cualquier pantalla. --}}
                <form class="topbar-search" method="GET" action="{{ route('buscar') }}" role="search">
                    <input class="form-control" type="search" name="q" aria-label="Buscar"
                        value="{{ request()->routeIs('buscar') ? request('q') : '' }}"
                        placeholder="Buscar alumno, DNI, teléfono, curso…">
                </form>

                @if ($empresa)
                <div class="topbar-company">{{ $empresa->nombre_comercial ?: $empresa->razon_social }}</div>
                @endif
            </header>

            {{-- Contenido de cada pantalla --}}
            <div class="content">
                {{-- Mensajes de éxito o de error (parciales/alertas.blade.php) --}}
                @include('parciales.alertas')
                {{-- Aquí se mete lo que cada vista pone en @section('content') --}}
                @yield('content')
            </div>
        </main>
    </div>
</body>

</html>