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
        $esAdmin = $usuario->esAdmin();

        $puedeCrearPedidos = $usuario->esSupervisor() || $esAdmin;
        $puedeCrearOficios = $usuario->esSupervisor() || $esAdmin;

        $puedeAutorizarPedidos = $usuario->esGerente();
        $puedeProcesarPedidos = $usuario->esCompras();

        // Estados que pertenecen al historial
        $estadosHistorial = [
            EstadoSolicitudPedido::ATENDIDO->value,
            EstadoSolicitudPedido::RECHAZADO_COMPRAS->value,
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

            $pedidosQuery->whereIn('estado_solicitud', [
                EstadoSolicitudPedido::ENVIADO_COMPRAS->value,
                EstadoSolicitudPedido::EN_PROCESO->value,
                EstadoSolicitudPedido::ATENDIDO->value,
                EstadoSolicitudPedido::RECHAZADO_COMPRAS->value,
            ]);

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

            $pedidosQuery->whereRaw('1 = 0');
        }

        /*
         * PEDIDOS PENDIENTES DE ACCIÓN
         */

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

        /*
         * AUTORIZACIONES
         */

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

        /*
         * DATOS QUE SE ENVÍAN A LAS VISTAS
         */

        $datosPanel = compact(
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
            'autorizaciones',
            'esAdmin',
            'puedeCrearPedidos',
            'puedeCrearOficios',
            'puedeAutorizarPedidos',
            'puedeProcesarPedidos'
        );

        /*
         * SELECCIÓN DEL PANEL SEGÚN EL USUARIO
         */

        if ($esAdmin) {
            return view('auth.paneladmin', $datosPanel);
        }

        return view('auth.panel', $datosPanel);
    }
}