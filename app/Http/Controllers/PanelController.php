<?php

namespace App\Http\Controllers;

use App\Enums\EstadoSolicitudPedido;
use App\Models\Compras\Pedido;
use App\Models\Compras\Autorizacion;
use App\Models\Usuarios\Usuario;
use App\Services\PedidoRetentionService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class PanelController extends Controller
{
    public function index()
    {
        app(PedidoRetentionService::class)->expireDrafts();

        /** @var Usuario $usuario */
        $usuario = Auth::user();
        $puedeVerPedidos = Gate::allows('viewAny', Pedido::class);
        $tiposPedidoVisibles = $puedeVerPedidos
            ? ($usuario->esAlmacen() ? [3] : [1, 2, 3])
            : [];

        // Permisos del usuario
        $puedeCrearPedidos = $usuario->esSupervisor();
        $puedeAutorizarPedidos = $usuario->esGerente();
        $puedeProcesarPedidos = $usuario->esCompras();

        // Estados que pertenecen al historial
        $estadosHistorial = [
            EstadoSolicitudPedido::ATENDIDO->value,
            EstadoSolicitudPedido::RECHAZADO_COMPRAS->value,
        ];

        // Consulta base
        $pedidosQuery = Pedido::query()
            ->sinBorradoresVencidos()
            ->where(function ($query) use ($usuario) {
                $query
                    ->where(
                        'estado_solicitud',
                        '!=',
                        EstadoSolicitudPedido::BORRADOR->value
                    )
                    ->orWhere('created_by', $usuario->getKey());
            })
            ->with([
                'tipoPedido',
                'gerencia',
                'estado',
            ]);

        /*
         * PEDIDOS VISIBLES SEGÚN EL TIPO DE USUARIO
         */

        if ($usuario->esAdmin() || $usuario->esSubDirector()) {

            // Administrador y Subdirector: consulta global.

        } elseif ($usuario->esCompras()) {

            // Compras: pedidos enviados para su procesamiento
            // y pedidos que ya están en proceso o finalizaron.
            $pedidosQuery->whereIn('estado_solicitud', [
                EstadoSolicitudPedido::ENVIADO_COMPRAS->value,
                EstadoSolicitudPedido::EN_PROCESO->value,
                EstadoSolicitudPedido::ATENDIDO->value,
                EstadoSolicitudPedido::RECHAZADO_COMPRAS->value,
            ]);

        } elseif ($usuario->esGerente()) {

            // Gerente: pedidos correspondientes a su gerencia.
            $pedidosQuery->where(
                'gerencia_id',
                $usuario->gerencia_id
            );

        } elseif ($usuario->esSupervisor()) {

            // Supervisor: solamente sus propios pedidos.
            $pedidosQuery->where(
                'created_by',
                $usuario->getKey()
            );

        } elseif ($usuario->esAlmacen()) {

            // Almacén: solamente pedidos ALM que están en proceso.
            $pedidosQuery
                ->where('tipo_pedido_id', 3)
                ->where(
                    'estado_solicitud',
                    EstadoSolicitudPedido::EN_PROCESO->value
                );

        } else {

            // Los demás usuarios no tienen acceso a pedidos.
            $pedidosQuery->whereRaw('1 = 0');
        }

        $pedidosPendientesAccionQuery = Pedido::query()
            ->sinBorradoresVencidos()
            ->with([
                'tipoPedido',
                'gerencia',
                'estado',
                'autorizaciones',
            ]);

        if ($usuario->esSupervisor()) {
            $pedidosPendientesAccionQuery
                ->where('created_by', $usuario->getKey())
                ->whereIn('estado_solicitud', [
                    EstadoSolicitudPedido::BORRADOR->value,
                    EstadoSolicitudPedido::RECHAZADO_GERENCIA->value,
                    EstadoSolicitudPedido::DEVUELTO_COMPRAS->value,
                    EstadoSolicitudPedido::AUTORIZADO_GERENCIA->value,
                ]);
        } elseif ($usuario->esGerente()) {
            $pedidosPendientesAccionQuery
                ->where('gerencia_id', $usuario->gerencia_id)
                ->where(
                    'estado_solicitud',
                    EstadoSolicitudPedido::PENDIENTE_GERENCIA->value
                );
        } elseif ($usuario->esCompras()) {
            $pedidosPendientesAccionQuery->where(
                'estado_solicitud',
                EstadoSolicitudPedido::ENVIADO_COMPRAS->value
            );
        } else {
            $pedidosPendientesAccionQuery->whereRaw('1 = 0');
        }

        $pedidosPendientesAccion = $pedidosPendientesAccionQuery
            ->latest('created_at')
            ->get();

        $autorizaciones = collect();

        if ($usuario->esGerente() || $usuario->esCompras()) {
            $tipoAutorizacion = $usuario->esGerente()
                ? 'Gerencia'
                : 'Compras';
            $estadoPendiente = $usuario->esGerente()
                ? EstadoSolicitudPedido::PENDIENTE_GERENCIA
                : EstadoSolicitudPedido::ENVIADO_COMPRAS;

            $consultaAutorizacionesPendientes = Autorizacion::query()
                ->where('tipo_autorizacion', $tipoAutorizacion)
                ->where('resultado', 'Pendiente')
                ->where('proceso_autorizado', false)
                ->whereHas('pedido', function ($query) use ($estadoPendiente) {
                    $query->where(
                        'estado_solicitud',
                        $estadoPendiente->value
                    );
                });

            $autorizaciones = (clone $consultaAutorizacionesPendientes)
                ->with([
                    'pedido.tipoPedido',
                    'pedido.gerencia',
                ])
                ->where('usuarios_id', $usuario->getKey())
                ->latest('created_at')
                ->get();

            $idsConAutorizacionPendiente = $consultaAutorizacionesPendientes
                ->pluck('pedidos_id')
                ->map(fn ($id) => (int) $id)
                ->flip();

            $pedidosPendientesAccion = $pedidosPendientesAccion
                ->reject(
                    fn (Pedido $pedido) =>
                        isset($idsConAutorizacionPendiente[$pedido->getKey()])
                )
                ->values();
        }

        /*
         * PEDIDOS ACTUALES
         */
        $pedidosActuales = collect();
        $pedidosHistorial = collect();
        $relacionesPedidoPanel = [
            'tipoPedido',
            'gerencia',
            'estado',
            'autorizaciones',
        ];

        foreach ([1, 2, 3] as $tipoPedidoId) {
            $pedidosActuales = $pedidosActuales->concat(
                (clone $pedidosQuery)
                    ->with($relacionesPedidoPanel)
                    ->where('tipo_pedido_id', $tipoPedidoId)
                    ->whereNotIn('estado_solicitud', $estadosHistorial)
                    ->latest('created_at')
                    ->limit(8)
                    ->get()
            );

            $pedidosHistorial = $pedidosHistorial->concat(
                (clone $pedidosQuery)
                    ->with($relacionesPedidoPanel)
                    ->where('tipo_pedido_id', $tipoPedidoId)
                    ->whereIn('estado_solicitud', $estadosHistorial)
                    ->latest('created_at')
                    ->limit(8)
                    ->get()
            );
        }

        /*
         * CONTADORES
         */
        $pedidosGeneral = (clone $pedidosQuery)
            ->where('tipo_pedido_id', 1)
            ->count();
        $pedidosInt = (clone $pedidosQuery)
            ->where('tipo_pedido_id', 2)
            ->count();
        $pedidosAlm = (clone $pedidosQuery)
            ->where('tipo_pedido_id', 3)
            ->count();
        $totalPedidos = (clone $pedidosQuery)->count();

        /*
         * CONTADORES POR ESTADO
         */
        $pedidosPendientes = (clone $pedidosQuery)
            ->where(
                'estado_solicitud',
                EstadoSolicitudPedido::PENDIENTE_GERENCIA->value
            )
            ->count();

        $pedidosAutorizados = (clone $pedidosQuery)
            ->where(
                'estado_solicitud',
                EstadoSolicitudPedido::AUTORIZADO_GERENCIA->value
            )
            ->count();

        $pedidosEnProceso = (clone $pedidosQuery)
            ->where(
                'estado_solicitud',
                EstadoSolicitudPedido::EN_PROCESO->value
            )
            ->count();

        return view('auth.panel', compact(
            'usuario',

            'pedidosActuales',
            'pedidosHistorial',
            'pedidosPendientesAccion',

            'pedidosGeneral',
            'pedidosAlm',
            'pedidosInt',
            'totalPedidos',

            'pedidosPendientes',
            'pedidosAutorizados',
            'pedidosEnProceso',
            'autorizaciones',

            'puedeVerPedidos',
            'tiposPedidoVisibles',
            'puedeCrearPedidos',
            'puedeAutorizarPedidos',
            'puedeProcesarPedidos'
        ));
    }
}