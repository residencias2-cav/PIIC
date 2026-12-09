<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Verificación de acceso | PIIC</title>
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
                                Verificación de acceso
                            </h1>

                            <p style="
                                font-size: 15px;
                                line-height: 1.6;
                            ">
                                Se solicitó el acceso a tu cuenta
                                del Sistema de Pedidos PIIC.
                            </p>

                            <p style="
                                font-size: 15px;
                                line-height: 1.6;
                            ">
                                Tu código de verificación es:
                            </p>

                            <div style="
                                margin: 25px 0;
                                padding: 18px;
                                background-color: #ffffff;
                                border: 1px solid #e5e7eb;
                                border-radius: 8px;
                                text-align: center;
                            ">

                                <strong style="
                                    font-size: 30px;
                                    letter-spacing: 6px;
                                    color: #991b1b;
                                ">
                                    {{ $codigo }}
                                </strong>

                            </div>

                            <p style="
                                font-size: 14px;
                                line-height: 1.6;
                            ">
                                Este código es válido durante
                                <strong>5 minutos</strong>.
                            </p>

                            <p style="
                                font-size: 14px;
                                line-height: 1.6;
                            ">
                                Si no intentaste iniciar sesión,
                                informa al área de Sistemas.
                            </p>

                        </td>
                    </tr>

                </table>

            </td>
        </tr>
    </table>

</body>
</html>