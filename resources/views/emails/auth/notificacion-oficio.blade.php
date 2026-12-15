<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Notificación de Oficios | PIIC</title>
</head>

<body style="
    margin: 0;
    padding: 30px 15px;
    background-color: #ffffff;
    font-family: Arial, Helvetica, sans-serif;
    color: #1e293b;
">

    <table
        role="presentation"
        cellpadding="0"
        cellspacing="0"
        border="0"
        width="100%"
        style="background-color: #ffffff;"
    >
        <tr>
            <td align="center">

                <table
                    role="presentation"
                    cellpadding="0"
                    cellspacing="0"
                    border="0"
                    width="100%"
                    style="
                        max-width: 600px;
                        background-color: #ffffff;
                    "
                >
                    {{-- LOGOTIPO --}}
                    <tr>
                        <td
                            align="center"
                            style="padding: 15px 0 30px;"
                        >
                            <img
                                src="{{ $message->embed(public_path('images/logos/logo-cavi.png')) }}"
                                alt="Grupo CAVI"
                                width="180"
                                style="
                                    display: block;
                                    max-width: 180px;
                                    height: auto;
                                    border: 0;
                                "
                            >
                        </td>
                    </tr>

                    {{-- CONTENIDO --}}
                    <tr>
                        <td style="padding: 0 20px;">

                            <h1 style="
                                margin: 0 0 24px;
                                font-size: 23px;
                                color: #1e293b;
                            ">
                                Notificación de Oficios | PIIC
                            </h1>

                            <p style="
                                margin: 0 0 24px;
                                font-size: 15px;
                                line-height: 1.8;
                            ">
                                {{ $mensaje }}
                            </p>

                            <p style="
                                margin: 0 0 14px;
                                font-size: 15px;
                                line-height: 1.8;
                            ">
                                <strong>Folio:</strong>
                                {{ $folio }}
                            </p>

                            <p style="
                                margin: 0 0 14px;
                                font-size: 15px;
                                line-height: 1.8;
                            ">
                                <strong>Asunto:</strong>
                                {{ $asunto }}
                            </p>

                            <p style="
                                margin: 0 0 28px;
                                font-size: 15px;
                                line-height: 1.8;
                            ">
                                <strong>Documento adjunto:</strong>
                                {{ $nombreArchivo }}
                            </p>

                            <p style="
                                margin: 30px 0 0;
                                font-size: 13px;
                                line-height: 1.7;
                                color: #64748b;
                            ">
                                Este mensaje fue generado automáticamente
                                por el Sistema de pedidos de Grupo CAVI.
                            </p>

                        </td>
                    </tr>

                </table>

            </td>
        </tr>
    </table>

</body>
</html>