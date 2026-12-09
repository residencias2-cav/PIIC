<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <style>
        body {
            color: #1f2937;
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            line-height: 1.5;
        }

        .encabezado {
            border-bottom: 2px solid #991b1b;
            margin-bottom: 20px;
            padding-bottom: 12px;
        }

        .folio {
            color: #991b1b;
            font-size: 14px;
            font-weight: bold;
        }

        h1 {
            color: #7f1d1d;
            font-size: 18px;
            margin: 8px 0;
        }

        h2 {
            border-bottom: 1px solid #d1d5db;
            color: #7f1d1d;
            font-size: 13px;
            margin: 20px 0 8px;
            padding-bottom: 4px;
        }

        table {
            border-collapse: collapse;
            width: 100%;
        }

        th, td {
            border: 1px solid #d1d5db;
            padding: 6px 8px;
            text-align: left;
            vertical-align: top;
        }

        th {
            background: #f3f4f6;
            width: 32%;
        }

        .cuerpo {
            min-height: 100px;
            white-space: pre-wrap;
        }
    </style>
</head>
<body>
    <header class="encabezado">
        <div class="folio">Folio: {{ $oficio->folio }}</div>
        <div>Fecha: {{ $oficio->fecha?->format('d/m/Y') }}</div>
        <div>Tipo: {{ $oficio->tipoOficio?->nombre ?? 'Oficio' }}</div>
    </header>

    <h1>{{ $oficio->asunto }}</h1>

    <h2>Contenido</h2>
    <div class="cuerpo">{{ $oficio->cuerpo }}</div>

    @if ($detalle !== [])
        <h2>Datos del oficio</h2>
        <table>
            <tbody>
                @foreach ($detalle as $campo => $valor)
                    <tr>
                        <th>{{ $campo }}</th>
                        <td>{{ $valor }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if ($oficio->cargos_generales)
        <h2>Cargos generales</h2>
        <p>{{ $oficio->cargos_generales }}</p>
    @endif

    @if ($oficio->observaciones)
        <h2>Observaciones</h2>
        <p>{{ $oficio->observaciones }}</p>
    @endif
</body>
</html>
