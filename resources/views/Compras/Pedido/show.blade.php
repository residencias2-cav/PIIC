<!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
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
                            <a href="{{ route('panel') }}" class="btn btn-secundario">Regresar al panel</a>
                        </div>
                    </header>

                    <section class="pedido-detalle-card">
                        <h2>Información general</h2>
                        <dl class="pedido-detalle-grid">
                            @php($estadoSolicitud = \App\Enums\EstadoSolicitudPedido::tryFrom((string) $pedido->getRawOriginal('estado_solicitud')))
                            <div><dt>Estado del proceso</dt><dd><span class="estado estado-{{ $estadoSolicitud?->claseCss() ?? 'sin-estado' }}">{{ $estadoSolicitud?->value ?? $pedido->getRawOriginal('estado_solicitud') ?? 'Sin estado' }}</span></dd></div>
                            <div><dt>Solicitante</dt><dd>{{ $pedido->creador?->trabajador ? trim($pedido->creador->trabajador->nombre . ' ' . $pedido->creador->trabajador->apellido_paterno . ' ' . $pedido->creador->trabajador->apellido_materno) : ($pedido->creador?->usuario ?? 'Sin usuario') }}</dd></div>
                            <div><dt>Gerencia</dt><dd>{{ $pedido->gerencia?->nombre ?? 'Sin gerencia' }}</dd></div>
                            <div><dt>Empresa</dt><dd>{{ $pedido->empresa?->nombre ?? 'Sin empresa' }}</dd></div>
                            <div><dt>Proyecto</dt><dd>{{ $pedido->proyecto?->nombre ?? 'Sin proyecto' }}</dd></div>
                            <div><dt>Ubicación</dt><dd>{{ $pedido->ubicacion?->nombre ?? 'Sin ubicación' }}</dd></div>
                            <div><dt>Tipo de compra</dt><dd>{{ $pedido->tipoCompra?->nombre ?? 'Sin tipo' }}</dd></div>
                            <div><dt>Estado operativo</dt><dd>{{ $pedido->estado?->nombre_estado ?? 'Sin estado' }}</dd></div>
                            <div><dt>Monto</dt><dd>${{ number_format($pedido->monto ?? 0, 2) }}</dd></div>
                            <div><dt>Monto de crédito</dt><dd>${{ number_format($pedido->monto_credito ?? 0, 2) }}</dd></div>
                            <div class="pedido-detalle-completo"><dt>Observaciones</dt><dd>{{ $pedido->observaciones ?: 'Sin observaciones' }}</dd></div>
                        </dl>
                    </section>

                    @if ($pedido->detallesPedido->isNotEmpty())
                        <section class="pedido-detalle-card">
                            <h2>Partidas del pedido</h2>
                            <div class="tabla-responsive">
                                <table class="catalogo-tabla">
                                    <thead>
                                        <tr><th>Partida</th><th>Cantidad</th><th>Unidad</th><th>Descripción</th><th>Uso</th><th>Crédito</th><th>Fecha de pago</th><th>Código</th></tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($pedido->detallesPedido as $detalle)
                                            <tr>
                                                <td>{{ $detalle->partida }}</td>
                                                <td>{{ $detalle->cantidad }}</td>
                                                <td>{{ $detalle->unidad?->nombre ?? '—' }}</td>
                                                <td>{{ $detalle->descripcion }}</td>
                                                <td>{{ $detalle->uso }}</td>
                                                <td>{{ $detalle->credito ? 'Sí' : 'No' }}</td>
                                                <td>{{ $detalle->fecha_pago?->format('d/m/Y') ?? '—' }}</td>
                                                <td>{{ $detalle->codigo }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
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
            </main>
        </div>
    </body>
</html>
