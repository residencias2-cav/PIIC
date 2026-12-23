/*
 * Muestra la sección de detalle del tipo de oficio elegido.
 *
 * Cada <option> de #tipo_oficio_id indica, en atributos data-:
 *   - data-seccion:  id de la sección de detalle (vacío si no tiene).
 *   - data-folio:    folio estimado para ese tipo (solo al crear).
 *   - data-contrato: "1" si el tipo no usa cuerpo (contratos y comisiones);
 *                    oculta el cuerpo del oficio, porque su texto lo arma el PDF.
 *
 * Los campos con data-required="true" se vuelven obligatorios solo en la
 * sección activa; los de las secciones ocultas se deshabilitan para que
 * no se envíen.
 */
document.addEventListener('DOMContentLoaded', function () {

    const selectorTipo = document.getElementById('tipo_oficio_id');

    if (!selectorTipo) {
        return;
    }

    const folioVisual = document.getElementById('folio_visual');
    const campoCuerpo = document.getElementById('campo-cuerpo');
    const cuerpo = document.getElementById('cuerpo');

    function activar(contenedor, activo) {
        contenedor.querySelectorAll('input, select, textarea')
            .forEach(function (campo) {
                campo.disabled = !activo;
                campo.required = activo && campo.dataset.required === 'true';
            });
    }

    /*
     * Bloques condicionales dentro de una sección:
     *   <div data-mostrar-si="idCampo=valor">
     * Se muestran solo si el campo tiene ese valor y su sección está activa.
     */
    const condicionales = Array.from(
        document.querySelectorAll('[data-mostrar-si]')
    ).map(function (bloque) {
        const [id, valor] = bloque.dataset.mostrarSi.split('=');

        return { bloque, campo: document.getElementById(id), valor };
    }).filter(function (c) { return c.campo; });

    function aplicarCondicionales() {
        condicionales.forEach(function (c) {
            const seccion = c.bloque.closest('.detalle-oficio');
            const seccionActiva = !seccion || seccion.style.display !== 'none';
            const visible = seccionActiva && c.campo.value === c.valor;

            c.bloque.style.display = visible ? '' : 'none';
            activar(c.bloque, visible);
        });
    }

    condicionales.forEach(function (c) {
        c.campo.addEventListener('change', aplicarCondicionales);
    });

    function actualizar() {
        const opcion = selectorTipo.selectedOptions[0];
        const datos = opcion ? opcion.dataset : {};

        if (folioVisual && datos.folio) {
            folioVisual.value = datos.folio;
        }

        document.querySelectorAll('.detalle-oficio').forEach(function (seccion) {
            const activa = seccion.id === datos.seccion;

            seccion.style.display = activa ? 'block' : 'none';
            activar(seccion, activa);
        });

        if (campoCuerpo && cuerpo) {
            const esContrato = datos.contrato === '1';

            campoCuerpo.style.display = esContrato ? 'none' : '';
            cuerpo.disabled = esContrato;
            cuerpo.required = !esContrato;
        }

        // Después de activar la sección, ocultar lo que no aplica.
        aplicarCondicionales();
    }

    selectorTipo.addEventListener('change', actualizar);

    actualizar();
});
