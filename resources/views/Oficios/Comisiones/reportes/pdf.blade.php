{{--
    PDF del oficio de comisión. Hoja carta vertical.
    Texto basado en el oficio de comisión del sistema original.
--}}
@php
    $fecha = fn ($valor) => $valor
        ? $valor->locale('es')->translatedFormat('j \d\e F \d\e Y')
        : '';

    $hora = fn ($valor) => $valor ? $valor->format('H:i') : '';

    $dias = (int) $detalle->dias;
@endphp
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

        .membrete-fondo {
            position: fixed;

            top: 0;
            left: 0;

            width: 215.9mm;
            height: 279.4mm;

            z-index: -1;
        }

        .contenido-oficio {
            position: relative;
            z-index: 1;

            padding: 40mm 20mm 28mm;
        }

        .identificacion {
            text-align: right;
            margin-bottom: 26px;
            line-height: 1.8;
        }

        .folio {
            font-weight: bold;
            color: #7f1d1d;
        }

        .asunto {
            font-weight: bold;
        }

        .destinatario {
            margin-bottom: 22px;
            line-height: 1.8;
        }

        .destinatario-nombre {
            font-weight: bold;
            text-transform: uppercase;
        }

        .presente {
            font-weight: bold;
            letter-spacing: 2px;
        }

        p {
            margin: 0 0 9px;
            text-align: justify;
        }

        .atentamente {
            margin-top: 26px;
            text-align: center;
            font-weight: bold;
            letter-spacing: 1px;
        }

        /* Firmas */

        table.firmas {
            width: 100%;
            margin-top: 10px;
            border-collapse: collapse;
            page-break-inside: avoid;
        }

        table.firmas td {
            width: 50%;
            padding: 0 6mm;
            text-align: center;
            vertical-align: top;
        }

        .etiqueta-firma {
            margin-bottom: 4px;
            font-weight: bold;
        }

        table.recuadro {
            width: 70mm;
            height: 22mm;
            margin: 0 auto 4px;
            border: 1px solid #1e293b;
            border-collapse: collapse;
        }

        table.recuadro td {
            padding: 0;
            text-align: center;
            vertical-align: middle;
        }

        table.recuadro img {
            max-width: 64mm;
            max-height: 18mm;
        }

        .nombre-firma {
            font-weight: bold;
        }

        .cargo-firma {
            font-size: 9px;
            color: #475569;
        }

    </style>
</head>

<body>

    @if (!empty($membrete))
        <img class="membrete-fondo" src="{{ $membrete }}" alt="">
    @endif

    <div class="contenido-oficio">

        <div class="identificacion">
            <div class="folio">OFICIO: {{ $oficio->folio }}</div>

            <div>
                @if (!empty($lugarEmision)){{ $lugarEmision }}, @endif
                a {{ $fecha($oficio->fecha) }}
            </div>

            <div class="asunto">ASUNTO: {{ $oficio->asunto }}</div>
        </div>

        <div class="destinatario">
            <div class="destinatario-nombre">{{ $comisionado['nombre'] }}</div>
            <div class="presente">P R E S E N T E</div>
        </div>

        <p>
            Solicitamos su apoyo para: {{ $detalle->comision }} a la ciudad de
            {{ $detalle->ciudad_destino }}.
        </p>

        <p>
            En base al oficio {{ $detalle->oficio_solicitante }}, emitido por
            {{ $detalle->emite_oficio }}, que se adjunta a esta asignación, con
            fecha {{ $detalle->fecha_oficio?->format('d/m/Y') }}.
        </p>

        @if ($vehiculo !== '')
            <p>El traslado será en el vehículo {{ $vehiculo }}.</p>
        @endif

        <p>
            Con inicio de comisión el {{ $fecha($detalle->fecha_hora_inicio) }}
            a las {{ $hora($detalle->fecha_hora_inicio) }} horas y término el
            {{ $fecha($detalle->fecha_hora_termino) }} a las
            {{ $hora($detalle->fecha_hora_termino) }} horas, con un total de
            {{ $dias }} {{ $dias === 1 ? 'día' : 'días' }}.
        </p>

        <p>
            Se entrega copia de este oficio a Capital Humano, para la
            justificación de falta de registro de entrada y salida en caso de
            que esta comisión implique no hacerlos durante su ejecución.
        </p>

        <p>
            Sin otro particular me despido, agradeciendo de antemano su apoyo y
            la atención prestada al presente, quedando a sus órdenes para
            cualquier duda o aclaración.
        </p>

        <div class="atentamente">ATENTAMENTE</div>

        <table class="firmas">
            <tr>
                <td>
                    <div class="etiqueta-firma">Elaboró</div>

                    <table class="recuadro">
                        <tr>
                            <td>
                                @if (!empty($elaborador['firma']))
                                    <img src="{{ $elaborador['firma'] }}" alt="">
                                @else
                                    <span class="nombre-firma">{{ $elaborador['nombre'] }}</span>
                                @endif
                            </td>
                        </tr>
                    </table>

                    @if (!empty($elaborador['firma']))
                        <div class="nombre-firma">{{ $elaborador['nombre'] }}</div>
                    @endif

                    @if (!empty($elaborador['cargo']))
                        <div class="cargo-firma">{{ $elaborador['cargo'] }}</div>
                    @endif
                </td>

                <td>
                    <div class="etiqueta-firma">Comisionado / Chofer</div>

                    {{-- Sin firma registrada: recuadro vacío para firmar a mano. --}}
                    <table class="recuadro">
                        <tr>
                            <td>
                                @if (!empty($comisionado['firma']))
                                    <img src="{{ $comisionado['firma'] }}" alt="">
                                @endif
                            </td>
                        </tr>
                    </table>

                    <div class="nombre-firma">{{ $comisionado['nombre'] }}</div>
                </td>
            </tr>
        </table>

    </div>

</body>
</html>
