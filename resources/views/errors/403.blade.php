@extends('layouts.app')

@section('titulo', 'Sin permiso')

@section('contenido')
    <h1>Sin permiso</h1>
    <div class="panel errores" role="alert">{{ $exception->getMessage() ?: 'No tienes permiso para ver esta página.' }}</div>
    @if ($rol = auth()->user()?->rol())
        <p><a class="boton" href="{{ route($rol->rutaInicio()) }}">Volver al inicio</a></p>
    @endif
@endsection
