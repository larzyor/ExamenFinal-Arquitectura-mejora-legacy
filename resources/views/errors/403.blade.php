@extends('layouts.guest')

@section('titulo', 'Acceso denegado')

@section('contenido')
    <div class="text-center">
        <i class="bi bi-shield-lock text-primary fs-1" aria-hidden="true"></i>
        <h1 class="h3 mt-2">Acceso denegado</h1>
        <p class="text-secondary">Tu usuario no tiene acceso a este sistema.</p>
        <p class="text-secondary">Tu rol no tiene permiso para acceder a esta sección.</p>

        @if (strtoupper((string) data_get(auth()->user(), config('acceso.campo_rol'))) === 'ALMACEN'
            && Route::has('ajuste.index'))
            <a class="btn btn-primary" href="{{ route('ajuste.index') }}">Ir a Ajuste de stock</a>
        @endif

        @auth
            @if (Route::has('logout'))
                <form method="post" action="{{ route('logout') }}" class="mt-3">
                    @csrf
                    <button class="btn btn-outline-secondary" type="submit">Salir</button>
                </form>
            @endif
        @else
            <a class="btn btn-primary" href="{{ route('login') }}">Volver al inicio de sesión</a>
        @endauth
    </div>
@endsection
