<?php

namespace App\Enums;

enum EstadoSolicitudPedido: string
{
    case BORRADOR = 'Borrador';

    case PENDIENTE_GERENCIA = 'Pendiente de gerencia';

    case AUTORIZADO_GERENCIA = 'Autorizado por gerencia';

    case EN_PROCESO = 'En proceso';

    case ATENDIDO = 'Atendido';

}
