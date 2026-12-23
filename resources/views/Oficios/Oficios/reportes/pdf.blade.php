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
            line-height: 1.7;

            color: #1e293b;
        }

        /* =========================================
           MEMBRETE INSTITUCIONAL
        ========================================= */

        .membrete-fondo {
            position: fixed;

            top: 0;
            left: 0;

            width: 215.9mm;
            height: 279.4mm;

            z-index: -1;
        }

        /* =========================================
           CONTENIDO DEL DOCUMENTO
        ========================================= */

        .contenido-oficio {
            position: relative;
            z-index: 1;

            padding:
                40mm
                20mm
                28mm;
        }

        /* =========================================
           IDENTIFICACIÓN
        ========================================= */

        .identificacion {
            text-align: right;
            margin-bottom: 28px;

            font-size: 10px;
            line-height: 1.8;
        }

        .folio {
            font-weight: bold;
            color: #7f1d1d;
        }

        .asunto {
            margin-top: 6px;
            font-weight: bold;
        }

        /* =========================================
           DESTINATARIO
        ========================================= */

        .destinatario {
            margin-bottom: 28px;

            font-size: 10px;
            line-height: 1.8;

            page-break-inside: avoid;
        }

        .destinatario-nombre {
            font-weight: bold;
            text-transform: uppercase;
        }

        .destinatario-gerencia {
            font-weight: bold;
        }

        .presente {
            margin-top: 5px;
            font-weight: bold;
            letter-spacing: 0.5px;
        }

        /* =========================================
           CUERPO
        ========================================= */

        .cuerpo-oficio {
            font-size: 10px;
            line-height: 1.9;

            text-align: justify;

            white-space: pre-line;
        }

        /* =========================================
           INFORMACIÓN ADICIONAL
        ========================================= */

        .observaciones {
            margin-top: 20px;

            font-size: 9px;
            line-height: 1.7;

            white-space: pre-line;
        }

        /* =========================================
           CIERRE
        ========================================= */

        .cierre-oficio {
            margin-top: 35px;

            text-align: center;

            page-break-inside: avoid;
        }

        .atentamente {
            font-weight: bold;
            font-size: 10px;

            letter-spacing: 1px;
        }

        /* Recuadro donde va la firma digital (o el nombre, si no hay firma). */
        .firma-recuadro {
            width: 75mm;
            height: 24mm;
            margin: 8px auto 6px;

            border: 1px solid #1e293b;
            border-collapse: collapse;
        }

        .firma-recuadro td {
            text-align: center;
            vertical-align: middle;
        }

        .firma-recuadro img {
            max-width: 69mm;
            max-height: 20mm;
        }

        .nombre-elaborador {
            font-size: 10px;
            font-weight: bold;
        }

        .cargo-elaborador {
            margin-top: 4px;

            font-size: 9px;
            color: #475569;
        }

    </style>
</head>

<body>

    {{-- MEMBRETE INSTITUCIONAL --}}

    @if (!empty($membrete))
        <img
            class="membrete-fondo"
            src="{{ $membrete }}"
            alt=""
        >
    @endif


    <div class="contenido-oficio">

        {{-- IDENTIFICACIÓN DEL DOCUMENTO --}}

        <div class="identificacion">

            <div>
                @if (!empty($lugarEmision))
                    {{ $lugarEmision }},
                @endif

                @if ($oficio->fecha)
                    a {{ $oficio->fecha->locale('es')->translatedFormat('d \d\e F \d\e Y') }}
                @else
                    Fecha no registrada
                @endif
            </div>

            <div class="folio">
                OFICIO: {{ $oficio->folio }}
            </div>

            <div class="asunto">
                ASUNTO: {{ $oficio->asunto }}
            </div>

        </div>


        {{-- DESTINATARIO --}}

        <div class="destinatario">

            <div class="destinatario-nombre">
                {{ $nombreDestinatario ?? 'Destinatario no registrado' }}
            </div>

            @if (!empty($cargoDestinatario))
                <div class="destinatario-gerencia">
                    {{ $cargoDestinatario }}
                </div>
            @endif

            <div class="presente">
                PRESENTE.
            </div>

        </div>


        {{-- CUERPO DEL OFICIO --}}

        <div class="cuerpo-oficio">
            {{ $oficio->cuerpo }}
        </div>


        {{-- CIERRE INSTITUCIONAL --}}

        <div class="cierre-oficio">

            <div class="atentamente">
                ATENTAMENTE
            </div>

            <table class="firma-recuadro">
                <tr>
                    <td>
                        @if (!empty($firmaElaborador))
                            <img src="{{ $firmaElaborador }}" alt="">
                        @else
                            <span class="nombre-elaborador">{{ $nombreElaborador }}</span>
                        @endif
                    </td>
                </tr>
            </table>

            @if (!empty($firmaElaborador))
                <div class="nombre-elaborador">
                    {{ $nombreElaborador }}
                </div>
            @endif

            @if (!empty($cargoElaborador))
                <div class="cargo-elaborador">
                    {{ $cargoElaborador }}
                </div>
            @endif

        </div>

    </div>

</body>
</html>