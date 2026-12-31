document.addEventListener('DOMContentLoaded', function () {
    const trabajadorSelect = document.getElementById('trabajador_id');
    const gerenciaVisual = document.getElementById('gerencia_visual');

    function actualizarGerencia() {
        const opcion = trabajadorSelect.selectedOptions[0];

        gerenciaVisual.value =
            opcion?.dataset.gerenciaNombre || '';
    }

    trabajadorSelect.addEventListener('change', actualizarGerencia);

    actualizarGerencia();
});