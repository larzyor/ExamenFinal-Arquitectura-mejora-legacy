@extends('layouts.guest')

@section('titulo', 'Ingresar')

@section('contenido')
    <div class="text-center mb-4">
        <i class="bi bi-leaf-fill text-primary fs-1" aria-hidden="true"></i>
        <h1 class="h3 mt-2 mb-1">Market Campo Verde</h1>
        <p class="text-secondary mb-0">Ingresa con el mismo usuario y contraseña del sistema actual.</p>
    </div>

    <form method="post" action="{{ route('login.store') }}" id="form-login" novalidate>
        @csrf

        <div class="mb-3">
            <label class="form-label" for="username">Usuario</label>
            <input class="form-control" id="username" type="text" name="username"
                   value="{{ old('username') }}" required autofocus maxlength="32"
                   autocomplete="username" autocapitalize="characters" spellcheck="false">
        </div>

        <div class="mb-3">
            <label class="form-label" for="password">Contraseña</label>
            <input class="form-control" id="password" type="password" name="password"
                   required autocomplete="current-password">
        </div>

        <div class="form-check mb-4">
            <input class="form-check-input" id="recordar" type="checkbox" name="recordar" value="1"
                   @checked(old('recordar'))>
            <label class="form-check-label" for="recordar">Mantener la sesión iniciada</label>
        </div>

        <button class="btn btn-primary w-100" id="bot-ingresar" type="submit">
            <i class="bi bi-box-arrow-in-right me-1" aria-hidden="true"></i>Ingresar
        </button>
    </form>

    @push('scripts')
        <script>
            document.getElementById('form-login').addEventListener('submit', function () {
                const boton = document.getElementById('bot-ingresar');
                boton.disabled = true;
                boton.innerHTML = '<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>Ingresando…';
            });
        </script>
    @endpush
@endsection
