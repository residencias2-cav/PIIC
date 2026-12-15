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
            padding: 0;
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            line-height: 1.6;
            color: #1e293b;
        }

        /* MEMBRETE INSTITUCIONAL */

        .membrete-fondo {
            position: fixed;
            top: 0;
            left: 0;

            width: 215.9mm;
            height: 279.4mm;

            z-index: -1;
        }

        /* CONTENIDO */

        .contenido-oficio {
            position: relative;
            z-index: 1;

            padding: 38mm 15mm 25mm;
        }

        /* IDENTIFICACIÓN */

        .encabezado-oficio {
            margin-bottom: 22px;
            text-align: right;
        }

        .folio {
            font-size: 11px;
            font-weight: bold;
            color: #991b1b;
        }

        .fecha {
            margin-top: 5px;
            font-size: 10px;
            color: #475569;
        }

        /* TÍTULO */

        h1 {
            margin: 12px 0 20px;

            font-size: 16px;
            font-weight: bold;
            text-align: center;

            color: #7f1d1d;
        }

        /* INFORMACIÓN GENERAL */

        .informacion {
            width: 100%;
            margin-bottom: 22px;

            border-collapse: collapse;
        }

        .informacion td {
            padding: 7px 9px;
            border: 1px solid #cbd5e1;
            vertical-align: top;
        }

        .informacion .etiqueta {
            width: 25%;
            background: #f1f5f9;
            font-weight: bold;
        }

        /* ENCABEZADOS DE SECCIÓN */

        h2 {
            margin: 18px 0 10px;
            padding: 7px 9px;

            background: #991b1b;
            color: #ffffff;

            font-size: 10px;
            font-weight: bold;

            page-break-after: avoid;
        }

        /* CUERPO DEL OFICIO */

        .cuerpo {
            margin: 15px 0 24px;

            font-size: 10px;
            line-height: 1.8;

            white-space: pre-line;
            text-align: justify;
        }

        /* DATOS ESPECÍFICOS */

        .datos-oficio {
            width: 100%;
            border-collapse: collapse;
        }

        .datos-oficio th,
        .datos-oficio td {
            border: 1px solid #cbd5e1;
            padding: 7px 9px;

            vertical-align: top;
            text-align: left;
        }

        .datos-oficio th {
            width: 35%;
            background: #f1f5f9;
            font-weight: bold;
        }

        /* TEXTO ADICIONAL */

        .texto-adicional {
            padding: 8px 10px;

            border: 1px solid #cbd5e1;

            line-height: 1.7;
            white-space: pre-line;
        }

        /* CONTROL DE SALTOS */

        tr {
            page-break-inside: avoid;
        }

        h1,
        h2 {
            page-break-after: avoid;
        }

        .informacion,
        .texto-adicional {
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

    {{-- MEMBRETE DE GRUPO CAVI --}}

    <img
        class="membrete-fondo"
        src="{{ $membrete }}"
        alt=""
    >

    <div class="contenido-oficio">

        {{-- IDENTIFICACIÓN --}}

        <header class="encabezado-oficio">

            <div class="folio">
                OFICIO: {{ $oficio->folio }}
            </div>

            <div class="fecha">
                Fecha:
                {{ $oficio->fecha?->format('d/m/Y') ?? '—' }}
            </div>

        </header>

        <h1>
            {{ $oficio->asunto }}
        </h1>

        {{-- INFORMACIÓN GENERAL --}}

        <table class="informacion">
            <tbody>

                <tr>
                    <td class="etiqueta">
                        Tipo de oficio
                    </td>

                    <td>
                        {{ $oficio->tipoOficio?->nombre ?? 'Oficio' }}
                    </td>
                </tr>

                <tr>
                    <td class="etiqueta">
                        Folio
                    </td>

                    <td>
                        {{ $oficio->folio }}
                    </td>
                </tr>

            </tbody>
        </table>

        {{-- CUERPO DEL DOCUMENTO --}}

        <h2>
            CONTENIDO DEL OFICIO
        </h2>

        <div class="cuerpo">
            {{ $oficio->cuerpo }}
        </div>

        {{-- DATOS SEGÚN TIPO DE OFICIO --}}

        @if (!empty($detalle))

            <h2>
                INFORMACIÓN COMPLEMENTARIA
            </h2>

            <table class="datos-oficio">
                <tbody>
                    @foreach ($detalle as $campo => $valor)
                        <tr>
                            <th>
                                {{ $campo }}
                            </th>
                            <td>
                                {{ $valor }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        {{-- CARGOS GENERALES --}}
        @if ($oficio->cargos_generales)
            <h2>
                CARGOS GENERALES
            </h2>
            <div class="texto-adicional">
                {{ $oficio->cargos_generales }}
            </div>
        @endif

        {{-- OBSERVACIONES --}}
        @if ($oficio->observaciones)
            <h2>
                OBSERVACIONES
            </h2>
            <div class="texto-adicional">
                {{ $oficio->observaciones }}
            </div>
        @endif

        <table class="responsables">
            <tbody>
                <tr>

                    {{-- QUIEN ELABORÓ --}}
                    <td style="width: 50%;">

                        <div class="responsable-titulo">
                            ELABORÓ
                        </div>

                        <div class="responsable-nombre">
                            {{ $nombreElaborador ?? 'No registrado' }}
                        </div>

                        <div class="responsable-cargo">
                            {{ $cargoElaborador ?? 'Responsable del oficio' }}
                        </div>

                    </td>

                    {{-- DESTINATARIO --}}
                    <td style="width: 50%;">

                        <div class="responsable-titulo">
                            DIRIGIDO A
                        </div>

                        <div class="responsable-nombre">
                            {{ $nombreDestinatario ?? 'No registrado' }}
                        </div>

                        <div class="responsable-cargo">
                            {{ $cargoDestinatario ?? 'Destinatario' }}
                        </div>

                    </td>

                </tr>
            </tbody>
        </table>
    </div>
</body>
</html>