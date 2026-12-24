<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <x-favicon />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pedido {{ $pedido->folio }} | Papelera</title>
    <link rel="stylesheet" href="{{ asset('css/cavi.css') }}">
    <link rel="stylesheet" href="{{ asset('css/catalogos.css') }}">
</head>
<body>
<main class="catalogo-contenedor">
    <header class="catalogo-header">
        <div class="catalogo-header-info">
            <div class="catalogo-linea"></div>
            <div>
                <h1 class="catalogo-titulo">Pedido {{ $pedido->folio }}</h1>
                <p class="catalogo-descripcion">
                    Vista de solo lectura del pedido eliminado el
                    {{ $pedido->deleted_at?->format('d/m/Y H:i') ?? '—' }}.
                </p>
            </div>
        </div>
        <div class="acciones">
            <a href="{{ route('pedido.papelera.index') }}" class="btn btn-secundario">Regresar a la papelera</a>
        </div>
    </header>

    <section class="pedido-detalle-card">
        <h2>Información general</h2>
        <dl class="pedido-detalle-grid">
            <div><dt>Folio</dt><dd>{{ $pedido->folio }}</dd></div>
            <div><dt>Fecha</dt><dd>{{ $pedido->fecha?->format('d/m/Y') ?? '—' }}</dd></div>
            <div><dt>Tipo de pedido</dt><dd>{{ $pedido->tipoPedido?->nombre ?? '—' }}</dd></div>
            <div>
                <dt>Solicitante</dt>
                <dd>
                    {{ $pedido->creador?->trabajador
                        ? trim($pedido->creador->trabajador->nombre.' '.$pedido->creador->trabajador->apellido_paterno.' '.$pedido->creador->trabajador->apellido_materno)
                        : ($pedido->creador?->usuario ?? '—') }}
                </dd>
            </div>
            <div><dt>Gerencia</dt><dd>{{ $pedido->gerencia?->nombre ?? '—' }}</dd></div>
            <div><dt>Empresa</dt><dd>{{ $pedido->empresa?->nombre ?? '—' }}</dd></div>
            <div><dt>Proyecto</dt><dd>{{ $pedido->proyecto?->nombre ?? '—' }}</dd></div>
            <div><dt>Ubicación</dt><dd>{{ $pedido->ubicacion?->nombre ?? '—' }}</dd></div>
            <div><dt>Tipo de compra</dt><dd>{{ $pedido->tipoCompra?->nombre ?? '—' }}</dd></div>
            <div><dt>Estado</dt><dd>{{ $pedido->getRawOriginal('estado_solicitud') ?? '—' }}</dd></div>
            <div><dt>Monto</dt><dd>${{ number_format($pedido->monto ?? 0, 2) }}</dd></div>
            <div><dt>Monto de crédito</dt><dd>${{ number_format($pedido->monto_credito ?? 0, 2) }}</dd></div>
            <div><dt>Observaciones</dt><dd>{{ $pedido->observaciones ?: 'Sin observaciones' }}</dd></div>
        </dl>
    </section>

    <section class="pedido-detalle-card">
        <h2>Partidas</h2>
        <div class="tabla-responsive">
            <table class="catalogo-tabla">
                <thead>
                    <tr>
                        <th>Partida</th>
                        <th>Cantidad</th>
                        <th>Unidad</th>
                        <th>Descripción</th>
                        <th>Uso</th>
                        <th>A crédito</th>
                        <th>Fecha de pago</th>
                        <th>Código</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pedido->detallesPedido as $detalle)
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
                    @empty
                        <tr><td colspan="8" class="estado-vacio">Sin partidas registradas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @if ($pedido->pedidosInternos->isNotEmpty())
        <section class="pedido-detalle-card">
            <h2>Servicio interno</h2>
            <div class="tabla-responsive">
                <table class="catalogo-tabla">
                    <thead>
                        <tr><th>Tipo</th><th>Descripción</th><th>Fecha de entrega</th><th>Fecha de devolución</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($pedido->pedidosInternos as $interno)
                            <tr>
                                <td>{{ $interno->tipoServicio?->nombre ?? '—' }}</td>
                                <td>{{ $interno->descripcion }}</td>
                                <td>{{ $interno->fecha_entrega?->format('d/m/Y') ?? '—' }}</td>
                                <td>{{ $interno->fecha_devolucion?->format('d/m/Y') ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
</main>
</body>
</html>
