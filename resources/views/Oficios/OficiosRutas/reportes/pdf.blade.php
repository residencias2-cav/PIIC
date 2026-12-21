<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">

    <style>

        /* Hoja A4 horizontal. El margen superior deja libre el membrete
           en todas las páginas. */
        @page {
            size: A4 landscape;
            margin: 30mm 19mm 18mm 19mm;
        }

        body {
            margin: 0;
            padding: 0;

            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            line-height: 1.5;

            color: #1e293b;
        }

        .membrete-fondo {
            position: fixed;

            top: -30mm;
            left: -19mm;

            width: 297mm;
            height: 210mm;

            z-index: -1;
        }

        /* Identificación */

        .identificacion {
            text-align: right;
            margin-bottom: 14px;
        }

        .folio {
            font-weight: bold;
            color: #7f1d1d;
        }

        /* Ruta y chofer */

        .datos-ruta {
            width: 100%;
            margin-bottom: 10px;
            font-size: 11px;
        }

        .datos-ruta td {
            padding: 0;
        }

        /* Tabla de conceptos */

        table.conceptos {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        table.conceptos th,
        table.conceptos td {
            border: 1px solid #1e293b;
            padding: 4px 3px;

            text-align: center;
            vertical-align: middle;

            word-wrap: break-word;
        }

        table.conceptos th {
            font-size: 8px;
            background: #e8e8e8;
        }

        table.conceptos td {
            font-size: 7.5px;
        }

        table.conceptos tr {
            page-break-inside: avoid;
        }

        .celda-marcar {
            height: 18px;
        }

        /* Firmas */

        .firmas {
            width: 100%;
            margin-top: 40px;

            page-break-inside: avoid;
        }

        .firmas td {
            text-align: center;
            padding: 0 20px;
        }

        .firma-nombre {
            width: 80mm;
            margin: 0 auto;
        }

        .firma-titulo {
            font-weight: bold;
        }

        .firma-espacio {
            height: 40px;
        }

        .firma-nombre {
            border-top: 1px solid #1e293b;
            padding-top: 4px;
        }

    </style>
</head>

<body>

    @if (!empty($membrete))
        <img class="membrete-fondo" src="{{ $membrete }}" alt="">
    @endif

    {{-- IDENTIFICACIÓN DEL DOCUMENTO --}}

    <div class="identificacion">

        <div class="folio">{{ $oficio->folio }}</div>

        <div>
            @if (!empty($lugarEmision))
                {{ $lugarEmision }},
            @endif

            @if ($oficio->fecha)
                a {{ $oficio->fecha->locale('es')->translatedFormat('d \d\e F \d\e Y') }}
            @endif
        </div>

    </div>


    {{-- RUTA Y CHOFER --}}

    <table class="datos-ruta">
        <tr>
            <td>Ruta: <strong>{{ $ruta }}</strong></td>
            <td>Chofer designado: <strong>{{ $chofer }}</strong></td>
        </tr>
    </table>


    {{-- CONCEPTOS --}}

    <table class="conceptos">

        <colgroup>
            <col style="width: 6mm">
            <col style="width: 58mm">
            <col style="width: 30mm">
            <col style="width: 24mm">
            <col style="width: 24mm">
            <col style="width: 17mm">
            <col style="width: 13mm">
            <col style="width: 27mm">
            <col style="width: 31mm">
            <col style="width: 14mm">
            <col style="width: 14mm">
        </colgroup>

        <thead>
            <tr>
                <th rowspan="2">No.</th>
                <th rowspan="2">Proveedor</th>
                <th rowspan="2">Proyecto</th>
                <th rowspan="2">Folio Compras</th>
                <th rowspan="2">Folio Gerencia</th>
                <th rowspan="2">Carta Porte</th>
                <th rowspan="2">Factura</th>
                <th rowspan="2">No. de Recolección</th>
                <th rowspan="2">Observaciones</th>
                <th colspan="2">Recolección Completa</th>
            </tr>
            <tr>
                <th>Sí</th>
                <th>No</th>
            </tr>
        </thead>

        <tbody>
            @foreach ($conceptos as $concepto)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $concepto['proveedor'] }}</td>
                    <td>{{ $concepto['proyecto'] }}</td>
                    <td>{{ $concepto['folio_compras'] }}</td>
                    <td>{{ $concepto['folio_gerencia'] }}</td>
                    <td>{{ $concepto['carta_porte'] }}</td>
                    <td>{{ $concepto['factura'] }}</td>
                    <td>{{ $concepto['no_recoleccion'] }}</td>
                    <td>{{ $concepto['observaciones'] }}</td>
                    <td class="celda-marcar"></td>
                    <td class="celda-marcar"></td>
                </tr>
            @endforeach
        </tbody>

    </table>


    {{-- ELABORÓ --}}

    <table class="firmas">
        <tr>
            <td>
                <div class="firma-titulo">Elaboró</div>
                <div class="firma-espacio"></div>
                <div class="firma-nombre">{{ $nombreElaborador }}</div>
            </td>
        </tr>
    </table>

</body>
</html>
