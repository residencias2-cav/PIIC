<?php

namespace App\Enums;

enum EstadoSurtidoPartida: string
{
    case PENDIENTE = 'Pendiente';
    case PARCIAL = 'Parcialmente surtido';
    case SURTIDO = 'Surtido';
    case NO_SURTIDO = 'No surtido';
    case CANCELADO = 'Cancelado';
}
