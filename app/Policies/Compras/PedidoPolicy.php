<?php

namespace App\Policies\Compras;

use App\Enums\EstadoSolicitudPedido;
use App\Models\Compras\Pedido;
use App\Models\Usuarios\Usuario;

class PedidoPolicy
{
    /**
     * Consultar pedidos.
     */
    public function viewAny(Usuario $usuario): bool
    {
        return $usuario->esAdmin()
            || $usuario->esSubDirector()
            || $usuario->esSupervisor()
            || $usuario->esGerente()
            || $usuario->esCompras()
            || $usuario->esAlmacen();
    }

    /**
     * Consultar un pedido específico.
     */
    public function view(Usuario $usuario, Pedido $pedido): bool
    {
        if ($usuario->esAdmin() || $usuario->esSubDirector()) {
            return true;
        }

        if ($usuario->esSupervisor()) {
            return (int) $pedido->created_by === (int) $usuario->id;
        }

        if ($usuario->esGerente()) {
            return (int) $pedido->gerencia_id === (int) $usuario->gerencia_id;
        }

        if ($usuario->esCompras()) {
            return $pedido->estado_solicitud === EstadoSolicitudPedido::ENVIADO_COMPRAS;
        }

        if ($usuario->esAlmacen()) {
            return $pedido->tipoPedido?->nombre === 'Almacén';
        }

        return false;
    }

    /**
     * Crear pedidos.
     */
    public function create(Usuario $usuario): bool
    {
        return $usuario->esSupervisor();
    }

    /**
     * Modificar pedidos.
     * Solo el supervisor propietario puede editar borradores
     * o pedidos rechazados por Gerencia.
     */
    public function update(Usuario $usuario, Pedido $pedido): bool
    {
        if (!$usuario->esSupervisor()) {
            return false;
        }

        if ((int) $pedido->created_by !== (int) $usuario->id) {
            return false;
        }

        return in_array($pedido->estado_solicitud, [
            EstadoSolicitudPedido::BORRADOR,
            EstadoSolicitudPedido::RECHAZADO_GERENCIA,
            EstadoSolicitudPedido::RECHAZADO,
        ], true);
    }

    /**
     * Eliminar pedidos.
     */
    public function delete(Usuario $usuario, Pedido $pedido): bool
    {
        if (!$usuario->esSupervisor()) {
            return false;
        }

        if ((int) $pedido->created_by !== (int) $usuario->id) {
            return false;
        }

        return in_array($pedido->estado_solicitud, [
            EstadoSolicitudPedido::BORRADOR,
            EstadoSolicitudPedido::RECHAZADO_GERENCIA,
            EstadoSolicitudPedido::RECHAZADO,
        ], true);
    }

    public function restore(Usuario $usuario, Pedido $pedido): bool
    {
        return false;
    }

    public function forceDelete(Usuario $usuario, Pedido $pedido): bool
    {
        return false;
    }

    /**
     * Enviar un pedido a Gerencia.
     */
    public function enviarAGerencia(Usuario $usuario, Pedido $pedido): bool
    {
        if (!$usuario->esSupervisor()) {
            return false;
        }

        if ((int) $pedido->created_by !== (int) $usuario->id) {
            return false;
        }

        return in_array($pedido->estado_solicitud, [
            EstadoSolicitudPedido::BORRADOR,
            EstadoSolicitudPedido::RECHAZADO_GERENCIA,
            EstadoSolicitudPedido::RECHAZADO,
        ], true);
    }

    /**
     * Autorizar un pedido desde Gerencia.
     */
    public function autorizar(Usuario $usuario, Pedido $pedido): bool
    {
        return $usuario->esGerente()
            && (int) $usuario->gerencia_id === (int) $pedido->gerencia_id
            && $pedido->estado_solicitud === EstadoSolicitudPedido::PENDIENTE_GERENCIA;
    }

    /**
     * Rechazar un pedido desde Gerencia.
     */
    public function rechazar(Usuario $usuario, Pedido $pedido): bool
    {
        return $this->autorizar($usuario, $pedido);
    }

    /**
     * Confirmación del supervisor después de la autorización
     * de Gerencia y envío a Compras.
     */
    public function enviarACompras(Usuario $usuario, Pedido $pedido): bool
    {
        return $usuario->esSupervisor()
            && (int) $pedido->created_by === (int) $usuario->id
            && $pedido->estado_solicitud === EstadoSolicitudPedido::AUTORIZADO;
    }

    public function confirmarSupervisor(Usuario $usuario, Pedido $pedido): bool
    {
        return $this->enviarACompras($usuario, $pedido);
    }

    /**
     * Procesar un pedido desde Compras.
     */
    public function procesar(Usuario $usuario, Pedido $pedido): bool
    {
        return $usuario->esCompras()
            && $pedido->estado_solicitud === EstadoSolicitudPedido::ENVIADO_COMPRAS;
    }

    /**
     * Autorizar desde Compras.
     */
    public function autorizarCompras(Usuario $usuario, Pedido $pedido): bool
    {
        return $this->procesar($usuario, $pedido);
    }

    /**
     * Rechazar desde Compras.
     */
    public function rechazarCompras(Usuario $usuario, Pedido $pedido): bool
    {
        return $this->procesar($usuario, $pedido);
    }

    /**
     * Actualizar el estado operativo desde Compras.
     */
    public function actualizarEstadoOperativo(
        Usuario $usuario,
        Pedido $pedido
    ): bool {
        return $this->procesar($usuario, $pedido);
    }

    /**
     * Actualizar pedidos desde Almacén.
     */
    public function actualizarAlmacen(
        Usuario $usuario,
        Pedido $pedido
    ): bool {
        return $usuario->esAlmacen()
            && $pedido->tipoPedido?->nombre === 'Almacén'
            && $pedido->estado_solicitud === EstadoSolicitudPedido::ENVIADO_COMPRAS;
    }
}