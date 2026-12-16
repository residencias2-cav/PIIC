document.addEventListener('DOMContentLoaded', function () {

    const contenedor = document.getElementById(
        'contenedor-destinatarios'
    );

    const botonAgregar = document.getElementById(
        'agregar-destinatario'
    );

    if (!contenedor || !botonAgregar) {
        return;
    }

    function obtenerFilas() {
        return Array.from(
            contenedor.querySelectorAll('.fila-destinatario')
        );
    }

    function actualizarDestinatarios() {

        const filas = obtenerFilas();

        if (filas.length === 0) {
            return;
        }

        const seleccionados = filas
            .map(fila => fila.querySelector('.select-destinatario').value)
            .filter(Boolean);

        filas.forEach(function (fila, indice) {

            const etiqueta = fila.querySelector(
                '.etiqueta-destinatario'
            );

            const select = fila.querySelector(
                '.select-destinatario'
            );

            const botonQuitar = fila.querySelector(
                '.btn-quitar-destinatario'
            );

            etiqueta.textContent = `Destinatario ${indice + 1}`;

            botonQuitar.disabled = filas.length === 1;

            Array.from(select.options).forEach(function (opcion) {

                if (!opcion.value) {
                    return;
                }

                opcion.disabled =
                    opcion.value !== select.value &&
                    seleccionados.includes(opcion.value);
            });

        });

        const totalDisponibles = filas[0]
            .querySelectorAll('option[value]:not([value=""])')
            .length;

        botonAgregar.disabled =
            filas.length >= totalDisponibles;
    }

    botonAgregar.addEventListener('click', function () {

        const primeraFila = obtenerFilas()[0];

        if (!primeraFila) {
            return;
        }

        const nuevaFila = primeraFila.cloneNode(true);

        const select = nuevaFila.querySelector(
            '.select-destinatario'
        );

        select.value = '';

        contenedor.appendChild(nuevaFila);

        actualizarDestinatarios();
    });

    contenedor.addEventListener('click', function (evento) {

        const botonQuitar = evento.target.closest(
            '.btn-quitar-destinatario'
        );

        if (!botonQuitar) {
            return;
        }

        if (obtenerFilas().length <= 1) {
            return;
        }

        botonQuitar.closest('.fila-destinatario').remove();

        actualizarDestinatarios();
    });

    contenedor.addEventListener('change', function (evento) {

        if (evento.target.matches('.select-destinatario')) {
            actualizarDestinatarios();
        }

    });

    actualizarDestinatarios();

});