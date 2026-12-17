<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('titulo', 'Inicio') · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
@php($rol = auth()->user()?->rol())
<header class="barra">
    <div class="contenido">
        <a class="marca" href="{{ route($rol?->rutaInicio() ?? 'estado') }}">{{ config('app.name') }}</a>
        <nav>
            @if ($rol === \App\Enums\Rol::Admin)
            <a href="{{ route('cuentas.index') }}" @class(['activo' => request()->routeIs('cuentas.*')])>Cuentas</a>
            <a href="{{ route('registros.index') }}" @class(['activo' => request()->routeIs('registros.*')])>Registro</a>
            <a href="{{ route('salidas.create') }}" @class(['activo' => request()->routeIs('salidas.*')])>Salidas</a>
            <a href="{{ route('entradas.create') }}" @class(['activo' => request()->routeIs('entradas.*')])>Entradas</a>
            <a href="{{ route('almacen.create') }}" @class(['activo' => request()->routeIs('almacen.*')])>Almacén</a>
            @endif
            @if ($rol)
            <a href="{{ route('traslados.create') }}" @class(['activo' => request()->routeIs('traslados.*')])>Traslados</a>
            <a href="{{ route('almacenes.index') }}" @class(['activo' => request()->routeIs('almacenes.*')])>Almacenes</a>
            <a href="{{ route('ajuste.index') }}" @class(['activo' => request()->routeIs('ajuste.*')])>Ajuste de stock</a>
            @endif
            @if ($rol === \App\Enums\Rol::Admin)
            <a href="{{ route('estado') }}" @class(['activo' => request()->routeIs('estado')])>Estado</a>
            @endif
        </nav>
        @auth
            <div class="sesion">
                <span class="suave">{{ auth()->user()->nombre ?: auth()->user()->nick }} · {{ auth()->user()->categoria }}</span>
                <form method="post" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit">Salir</button>
                </form>
            </div>
        @endauth
    </div>
</header>

<main class="contenido">
    @if (session('exito'))
        <div class="panel exito" role="status">{{ session('exito') }}</div>
    @endif

    @if ($errors->any())
        <div class="panel errores">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    @yield('contenido')
</main>
</body>
</html>
