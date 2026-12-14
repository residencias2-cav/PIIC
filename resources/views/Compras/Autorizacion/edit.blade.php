<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Revisar pedido</title>
    <link rel="stylesheet" href="{{ asset('css/cavi.css') }}">
    <link rel="stylesheet" href="{{ asset('css/catalogos.css') }}">
</head>
<body>

<div class="cavi-page cavi-page-interna">
<x-cavi-background />
<main class="formulario-card">

    @php
        $pedido = $autorizacion->pedido;
        $tipoPedido = $pedido?->tipoPedido?->nombre;
        $tipoAutorizacion = $autorizacion->tipo_autorizacion;
        $esCompras = $tipoAutorizacion === 'Compras';
    @endphp

    <header class="formulario-header">
        <div class="catalogo-linea"></div>
        <div>
            <h1 class="formulario-titulo">Revisar pedido</h1>
            <p class="formulario-descripcion">
                {{ $esCompras
                    ? 'Revisa la solicitud completa antes de registrar su recepción, devolverla o rechazarla.'
                    : 'Consulta la información completa antes de autorizar o devolver el pedido al supervisor.' }}
            </p>
        </div>
    </header>

    @if(session('error'))
        <div class="mensaje-error">
            {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="mensaje-error">
            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if($pedido)

        <section class="formulario-seccion">
            <h2 class="formulario-seccion-titulo">
                Información general del pedido
            </h2>

            <div class="formulario-grid">

                <div class="campo">
                    <label>Folio</label>
                    <input type="text" value="{{ $pedido->folio }}" readonly>
                </div>

                <div class="campo">
                    <label>Fecha</label>
                    <input type="text"
                           value="{{ $pedido->fecha?->format('d/m/Y') ?? 'Sin fecha' }}"
                           readonly>
                </div>

                <div class="campo">
                    <label>Tipo de pedido</label>
                    <input type="text"
                           value="{{ $tipoPedido ?? 'Sin tipo' }}"
                           readonly>
                </div>

                <div class="campo">
                    <label>Gerencia</label>
                    <input type="text"
                           value="{{ $pedido->gerencia?->code ?? 'Sin gerencia' }}"
                           readonly>
                </div>

                <div class="campo">
                    <label>Empresa</label>
                    <input type="text"
                           value="{{ $pedido->empresa?->nombre ?? 'Sin empresa' }}"
                           readonly>
                </div>

                <div class="campo">
                    <label>Proyecto</label>
                    <input type="text"
                           value="{{ $pedido->proyecto?->nombre ?? 'Sin proyecto' }}"
                           readonly>
                </div>

                <div class="campo">
                    <label>Ubicación</label>
                    <input type="text"
                           value="{{ $pedido->ubicacion?->nombre ?? 'Sin ubicación' }}"
                           readonly>
                </div>

                <div class="campo">
                    <label>Tipo de compra</label>
                    <input type="text"
                           value="{{ $pedido->tipoCompra?->nombre ?? 'Sin tipo' }}"
                           readonly>
                </div>

                <div class="campo">
                    <label>Estado operativo</label>
                    <input type="text"
                           value="{{ $pedido->estado?->nombre_estado ?? 'Sin estado' }}"
                           readonly>
                </div>

                <div class="campo">
                    <label>Usuario solicitante</label>
                    <input
                        type="text"
                        value="{{ $pedido->creador?->trabajador
                            ? trim(
                                $pedido->creador->trabajador->nombre . ' ' .
                                $pedido->creador->trabajador->apellido_paterno . ' ' .
                                $pedido->creador->trabajador->apellido_materno
                            )
                            : ($pedido->creador?->usuario ?? 'Sin usuario') }}"
                        readonly
                    >
                </div>

                <div class="campo">
                    <label>Estado de solicitud</label>
                    <input type="text"
                           value="{{ \App\Enums\EstadoSolicitudPedido::tryFrom((string) $pedido->getRawOriginal('estado_solicitud'))?->value ?? $pedido->getRawOriginal('estado_solicitud') ?? 'Sin estado' }}"
                           readonly>
                </div>

                @if($esCompras)
                    <div class="campo">
                        <label>Monto registrado</label>
                        <input type="text"
                               value="${{ number_format($pedido->monto ?? 0, 2) }}"
                               readonly>
                    </div>

                    <div class="campo">
                        <label>Monto de crédito registrado</label>
                        <input type="text"
                               value="${{ number_format($pedido->monto_credito ?? 0, 2) }}"
                               readonly>
                    </div>

                    <div class="campo">
                        <label>Observaciones actuales del pedido</label>
                        <textarea rows="3" readonly>{{ $pedido->observaciones }}</textarea>
                    </div>
                @endif

            </div>
        </section>

        <section class="formulario-seccion">
            <h2 class="formulario-seccion-titulo">Partidas del pedido</h2>

            @if($pedido->detallesPedido->isNotEmpty())
                <div class="tabla-responsive">
                    <table class="catalogo-tabla">
                        <thead>
                            <tr>
                                <th>Partida</th>
                                <th>Cantidad</th>
                                <th>Unidad</th>
                                <th>Descripción</th>
                                <th>Uso</th>
                                <th>Crédito</th>
                                <th>Fecha de pago</th>
                                <th>Código</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($pedido->detallesPedido as $detalle)
                                <tr>
                                    <td>{{ $detalle->partida }}</td>
                                    <td>{{ $detalle->cantidad }}</td>
                                    <td>{{ $detalle->unidad?->nombre ?? 'Sin unidad' }}</td>
                                    <td>{{ $detalle->descripcion }}</td>
                                    <td>{{ $detalle->uso }}</td>
                                    <td>{{ $detalle->credito ? 'Sí' : 'No' }}</td>
                                    <td>{{ $detalle->fecha_pago?->format('d/m/Y') ?? 'Sin fecha' }}</td>
                                    <td>{{ $detalle->codigo }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="estado-vacio-texto">
                    Este pedido no tiene partidas registradas.
                </p>
            @endif
        </section>

        @if($tipoPedido === 'Pedido interno')

            <section class="formulario-seccion">
                <h2 class="formulario-seccion-titulo">
                    Detalles del pedido interno
                </h2>

                @if($pedido->pedidosInternos->count() > 0)

                    <div class="tabla-responsive">
                        <table class="catalogo-tabla">
                            <thead>
                                <tr>
                                    <th>Tipo de servicio</th>
                                    <th>Descripción</th>
                                    <th>Fecha de entrega</th>
                                    <th>Fecha de devolución</th>
                                </tr>
                            </thead>

                            <tbody>
                                @foreach($pedido->pedidosInternos as $interno)
                                    <tr>
                                        <td>{{ $interno->tipoServicio?->nombre ?? 'Sin tipo de servicio' }}</td>
                                        <td>{{ $interno->descripcion }}</td>
                                        <td>{{ $interno->fecha_entrega?->format('d/m/Y') ?? 'Sin fecha' }}</td>
                                        <td>{{ $interno->fecha_devolucion?->format('d/m/Y') ?? 'Sin fecha' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                @else
                    <p class="estado-vacio-texto">
                        Este pedido no tiene detalles internos registrados.
                    </p>
                @endif
            </section>

        @endif

        <form action="{{ route('autorizacion.update', $autorizacion->id) }}"
              method="POST">

            @csrf
            @method('PUT')

            <section class="formulario-seccion">

                <h2 class="formulario-seccion-titulo">
                    {{ $esCompras ? 'Atención de Compras' : 'Decisión de Gerencia' }}
                </h2>

                <div class="formulario-grid">

                    <div class="campo">
                        <label>Tipo de autorización</label>
                        <input type="text"
                               value="{{ $tipoAutorizacion }}"
                               readonly>
                    </div>

                    <div class="campo">
                        <label for="resultado">
                            {{ $esCompras ? 'Acción' : 'Decisión' }}
                        </label>

                        <select name="resultado" id="resultado" required>
                            <option value="">Selecciona una opción</option>

                            @if($esCompras)
                                <option value="Recibido"
                                    @selected(old('resultado') === 'Recibido')>
                                    Registrar como recibido
                                </option>
                                <option value="Devuelto"
                                    @selected(old('resultado') === 'Devuelto')>
                                    Devolver al supervisor para correcciones
                                </option>
                                <option value="Rechazado"
                                    @selected(old('resultado') === 'Rechazado')>
                                    Rechazar definitivamente
                                </option>
                            @else
                                <option value="Autorizado"
                                    @selected(old('resultado') === 'Autorizado')>
                                    Autorizar pedido
                                </option>
                                <option value="Rechazado"
                                    @selected(old('resultado') === 'Rechazado')>
                                    Rechazar y devolver al supervisor
                                </option>
                            @endif
                        </select>

                        @error('resultado')
                            <span class="mensaje-error">{{ $message }}</span>
                        @enderror
                    </div>

                    @if($esCompras)

                        <div class="campo">
                            <label for="monto">Monto</label>
                            <input
                                type="number"
                                name="monto"
                                id="monto"
                                min="0"
                                step="0.01"
                                value="{{ old('monto', $pedido->monto) }}"
                                data-recepcion-compras
                                disabled
                            >

                            @error('monto')
                                <span class="mensaje-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="campo">
                            <label for="monto_credito">Monto de crédito</label>
                            <input
                                type="number"
                                name="monto_credito"
                                id="monto_credito"
                                min="0"
                                step="0.01"
                                value="{{ old('monto_credito', $pedido->monto_credito) }}"
                                data-recepcion-compras
                                disabled
                            >

                            @error('monto_credito')
                                <span class="mensaje-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="campo">
                            <label for="observaciones_pedido">
                                Observaciones del pedido
                            </label>

                            <textarea
                                name="observaciones_pedido"
                                id="observaciones_pedido"
                                rows="4"
                                maxlength="200"
                                placeholder="Escribe las observaciones del pedido..."
                                data-recepcion-compras
                                disabled
                            >{{ old('observaciones_pedido', $pedido->observaciones) }}</textarea>

                            @error('observaciones_pedido')
                                <span class="mensaje-error">{{ $message }}</span>
                            @enderror
                        </div>

                    @endif

                    <div class="campo">
                        <label for="observaciones">
                            Observaciones de la autorización
                        </label>

                        <textarea name="observaciones"
                                  id="observaciones"
                                  rows="4"
                                  maxlength="150"
                                  placeholder="Escribe las observaciones correspondientes...">{{ old('observaciones') }}</textarea>

                        @error('observaciones')
                            <span class="mensaje-error">{{ $message }}</span>
                        @enderror
                    </div>

                </div>

            </section>

            <div class="formulario-acciones">

                <a href="{{ route('autorizacion.index') }}"
                   class="btn btn-secundario">
                    Regresar
                </a>

                <button type="submit"
                        class="btn btn-principal"
                        data-system-confirm="¿Confirmas la decisión seleccionada para este pedido?">
                    {{ $esCompras ? 'Registrar acción de Compras' : 'Registrar decisión' }}
                </button>

            </div>

        </form>

    @else

        <div class="mensaje-error">
            No se encontró la información del pedido.
        </div>

        <div class="formulario-acciones">
            <a href="{{ route('autorizacion.index') }}"
               class="btn btn-secundario">
                Regresar
            </a>
        </div>

    @endif

</main>
</div>

@if($esCompras)
<script>
document.addEventListener('DOMContentLoaded', function () {
    const resultado = document.getElementById('resultado');
    const camposRecepcion = document.querySelectorAll('[data-recepcion-compras]');

    function actualizarCamposRecepcion() {
        const recibido = resultado.value === 'Recibido';

        camposRecepcion.forEach(function (campo) {
            campo.disabled = !recibido;

            if (campo.id === 'monto' || campo.id === 'monto_credito') {
                campo.required = recibido;
            }
        });
    }

    resultado.addEventListener('change', actualizarCamposRecepcion);

    actualizarCamposRecepcion();
});
</script>
@endif

</body>
</html>