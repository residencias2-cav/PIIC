<?php

namespace App\Http\Controllers;

use App\Enums\EstadoSolicitudPedido;
use App\Models\Compras\Autorizacion;
use App\Models\Compras\Pedido;
use App\Models\Oficios\Oficios;
use App\Models\Usuarios\Usuario;
use App\Services\Compras\PedidoQueryService;
use App\Services\PedidoRetentionService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

/**
 * Panel de trabajo: resumen, actividad pendiente, pedidos recientes
 * (actuales e historial) por tipo y oficios del usuario.
 *
 * Los pedidos visibles son los mismos que en el listado de pedidos
 * (PedidoQueryService).
 */
class PanelController extends Controller
{
    /** Tipos de pedido: 1 = general, 2 = interno, 3 = almacén. */
    private const TIPOS_PEDIDO = [1, 2, 3];

    /** Registros por tabla del panel. */
    private const REGISTROS_POR_TABLA = 8;

    /**
     * Las tablas de pedidos actuales y de oficios muestran lo que tuvo
     * movimiento en estos días. No vencen lo pendiente de atender (actividad,
     * oficios en espera) ni el historial de pedidos (ya terminaron el proceso).
     */
    public const DIAS_RECIENTES = 7;

    private const RELACIONES = ['tipoPedido', 'gerencia', 'estado', 'autorizaciones', 'folioCompras', 'ultimoEventoResolucion',];

    /** Estados que se muestran en las tablas de historial. */
    private const ESTADOS_HISTORIAL = [
        EstadoSolicitudPedido::ATENDIDO->value,
        EstadoSolicitudPedido::RECHAZADO_COMPRAS->value,
    ];

    /** Estado de un oficio recibido que aún no se atiende. */
    private const OFICIO_EN_ESPERA = 'En espera';

    public function __construct(
        private readonly PedidoQueryService $consultas
    ) {
    }

    public function index()
    {
        app(PedidoRetentionService::class)->expireDrafts();

        /** @var Usuario $usuario */
        $usuario = Auth::user();
        $puedeVerPedidos = Gate::allows('viewAny', Pedido::class);
        $tiposVisibles = $puedeVerPedidos
            ? ($usuario->esAlmacen() ? [3] : self::TIPOS_PEDIDO)
            : [];

        $visibles = $puedeVerPedidos
            ? $this->consultas->consulta($usuario)
            : Pedido::query()->whereRaw('1 = 0');

        [$actuales, $historial] = $this->pedidosRecientes($visibles, $tiposVisibles);
        $conteos = (clone $visibles)
            ->toBase()
            ->selectRaw('tipo_pedido_id, count(*) as total')
            ->groupBy('tipo_pedido_id')
            ->pluck('total', 'tipo_pedido_id');

        $oficiosRecibidos = $this->oficiosRecibidos($usuario);

        return view('auth.panel', [
            'usuario' => $usuario,
            'puedeVerPedidos' => $puedeVerPedidos,
            'tiposPedidoVisibles' => $tiposVisibles,
            'puedeCrearPedidos' => $usuario->esSupervisor() || $usuario->esAdmin(),

            'pedidosGeneral' => (int) ($conteos[1] ?? 0),
            'pedidosInt' => (int) ($conteos[2] ?? 0),
            'pedidosAlm' => (int) ($conteos[3] ?? 0),
            'totalPedidos' => (int) $conteos->sum(),

            'pedidosActuales' => $actuales,
            'pedidosHistorial' => $historial,
            'actividad' => $this->actividadPendiente($usuario, $oficiosRecibidos),

            'oficiosRecibidos' => $oficiosRecibidos,
            'oficiosHistorial' => $this->oficiosHistorial($usuario),
            'oficiosEnviados' => Gate::allows('create', Oficios::class)
                ? $this->oficiosEnviados($usuario)
                : null,
        ]);
    }

    /**
     * Los últimos pedidos de cada tipo visible: [actuales, historial].
     *
     * @return array{0: Collection, 1: Collection}
     */
    private function pedidosRecientes(Builder $visibles, array $tipos): array
    {
        $actuales = collect();
        $historial = collect();

        foreach ($tipos as $tipo) {

            // Pedidos con movimiento reciente.
            $pedidosActuales = (clone $visibles)
                ->with(self::RELACIONES)
                ->where('tipo_pedido_id', $tipo)
                ->whereNotIn('estado_solicitud', self::ESTADOS_HISTORIAL)
                ->where('updated_at', '>=', now()->subDays(self::DIAS_RECIENTES))
                ->latest('updated_at')
                ->limit(self::REGISTROS_POR_TABLA)
                ->get();

            // Historial ordenado por fecha real de resolución.
            $pedidosHistorial = (clone $visibles)
                ->with(self::RELACIONES)
                ->where('tipo_pedido_id', $tipo)
                ->whereIn('estado_solicitud', self::ESTADOS_HISTORIAL)
                ->orderByDesc(
                    \App\Models\Compras\PedidoEvento::query()
                        ->select('created_at')
                        ->whereColumn('pedido_id', 'pedidos.id')
                        ->whereIn('estado_nuevo', self::ESTADOS_HISTORIAL)
                        ->latest('id')
                        ->limit(1)
                )
                ->latest('pedidos.id')
                ->limit(self::REGISTROS_POR_TABLA)
                ->get();

            $actuales = $actuales->concat($pedidosActuales);
            $historial = $historial->concat($pedidosHistorial);
        }

        return [$actuales, $historial];
    }

    /**
     * Grupos de la actividad pendiente de la pantalla de inicio. Con más de
     * un grupo, la tarjeta muestra una pestaña por grupo (la primera
     * seleccionada), para que ninguna lista larga oculte a las demás.
     *
     * - Supervisor: sus pedidos por corregir, enviar o confirmar.
     * - Gerente: los pedidos de su gerencia por autorizar.
     * - Gerente de Compras: además, los pedidos por recibir.
     * - Cualquier usuario: los oficios recibidos que siguen en espera.
     */
    private function actividadPendiente(Usuario $usuario, Collection $oficiosRecibidos): array
    {
        $grupos = [];

        if ($usuario->esSupervisor()) {
            $grupos[] = $this->grupo('Mis pedidos', pedidos: $this->pedidosPorAtender($usuario));
        }

        if ($usuario->esGerente()) {
            $gerencia = $this->autorizacionesPendientes($usuario, 'Gerencia');

            $grupos[] = $this->grupo(
                $usuario->esGerenteCompras() ? 'Por autorizar de tu gerencia' : 'Pedidos por autorizar',
                pedidos: $this->pedidosPorAutorizarSinAsignar($usuario, $gerencia['pedidos']),
                autorizaciones: $gerencia['registros'],
                vacio: $usuario->esGerenteCompras()
                    ? 'No hay pedidos de tu gerencia por autorizar.'
                    : 'No tienes actividad pendiente.'
            );
        }

        if ($usuario->esGerenteCompras()) {
            $grupos[] = $this->grupo(
                'Por recibir en Compras',
                autorizaciones: $this->autorizacionesPendientes($usuario, 'Compras')['registros'],
                vacio: 'No hay pedidos por recibir.'
            );
        }

        $oficiosEnEspera = $oficiosRecibidos
            ->filter(fn (Oficios $oficio) => $oficio->estado?->nombre_estado === self::OFICIO_EN_ESPERA)
            ->values();

        if ($oficiosEnEspera->isNotEmpty()) {
            $grupos[] = $this->grupo('Oficios recibidos', oficios: $oficiosEnEspera);
        }

        // Sin actividad de ningún tipo: la tarjeta vacía de siempre.
        return $grupos ?: [$this->grupo('Actividad pendiente')];
    }

    private function grupo(
        string $titulo,
        ?Collection $pedidos = null,
        ?Collection $autorizaciones = null,
        ?Collection $oficios = null,
        string $vacio = 'No tienes actividad pendiente.'
    ): array {
        return [
            'titulo' => $titulo,
            'pedidos' => $pedidos ?? collect(),
            'autorizaciones' => $autorizaciones ?? collect(),
            'oficios' => $oficios ?? collect(),
            'vacio' => $vacio,
        ];
    }

    /**
     * Supervisor: sus pedidos en borrador, rechazados, devueltos o
     * autorizados por confirmar.
     */
    private function pedidosPorAtender(Usuario $usuario): Collection
    {
        return Pedido::query()
            ->sinBorradoresVencidos()
            ->with(self::RELACIONES)
            ->creadosPor($usuario)
            ->whereIn('estado_solicitud', [
                EstadoSolicitudPedido::BORRADOR->value,
                EstadoSolicitudPedido::RECHAZADO_GERENCIA->value,
                EstadoSolicitudPedido::DEVUELTO_COMPRAS->value,
                EstadoSolicitudPedido::AUTORIZADO_GERENCIA->value,
            ])
            ->latest('updated_at')
            ->get();
    }

    /**
     * Gerente: pedidos de su gerencia por autorizar que no tienen una
     * autorización pendiente (los que sí la tienen se listan como
     * autorización).
     */
    private function pedidosPorAutorizarSinAsignar(Usuario $usuario, array $conAutorizacion): Collection
    {
        return Pedido::query()
            ->sinBorradoresVencidos()
            ->with(self::RELACIONES)
            ->tap(fn ($consulta) => $this->consultas->pendientesDeSuGerencia($consulta, $usuario))
            ->latest('updated_at')
            ->get()
            ->reject(fn (Pedido $pedido) => isset($conAutorizacion[$pedido->getKey()]))
            ->values();
    }

    /**
     * Autorizaciones pendientes del tipo indicado que el usuario puede
     * resolver: las de Gerencia asignadas a él, o todas las de Compras.
     *
     * 'pedidos' contiene los ids de los pedidos con una autorización
     * pendiente de ese tipo, aunque no esté asignada al usuario.
     *
     * @return array{registros: Collection, pedidos: array<int, true>}
     */
    private function autorizacionesPendientes(Usuario $usuario, string $tipo): array
    {
        $esGerencia = $tipo === 'Gerencia';

        $pendientes = Autorizacion::query()
            ->where('tipo_autorizacion', $tipo)
            ->where('resultado', 'Pendiente')
            ->where('proceso_autorizado', false)
            ->whereHas('pedido', fn ($query) => $query
                ->where('estado_solicitud', $esGerencia
                    ? EstadoSolicitudPedido::PENDIENTE_GERENCIA->value
                    : EstadoSolicitudPedido::ENVIADO_COMPRAS->value)
                ->when($esGerencia, fn ($q) => $q->where('gerencia_id', $usuario->gerencia_id)));

        $pedidos = [];

        foreach ((clone $pendientes)->pluck('pedidos_id') as $pedidoId) {
            $pedidos[(int) $pedidoId] = true;
        }

        return [
            'registros' => $pendientes
                ->when($esGerencia, fn ($q) => $q->where('usuarios_id', $usuario->getKey()))
                ->with(['pedido.tipoPedido', 'pedido.gerencia'])
                ->latest('created_at')
                ->get(),
            'pedidos' => $pedidos,
        ];
    }

    /**
     * Oficios enviados al usuario que siguen en espera (los más recientes).
     */
    private function oficiosRecibidos(Usuario $usuario): Collection
    {
        return $this->consultaOficiosRecibidos($usuario)
            ->whereHas('estado', fn ($q) => $q->where('nombre_estado', self::OFICIO_EN_ESPERA))
            ->get();
    }

    /**
     * Oficios enviados al usuario que ya cambiaron de estado (atendidos,
     * cancelados…).
     */
    private function oficiosHistorial(Usuario $usuario): Collection
    {
        return $this->consultaOficiosRecibidos($usuario)
            ->where(fn ($q) => $q
                ->whereDoesntHave('estado', fn ($e) => $e->where('nombre_estado', self::OFICIO_EN_ESPERA))
                ->orWhereNull('estado_id'))
            ->where('oficios.updated_at', '>=', now()->subDays(self::DIAS_RECIENTES))
            ->get();
    }

    private function consultaOficiosRecibidos(Usuario $usuario): Builder
    {
        return Oficios::query()
            ->whereHas('destinatarios', fn ($q) => $q->whereKey($usuario->getKey()))
            ->with(['tipoOficio', 'estado'])
            ->latest('fecha')
            ->latest('id')
            ->limit(self::REGISTROS_POR_TABLA);
    }

    /**
     * Oficios que elaboró el usuario (los más recientes).
     */
    private function oficiosEnviados(Usuario $usuario): Collection
    {
        return Oficios::query()
            ->where('created_by', $usuario->getKey())
            ->where('updated_at', '>=', now()->subDays(self::DIAS_RECIENTES))
            ->with(['tipoOficio', 'estado', 'destinatarios'])
            ->latest('fecha')
            ->latest('id')
            ->limit(self::REGISTROS_POR_TABLA)
            ->get();
    }
}
