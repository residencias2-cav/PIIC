<?php

namespace App\Policies\Compras;

use App\Enums\EstadoSolicitudPedido;
use App\Models\Compras\Pedido;
use App\Models\Usuarios\Usuario;

class PedidoPolicy
{
    /**
<<<<<<< HEAD
     * Determinar quién puede ingresar al listado.
     *
     * Los registros visibles se filtran después
     * desde el Controller.
     */
    public function viewAny(
        Usuario $usuario
    ): bool {
        return $usuario->esSupervisor()
=======
     * Consultar pedidos.
     */
    public function viewAny(Usuario $usuario): bool
    {
        return $usuario->esAdmin()
            || $usuario->esSubDirector()
            || $usuario->esSupervisor()
>>>>>>> 128721a46f4cae22c54fdeac9c0c3c40b1aacb47
            || $usuario->esGerente()
            || $usuario->esCompras()
            || $usuario->esAlmacen();
    }

    /**
<<<<<<< HEAD
     * Determinar quién puede consultar
     * un Pedido concreto.
     */
    public function view(
        Usuario $usuario,
        Pedido $pedido
    ): bool {
        /*
         * El Subdirector tiene acceso global
         * de consulta.
         */
        if ($usuario->esSubDirector()) {
            return true;
        }

        /*
         * El Supervisor consulta todos los
         * Pedidos creados por él.
         */
=======
     * Consultar un pedido específico.
     */
    public function view(Usuario $usuario, Pedido $pedido): bool
    {
        if ($usuario->esAdmin() || $usuario->esSubDirector()) {
            return true;
        }

>>>>>>> 128721a46f4cae22c54fdeac9c0c3c40b1aacb47
        if ($usuario->esSupervisor()) {
            return (int) $pedido->created_by === (int) $usuario->id;
        }

<<<<<<< HEAD
        /*
         * El Gerente consulta los Pedidos
         * de su propia gerencia.
         */
=======
>>>>>>> 128721a46f4cae22c54fdeac9c0c3c40b1aacb47
        if ($usuario->esGerente()) {
            return (int) $pedido->gerencia_id === (int) $usuario->gerencia_id;
        }

<<<<<<< HEAD
        /*
         * Compras consulta los Pedidos que ya
         * llegaron a su etapa del proceso.
         *
         * Los rechazados permanecen visibles
         * como parte del historial.
         */
        if ($usuario->esCompras()) {
            return in_array(
                $pedido->estado_solicitud,
                [
                    EstadoSolicitudPedido::ENVIADO_COMPRAS,
                    EstadoSolicitudPedido::EN_PROCESO,
                    EstadoSolicitudPedido::ATENDIDO,
                    EstadoSolicitudPedido::RECHAZADO_COMPRAS,
                ],
                true
            );
        }

        /*
         * Almacén consulta solamente solicitudes
         * correspondientes a Pedido almacen.
         */
        if ($usuario->esAlmacen()) {
            return $pedido->tipoPedido?->nombre
                === 'Pedido almacen';
=======
        if ($usuario->esCompras()) {
            return $pedido->estado_solicitud === EstadoSolicitudPedido::ENVIADO_COMPRAS;
        }

        if ($usuario->esAlmacen()) {
            return $pedido->tipoPedido?->nombre === 'Almacén';
>>>>>>> 128721a46f4cae22c54fdeac9c0c3c40b1aacb47
        }

        return false;
    }

    /**
<<<<<<< HEAD
     * Los Supervisores son quienes capturan Pedidos.
=======
     * Crear pedidos.
>>>>>>> 128721a46f4cae22c54fdeac9c0c3c40b1aacb47
     */
    public function create(
        Usuario $usuario
    ): bool {
        return $usuario->esSupervisor();
    }

    /**
<<<<<<< HEAD
     * El Supervisor puede modificar únicamente:
     *
     * 1. Pedidos creados por él.
     * 2. Pedidos en Borrador.
     * 3. Pedidos rechazados por Gerencia.
     */
    public function update(
        Usuario $usuario,
        Pedido $pedido
    ): bool {
        return $usuario->esSupervisor()
            && (int) $pedido->created_by
                === (int) $usuario->id
            && in_array(
                $pedido->estado_solicitud,
                [
                    EstadoSolicitudPedido::BORRADOR,
                    EstadoSolicitudPedido::RECHAZADO_GERENCIA,
                ],
                true
            );
    }

    /**
     * Solamente se permite eliminar un Pedido
     * propio que todavía sea un Borrador.
     *
     * Después de solicitar revisión, el Pedido
     * debe conservarse por trazabilidad.
     */
    public function delete(
        Usuario $usuario,
        Pedido $pedido
    ): bool {
        return $usuario->esSupervisor()
            && (int) $pedido->created_by
                === (int) $usuario->id
            && $pedido->estado_solicitud
                === EstadoSolicitudPedido::BORRADOR;
    }

    /**
     * La restauración queda reservada al ADMIN.
     *
     * Gate::before() autoriza al ADMIN antes
     * de evaluar este resultado.
     */
    public function restore(
        Usuario $usuario,
        Pedido $pedido
    ): bool {
=======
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
>>>>>>> 128721a46f4cae22c54fdeac9c0c3c40b1aacb47
        return false;
    }

    /**
<<<<<<< HEAD
     * La eliminación definitiva queda reservada
     * al ADMIN.
     *
     * Gate::before() autoriza al ADMIN antes
     * de evaluar este resultado.
     */
    public function forceDelete(
        Usuario $usuario,
        Pedido $pedido
    ): bool {
        return false;
    }

    /**
     * El Supervisor propietario solicita la
     * revisión gerencial.
     *
     * También permite reenviar un Pedido corregido
     * después de un rechazo de Gerencia.
     */
    public function enviarARevision(
        Usuario $usuario,
        Pedido $pedido
    ): bool {
        return $usuario->esSupervisor()
            && (int) $pedido->created_by
                === (int) $usuario->id
            && in_array(
                $pedido->estado_solicitud,
                [
                    EstadoSolicitudPedido::BORRADOR,
                    EstadoSolicitudPedido::RECHAZADO_GERENCIA,
                ],
                true
            );
    }

    /**
     * El Gerente puede autorizar únicamente
     * Pedidos pendientes de su propia gerencia.
     */
    public function autorizar(
        Usuario $usuario,
        Pedido $pedido
    ): bool {
=======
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
>>>>>>> 128721a46f4cae22c54fdeac9c0c3c40b1aacb47
        return $usuario->esGerente()
            && (int) $usuario->gerencia_id === (int) $pedido->gerencia_id
            && $pedido->estado_solicitud === EstadoSolicitudPedido::PENDIENTE_GERENCIA;
    }

    /**
<<<<<<< HEAD
     * El Gerente puede rechazar bajo las mismas
     * condiciones requeridas para autorizar.
     */
    public function rechazar(
        Usuario $usuario,
        Pedido $pedido
    ): bool {
        return $this->autorizar(
            $usuario,
            $pedido
        );
    }

    /**
     * Después de la autorización de Gerencia,
     * el Supervisor propietario confirma el Pedido
     * para habilitarlo a Compras.
=======
     * Rechazar un pedido desde Gerencia.
     */
    public function rechazar(Usuario $usuario, Pedido $pedido): bool
    {
        return $this->autorizar($usuario, $pedido);
    }

    /**
     * Confirmación del supervisor después de la autorización
     * de Gerencia y envío a Compras.
>>>>>>> 128721a46f4cae22c54fdeac9c0c3c40b1aacb47
     */
    public function enviarACompras(Usuario $usuario, Pedido $pedido): bool
    {
        return $usuario->esSupervisor()
<<<<<<< HEAD
            && (int) $pedido->created_by
                === (int) $usuario->id
            && $pedido->estado_solicitud
                === EstadoSolicitudPedido::AUTORIZADO_GERENCIA;
    }

    /**
     * Compras puede autorizar un Pedido que se
     * encuentre pendiente de su decisión.
     */
    public function autorizarCompras(
        Usuario $usuario,
        Pedido $pedido
    ): bool {
=======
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
>>>>>>> 128721a46f4cae22c54fdeac9c0c3c40b1aacb47
        return $usuario->esCompras()
            && $pedido->estado_solicitud === EstadoSolicitudPedido::ENVIADO_COMPRAS;
    }

    /**
<<<<<<< HEAD
     * Compras puede rechazar un Pedido que se
     * encuentre pendiente de su decisión.
     *
     * El rechazo no elimina el Pedido. El registro
     * permanece visible en el historial.
     */
    public function rechazarCompras(
        Usuario $usuario,
        Pedido $pedido
    ): bool {
        return $this->autorizarCompras(
            $usuario,
            $pedido
        );
    }

    /**
     * Compras puede actualizar el estado operativo
     * una vez que autorizó el Pedido y éste entró
     * formalmente en proceso.
     *
     * Esta capacidad modifica estado_id, no
     * estado_solicitud.
=======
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
>>>>>>> 128721a46f4cae22c54fdeac9c0c3c40b1aacb47
     */
    public function actualizarEstadoOperativo(
        Usuario $usuario,
        Pedido $pedido
    ): bool {
<<<<<<< HEAD
        return $usuario->esCompras()
            && $pedido->estado_solicitud
                === EstadoSolicitudPedido::EN_PROCESO;
    }

    /**
     * Almacén puede actualizar información operativa
     * solamente en Pedidos de tipo almacén que ya
     * fueron autorizados por Compras.
=======
        return $this->procesar($usuario, $pedido);
    }

    /**
     * Actualizar pedidos desde Almacén.
>>>>>>> 128721a46f4cae22c54fdeac9c0c3c40b1aacb47
     */
    public function actualizarAlmacen(
        Usuario $usuario,
        Pedido $pedido
    ): bool {
        return $usuario->esAlmacen()
<<<<<<< HEAD
            && $pedido->tipoPedido?->nombre
                === 'Pedido almacen'
            && $pedido->estado_solicitud
                === EstadoSolicitudPedido::EN_PROCESO;
=======
            && $pedido->tipoPedido?->nombre === 'Almacén'
            && $pedido->estado_solicitud === EstadoSolicitudPedido::ENVIADO_COMPRAS;
>>>>>>> 128721a46f4cae22c54fdeac9c0c3c40b1aacb47
    }
}