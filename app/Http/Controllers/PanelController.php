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
        $esAdmin = $usuario->esAdmin();

        $puedeCrearPedidos = $usuario->esSupervisor() || $esAdmin;
        $puedeCrearOficios = $usuario->esSupervisor() || $esAdmin;

        $puedeAutorizarPedidos = $usuario->esGerente();
        $puedeProcesarPedidos = $usuario->esGerenteCompras();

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

        $estadosVisiblesCompras = [
            EstadoSolicitudPedido::ENVIADO_COMPRAS->value,
            EstadoSolicitudPedido::EN_PROCESO->value,
            EstadoSolicitudPedido::ATENDIDO->value,
            EstadoSolicitudPedido::RECHAZADO_COMPRAS->value,
        ];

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
        } elseif ($usuario->esGerente()) {

            $pedidosQuery->where(function ($query) use (
                $usuario,
                $estadosVisiblesCompras
            ) {
                $query->where('gerencia_id', $usuario->gerencia_id);

                if ($usuario->esGerenteCompras()) {
                    $query->orWhereIn(
                        'estado_solicitud',
                        $estadosVisiblesCompras
                    );
                }
            });

        } elseif ($usuario->esSupervisor()) {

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

            $pedidosQuery->whereRaw('1 = 0');
        }

        /*
         * PEDIDOS PENDIENTES DE ACCIÓN
         */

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

            $pedidosPendientesAccionQuery->where(function ($query) use (
                $usuario
            ) {
                $query->where(function ($gerenciaQuery) use ($usuario) {
                    $gerenciaQuery
                        ->where('gerencia_id', $usuario->gerencia_id)
                        ->where(
                            'estado_solicitud',
                            EstadoSolicitudPedido::PENDIENTE_GERENCIA->value
                        );
                });

                if ($usuario->esGerenteCompras()) {
                    $query->orWhere(
                        'estado_solicitud',
                        EstadoSolicitudPedido::ENVIADO_COMPRAS->value
                    );
                }
            });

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
        $tiposAutorizacion = [];

        if ($usuario->esGerente() || $usuario->esCompras()) {

            $tipoAutorizacion = $usuario->esGerente()
                ? 'Gerencia'
                : 'Compras';

            $estadoPendiente = $usuario->esGerente()
                ? EstadoSolicitudPedido::PENDIENTE_GERENCIA
                : EstadoSolicitudPedido::ENVIADO_COMPRAS;
        }
        if ($usuario->esGerente()) {
            $tiposAutorizacion[] = [
                'tipo' => 'Gerencia',
                'estado' => EstadoSolicitudPedido::PENDIENTE_GERENCIA,
                'gerencia_id' => $usuario->gerencia_id,
                'solo_asignadas_al_usuario' => true,
            ];
        }

        if ($usuario->esGerenteCompras()) {
            $tiposAutorizacion[] = [
                'tipo' => 'Compras',
                'estado' => EstadoSolicitudPedido::ENVIADO_COMPRAS,
                'gerencia_id' => null,
                'solo_asignadas_al_usuario' => false,
            ];
        }

        $idsConAutorizacionPendiente = collect();

        foreach ($tiposAutorizacion as $tipoAutorizacion) {
            $consultaAutorizacionesPendientes = Autorizacion::query()
                ->where('tipo_autorizacion', $tipoAutorizacion['tipo'])
                ->where('resultado', 'Pendiente')
                ->where('proceso_autorizado', false)
                ->whereHas('pedido', function ($query) use (
                    $tipoAutorizacion
                ) {
                    $query->where(
                        'estado_solicitud',
                        $tipoAutorizacion['estado']->value
                    );

                    if ($tipoAutorizacion['gerencia_id'] !== null) {
                        $query->where(
                            'gerencia_id',
                            $tipoAutorizacion['gerencia_id']
                        );
                    }
                });

            $consultaAutorizacionesDelUsuario = clone $consultaAutorizacionesPendientes;

            if ($tipoAutorizacion['solo_asignadas_al_usuario']) {
                $consultaAutorizacionesDelUsuario->where(
                    'usuarios_id',
                    $usuario->getKey()
                );
            }

            $autorizaciones = $autorizaciones->concat(
                $consultaAutorizacionesDelUsuario
                    ->with([
                        'pedido.tipoPedido',
                        'pedido.gerencia',
                    ])
                    ->latest('created_at')
                    ->get()
            );

            $idsConAutorizacionPendiente = $idsConAutorizacionPendiente
                ->merge(
                    $consultaAutorizacionesPendientes
                        ->pluck('pedidos_id')
                        ->map(fn ($id) => (int) $id)
                );
        }

        if ($idsConAutorizacionPendiente->isNotEmpty()) {
            $idsConAutorizacionPendiente = $idsConAutorizacionPendiente
                ->unique()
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
            'esAdmin',

            'puedeVerPedidos',
            'tiposPedidoVisibles',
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