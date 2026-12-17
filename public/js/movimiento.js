// Pantallas Salidas y Entradas: búsqueda y lista de productos.
(() => {
    const form = document.getElementById('form-movimiento');
    const buscador = document.getElementById('buscar-producto');
    const resultados = document.getElementById('resultados');
    const items = document.getElementById('items');
    const vacio = document.getElementById('sin-items');
    const grabar = document.getElementById('grabar');
    const maximo = Number(form.dataset.maximo);
    const textoGrabar = grabar.textContent;

    // Sigue la numeración de las filas que vuelven tras un error, aunque tenga huecos.
    let contador = [...items.querySelectorAll('input[type=number]')]
        .reduce((n, i) => Math.max(n, Number(i.name.match(/\d+/)[0]) + 1), 0);
    let temporizador = null;
    let pedido = 0;

    const crear = (etiqueta, propiedades = {}) => Object.assign(document.createElement(etiqueta), propiedades);
    const actualizarVacio = () => { vacio.hidden = items.children.length > 0; };

    function mensaje(texto) {
        resultados.replaceChildren(crear('li', { className: 'vacio', textContent: texto }));
    }

    function dividirValores(texto) {
        const unicos = new Map();

        texto.split(';').forEach(valor => {
            const limpio = valor.trim();
            const clave = limpio.toLocaleUpperCase();

            if (limpio && !unicos.has(clave)) unicos.set(clave, limpio);
        });

        return [...unicos.values()];
    }

    function agregar(p) {
        resultados.replaceChildren();
        buscador.value = '';

        const existente = items.querySelector(`[data-noreg="${p.noreg}"] input[type=number]`);
        if (existente) { existente.focus(); existente.select(); return; }
        if (items.children.length >= maximo) { mensaje(`Máximo ${maximo} productos por operación.`); return; }

        const i = contador++;
        const info = `${p.codigo ?? ''} · stock ${p.stock} ${p.unidad ?? ''}`;
        const fila = crear('div', { className: 'item' });
        fila.dataset.noreg = p.noreg;

        const nombre = crear('div', { className: 'item-nombre', textContent: p.detalle });
        nombre.append(crear('div', { className: 'suave', textContent: info }));

        const etiqueta = crear('label', { textContent: 'Cantidad ' });
        const cantidad = crear('input', { type: 'number', name: `items[${i}][cantidad]`, min: '0.0001', step: 'any', required: true, value: 1 });
        cantidad.inputMode = 'decimal';
        etiqueta.append(cantidad);

        const quitar = crear('button', { type: 'button', className: 'quitar', textContent: '✕' });
        quitar.setAttribute('aria-label', 'Quitar');

        fila.append(
            crear('input', { type: 'hidden', name: `items[${i}][producto]`, value: p.noreg }),
            crear('input', { type: 'hidden', name: `items[${i}][nombre]`, value: p.detalle }),
            crear('input', { type: 'hidden', name: `items[${i}][info]`, value: info }),
            nombre, etiqueta, quitar,
        );
        items.append(fila);
        actualizarVacio();
        cantidad.focus();
        cantidad.select();
    }

    async function buscar() {
        const numero = ++pedido;
        const valores = dividirValores(buscador.value).filter(valor => valor.length >= 2);
        if (!valores.length) { resultados.replaceChildren(); return []; }

        try {
            const productos = [];
            const identificadores = new Set();

            for (const valor of valores) {
                const r = await fetch(`${form.dataset.buscar}?q=${encodeURIComponent(valor)}`, {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                });
                if (numero !== pedido) return [];
                if (!r.ok) { mensaje(r.status === 401 ? 'La sesión expiró. Vuelve a ingresar.' : 'No se pudo buscar.'); return []; }

                const lista = await r.json();
                if (numero !== pedido) return [];
                if (!Array.isArray(lista)) { mensaje('La búsqueda devolvió una respuesta inesperada.'); return []; }

                lista.forEach(p => {
                    const identificador = String(p.noreg);
                    if (!identificadores.has(identificador)) {
                        identificadores.add(identificador);
                        productos.push(p);
                    }
                });
            }

            if (numero !== pedido) return [];
            if (!productos.length) { mensaje('Sin resultados'); return []; }

            resultados.replaceChildren(...productos.map(p => {
                const boton = crear('button', { type: 'button', textContent: p.detalle });
                boton.append(crear('div', { className: 'suave', textContent: `${p.codigo ?? ''} · stock ${p.stock}` }));
                boton.addEventListener('click', () => agregar(p));
                const li = crear('li');
                li.append(boton);
                return li;
            }));

            return productos;
        } catch {
            if (numero === pedido) mensaje('Sin conexión. Inténtalo de nuevo.');
            return [];
        }
    }

    buscador.addEventListener('input', () => { clearTimeout(temporizador); temporizador = setTimeout(buscar, 250); });

    // Enter (o lector de código de barras): agrega si el código coincide o hay un solo resultado.
    buscador.addEventListener('keydown', async e => {
        if (e.key !== 'Enter') return;
        e.preventDefault();
        clearTimeout(temporizador);
        const q = buscador.value.trim();
        const lista = await buscar();
        const exactos = lista.filter(p => p.codigo === q);
        if (exactos.length === 1) agregar(exactos[0]);
        else if (lista.length === 1) agregar(lista[0]);
    });

    items.addEventListener('click', e => {
        if (e.target.closest('.quitar')) { e.target.closest('.item').remove(); actualizarVacio(); }
    });

    form.addEventListener('submit', e => {
        if (!items.children.length) { e.preventDefault(); mensaje('Agrega al menos un producto.'); buscador.focus(); return; }
        grabar.disabled = true;
        grabar.textContent = 'Grabando…';
    });

    // Al volver con "Atrás" el navegador puede conservar el botón desactivado.
    window.addEventListener('pageshow', () => { grabar.disabled = false; grabar.textContent = textoGrabar; });
})();
