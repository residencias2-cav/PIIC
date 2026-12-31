<?php

namespace App\Policies\Compras;

use App\Enums\EstadoSolicitudPedido;
use App\Models\Compras\Pedido;
use App\Models\Usuarios\Usuario;

class PedidoPolicy
{
    /**
     * Determinar quién puede consultar el listado.
     */
    public function viewAny(Usuario $usuario): bool
    {
        return $usuario->esAdmin()
            || $usuario->esSubDirector()
            || $usuario->esSupervisor()
            || $usuario->esGerente()
            || $this->esAlmacen($usuario);
    }

    /**
     * Consultar un pedido específico.
     */
    public function view(Usuario $usuario, Pedido $pedido): bool
    {
        if ($pedido->trashed() || $pedido->borradorVencido()) {
            return false;
        }

        if (
            $this->estadoEs($pedido, EstadoSolicitudPedido::BORRADOR)
            && (int) $pedido->created_by !== (int) $usuario->id
        ) {
            return false;
        }

        if ($usuario->esAdmin() || $usuario->esSubDirector()) {
            return true;
        }

        if (
            $usuario->esGerenteCompras()
            && in_array(
                $pedido->getAttributes()['estado_solicitud'] ?? null,
                [
                    EstadoSolicitudPedido::ENVIADO_COMPRAS->value,
                    EstadoSolicitudPedido::EN_PROCESO->value,
                    EstadoSolicitudPedido::ATENDIDO->value,
                    EstadoSolicitudPedido::RECHAZADO_COMPRAS->value,
                ],
                true
            )
        ) {
            return true;
        }

        if ($usuario->esSupervisor()) {
            return (int) $pedido->created_by === (int) $usuario->id;
        }

        if ($usuario->esGerente()) {
            return (int) $pedido->gerencia_id === (int) $usuario->gerencia_id
                && $this->estadoEs(
                    $pedido,
                    EstadoSolicitudPedido::PENDIENTE_GERENCIA
                );
        }

        if ($this->esAlmacen($usuario)) {
            return $pedido->tipoPedido?->nombre === 'Pedido almacen'
                && $this->estadoEs(
                    $pedido,
                    EstadoSolicitudPedido::EN_PROCESO
                );
        }

        return false;
    }

    /**
     * Reporte PDF: solo de pedidos que Compras ya recibió (tienen folio de
     * Compras) y que el usuario puede consultar.
     */
    public function descargarReporte(Usuario $usuario, Pedido $pedido): bool
    {
        return $pedido->folioCompras !== null
            && $this->view($usuario, $pedido);
    }

    /**
     * Reporte en PDF "del ___ al ___" por tipo de pedido: solo gerentes.
     */
    public function generarReporteRango(Usuario $usuario): bool
    {
        return $usuario->esGerente();
    }

    /**
     * Solamente los Supervisores pueden crear pedidos.
     */
    public function create(Usuario $usuario): bool
    {
        return $usuario->esSupervisor();
    }
    /**
     * Editar pedidos propios en Borrador
     * o rechazados por Gerencia.
     */
    public function update(Usuario $usuario, Pedido $pedido): bool
    {
        return ! $pedido->trashed()
            && ! $pedido->borradorVencido()
            && $usuario->esSupervisor()
            && (int) $pedido->created_by === (int) $usuario->id
            && (
                $this->estadoEs($pedido, EstadoSolicitudPedido::BORRADOR)
                || $this->estadoEs($pedido, EstadoSolicitudPedido::RECHAZADO_GERENCIA)
                || $this->estadoEs($pedido, EstadoSolicitudPedido::DEVUELTO_COMPRAS)
            );
    }

    /**
     * Eliminar únicamente pedidos propios en Borrador.
     */
    public function delete(Usuario $usuario, Pedido $pedido): bool
    {
        return ! $pedido->trashed()
            && ! $pedido->borradorVencido()
            && $usuario->esSupervisor()
            && (int) $pedido->created_by === (int) $usuario->id
            && $this->estadoEs(
                $pedido,
                EstadoSolicitudPedido::BORRADOR
            );
    }

    public function viewTrashedAny(Usuario $usuario): bool
    {
        return $usuario->esAdmin() || $usuario->esGerente();
    }

    public function viewTrashed(Usuario $usuario, Pedido $pedido): bool
    {
        return $pedido->trashed()
            && $this->puedeAdministrarPapelera($usuario, $pedido);
    }

    public function restore(Usuario $usuario, Pedido $pedido): bool
    {
        return $pedido->trashed()
            && $this->puedeAdministrarPapelera($usuario, $pedido);
    }

    public function forceDelete(Usuario $usuario, Pedido $pedido): bool
    {
        return $pedido->trashed()
            && $this->puedeAdministrarPapelera($usuario, $pedido);
    }

    /**
     * Enviar un pedido a Gerencia.
     *
     * Permite reenviar pedidos rechazados por Gerencia
     * después de que el Supervisor los corrija.
     */
    public function enviarAGerencia(
        Usuario $usuario,
        Pedido $pedido
    ): bool {
        return ! $pedido->trashed()
            && ! $pedido->borradorVencido()
            && $usuario->esSupervisor()
            && (int) $pedido->created_by === (int) $usuario->id
            && (
                $this->estadoEs($pedido, EstadoSolicitudPedido::BORRADOR)
                || $this->estadoEs($pedido, EstadoSolicitudPedido::RECHAZADO_GERENCIA)
                || $this->estadoEs($pedido, EstadoSolicitudPedido::DEVUELTO_COMPRAS)
            );
    }

    /**
     * Compatibilidad con el nombre anterior de la acción.
     */
    public function enviarARevision(
        Usuario $usuario,
        Pedido $pedido
    ): bool {
        return $this->enviarAGerencia($usuario, $pedido);
    }

    /**
     * Gerencia puede autorizar pedidos de su propia gerencia
     * que estén pendientes de autorización.
     */
    public function autorizar(
        Usuario $usuario,
        Pedido $pedido
    ): bool {
        return $usuario->esGerente()
            && (int) $usuario->gerencia_id === (int) $pedido->gerencia_id
            && $this->estadoEs(
                $pedido,
                EstadoSolicitudPedido::PENDIENTE_GERENCIA
            );
    }

    /**
     * Gerencia puede rechazar bajo las mismas condiciones
     * que se requieren para autorizar.
     */
    public function rechazar(
        Usuario $usuario,
        Pedido $pedido
    ): bool {
        return $this->autorizar($usuario, $pedido);
    }

    /**
     * El Supervisor confirma el pedido autorizado
     * para enviarlo a Compras.
     */
    public function confirmarSupervisor(
        Usuario $usuario,
        Pedido $pedido
    ): bool {
        return $this->enviarACompras($usuario, $pedido);
    }

    /**
     * Enviar a Compras después de la autorización gerencial.
     */
    public function enviarACompras(
        Usuario $usuario,
        Pedido $pedido
    ): bool {
        return $usuario->esSupervisor()
            && (int) $pedido->created_by === (int) $usuario->id
            && $this->estadoEs(
                $pedido,
                EstadoSolicitudPedido::AUTORIZADO_GERENCIA
            );
    }

    /**
     * Compras puede procesar pedidos enviados a su etapa.
     */
    public function procesar(
        Usuario $usuario,
        Pedido $pedido
    ): bool {
        return $usuario->esGerenteCompras()
            && $this->estadoEs(
                $pedido,
                EstadoSolicitudPedido::ENVIADO_COMPRAS
            );
    }

    /**
     * Autorizar un pedido desde Compras.
     */
    public function autorizarCompras(
        Usuario $usuario,
        Pedido $pedido
    ): bool {
        return $this->procesar($usuario, $pedido);
    }

    /**
     * Rechazar un pedido desde Compras.
     */
    public function rechazarCompras(
        Usuario $usuario,
        Pedido $pedido
    ): bool {
        return $this->procesar($usuario, $pedido);
    }

    /**
     * Compras puede actualizar el estado operativo
     * cuando el pedido ya está en proceso.
     */
    public function actualizarEstadoOperativo(
        Usuario $usuario,
        Pedido $pedido
    ): bool {
        return $usuario->esGerenteCompras()
            && $this->estadoEs(
                $pedido,
                EstadoSolicitudPedido::EN_PROCESO
            );
    }

    /**
     * El Gerente de Compras puede actualizar los montos
     * de pedidos recibidos o atendidos.
     */
    public function actualizarMontos(
        Usuario $usuario,
        Pedido $pedido
    ): bool {
        return ! $pedido->trashed()
            && $usuario->esGerenteCompras()
            && (
                $this->estadoEs($pedido, EstadoSolicitudPedido::EN_PROCESO)
                || $this->estadoEs($pedido, EstadoSolicitudPedido::ATENDIDO)
            );
    }

    public function confirmarSurtido(
        Usuario $usuario,
        Pedido $pedido
    ): bool {
        return $usuario->esSupervisor()
            && (int) $pedido->created_by === (int) $usuario->id
            && $this->estadoEs($pedido, EstadoSolicitudPedido::EN_PROCESO)
            && $pedido->estado?->nombre_estado === 'Revisión Solicitante';
    }

    /**
     * Almacén puede actualizar pedidos de tipo almacén
     * que ya se encuentran en proceso.
     */
    public function actualizarAlmacen(
        Usuario $usuario,
        Pedido $pedido
    ): bool {
        return $this->esAlmacen($usuario)
            && $pedido->tipoPedido?->nombre === 'Pedido almacen'
            && $this->estadoEs(
                $pedido,
                EstadoSolicitudPedido::EN_PROCESO
            );
    }

    /**
     * Comparar el estado directamente con su valor almacenado.
     *
     * Se utiliza getRawOriginal para evitar que los registros
     * antiguos con estados que ya no existen en el enum
     * provoquen un ValueError.
     */
    private function estadoEs(
        Pedido $pedido,
        EstadoSolicitudPedido $estado
    ): bool {
        return ($pedido->getAttributes()['estado_solicitud'] ?? null)
            === $estado->value;
    }

    private function puedeAdministrarPapelera(
        Usuario $usuario,
        Pedido $pedido
    ): bool {
        return $usuario->esAdmin()
            || (
                $usuario->esGerente()
                && (int) $usuario->gerencia_id === (int) $pedido->gerencia_id
            );
    }

    private function esAlmacen(Usuario $usuario): bool
    {
        return $usuario->esAlmacen();
    }
}
