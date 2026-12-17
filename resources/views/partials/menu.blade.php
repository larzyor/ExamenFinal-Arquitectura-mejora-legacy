@php
    $rol = strtoupper(trim((string) data_get(
        auth()->user(),
        config('acceso.campo_rol'),
        ''
    )));
    $enlaces = array_filter(
        config('acceso.menu', []),
        fn ($enlace) => in_array($rol, $enlace['roles'], true)
    );
@endphp

<ul class="navbar-nav me-auto mb-2 mb-lg-0">
    @foreach ($enlaces as $enlace)
        <li class="nav-item">
            <a class="nav-link{{ request()->routeIs($enlace['activo']) ? ' active' : '' }}"
               href="{{ Route::has($enlace['ruta']) ? route($enlace['ruta']) : '#' }}"
               @if (request()->routeIs($enlace['activo'])) aria-current="page" @endif>
                <i class="bi {{ $enlace['icono'] }} me-1" aria-hidden="true"></i>{{ $enlace['texto'] }}
            </a>
        </li>
    @endforeach
</ul>
