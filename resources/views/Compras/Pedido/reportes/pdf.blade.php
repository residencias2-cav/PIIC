<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <style>
        @page {
            size: letter portrait;
            margin: 0;
        }

        body {
            margin: 0;

            font-family: DejaVu Sans, sans-serif;
            font-size: 9px;
        }

        .membrete-fondo {
            position: fixed;

            top: 0;
            left: 0;

            width: 215.9mm;
            height: 279.4mm;

            z-index: -1;
        }

        .contenido-reporte {
            position: relative;
            z-index: 1;

            margin: 0;

            padding:
                38mm
                15mm
                25mm;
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
            width: 100%;
            margin-top: 30px;
            page-break-inside: avoid;
        }

        .firmas td {
            width: 33.33%;
            padding: 40px 15px 5px;
            text-align: center;
            vertical-align: bottom;
        }

        .linea {
            border-top: 1px solid #475569;
            padding-top: 7px;
        }

        h1,
        h2 {
            page-break-after: avoid;
        }

        tr {
            page-break-inside: avoid;
        }

        .datos,
        .observaciones,
        .firmas {
            page-break-inside: avoid;
        }

        /* =====================================================
        RESPONSABLES DEL DOCUMENTO
        ===================================================== */

        .responsables {
            width: 100%;
            margin-top: 25px;
            border-collapse: separate;
            border-spacing: 8px 0;
            page-break-inside: avoid;
        }

        .responsables td {
            width: 33.33%;
            padding: 0;
            vertical-align: top;
            text-align: center;
            border: 1px solid #cbd5e1;
        }

        .responsable-titulo {
            background-color: #e2e8f0;
            color: #334155;
            font-size: 9px;
            font-weight: bold;
            padding: 8px 5px;
        }

        .responsable-nombre {
            padding: 12px 6px 6px;
            font-size: 9px;
            font-weight: bold;
            color: #1e293b;
        }

        .responsable-cargo {
            padding: 0 6px 12px;
            font-size: 8px;
            color: #64748b;
        }
    </style>
</head>
<body>
    <img
        class="membrete-fondo"
        src="{{ $membrete }}"
        alt=""
    >
    <div class="contenido-reporte">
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

    @if ($pedido->detallesPedido->isNotEmpty())
        <h2>Relación de partidas</h2>
        <table class="partidas">
            <thead>
                <tr>
                    <th>Partida</th><th>Cantidad</th><th>Unidad</th><th>Descripción</th>
                    <th>Uso</th><th>A crédito</th><th>Fecha de pago</th><th>Código</th>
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
                        <td>{{ $detalle->credito ? 'Sí' : 'No' }}</td>
                        <td>{{ $detalle->fecha_pago?->format('d/m/Y') ?? '—' }}</td>
                        <td>{{ $detalle->codigo }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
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

    <table class="responsables">
        <tbody>
            <tr>

                {{-- SOLICITANTE --}}
                <td>
                    <div class="responsable-titulo">
                        ELABORÓ
                    </div>

                    <div class="responsable-nombre">
                        {{ $nombreSolicitante }}
                    </div>

                    <div class="responsable-cargo">
                        Solicitante
                    </div>
                </td>

                {{-- GERENCIA --}}
                <td>
                    <div class="responsable-titulo">
                        AUTORIZÓ GERENCIA
                    </div>

                    <div class="responsable-nombre">
                        {{ $nombreGerente ?? 'Pendiente' }}
                    </div>

                    <div class="responsable-cargo">
                        {{ $pedido->gerencia?->nombre ?? 'Gerencia' }}
                    </div>
                </td>

                {{-- COMPRAS --}}
                <td>
                    <div class="responsable-titulo">
                        RECIBIÓ COMPRAS
                    </div>

                    <div class="responsable-nombre">
                        {{ $nombreResponsableCompras ?? 'Pendiente' }}
                    </div>

                    <div class="responsable-cargo">
                        Gerencia de Compras
                    </div>
                </td>

            </tr>
        </tbody>
    </table>
    </div>
</body>
</html>