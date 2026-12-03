<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <style>
        @page {
            margin: 30mm 12mm 18mm;
        }

        body {
            color: #1f2937;
            font-family: DejaVu Sans, sans-serif;
            font-size: 9px;
        }

        .membrete {
            margin: -25mm -7mm 8mm;
            width: 100%;
        }

        h1 {
            color: #7f1d1d;
            font-size: 16px;
            margin: 0 0 12px;
            text-align: center;
        }

        h2 {
            background: #991b1b;
            color: #fff;
            font-size: 10px;
            margin: 14px 0 0;
            padding: 6px;
        }

        table {
            border-collapse: collapse;
            width: 100%;
        }

        .datos td,
        .partidas th,
        .partidas td,
        .servicio th,
        .servicio td {
            border: 1px solid #cbd5e1;
            padding: 5px;
            vertical-align: top;
        }

        .datos td:nth-child(odd) {
            background: #f1f5f9;
            font-weight: bold;
            width: 14%;
        }

        .partidas th,
        .servicio th {
            background: #e2e8f0;
            text-align: left;
        }

        thead {
            display: table-header-group;
        }

        .observaciones {
            border: 1px solid #cbd5e1;
            min-height: 36px;
            padding: 7px;
        }

        .firmas {
            margin-top: 40px;
        }

        .firmas td {
            padding: 24px 12px 4px;
            text-align: center;
            width: 33.33%;
        }

        .linea {
            border-top: 1px solid #475569;
            padding-top: 5px;
        }
    </style>
</head>
<body>
    <img class="membrete" src="{{ $membrete }}" alt="Membrete">
    <h1>
        {{ $pedido->tipoPedido?->nombre === 'Pedido almacen'
            ? 'Pedido de Productos Almacén'
            : 'Reporte de '.$pedido->tipoPedido?->nombre }}
    </h1>

    <h2>Información general</h2>
    <table class="datos">
        <tbody>
            <tr>
                <td>Folio</td><td>{{ $pedido->folio }}</td>
                <td>Fecha</td><td>{{ $pedido->fecha?->format('d/m/Y') ?? '—' }}</td>
                <td>Estado</td><td>{{ $pedido->getRawOriginal('estado_solicitud') ?? '—' }}</td>
            </tr>
            <tr>
                <td>Solicitante</td>
                <td>{{ $pedido->creador?->trabajador
                    ? trim($pedido->creador->trabajador->nombre.' '.$pedido->creador->trabajador->apellido_paterno.' '.$pedido->creador->trabajador->apellido_materno)
                    : ($pedido->creador?->usuario ?? 'Sin usuario') }}</td>
                <td>Gerencia</td><td>{{ $pedido->gerencia?->nombre ?? '—' }}</td>
                <td>Empresa</td><td>{{ $pedido->empresa?->nombre ?? '—' }}</td>
            </tr>
            <tr>
                <td>Proyecto</td><td>{{ $pedido->proyecto?->nombre ?? '—' }}</td>
                <td>Ubicación</td><td>{{ $pedido->ubicacion?->nombre ?? '—' }}</td>
                <td>Tipo de compra</td><td>{{ $pedido->tipoCompra?->nombre ?? '—' }}</td>
            </tr>
            <tr>
                <td>Monto</td><td>${{ number_format($pedido->monto ?? 0, 2) }}</td>
                <td>Monto de crédito</td><td>${{ number_format($pedido->monto_credito ?? 0, 2) }}</td>
                <td>Folio de Compras</td><td>{{ $pedido->folioCompras?->folio ?? '—' }}</td>
            </tr>
        </tbody>
    </table>

    <h2>Relación de partidas</h2>
    <table class="partidas">
        <thead>
            <tr>
                <th>Partida</th><th>Cantidad</th><th>Unidad</th><th>Descripción</th>
                <th>Uso</th><th>A crédito</th><th>Fecha de pago</th><th>Código</th>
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
                <tr><td colspan="8">Sin partidas registradas.</td></tr>
            @endforelse
        </tbody>
    </table>

    @if ($pedido->pedidosInternos->isNotEmpty())
        <h2>Detalle del servicio interno</h2>
        <table class="servicio">
            <thead>
                <tr>
                    <th>Tipo de servicio</th><th>Descripción</th>
                    <th>Fecha de entrega</th><th>Fecha de devolución</th>
                </tr>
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
    @endif

    <h2>Observaciones</h2>
    <div class="observaciones">{{ $pedido->observaciones ?: 'Sin observaciones.' }}</div>

    <table class="firmas">
        <tbody>
            <tr>
                <td><div class="linea">Solicitante</div></td>
                <td><div class="linea">Gerencia</div></td>
                <td><div class="linea">Compras</div></td>
            </tr>
        </tbody>
    </table>
</body>
</html>
