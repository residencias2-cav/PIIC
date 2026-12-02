<?php

namespace Tests\Unit;

use App\Enums\EstadoSolicitudPedido;
use App\Models\Catalogos\TipoUsuario;
use App\Models\Catalogos\Estado;
use App\Models\Compras\Pedido;
use App\Models\Usuarios\Usuario;
use App\Policies\Compras\PedidoPolicy;
use PHPUnit\Framework\TestCase;

class PedidoPolicyTest extends TestCase
{
    public function test_supervisor_can_edit_and_resubmit_orders_returned_by_compras(): void
    {
        $supervisor = new Usuario();
        $supervisor->forceFill(['id' => 7]);
        $supervisor->setRelation(
            'tipoUsuario',
            new TipoUsuario(['nombre' => 'Supervisor'])
        );

        $pedidoDevuelto = new Pedido([
            'created_by' => 7,
            'estado_solicitud' => EstadoSolicitudPedido::DEVUELTO_COMPRAS,
        ]);
        $pedidoDeOtroSupervisor = new Pedido([
            'created_by' => 8,
            'estado_solicitud' => EstadoSolicitudPedido::DEVUELTO_COMPRAS,
        ]);

        $policy = new PedidoPolicy();

        $this->assertTrue($policy->update($supervisor, $pedidoDevuelto));
        $this->assertTrue($policy->enviarAGerencia($supervisor, $pedidoDevuelto));
        $this->assertFalse($policy->update($supervisor, $pedidoDeOtroSupervisor));
        $this->assertFalse($policy->enviarAGerencia($supervisor, $pedidoDeOtroSupervisor));
    }

    public function test_only_owner_can_confirm_surtido_during_solicitant_review(): void
    {
        $supervisor = new Usuario();
        $supervisor->forceFill(['id' => 7]);
        $supervisor->setRelation(
            'tipoUsuario',
            new TipoUsuario(['nombre' => 'Supervisor'])
        );

        $pedidoEnRevision = new Pedido([
            'created_by' => 7,
            'estado_solicitud' => EstadoSolicitudPedido::EN_PROCESO,
        ]);
        $pedidoEnRevision->setRelation(
            'estado',
            new Estado(['nombre_estado' => 'Revisión Solicitante'])
        );

        $pedidoEnOtraEtapa = new Pedido([
            'created_by' => 7,
            'estado_solicitud' => EstadoSolicitudPedido::EN_PROCESO,
        ]);
        $pedidoEnOtraEtapa->setRelation(
            'estado',
            new Estado(['nombre_estado' => 'Cotizando'])
        );

        $policy = new PedidoPolicy();

        $this->assertTrue($policy->confirmarSurtido($supervisor, $pedidoEnRevision));
        $this->assertFalse($policy->confirmarSurtido($supervisor, $pedidoEnOtraEtapa));
    }

    public function test_manager_can_view_only_pending_orders_from_their_management(): void
    {
        $gerente = new Usuario([
            'gerencia_id' => 17,
        ]);
        $gerente->setRelation(
            'tipoUsuario',
            new TipoUsuario(['nombre' => 'Gerente'])
        );

        $pedidoPendienteDeSuGerencia = new Pedido([
            'gerencia_id' => 17,
            'estado_solicitud' =>
                EstadoSolicitudPedido::PENDIENTE_GERENCIA,
        ]);
        $pedidoAutorizadoDeSuGerencia = new Pedido([
            'gerencia_id' => 17,
            'estado_solicitud' =>
                EstadoSolicitudPedido::AUTORIZADO_GERENCIA,
        ]);
        $pedidoPendienteDeOtraGerencia = new Pedido([
            'gerencia_id' => 18,
            'estado_solicitud' =>
                EstadoSolicitudPedido::PENDIENTE_GERENCIA,
        ]);

        $policy = new PedidoPolicy();

        $this->assertTrue($policy->view($gerente, $pedidoPendienteDeSuGerencia));
        $this->assertFalse($policy->view($gerente, $pedidoAutorizadoDeSuGerencia));
        $this->assertFalse($policy->view($gerente, $pedidoPendienteDeOtraGerencia));
    }

    public function test_supervisor_can_send_only_gerencia_approved_orders_to_compras(): void
    {
        $supervisor = new Usuario();
        $supervisor->forceFill(['id' => 7]);
        $supervisor->setRelation(
            'tipoUsuario',
            new TipoUsuario(['nombre' => 'Supervisor'])
        );

        $pedidoAutorizado = new Pedido([
            'created_by' => 7,
            'estado_solicitud' =>
                EstadoSolicitudPedido::AUTORIZADO_GERENCIA,
        ]);
        $pedidoPendiente = new Pedido([
            'created_by' => 7,
            'estado_solicitud' =>
                EstadoSolicitudPedido::PENDIENTE_GERENCIA,
        ]);
        $pedidoDeOtroSupervisor = new Pedido([
            'created_by' => 8,
            'estado_solicitud' =>
                EstadoSolicitudPedido::AUTORIZADO_GERENCIA,
        ]);

        $policy = new PedidoPolicy();

        $this->assertTrue($policy->enviarACompras($supervisor, $pedidoAutorizado));
        $this->assertFalse($policy->enviarACompras($supervisor, $pedidoPendiente));
        $this->assertFalse($policy->enviarACompras($supervisor, $pedidoDeOtroSupervisor));
    }
}
