<?php

namespace App\Policies\Compras;

use App\Enums\EstadoSolicitudPedido;
use App\Models\Compras\Pedido;
use App\Models\Usuarios\Usuario;

class PedidoPolicy
{
    public function viewAny(Usuario $usuario): bool
    {
        return $usuario->esAdmin()
            || $usuario->esSubDirector()
            || $usuario->esSupervisor()
            || $usuario->esGerente()
            || $usuario->esCompras()
            || $usuario->esAlmacen();
    }

    public function view(Usuario $usuario, Pedido $pedido): bool
    {
        if ($usuario->esAdmin() || $usuario->esSubDirector()) {
            return true;
        }

        if ($usuario->esSupervisor()) {
            return (int) $pedido->created_by === (int) $usuario->id;
        }

        if ($usuario->esGerente()) {
            return (int) $pedido->gerencia_id === (int) $usuario->gerencia_id
                && $pedido->estado_solicitud
                    === EstadoSolicitudPedido::PENDIENTE_GERENCIA;
        }

        if ($usuario->esCompras()) {
            return in_array($pedido->estado_solicitud, [
                EstadoSolicitudPedido::ENVIADO_COMPRAS,
                EstadoSolicitudPedido::EN_PROCESO,
                EstadoSolicitudPedido::ATENDIDO,
                EstadoSolicitudPedido::RECHAZADO_COMPRAS,
            ], true);
        }

        return false;
    }

    public function create(Usuario $usuario): bool
    {
        return $usuario->esSupervisor();
    }

    public function update(Usuario $usuario, Pedido $pedido): bool
    {
        return $usuario->esSupervisor()
            && (int) $pedido->created_by === (int) $usuario->id
            && in_array($pedido->estado_solicitud, [
                EstadoSolicitudPedido::BORRADOR,
                EstadoSolicitudPedido::RECHAZADO_GERENCIA,
            ], true);
    }

    public function delete(Usuario $usuario, Pedido $pedido): bool
    {
        return $usuario->esSupervisor()
            && (int) $pedido->created_by === (int) $usuario->id
            && $pedido->estado_solicitud === EstadoSolicitudPedido::BORRADOR;
    }

    public function restore(Usuario $usuario, Pedido $pedido): bool
    {
        return false;
    }

    public function forceDelete(Usuario $usuario, Pedido $pedido): bool
    {
        return false;
    }

    public function enviarARevision(Usuario $usuario, Pedido $pedido): bool
    {
        return $usuario->esSupervisor()
            && (int) $pedido->created_by === (int) $usuario->id
            && in_array($pedido->estado_solicitud, [
                EstadoSolicitudPedido::BORRADOR,
                EstadoSolicitudPedido::RECHAZADO_GERENCIA,
            ], true);
    }

    public function autorizar(Usuario $usuario, Pedido $pedido): bool
    {
        return $usuario->esGerente()
            && (int) $usuario->gerencia_id === (int) $pedido->gerencia_id
            && $pedido->estado_solicitud === EstadoSolicitudPedido::PENDIENTE_GERENCIA;
    }

    public function rechazar(Usuario $usuario, Pedido $pedido): bool
    {
        return $this->autorizar($usuario, $pedido);
    }

    public function enviarACompras(Usuario $usuario, Pedido $pedido): bool
    {
        return $usuario->esSupervisor()
            && (int) $pedido->created_by === (int) $usuario->id
            && $pedido->estado_solicitud === EstadoSolicitudPedido::AUTORIZADO_GERENCIA;
    }

    public function autorizarCompras(Usuario $usuario, Pedido $pedido): bool
    {
        return $usuario->esCompras()
            && $pedido->estado_solicitud === EstadoSolicitudPedido::ENVIADO_COMPRAS;
    }

    public function rechazarCompras(Usuario $usuario, Pedido $pedido): bool
    {
        return $this->autorizarCompras($usuario, $pedido);
    }

    public function actualizarEstadoOperativo(Usuario $usuario, Pedido $pedido): bool
    {
        return $usuario->esCompras()
            && $pedido->estado_solicitud === EstadoSolicitudPedido::EN_PROCESO;
    }

    public function actualizarAlmacen(Usuario $usuario, Pedido $pedido): bool
    {
        return $usuario->esAlmacen()
            && $pedido->tipoPedido?->nombre === 'Pedido almacen'
            && $pedido->estado_solicitud === EstadoSolicitudPedido::EN_PROCESO;
    }
}
