<?php

namespace App\Enums;

enum EstadoSolicitudPedido: string
{
    case BORRADOR = 'Borrador';

    case PENDIENTE_GERENCIA = 'Pendiente de gerencia';

    case RECHAZADO_GERENCIA = 'Rechazado por gerencia';

    case AUTORIZADO_GERENCIA = 'Autorizado por gerencia';

    case ENVIADO_COMPRAS = 'Enviado a Compras';

    case RECHAZADO_COMPRAS = 'Rechazado por Compras';

    case EN_PROCESO = 'En proceso';

    case ATENDIDO = 'Atendido';

    // para distinguir quién rechazó.
    case RECHAZADO_GERENCIA = 'Rechazado por Gerencia';

    case RECHAZADO_COMPRAS = 'Rechazado por Compras';
}
