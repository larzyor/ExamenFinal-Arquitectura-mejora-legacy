@extends('layouts.app')

@section('titulo', 'Movimiento de almacén')

@section('contenido')
    <h1>Nuevo movimiento de almacén</h1>
    <p class="suave">
        Se graba en REGISTRO con la fecha de hoy, igual que el sistema actual.
        <a href="{{ route('registros.index', ['sesion' => 3]) }}">Ver movimientos de almacén</a>
    </p>

    <form method="post" action="{{ route('almacen.store') }}" id="form-almacen"
          data-max-items="{{ config('inventario.max_productos') }}">
        @csrf

        <fieldset class="opciones">
            <legend>Tipo de movimiento</legend>
            @foreach ($tipos as $tipo)
                <label>
                    <input type="radio" name="tipo" value="{{ $tipo->value }}" required
                           @checked(old('tipo', 'salida') === $tipo->value)>
                    {{ $tipo->etiqueta() }}
                </label>
            @endforeach
        </fieldset>

        <label class="campo">Usuario responsable
            <input type="text" name="usuario" value="{{ old('usuario', $usuario) }}" maxlength="32" required
                   autocomplete="username" autocapitalize="characters">
        </label>

        <section class="panel mb-4" aria-labelledby="titulo-busqueda-multiple">
            <h2 class="h5" id="titulo-busqueda-multiple">Búsqueda de productos</h2>
            <p class="suave">Ingresa uno o varios códigos o valores separados por punto y coma.</p>

            <div id="buscador-multiple-productos" data-url="{{ route('almacen.buscar') }}" role="search">
                <label class="form-label fw-semibold" for="codigos-producto">Códigos o valores</label>
                <div class="row g-2 align-items-end">
                    <div class="col-12 col-md">
                        <input class="form-control" id="codigos-producto" type="text"
                               placeholder="PAR500; IBU400; AMO500" autocomplete="off"
                               aria-describedby="ayuda-codigos-producto">
                    </div>
                    <div class="col-12 col-sm-auto">
                        <button class="btn btn-primary w-100" id="buscar-varios-productos" type="button">
                            <i class="bi bi-search me-1" aria-hidden="true"></i>Buscar
                        </button>
                    </div>
                    <div class="col-12 col-sm-auto">
                        <button class="btn btn-outline-secondary w-100" id="limpiar-busqueda-productos" type="button">
                            Limpiar
                        </button>
                    </div>
                </div>
                <small class="form-text" id="ayuda-codigos-producto">Separa cada valor con ;. Los espacios y separadores repetidos se ignoran.</small>
            </div>

            <div class="alert mt-3" id="estado-busqueda-productos" role="status" aria-live="polite" hidden></div>

            <div class="mt-3" id="resultados-busqueda-productos" hidden>
                <div class="alert alert-warning" id="codigos-no-encontrados" role="status" hidden></div>
                <div class="table-responsive" id="tabla-resultados-productos" hidden>
                    <table class="table table-striped table-hover align-middle mb-0">
                        <caption class="visually-hidden">Productos encontrados</caption>
                        <thead>
                        <tr>
                            <th scope="col">Código</th>
                            <th scope="col">Detalle</th>
                            <th scope="col">Unidad</th>
                            <th class="text-end" scope="col">Stock</th>
                            <th scope="col"><span class="visually-hidden">Acción</span></th>
                        </tr>
                        </thead>
                        <tbody id="filas-resultados-productos"></tbody>
                    </table>
                </div>
            </div>
        </section>

        <div class="buscador">
            <input type="search" id="buscar-producto" placeholder="Buscar producto o escanear código de barras"
                   autocomplete="off" aria-label="Buscar producto" data-url="{{ route('almacen.buscar') }}">
            <ul class="resultados" id="resultados" aria-live="polite"></ul>
        </div>

        <div class="tabla-scroll">
            <table class="tabla-tarjetas items">
                <thead>
                <tr>
                    <th>Producto</th>
                    <th class="num">Stock actual</th>
                    <th class="num">Cantidad</th>
                    <th class="num">Costo unitario (referencia)</th>
                    <th class="num">Subtotal (referencia)</th>
                    <th></th>
                </tr>
                </thead>
                <tbody id="items">
                @foreach (old('items', []) as $i => $item)
                    <tr data-noreg="{{ $item['producto'] ?? '' }}"
                        data-stock="{{ $item['stock'] ?? '' }}" data-costo="">
                        <td class="principal">
                            <input type="hidden" name="items[{{ $i }}][producto]" value="{{ $item['producto'] ?? '' }}">
                            <input type="hidden" name="items[{{ $i }}][detalle]" value="{{ $item['detalle'] ?? '' }}">
                            <input type="hidden" name="items[{{ $i }}][stock]" value="{{ $item['stock'] ?? '' }}">
                            {{ $item['detalle'] ?? 'Producto '.($item['producto'] ?? '') }}
                        </td>
                        <td data-titulo="Stock actual" class="num">{{ $item['stock'] ?? '' }}</td>
                        <td data-titulo="Cantidad" class="num">
                            <input type="number" name="items[{{ $i }}][cantidad]" value="{{ $item['cantidad'] ?? '' }}"
                                   min="0.0001" max="999999" step="0.0001" inputmode="decimal" required>
                        </td>
                        <td data-titulo="Costo unitario (referencia)" class="num">No disponible</td>
                        <td data-titulo="Subtotal (referencia)" class="num" data-subtotal>—</td>
                        <td><button type="button" class="quitar" aria-label="Quitar">✕</button></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            <div class="vacio" id="sin-items" @if (old('items')) hidden @endif>Busca y agrega productos.</div>
        </div>

        <div class="alert mt-3" id="aviso-items" role="alert" aria-live="polite" hidden></div>
        <p class="text-secondary small mt-3 mb-1">
            Los costos y subtotales son referenciales; el servidor calcula el movimiento con el costo vigente del producto.
        </p>
        <div class="d-flex justify-content-end gap-2 fw-semibold mb-3">
            <span>Total referencial:</span>
            <span id="total-movimiento">—</span>
        </div>

        <div class="acciones">
            <button class="boton" type="submit">Registrar movimiento</button>
            <a class="boton secundario" href="{{ route('almacen.create') }}">Limpiar</a>
        </div>
    </form>

    @push('scripts')
        <script src="{{ asset('js/buscador-productos-multiples.js') }}" defer></script>
    @endpush

    <script>
    (() => {
        const buscador = document.getElementById('buscar-producto');
        const resultados = document.getElementById('resultados');
        const cuerpo = document.getElementById('items');
        const vacio = document.getElementById('sin-items');
        const formulario = document.getElementById('form-almacen');
        const avisoItems = document.getElementById('aviso-items');
        const totalMovimiento = document.getElementById('total-movimiento');
        let contador = cuerpo.rows.length;
        let temporizador = null;
        let ultimaLista = [];

        const formato = n => Number(n).toLocaleString('es-PE', { maximumFractionDigits: 4 });
        const formatoMonto = n => Number(n).toLocaleString('es-PE', { maximumFractionDigits: 6 });
        const maxItems = Number(formulario.dataset.maxItems);

        function actualizarVacio() { vacio.hidden = cuerpo.rows.length > 0; }

        function mostrarAviso(mensaje, tipo = 'warning') {
            avisoItems.className = `alert alert-${tipo} mt-3`;
            avisoItems.textContent = mensaje;
            avisoItems.hidden = false;
        }

        function actualizarValidez(cantidad) {
            const fila = cantidad.closest('tr');
            const stockOriginal = fila.dataset.stock;
            const stock = stockOriginal === '' ? NaN : Number(stockOriginal);
            const valor = cantidad.valueAsNumber;
            const tipo = formulario.querySelector('input[name="tipo"]:checked')?.value;

            cantidad.setCustomValidity('');

            if (tipo === 'salida') {
                if (!Number.isFinite(stock)) {
                    cantidad.removeAttribute('max');

                    if (cantidad.value) {
                        cantidad.setCustomValidity('No se pudo comprobar el stock disponible. Quita y vuelve a agregar el producto.');
                    }

                    return;
                }

                cantidad.max = String(Math.min(stock, 999999));

                if (Number.isFinite(valor) && valor > stock) {
                    cantidad.setCustomValidity(`La cantidad no puede superar el stock disponible (${formato(stock)}).`);
                }
            } else {
                cantidad.max = '999999';
            }
        }

        function actualizarTotales() {
            let total = 0;
            let todosLosCostosDisponibles = cuerpo.rows.length > 0;

            Array.from(cuerpo.rows).forEach(fila => {
                const cantidad = fila.querySelector('input[name$="[cantidad]"]');
                const subtotal = fila.querySelector('[data-subtotal]');
                const costoOriginal = fila.dataset.costo;
                const costo = costoOriginal === '' ? NaN : Number(costoOriginal);
                const valor = cantidad.value === '' ? NaN : Number(cantidad.value);

                if (!Number.isFinite(costo) || !Number.isFinite(valor)) {
                    subtotal.textContent = '—';
                    todosLosCostosDisponibles = false;
                    return;
                }

                const parcial = valor * costo;
                subtotal.textContent = formatoMonto(parcial);
                total += parcial;
            });

            totalMovimiento.textContent = todosLosCostosDisponibles ? formatoMonto(total) : '—';
        }

        function actualizarTodasLasCantidades() {
            cuerpo.querySelectorAll('input[name$="[cantidad]"]').forEach(actualizarValidez);
            actualizarTotales();

            const invalida = Array.from(cuerpo.querySelectorAll('input[name$="[cantidad]"]'))
                .find(cantidad => !cantidad.checkValidity());

            if (invalida) {
                mostrarAviso(invalida.validationMessage);
            } else {
                avisoItems.hidden = true;
            }
        }

        function oculto(nombre, valor) {
            const input = document.createElement('input');
            input.type = 'hidden'; input.name = nombre; input.value = valor;
            return input;
        }

        function agregar(p) {
            const existente = cuerpo.querySelector(`tr[data-noreg="${p.noreg}"] input[type=number]`);
            if (existente) {
                existente.focus();
                existente.select();
                mostrarAviso(`${p.detalle} ya está agregado. Edita la cantidad en la fila existente.`, 'info');
                return;
            }

            if (cuerpo.rows.length >= maxItems) {
                mostrarAviso(`El movimiento admite un máximo de ${maxItems} productos.`);
                return;
            }

            const i = contador++;
            const fila = cuerpo.insertRow();
            fila.dataset.noreg = p.noreg;
            fila.dataset.stock = String(p.stock);
            fila.dataset.costo = Number.isFinite(Number(p.costo)) ? String(p.costo) : '';

            const celdaProducto = fila.insertCell();
            celdaProducto.className = 'principal';
            celdaProducto.append(
                oculto(`items[${i}][producto]`, p.noreg),
                oculto(`items[${i}][detalle]`, p.detalle),
                oculto(`items[${i}][stock]`, String(p.stock)),
                document.createTextNode(p.detalle ?? ''),
            );
            const codigo = document.createElement('div');
            codigo.className = 'suave';
            codigo.textContent = `${p.codigo ?? ''} ${p.unidad ?? ''}`;
            celdaProducto.append(codigo);

            const celdaStock = fila.insertCell();
            celdaStock.className = 'num'; celdaStock.dataset.titulo = 'Stock actual';
            celdaStock.textContent = formato(p.stock);

            const celdaCantidad = fila.insertCell();
            celdaCantidad.className = 'num'; celdaCantidad.dataset.titulo = 'Cantidad';
            const cantidad = document.createElement('input');
            Object.assign(cantidad, {
                type: 'number',
                name: `items[${i}][cantidad]`,
                min: '0.0001',
                max: '999999',
                step: '0.0001',
                required: true,
                value: 1,
            });
            cantidad.inputMode = 'decimal';
            celdaCantidad.append(cantidad);

            const celdaCosto = fila.insertCell();
            celdaCosto.className = 'num';
            celdaCosto.dataset.titulo = 'Costo unitario (referencia)';
            const costo = Number(p.costo);
            celdaCosto.textContent = Number.isFinite(costo) ? formatoMonto(costo) : 'No disponible';

            const celdaSubtotal = fila.insertCell();
            celdaSubtotal.className = 'num';
            celdaSubtotal.dataset.titulo = 'Subtotal (referencia)';
            celdaSubtotal.dataset.subtotal = '';
            celdaSubtotal.textContent = '—';

            const celdaQuitar = fila.insertCell();
            const quitar = document.createElement('button');
            Object.assign(quitar, { type: 'button', className: 'quitar', textContent: '✕' });
            quitar.setAttribute('aria-label', 'Quitar');
            celdaQuitar.append(quitar);

            resultados.replaceChildren();
            buscador.value = '';
            actualizarVacio();
            actualizarValidez(cantidad);
            actualizarTotales();
            mostrarAviso(`${p.detalle} agregado al movimiento.`, 'success');
            cantidad.focus(); cantidad.select();
        }

        async function buscar() {
            const q = buscador.value.trim();
            if (q.length < 2) { resultados.replaceChildren(); ultimaLista = []; return; }

            const respuesta = await fetch(`${buscador.dataset.url}?q=${encodeURIComponent(q)}`, { headers: { Accept: 'application/json' } });
            if (!respuesta.ok) return;
            ultimaLista = await respuesta.json();

            resultados.replaceChildren(...ultimaLista.map(p => {
                const li = document.createElement('li');
                const boton = document.createElement('button');
                boton.type = 'button';
                boton.textContent = `${p.detalle} — ${p.codigo ?? ''} · stock ${formato(p.stock)}`;
                boton.addEventListener('click', () => agregar(p));
                li.append(boton);
                return li;
            }));

            if (!ultimaLista.length) {
                const li = document.createElement('li');
                li.className = 'vacio';
                li.textContent = 'Sin resultados';
                resultados.append(li);
            }
        }

        buscador.addEventListener('input', () => { clearTimeout(temporizador); temporizador = setTimeout(buscar, 250); });

        // Lector de código de barras: escribe el código y pulsa Enter.
        buscador.addEventListener('keydown', async e => {
            if (e.key !== 'Enter') return;
            e.preventDefault();
            clearTimeout(temporizador);
            await buscar();
            const q = buscador.value.trim();
            const exacto = ultimaLista.filter(p => p.codigo === q);
            if (exacto.length === 1) agregar(exacto[0]);
            else if (ultimaLista.length === 1) agregar(ultimaLista[0]);
        });

        cuerpo.addEventListener('click', e => {
            if (e.target.closest('.quitar')) {
                e.target.closest('tr').remove();
                actualizarVacio();
                actualizarTotales();
            }
        });

        document.addEventListener('almacen:agregar-producto', e => agregar(e.detail));

        cuerpo.addEventListener('input', e => {
            if (e.target.matches('input[name$="[cantidad]"]')) {
                actualizarValidez(e.target);
                actualizarTotales();

                if (e.target.checkValidity()) {
                    const invalida = Array.from(cuerpo.querySelectorAll('input[name$="[cantidad]"]'))
                        .find(cantidad => !cantidad.checkValidity());

                    if (!invalida) avisoItems.hidden = true;
                }
            }
        });

        formulario.querySelectorAll('input[name="tipo"]').forEach(radio => {
            radio.addEventListener('change', actualizarTodasLasCantidades);
        });

        formulario.addEventListener('invalid', e => {
            mostrarAviso(e.target.validationMessage || 'Revisa los datos del movimiento.');
        }, true);

        formulario.addEventListener('submit', e => {
            if (!cuerpo.rows.length) {
                e.preventDefault();
                mostrarAviso('Agrega al menos un producto antes de registrar el movimiento.');
                buscador.focus();
                return;
            }

            const cantidades = Array.from(cuerpo.querySelectorAll('input[name$="[cantidad]"]'));
            cantidades.forEach(actualizarValidez);
            const invalida = cantidades.find(cantidad => !cantidad.checkValidity());

            if (invalida) {
                e.preventDefault();
                mostrarAviso(invalida.validationMessage || 'Revisa las cantidades y el stock disponible.');
                invalida.focus();
                invalida.reportValidity();
            }
        });

        actualizarTodasLasCantidades();
    })();
    </script>
@endsection
