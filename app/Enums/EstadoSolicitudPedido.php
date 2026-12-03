<?php

namespace App\Enums;

enum EstadoSolicitudPedido: string
{
    case BORRADOR = 'Borrador';

    case PENDIENTE_GERENCIA = 'Pendiente de gerencia';

    case AUTORIZADO_GERENCIA = 'Autorizado por gerencia';

    case EN_PROCESO = 'En proceso';

    case ATENDIDO = 'Atendido';

    case ENVIADO_COMPRAS = 'Enviado a Compras';

    case DEVUELTO_COMPRAS = 'Devuelto por Compras';

    case RECHAZADO_GERENCIA = 'Rechazado por Gerencia';

    case RECHAZADO_COMPRAS = 'Rechazado por Compras';

    case CANCELADO = 'Cancelado';

    public function claseCss(): string
    {
        return match ($this) {
            self::BORRADOR => 'borrador',
            self::PENDIENTE_GERENCIA,
            self::RECHAZADO_GERENCIA,
            self::DEVUELTO_COMPRAS => 'pendiente',
            self::AUTORIZADO_GERENCIA => 'autorizado-gerencia',
            self::ENVIADO_COMPRAS => 'pendiente-compras',
            self::EN_PROCESO => 'autorizado-compras',
            self::RECHAZADO_COMPRAS => 'rechazado-compras',
            self::CANCELADO => 'cancelado',
            self::ATENDIDO => 'atendido',
        };
    }

}