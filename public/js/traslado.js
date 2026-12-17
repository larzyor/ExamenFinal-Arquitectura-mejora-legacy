// Pantalla Traslados: un buscador para el producto de origen y otro para el de destino.
(() => {
    const form = document.getElementById('form-traslado');
    const aviso = document.getElementById('aviso');
    const registrar = document.getElementById('registrar');
    const textoRegistrar = registrar.textContent;

    const crear = (etiqueta, propiedades = {}) => Object.assign(document.createElement(etiqueta), propiedades);

    function avisar(texto) {
        aviso.textContent = texto;
        aviso.hidden = !texto;
    }

    function selector(raiz) {
        const $ = s => raiz.querySelector(s);
        const campo = n => $(`[data-campo="${n}"]`);
        const q = $('[data-q]');
        const almacen = $('[data-almacen]');
        const resultados = $('[data-resultados]');
        let temporizador = null;
        let pedido = 0;

        const mensaje = texto => resultados.replaceChildren(crear('li', { className: 'vacio', textContent: texto }));

        function dividirValores(texto) {
            const unicos = new Map();

            texto.split(';').forEach(valor => {
                const limpio = valor.trim();
                const clave = limpio.toLocaleUpperCase();

                if (limpio && !unicos.has(clave)) unicos.set(clave, limpio);
            });

            return [...unicos.values()];
        }

        function elegir(p) {
            clearTimeout(temporizador);
            pedido++; // descarta cualquier búsqueda en curso
            campo('noreg').value = p.noreg;
            campo('nombre').value = $('[data-nombre]').textContent = p.descripcion;
            campo('info').value = $('[data-info]').textContent = `${p.almacen} · stock ${p.stock} ${p.unidad} · precio ${p.precio}`;
            $('[data-elegido]').hidden = false;
            $('[data-busqueda]').hidden = true;
            resultados.replaceChildren();
            avisar('');
        }

        $('[data-cambiar]').addEventListener('click', () => {
            campo('noreg').value = campo('nombre').value = campo('info').value = '';
            $('[data-elegido]').hidden = true;
            $('[data-busqueda]').hidden = false;
            q.focus();
            q.select();
        });

        async function buscar() {
            const numero = ++pedido;
            const valores = dividirValores(q.value).filter(valor => valor.length >= 2);
            if (!valores.length) { resultados.replaceChildren(); return []; }

            try {
                const productos = [];
                const identificadores = new Set();

                for (const valor of valores) {
                    const url = `${form.dataset.buscar}?q=${encodeURIComponent(valor)}&almacen=${encodeURIComponent(almacen.value)}`;
                    const r = await fetch(url, {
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
                    const boton = crear('button', { type: 'button', textContent: p.descripcion });
                    boton.append(crear('div', { className: 'suave', textContent: `Precio ${p.precio} · Stock ${p.stock} ${p.unidad} · ${p.almacen}` }));
                    boton.addEventListener('click', () => elegir(p));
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

        q.addEventListener('input', () => { clearTimeout(temporizador); temporizador = setTimeout(buscar, 250); });
        almacen.addEventListener('change', buscar);

        // Enter (o lector de código de barras): elige si hay un único resultado.
        q.addEventListener('keydown', async e => {
            if (e.key !== 'Enter') return;
            e.preventDefault();
            clearTimeout(temporizador);
            const lista = await buscar();
            if (lista.length === 1) elegir(lista[0]);
        });

        return { valor: () => campo('noreg').value };
    }

    const [origen, destino] = [...form.querySelectorAll('.selector')].map(selector);

    form.addEventListener('submit', e => {
        const error = !origen.valor() ? 'Selecciona el producto de origen.'
            : !destino.valor() ? 'Selecciona el producto de destino.'
            : origen.valor() === destino.valor() ? 'El producto de origen y el de destino deben ser distintos.'
            : '';
        avisar(error);
        if (error) { e.preventDefault(); return; }
        registrar.disabled = true;
        registrar.textContent = 'Registrando…';
    });

    // Al volver con "Atrás" el navegador puede conservar el botón desactivado.
    window.addEventListener('pageshow', () => { registrar.disabled = false; registrar.textContent = textoRegistrar; });
})();
