<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">

    <style>

        /* Carta horizontal (279.4 x 215.9 mm). El margen superior deja libre
           el membrete en todas las páginas; los laterales y el inferior
           superan el margen no imprimible de las impresoras (~5 mm). */
        @page {
            size: letter landscape;
            margin: 30mm 16mm 20mm 16mm;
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
            left: -16mm;

            width: 279.4mm;
            height: 215.9mm;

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

        /* Firma */

        .firmas {
            width: 100%;
            margin-top: 30px;

            page-break-inside: avoid;
        }

        .firmas td {
            text-align: center;
        }

        .firma-titulo {
            font-weight: bold;
            margin-bottom: 4px;
        }

        /* Recuadro donde va la firma digital (o el nombre, si no hay firma). */
        .firma-recuadro {
            width: 80mm;
            height: 24mm;
            margin: 0 auto;

            border: 1px solid #1e293b;

            text-align: center;
            vertical-align: middle;
        }

        .firma-recuadro img {
            max-width: 74mm;
            max-height: 20mm;
            margin-top: 2mm;
        }

        .firma-nombre-en-recuadro {
            padding-top: 9mm;
            font-weight: bold;
        }

        .firma-nombre {
            margin-top: 4px;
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

        {{-- Anchos en porcentaje: siempre caben en el área imprimible. --}}
        <colgroup>
            <col style="width: 4%">
            <col style="width: 22%">
            <col style="width: 13%">
            <col style="width: 10%">
            <col style="width: 10%">
            <col style="width: 7%">
            <col style="width: 6%">
            <col style="width: 9%">
            <col style="width: 12%">
            <col style="width: 7%">
        </colgroup>

        <thead>
            <tr>
                <th>No.</th>
                <th>Proveedor</th>
                <th>Proyecto</th>
                <th>Folio Compras</th>
                <th>Folio Gerencia</th>
                <th>Carta Porte</th>
                <th>Factura</th>
                <th>No. de Recolección</th>
                <th>Observaciones</th>
                <th>Recolección Completa</th>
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
                    <td>{{ $concepto['recoleccion_completa'] }}</td>
                </tr>
            @endforeach
        </tbody>

    </table>


    {{-- ELABORÓ --}}

    <table class="firmas">
        <tr>
            <td>
                <div class="firma-titulo">Elaboró</div>

                <table class="firma-recuadro">
                    <tr>
                        <td style="border: none;">
                            @if (!empty($firmaElaborador))
                                <img src="{{ $firmaElaborador }}" alt="">
                            @else
                                <div class="firma-nombre-en-recuadro">{{ $nombreElaborador }}</div>
                            @endif
                        </td>
                    </tr>
                </table>

                @if (!empty($firmaElaborador))
                    <div class="firma-nombre">{{ $nombreElaborador }}</div>
                @endif
            </td>
        </tr>
    </table>

</body>
</html>
