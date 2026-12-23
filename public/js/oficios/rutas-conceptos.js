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
    }

    botonAgregar.addEventListener('click', function () {
        const primeraFila = obtenerFilas()[0];

        if (!primeraFila) {
            return;
        }

        const nuevaFila = primeraFila.cloneNode(true);

        nuevaFila.querySelectorAll('input, select')
            .forEach(function (campo) {
                // Los campos con valor inicial (p. ej. Recolección
                // completa = No) no se dejan vacíos.
                campo.value = campo.dataset.valorInicial ?? '';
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