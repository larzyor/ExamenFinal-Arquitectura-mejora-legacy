@extends('layouts.app')

@section('titulo', $titulo)

@section('contenido')
    <h1>{{ $titulo }}</h1>

    <form method="post" action="{{ route($tipo === 'salida' ? 'salidas.store' : 'entradas.store') }}" id="form-movimiento"
          class="formulario" data-buscar="{{ route('movimientos.productos') }}" data-maximo="{{ $maximo }}">
        @csrf
        <input type="hidden" name="envio" value="{{ old('envio', $envio) }}">

        <label class="campo">Nº Doc
            <input type="text" name="documento" value="{{ old('documento') }}" maxlength="16" required autocomplete="off">
        </label>

        <label class="campo">Fecha
            <input type="date" name="fecha" value="{{ old('fecha', $hoy) }}" max="{{ $hoy }}" required>
        </label>

        <label class="campo">Turno
            <select name="turno" required>
                @foreach ($turnos as $codigo => $nombre)
                    <option value="{{ $codigo }}" @selected((string) old('turno') === (string) $codigo)>{{ $nombre }}</option>
                @endforeach
            </select>
        </label>

        <label class="campo">Detalle Mov.
            <select name="movimiento" required>
                @foreach ($movimientos as $clave => $movimiento)
                    <option value="{{ $clave }}" @selected(old('movimiento') === $clave)>{{ $movimiento['nombre'] }}</option>
                @endforeach
            </select>
        </label>

        <label class="campo">Texto libre (opcional)
            <input type="text" name="texto" value="{{ old('texto') }}" maxlength="100" autocomplete="off"
                   placeholder="Ej.: POR CONTEO EN PRODUCTOS">
        </label>

        <div class="buscador">
            <label class="campo">Productos (máximo {{ $maximo }})
                <input type="search" id="buscar-producto" maxlength="100" autocomplete="off" enterkeyhint="search"
                       placeholder="Código o descripción;otro código">
            </label>
            <ul class="resultados" id="resultados" aria-live="polite"></ul>
        </div>

        <div id="items">
            @foreach (old('items', []) as $i => $item)
                <div class="item" data-noreg="{{ $item['producto'] ?? '' }}">
                    <input type="hidden" name="items[{{ $i }}][producto]" value="{{ $item['producto'] ?? '' }}">
                    <input type="hidden" name="items[{{ $i }}][nombre]" value="{{ $item['nombre'] ?? '' }}">
                    <input type="hidden" name="items[{{ $i }}][info]" value="{{ $item['info'] ?? '' }}">
                    <div class="item-nombre">{{ $item['nombre'] ?? 'Producto '.($item['producto'] ?? '') }}
                        <div class="suave">{{ $item['info'] ?? '' }}</div>
                    </div>
                    <label>Cantidad
                        <input type="number" name="items[{{ $i }}][cantidad]" value="{{ $item['cantidad'] ?? '' }}"
                               min="0.0001" step="any" inputmode="decimal" required>
                    </label>
                    <button type="button" class="quitar" aria-label="Quitar">✕</button>
                </div>
            @endforeach
        </div>
        <div class="vacio" id="sin-items" @if (old('items')) hidden @endif>Busca y agrega productos.</div>

        <button class="boton" type="submit" id="grabar">Grabar {{ $tipo }}</button>
    </form>

    <script src="{{ asset('js/movimiento.js') }}" defer></script>
@endsection
