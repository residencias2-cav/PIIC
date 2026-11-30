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
    /**
 * Mostrar pedidos mediante API.
 */
    public function index(): JsonResponse
    {
        Gate::authorize(
            'viewAny',
            Pedido::class
        );

        $pedidos = $this
            ->consultaPedidosPermitidos()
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
    /**
 * Mostrar la vista principal de pedidos.
 */
    public function vistaIndex()
    {
        Gate::authorize(
            'viewAny',
            Pedido::class
        );

        $pedidos = $this
            ->consultaPedidosPermitidos()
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

        return view(
            'Compras.Pedido.index',
            compact('pedidos')
        );
    }

    /**
     * Mostrar formulario de registro.
     */
    public function vistaCreate()
    {
        Gate::authorize(
            'create',
            Pedido::class
        );

        /** @var Usuario $usuario */
        $usuario = Auth::user();

        $tiposPedido = TipoPedido::orderBy('nombre')->get();

        /*
        * Sólo se envía al formulario la gerencia
        * del usuario autenticado.
        */
        $gerencias = Gerencia::whereKey(
            $usuario->gerencia_id
        )->get();

        $empresas = Empresa::orderBy('nombre')->get();

        $proyectos = Proyecto::orderBy('nombre')->get();

        $ubicaciones = Ubicacion::orderBy('nombre')->get();

        $tiposCompra = TipoCompra::orderBy('nombre')->get();

        $estados = Estado::orderBy(
            'nombre_estado'
        )->get();

        $unidades = Unidad::orderBy('nombre')->get();

        $tiposServicio = TipoServicio::orderBy(
            'nombre'
        )->get();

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
    /**
 * Mostrar formulario de edición.
 */
    public function vistaEdit(Pedido $pedido)
    {
        Gate::authorize(
            'update',
            $pedido
        );

        $tiposPedido = TipoPedido::orderBy('nombre')->get();

        $gerencias = Gerencia::whereKey(
            Auth::user()->gerencia_id
        )->get();

        $empresas = Empresa::orderBy('nombre')->get();

        $proyectos = Proyecto::orderBy('nombre')->get();

        $ubicaciones = Ubicacion::orderBy('nombre')->get();

        $tiposCompra = TipoCompra::orderBy('nombre')->get();

        $estados = Estado::orderBy(
            'nombre_estado'
        )->get();

        $unidades = Unidad::orderBy('nombre')->get();

        $tiposServicio = TipoServicio::orderBy(
            'nombre'
        )->get();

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

    /**
     * Mostrar los pedidos mediante API.
     */
    public function create(): JsonResponse
    {
        Gate::authorize(
            'create',
            Pedido::class
        );

        /** @var Usuario $usuario */
        $usuario = Auth::user();

        return response()->json([
            'status' => true,
            'data' => [
                'tipos_pedido' =>
                    TipoPedido::orderBy('nombre')->get(),

                'gerencia' =>
                    Gerencia::findOrFail(
                        $usuario->gerencia_id
                    ),

                'empresas' =>
                    Empresa::orderBy('nombre')->get(),

                'proyectos' =>
                    Proyecto::orderBy('nombre')->get(),

                'ubicaciones' =>
                    Ubicacion::orderBy('nombre')->get(),

                'tipos_compra' =>
                    TipoCompra::orderBy('nombre')->get(),

                'estados' =>
                    Estado::orderBy('nombre_estado')->get(),

                'unidades' =>
                    Unidad::orderBy('nombre')->get(),

                'tipos_servicio' =>
                    TipoServicio::orderBy('nombre')->get(),
            ],
        ], 200);
    }

    /**
     * Registrar un pedido.
     *
     * Pedido general:
     * Guarda únicamente en pedidos.
     *
     * Pedido interno:
     * Guarda en pedidos y pedido_internos.
     *
     * Pedido ALM:
     * Guarda en pedidos y detalle_pedidos.
     */
    /**
 * Registrar un pedido.
 */
    public function store(StorePedidoRequest $request)
    {
        Gate::authorize(
            'create',
            Pedido::class
        );

        /** @var Usuario $usuario */
        $usuario = Auth::user();

        $pedido = DB::transaction(
            function () use ($request, $usuario) {

                $datos = $request->validated();

                $pedidoInterno =
                    $datos['pedido_interno'] ?? null;

                $detalles =
                    $datos['detalles'] ?? null;

                unset(
                    $datos['pedido_interno'],
                    $datos['detalles']
                );

                /*
                * Estos datos no se confían al formulario.
                */
                $datos['created_by'] = $usuario->id;

                $datos['gerencia_id'] =
                    $usuario->gerencia_id;

                $datos['estado_solicitud'] =
                    EstadoSolicitudPedido::BORRADOR;

                $pedido = Pedido::create($datos);

                if ($pedidoInterno !== null) {
                    $pedido->pedidosInternos()->create(
                        $pedidoInterno
                    );
                }

                if ($detalles !== null) {
                    foreach ($detalles as $detalle) {
                        $pedido->detallesPedido()->create(
                            $detalle
                        );
                    }
                }

                return $pedido;
            }
        );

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
                'message' =>
                    'Pedido registrado correctamente.',
                'data' => $pedido,
            ], 201);
        }

        return redirect()
            ->route('pedido.index')
            ->with(
                'success',
                'Pedido registrado correctamente.'
            );
    }

    /**
     * Mostrar un pedido específico.
     */
    /**
 * Mostrar un pedido específico.
 */
    public function show(Pedido $pedido): JsonResponse
    {
        Gate::authorize(
            'view',
            $pedido
        );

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
     * Mostrar formulario de edición.
     */
    /**
 * Obtener un pedido para edición mediante API.
 */
    public function edit(Pedido $pedido): JsonResponse
    {
        Gate::authorize(
            'update',
            $pedido
        );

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
    /**
 * Actualizar un pedido.
 */
    public function update(
        UpdatePedidoRequest $request,
        Pedido $pedido
    ) {
        Gate::authorize(
            'update',
            $pedido
        );

        $datos = $request->validated();

        /*
        * No se permite modificar estos campos
        * mediante la operación CRUD normal.
        */
        unset(
            $datos['created_by'],
            $datos['gerencia_id'],
            $datos['estado_solicitud']
        );

        $pedido->update($datos);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'message' =>
                    'Pedido actualizado correctamente.',
                'data' => $pedido->fresh(),
            ], 200);
        }

        return redirect()
            ->route('pedido.index')
            ->with(
                'success',
                'Pedido actualizado correctamente.'
            );
    }

    /**
     * Eliminar un pedido.
     */
    /**
 * Eliminar un pedido.
 */
    public function destroy(
        Request $request,
        Pedido $pedido
    ) {
        Gate::authorize(
            'delete',
            $pedido
        );

        $pedido->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'message' =>
                    'Pedido eliminado correctamente.',
            ], 200);
        }

        return redirect()
            ->route('pedido.index')
            ->with(
                'success',
                'Pedido eliminado correctamente.'
            );
    }

    /**
 * Construye la consulta de pedidos visibles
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
            return $consulta->whereIn(
                'estado_solicitud',
                [
                    EstadoSolicitudPedido::ENVIADO_COMPRAS->value,
                    EstadoSolicitudPedido::EN_PROCESO->value,
                    EstadoSolicitudPedido::ATENDIDO->value,
                    EstadoSolicitudPedido::RECHAZADO_COMPRAS->value,
                ]
            );
        }

        abort(403, 'No tienes permiso para consultar pedidos.');
    }

<<<<<<< HEAD
    /**
 * Construir la respuesta de una transición
 * del flujo de Pedidos.
 */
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
            ->with(
                'success',
                $mensaje
            );
    }
    /**
 * El Supervisor confirma que el Pedido
 * está listo para revisión de Gerencia.
 */
    public function enviarARevision(
        Request $request,
        Pedido $pedido
    ): JsonResponse|RedirectResponse {
        Gate::authorize(
            'enviarARevision',
            $pedido
        );

        $pedido->update([
            'estado_solicitud' =>
                EstadoSolicitudPedido::PENDIENTE_GERENCIA,
        ]);

        return $this->respuestaTransicion(
            request: $request,
            pedido: $pedido,
            mensaje:
                'El pedido quedó pendiente de revisión gerencial.'
        );
    }

    /**
 * Autorizar el Pedido por parte del
 * Gerente de la misma gerencia.
 */
    public function autorizar(
        Request $request,
        Pedido $pedido
    ): JsonResponse|RedirectResponse {
        Gate::authorize(
            'autorizar',
            $pedido
        );

        $pedido->update([
            'estado_solicitud' =>
                EstadoSolicitudPedido::AUTORIZADO_GERENCIA,
        ]);

        return $this->respuestaTransicion(
            request: $request,
            pedido: $pedido,
            mensaje:
                'El pedido fue autorizado por Gerencia.'
        );
    }

    /**
 * Rechazar el Pedido por parte de Gerencia.
 *
 * El Supervisor podrá corregir el Pedido
 * y solicitar nuevamente su revisión.
 */
    public function rechazar(
        Request $request,
        Pedido $pedido
    ): JsonResponse|RedirectResponse {
        Gate::authorize(
            'rechazar',
            $pedido
        );

        $pedido->update([
            'estado_solicitud' =>
                EstadoSolicitudPedido::RECHAZADO_GERENCIA,
        ]);

        return $this->respuestaTransicion(
            request: $request,
            pedido: $pedido,
            mensaje:
                'El pedido fue rechazado por Gerencia y quedó disponible para corrección.'
        );
    }

    /**
 * El Supervisor confirma el Pedido autorizado
 * y lo habilita para revisión de Compras.
 */
    public function enviarACompras(
        Request $request,
        Pedido $pedido
    ): JsonResponse|RedirectResponse {
        Gate::authorize(
            'enviarACompras',
            $pedido
        );

        $pedido->update([
            'estado_solicitud' =>
                EstadoSolicitudPedido::ENVIADO_COMPRAS,
        ]);

        return $this->respuestaTransicion(
            request: $request,
            pedido: $pedido,
            mensaje:
                'El pedido quedó disponible para revisión de Compras.'
        );
    }

    /**
 * Compras confirma que el Pedido
 * puede realizarse.
 */
    public function autorizarCompras(
        Request $request,
        Pedido $pedido
    ): JsonResponse|RedirectResponse {
        Gate::authorize(
            'autorizarCompras',
            $pedido
        );

        $pedido->update([
            'estado_solicitud' =>
                EstadoSolicitudPedido::EN_PROCESO,
        ]);

        return $this->respuestaTransicion(
            request: $request,
            pedido: $pedido,
            mensaje:
                'El pedido fue autorizado por Compras y quedó en proceso.'
        );
    }

    /**
 * Compras rechaza definitivamente el Pedido.
 *
 * Este Pedido permanecerá visible, pero ya
 * no podrá editarse ni reenviarse.
 */
    public function rechazarCompras(
        Request $request,
        Pedido $pedido
    ): JsonResponse|RedirectResponse {
        Gate::authorize(
            'rechazarCompras',
            $pedido
        );

        $pedido->update([
            'estado_solicitud' =>
                EstadoSolicitudPedido::RECHAZADO_COMPRAS,
        ]);

        return $this->respuestaTransicion(
            request: $request,
            pedido: $pedido,
            mensaje:
                'El pedido fue rechazado definitivamente por Compras.'
        );
=======
    public function enviarAGerencia(Pedido $pedido)
    {
        Gate::authorize('enviarAGerencia', $pedido);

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

        DB::transaction(function () use ($pedido, $gerente) {
            $pendiente = Autorizacion::where('pedidos_id', $pedido->id)
                ->where('tipo_autorizacion', 'Gerencia')
                ->where('resultado', 'Pendiente')
                ->exists();

            if ($pendiente) {
                throw ValidationException::withMessages([
                    'pedido' => 'Este pedido ya tiene una autorización pendiente de Gerencia.',
                ]);
            }

            Autorizacion::create([
                'usuarios_id' => $gerente->id,
                'pedidos_id' => $pedido->id,
                'proceso_autorizado' => false,
                'tipo_autorizacion' => 'Gerencia',
                'resultado' => 'Pendiente',
                'fecha_autorizacion' => '',
                'observaciones' => '',
            ]);

            $pedido->update([
                'estado_solicitud' => EstadoSolicitudPedido::PENDIENTE_GERENCIA,
            ]);
        });

        return redirect()
            ->route('pedido.index')
            ->with('success', 'El pedido fue enviado al gerente responsable.');
    }

    public function confirmarPedido(Pedido $pedido)
    {
        Gate::authorize('confirmarSupervisor', $pedido);

        $compras = Usuario::whereHas('tipoUsuario', function ($query) {
            $query->where('nombre', 'Compras');
        })->first();

        if (!$compras) {
            throw ValidationException::withMessages([
                'compras' => 'No se encontró al responsable de Compras.',
            ]);
        }

        DB::transaction(function () use ($pedido, $compras) {
            $pendiente = Autorizacion::where('pedidos_id', $pedido->id)
                ->where('tipo_autorizacion', 'Compras')
                ->where('resultado', 'Pendiente')
                ->exists();

            if ($pendiente) {
                throw ValidationException::withMessages([
                    'pedido' => 'Este pedido ya fue enviado a Compras.',
                ]);
            }

            Autorizacion::create([
                'usuarios_id' => $compras->id,
                'pedidos_id' => $pedido->id,
                'proceso_autorizado' => false,
                'tipo_autorizacion' => 'Compras',
                'resultado' => 'Pendiente',
                'fecha_autorizacion' => '',
                'observaciones' => '',
            ]);

            $pedido->update([
                'estado_solicitud' => EstadoSolicitudPedido::ENVIADO_COMPRAS,
            ]);
        });

        return redirect()
            ->route('pedido.index')
            ->with('success', 'El pedido fue confirmado y enviado a Compras.');
>>>>>>> 128721a46f4cae22c54fdeac9c0c3c40b1aacb47
    }
}