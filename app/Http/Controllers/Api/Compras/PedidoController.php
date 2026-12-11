<?php
namespace App\Http\Controllers\Api\Compras;

use App\Models\Compras\Autorizacion;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

use App\Enums\EstadoSolicitudPedido;
use App\Enums\EstadoSurtidoPartida;
use App\Services\Compras\PedidoTrackingService;
use App\Services\FolioService;
use App\Services\PedidoRetentionService;
use App\Models\Usuarios\Usuario;
use Illuminate\Database\Eloquent\Builder;
use App\Http\Controllers\Controller;
use App\Models\Compras\Pedido;
use App\Http\Requests\Compras\{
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
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\RedirectResponse;

class PedidoController extends Controller
{
    /**
     * Mostrar todos los pedidos mediante API.
     */
    public function index(): JsonResponse
    {
        Gate::authorize('viewAny', Pedido::class);

        // Consulta con los permisos correspondientes
        $consulta = $this->consultaPedidosPermitidos();

        // Restricción para gerentes que no son de Compras
        if (
            Auth::user()->esGerente()
            && !Auth::user()->esGerenteCompras()
        ) {
            $consulta->where(
                'estado_solicitud',
                EstadoSolicitudPedido::PENDIENTE_GERENCIA->value
            );
        }

        // Búsqueda de pedidos
        if ($buscar = request('buscar')) {

            $consulta->where(function ($filtro) use ($buscar) {

                $filtro
                    ->where('folio', 'like', "%{$buscar}%")

                    ->orWhereHas('gerencia', function ($gerencia) use ($buscar) {
                        $gerencia->where('nombre', 'like', "%{$buscar}%");
                    })

                    ->orWhereHas('empresa', function ($empresa) use ($buscar) {
                        $empresa->where('nombre', 'like', "%{$buscar}%");
                    })

                    ->orWhereHas('proyecto', function ($proyecto) use ($buscar) {
                        $proyecto->where('nombre', 'like', "%{$buscar}%");
                    });

            });
        }

        // Obtener resultados paginados
        $pedidos = $consulta
            ->with([
                'tipoPedido',
                'gerencia',
                'empresa',
                'proyecto',
                'ubicacion',
                'tipoCompra',
                'estado',
                'pedidosInternos',
                'detallesPedido',
            ])
            ->latest('created_at')
            ->paginate(10)
            ->withQueryString();

        return response()->json([
            'status' => true,
            'data' => $pedidos,
        ], 200);
    }

    /**
     * Mostrar la vista principal de pedidos.
     */
    public function vistaIndex(Request $request)
    {
        Gate::authorize('viewAny', Pedido::class);

        $filtros = $request->validate([
            'tipo' => ['nullable', 'integer', 'exists:tipo_pedidos,id'],
        ]);
        $tipoPedidoId = isset($filtros['tipo'])
            ? (int) $filtros['tipo']
            : null;

        $consulta = $this->consultaPedidosPermitidos();
        if ($tipoPedidoId !== null) {
            $consulta->where('tipo_pedido_id', $tipoPedidoId);
        }

        $pedidos = $consulta
            ->with([
                'tipoPedido',
                'gerencia',
                'empresa',
                'proyecto',
                'ubicacion',
                'tipoCompra',
                'estado',
            ])
            ->latest('created_at')
            ->paginate(10)
            ->withQueryString();

        $tipoPedido = $tipoPedidoId !== null
            ? TipoPedido::findOrFail($tipoPedidoId)
            : null;

        return view(
            'Compras.Pedido.index',
            compact('pedidos', 'tipoPedido', 'tipoPedidoId')
        );
    }

    /**
     * Mostrar formulario de registro.
     */
    public function vistaCreate()
    {
        return $this->mostrarFormularioCreate(false);
    }

    public function vistaCreateTabular()
    {
        return $this->mostrarFormularioCreate(true);
    }

    private function mostrarFormularioCreate(bool $tabular)
    {
        Gate::authorize('create', Pedido::class);

        /** @var Usuario $usuario */
        $usuario = Auth::user();

        $tiposPedido = TipoPedido::orderBy('nombre')->get();
        $foliosEstimados = [];
        $foliosEstimadosPorTipo = [];

        foreach ($tiposPedido as $tipoPedido) {
            $foliosEstimados[$tipoPedido->id] = $this->generarFolio(
                $usuario,
                (int) $tipoPedido->id
            );
            $foliosEstimadosPorTipo[] = $tipoPedido->nombre.': '
                .$foliosEstimados[$tipoPedido->id];
        }
        $resumenFoliosEstimados = implode(' · ', $foliosEstimadosPorTipo);

        $gerencia = Gerencia::whereKey(
            $usuario->gerencia_id
        )->firstOrFail();

        $empresas = Empresa::orderBy('nombre')->get();
        $proyectos = Proyecto::orderBy('nombre')->get();
        $ubicaciones = Ubicacion::orderBy('nombre')->get();
        $tiposCompra = TipoCompra::orderBy('nombre')->get();

        $unidades = Unidad::orderBy('nombre')->get();

        $tiposServicio = TipoServicio::orderBy('nombre')->get();

        return view(
            $tabular
                ? 'Compras.Pedido.create-tabular'
                : 'Compras.Pedido.create',
            compact(
                'tiposPedido',
                'foliosEstimados',
                'resumenFoliosEstimados',
                'gerencia',
                'empresas',
                'proyectos',
                'ubicaciones',
                'tiposCompra',
                'unidades',
                'tiposServicio'
            )
        );
    }

    /**
     * Mostrar formulario de edición.
     */
    public function vistaEdit(Pedido $pedido)
    {
        return $this->mostrarFormularioEdit($pedido, false);
    }

    public function vistaEditTabular(Pedido $pedido)
    {
        return $this->mostrarFormularioEdit($pedido, true);
    }

    private function mostrarFormularioEdit(Pedido $pedido, bool $tabular)
    {
        Gate::authorize('update', $pedido);

        $tiposPedido = TipoPedido::orderBy('nombre')->get();

        $empresas = Empresa::orderBy('nombre')->get();
        $proyectos = Proyecto::orderBy('nombre')->get();
        $ubicaciones = Ubicacion::orderBy('nombre')->get();
        $tiposCompra = TipoCompra::orderBy('nombre')->get();

        $unidades = Unidad::orderBy('nombre')->get();

        $tiposServicio = TipoServicio::orderBy('nombre')->get();

        $pedido->load([
            'tipoPedido',
            'gerencia',
            'empresa',
            'proyecto',
            'ubicacion',
            'tipoCompra',
            'estado',
            'pedidosInternos',
            'detallesPedido',
            'autorizaciones.usuario.trabajador',
            'eventos.usuario.trabajador',
        ]);
        $gerencia = $pedido->gerencia;

        return view(
            $tabular
                ? 'Compras.Pedido.edit-tabular'
                : 'Compras.Pedido.edit',
            compact(
                'pedido',
                'tiposPedido',
                'gerencia',
                'empresas',
                'proyectos',
                'ubicaciones',
                'tiposCompra',
                'unidades',
                'tiposServicio'
            )
        );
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
            'estado',
            'folioCompras',
            'creador.trabajador',
            'pedidosInternos.tipoServicio',
            'detallesPedido.unidad',
            'detallesPedido.eventos.usuario.trabajador',
            'eventos.usuario.trabajador',
            'eventos.detallePedido',
        ]);

        $estadosSeguimiento = Estado::whereIn('nombre_estado', [
            'Revisión Solicitante',
            'Detenido',
            'Surtido en Almacén',
            'Solicitud Surtido',
            'En Almacén',
            'Recabando doctos',
            'Cotizando',
            'En proceso de surtir',
        ])->orderBy('nombre_estado')->get();

        return view(
            'Compras.Pedido.show',
            compact('pedido', 'estadosSeguimiento')
        );
    }

    /**
     * Obtener catálogos mediante API.
     */
    public function create(): JsonResponse
    {
        Gate::authorize('create', Pedido::class);

        /** @var Usuario $usuario */
        $usuario = Auth::user();

        return response()->json([
            'status' => true,
            'data' => [
                'tipos_pedido' => TipoPedido::orderBy('nombre')->get(),

                'gerencia' => Gerencia::findOrFail(
                    $usuario->gerencia_id
                ),

                'empresas' => Empresa::orderBy('nombre')->get(),
                'proyectos' => Proyecto::orderBy('nombre')->get(),
                'ubicaciones' => Ubicacion::orderBy('nombre')->get(),
                'tipos_compra' => TipoCompra::orderBy('nombre')->get(),

                'estados' => Estado::orderBy('nombre_estado')->get(),

                'unidades' => Unidad::orderBy('nombre')->get(),

                'tipos_servicio' => TipoServicio::orderBy('nombre')->get(),
            ],
        ], 200);
    }

    /**
     * Registrar un pedido.
     */
    public function store(StorePedidoRequest $request)
    {
        Gate::authorize('create', Pedido::class);

        /** @var Usuario $usuario */
        $usuario = Auth::user();
        $enviarARevision = $request->boolean('enviar_a_gerencia');
        $notificacionEnviada = null;

        $pedido = DB::transaction(function () use (
            $request,
            $usuario,
            $enviarARevision
        ) {
            $datos = $request->validated();

            $pedidoInterno = $datos['pedido_interno'] ?? null;
            $detalles = $datos['detalles'] ?? null;

            unset(
                $datos['pedido_interno'],
                $datos['detalles'],
                $datos['enviar_a_gerencia'],
                $datos['folio'],
                $datos['estado_id']
            );

            $datos['created_by'] = $usuario->id;
            $datos['gerencia_id'] = $usuario->gerencia_id;
            $datos['estado_solicitud'] = EstadoSolicitudPedido::BORRADOR;
            $datos['folio'] = $this->generarFolio(
                $usuario,
                (int) $datos['tipo_pedido_id'],
                true
            );
            $datos['estado_id'] = Estado::where(
                'nombre_estado',
                'En espera'
            )->firstOrFail()->id;

            $pedido = Pedido::create($datos);

            if ($pedidoInterno !== null) {
                $pedido->pedidosInternos()->create($pedidoInterno);
            }

            if ($detalles !== null) {
                $numeroPartida = 1;
                foreach ($detalles as $detalle) {
                    $detalle['partida'] = $numeroPartida++;
                    $pedido->detallesPedido()->create($detalle);
                }
            }

            app(PedidoTrackingService::class)->registrarEvento(
                $pedido,
                $usuario,
                'pedido_creado',
                null,
                EstadoSolicitudPedido::BORRADOR->value
            );

            if ($enviarARevision) {
                $this->crearAutorizacionGerencia($pedido);
            }

            return $pedido;
        });

        if ($enviarARevision) {
            $autorizacionGerencia = Autorizacion::where('pedidos_id', $pedido->id)
                ->where('tipo_autorizacion', 'Gerencia')
                ->where('resultado', 'Pendiente')
                ->latest('id')
                ->first();

            $notificacionEnviada = app(PedidoTrackingService::class)->registrarNotificacion(
                $pedido,
                'Gerencia',
                $autorizacionGerencia?->usuarios_id
            );
        }

        $pedido->load([
            'tipoPedido',
            'gerencia',
            'empresa',
            'proyecto',
            'ubicacion',
            'tipoCompra',
            'estado',
            'pedidosInternos',
            'detallesPedido',
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'message' => $enviarARevision
                    ? "Pedido registrado y enviado a Gerencia. Folio asignado: {$pedido->folio}."
                    : "Pedido guardado como borrador. Folio asignado: {$pedido->folio}.",
                'mail_sent' => $notificacionEnviada,
                'notification_warning' => $notificacionEnviada !== false
                    ? null
                    : $this->mensajeFalloCorreo(),
                'data' => $pedido,
            ], 201);
        }

        $respuesta = redirect()
            ->route($enviarARevision ? 'panel' : 'pedido.index')
            ->with(
                'success',
                $enviarARevision
                    ? "Pedido registrado y enviado a Gerencia. Folio asignado: {$pedido->folio}."
                    : "Pedido guardado como borrador. Folio asignado: {$pedido->folio}."
            );

        return $notificacionEnviada === false
            ? $respuesta->with('warning', $this->mensajeFalloCorreo())
            : $respuesta;
    }

    /**
     * Mostrar un pedido específico.
     */
    public function show(Pedido $pedido): JsonResponse
    {
        Gate::authorize('view', $pedido);

        $pedido->load([
            'tipoPedido',
            'gerencia',
            'empresa',
            'proyecto',
            'ubicacion',
            'tipoCompra',
            'estado',
            'pedidosInternos',
            'detallesPedido',
        ]);

        return response()->json([
            'status' => true,
            'data' => $pedido,
        ], 200);
    }

    /**
     * Obtener un pedido para edición mediante API.
     */
    public function edit(Pedido $pedido): JsonResponse
    {
        Gate::authorize('update', $pedido);

        return response()->json([
            'status' => true,
            'data' => $pedido->load([
                'tipoPedido',
                'gerencia',
                'empresa',
                'proyecto',
                'ubicacion',
                'tipoCompra',
                'estado',
                'pedidosInternos',
                'detallesPedido',
            ]),
        ], 200);
    }

    /**
     * Actualizar un pedido.
     */
    public function update(
        UpdatePedidoRequest $request,
        Pedido $pedido
    ) {
        Gate::authorize('update', $pedido);

        $datos = $request->validated();
        $detalles = array_key_exists('detalles_presente', $datos)
            ? ($datos['detalles'] ?? [])
            : ($datos['detalles'] ?? null);
        $enviarARevision = $request->boolean('enviar_a_gerencia');

        unset(
            $datos['created_by'],
            $datos['gerencia_id'],
            $datos['folio'],
            $datos['estado_solicitud'],
            $datos['detalles'],
            $datos['detalles_presente'],
            $datos['enviar_a_gerencia']
        );

        $notificacionEnviada = null;
        if ($enviarARevision) {
            Gate::authorize('enviarARevision', $pedido);
        }

        DB::transaction(function () use (
            $pedido,
            $datos,
            $detalles,
            $enviarARevision
        ) {
            $pedidoBloqueado = Pedido::whereKey($pedido->id)
                ->lockForUpdate()
                ->firstOrFail();

            Gate::authorize('update', $pedidoBloqueado);
            if ($enviarARevision) {
                Gate::authorize('enviarAGerencia', $pedidoBloqueado);
            }

            $estadoAnterior = $pedidoBloqueado->getRawOriginal('estado_solicitud');
            $pedidoBloqueado->update($datos);

            if ($detalles !== null) {
                $existentes = $pedidoBloqueado->detallesPedido()
                    ->get()
                    ->keyBy('id');

                $numeroPartida = 1;
                foreach ($detalles as $detalle) {
                    $detalle['partida'] = $numeroPartida++;
                    $detalleId = $detalle['id'] ?? null;
                    unset($detalle['id']);

                    if ($detalleId !== null) {
                        $detalleExistente = $existentes->pull($detalleId);

                        if ($detalleExistente === null) {
                            throw ValidationException::withMessages([
                                'detalles' => 'Una de las partidas ya no está disponible para actualizar.',
                            ]);
                        }

                        $detalleExistente->update($detalle);
                        continue;
                    }

                    $pedidoBloqueado->detallesPedido()->create($detalle);
                }

                $existentes->each->delete();
            }

            if ($enviarARevision) {
                $this->crearAutorizacionGerencia($pedidoBloqueado);
            }

            if (!$enviarARevision) {
                app(PedidoTrackingService::class)->registrarEvento(
                    $pedidoBloqueado,
                    Auth::user(),
                    'pedido_actualizado',
                    $estadoAnterior,
                    $pedidoBloqueado->getRawOriginal('estado_solicitud')
                );
            }
        });

        if ($enviarARevision) {
            $autorizacionGerencia = Autorizacion::where('pedidos_id', $pedido->id)
                ->where('tipo_autorizacion', 'Gerencia')
                ->where('resultado', 'Pendiente')
                ->latest('id')
                ->first();

            $notificacionEnviada = app(PedidoTrackingService::class)->registrarNotificacion(
                $pedido,
                'Gerencia',
                $autorizacionGerencia?->usuarios_id
            );
        }

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'message' => $enviarARevision
                    ? 'El pedido actualizado quedó pendiente de revisión gerencial.'
                    : 'Pedido actualizado correctamente.',
                'mail_sent' => $notificacionEnviada,
                'notification_warning' => $notificacionEnviada !== false
                    ? null
                    : $this->mensajeFalloCorreo(),
                'data' => $pedido->fresh(),
            ], 200);
        }

        $ruta = $enviarARevision ? 'panel' : 'pedido.edit';
        $parametrosRuta = $enviarARevision
            ? []
            : ['pedido' => $pedido];

        $respuesta = redirect()
            ->route($ruta, $parametrosRuta)
            ->with(
                'success',
                $enviarARevision
                    ? 'El pedido actualizado quedó pendiente de revisión gerencial.'
                    : 'Pedido actualizado correctamente.'
            );

        return $notificacionEnviada === false
            ? $respuesta->with('warning', $this->mensajeFalloCorreo())
            : $respuesta;
    }

    /**
     * Eliminar un pedido.
     */
    public function destroy(
        Request $request,
        Pedido $pedido
    ) {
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

    /**
     * Construir la consulta de pedidos visibles
     * para el usuario autenticado.
     */
    private function consultaPedidosPermitidos(): Builder
    {
        app(PedidoRetentionService::class)->expireDrafts();

        /** @var Usuario $usuario */
        $usuario = Auth::user();

        $consulta = Pedido::query()
            ->sinBorradoresVencidos()
            ->where(function ($query) use ($usuario) {
                $query
                    ->where(
                        'estado_solicitud',
                        '!=',
                        EstadoSolicitudPedido::BORRADOR->value
                    )
                    ->orWhere('created_by', $usuario->getKey());
            });

        if ($usuario->esAdmin() || $usuario->esSubDirector()) {
            return $consulta;
        }

        if ($usuario->esSupervisor()) {
            return $consulta->creadosPor($usuario);
        }

        if ($usuario->esGerente()) {
            if ($usuario->esGerenteCompras()) {
                return $consulta->where(function ($query) use ($usuario) {
                    $query
                        ->where('gerencia_id', $usuario->gerencia_id)
                        ->orWhereIn('estado_solicitud', [
                            EstadoSolicitudPedido::ENVIADO_COMPRAS->value,
                            EstadoSolicitudPedido::EN_PROCESO->value,
                            EstadoSolicitudPedido::ATENDIDO->value,
                            EstadoSolicitudPedido::RECHAZADO_COMPRAS->value,
                        ]);
                });
            }

            return $consulta->deGerencia($usuario);
        }

        if ($usuario->esAlmacen()) {
            return $consulta
                ->where('tipo_pedido_id', 3)
                ->where(
                    'estado_solicitud',
                    EstadoSolicitudPedido::EN_PROCESO->value
                );
        }

        abort(403, 'No tienes permiso para consultar pedidos.');
    }

    /**
     * Enviar un pedido a autorización de Gerencia.
     */
    public function enviarAGerencia(
        Request $request,
        Pedido $pedido
    ): JsonResponse|RedirectResponse {
        DB::transaction(function () use ($pedido) {
            $pedidoBloqueado = Pedido::whereKey($pedido->id)
                ->lockForUpdate()
                ->firstOrFail();

            Gate::authorize('enviarAGerencia', $pedidoBloqueado);
            $this->crearAutorizacionGerencia($pedidoBloqueado);
        });

        $autorizacionGerencia = Autorizacion::where('pedidos_id', $pedido->id)
            ->where('tipo_autorizacion', 'Gerencia')
            ->where('resultado', 'Pendiente')
            ->latest('id')
            ->first();
        $notificacionEnviada = app(PedidoTrackingService::class)->registrarNotificacion(
            $pedido,
            'Gerencia',
            $autorizacionGerencia?->usuarios_id
        );

        return $this->respuestaTransicion(
            $request,
            $pedido,
            'El pedido quedó pendiente de revisión gerencial.',
            $notificacionEnviada
        );
    }

    /**
     * Alias para conservar compatibilidad con rutas anteriores.
     */
    public function enviarARevision(
        Request $request,
        Pedido $pedido
    ): JsonResponse|RedirectResponse {
        return $this->enviarAGerencia($request, $pedido);
    }

    /**
     * El Supervisor confirma un pedido autorizado
     * para enviarlo al responsable de Compras.
     */
    public function confirmarPedido(
        Request $request,
        Pedido $pedido
    ): JsonResponse|RedirectResponse {
        DB::transaction(function () use ($pedido) {
            $pedidoBloqueado = Pedido::whereKey($pedido->id)
                ->lockForUpdate()
                ->firstOrFail();

            Gate::authorize('confirmarSupervisor', $pedidoBloqueado);
            $this->crearAutorizacionCompras($pedidoBloqueado);
        });

        $autorizacionCompras = Autorizacion::where('pedidos_id', $pedido->id)
            ->where('tipo_autorizacion', 'Compras')
            ->where('resultado', 'Pendiente')
            ->latest('id')
            ->first();
        $notificacionEnviada = app(PedidoTrackingService::class)->registrarNotificacion(
            $pedido,
            'Compras',
            $autorizacionCompras?->usuarios_id
        );

        return $this->respuestaTransicion(
            $request,
            $pedido,
            'El pedido fue confirmado y enviado a Compras.',
            $notificacionEnviada
        );
    }

    public function actualizarSeguimiento(
        Request $request,
        Pedido $pedido
    ): JsonResponse|RedirectResponse {
        Gate::authorize('actualizarEstadoOperativo', $pedido);

        $datos = $request->validate([
            'estado_id' => ['required', 'integer', 'exists:estados,id'],
            'observaciones' => ['nullable', 'string', 'max:1000'],
            'detalles' => ['sometimes', 'array'],
            'detalles.*.id' => ['required', 'integer', 'distinct'],
            'detalles.*.estado_surtido' => [
                'required',
                'string',
                'in:'.implode(',', array_column(
                    EstadoSurtidoPartida::cases(),
                    'value'
                )),
            ],
            'detalles.*.cantidad_surtida' => [
                'required',
                'integer',
                'min:0',
            ],
        ]);

        $estadoOperativo = Estado::whereKey($datos['estado_id'])
            ->whereIn('nombre_estado', [
                'Revisión Solicitante',
                'Detenido',
                'Surtido en Almacén',
                'Solicitud Surtido',
                'En Almacén',
                'Recabando doctos',
                'Cotizando',
                'En proceso de surtir',
            ])
            ->first();

        if (!$estadoOperativo) {
            throw ValidationException::withMessages([
                'estado_id' => 'Selecciona un estado operativo de Compras válido.',
            ]);
        }

        DB::transaction(function () use ($pedido, $datos, $estadoOperativo) {
            $pedidoBloqueado = Pedido::whereKey($pedido->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            Gate::authorize('actualizarEstadoOperativo', $pedidoBloqueado);
            $estadoAnterior = $pedidoBloqueado->estado?->nombre_estado;
            $pedidoBloqueado->estado_id = $estadoOperativo->getKey();
            $pedidoBloqueado->save();

            foreach ($datos['detalles'] ?? [] as $cambio) {
                $detalle = $pedidoBloqueado->detallesPedido()
                    ->whereKey($cambio['id'])
                    ->lockForUpdate()
                    ->first();

                if (!$detalle) {
                    throw ValidationException::withMessages([
                        'detalles' => 'Una de las partidas no pertenece a este pedido.',
                    ]);
                }

                $estadoSurtido = EstadoSurtidoPartida::from(
                    $cambio['estado_surtido']
                );
                $cantidadSurtida = (int) $cambio['cantidad_surtida'];
                $cantidadSolicitada = (int) $detalle->cantidad;

                if (
                    $cantidadSurtida > $cantidadSolicitada
                    || ($estadoSurtido === EstadoSurtidoPartida::PARCIAL
                        && ($cantidadSurtida < 1 || $cantidadSurtida >= $cantidadSolicitada))
                    || ($estadoSurtido === EstadoSurtidoPartida::SURTIDO
                        && $cantidadSurtida !== $cantidadSolicitada)
                    || (in_array($estadoSurtido, [
                        EstadoSurtidoPartida::PENDIENTE,
                        EstadoSurtidoPartida::NO_SURTIDO,
                        EstadoSurtidoPartida::CANCELADO,
                    ], true) && $cantidadSurtida !== 0)
                ) {
                    throw ValidationException::withMessages([
                        'detalles' => "La cantidad surtida no coincide con el estado de la partida {$detalle->partida}.",
                    ]);
                }

                $estadoAnteriorPartida = $detalle->estado_surtido?->value;
                $cantidadAnterior = $detalle->cantidad_surtida;
                $detalle->update([
                    'estado_surtido' => $estadoSurtido,
                    'cantidad_surtida' => $cantidadSurtida,
                ]);

                if (
                    $estadoAnteriorPartida !== $estadoSurtido->value
                    || $cantidadAnterior !== $cantidadSurtida
                ) {
                    app(PedidoTrackingService::class)->registrarEvento(
                        $pedidoBloqueado,
                        Auth::user(),
                        'partida_actualizada',
                        $estadoAnteriorPartida,
                        $estadoSurtido->value,
                        $datos['observaciones'] ?? null,
                        [
                            'detalle_pedido_id' => $detalle->getKey(),
                            'cantidad_anterior' => $cantidadAnterior,
                            'cantidad_surtida' => $cantidadSurtida,
                        ]
                    );
                }
            }

            app(PedidoTrackingService::class)->registrarEvento(
                $pedidoBloqueado,
                Auth::user(),
                'seguimiento_compras_actualizado',
                $estadoAnterior,
                $estadoOperativo->nombre_estado,
                $datos['observaciones'] ?? null
            );
        });

        $notificacionEnviada = app(PedidoTrackingService::class)->registrarNotificacion(
            $pedido,
            'Supervisor',
            (int) $pedido->created_by
        );

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'message' => 'El seguimiento del pedido fue actualizado.',
                'mail_sent' => $notificacionEnviada,
                'notification_warning' => $notificacionEnviada
                    ? null
                    : $this->mensajeFalloCorreo(),
                'data' => $pedido->fresh(['estado', 'detallesPedido']),
            ]);
        }

        $respuesta = redirect()
            ->route('pedido.show', $pedido)
            ->with('success', 'El seguimiento del pedido fue actualizado.');

        return $notificacionEnviada
            ? $respuesta
            : $respuesta->with('warning', $this->mensajeFalloCorreo());
    }

    public function confirmarSurtido(
        Request $request,
        Pedido $pedido
    ): JsonResponse|RedirectResponse {
        $observaciones = $request->validate([
            'observaciones' => ['nullable', 'string', 'max:1000'],
        ])['observaciones'] ?? null;

        DB::transaction(function () use ($pedido, $observaciones) {
            $pedidoBloqueado = Pedido::whereKey($pedido->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            Gate::authorize('confirmarSurtido', $pedidoBloqueado);

            $pendiente = $pedidoBloqueado->detallesPedido()
                ->whereIn('estado_surtido', [
                    EstadoSurtidoPartida::PENDIENTE->value,
                    EstadoSurtidoPartida::PARCIAL->value,
                ])
                ->exists();

            if ($pendiente) {
                throw ValidationException::withMessages([
                    'pedido' => 'Todas las partidas deben quedar surtidas, no surtidas o canceladas antes de confirmar.',
                ]);
            }

            $estadoAnterior = $pedidoBloqueado->getRawOriginal('estado_solicitud');
            $estadoSurtido = Estado::where(
                'nombre_estado',
                'Surtido'
            )->firstOrFail();

            $pedidoBloqueado->update([
                'estado_solicitud' => EstadoSolicitudPedido::ATENDIDO,
                'estado_id' => $estadoSurtido->getKey(),
            ]);

            app(PedidoTrackingService::class)->registrarEvento(
                $pedidoBloqueado,
                Auth::user(),
                'surtido_confirmado_por_supervisor',
                $estadoAnterior,
                EstadoSolicitudPedido::ATENDIDO->value,
                $observaciones
            );
        });

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'message' => 'El surtido fue confirmado y el pedido quedó atendido.',
                'data' => $pedido->fresh(['estado', 'detallesPedido']),
            ]);
        }

        return redirect()
            ->route('pedido.show', $pedido)
            ->with('success', 'El surtido fue confirmado y el pedido quedó atendido.');
    }

    /**
     * Alias para conservar compatibilidad con rutas anteriores.
     */
    public function enviarACompras(
        Request $request,
        Pedido $pedido
    ): JsonResponse|RedirectResponse {
        return $this->confirmarPedido($request, $pedido);
    }

    /**
     * Autorizar el pedido desde Gerencia.
     */
    public function autorizar(
        Request $request,
        Pedido $pedido
    ): JsonResponse|RedirectResponse {
        return $this->ejecutarTransicion(
            $request,
            $pedido,
            'autorizar',
            EstadoSolicitudPedido::AUTORIZADO_GERENCIA,
            'Gerencia',
            'Autorizado',
            'El pedido fue autorizado por Gerencia.'
        );
    }

    /**
     * Rechazar por Gerencia y permitir que el Supervisor lo corrija.
     */
    public function rechazar(
        Request $request,
        Pedido $pedido
    ): JsonResponse|RedirectResponse {
        $observaciones = $request->validate([
            'observaciones' => ['required', 'string', 'max:1000'],
        ])['observaciones'];

        return $this->ejecutarTransicion(
            $request,
            $pedido,
            'rechazar',
            EstadoSolicitudPedido::RECHAZADO_GERENCIA,
            'Gerencia',
            'Rechazado',
            'El pedido fue rechazado por Gerencia y quedó disponible para corrección.',
            $observaciones
        );
    }

    /**
     * Registrar la recepción del pedido por Compras.
     */
    public function autorizarCompras(
        Request $request,
        Pedido $pedido
    ): JsonResponse|RedirectResponse {
        DB::transaction(function () use ($pedido) {
            $pedidoBloqueado = Pedido::whereKey($pedido->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            Gate::authorize('autorizarCompras', $pedidoBloqueado);
            $estadoAnterior = $pedidoBloqueado->getRawOriginal('estado_solicitud');
            app(PedidoTrackingService::class)
                ->registrarRecepcionCompras($pedidoBloqueado);
            $this->resolverAutorizacionesPendientes(
                $pedidoBloqueado,
                'Compras',
                'Recibido'
            );
            app(PedidoTrackingService::class)->registrarEvento(
                $pedidoBloqueado,
                Auth::user(),
                'compras_recibio_pedido',
                $estadoAnterior,
                EstadoSolicitudPedido::EN_PROCESO->value
            );
        });

        $notificacionEnviada = app(PedidoTrackingService::class)->registrarNotificacion(
            $pedido,
            'Supervisor',
            (int) $pedido->created_by
        );

        return $this->respuestaTransicion(
            $request,
            $pedido,
            'Compras registró la recepción del pedido.',
            $notificacionEnviada
        );
    }

    /**
     * Rechazar definitivamente por Compras.
     */
    public function rechazarCompras(
        Request $request,
        Pedido $pedido
    ): JsonResponse|RedirectResponse {
        $observaciones = $request->validate([
            'observaciones' => ['required', 'string', 'max:1000'],
        ])['observaciones'];

        return $this->ejecutarTransicion(
            $request,
            $pedido,
            'rechazarCompras',
            EstadoSolicitudPedido::RECHAZADO_COMPRAS,
            'Compras',
            'Rechazado',
            'El pedido fue rechazado definitivamente por Compras.',
            $observaciones
        );
    }

    private function ejecutarTransicion(
        Request $request,
        Pedido $pedido,
        string $habilidad,
        EstadoSolicitudPedido $nuevoEstado,
        string $tipoAutorizacion,
        string $resultado,
        string $mensaje,
        ?string $observaciones = null
    ): JsonResponse|RedirectResponse {
        DB::transaction(function () use (
            $pedido,
            $habilidad,
            $nuevoEstado,
            $tipoAutorizacion,
            $resultado,
            $observaciones
        ) {
            $pedidoBloqueado = Pedido::whereKey($pedido->id)
                ->lockForUpdate()
                ->firstOrFail();

            Gate::authorize($habilidad, $pedidoBloqueado);
            $estadoAnterior = $pedidoBloqueado->getRawOriginal('estado_solicitud');
            $pedidoBloqueado->update([
                'estado_solicitud' => $nuevoEstado,
            ]);
            $this->resolverAutorizacionesPendientes(
                $pedidoBloqueado,
                $tipoAutorizacion,
                $resultado,
                $observaciones
            );
            app(PedidoTrackingService::class)->registrarEvento(
                $pedidoBloqueado,
                Auth::user(),
                strtolower($tipoAutorizacion).'_'.$resultado,
                $estadoAnterior,
                $nuevoEstado->value,
                $observaciones
            );
        });

        $notificacionEnviada = app(PedidoTrackingService::class)->registrarNotificacion(
            $pedido,
            'Supervisor',
            (int) $pedido->created_by
        );

        return $this->respuestaTransicion(
            $request,
            $pedido,
            $mensaje,
            $notificacionEnviada
        );
    }

    private function crearAutorizacionGerencia(Pedido $pedido): void
    {
        if (
            !in_array(
                $pedido->getRawOriginal('estado_solicitud'),
                [
                    EstadoSolicitudPedido::BORRADOR->value,
                    EstadoSolicitudPedido::RECHAZADO_GERENCIA->value,
                    EstadoSolicitudPedido::DEVUELTO_COMPRAS->value,
                ],
                true
            )
        ) {
            throw ValidationException::withMessages([
                'pedido' => 'El pedido no se encuentra disponible para enviarse a Gerencia.',
            ]);
        }

        $gerente = Usuario::where('gerencia_id', $pedido->gerencia_id)
            ->whereHas('tipoUsuario', function ($query) {
                $query->where('nombre', 'Gerente');
            })
            ->first();

        if (!$gerente) {
            throw ValidationException::withMessages([
                'gerencia' => 'No se encontró un gerente responsable para esta gerencia.',
            ]);
        }

        $this->registrarAutorizacionPendiente(
            $pedido,
            $gerente,
            'Gerencia'
        );
        $estadoAnterior = $pedido->getRawOriginal('estado_solicitud');
        $pedido->update([
            'estado_solicitud' => EstadoSolicitudPedido::PENDIENTE_GERENCIA,
        ]);
        app(PedidoTrackingService::class)->registrarEvento(
            $pedido,
            Auth::user(),
            'pedido_enviado_a_gerencia',
            $estadoAnterior,
            EstadoSolicitudPedido::PENDIENTE_GERENCIA->value
        );
    }

    private function crearAutorizacionCompras(Pedido $pedido): void
    {
        if (
            $pedido->getRawOriginal('estado_solicitud')
            !== EstadoSolicitudPedido::AUTORIZADO_GERENCIA->value
        ) {
            throw ValidationException::withMessages([
                'pedido' => 'El pedido no está autorizado por Gerencia o ya fue enviado a Compras.',
            ]);
        }

        $compras = Usuario::query()
            ->whereHas('tipoUsuario', function ($query) {
                $query->where('nombre', 'Gerente');
            })
            ->whereHas('gerencia', function ($query) {
                $query->where('code', 'GComp');
            })
            ->first();

        if (!$compras) {
            throw ValidationException::withMessages([
                'compras' => 'No se encontró al gerente responsable de Compras en la gerencia GComp.',
            ]);
        }

        $this->registrarAutorizacionPendiente(
            $pedido,
            $compras,
            'Compras'
        );
        $estadoAnterior = $pedido->getRawOriginal('estado_solicitud');
        $pedido->update([
            'estado_solicitud' => EstadoSolicitudPedido::ENVIADO_COMPRAS,
        ]);
        app(PedidoTrackingService::class)->registrarEvento(
            $pedido,
            Auth::user(),
            'pedido_enviado_a_compras',
            $estadoAnterior,
            EstadoSolicitudPedido::ENVIADO_COMPRAS->value
        );
    }

    private function registrarAutorizacionPendiente(
        Pedido $pedido,
        Usuario $responsable,
        string $tipoAutorizacion
    ): void {
        $pendiente = Autorizacion::where('pedidos_id', $pedido->id)
            ->where('tipo_autorizacion', $tipoAutorizacion)
            ->where('resultado', 'Pendiente')
            ->lockForUpdate()
            ->exists();

        if ($pendiente) {
            throw ValidationException::withMessages([
                'pedido' => "Este pedido ya tiene una autorización pendiente de {$tipoAutorizacion}.",
            ]);
        }

        Autorizacion::create([
            'usuarios_id' => $responsable->id,
            'pedidos_id' => $pedido->id,
            'proceso_autorizado' => false,
            'tipo_autorizacion' => $tipoAutorizacion,
            'resultado' => 'Pendiente',
            'fecha_autorizacion' => '',
            'observaciones' => '',
        ]);
    }

    private function resolverAutorizacionesPendientes(
        Pedido $pedido,
        string $tipoAutorizacion,
        string $resultado,
        ?string $observaciones = null
    ): void {
        $autorizaciones = Autorizacion::where('pedidos_id', $pedido->id)
            ->where('tipo_autorizacion', $tipoAutorizacion)
            ->where('resultado', 'Pendiente')
            ->lockForUpdate()
            ->get();

        foreach ($autorizaciones as $autorizacion) {
            $autorizacion->update([
                'proceso_autorizado' => in_array(
                    $resultado,
                    ['Autorizado', 'Recibido'],
                    true
                ),
                'resultado' => $resultado,
                'fecha_autorizacion' => now()->format('d/m/Y H:i'),
                'observaciones' => $observaciones ?? '',
            ]);
        }
    }

    private function respuestaTransicion(
        Request $request,
        Pedido $pedido,
        string $mensaje,
        bool $notificacionEnviada = true
    ): JsonResponse|RedirectResponse {
        $pedido->refresh();
        $pedido->load([
            'tipoPedido',
            'gerencia',
            'empresa',
            'proyecto',
            'ubicacion',
            'tipoCompra',
            'estado',
            'pedidosInternos',
            'detallesPedido',
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'message' => $mensaje,
                'mail_sent' => $notificacionEnviada,
                'notification_warning' => $notificacionEnviada
                    ? null
                    : $this->mensajeFalloCorreo(),
                'data' => $pedido,
            ], 200);
        }

        $respuesta = redirect()
            ->route('panel')
            ->with('success', $mensaje);

        return $notificacionEnviada
            ? $respuesta
            : $respuesta->with('warning', $this->mensajeFalloCorreo());
    }

    private function mensajeFalloCorreo(): string
    {
        return 'El cambio se guardó, pero no fue posible enviar el correo. Contacta al área de soporte.';
    }

    private function generarFolio(
        Usuario $usuario,
        int $tipoPedidoId,
        bool $bloquearRegistros = false
    ): string {
        $consultaGerencia = Gerencia::whereKey($usuario->gerencia_id);

        if ($bloquearRegistros) {
            $consultaGerencia->lockForUpdate();
        }

        $gerencia = $consultaGerencia->firstOrFail();
        $tipoPedido = TipoPedido::findOrFail($tipoPedidoId);

        $codigoGerencia = preg_replace(
            '/[^A-Za-z0-9]/',
            '',
            (string) $gerencia->code
        );

        if ($codigoGerencia === '') {
            throw ValidationException::withMessages([
                'gerencia' => 'La gerencia no tiene un código válido para generar folios.',
            ]);
        }

        $esAlmacen = in_array(
            mb_strtolower(trim($tipoPedido->nombre)),
            ['pedido almacen', 'pedido almacén'],
            true
        );
        $prefijo = $codigoGerencia.($esAlmacen ? '-ALM' : '');
        $consultaFolios = Pedido::withTrashed()
            ->where('gerencia_id', $gerencia->getKey());

        if ($bloquearRegistros) {
            $consultaFolios->lockForUpdate();
        }

        $folio = app(FolioService::class)->generarSiguiente(
            $prefijo,
            $consultaFolios->pluck('folio')
        );

        if (strlen($folio) > 20) {
            throw ValidationException::withMessages([
                'gerencia' => 'El código de gerencia es demasiado largo para generar el folio del pedido.',
            ]);
        }

        return $folio;
    }
}