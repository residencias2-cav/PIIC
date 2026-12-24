<?php

namespace App\Services\Compras;

use App\Enums\EstadoSolicitudPedido;
use App\Models\Compras\Pedido;
use App\Models\Usuarios\Usuario;
use Illuminate\Database\Eloquent\Builder;

/**
 * Construye la consulta Eloquent de pedidos visible
 * para un usuario dado, aplicando los filtros de perfil correctos.
 *
 * No ejecuta efectos secundarios (no llama a expireDrafts).
 * El controlador debe invocar PedidoRetentionService::expireDrafts()
 * antes de llamar a este servicio cuando sea necesario.
 */
class PedidoQueryService
{
    /**
     * Retorna un Builder con los filtros de visibilidad
     * correspondientes al perfil del usuario.
     *
     * Perfiles soportados:
     * - Admin / SubDirector: todos los pedidos no vencidos.
     * - Supervisor: solo sus propios pedidos (created_by).
     * - Gerente: los de su gerencia pendientes de su autorización (los
     *   únicos que puede abrir, ver PedidoPolicy::view).
     * - Gerente de Compras (GComp): lo anterior + los pedidos de la etapa
     *   de Compras de todas las gerencias.
     * - Almacén: tipo_pedido_id = 3 en estado EN_PROCESO.
     *
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException  Si el perfil no tiene acceso.
     */
    public function consulta(Usuario $usuario): Builder
    {
        $consulta = Pedido::query()
            ->sinBorradoresVencidos()
            ->where(function ($query) use ($usuario) {
                $query
                    ->where(
                        'estado_solicitud',
                        '!=',
                        EstadoSolicitudPedido::BORRADOR->value
                    )
                    ->orWhere('created_by', $usuario->getKey());
            });

        if ($usuario->esAdmin() || $usuario->esSubDirector()) {
            return $consulta;
        }

        if ($usuario->esSupervisor()) {
            return $consulta->creadosPor($usuario);
        }

        if ($usuario->esGerente()) {
            return $consulta->where(function ($query) use ($usuario) {
                $this->pendientesDeSuGerencia($query, $usuario);

                if ($usuario->esGerenteCompras()) {
                    $query->orWhereIn('estado_solicitud', self::ESTADOS_COMPRAS);
                }
            });
        }

        if ($usuario->esAlmacen()) {
            return $consulta
                ->where('tipo_pedido_id', 3)
                ->where(
                    'estado_solicitud',
                    EstadoSolicitudPedido::EN_PROCESO->value
                );
        }

        abort(403, 'No tienes permiso para consultar pedidos.');
    }

    /**
     * Pedidos de la etapa de Compras (los que el Gerente de Compras ve de
     * todas las gerencias).
     */
    public const ESTADOS_COMPRAS = [
        EstadoSolicitudPedido::ENVIADO_COMPRAS->value,
        EstadoSolicitudPedido::EN_PROCESO->value,
        EstadoSolicitudPedido::ATENDIDO->value,
        EstadoSolicitudPedido::RECHAZADO_COMPRAS->value,
    ];

    /**
     * Gerente: pedidos de su gerencia que esperan su autorización.
     */
    public function pendientesDeSuGerencia(Builder $query, Usuario $usuario): Builder
    {
        return $query
            ->where('gerencia_id', $usuario->gerencia_id)
            ->where('estado_solicitud', EstadoSolicitudPedido::PENDIENTE_GERENCIA->value);
    }
}
