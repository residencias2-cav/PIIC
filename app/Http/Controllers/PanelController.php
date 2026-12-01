<?php

namespace App\Http\Controllers;

use App\Enums\EstadoSolicitudPedido;
use App\Models\Compras\Pedido;
use App\Models\Usuarios\Usuario;
use Illuminate\Support\Facades\Auth;

class PanelController extends Controller
{
    public function index()
    {
        /** @var Usuario $usuario */
        $usuario = Auth::user();

        // Permisos para mostrar las opciones del panel
        $puedeCrearPedidos = $usuario->esSupervisor();
        $puedeAutorizarPedidos = $usuario->esGerente();
        $puedeProcesarPedidos = $usuario->esCompras();

        // Estados que pertenecen al historial
        $estadosHistorial = [
            EstadoSolicitudPedido::ATENDIDO->value,
            EstadoSolicitudPedido::RECHAZADO_COMPRAS->value,
        ];

        // Consulta base de pedidos
        $pedidosQuery = Pedido::query()
            ->with([
                'tipoPedido',
                'gerencia',
                'estado'
            ]);
        // PEDIDOS VISIBLES SEGÚN EL TIPO DE USUARIO
        if ($usuario->esCompras()) {

            // Compras consulta pedidos autorizados,
            // en atención y los que ya finalizaron.
            $pedidosQuery->whereIn('estado_solicitud', [
                EstadoSolicitudPedido::AUTORIZADO_GERENCIA->value,
                EstadoSolicitudPedido::ENVIADO_COMPRAS->value,
                EstadoSolicitudPedido::EN_PROCESO->value,
                EstadoSolicitudPedido::ATENDIDO->value,
                EstadoSolicitudPedido::RECHAZADO_COMPRAS->value,
            ]);
        }

        if (
            $usuario->esAdmin()
            || $usuario->esSubDirector()
        ) {
            /*
            * ADMIN y Subdirector tienen
            * consulta global.
            * No se agrega filtro adicional.
            */
        } elseif ($usuario->esCompras()) {
            $pedidosQuery->whereIn(
                'estado_solicitud',
                [
                    EstadoSolicitudPedido::ENVIADO_COMPRAS->value,
                    EstadoSolicitudPedido::EN_PROCESO->value,
                    EstadoSolicitudPedido::ATENDIDO->value,
                    EstadoSolicitudPedido::RECHAZADO_COMPRAS->value,
                ]
            );
        } elseif ($usuario->esGerente()) {

            $pedidosQuery->where(
                'gerencia_id',
                $usuario->gerencia_id
            );
        } elseif ($usuario->esSupervisor()) {

            $pedidosQuery->where(
                'created_by',
                $usuario->getKey()
            );
        } else {

            /*
            * Tipos de usuario cuyo acceso a Pedidos
            * todavía no está definido.
            */
            $pedidosQuery->whereRaw('1 = 0');
        }

        $pedidosPendientesAccionQuery = Pedido::query()
            ->with([
                'tipoPedido',
                'gerencia',
                'estado',
            ]);

        if ($usuario->esSupervisor()) {
            $pedidosPendientesAccionQuery
                ->where('created_by', $usuario->getKey())
                ->whereIn('estado_solicitud', [
                    EstadoSolicitudPedido::BORRADOR->value,
                    EstadoSolicitudPedido::RECHAZADO_GERENCIA->value,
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

        // TODOS LOS PEDIDOS VISIBLES
        $pedidos = (clone $pedidosQuery)
            ->latest('created_at')
            ->get();

        // PEDIDOS ACTUALES
        $pedidosActuales = (clone $pedidosQuery)
            ->whereNotIn('estado_solicitud', $estadosHistorial)
            ->latest('created_at')
            ->get();

        // HISTORIAL: ATENDIDOS Y RECHAZADOS
        $pedidosHistorial = (clone $pedidosQuery)
            ->whereIn('estado_solicitud', $estadosHistorial)
            ->latest('created_at')
            ->get();

        // CONTADORES POR TIPO DE PEDIDO
        $pedidosGeneral = (clone $pedidosQuery)
            ->where('tipo_pedido_id', 1)
            ->count();
        $pedidosGenerales = $pedidos
            ->filter(
                fn (Pedido $pedido) =>
                    $pedido->tipoPedido?->nombre
                    === 'Pedido general'
            )
            ->values();

        $pedidosInternos = $pedidos
            ->filter(
                fn (Pedido $pedido) =>
                    $pedido->tipoPedido?->nombre
                    === 'Pedido interno'
            )
            ->values();

        $pedidosAlmacen = $pedidos
            ->filter(
                fn (Pedido $pedido) =>
                    $pedido->tipoPedido?->nombre
                    === 'Pedido almacen'
            )
            ->values();

        $pedidosGeneral = $pedidosGenerales->count();

        $pedidosInt = $pedidosInternos->count();

        $pedidosAlm = $pedidosAlmacen->count();

        $totalPedidos = $pedidos->count();

        // CONTADORES POR ESTADO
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
            'pedidos',
            'pedidosActuales',
            'pedidosHistorial',
            'pedidosPendientesAccion',

            'pedidosGenerales',
            'pedidosInternos',
            'pedidosAlmacen',

            'pedidosGeneral',
            'pedidosAlm',
            'pedidosInt',
            'totalPedidos',

            'pedidosPendientes',
            'pedidosAutorizados',
            'pedidosEnProceso',

            'puedeCrearPedidos',
            'puedeAutorizarPedidos',
            'puedeProcesarPedidos'
        ));
    }
}