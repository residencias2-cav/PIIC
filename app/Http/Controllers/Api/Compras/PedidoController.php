<?php
namespace App\Http\Controllers\Api\Compras;

use App\Enums\EstadoSolicitudPedido;
use App\Http\Controllers\Controller;
use App\Http\Requests\Compras\{
    ActualizarSeguimientoPedidoRequest,
    StorePedidoRequest,
    UpdatePedidoRequest
};
use App\Models\Catalogos\{
    Empresa,
    Estado,
    Gerencia,
    Proyecto,
    TipoCompra,
    TipoPedido,
    TipoServicio,
    Ubicacion,
    Unidad
};
use App\Models\Compras\Pedido;
use App\Models\Proveedores\Proveedor;
use App\Models\Usuarios\Usuario;
use App\Services\Compras\{
    PedidoAutorizacionService,
    PedidoFolioService,
    PedidoQueryService,
    PedidoRegistroService,
    PedidoSeguimientoService,
    PedidoTrackingService
};
use App\Services\PedidoRetentionService;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Pedidos: vistas, alta y edición, y las transiciones del flujo de
 * autorización (Supervisor → Gerencia → Compras → seguimiento).
 *
 * La lógica de negocio está en los servicios de App\Services\Compras:
 * - PedidoRegistroService:      alta y edición con partidas.
 * - PedidoAutorizacionService:  envíos, decisiones y avisos del flujo.
 * - PedidoSeguimientoService:   seguimiento de Compras y surtido.
 * - PedidoQueryService:         pedidos visibles según el perfil.
 *
 * Aquí queda lo propio de HTTP: permisos, datos de las vistas y respuestas.
 */
class PedidoController extends Controller
{
    public function __construct(
        private readonly PedidoAutorizacionService $autorizaciones,
        private readonly PedidoTrackingService $tracking
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Consultas y vistas
    |--------------------------------------------------------------------------
    */

    /**
     * Listado de pedidos en JSON.
     */
    public function index(): JsonResponse
    {
        Gate::authorize('viewAny', Pedido::class);

        app(PedidoRetentionService::class)->expireDrafts();

        $pedidos = app(PedidoQueryService::class)
            ->consulta(Auth::user())
            ->buscar(request('buscar'))
            ->with(Pedido::RELACIONES_RESUMEN)
            ->latest('created_at')
            ->paginate(10)
            ->withQueryString();

        return response()->json([
            'status' => true,
            'data' => $pedidos,
        ], 200);
    }

    /**
     * Vista principal de pedidos, con filtro por tipo.
     *
     * Entrega todos los pedidos visibles: la búsqueda (general o por
     * columna) y la paginación se hacen en el navegador, al instante
     * (public/js/buscador-tabla.js). "buscar" solo precarga el buscador.
     */
    public function vistaIndex(Request $request)
    {
        Gate::authorize('viewAny', Pedido::class);

        $filtros = $request->validate([
            'tipo'   => ['nullable', 'integer', 'exists:tipo_pedidos,id'],
            'buscar' => ['nullable', 'string', 'max:100'],
        ]);
        $tipoPedidoId = isset($filtros['tipo']) ? (int) $filtros['tipo'] : null;

        app(PedidoRetentionService::class)->expireDrafts();

        $pedidos = app(PedidoQueryService::class)
            ->consulta(Auth::user())
            ->when($tipoPedidoId !== null, fn ($consulta) => $consulta->where('tipo_pedido_id', $tipoPedidoId))
            ->with([
                'folioCompras',
                'tipoPedido',
                'gerencia',
                'empresa',
                'proyecto',
                'estado',
                'creador.trabajador',
                // Las acciones de cada fila revisan sus autorizaciones.
                'autorizaciones',
            ])
            ->latest('created_at')
            ->get();

        $tipoPedido = $tipoPedidoId !== null
            ? TipoPedido::findOrFail($tipoPedidoId)
            : null;

        return view(
            'Compras.Pedido.index',
            compact('pedidos', 'tipoPedido', 'tipoPedidoId')
        );
    }

    public function vistaCreate()
    {
        return $this->mostrarFormularioCreate(false);
    }

    public function vistaCreateTabular()
    {
        return $this->mostrarFormularioCreate(true);
    }

    public function vistaEdit(Pedido $pedido)
    {
        return $this->mostrarFormularioEdit($pedido, false);
    }

    public function vistaEditTabular(Pedido $pedido)
    {
        return $this->mostrarFormularioEdit($pedido, true);
    }

    public function vistaShow(Pedido $pedido)
    {
        Gate::authorize('view', $pedido);

        $pedido->load([
            'tipoPedido',
            'gerencia',
            'empresa',
            'proyecto',
            'ubicacion',
            'tipoCompra',
            'proveedor',
            'estado',
            'folioCompras',
            'creador.trabajador',
            'pedidosInternos.tipoServicio',
            'detallesPedido.unidad',
            'detallesPedido.eventos.usuario.trabajador',
            'eventos.usuario.trabajador',
            'eventos.detallePedido',
        ]);

        $estadosSeguimiento = Estado::whereIn('nombre_estado', Pedido::ESTADOS_SEGUIMIENTO)
            ->orderBy('nombre_estado')
            ->get();

        return view(
            'Compras.Pedido.show',
            compact('pedido', 'estadosSeguimiento')
        );
    }

    /**
     * Catálogos del formulario en JSON.
     */
    public function create(): JsonResponse
    {
        Gate::authorize('create', Pedido::class);

        $catalogos = $this->catalogosFormulario();

        return response()->json([
            'status' => true,
            'data' => [
                'tipos_pedido' => $catalogos['tiposPedido'],
                'gerencia' => Gerencia::findOrFail(Auth::user()->gerencia_id),
                'empresas' => $catalogos['empresas'],
                'proyectos' => $catalogos['proyectos'],
                'ubicaciones' => $catalogos['ubicaciones'],
                'tipos_compra' => $catalogos['tiposCompra'],
                'proveedores' => $catalogos['proveedores'],
                'estados' => Estado::orderBy('nombre_estado')->get(),
                'unidades' => $catalogos['unidades'],
                'tipos_servicio' => $catalogos['tiposServicio'],
            ],
        ], 200);
    }

    /**
     * Pedido en JSON.
     */
    public function show(Pedido $pedido): JsonResponse
    {
        Gate::authorize('view', $pedido);

        return response()->json([
            'status' => true,
            'data' => $pedido->load(Pedido::RELACIONES_RESUMEN),
        ], 200);
    }

    /**
     * Pedido para edición en JSON.
     */
    public function edit(Pedido $pedido): JsonResponse
    {
        Gate::authorize('update', $pedido);

        return response()->json([
            'status' => true,
            'data' => $pedido->load(Pedido::RELACIONES_RESUMEN),
        ], 200);
    }

    /*
    |--------------------------------------------------------------------------
    | Alta, edición y eliminación
    |--------------------------------------------------------------------------
    */

    public function store(StorePedidoRequest $request, PedidoRegistroService $registro)
    {
        Gate::authorize('create', Pedido::class);

        $enviarAGerencia = $request->boolean('enviar_a_gerencia');

        $pedido = $registro->crear(Auth::user(), $request->validated(), $enviarAGerencia);

        $correoEnviado = $enviarAGerencia
            ? $this->autorizaciones->notificarResponsable($pedido, 'Gerencia')
            : null;

        return $this->responder(
            $request,
            $enviarAGerencia
                ? "Pedido registrado y enviado a Gerencia. Folio asignado: {$pedido->folio}."
                : "Pedido guardado como borrador. Folio asignado: {$pedido->folio}.",
            redirect()->route($enviarAGerencia ? 'panel' : 'pedido.index'),
            fn () => $pedido->load(Pedido::RELACIONES_RESUMEN),
            $correoEnviado,
            codigo: 201
        );
    }

    public function update(
        UpdatePedidoRequest $request,
        Pedido $pedido,
        PedidoRegistroService $registro
    ) {
        Gate::authorize('update', $pedido);

        $enviarAGerencia = $request->boolean('enviar_a_gerencia');

        if ($enviarAGerencia) {
            Gate::authorize('enviarARevision', $pedido);
        }

        $registro->actualizar(
            $pedido,
            Auth::user(),
            $request->validated(),
            $request->partidas(),
            $enviarAGerencia
        );

        $correoEnviado = $enviarAGerencia
            ? $this->autorizaciones->notificarResponsable($pedido, 'Gerencia')
            : null;

        return $this->responder(
            $request,
            $enviarAGerencia
                ? 'El pedido actualizado quedó pendiente de revisión gerencial.'
                : 'Pedido actualizado correctamente.',
            redirect()->route('pedido.index'),
            fn () => $pedido->fresh(),
            $correoEnviado
        );
    }

    public function destroy(Request $request, Pedido $pedido)
    {
        Gate::authorize('delete', $pedido);

        $pedido->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'message' => 'Pedido eliminado correctamente.',
            ], 200);
        }

        return redirect()
            ->route('pedido.index')
            ->with('success', 'Pedido eliminado correctamente.');
    }

    /*
    |--------------------------------------------------------------------------
    | Flujo de autorización
    |--------------------------------------------------------------------------
    */

    /**
     * El Supervisor envía el pedido a autorización de Gerencia.
     */
    public function enviarAGerencia(Request $request, Pedido $pedido): JsonResponse|RedirectResponse
    {
        $this->conPedidoBloqueado(
            $pedido,
            'enviarAGerencia',
            fn (Pedido $bloqueado) => $this->autorizaciones->enviarAGerencia($bloqueado)
        );

        return $this->respuestaTransicion(
            $request,
            $pedido,
            'El pedido quedó pendiente de revisión gerencial.',
            $this->autorizaciones->notificarResponsable($pedido, 'Gerencia')
        );
    }

    /**
     * Alias para conservar compatibilidad con rutas anteriores.
     */
    public function enviarARevision(Request $request, Pedido $pedido): JsonResponse|RedirectResponse
    {
        return $this->enviarAGerencia($request, $pedido);
    }

    /**
     * El Supervisor confirma un pedido autorizado y lo envía a Compras.
     */
    public function confirmarPedido(Request $request, Pedido $pedido): JsonResponse|RedirectResponse
    {
        $this->conPedidoBloqueado(
            $pedido,
            'confirmarSupervisor',
            fn (Pedido $bloqueado) => $this->autorizaciones->enviarACompras($bloqueado)
        );

        return $this->respuestaTransicion(
            $request,
            $pedido,
            'El pedido fue confirmado y enviado a Compras.',
            $this->autorizaciones->notificarResponsable($pedido, 'Compras')
        );
    }

    /**
     * Alias para conservar compatibilidad con rutas anteriores.
     */
    public function enviarACompras(Request $request, Pedido $pedido): JsonResponse|RedirectResponse
    {
        return $this->confirmarPedido($request, $pedido);
    }

    public function autorizar(Request $request, Pedido $pedido): JsonResponse|RedirectResponse
    {
        return $this->decidir(
            $request,
            $pedido,
            'autorizar',
            'Gerencia',
            'Autorizado',
            EstadoSolicitudPedido::AUTORIZADO_GERENCIA,
            'El pedido fue autorizado por Gerencia.'
        );
    }

    /**
     * Gerencia rechaza; el Supervisor puede corregirlo y reenviarlo.
     */
    public function rechazar(Request $request, Pedido $pedido): JsonResponse|RedirectResponse
    {
        return $this->decidir(
            $request,
            $pedido,
            'rechazar',
            'Gerencia',
            'Rechazado',
            EstadoSolicitudPedido::RECHAZADO_GERENCIA,
            'El pedido fue rechazado por Gerencia y quedó disponible para corrección.',
            $this->observacionesObligatorias($request)
        );
    }

    /**
     * Compras registra la recepción del pedido.
     */
    public function autorizarCompras(Request $request, Pedido $pedido): JsonResponse|RedirectResponse
    {
        $this->conPedidoBloqueado(
            $pedido,
            'autorizarCompras',
            fn (Pedido $bloqueado) => $this->autorizaciones->recibirEnCompras($bloqueado)
        );

        return $this->respuestaTransicion(
            $request,
            $pedido,
            'Compras registró la recepción del pedido.',
            $this->notificarSupervisor($pedido)
        );
    }

    /**
     * Compras rechaza el pedido definitivamente.
     */
    public function rechazarCompras(Request $request, Pedido $pedido): JsonResponse|RedirectResponse
    {
        return $this->decidir(
            $request,
            $pedido,
            'rechazarCompras',
            'Compras',
            'Rechazado',
            EstadoSolicitudPedido::RECHAZADO_COMPRAS,
            'El pedido fue rechazado definitivamente por Compras.',
            $this->observacionesObligatorias($request)
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Seguimiento de Compras y surtido
    |--------------------------------------------------------------------------
    */

    public function actualizarSeguimiento(
        ActualizarSeguimientoPedidoRequest $request,
        Pedido $pedido,
        PedidoSeguimientoService $seguimiento
    ): JsonResponse|RedirectResponse {
        $datos = $request->validated();

        $seguimiento->actualizar(
            $pedido,
            Auth::user(),
            $request->estadoOperativo(),
            $datos['detalles'] ?? [],
            $datos['observaciones'] ?? null
        );

        return $this->responder(
            $request,
            'El seguimiento del pedido fue actualizado.',
            redirect()->route('pedido.show', $pedido),
            fn () => $pedido->fresh(['estado', 'detallesPedido']),
            $this->notificarSupervisor($pedido)
        );
    }

    public function confirmarSurtido(
        Request $request,
        Pedido $pedido,
        PedidoSeguimientoService $seguimiento
    ): JsonResponse|RedirectResponse {
        $observaciones = $request->validate([
            'observaciones' => ['nullable', 'string', 'max:1000'],
        ])['observaciones'] ?? null;

        $seguimiento->confirmarSurtido($pedido, Auth::user(), $observaciones);

        return $this->responder(
            $request,
            'El surtido fue confirmado y el pedido quedó atendido.',
            redirect()->route('pedido.show', $pedido),
            fn () => $pedido->fresh(['estado', 'detallesPedido']),
            informarCorreo: false
        );
    }

    /**
     * Actualizar exclusivamente los montos financieros.
     */
    public function actualizarMontos(
        Request $request,
        Pedido $pedido,
        PedidoSeguimientoService $seguimiento
    ): JsonResponse|RedirectResponse {

        Gate::authorize('actualizarMontos', $pedido);

        $datos = $request->validate([
            'monto' => ['nullable', 'integer', 'min:0'],
            'monto_credito' => ['nullable', 'integer', 'min:0'],
        ]);

        $seguimiento->actualizarMontos(
            $pedido,
            Auth::user(),
            $datos
        );

        return $this->responder(
            $request,
            'Los montos del pedido fueron actualizados correctamente.',
            redirect()->route('pedido.show', $pedido),
            fn () => $pedido->fresh(),
            informarCorreo: false
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Apoyo
    |--------------------------------------------------------------------------
    */

    private function mostrarFormularioCreate(bool $tabular)
    {
        Gate::authorize('create', Pedido::class);

        /** @var Usuario $usuario */
        $usuario = Auth::user();
        $catalogos = $this->catalogosFormulario();

        // Estimación por tipo: el folio definitivo se asigna al guardar.
        $foliosEstimados = $catalogos['tiposPedido']
            ->mapWithKeys(fn (TipoPedido $tipo) => [
                $tipo->id => app(PedidoFolioService::class)->generar($usuario, (int) $tipo->id),
            ])
            ->all();

        $resumenFoliosEstimados = $catalogos['tiposPedido']
            ->map(fn (TipoPedido $tipo) => $tipo->nombre . ': ' . $foliosEstimados[$tipo->id])
            ->implode(' · ');

        return view(
            $tabular ? 'Compras.Pedido.create-tabular' : 'Compras.Pedido.create',
            array_merge($catalogos, [
                'foliosEstimados' => $foliosEstimados,
                'resumenFoliosEstimados' => $resumenFoliosEstimados,
                'gerencia' => Gerencia::whereKey($usuario->gerencia_id)->firstOrFail(),
            ])
        );
    }

    private function mostrarFormularioEdit(Pedido $pedido, bool $tabular)
    {
        Gate::authorize('update', $pedido);

        $pedido->load([
            ...Pedido::RELACIONES_RESUMEN,
            'autorizaciones.usuario.trabajador',
            'eventos.usuario.trabajador',
        ]);

        return view(
            $tabular ? 'Compras.Pedido.edit-tabular' : 'Compras.Pedido.edit',
            array_merge($this->catalogosFormulario(), [
                'pedido' => $pedido,
                'gerencia' => $pedido->gerencia,
            ])
        );
    }

    /**
     * Catálogos que usan los formularios de alta y edición.
     */
    private function catalogosFormulario(): array
    {
        return [
            'tiposPedido' => TipoPedido::orderBy('nombre')->get(),
            'empresas' => Empresa::orderBy('nombre')->get(),
            'proyectos' => Proyecto::orderBy('nombre')->get(),
            'ubicaciones' => Ubicacion::orderBy('nombre')->get(),
            'tiposCompra' => TipoCompra::orderBy('nombre')->get(),
            'proveedores' => Proveedor::orderBy('nombre')->get(),
            'unidades' => Unidad::orderBy('nombre')->get(),
            'tiposServicio' => TipoServicio::orderBy('nombre')->get(),
        ];
    }

    /**
     * Bloquea el pedido, revisa el permiso sobre el registro bloqueado y
     * ejecuta la acción, todo en una transacción.
     */
    private function conPedidoBloqueado(Pedido $pedido, string $habilidad, Closure $accion): void
    {
        DB::transaction(function () use ($pedido, $habilidad, $accion) {
            $bloqueado = $pedido->bloquear();

            Gate::authorize($habilidad, $bloqueado);

            $accion($bloqueado);
        });
    }

    /**
     * Gerencia o Compras deciden sobre el pedido; se avisa al Supervisor.
     */
    private function decidir(
        Request $request,
        Pedido $pedido,
        string $habilidad,
        string $tipo,
        string $resultado,
        EstadoSolicitudPedido $nuevoEstado,
        string $mensaje,
        ?string $observaciones = null
    ): JsonResponse|RedirectResponse {
        $this->conPedidoBloqueado(
            $pedido,
            $habilidad,
            fn (Pedido $bloqueado) => $this->autorizaciones->decidir(
                $bloqueado,
                $tipo,
                $resultado,
                $nuevoEstado,
                $observaciones
            )
        );

        return $this->respuestaTransicion(
            $request,
            $pedido,
            $mensaje,
            $this->notificarSupervisor($pedido)
        );
    }

    private function observacionesObligatorias(Request $request): string
    {
        return $request->validate([
            'observaciones' => ['required', 'string', 'max:1000'],
        ])['observaciones'];
    }

    private function notificarSupervisor(Pedido $pedido): bool
    {
        return $this->tracking->registrarNotificacion(
            $pedido,
            'Supervisor',
            (int) $pedido->created_by
        );
    }

    /**
     * Respuesta de las transiciones: JSON con el pedido actualizado o
     * regreso al panel.
     */
    private function respuestaTransicion(
        Request $request,
        Pedido $pedido,
        string $mensaje,
        bool $correoEnviado
    ): JsonResponse|RedirectResponse {
        return $this->responder(
            $request,
            $mensaje,
            redirect()->route('panel'),
            fn () => $pedido->refresh()->load(Pedido::RELACIONES_RESUMEN),
            $correoEnviado
        );
    }

    /**
     * JSON (si la petición lo espera) o redirección con el mensaje.
     * Si el correo falló ($correoEnviado === false) se agrega el aviso.
     *
     * @param  Closure  $datos  Datos del JSON; solo se cargan si se responde JSON.
     */
    private function responder(
        Request $request,
        string $mensaje,
        RedirectResponse $redireccion,
        Closure $datos,
        ?bool $correoEnviado = null,
        bool $informarCorreo = true,
        int $codigo = 200
    ): JsonResponse|RedirectResponse {
        if ($request->expectsJson()) {
            $respuesta = ['status' => true, 'message' => $mensaje];

            if ($informarCorreo) {
                $respuesta['mail_sent'] = $correoEnviado;
                $respuesta['notification_warning'] = $correoEnviado === false
                    ? $this->mensajeFalloCorreo()
                    : null;
            }

            $respuesta['data'] = $datos();

            return response()->json($respuesta, $codigo);
        }

        $redireccion->with('success', $mensaje);

        return $correoEnviado === false
            ? $redireccion->with('warning', $this->mensajeFalloCorreo())
            : $redireccion;
    }

    private function mensajeFalloCorreo(): string
    {
        return 'El cambio se guardó, pero no fue posible enviar el correo. Contacta al área de soporte.';
    }
}
