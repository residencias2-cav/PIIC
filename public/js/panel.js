/*
 * Panel de trabajo: cambia la sección visible desde el menú lateral y
 * filtra las filas de cada tabla con su buscador.
 *
 * - Botones con data-panel="id": muestran la sección con ese id ("inicio"
 *   muestra el resumen). data-menu-parent marca el grupo del menú activo.
 * - <input data-busqueda="idTabla">: oculta las filas que no contienen el texto.
 */
document.addEventListener('DOMContentLoaded', function () {

    const botones = document.querySelectorAll('[data-panel]');
    const inicio = document.getElementById('inicio');
    const paneles = document.querySelectorAll('.panel');
    const contenido = document.querySelector('.contenido');

    function mostrarPanel(panelId) {

        contenido.scrollTop = 0;
        inicio.style.display = panelId === 'inicio' ? 'block' : 'none';

        paneles.forEach(function (panel) {
            panel.classList.toggle('visible', panel.id === panelId);
        });

        botones.forEach(function (boton) {
            const grupoActivo = panelId.startsWith('historial-')
                ? panelId.slice('historial-'.length)
                : ['general', 'alm', 'int'].includes(panelId)
                    ? panelId
                    : null;
            const panelSeleccionado = boton.dataset.panel === panelId;
            const grupoSeleccionado = boton.dataset.menuParent === grupoActivo;

            boton.classList.toggle('activo', panelSeleccionado || grupoSeleccionado);
        });

    }

    botones.forEach(function (boton) {

        boton.addEventListener('click', function (evento) {
            if (boton.hasAttribute('href')) {
                evento.preventDefault();
            }

            mostrarPanel(boton.dataset.panel);
        });

    });

    document.querySelectorAll('[data-busqueda]').forEach(function (input) {

        input.addEventListener('input', function () {

            const tabla = document.getElementById(input.dataset.busqueda);

            if (!tabla) {
                return;
            }

            const texto = input.value.toLowerCase().trim();

            tabla.querySelectorAll('tbody tr').forEach(function (fila) {
                fila.style.display = fila.textContent.toLowerCase().includes(texto)
                    ? ''
                    : 'none';
            });

        });

    });

    // Pestañas de la actividad pendiente: cada botón muestra solo su lista.
    document.querySelectorAll('[data-pestanas]').forEach(function (tarjeta) {
        const pestanas = tarjeta.querySelectorAll('[data-pestana]');

        pestanas.forEach(function (pestana) {
            pestana.addEventListener('click', function () {
                pestanas.forEach(function (otra) {
                    const activa = otra === pestana;

                    otra.classList.toggle('activo', activa);
                    otra.setAttribute('aria-selected', activa ? 'true' : 'false');
                    document.getElementById(otra.dataset.pestana).hidden = !activa;
                });
            });
        });
    });

    // Al entrar al panel se muestra Inicio.
    mostrarPanel('inicio');

});
