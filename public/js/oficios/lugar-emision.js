document.addEventListener('DOMContentLoaded', function () {

    const selector = document.getElementById(
        'lugar_emision_id'
    );

    const contenedor = document.getElementById(
        'campos-nuevo-lugar'
    );

    const municipio = document.getElementById(
        'nuevo_municipio'
    );

    const estado = document.getElementById(
        'nuevo_estado'
    );

    const indicadorNuevo = document.getElementById(
        'nuevo_lugar'
    );

    if (
        !selector ||
        !contenedor ||
        !municipio ||
        !estado ||
        !indicadorNuevo
    ) {
        return;
    }

    function actualizarLugar() {

        const esNuevo = selector.value === 'nuevo';

        contenedor.style.display = esNuevo
            ? 'grid'
            : 'none';

        municipio.required = esNuevo;
        estado.required = esNuevo;

        municipio.disabled = !esNuevo;
        estado.disabled = !esNuevo;

        indicadorNuevo.value = esNuevo ? '1' : '0';

        // El selector sigue siendo obligatorio,
        // pero la opción "nuevo" no es un ID.
        // El backend resolverá la creación del lugar.
    }

    selector.addEventListener(
        'change',
        actualizarLugar
    );

    actualizarLugar();

});