@extends('layouts.app')

@section('titulo', 'Almacenes')

@section('contenido')
    <h1>Almacenes</h1>

    <div class="tabla-scroll">
        <table class="tabla-tarjetas">
            <thead>
            <tr><th>Cuenta</th><th>Almacén</th><th class="num">Productos</th><th class="num">Stock total</th></tr>
            </thead>
            <tbody>
            @foreach ($almacenes as $almacen)
                <tr>
                    <td data-titulo="Cuenta">{{ $almacen['cuenta'] }}</td>
                    <td data-titulo="Almacén">{{ $almacen['nombre'] }}</td>
                    <td data-titulo="Productos" class="num">{{ number_format($almacen['productos']) }}</td>
                    <td data-titulo="Stock total" class="num">{{ \App\Support\Formato::cantidad($almacen['stock']) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
        @if (! $almacenes)
            <div class="vacio">No hay almacenes registrados.</div>
        @endif
    </div>
@endsection
