document.addEventListener('DOMContentLoaded', function () {

    const contenedor = document.getElementById(
        'contenedor-conceptos-ruta'
    );

    const botonAgregar = document.getElementById(
        'agregar-concepto-ruta'
    );

    if (!contenedor || !botonAgregar) {
        return;
    }

    const MAX_CONCEPTOS = 10;

    function obtenerFilas() {
        return Array.from(
            contenedor.querySelectorAll('.concepto-ruta')
        );
    }

    function actualizarFilas() {
        const filas = obtenerFilas();

        filas.forEach(function (fila, indice) {

            fila.querySelector('.titulo-concepto-ruta')
                .textContent = `Concepto ${indice + 1}`;

            fila.querySelectorAll('[data-campo]')
                .forEach(function (campo) {

                    const nombre = campo.dataset.campo;

                    campo.name =
                        `rutas[conceptos][${indice}][${nombre}]`;
                });

            fila.querySelector('.btn-quitar-concepto')
                .disabled = filas.length === 1;
        });

        botonAgregar.disabled = filas.length >= MAX_CONCEPTOS;
    }

    botonAgregar.addEventListener('click', function () {

        if (obtenerFilas().length >= MAX_CONCEPTOS) {
            return;
        }

        const primeraFila = obtenerFilas()[0];

        if (!primeraFila) {
            return;
        }

        const nuevaFila = primeraFila.cloneNode(true);

        nuevaFila.querySelectorAll('input, select')
            .forEach(function (campo) {
                campo.value = '';
            });

        const campoId = nuevaFila.querySelector(
            'input[data-campo="id"]'
        );

        if (campoId) {
            campoId.value = '';
        }

        contenedor.appendChild(nuevaFila);

        actualizarFilas();

        // Mantener deshabilitada la sección si
        // el tipo de oficio seleccionado no es Rutas.
        const seccion = contenedor.closest('.detalle-oficio');

        if (seccion && seccion.style.display === 'none') {
            nuevaFila.querySelectorAll('input, select')
                .forEach(function (campo) {
                    campo.disabled = true;
                    campo.required = false;
                });
        } else {
            nuevaFila.querySelectorAll('[data-required="true"]')
                .forEach(function (campo) {
                    campo.required = true;
                });
        }
    });

    contenedor.addEventListener('click', function (evento) {

        const boton = evento.target.closest(
            '.btn-quitar-concepto'
        );

        if (!boton || obtenerFilas().length <= 1) {
            return;
        }

        boton.closest('.concepto-ruta').remove();

        actualizarFilas();
    });

    actualizarFilas();
});