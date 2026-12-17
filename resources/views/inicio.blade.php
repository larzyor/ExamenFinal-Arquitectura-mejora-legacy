@extends('layouts.app')

@section('titulo', 'Inicio')

@section('contenido')
    @php
        $rol = strtoupper(trim((string) data_get(
            auth()->user(),
            config('acceso.campo_rol'),
            ''
        )));
        $accesos = array_filter(
            config('acceso.menu', []),
            fn ($acceso) => in_array($rol, $acceso['roles'], true)
        );
    @endphp

    <div class="mb-4">
        <h1 class="h2 mb-1">Bienvenido a Market Campo Verde</h1>
        <p class="text-secondary mb-0">Selecciona una opción para continuar con la gestión del inventario.</p>
    </div>

    <div class="row g-3">
        @foreach ($accesos as $acceso)
            <div class="col-12 col-sm-6 col-xl-3">
                <a class="card acceso-card h-100 text-decoration-none"
                   href="{{ Route::has($acceso['ruta']) ? route($acceso['ruta']) : '#' }}">
                    <div class="card-body">
                        <i class="bi {{ $acceso['icono'] }} acceso-icono" aria-hidden="true"></i>
                        <h2 class="h5 mt-3 mb-2">{{ $acceso['texto'] }}</h2>
                        <p class="text-secondary mb-0">{{ $acceso['detalle'] }}</p>
                    </div>
                </a>
            </div>
        @endforeach
    </div>
@endsection
