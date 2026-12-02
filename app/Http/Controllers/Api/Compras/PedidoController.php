<?php
namespace App\Http\Controllers\Api\Compras;

use App\Models\Compras\Autorizacion;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

use App\Enums\EstadoSolicitudPedido;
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

        $consulta = $this->consultaPedidosPermitidos();

        if (Auth::user()->esGerente()) {
            $consulta->where(
                'estado_solicitud',
                EstadoSolicitudPedido::PENDIENTE_GERENCIA->value
            );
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
                'pedidosInternos',
                'detallesPedido',
            ])
            ->latest('fecha')
            ->get();

        return response()->json([
            'status' => true,
            'data' => $pedidos,
        ], 200);
    }

    /**
     * Mostrar la vista principal de pedidos.
     */
    public function vistaIndex()
    {
        Gate::authorize('viewAny', Pedido::class);

        $pedidos = $this->consultaPedidosPermitidos()
            ->with([
                'tipoPedido',
                'gerencia',
                'empresa',
                'proyecto',
                'ubicacion',
                'tipoCompra',
                'estado',
            ])
            ->latest('fecha')
            ->get();

        return view('Compras.Pedido.index', compact('pedidos'));
    }

    /**
     * Mostrar formulario de registro.
     */
    public function vistaCreate()
    {
        Gate::authorize('create', Pedido::class);

        /** @var Usuario $usuario */
        $usuario = Auth::user();

        $tiposPedido = TipoPedido::orderBy('nombre')->get();

        $gerencias = Gerencia::whereKey(
            $usuario->gerencia_id
        )->get();

        $empresas = Empresa::orderBy('nombre')->get();
        $proyectos = Proyecto::orderBy('nombre')->get();
        $ubicaciones = Ubicacion::orderBy('nombre')->get();
        $tiposCompra = TipoCompra::orderBy('nombre')->get();

        $estados = Estado::orderBy('nombre_estado')->get();

        $unidades = Unidad::orderBy('nombre')->get();

        $tiposServicio = TipoServicio::orderBy('nombre')->get();

        $ultimoNumero = Pedido::withTrashed()
            ->selectRaw(
                "MAX(CAST(SUBSTRING(folio, 5) AS UNSIGNED)) AS ultimo"
            )
            ->value('ultimo');

        $siguienteNumero = ($ultimoNumero ?? 0) + 1;

        $siguienteFolio = 'PED-' . str_pad(
            $siguienteNumero,
            3,
            '0',
            STR_PAD_LEFT
        );

        return view(
            'Compras.Pedido.create',
            compact(
                'tiposPedido',
                'gerencias',
                'empresas',
                'proyectos',
                'ubicaciones',
                'tiposCompra',
                'estados',
                'unidades',
                'tiposServicio',
                'siguienteFolio'
            )
        );
    }

    /**
     * Mostrar formulario de edición.
     */
    public function vistaEdit(Pedido $pedido)
    {
        Gate::authorize('update', $pedido);

        $tiposPedido = TipoPedido::orderBy('nombre')->get();

        $gerencias = Gerencia::whereKey(
            Auth::user()->gerencia_id
        )->get();

        $empresas = Empresa::orderBy('nombre')->get();
        $proyectos = Proyecto::orderBy('nombre')->get();
        $ubicaciones = Ubicacion::orderBy('nombre')->get();
        $tiposCompra = TipoCompra::orderBy('nombre')->get();

        $estados = Estado::orderBy('nombre_estado')->get();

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
        ]);

        return view(
            'Compras.Pedido.edit',
            compact(
                'pedido',
                'tiposPedido',
                'gerencias',
                'empresas',
                'proyectos',
                'ubicaciones',
                'tiposCompra',
                'estados',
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
            'creador.trabajador',
            'pedidosInternos.tipoServicio',
            'detallesPedido.unidad',
        ]);

        return view(
            'Compras.Pedido.show',
            compact('pedido')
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
     *
     * Pedido general: pedidos.
     * Pedido interno: pedidos + pedido_internos.
     * Pedido ALM: pedidos + detalle_pedidos.
     */
    public function store(StorePedidoRequest $request)
    {
        Gate::authorize('create', Pedido::class);

        /** @var Usuario $usuario */
        $usuario = Auth::user();

        $pedido = DB::transaction(function () use ($request, $usuario) {
            $datos = $request->validated();

            $pedidoInterno = $datos['pedido_interno'] ?? null;
            $detalles = $datos['detalles'] ?? null;

            unset(
                $datos['pedido_interno'],
                $datos['detalles']
            );

            $datos['created_by'] = $usuario->id;
            $datos['gerencia_id'] = $usuario->gerencia_id;
            $datos['estado_solicitud'] = EstadoSolicitudPedido::BORRADOR;

            $pedido = Pedido::create($datos);

            if ($pedidoInterno !== null) {
                $pedido->pedidosInternos()->create($pedidoInterno);
            }

            if ($detalles !== null) {
                foreach ($detalles as $detalle) {
                    $pedido->detallesPedido()->create($detalle);
                }
            }

            return $pedido;
        });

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
                'message' => 'Pedido registrado correctamente.',
                'data' => $pedido,
            ], 201);
        }

        return redirect()
            ->route('pedido.index')
            ->with('success', 'Pedido registrado correctamente.');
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
        $detalles = $datos['detalles'] ?? null;
        $enviarARevision = $request->boolean('enviar_a_gerencia');

        unset(
            $datos['created_by'],
            $datos['gerencia_id'],
            $datos['estado_solicitud'],
            $datos['detalles'],
            $datos['enviar_a_gerencia']
        );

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

            $pedidoBloqueado->update($datos);

            if ($detalles !== null) {
                $existentes = $pedidoBloqueado->detallesPedido()
                    ->get()
                    ->keyBy('id');

                foreach ($detalles as $detalle) {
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
        });

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'message' => $enviarARevision
                    ? 'El pedido actualizado quedó pendiente de revisión gerencial.'
                    : 'Pedido actualizado correctamente.',
                'data' => $pedido->fresh(),
            ], 200);
        }

        $ruta = $enviarARevision ? 'panel' : 'pedido.edit';
        $parametrosRuta = $enviarARevision
            ? []
            : ['pedido' => $pedido];

        return redirect()
            ->route($ruta, $parametrosRuta)
            ->with(
                'success',
                $enviarARevision
                    ? 'El pedido actualizado quedó pendiente de revisión gerencial.'
                    : 'Pedido actualizado correctamente.'
            );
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
        /** @var Usuario $usuario */
        $usuario = Auth::user();

        $consulta = Pedido::query();

        if ($usuario->esAdmin() || $usuario->esSubDirector()) {
            return $consulta;
        }

        if ($usuario->esSupervisor()) {
            return $consulta->creadosPor($usuario);
        }

        if ($usuario->esGerente()) {
            return $consulta->deGerencia($usuario);
        }

        if ($usuario->esCompras()) {
            return $consulta->whereIn('estado_solicitud', [
                EstadoSolicitudPedido::ENVIADO_COMPRAS->value,
                EstadoSolicitudPedido::EN_PROCESO->value,
                EstadoSolicitudPedido::ATENDIDO->value,
                EstadoSolicitudPedido::RECHAZADO_COMPRAS->value,
            ]);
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

        return $this->respuestaTransicion(
            $request,
            $pedido,
            'El pedido quedó pendiente de revisión gerencial.'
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

        return $this->respuestaTransicion(
            $request,
            $pedido,
            'El pedido fue confirmado y enviado a Compras.'
        );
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
        return $this->ejecutarTransicion(
            $request,
            $pedido,
            'rechazar',
            EstadoSolicitudPedido::RECHAZADO_GERENCIA,
            'Gerencia',
            'Rechazado',
            'El pedido fue rechazado por Gerencia y quedó disponible para corrección.'
        );
    }

    /**
     * Autorizar el pedido desde Compras.
     */
    public function autorizarCompras(
        Request $request,
        Pedido $pedido
    ): JsonResponse|RedirectResponse {
        return $this->ejecutarTransicion(
            $request,
            $pedido,
            'autorizarCompras',
            EstadoSolicitudPedido::EN_PROCESO,
            'Compras',
            'Autorizado',
            'El pedido fue autorizado por Compras y quedó en proceso.'
        );
    }

    /**
     * Rechazar definitivamente por Compras.
     */
    public function rechazarCompras(
        Request $request,
        Pedido $pedido
    ): JsonResponse|RedirectResponse {
        return $this->ejecutarTransicion(
            $request,
            $pedido,
            'rechazarCompras',
            EstadoSolicitudPedido::RECHAZADO_COMPRAS,
            'Compras',
            'Rechazado',
            'El pedido fue rechazado definitivamente por Compras.'
        );
    }

    private function ejecutarTransicion(
        Request $request,
        Pedido $pedido,
        string $habilidad,
        EstadoSolicitudPedido $nuevoEstado,
        string $tipoAutorizacion,
        string $resultado,
        string $mensaje
    ): JsonResponse|RedirectResponse {
        DB::transaction(function () use (
            $pedido,
            $habilidad,
            $nuevoEstado,
            $tipoAutorizacion,
            $resultado
        ) {
            $pedidoBloqueado = Pedido::whereKey($pedido->id)
                ->lockForUpdate()
                ->firstOrFail();

            Gate::authorize($habilidad, $pedidoBloqueado);
            $pedidoBloqueado->update([
                'estado_solicitud' => $nuevoEstado,
            ]);
            $this->resolverAutorizacionesPendientes(
                $pedidoBloqueado,
                $tipoAutorizacion,
                $resultado
            );
        });

        return $this->respuestaTransicion($request, $pedido, $mensaje);
    }

    private function crearAutorizacionGerencia(Pedido $pedido): void
    {
        if (
            !in_array(
                $pedido->getRawOriginal('estado_solicitud'),
                [
                    EstadoSolicitudPedido::BORRADOR->value,
                    EstadoSolicitudPedido::RECHAZADO_GERENCIA->value,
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
        $pedido->update([
            'estado_solicitud' => EstadoSolicitudPedido::PENDIENTE_GERENCIA,
        ]);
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

        $compras = Usuario::whereHas('tipoUsuario', function ($query) {
            $query->where('nombre', 'Compras');
        })->first();

        if (!$compras) {
            throw ValidationException::withMessages([
                'compras' => 'No se encontró al responsable de Compras.',
            ]);
        }

        $this->registrarAutorizacionPendiente(
            $pedido,
            $compras,
            'Compras'
        );
        $pedido->update([
            'estado_solicitud' => EstadoSolicitudPedido::ENVIADO_COMPRAS,
        ]);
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
        string $resultado
    ): void {
        $autorizaciones = Autorizacion::where('pedidos_id', $pedido->id)
            ->where('tipo_autorizacion', $tipoAutorizacion)
            ->where('resultado', 'Pendiente')
            ->lockForUpdate()
            ->get();

        foreach ($autorizaciones as $autorizacion) {
            $autorizacion->update([
                'proceso_autorizado' => true,
                'resultado' => $resultado,
                'fecha_autorizacion' => now()->format('d/m/Y H:i'),
            ]);
        }
    }

    private function respuestaTransicion(
        Request $request,
        Pedido $pedido,
        string $mensaje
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
                'data' => $pedido,
            ], 200);
        }

        return redirect()
            ->route('panel')
            ->with('success', $mensaje);
    }
}