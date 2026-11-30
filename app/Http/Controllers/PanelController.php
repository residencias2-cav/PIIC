<?php

namespace App\Http\Controllers;

use App\Enums\EstadoSolicitudPedido;
use App\Models\Compras\Pedido;
use App\Models\Compras\Autorizacion;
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
            EstadoSolicitudPedido::RECHAZADO->value,
        ];

        // Consulta base de pedidos
        $pedidosQuery = Pedido::query()
            ->with([
                'tipoPedido',
                'gerencia',
                'estado'
            ]);
        // PEDIDOS VISIBLES SEGÚN EL TIPO DE USUARIO
<<<<<<< HEAD
        if ($usuario->esCompras()) {

            // Compras consulta pedidos autorizados,
            // en atención y los que ya finalizaron.
            $pedidosQuery->whereIn('estado_solicitud', [
                EstadoSolicitudPedido::AUTORIZADO->value,
                EstadoSolicitudPedido::ENVIADO_COMPRAS->value,
                EstadoSolicitudPedido::EN_PROCESO->value,
                EstadoSolicitudPedido::ATENDIDO->value,
                EstadoSolicitudPedido::RECHAZADO->value,
            ]);

=======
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
                ]
            );
>>>>>>> 715c404f0e7cc78a591ed946f1f6efa37c2d6e67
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

        // TODOS LOS PEDIDOS VISIBLES
        $pedidos = (clone $pedidosQuery)
            ->latest('created_at')
            ->get();

<<<<<<< HEAD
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
=======
        $pedidosGenerales = $pedidos
            ->filter(
                fn (Pedido $pedido) =>
                    $pedido->tipoPedido?->nombre
                    === 'Pedido general'
            )
            ->values();
>>>>>>> 715c404f0e7cc78a591ed946f1f6efa37c2d6e67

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
                EstadoSolicitudPedido::AUTORIZADO->value
            )
            ->count();

        $pedidosEnProceso = (clone $pedidosQuery)
            ->where(
                'estado_solicitud',
                EstadoSolicitudPedido::EN_PROCESO->value
            )
            ->count();

        // AUTORIZACIONES PENDIENTES PARA GERENCIA
        $autorizaciones = collect();

        if ($usuario->esGerente()) {

            $autorizaciones = Autorizacion::query()
                ->with([
                    'pedido.tipoPedido',
                    'pedido.gerencia'
                ])
                ->where('proceso_autorizado', false)
                ->whereHas('pedido', function ($query) use ($usuario) {

                    $query->where(
                        'gerencia_id',
                        $usuario->gerencia_id
                    )->where(
                        'estado_solicitud',
                        EstadoSolicitudPedido::PENDIENTE_GERENCIA->value
                    );

                })
                ->latest('created_at')
                ->get();
        }

        // ACTIVIDAD RECIENTE
        $actividadReciente = (clone $pedidosQuery)
            ->latest('created_at')
            ->limit(5)
            ->get();

        return view('auth.panel', compact(
            'usuario',
            'pedidos',
<<<<<<< HEAD
            'pedidosActuales',
            'pedidosHistorial',
=======

            'pedidosGenerales',
            'pedidosInternos',
            'pedidosAlmacen',

>>>>>>> 715c404f0e7cc78a591ed946f1f6efa37c2d6e67
            'pedidosGeneral',
            'pedidosAlm',
            'pedidosInt',
            'totalPedidos',

            'pedidosPendientes',
            'pedidosAutorizados',
            'pedidosEnProceso',

            'autorizaciones',
            'actividadReciente',

            'puedeCrearPedidos',
            'puedeAutorizarPedidos',
            'puedeProcesarPedidos'
        ));
    }
}