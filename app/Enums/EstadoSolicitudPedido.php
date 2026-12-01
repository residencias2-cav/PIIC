<?php

namespace App\Enums;

enum EstadoSolicitudPedido: string
{
    case BORRADOR = 'Borrador';

    case PENDIENTE_GERENCIA = 'Pendiente de gerencia';

    case AUTORIZADO = 'Autorizado';

    case ENVIADO_COMPRAS = 'Enviado a Compras';

    case EN_PROCESO = 'En proceso';

    case ATENDIDO = 'Atendido';

    case RECHAZADO_GERENCIA = 'Rechazado por Gerencia';

    case RECHAZADO_COMPRAS = 'Rechazado por Compras';
}