/*
 * Búsqueda instantánea en tablas: filtra mientras se escribe, en el
 * navegador y sin recargar, igual que los buscadores del panel. No
 * distingue mayúsculas ni acentos.
 *
 *   <input type="search" data-buscador-tabla="idTabla"
 *          [data-buscador-columna="idSelect"]>
 *
 *   - data-buscador-columna (opcional): <select> cuyas opciones tienen como
 *     valor el número de columna (0, 1, …). Vacío = todas las columnas.
 *
 *   <table id="idTabla" [data-paginar="10"]>
 *   <div data-paginacion-de="idTabla"></div>
 *
 *   - data-paginar (opcional): filas por página. La paginación se dibuja en
 *     el contenedor data-paginacion-de, con el texto "Mostrando x a y de z".
 *
 * Si nada coincide, se muestra una fila "Sin coincidencias".
 */
(function () {

    function normalizar(texto) {
        return (texto || '')
            .toLowerCase()
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .replace(/\s+/g, ' ')
            .trim();
    }

    function boton(texto, pagina, opciones) {
        const li = document.createElement('li');
        li.className = 'page-item'
            + (opciones.activo ? ' active' : '')
            + (opciones.deshabilitado ? ' disabled' : '');

        const b = document.createElement('button');
        b.type = 'button';
        b.className = 'page-link';
        b.textContent = texto;
        b.dataset.pagina = pagina;
        b.disabled = !!opciones.deshabilitado;
        if (opciones.activo) {
            b.setAttribute('aria-current', 'page');
        }
        if (opciones.etiqueta) {
            b.setAttribute('aria-label', opciones.etiqueta);
        }

        li.appendChild(b);
        return li;
    }

    // Páginas a mostrar: primera, última y las cercanas a la actual.
    function paginasVisibles(actual, total) {
        const paginas = [];

        for (let p = 1; p <= total; p++) {
            if (p === 1 || p === total || Math.abs(p - actual) <= 2) {
                paginas.push(p);
            } else if (paginas[paginas.length - 1] !== '…') {
                paginas.push('…');
            }
        }

        return paginas;
    }

    function iniciar(input) {
        const tabla = document.getElementById(input.dataset.buscadorTabla);
        const cuerpo = tabla && tabla.tBodies[0];

        if (!cuerpo) {
            return;
        }

        // Filas con datos: se excluye la fila de "no hay registros".
        const filas = Array.from(cuerpo.rows).filter(function (fila) {
            return !(fila.cells.length === 1 && fila.cells[0].colSpan > 1);
        });

        if (filas.length === 0) {
            return;
        }

        const selectorColumna = input.dataset.buscadorColumna
            ? document.getElementById(input.dataset.buscadorColumna)
            : null;
        const porPagina = parseInt(tabla.dataset.paginar, 10) || 0;
        const paginacion = document.querySelector('[data-paginacion-de="' + tabla.id + '"]');
        const columnas = tabla.tHead ? tabla.tHead.rows[0].cells.length : filas[0].cells.length;

        // Texto de cada fila y de cada celda, calculado una sola vez.
        const textos = filas.map(function (fila) {
            return {
                fila: normalizar(fila.textContent),
                celdas: Array.from(fila.cells).map(function (celda) {
                    return normalizar(celda.textContent);
                }),
            };
        });

        const sinCoincidencias = document.createElement('tr');
        sinCoincidencias.hidden = true;
        sinCoincidencias.innerHTML = '<td colspan="' + columnas + '" class="sin-registros">Sin coincidencias para la búsqueda.</td>';
        cuerpo.appendChild(sinCoincidencias);

        let pagina = 1;

        function dibujarPaginacion(total, desde, hasta, paginas) {
            if (!paginacion) {
                return;
            }

            paginacion.innerHTML = '';

            const info = document.createElement('div');
            info.className = 'paginacion-info';
            info.textContent = total === 0
                ? 'Sin resultados'
                : 'Mostrando ' + desde + ' a ' + hasta + ' de ' + total + ' registros';
            paginacion.appendChild(info);

            if (paginas <= 1) {
                return;
            }

            const lista = document.createElement('ul');
            lista.className = 'pagination';
            lista.appendChild(boton('‹', pagina - 1, { deshabilitado: pagina === 1, etiqueta: 'Anterior' }));

            paginasVisibles(pagina, paginas).forEach(function (p) {
                lista.appendChild(p === '…'
                    ? boton('…', 0, { deshabilitado: true })
                    : boton(String(p), p, { activo: p === pagina }));
            });

            lista.appendChild(boton('›', pagina + 1, { deshabilitado: pagina === paginas, etiqueta: 'Siguiente' }));

            const nav = document.createElement('nav');
            nav.setAttribute('aria-label', 'Paginación');
            nav.appendChild(lista);

            const controles = document.createElement('div');
            controles.className = 'paginacion-pedidos';
            controles.innerHTML = '<div class="paginacion-controles"></div>';
            controles.firstChild.appendChild(nav);
            paginacion.appendChild(controles);
        }

        function filtrar() {
            const buscado = normalizar(input.value);
            const columna = selectorColumna && selectorColumna.value !== ''
                ? parseInt(selectorColumna.value, 10)
                : null;

            const coinciden = filas.filter(function (fila, i) {
                if (buscado === '') {
                    return true;
                }

                const texto = columna === null ? textos[i].fila : (textos[i].celdas[columna] || '');

                return texto.includes(buscado);
            });

            const paginas = porPagina ? Math.max(1, Math.ceil(coinciden.length / porPagina)) : 1;
            pagina = Math.min(Math.max(1, pagina), paginas);

            const inicio = porPagina ? (pagina - 1) * porPagina : 0;
            const fin = porPagina ? inicio + porPagina : coinciden.length;
            const enPagina = new Set(coinciden.slice(inicio, fin));

            filas.forEach(function (fila) {
                fila.hidden = !enPagina.has(fila);
            });

            sinCoincidencias.hidden = coinciden.length > 0;
            dibujarPaginacion(coinciden.length, inicio + 1, Math.min(fin, coinciden.length), paginas);
        }

        input.addEventListener('input', function () {
            pagina = 1;
            filtrar();
        });

        if (selectorColumna) {
            selectorColumna.addEventListener('change', function () {
                pagina = 1;
                filtrar();
            });
        }

        if (paginacion) {
            paginacion.addEventListener('click', function (evento) {
                const objetivo = evento.target.closest('[data-pagina]');

                if (objetivo && !objetivo.disabled) {
                    pagina = parseInt(objetivo.dataset.pagina, 10);
                    filtrar();
                    tabla.scrollIntoView({ block: 'nearest' });
                }
            });
        }

        filtrar();
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-buscador-tabla]').forEach(iniciar);
    });
})();
