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

    case RECHAZADO_GERENCIA = 'Rechazado por Gerencia';

    case RECHAZADO_COMPRAS = 'Rechazado por Compras';

    public function claseCss(): string
    {
        return match ($this) {
            self::BORRADOR => 'borrador',
            self::PENDIENTE_GERENCIA,
            self::RECHAZADO_GERENCIA => 'pendiente',
            self::AUTORIZADO_GERENCIA => 'autorizado-gerencia',
            self::ENVIADO_COMPRAS => 'pendiente-compras',
            self::EN_PROCESO => 'autorizado-compras',
            self::RECHAZADO_COMPRAS => 'rechazado-compras',
            self::ATENDIDO => 'atendido',
        };
    }

}
