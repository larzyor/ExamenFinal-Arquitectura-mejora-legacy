@extends('layouts.app')

@section('titulo', 'Traslados')

@section('contenido')
    <h1>Traslados</h1>

    <form method="post" action="{{ route('traslados.store') }}" id="form-traslado" class="formulario"
          data-buscar="{{ route('productos.buscar') }}">
        @csrf
        <input type="hidden" name="envio" value="{{ old('envio', $envio) }}">

        @foreach (['origen' => 'Producto origen', 'destino' => 'Producto destino'] as $lado => $titulo)
            <fieldset class="selector" data-lado="{{ $lado }}">
                <legend>{{ $titulo }}</legend>

                {{-- Los campos *_nombre e *_info solo sirven para volver a mostrar la selección tras un error. --}}
                <input type="hidden" name="{{ $lado }}" value="{{ old($lado) }}" data-campo="noreg">
                <input type="hidden" name="{{ $lado }}_nombre" value="{{ old($lado.'_nombre') }}" data-campo="nombre">
                <input type="hidden" name="{{ $lado }}_info" value="{{ old($lado.'_info') }}" data-campo="info">

                <div class="item" data-elegido @if (! old($lado)) hidden @endif>
                    <div class="item-nombre"><span data-nombre>{{ old($lado.'_nombre') }}</span>
                        <div class="suave" data-info>{{ old($lado.'_info') }}</div>
                    </div>
                    <button type="button" class="boton secundario" data-cambiar>Cambiar</button>
                </div>

                <div data-busqueda @if (old($lado)) hidden @endif>
                    <label class="campo">Almacén/Sucursal
                        <select data-almacen>
                            <option value="">Todos</option>
                            @foreach ($almacenes as $almacen)
                                <option value="{{ $almacen['cuenta'] }}">{{ $almacen['cuenta'] }} {{ $almacen['nombre'] }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="campo">Buscar producto
                        <input type="search" data-q maxlength="100" autocomplete="off" enterkeyhint="search"
                               placeholder="Código o descripción;otro código">
                    </label>
                    <ul class="resultados" data-resultados aria-live="polite"></ul>
                </div>
            </fieldset>
        @endforeach

        <label class="campo">Cantidad
            <input type="number" name="cantidad" value="{{ old('cantidad') }}" min="0.0001" step="any" inputmode="decimal" required>
        </label>

        <label class="campo">Fecha
            <input type="date" name="fecha" value="{{ old('fecha', $hoy) }}" max="{{ $hoy }}" required>
        </label>

        <div class="panel errores" id="aviso" role="alert" hidden></div>

        <button class="boton" type="submit" id="registrar">Registrar</button>
    </form>

    <script src="{{ asset('js/traslado.js') }}" defer></script>
@endsection
