<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Editar pedido</title>

    <link
        rel="stylesheet"
        href="{{ asset('css/catalogos.css') }}"
    >
</head>

<body>

<main class="formulario-card">

    <header class="formulario-header">

        <div class="catalogo-linea"></div>

        <div>

            <h1 class="formulario-titulo">
                Editar pedido
            </h1>

            <p class="formulario-descripcion">
                Revisa la información y las partidas antes de guardar o enviar a Gerencia.
            </p>

        </div>

    </header>


    @if ($errors->any())

        <div class="mensaje-error">

            <strong>
                Revisa la información:
            </strong>

            <ul>

                @foreach ($errors->all() as $error)

                    <li>
                        {{ $error }}
                    </li>

                @endforeach

            </ul>

        </div>

    @endif

    @php
        $partidasPedido = old('detalles', $pedido->detallesPedido->map(
            fn ($detalle) => [
                'id' => $detalle->id,
                'partida' => $detalle->partida,
                'cantidad' => $detalle->cantidad,
                'unidad_id' => $detalle->unidad_id,
                'descripcion' => $detalle->descripcion,
                'uso' => $detalle->uso,
                'credito' => $detalle->credito,
                'fecha_pago' => $detalle->fecha_pago?->format('Y-m-d'),
                'codigo' => $detalle->codigo,
            ]
        )->all());
    @endphp


    <form
        action="{{ route('pedido.update', $pedido) }}"
        method="POST"
    >

        @csrf
        @method('PUT')


        {{-- IDENTIFICACIÓN --}}

        <section class="formulario-seccion">

            <h2 class="formulario-seccion-titulo">
                Identificación
            </h2>


            <div class="formulario-grid">

                <div class="campo campo-bloqueado">

                    <label>
                        Fecha
                    </label>

                    <input
                        type="date"
                        name="fecha"
                        value="{{ $pedido->fecha?->format('Y-m-d') }}"
                        readonly
                    >

                </div>


                <div class="campo campo-bloqueado">

                    <label>
                        Folio
                    </label>

                    <input
                        type="text"
                        name="folio"
                        value="{{ $pedido->folio }}"
                        readonly
                    >

                </div>

            </div>

        </section>


        {{-- CLASIFICACIÓN --}}

        <section class="formulario-seccion">

            <h2 class="formulario-seccion-titulo">
                Clasificación
            </h2>


            <div class="formulario-grid">

                <div class="campo">

                    <label for="tipo_pedido_id">
                        Tipo de pedido
                    </label>

                    <input
                        type="text"
                        id="tipo_pedido_nombre"
                        value="{{ $pedido->tipoPedido?->nombre }}"
                        readonly
                    >
                    <input
                        type="hidden"
                        name="tipo_pedido_id"
                        value="{{ $pedido->tipo_pedido_id }}"
                    >

                </div>


                <div class="campo">

                    <label for="tipo_compra_id">
                        Tipo de compra
                    </label>

                    <select
                        id="tipo_compra_id"
                        name="tipo_compra_id"
                        required
                    >

                        @foreach ($tiposCompra as $tipoCompra)

                            <option
                                value="{{ $tipoCompra->id }}"
                                @selected(
                                    old(
                                        'tipo_compra_id',
                                        $pedido->tipo_compra_id
                                    ) == $tipoCompra->id
                                )
                            >
                                {{ $tipoCompra->nombre }}
                            </option>

                        @endforeach

                    </select>

                </div>

            </div>


            <div class="campo">

                <label for="estado_id">
                    Estado
                </label>

                <select
                    id="estado_id"
                    name="estado_id"
                    required
                >

                    @foreach ($estados as $estado)

                        <option
                            value="{{ $estado->id }}"
                            @selected(
                                old(
                                    'estado_id',
                                    $pedido->estado_id
                                ) == $estado->id
                            )
                        >
                            {{ $estado->nombre_estado }}
                        </option>

                    @endforeach

                </select>

            </div>

        </section>


        {{-- ORIGEN --}}

        <section class="formulario-seccion">

            <h2 class="formulario-seccion-titulo">
                Origen
            </h2>


            <div class="formulario-grid">

                <div class="campo">

                    <label for="gerencia_id">
                        Gerencia
                    </label>

                    <select
                        id="gerencia_id"
                        name="gerencia_id"
                        required
                    >

                        @foreach ($gerencias as $gerencia)

                            <option
                                value="{{ $gerencia->id }}"
                                @selected(
                                    old(
                                        'gerencia_id',
                                        $pedido->gerencia_id
                                    ) == $gerencia->id
                                )
                            >
                                {{ $gerencia->nombre }}
                            </option>

                        @endforeach

                    </select>

                </div>


                <div class="campo">

                    <label for="empresa_id">
                        Empresa
                    </label>

                    <select
                        id="empresa_id"
                        name="empresa_id"
                        required
                    >

                        @foreach ($empresas as $empresa)

                            <option
                                value="{{ $empresa->id }}"
                                @selected(
                                    old(
                                        'empresa_id',
                                        $pedido->empresa_id
                                    ) == $empresa->id
                                )
                            >
                                {{ $empresa->nombre }}
                            </option>

                        @endforeach

                    </select>

                </div>

            </div>


            <div class="formulario-grid">

                <div class="campo">

                    <label for="proyecto_id">
                        Proyecto
                    </label>

                    <select
                        id="proyecto_id"
                        name="proyecto_id"
                        required
                    >

                        @foreach ($proyectos as $proyecto)

                            <option
                                value="{{ $proyecto->id }}"
                                @selected(
                                    old(
                                        'proyecto_id',
                                        $pedido->proyecto_id
                                    ) == $proyecto->id
                                )
                            >
                                {{ $proyecto->nombre }}
                            </option>

                        @endforeach

                    </select>

                </div>


                <div class="campo">

                    <label for="ubicacion_id">
                        Ubicación
                    </label>

                    <select
                        id="ubicacion_id"
                        name="ubicacion_id"
                        required
                    >

                        @foreach ($ubicaciones as $ubicacion)

                            <option
                                value="{{ $ubicacion->id }}"
                                @selected(
                                    old(
                                        'ubicacion_id',
                                        $pedido->ubicacion_id
                                    ) == $ubicacion->id
                                )
                            >
                                {{ $ubicacion->nombre }}
                            </option>

                        @endforeach

                    </select>

                </div>

            </div>

        </section>


        {{-- ECONÓMICO --}}

        <section class="formulario-seccion">

            <h2 class="formulario-seccion-titulo">
                Información económica
            </h2>


            <div class="formulario-grid">

                <div class="campo">

                    <label for="monto_credito">
                        Monto de crédito
                    </label>

                    <input
                        type="number"
                        id="monto_credito"
                        name="monto_credito"
                        value="{{ old(
                            'monto_credito',
                            $pedido->monto_credito
                        ) }}"
                        min="0"
                        step="1"
                    >

                </div>


                <div class="campo">

                    <label for="monto">
                        Monto
                    </label>

                    <input
                        type="number"
                        id="monto"
                        name="monto"
                        value="{{ old(
                            'monto',
                            $pedido->monto
                        ) }}"
                        min="0"
                        step="0.01"
                        required
                    >

                </div>

            </div>

        </section>

        @if (strtolower(trim($pedido->tipoPedido?->nombre ?? '')) === 'pedido almacen')
            <section class="formulario-seccion">
                <h2 class="formulario-seccion-titulo">Partidas del pedido ALM</h2>

                <div id="contenedor-partidas">
                    @foreach ($partidasPedido as $indice => $detalle)
                        <div class="partida-pedido" style="border: 1px solid #ccc; padding: 15px; margin-bottom: 15px; border-radius: 8px;">
                            @if (!empty($detalle['id']))
                                <input
                                    type="hidden"
                                    name="detalles[{{ $indice }}][id]"
                                    value="{{ $detalle['id'] }}"
                                >
                            @endif

                            <h3>
                                Partida <span class="numero-partida">{{ $loop->iteration }}</span>
                            </h3>

                            <div class="formulario-grid">
                                <div class="campo">
                                    <label>Partida</label>
                                    <input
                                        type="number"
                                        name="detalles[{{ $indice }}][partida]"
                                        value="{{ $detalle['partida'] ?? '' }}"
                                        min="1"
                                        required
                                    >
                                </div>

                                <div class="campo">
                                    <label>Cantidad</label>
                                    <input
                                        type="number"
                                        name="detalles[{{ $indice }}][cantidad]"
                                        value="{{ $detalle['cantidad'] ?? '' }}"
                                        min="1"
                                        required
                                    >
                                </div>

                                <div class="campo">
                                    <label>Unidad</label>
                                    <select name="detalles[{{ $indice }}][unidad_id]" required>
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
                                    <label>Código</label>
                                    <input
                                        type="text"
                                        name="detalles[{{ $indice }}][codigo]"
                                        value="{{ $detalle['codigo'] ?? '' }}"
                                        required
                                    >
                                </div>
                            </div>

                            <div class="campo">
                                <label>Descripción</label>
                                <input
                                    type="text"
                                    name="detalles[{{ $indice }}][descripcion]"
                                    value="{{ $detalle['descripcion'] ?? '' }}"
                                    maxlength="100"
                                    required
                                >
                            </div>

                            <div class="campo">
                                <label>Uso</label>
                                <textarea
                                    name="detalles[{{ $indice }}][uso]"
                                    rows="2"
                                    required
                                >{{ $detalle['uso'] ?? '' }}</textarea>
                            </div>

                            <div class="formulario-grid">
                                <div class="campo">
                                    <label>Fecha de pago</label>
                                    <input
                                        type="date"
                                        name="detalles[{{ $indice }}][fecha_pago]"
                                        value="{{ $detalle['fecha_pago'] ?? '' }}"
                                        required
                                    >
                                </div>

                                <div class="campo">
                                    <label>¿Es a crédito?</label>
                                    <select name="detalles[{{ $indice }}][credito]" required>
                                        <option value="">Selecciona una opción</option>
                                        <option value="1" @selected(($detalle['credito'] ?? '') == '1')>Sí</option>
                                        <option value="0" @selected(($detalle['credito'] ?? '') == '0')>No</option>
                                    </select>
                                </div>
                            </div>

                            <button type="button" class="btn btn-secundario eliminar-partida">
                                Eliminar partida
                            </button>
                        </div>
                    @endforeach
                </div>

                <button type="button" id="agregar-partida" class="btn btn-secundario">
                    Agregar otra partida
                </button>
            </section>

            <template id="plantilla-partida">
                <div class="partida-pedido" style="border: 1px solid #ccc; padding: 15px; margin-bottom: 15px; border-radius: 8px;">
                    <h3>Partida <span class="numero-partida"></span></h3>

                    <div class="formulario-grid">
                        <div class="campo">
                            <label>Partida</label>
                            <input type="number" name="detalles[__INDEX__][partida]" min="1" required>
                        </div>
                        <div class="campo">
                            <label>Cantidad</label>
                            <input type="number" name="detalles[__INDEX__][cantidad]" min="1" required>
                        </div>
                        <div class="campo">
                            <label>Unidad</label>
                            <select name="detalles[__INDEX__][unidad_id]" required>
                                <option value="">Selecciona una unidad</option>
                                @foreach ($unidades as $unidad)
                                    <option value="{{ $unidad->id }}">{{ $unidad->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="campo">
                            <label>Código</label>
                            <input type="text" name="detalles[__INDEX__][codigo]" required>
                        </div>
                    </div>

                    <div class="campo">
                        <label>Descripción</label>
                        <input type="text" name="detalles[__INDEX__][descripcion]" maxlength="100" required>
                    </div>
                    <div class="campo">
                        <label>Uso</label>
                        <textarea name="detalles[__INDEX__][uso]" rows="2" required></textarea>
                    </div>
                    <div class="formulario-grid">
                        <div class="campo">
                            <label>Fecha de pago</label>
                            <input type="date" name="detalles[__INDEX__][fecha_pago]" required>
                        </div>
                        <div class="campo">
                            <label>¿Es a crédito?</label>
                            <select name="detalles[__INDEX__][credito]" required>
                                <option value="">Selecciona una opción</option>
                                <option value="1">Sí</option>
                                <option value="0">No</option>
                            </select>
                        </div>
                    </div>
                    <button type="button" class="btn btn-secundario eliminar-partida">
                        Eliminar partida
                    </button>
                </div>
            </template>
        @endif


        <section class="formulario-seccion">

            <h2 class="formulario-seccion-titulo">
                Detalle
            </h2>

            <div class="campo">

                <label for="observaciones">
                    Observaciones
                </label>

                <textarea
                    id="observaciones"
                    name="observaciones"
                    rows="4"
                    required
                >{{ old(
                    'observaciones',
                    $pedido->observaciones
                ) }}</textarea>

            </div>

        </section>


        <div class="formulario-acciones">

            <a
                href="{{ route('pedido.index') }}"
                class="btn btn-secundario"
            >
                Cancelar
            </a>

            <button
                type="submit"
                class="btn btn-principal"
            >
                Guardar cambios
            </button>

            @can('enviarARevision', $pedido)
                <button
                    type="submit"
                    name="enviar_a_gerencia"
                    value="1"
                    class="btn btn-principal"
                    onclick="return confirm('Se guardarán los cambios y el pedido se enviará a Gerencia para revisión. ¿Continuar?');"
                >
                    Guardar cambios y enviar a Gerencia
                </button>
            @endcan

        </div>

    </form>

</main>

@if (strtolower(trim($pedido->tipoPedido?->nombre ?? '')) === 'pedido almacen')
    <script>
        const contenedorPartidas = document.getElementById('contenedor-partidas');
        const plantillaPartida = document.getElementById('plantilla-partida');
        let siguienteIndicePartida = Date.now();

        function actualizarNumerosPartidas() {
            contenedorPartidas.querySelectorAll('.partida-pedido').forEach((partida, indice) => {
                partida.querySelector('.numero-partida').textContent = indice + 1;
            });
        }

        document.getElementById('agregar-partida').addEventListener('click', () => {
            const fragmento = plantillaPartida.content.cloneNode(true);
            fragmento.querySelectorAll('[name]').forEach((campo) => {
                campo.name = campo.name.replace('__INDEX__', siguienteIndicePartida);
            });

            siguienteIndicePartida += 1;
            contenedorPartidas.appendChild(fragmento);
            actualizarNumerosPartidas();
        });

        contenedorPartidas.addEventListener('click', (evento) => {
            if (!evento.target.classList.contains('eliminar-partida')) {
                return;
            }

            if (contenedorPartidas.querySelectorAll('.partida-pedido').length <= 1) {
                alert('El pedido debe tener al menos una partida.');
                return;
            }

            evento.target.closest('.partida-pedido').remove();
            actualizarNumerosPartidas();
        });

        actualizarNumerosPartidas();
    </script>
@endif

</body>

</html>