<?php

namespace Tests\Unit;

use App\Enums\EstadoSolicitudPedido;
use App\Models\Catalogos\Gerencia;
use App\Models\Catalogos\TipoUsuario;
use App\Models\Catalogos\Estado;
use App\Models\Catalogos\TipoPedido;
use App\Models\Compras\Pedido;
use App\Models\Usuarios\Usuario;
use App\Policies\Compras\PedidoPolicy;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PedidoPolicyTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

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
        $gerente->setRelation(
            'gerencia',
            new Gerencia(['code' => 'GTI'])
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

    public function test_only_the_gcomp_manager_can_process_purchase_orders(): void
    {
        $gerenteCompras = new Usuario(['gerencia_id' => 17]);
        $gerenteCompras->setRelation(
            'tipoUsuario',
            new TipoUsuario(['nombre' => 'Gerente'])
        );
        $gerenteCompras->setRelation(
            'gerencia',
            new Gerencia(['code' => 'GComp'])
        );

        $usuarioComprasPorTipo = new Usuario(['gerencia_id' => 17]);
        $usuarioComprasPorTipo->setRelation(
            'tipoUsuario',
            new TipoUsuario(['nombre' => 'Compras'])
        );
        $usuarioComprasPorTipo->setRelation(
            'gerencia',
            new Gerencia(['code' => 'GComp'])
        );

        $pedidoEnviado = new Pedido([
            'gerencia_id' => 18,
            'estado_solicitud' => EstadoSolicitudPedido::ENVIADO_COMPRAS,
        ]);
        $pedidoEnProceso = new Pedido([
            'gerencia_id' => 18,
            'estado_solicitud' => EstadoSolicitudPedido::EN_PROCESO,
        ]);

        $policy = new PedidoPolicy();

        $this->assertTrue($gerenteCompras->esGerenteCompras());
        $this->assertTrue($policy->viewAny($gerenteCompras));
        $this->assertTrue($policy->view($gerenteCompras, $pedidoEnviado));
        $this->assertTrue($policy->procesar($gerenteCompras, $pedidoEnviado));
        $this->assertTrue($policy->actualizarEstadoOperativo(
            $gerenteCompras,
            $pedidoEnProceso
        ));

        $this->assertFalse($usuarioComprasPorTipo->esGerenteCompras());
        $this->assertFalse($policy->viewAny($usuarioComprasPorTipo));
        $this->assertFalse($policy->procesar(
            $usuarioComprasPorTipo,
            $pedidoEnviado
        ));
    }

    public function test_warehouse_can_view_only_alm_orders_in_process(): void
    {
        $almacen = new Usuario();
        $almacen->setRelation(
            'tipoUsuario',
            new TipoUsuario(['nombre' => 'Almacén'])
        );

        $pedidoAlmacenEnProceso = new Pedido([
            'tipo_pedido_id' => 3,
            'estado_solicitud' => EstadoSolicitudPedido::EN_PROCESO,
        ]);
        $pedidoAlmacenEnProceso->setRelation(
            'tipoPedido',
            new TipoPedido(['nombre' => 'Pedido almacen'])
        );

        $pedidoGeneralEnProceso = new Pedido([
            'tipo_pedido_id' => 1,
            'estado_solicitud' => EstadoSolicitudPedido::EN_PROCESO,
        ]);
        $pedidoGeneralEnProceso->setRelation(
            'tipoPedido',
            new TipoPedido(['nombre' => 'Pedido general'])
        );

        $pedidoAlmacenAtendido = new Pedido([
            'tipo_pedido_id' => 3,
            'estado_solicitud' => EstadoSolicitudPedido::ATENDIDO,
        ]);
        $pedidoAlmacenAtendido->setRelation(
            'tipoPedido',
            new TipoPedido(['nombre' => 'Pedido almacen'])
        );

        $policy = new PedidoPolicy();

        $this->assertTrue($almacen->esAlmacen());
        $this->assertTrue($policy->viewAny($almacen));
        $this->assertTrue($policy->view($almacen, $pedidoAlmacenEnProceso));
        $this->assertFalse($policy->view($almacen, $pedidoGeneralEnProceso));
        $this->assertFalse($policy->view($almacen, $pedidoAlmacenAtendido));
    }

    public function test_admin_can_view_all_orders_but_not_another_users_drafts(): void
    {
        $admin = new Usuario();
        $admin->forceFill(['id' => 1]);
        $admin->setRelation(
            'tipoUsuario',
            new TipoUsuario(['nombre' => 'ADMIN'])
        );

        $pedidoDeOtroUsuario = new Pedido([
            'created_by' => 2,
            'estado_solicitud' => EstadoSolicitudPedido::PENDIENTE_GERENCIA,
        ]);
        $borradorDeOtroUsuario = new Pedido();
        $borradorDeOtroUsuario->setRawAttributes([
            'created_by' => 2,
            'estado_solicitud' => EstadoSolicitudPedido::BORRADOR->value,
            'borrador_expira_at' => '2026-12-04 10:00:00',
        ], true);

        $policy = new PedidoPolicy();

        $this->assertTrue($policy->view($admin, $pedidoDeOtroUsuario));
        $this->assertFalse($policy->view($admin, $borradorDeOtroUsuario));
    }

    public function test_only_the_creator_can_view_a_draft_and_expired_drafts_are_hidden(): void
    {
        Carbon::setTestNow('2026-12-03 10:00:00');
        $supervisor = new Usuario();
        $supervisor->forceFill(['id' => 7]);
        $supervisor->setRelation(
            'tipoUsuario',
            new TipoUsuario(['nombre' => 'Supervisor'])
        );

        $borradorPropio = new Pedido();
        $borradorPropio->setRawAttributes([
            'created_by' => 7,
            'estado_solicitud' => EstadoSolicitudPedido::BORRADOR->value,
            'borrador_expira_at' => '2026-12-04 10:00:00',
        ], true);
        $borradorAjeno = new Pedido();
        $borradorAjeno->setRawAttributes([
            'created_by' => 8,
            'estado_solicitud' => EstadoSolicitudPedido::BORRADOR->value,
            'borrador_expira_at' => '2026-12-04 10:00:00',
        ], true);
        $borradorVencido = new Pedido();
        $borradorVencido->setRawAttributes([
            'created_by' => 7,
            'estado_solicitud' => EstadoSolicitudPedido::BORRADOR->value,
            'borrador_expira_at' => '2026-12-03 09:59:59',
        ], true);

        $policy = new PedidoPolicy();

        $this->assertTrue($policy->view($supervisor, $borradorPropio));
        $this->assertFalse($policy->view($supervisor, $borradorAjeno));
        $this->assertFalse($policy->view($supervisor, $borradorVencido));
        $this->assertFalse($policy->update($supervisor, $borradorVencido));
    }

    public function test_manager_can_restore_and_permanently_delete_only_trashed_orders_from_their_management(): void
    {
        $gerente = new Usuario(['gerencia_id' => 17]);
        $gerente->setRelation(
            'tipoUsuario',
            new TipoUsuario(['nombre' => 'Gerente'])
        );
        $pedidoDeSuGerencia = new Pedido();
        $pedidoDeSuGerencia->setRawAttributes([
            'gerencia_id' => 17,
            'deleted_at' => '2026-12-03 10:00:00',
        ], true);
        $pedidoDeOtraGerencia = new Pedido();
        $pedidoDeOtraGerencia->setRawAttributes([
            'gerencia_id' => 18,
            'deleted_at' => '2026-12-03 10:00:00',
        ], true);

        $policy = new PedidoPolicy();

        $this->assertTrue($policy->viewTrashedAny($gerente));
        $this->assertTrue($policy->viewTrashed($gerente, $pedidoDeSuGerencia));
        $this->assertTrue($policy->restore($gerente, $pedidoDeSuGerencia));
        $this->assertTrue($policy->forceDelete($gerente, $pedidoDeSuGerencia));
        $this->assertFalse($policy->viewTrashed($gerente, $pedidoDeOtraGerencia));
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
