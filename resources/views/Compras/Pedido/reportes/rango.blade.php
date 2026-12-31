<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <style>
        /* El margen se repite en cada página para no escribir sobre el membrete. */
        @page {
            size: letter portrait;
            margin: 38mm 15mm 25mm;
        }

        body {
            margin: 0;
            font-family: DejaVu Sans, sans-serif;
            font-size: 8px;
        }

        /* Membrete en todas las páginas; se compensa el margen de la página. */
        .membrete-fondo {
            position: fixed;
            top: -38mm;
            left: -15mm;
            width: 215.9mm;
            height: 279.4mm;
            z-index: -1;
        }

        h1 {
            color: #7f1d1d;
            font-size: 15px;
            margin: 0 0 4px;
            text-align: center;
        }

        .subtitulo {
            color: #475569;
            font-size: 9px;
            margin: 0 0 12px;
            text-align: center;
        }

        table {
            border-collapse: collapse;
            width: 100%;
        }

        .pedido {
            margin-bottom: 10px;
            page-break-inside: avoid;
        }

        .pedido-encabezado td {
            background: #991b1b;
            color: #fff;
            font-weight: bold;
            padding: 5px 6px;
        }

        .datos td {
            border: 1px solid #cbd5e1;
            padding: 4px 5px;
            vertical-align: top;
        }

        .datos td.etiqueta {
            background: #f1f5f9;
            font-weight: bold;
            width: 13%;
        }

        .partidas th,
        .partidas td {
            border: 1px solid #cbd5e1;
            padding: 4px 5px;
            text-align: left;
            vertical-align: top;
        }

        .partidas th {
            background: #e2e8f0;
        }

        .sin-detalle {
            border: 1px solid #cbd5e1;
            border-top: 0;
            color: #64748b;
            padding: 4px 5px;
        }

        .vacio {
            border: 1px solid #cbd5e1;
            color: #64748b;
            padding: 16px;
            text-align: center;
        }

        .derecha {
            text-align: right;
        }
    </style>
</head>
<body>
    <img class="membrete-fondo" src="{{ $membrete }}" alt="">

    <h1>Reporte de {{ $tipo->nombre }}</h1>
    <p class="subtitulo">
        {{ $alcance }}
        · Del {{ $desde->format('d/m/Y') }} al {{ $hasta->format('d/m/Y') }}
        · {{ $pedidos->count() }} {{ $pedidos->count() === 1 ? 'pedido' : 'pedidos' }}
        · Generado el {{ now()->format('d/m/Y H:i') }}
    </p>

    @forelse ($pedidos as $pedido)
        <div class="pedido">
            <table class="pedido-encabezado">
                <tr>
                    <td>{{ $pedido->folio }}</td>
                    <td class="derecha">{{ $pedido->fecha?->format('d/m/Y') }} · {{ $estado($pedido) }}</td>
                </tr>
            </table>

            <table class="datos">
                <tr>
                    <td class="etiqueta">Creado por</td><td>{{ $pedido->nombreCreador() }}</td>
                    <td class="etiqueta">Gerencia</td><td>{{ $pedido->gerencia?->nombre ?? '—' }}</td>
                </tr>
                <tr>
                    <td class="etiqueta">Empresa</td><td>{{ $pedido->empresa?->nombre ?? '—' }}</td>
                    <td class="etiqueta">Proyecto</td><td>{{ $pedido->proyecto?->nombre ?? '—' }}</td>
                </tr>
                <tr>
                    <td class="etiqueta">Proveedor</td><td>{{ $pedido->proveedor?->nombre ?? '—' }}</td>
                    <td class="etiqueta">Folio de Compras</td><td>{{ $pedido->folioCompras?->folio ?? '—' }}</td>
                </tr>
                <tr>
                    <td class="etiqueta">Monto</td><td>${{ number_format($pedido->monto ?? 0, 2) }}</td>
                    <td class="etiqueta">Observaciones</td><td>{{ $pedido->observaciones ?: '—' }}</td>
                </tr>
            </table>

            @if ($esInterno)
                @if ($pedido->pedidosInternos->isNotEmpty())
                    <table class="partidas">
                        <thead>
                            <tr>
                                <th>Tipo de servicio</th><th>Descripción</th>
                                <th>Fecha de entrega</th><th>Fecha de devolución</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pedido->pedidosInternos as $servicio)
                                <tr>
                                    <td>{{ $servicio->tipoServicio?->nombre ?? '—' }}</td>
                                    <td>{{ $servicio->descripcion }}</td>
                                    <td>{{ $servicio->fecha_entrega?->format('d/m/Y') ?? '—' }}</td>
                                    <td>{{ $servicio->fecha_devolucion?->format('d/m/Y') ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @else
                    <div class="sin-detalle">Sin detalle del servicio.</div>
                @endif
            @else
                @if ($pedido->detallesPedido->isNotEmpty())
                    <table class="partidas">
                        <thead>
                            <tr>
                                <th>Partida</th><th>Cantidad</th><th>Unidad</th>
                                <th>Descripción</th><th>Uso</th><th>Código</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pedido->detallesPedido->sortBy('partida') as $partida)
                                <tr>
                                    <td>{{ $partida->partida }}</td>
                                    <td>{{ $partida->cantidad }}</td>
                                    <td>{{ $partida->unidad?->nombre ?? '—' }}</td>
                                    <td>{{ $partida->descripcion }}</td>
                                    <td>{{ $partida->uso }}</td>
                                    <td>{{ $partida->codigo }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @else
                    <div class="sin-detalle">Sin partidas.</div>
                @endif
            @endif
        </div>
    @empty
        <div class="vacio">No hay pedidos de este tipo en el rango de fechas.</div>
    @endforelse
</body>
</html>
