<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <x-favicon />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Registrar pedido</title>

    <link rel="stylesheet" href="{{ asset('css/cavi.css') }}">
    <link rel="stylesheet" href="{{ asset('css/catalogos.css') }}">
    <link rel="stylesheet" href="{{ asset('css/pedido-tabular.css') }}">
</head>

<body>

<div class="cavi-page cavi-page-interna">
<x-cavi-background />
<main class="formulario-card formulario-card-pedido {{ ($formatoFormulario ?? 'vertical') === 'tabular' ? 'formulario-card-tabular' : '' }}">

    <header class="formulario-header">
        <div class="catalogo-linea"></div>

        <div>
            <h1 class="formulario-titulo">Registrar pedido</h1>
            <p class="formulario-descripcion">
                Ingresa la información general del pedido.
            </p>
        </div>

        <a
            href="{{ ($formatoFormulario ?? 'vertical') === 'tabular' ? route('pedido.create') : route('pedido.create.tabular') }}"
            class="btn btn-secundario"
        >
            Cambiar formato
        </a>

                <a href="{{ route('pedido.index') }}" class="btn btn-principal">
                    Regresar a pedidos
                </a>
        
    </header>

    @if ($errors->any())
        <div class="mensaje-error">
            <strong>Revisa la información:</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    

    <form
        action="{{ route('pedido.store') }}"
        method="POST"
        class="{{ ($formatoFormulario ?? 'vertical') === 'tabular' ? 'formulario-pedido-tabular' : '' }}"
    >
        @csrf

        {{-- IDENTIFICACIÓN --}}
        <section id="seccion-identificacion" class="formulario-seccion">
            <h2 class="formulario-seccion-titulo">Identificación</h2>

            <div class="formulario-grid">

                <div class="campo campo-bloqueado">
                    <label for="fecha_visual">Fecha</label>

                    <input
                        type="date"
                        id="fecha_visual"
                        value="{{ old('fecha', now()->toDateString()) }}"
                        readonly
                    >

                    <input
                        type="hidden"
                        name="fecha"
                        value="{{ old('fecha', now()->toDateString()) }}"
                    >
                </div>

                <div class="campo campo-bloqueado">
                    <label for="folio_visual">Folio estimado</label>

                    <input
                        type="text"
                        id="folio_visual"
                        value="{{ isset($foliosEstimados[old('tipo_pedido_id')]) ? $foliosEstimados[old('tipo_pedido_id')] : 'Selecciona un tipo de pedido' }}"
                        readonly
                    >

                    <small
                        id="folio_estimado_ayuda"
                        class="campo-ayuda"
                        data-resumen="Selecciona un tipo de pedido"
                    >
                        No se reserva; el folio definitivo se confirma al guardar.
                    </small>
                </div>

            </div>
        </section>

        {{-- CLASIFICACIÓN --}}
        <section id="seccion-clasificacion" class="formulario-seccion">
            <h2 class="formulario-seccion-titulo">Clasificación</h2>

            <div class="formulario-grid">

                <div class="campo">
                    <label for="tipo_pedido_id">Tipo de pedido</label>

                    <select id="tipo_pedido_id" name="tipo_pedido_id" required>
                        <option value="">Selecciona un tipo de pedido</option>

                        @foreach ($tiposPedido as $tipoPedido)
                            <option
                                value="{{ $tipoPedido->id }}"
                                data-nombre="{{ strtolower(trim($tipoPedido->nombre)) }}"
                                data-folio-estimado="{{ $foliosEstimados[$tipoPedido->id] ?? '' }}"
                                @selected(old('tipo_pedido_id') == $tipoPedido->id)
                            >
                                {{ $tipoPedido->nombre }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="campo">
                    <label for="tipo_compra_id">Tipo de compra</label>

                    <select id="tipo_compra_id" name="tipo_compra_id" required>
                        <option value="">Selecciona un tipo de compra</option>

                        @foreach ($tiposCompra as $tipoCompra)
                            <option
                                value="{{ $tipoCompra->id }}"
                                @selected(old('tipo_compra_id') == $tipoCompra->id)
                            >
                                {{ $tipoCompra->nombre }}
                            </option>
                        @endforeach
                    </select>
                </div>

            </div>

        </section>

        {{-- ORIGEN --}}
        <section id="seccion-origen" class="formulario-seccion">
            <h2 class="formulario-seccion-titulo">Origen</h2>

            <div class="formulario-grid">

                <div class="campo campo-bloqueado">
                    <label for="gerencia_visual">Gerencia</label>
                    <input
                        type="text"
                        id="gerencia_visual"
                        value="{{ $gerencia->nombre }}"
                        readonly
                    >
                    <input
                        type="hidden"
                        name="gerencia_id"
                        value="{{ $gerencia->id }}"
                    >
                </div>

                <div class="campo">
                    <label for="empresa_id">Empresa</label>

                    <select id="empresa_id" name="empresa_id" required>
                        <option value="">Selecciona una empresa</option>

                        @foreach ($empresas as $empresa)
                            <option
                                value="{{ $empresa->id }}"
                                @selected(old('empresa_id') == $empresa->id)
                            >
                                {{ $empresa->nombre }}
                            </option>
                        @endforeach
                    </select>
                </div>

            </div>

            <div class="formulario-grid">

                <div class="campo">
                    <label for="proyecto_id">Proyecto</label>

                    <select id="proyecto_id" name="proyecto_id" required>
                        <option value="">Selecciona un proyecto</option>

                        @foreach ($proyectos as $proyecto)
                            <option
                                value="{{ $proyecto->id }}"
                                @selected(old('proyecto_id') == $proyecto->id)
                            >
                                {{ $proyecto->nombre }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="campo">
                    <label for="ubicacion_id">Ubicación</label>

                    <select id="ubicacion_id" name="ubicacion_id" required>
                        <option value="">Selecciona una ubicación</option>

                        @foreach ($ubicaciones as $ubicacion)
                            <option
                                value="{{ $ubicacion->id }}"
                                @selected(old('ubicacion_id') == $ubicacion->id)
                            >
                                {{ $ubicacion->nombre }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Se oculta en pedidos internos y de almacén (pendiente de confirmar). --}}
                <div class="campo" id="campo-proveedor" style="display: none;">
                    <label for="proveedor_id">Proveedor</label>

                    <select id="proveedor_id" name="proveedor_id" data-required="true" disabled>
                        <option value="">Selecciona un proveedor</option>

                        @foreach ($proveedores as $proveedor)
                            <option
                                value="{{ $proveedor->id }}"
                                @selected(old('proveedor_id') == $proveedor->id)
                            >
                                {{ $proveedor->nombre }}
                            </option>
                        @endforeach
                    </select>
                </div>

            </div>
        </section>

        {{-- INFORMACIÓN ECONÓMICA --}}
        <section id="seccion-economica" class="formulario-seccion">
            <h2 class="formulario-seccion-titulo">Información económica</h2>

            <div class="formulario-grid">

                <div class="campo">
                    <label for="monto_credito">Monto de crédito</label>

                    <input
                        type="number"
                        id="monto_credito"
                        name="monto_credito"
                        value="{{ old('monto_credito') }}"
                        min="0"
                        step="1"
                        placeholder="0"
                        required
                    >
                </div>

                <div class="campo">
                    <label for="monto">Monto</label>

                    <input
                        type="number"
                        id="monto"
                        name="monto"
                        value="{{ old('monto') }}"
                        min="0"
                        step="1"
                        placeholder="0"
                        required
                    >
                </div>

            </div>
        </section>

        {{-- OBSERVACIONES --}}
        <section id="seccion-observaciones" class="formulario-seccion">
            <h2 class="formulario-seccion-titulo">Detalle</h2>

            <div class="campo">
                <label for="observaciones">Observaciones</label>

                <textarea
                    id="observaciones"
                    name="observaciones"
                    rows="4"
                    maxlength="200"
                    placeholder="Observaciones del pedido"
                    required
                >{{ old('observaciones') }}</textarea>
            </div>
        </section>

        {{-- PEDIDO INTERNO --}}
        <section
            id="seccion-pedido-interno"
            class="formulario-seccion"
            style="display: none;"
        >
            <h2 class="formulario-seccion-titulo">
                Información del pedido interno
            </h2>

            <div class="formulario-grid">

                <div class="campo">
                    <label for="tipo_servicio_id">Tipo de servicio</label>

                    <select
                        id="tipo_servicio_id"
                        name="pedido_interno[tipo_servicio_id]"
                        data-required="true"
                    >
                        <option value="">Selecciona un tipo de servicio</option>

                        @foreach ($tiposServicio as $tipoServicio)
                            <option
                                value="{{ $tipoServicio->id }}"
                                @selected(old('pedido_interno.tipo_servicio_id') == $tipoServicio->id)
                            >
                                {{ $tipoServicio->nombre }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="campo">
                    <label for="fecha_entrega">Fecha de entrega</label>

                    <input
                        type="date"
                        id="fecha_entrega"
                        name="pedido_interno[fecha_entrega]"
                        value="{{ old('pedido_interno.fecha_entrega') }}"
                        data-required="true"
                    >
                </div>

            </div>

            <div class="campo">
                <label for="fecha_devolucion">Fecha de devolución</label>

                <input
                    type="date"
                    id="fecha_devolucion"
                    name="pedido_interno[fecha_devolucion]"
                    value="{{ old('pedido_interno.fecha_devolucion') }}"
                    data-required="true"
                >
            </div>

            <div class="campo">
                <label for="descripcion_interna">Descripción</label>

                <textarea
                    id="descripcion_interna"
                    name="pedido_interno[descripcion]"
                    rows="3"
                    maxlength="100"
                    data-required="true"
                >{{ old('pedido_interno.descripcion') }}</textarea>
            </div>
        </section>

        {{-- PEDIDO ALM --}}
        <section
            id="seccion-partidas"
            class="formulario-seccion"
            style="display: none;"
        >
            <h2 id="titulo-seccion-partidas" class="formulario-seccion-titulo">
                Detalle de partidas del pedido
            </h2>

            <div id="contenedor-partidas">

                @php
                    $partidasAnteriores = old('detalles', []);
                @endphp

                @foreach ($partidasAnteriores as $indice => $detalle)

                    <div class="partida-pedido">

                        <h3>
                            Partida
                            <span class="numero-partida">{{ $loop->iteration }}</span>
                        </h3>

                        <div class="partida-campos">
                            <div class="campo">
                                <label>Cantidad</label>

                                <input
                                    type="number"
                                    name="detalles[{{ $indice }}][cantidad]"
                                    value="{{ $detalle['cantidad'] ?? '' }}"
                                    min="1"
                                    data-required="true"
                                >
                            </div>

                            {{-- UNIDAD --}}
                            <div class="campo">
                                <label>Unidad</label>

                                <select
                                    name="detalles[{{ $indice }}][unidad_id]"
                                    data-required="true"
                                >
                                    <option value="">Selecciona una unidad</option>

                                    @foreach ($unidades as $unidad)
                                        <option
                                            value="{{ $unidad->id }}"
                                            @selected(($detalle['unidad_id'] ?? '') == $unidad->id)
                                        >
                                            {{ $unidad->nombre }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="campo">
                                <label>Descripción</label>
                                <input
                                    type="text"
                                    name="detalles[{{ $indice }}][descripcion]"
                                    value="{{ $detalle['descripcion'] ?? '' }}"
                                    maxlength="100"
                                    data-required="true"
                                >
                            </div>

                            <div class="campo">
                                <label>Uso</label>
                                <textarea
                                    name="detalles[{{ $indice }}][uso]"
                                    rows="2"
                                    data-required="true"
                                >{{ $detalle['uso'] ?? '' }}</textarea>
                            </div>

                            <div class="campo">
                                <label>A crédito</label>
                                <select
                                    name="detalles[{{ $indice }}][credito]"
                                    data-required="true"
                                >
                                    <option value="">Selecciona una opción</option>
                                    <option value="1" @selected(($detalle['credito'] ?? '') == '1')>Sí</option>
                                    <option value="0" @selected(($detalle['credito'] ?? '') == '0')>No</option>
                                </select>
                            </div>

                            <div class="campo">
                                <label>Fecha de pago</label>
                                <input
                                    type="date"
                                    name="detalles[{{ $indice }}][fecha_pago]"
                                    value="{{ $detalle['fecha_pago'] ?? '' }}"
                                    data-required="true"
                                >
                            </div>

                            <div class="campo">
                                <label>Código</label>
                                <input
                                    type="text"
                                    name="detalles[{{ $indice }}][codigo]"
                                    value="{{ $detalle['codigo'] ?? '' }}"
                                    data-required="true"
                                >
                            </div>
                        </div>

                        <button
                            type="button"
                            class="btn btn-secundario eliminar-partida"
                        >
                            Eliminar partida
                        </button>

                    </div>

                @endforeach

            </div>

            <button
                type="button"
                id="agregar-partida"
                class="btn btn-secundario"
            >
                Agregar partida
            </button>
        </section>

        {{-- BOTONES --}}
        <div class="formulario-acciones">

            <a href="{{ route('pedido.index') }}" class="btn btn-secundario">
                Cancelar
            </a>

            <button type="submit" class="btn btn-secundario">
                Guardar como borrador
            </button>

            <button
                type="submit"
                name="enviar_a_gerencia"
                value="1"
                class="btn btn-principal"
                data-system-confirm="El pedido se guardará y se enviará a Gerencia para revisión. ¿Continuar?"
            >
                Guardar y enviar a Gerencia
            </button>

        </div>

    </form>

</main>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const tipoPedido = document.getElementById('tipo_pedido_id');
    const folioVisual = document.getElementById('folio_visual');
    const folioEstimadoAyuda = document.getElementById('folio_estimado_ayuda');
    const seccionInterno = document.getElementById('seccion-pedido-interno');
    const seccionPartidas = document.getElementById('seccion-partidas');
    const tituloSeccionPartidas = document.getElementById('titulo-seccion-partidas');

    const contenedor = document.getElementById('contenedor-partidas');
    const botonAgregar = document.getElementById('agregar-partida');


    // MOSTRAR U OCULTAR SECCIONES
    function configurarSeccion(seccion, mostrar) {

        seccion.style.display = mostrar ? 'block' : 'none';

        seccion.querySelectorAll('input, select, textarea').forEach(campo => {

            campo.disabled = !mostrar;

            if (campo.dataset.required === 'true') {
                campo.required = mostrar;
            }
        });

    }

    // ACTUALIZAR TIPO DE PEDIDO
    function actualizarTipoPedido() {

        const tipoId = tipoPedido.value;
        const opcionSeleccionada = tipoPedido.selectedOptions[0];

        if (tipoId) {
            folioVisual.value = opcionSeleccionada.dataset.folioEstimado || 'No disponible';
            folioEstimadoAyuda.textContent =
                'Estimación para ' + opcionSeleccionada.text.trim() +
                '. No se reserva; el folio definitivo se confirma al guardar.';
        } else {
            folioVisual.value = 'Selecciona un tipo de pedido';
            folioEstimadoAyuda.textContent =
                'Estimaciones al abrir: ' + folioEstimadoAyuda.dataset.resumen +
                '. No se reserva; el folio definitivo se confirma al guardar.';
        }

        configurarSeccion(
            seccionInterno,
            tipoId === '2'
        );

        const nombreTipo = (opcionSeleccionada?.dataset.nombre || '').trim().toLowerCase();

        // El proveedor aplica solo a pedidos generales.
        const esInternoOAlmacen = nombreTipo === 'pedido interno'
            || nombreTipo.includes('almacen')
            || nombreTipo.includes('almacén');

        configurarSeccion(
            document.getElementById('campo-proveedor'),
            nombreTipo !== '' && !esInternoOAlmacen
        );

        const mostrarPartidas = nombreTipo !== '';
        configurarSeccion(
            seccionPartidas,
            mostrarPartidas
        );

        tituloSeccionPartidas.textContent = nombreTipo === 'pedido interno'
            ? 'Partidas del pedido interno'
            : (nombreTipo.includes('almacen') || nombreTipo.includes('almacén')
                ? 'Partidas del pedido ALM'
                : 'Partidas del pedido general');

        if (
            document.querySelector('.formulario-pedido-tabular')
            && document.getElementById('seccion-origen')
        ) {
            document.getElementById('seccion-origen').after(seccionPartidas);
        }

    }

    tipoPedido.addEventListener('change', actualizarTipoPedido);


    // ACTUALIZAR NÚMEROS DE PARTIDAS
    function actualizarNumerosPartidas() {

        contenedor.querySelectorAll('.partida-pedido').forEach((partida, indice) => {
            partida.querySelector('.numero-partida').textContent = indice + 1;
        });
    }


    // AGREGAR PARTIDAS
    botonAgregar.addEventListener('click', function () {

        const indice = Date.now();

        const nuevaPartida = document.createElement('div');

        nuevaPartida.className = 'partida-pedido';

        nuevaPartida.innerHTML = `
            <h3>
                Partida
                <span class="numero-partida"></span>
            </h3>

            <div class="partida-campos">
                <div class="campo">
                    <label>Cantidad</label>

                    <input
                        type="number"
                        name="detalles[${indice}][cantidad]"
                        min="1"
                        data-required="true"
                    >
                </div>

                <div class="campo">
                    <label>Unidad</label>

                    <select
                        name="detalles[${indice}][unidad_id]"
                        data-required="true"
                    >
                        <option value="">Selecciona una unidad</option>

                        @foreach ($unidades as $unidad)
                            <option
                                value="{{ $unidad->id }}"
                            >
                                {{ $unidad->nombre }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="campo">
                    <label>Descripción</label>
                    <input type="text" name="detalles[${indice}][descripcion]" maxlength="100" data-required="true">
                </div>

                <div class="campo">
                    <label>Uso</label>
                    <textarea name="detalles[${indice}][uso]" rows="2" data-required="true"></textarea>
                </div>

                <div class="campo">
                    <label>A crédito</label>
                    <select name="detalles[${indice}][credito]" data-required="true">
                        <option value="">Selecciona una opción</option>
                        <option value="1">Sí</option>
                        <option value="0">No</option>
                    </select>
                </div>

                <div class="campo">
                    <label>Fecha de pago</label>
                    <input type="date" name="detalles[${indice}][fecha_pago]" data-required="true">
                </div>

                <div class="campo">
                    <label>Código</label>
                    <input type="text" name="detalles[${indice}][codigo]" data-required="true">
                </div>
            </div>

            <button
                type="button"
                class="btn btn-secundario eliminar-partida"
            >
                Eliminar partida
            </button>
        `;

        contenedor.appendChild(nuevaPartida);

        actualizarNumerosPartidas();
        actualizarTipoPedido();
    });


    // ELIMINAR PARTIDAS
    contenedor.addEventListener('click', function (evento) {

        if (evento.target.classList.contains('eliminar-partida')) {

            const partidas = contenedor.querySelectorAll('.partida-pedido');

            evento.target.closest('.partida-pedido').remove();
            actualizarNumerosPartidas();
        }
    });


    // INICIALIZAR FORMULARIO
    actualizarNumerosPartidas();
    actualizarTipoPedido();

});
</script>

</body>
</html>