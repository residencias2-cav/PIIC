<?php

namespace App\Services;

use App\Enums\EstadoSolicitudPedido;
use App\Models\Compras\Pedido;
use Illuminate\Database\Eloquent\Builder;

class PedidoRetentionService
{
    public function expireDrafts(): int
    {
        return Pedido::query()
            ->where(
                'estado_solicitud',
                EstadoSolicitudPedido::BORRADOR->value
            )
            ->where(function (Builder $query) {
                $query
                    ->where(function (Builder $query) {
                        $query
                            ->whereNotNull('borrador_expira_at')
                            ->where('borrador_expira_at', '<=', now());
                    })
                    ->orWhere(function (Builder $query) {
                        $query
                            ->whereNull('borrador_expira_at')
                            ->where(
                                'created_at',
                                '<=',
                                now()->subDays(Pedido::BORRADOR_DURACION_DIAS)
                            );
                    });
            })
            ->delete();
    }
}
