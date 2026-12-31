<!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <x-favicon />
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Pedido {{ $pedido->folio }}</title>
        <link rel="stylesheet" href="{{ asset('css/cavi.css') }}">
        <link rel="stylesheet" href="{{ asset('css/catalogos.css') }}">
    </head>
    <body>
        <div class="cavi-page cavi-page-interna">
                <x-cavi-background />
                <main class="catalogo-contenedor">
                    <header class="catalogo-header">
                        <div class="catalogo-header-info">
                            <div class="catalogo-linea"></div>
                            <div>
                                <h1 class="catalogo-titulo">Pedido {{ $pedido->folio }}</h1>
                                <p class="catalogo-descripcion">
                                    {{ $pedido->tipoPedido?->nombre ?? 'Pedido' }}
                                    · {{ $pedido->fecha?->format('d/m/Y') ?? 'Sin fecha' }}
                                </p>
                            </div>
                        </div>

                        <div class="acciones">
                            @include('Compras.Pedido.partials.acciones', [
                                'pedido' => $pedido,
                                'mostrarVer' => false,
                            ])
                        </div>
                    </header>

                    @if (session('success'))
                        <div class="mensaje-exito">{{ session('success') }}</div>
                    @endif
                    @if (session('warning'))
                        <div class="mensaje-error" role="alert">{{ session('warning') }}</div>
                    @endif
                    @if ($errors->any())
                        <div class="mensaje-error">
                            <ul>
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <section class="pedido-detalle-card">
                        <h2>Información general</h2>
                        <dl class="pedido-detalle-grid">
                            <div><dt>Estado del proceso</dt><dd><x-pedido.estado :pedido="$pedido" /></dd></div>
                            <div><dt>Solicitante</dt><dd>{{ $pedido->creador?->trabajador ? trim($pedido->creador->trabajador->nombre . ' ' . $pedido->creador->trabajador->apellido_paterno . ' ' . $pedido->creador->trabajador->apellido_materno) : ($pedido->creador?->usuario ?? 'Sin usuario') }}</dd></div>
                            <div><dt>Gerencia</dt><dd>{{ $pedido->gerencia?->nombre ?? 'Sin gerencia' }}</dd></div>
                            <div><dt>Empresa</dt><dd>{{ $pedido->empresa?->nombre ?? 'Sin empresa' }}</dd></div>
                            <div><dt>Proyecto</dt><dd>{{ $pedido->proyecto?->nombre ?? 'Sin proyecto' }}</dd></div>
                            <div><dt>Ubicación</dt><dd>{{ $pedido->ubicacion?->nombre ?? 'Sin ubicación' }}</dd></div>
                            <div><dt>Tipo de compra</dt><dd>{{ $pedido->tipoCompra?->nombre ?? 'Sin tipo' }}</dd></div>
                            @if ($pedido->proveedor)
                                <div><dt>Proveedor</dt><dd>{{ $pedido->proveedor->nombre }}</dd></div>
                            @endif
                            <div><dt>Estado operativo</dt><dd>{{ $pedido->estado?->nombre_estado ?? 'Sin estado' }}</dd></div>
                            <div><dt>Folio de Compras</dt><dd>{{ $pedido->folioCompras?->folio ?? 'Pendiente de recepción' }}</dd></div>
                            <div class="pedido-detalle-completo"><dt>Observaciones</dt><dd>{{ $pedido->observaciones ?: 'Sin observaciones' }}</dd></div>
                        </dl>
                    </section>

                    @if (auth()->user()?->esGerenteCompras())
                        <section class="pedido-detalle-card">
                            <h2>Información financiera</h2>
                            @can('actualizarMontos', $pedido)
                                <form
                                    action="{{ route('pedido.montos', $pedido) }}"
                                    method="POST"
                                >
                                    @csrf
                                    @method('PATCH')
                                    <div class="formulario-grid">
                                        <div class="campo">
                                            <label for="monto">Monto</label>
                                            <input
                                                type="number"
                                                id="monto"
                                                name="monto"
                                                min="0"
                                                step="1"
                                                value="{{ old('monto', $pedido->monto) }}"
                                            >
                                        </div>
                                        <div class="campo">
                                            <label for="monto_credito">
                                                Monto de crédito
                                            </label>
                                            <input
                                                type="number"
                                                id="monto_credito"
                                                name="monto_credito"
                                                min="0"
                                                step="1"
                                                value="{{ old('monto_credito', $pedido->monto_credito) }}"
                                            >
                                        </div>
                                    </div>
                                    <div class="formulario-acciones">
                                        <button
                                            type="submit"
                                            class="btn btn-principal"
                                            @if (
                                                $pedido->getRawOriginal('estado_solicitud')
                                                === \App\Enums\EstadoSolicitudPedido::ATENDIDO->value
                                            )
                                                data-system-confirm="Este pedido ya fue atendido. ¿Confirmas que deseas modificar sus montos?"
                                            @endif
                                        >
                                            Guardar montos
                                        </button>
                                    </div>
                                </form>
                            @else

                                        <div class="formulario-grid">
                                            <div class="campo">
                                                <label>Monto</label>
                                                <input
                                                    type="text"
                                                    value="{{ $pedido->monto !== null ? '$' . number_format($pedido->monto, 2) : 'Pendiente' }}"
                                                    readonly
                                                >
                                            </div>
                                            <div class="campo">
                                                <label>Monto de crédito</label>
                                                <input
                                                    type="text"
                                                    value="{{ $pedido->monto_credito !== null ? '$' . number_format($pedido->monto_credito, 2) : 'Pendiente' }}"
                                                    readonly
                                                >
                                            </div>
                                        </div>
                                    @endcan
                                </section>
                            @endif

                    @if ($pedido->detallesPedido->isNotEmpty())
                        <section class="pedido-detalle-card">
                            <h2>Partidas del pedido</h2>
                            <div class="tabla-responsive">
                                <table class="catalogo-tabla">
                                    <thead>
                                        <tr>
                                            <th>Partida</th>
                                            <th>Cantidad</th>
                                            <th>Unidad</th>
                                            <th>Descripción</th>
                                            <th>Uso</th>

                                            @if (auth()->user()?->esGerenteCompras())
                                                <th>Crédito</th>
                                                <th>Fecha de pago</th>
                                            @endif

                                            <th>Código</th>
                                            <th>Estado de surtido</th>
                                            <th>Surtido</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($pedido->detallesPedido as $detalle)
                                            <tr>
                                                <td>{{ $detalle->partida }}</td>
                                                <td>{{ $detalle->cantidad }}</td>
                                                <td>{{ $detalle->unidad?->nombre ?? '—' }}</td>
                                                <td>{{ $detalle->descripcion }}</td>
                                                <td>{{ $detalle->uso }}</td>
                                                @if (auth()->user()?->esGerenteCompras())
                                                    <td>
                                                        {{ is_null($detalle->credito) ? 'Pendiente' : ($detalle->credito ? 'Sí' : 'No') }}
                                                    </td>

                                                    <td>
                                                        {{ $detalle->fecha_pago?->format('d/m/Y') ?? 'Pendiente' }}
                                                    </td>
                                                @endif
                                                <td>{{ $detalle->codigo }}</td>
                                                <td>
                                                    @can('actualizarEstadoOperativo', $pedido)
                                                        <select
                                                            class="campo-control"
                                                            name="detalles[{{ $detalle->id }}][estado_surtido]"
                                                            form="formulario-seguimiento"
                                                        >
                                                            @foreach (\App\Enums\EstadoSurtidoPartida::cases() as $estadoSurtido)
                                                                <option
                                                                    value="{{ $estadoSurtido->value }}"
                                                                    @selected(($detalle->estado_surtido?->value ?? 'Pendiente') === $estadoSurtido->value)
                                                                >
                                                                    {{ $estadoSurtido->value }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                    @else
                                                        {{ $detalle->estado_surtido?->value ?? 'Pendiente' }}
                                                    @endcan
                                                </td>
                                                <td>
                                                    @can('actualizarEstadoOperativo', $pedido)
                                                        <input
                                                            type="number"
                                                            name="detalles[{{ $detalle->id }}][cantidad_surtida]"
                                                            form="formulario-seguimiento"
                                                            min="0"
                                                            max="{{ $detalle->cantidad }}"
                                                            value="{{ $detalle->cantidad_surtida ?? 0 }}"
                                                            class="campo-control"
                                                        >
                                                    @else
                                                        {{ $detalle->cantidad_surtida ?? 0 }} / {{ $detalle->cantidad }}
                                                    @endcan
                                                    @can('actualizarEstadoOperativo', $pedido)
                                                        <input
                                                            type="hidden"
                                                            name="detalles[{{ $detalle->id }}][id]"
                                                            value="{{ $detalle->id }}"
                                                            form="formulario-seguimiento"
                                                        >
                                                    @endcan
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            @can('actualizarEstadoOperativo', $pedido)
                                <form
                                    id="formulario-seguimiento"
                                    action="{{ route('pedido.seguimiento', $pedido) }}"
                                    method="POST"
                                    class="pedido-seguimiento-form"
                                >
                                    @csrf
                                    @method('PATCH')
                                    <div class="campo">
                                        <label for="estado_id">
                                            Avance de Compras
                                        </label>
                                        <select id="estado_id" name="estado_id" required>
                                            <option value="">
                                                Selecciona el avance
                                            </option>
                                            @foreach ($estadosSeguimiento as $estadoSeguimiento)
                                                <option
                                                    value="{{ $estadoSeguimiento->id }}"
                                                    @selected($pedido->estado_id === $estadoSeguimiento->id)
                                                >
                                                    {{ $estadoSeguimiento->nombre_estado }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="campo">
                                        <label for="observaciones-seguimiento">
                                            Nota para el supervisor
                                        </label>
                                        <textarea
                                            id="observaciones-seguimiento"
                                            name="observaciones"
                                            rows="3"
                                            maxlength="1000"
                                        >{{ old('observaciones') }}</textarea>
                                    </div>
                                    <button type="submit" class="btn btn-principal">
                                        Guardar seguimiento
                                    </button>
                                </form>
                            @endcan
                        </section>
                    @endif

                    @if ($pedido->pedidosInternos->isNotEmpty())
                        <section class="pedido-detalle-card">
                            <h2>Detalle de pedido interno</h2>
                            @foreach ($pedido->pedidosInternos as $interno)
                                <dl class="pedido-detalle-grid">
                                    <div><dt>Tipo de servicio</dt><dd>{{ $interno->tipoServicio?->nombre ?? 'Sin tipo' }}</dd></div>
                                    <div><dt>Descripción</dt><dd>{{ $interno->descripcion }}</dd></div>
                                    <div><dt>Fecha de entrega</dt><dd>{{ $interno->fecha_entrega?->format('d/m/Y') ?? '—' }}</dd></div>
                                    <div><dt>Fecha de devolución</dt><dd>{{ $interno->fecha_devolucion?->format('d/m/Y') ?? '—' }}</dd></div>
                                </dl>
                            @endforeach
                        </section>
                    @endif

                    @can('autorizar', $pedido)
                        <section class="pedido-detalle-card">
                            <h2>Decisión de Gerencia</h2>
                            <p>Revisa la información y las partidas del pedido antes de decidir.</p>
                            @include('Compras.Pedido.partials.acciones', [
                                'pedido' => $pedido,
                                'mostrarVer' => false,
                                'mostrarAccionesGerencia' => true,
                            ])
                        </section>
                    @endcan

                    @can('confirmarSurtido', $pedido)
                    <section class="pedido-detalle-card">
                        <h2>Confirmación del supervisor</h2>
                        <p>
                            Compras solicitó revisar el surtido.
                            Confirma cuando todas las partidas estén correctas.
                        </p>
                        <form
                            action="{{ route('pedido.confirmarSurtido', $pedido) }}"
                            method="POST"
                        >
                            @csrf
                            @method('PATCH')
                            <div class="campo">
                                <label for="observaciones-confirmacion">
                                    Observaciones
                                </label>
                                <textarea
                                    id="observaciones-confirmacion"
                                    name="observaciones"
                                    rows="3"
                                    maxlength="1000"
                                >{{ old('observaciones') }}</textarea>
                            </div>
                            <button
                                type="submit"
                                class="btn btn-principal"
                            >
                                Confirmar surtido
                            </button>
                        </form>
                    </section>
                @endcan

                    @if ($pedido->eventos->isNotEmpty())
                        <section class="pedido-detalle-card">
                            <h2>Historial de seguimiento</h2>
                            @foreach ($pedido->eventos->sortByDesc('created_at') as $evento)
                                <article class="pedido-nota">
                                    <strong>{{ str_replace('_', ' ', ucfirst($evento->tipo)) }}</strong>
                                    @if ($evento->estado_nuevo)
                                        <span>{{ $evento->estado_anterior ?: '—' }} → {{ $evento->estado_nuevo }}</span>
                                    @endif
                                    @if ($evento->detallePedido)
                                        <span> · Partida {{ $evento->detallePedido->partida }}</span>
                                    @endif
                                    @if ($evento->observaciones)
                                        <p>{{ $evento->observaciones }}</p>
                                    @endif
                                    <small>
                                        {{ $evento->usuario?->trabajador?->nombre ?? 'Sistema' }}
                                        · {{ $evento->created_at?->format('d/m/Y H:i') }}
                                    </small>
                                </article>
                            @endforeach
                        </section>
                    @endif
            </main>
        </div>
    </body>
</html>
