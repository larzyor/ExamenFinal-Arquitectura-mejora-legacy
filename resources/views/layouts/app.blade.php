@php
    $rolAutenticado = strtoupper(trim((string) data_get(
        auth()->user(),
        config('acceso.campo_rol'),
        ''
    )));
    $rutasPermitidas = config('acceso.roles.'.$rolAutenticado, []);
    $accesoPermitido = collect($rutasPermitidas)->contains(
        fn ($patron) => request()->routeIs($patron)
    );

    abort_unless($accesoPermitido, 403);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('titulo', 'Inicio') · Market Campo Verde</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/movimientos.css') }}">
    @stack('estilos')
</head>
<body>
    @include('partials.navbar')

    <main class="container py-4">
        @include('partials.alertas')
        @yield('contenido')
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('js/app.js') }}"></script>
    @stack('scripts')
</body>
</html>
