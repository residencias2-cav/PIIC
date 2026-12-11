<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Notificación del sistema de Pedidos | PIIC</title>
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

                    <tr>
                        <td style="padding: 0 20px;">

                            <h1 style="
                                margin: 0 0 20px;
                                font-size: 23px;
                                color: #1e293b;
                            ">
                                Notificación del sistema de Pedidos | PIIC
                            </h1>

                            <p style="
                                font-size: 15px;
                                line-height: 1.6;
                                padding: 10px;
                            ">
                                {{ $mensaje }}
                            </p>

                            <p style="
                                font-size: 15px;
                                line-height: 1.6;
                            ">
                                folio: {{ $folio }}
                            </p>
                            
                            <p style="
                                font-size: 15px;
                                line-height: 1.6;
                            ">
                                tipo de pedido: {{ $tipo }}
                            </p>
                            
                            <p style="
                                font-size: 15px;
                                line-height: 1.6;
                            ">
                                estado actual: {{ $estado }}
                            </p>

                            <div style="
                                margin: 25px 0;
                                padding: 18px;
                                background-color: #ffffff;
                                border: 1px solid #e5e7eb;
                                border-radius: 8px;
                                text-align: center;
                            ">

                                <a
                                    href="{{ $url }}"
                                    target="_blank"
                                    style="
                                        display: inline-block;
                                        padding: 12px 24px;
                                        background-color: #991b1b;
                                        color: #ffffff;
                                        text-decoration: none;
                                        border-radius: 6px;
                                        font-family: Arial, Helvetica, sans-serif;
                                        font-size: 15px;
                                        font-weight: bold;
                                        text-align: center;
                                    "
                                >
                                    Consultar pedido
                                </a>

                            </div>

                            <p style="
                                font-size: 14px;
                                line-height: 1.6;
                            ">
                                Este mensaje fue generado automáticamente por el sistema de pedidos.
                            </p>
                        </td>
                    </tr>

                </table>

            </td>
        </tr>
    </table>

</body>
</html>