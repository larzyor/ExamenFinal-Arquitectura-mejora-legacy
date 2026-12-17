document.addEventListener('DOMContentLoaded', function () {
    const buscador = document.getElementById('buscador-multiple-productos');

    if (!buscador) {
        return;
    }

    const campo = document.getElementById('codigos-producto');
    const botonBuscar = document.getElementById('buscar-varios-productos');
    const botonLimpiar = document.getElementById('limpiar-busqueda-productos');
    const estado = document.getElementById('estado-busqueda-productos');
    const panelResultados = document.getElementById('resultados-busqueda-productos');
    const avisoNoEncontrados = document.getElementById('codigos-no-encontrados');
    const tablaResultados = document.getElementById('tabla-resultados-productos');
    const filasResultados = document.getElementById('filas-resultados-productos');
    const formatoNumero = new Intl.NumberFormat('es-PE', { maximumFractionDigits: 4 });

    function mostrarEstado(mensaje, tipo) {
        estado.className = `alert alert-${tipo} mt-3`;
        estado.textContent = mensaje;
        estado.hidden = false;
    }

    function limpiarResultados() {
        filasResultados.replaceChildren();
        panelResultados.hidden = true;
        avisoNoEncontrados.replaceChildren();
        avisoNoEncontrados.hidden = true;
        tablaResultados.hidden = true;
    }

    function dividirValores(texto) {
        const valoresUnicos = new Map();

        texto.split(';').forEach(function (valor) {
            const limpio = valor.trim();

            if (limpio) {
                const clave = limpio.toLocaleUpperCase();

                if (!valoresUnicos.has(clave)) {
                    valoresUnicos.set(clave, limpio);
                }
            }
        });

        return Array.from(valoresUnicos.values());
    }

    function agregarCelda(fila, contenido, clase) {
        const celda = document.createElement('td');

        if (clase) {
            celda.className = clase;
        }

        celda.textContent = contenido;
        fila.append(celda);
    }

    async function buscarProductos() {
        limpiarResultados();
        estado.hidden = true;

        const valores = dividirValores(campo.value);

        if (valores.length === 0) {
            mostrarEstado('Ingresa al menos un código o valor antes de buscar.', 'warning');
            campo.focus();
            return;
        }

        const valorLargo = valores.find(function (valor) {
            return valor.length > 100;
        });

        if (valorLargo) {
            mostrarEstado('Cada valor debe tener como máximo 100 caracteres.', 'warning');
            campo.focus();
            return;
        }

        const url = buscador.dataset.url;
        const productosEncontrados = [];
        const identificadores = new Set();
        const valoresNoEncontrados = [];

        buscador.setAttribute('aria-busy', 'true');
        campo.disabled = true;
        botonBuscar.disabled = true;
        botonLimpiar.disabled = true;

        try {
            for (let indice = 0; indice < valores.length; indice += 1) {
                const valor = valores[indice];
                mostrarEstado(`Buscando ${indice + 1} de ${valores.length}: ${valor}…`, 'info');

                const respuesta = await fetch(`${url}?q=${encodeURIComponent(valor)}`, {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                });

                if (!respuesta.ok) {
                    if (respuesta.status === 401) {
                        throw new Error('La sesión no está activa. Vuelve a iniciar sesión.');
                    }

                    if (respuesta.status === 403) {
                        throw new Error('No tienes permiso para consultar productos.');
                    }

                    throw new Error(`El servidor respondió con el estado ${respuesta.status}.`);
                }

                let productos;

                try {
                    productos = await respuesta.json();
                } catch {
                    throw new Error('El endpoint no devolvió una respuesta JSON válida.');
                }

                const camposEsperados = ['noreg', 'detalle', 'codigo', 'unidad', 'stock', 'costo'];
                const respuestaValida = Array.isArray(productos)
                    && productos.every(function (producto) {
                        return producto
                            && typeof producto === 'object'
                            && camposEsperados.every(function (nombre) {
                                return Object.prototype.hasOwnProperty.call(producto, nombre);
                            });
                    });

                if (!respuestaValida) {
                    throw new Error('La respuesta del endpoint tiene un formato inesperado.');
                }

                if (productos.length === 0) {
                    valoresNoEncontrados.push(valor);
                    continue;
                }

                productos.forEach(function (producto) {
                    const identificador = String(producto.noreg);

                    if (!identificadores.has(identificador)) {
                        identificadores.add(identificador);
                        productosEncontrados.push(producto);
                    }
                });
            }

            productosEncontrados.forEach(function (producto) {
                const fila = document.createElement('tr');
                const stock = Number(producto.stock);

                agregarCelda(fila, producto.codigo ?? '—');
                agregarCelda(fila, producto.detalle ?? '—');
                agregarCelda(fila, producto.unidad ?? '—');
                agregarCelda(
                    fila,
                    Number.isFinite(stock) ? formatoNumero.format(stock) : '—',
                    'text-end'
                );

                const celdaAccion = document.createElement('td');
                const botonAgregar = document.createElement('button');
                botonAgregar.type = 'button';
                botonAgregar.className = 'btn btn-sm btn-outline-primary';
                botonAgregar.textContent = 'Agregar';
                botonAgregar.setAttribute(
                    'aria-label',
                    `Agregar ${producto.codigo ?? producto.detalle ?? 'producto'} al movimiento`
                );
                botonAgregar.addEventListener('click', function () {
                    document.dispatchEvent(new CustomEvent('almacen:agregar-producto', {
                        detail: producto,
                    }));
                });
                celdaAccion.append(botonAgregar);
                fila.append(celdaAccion);

                filasResultados.append(fila);
            });

            panelResultados.hidden = false;
            tablaResultados.hidden = productosEncontrados.length === 0;

            if (valoresNoEncontrados.length > 0) {
                avisoNoEncontrados.textContent = `Sin resultados para: ${valoresNoEncontrados.join(', ')}.`;
                avisoNoEncontrados.hidden = false;
            }

            const cantidad = productosEncontrados.length;
            const mensaje = cantidad === 1
                ? 'Se encontró 1 producto.'
                : `Se encontraron ${cantidad} productos.`;
            mostrarEstado(mensaje, valoresNoEncontrados.length === valores.length ? 'warning' : 'success');
        } catch (error) {
            limpiarResultados();
            console.error('Error al buscar varios productos:', error);
            mostrarEstado(
                `No se pudo completar la búsqueda. ${error instanceof Error ? error.message : 'Intenta nuevamente.'}`,
                'danger'
            );
        } finally {
            buscador.removeAttribute('aria-busy');
            campo.disabled = false;
            botonBuscar.disabled = false;
            botonLimpiar.disabled = false;
        }
    }

    botonBuscar.addEventListener('click', buscarProductos);

    campo.addEventListener('keydown', function (evento) {
        if (evento.key === 'Enter') {
            evento.preventDefault();
            buscarProductos();
        }
    });

    botonLimpiar.addEventListener('click', function () {
        campo.value = '';
        limpiarResultados();
        estado.hidden = true;
        campo.focus();
    });
});
