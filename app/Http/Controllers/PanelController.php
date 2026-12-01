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

        // Permisos del usuario
        $puedeCrearPedidos = $usuario->esSupervisor();
        $puedeAutorizarPedidos = $usuario->esGerente();
        $puedeProcesarPedidos = $usuario->esCompras();

        // Estados que pertenecen al historial
        $estadosHistorial = [
            EstadoSolicitudPedido::ATENDIDO->value,
            EstadoSolicitudPedido::RECHAZADO_GERENCIA->value,
            EstadoSolicitudPedido::RECHAZADO_COMPRAS->value,
            'Rechazado por Gerencia',
            'Rechazado por Compras',
        ];

        // Consulta base
        $pedidosQuery = Pedido::query()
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
                'Rechazado por Compras',
            ]);
        }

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

        } else {

            // Los demás usuarios no tienen acceso a pedidos.
            $pedidosQuery->whereRaw('1 = 0');
        }

        /*
         * TODOS LOS PEDIDOS VISIBLES
         */
        $pedidos = (clone $pedidosQuery)
            ->latest('created_at')
            ->get();

        /*
         * PEDIDOS ACTUALES
         */
        $pedidosActuales = (clone $pedidosQuery)
            ->whereNotIn('estado_solicitud', $estadosHistorial)
            ->latest('created_at')
            ->get();

        /*
         * HISTORIAL DE PEDIDOS
         */
        $pedidosHistorial = (clone $pedidosQuery)
            ->whereIn('estado_solicitud', $estadosHistorial)
            ->latest('created_at')
            ->get();

        /*
         * SEPARACIÓN POR TIPO DE PEDIDO
         *
         * 1 = Pedido general
         * 2 = Pedido interno
         * 3 = Pedido almacén
         */
        $pedidosGenerales = $pedidos
            ->where('tipo_pedido_id', 1)
            ->values();

        $pedidosInternos = $pedidos
            ->where('tipo_pedido_id', 2)
            ->values();

        $pedidosAlmacen = $pedidos
            ->where('tipo_pedido_id', 3)
            ->values();

        /*
         * CONTADORES
         */
        $pedidosGeneral = $pedidosGenerales->count();
        $pedidosInt = $pedidosInternos->count();
        $pedidosAlm = $pedidosAlmacen->count();
        $totalPedidos = $pedidos->count();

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
            ->where('estado_solicitud', 'Autorizado')
            ->count();

        $pedidosEnProceso = (clone $pedidosQuery)
            ->where(
                'estado_solicitud',
                EstadoSolicitudPedido::EN_PROCESO->value
            )
            ->count();

        /*
         * AUTORIZACIONES PENDIENTES
         *
         * Se muestran únicamente las asignadas al usuario
         * que inició sesión, tanto para Gerencia como Compras.
         */
        $autorizaciones = collect();

        if ($usuario->esGerente() || $usuario->esCompras()) {

            $tipoAutorizacion = $usuario->esGerente()
                ? 'Gerencia'
                : 'Compras';

            $autorizaciones = Autorizacion::query()
                ->with([
                    'pedido.tipoPedido',
                    'pedido.gerencia',
                ])
                ->where('usuarios_id', $usuario->getKey())
                ->where('tipo_autorizacion', $tipoAutorizacion)
                ->where('resultado', 'Pendiente')
                ->where('proceso_autorizado', false)
                ->latest('created_at')
                ->get();
        }

        /*
         * ACTIVIDAD RECIENTE
         */
        $actividadReciente = (clone $pedidosQuery)
            ->latest('created_at')
            ->limit(5)
            ->get();

        return view('auth.panel', compact(
            'usuario',

            'pedidos',
            'pedidosActuales',
            'pedidosHistorial',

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

            'autorizaciones',
            'actividadReciente',

            'puedeCrearPedidos',
            'puedeAutorizarPedidos',
            'puedeProcesarPedidos'
        ));
    }
}