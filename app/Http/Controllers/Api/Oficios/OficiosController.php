<?php
namespace App\Http\Controllers\Api\Oficios;

use App\Http\Controllers\Controller;
use App\Services\FolioService;

use App\Http\Requests\Oficios\StoreOficiosRequest;
use App\Http\Requests\Oficios\UpdateOficiosRequest;

use App\Models\Compras\Pedido;
use App\Models\Oficios\Oficios;
use App\Models\Oficios\OficiosRepse;
use App\Models\Oficios\OficiosProductos;
use App\Models\Oficios\OficiosComisiones;
use App\Models\Oficios\OficiosRutas;

use App\Models\Catalogos\{
    Estado,
    TipoOficio,
    Empresa,
    LugarEmision,
    Vehiculo
};

use App\Models\Proveedores\Proveedor;
use App\Models\Usuarios\Trabajador;
use App\Models\Usuarios\Usuario;
use App\Services\OficioCorreoService;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Auth;

use App\Services\Compras\PedidoQueryService;
use App\Services\Oficios\OficioFolioService;
use App\Services\Oficios\OficioRutaService;

class OficiosController extends Controller
{

    /**
     * Mostrar el listado de oficios.
     */
    public function vistaIndex()
    {
        Gate::authorize('viewAny', Oficios::class);

        $oficios = Oficios::with([
            'tipoOficio',
            'estado',
            'destinatarios.trabajador',
        ])->orderBy('id', 'desc')->get();

        return view('Oficios.Oficios.index', compact('oficios'));
    }

    /**
     * Mostrar el formulario para registrar un oficio.
     */
    public function vistaCreate()
    {
        Gate::authorize('create', Oficios::class);

        $tiposOficio = $this->tiposPermitidos();

        $estados = Estado::orderBy('nombre_estado')->get();

        $proveedores = Proveedor::orderBy('nombre')->get();

        $empresas = Empresa::orderBy('nombre')->get();

        $usuariosCompras = $this->usuariosCompras();

        $trabajadores = Trabajador::orderBy('nombre')
            ->orderBy('apellido_paterno')
            ->orderBy('apellido_materno')
            ->get();

        $vehiculos = $this->vehiculosDisponibles();

        $usuariosDestinatarios = Usuario::query()
            ->whereNotNull('correo')
            ->where('correo', '<>', '')
            ->with('trabajador')
            ->orderBy('usuario')
            ->get();

        // Estimaciones por tipo: el folio definitivo se asigna al guardar.
        $siguienteFolio = $this->generarFolio();
        $foliosPorTipo = $tiposOficio->mapWithKeys(
            fn (TipoOficio $tipo) => [$tipo->id => $this->generarFolio(false, $tipo)]
        );

        $fechaInicial = now()->toDateString();

        $pedidos = $this->pedidosAdjuntables();

        $lugaresEmision = LugarEmision::query()
            ->orderBy('estado')
            ->orderBy('municipio')
            ->get();

        return view('Oficios.Oficios.create', compact(
            'tiposOficio',
            'estados',
            'proveedores',
            'empresas',
            'usuariosCompras',
            'trabajadores',
            'vehiculos',
            'usuariosDestinatarios',
            'siguienteFolio',
            'foliosPorTipo',
            'fechaInicial',
            'lugaresEmision',
            'pedidos'
        ));
    }

    /**
     * Mostrar el formulario para editar un oficio.
     */
    
    public function vistaEdit(Oficios $oficios)
    {
        Gate::authorize('update', $oficios);

        // Catálogos
        $tiposOficio = $this->tiposPermitidos();

        $estados = Estado::orderBy('nombre_estado')->get();

        $proveedores = Proveedor::orderBy('nombre')->get();

        $empresas = Empresa::orderBy('nombre')->get();

        $usuariosCompras = $this->usuariosCompras();

        $trabajadores = Trabajador::orderBy('nombre')
            ->orderBy('apellido_paterno')
            ->orderBy('apellido_materno')
            ->get();

        // Incluye los pedidos ya adjuntos aunque este usuario no los vea
        // normalmente (por ejemplo, adjuntados por el otro encargado).
        $pedidos = $this->pedidosAdjuntables()
            ->concat(
                Pedido::query()
                    ->with('folioCompras:id,pedido_id,folio')
                    ->whereIn(
                        'id',
                        $oficios->oficiosRutas()->pluck('pedido_id')
                    )
                    ->get(['id', 'folio'])
            )
            ->unique('id')
            ->values();

        $lugaresEmision = LugarEmision::query()
            ->orderBy('estado')
            ->orderBy('municipio')
            ->get();

        // Cargar el oficio y sus detalles
        $oficios->load([
            'tipoOficio',
            'estado',
            'oficiosProducto',
            'oficiosRepSe',
            'oficiosRutas',
            'oficiosComisiones'
        ]);

        $vehiculos = $this->vehiculosDisponibles();

        return view('Oficios.Oficios.edit', compact(
            'oficios',
            'tiposOficio',
            'estados',
            'proveedores',
            'empresas',
            'usuariosCompras',
            'trabajadores',
            'vehiculos',
            'pedidos',
            'lugaresEmision'
        ));
    }


    /**
     * Vehículos activos para el oficio de comisión.
     */
    private function vehiculosDisponibles()
    {
        return Vehiculo::query()
            ->where('activo', true)
            ->orderBy('numero_economico')
            ->orderBy('marca')
            ->get();
    }

    /**
     * Usuarios de Compras: opciones para el contacto del contratante
     * (coordinador de Compras) en el contrato REPSE.
     */
    private function usuariosCompras()
    {
        return Usuario::query()
            ->whereHas('gerencia', fn ($consulta) => $consulta->where('code', 'GComp'))
            ->with('trabajador')
            ->orderBy('usuario')
            ->get();
    }

    /**
     * Tipos de oficio que el usuario puede elegir (los contratos son
     * exclusivos de Compras; ver OficiosPolicy::usarTipo).
     */
    private function tiposPermitidos()
    {
        return TipoOficio::orderBy('nombre')
            ->get()
            ->filter(fn (TipoOficio $tipo) => Gate::allows(
                'usarTipo',
                [Oficios::class, $tipo]
            ))
            ->values();
    }

    private function generarFolio(
        bool $bloquearRegistros = false,
        ?TipoOficio $tipo = null
    ): string {
        return app(OficioFolioService::class)->generar(
            Auth::user(),
            $bloquearRegistros,
            $tipo
        );
    }

    /**
     * Verifica que los pedidos adjuntos a los conceptos de ruta sean
     * pedidos que el usuario puede consultar.
     */
    private function validarPedidosAdjuntos(
        array $datos,
        array $yaAdjuntos = []
    ): void {
        // Los pedidos que el oficio ya tenía adjuntos siguen siendo válidos.
        $ids = collect($datos['rutas']['conceptos'] ?? [])
            ->pluck('pedido_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->reject(fn ($id) => in_array($id, $yaAdjuntos, true));

        if ($ids->isEmpty()) {
            return;
        }

        $permitidos = $this->consultaPedidosAdjuntables()
            ->whereIn('pedidos.id', $ids->all())
            ->pluck('pedidos.id');

        if ($permitidos->count() !== $ids->count()) {
            throw ValidationException::withMessages([
                'rutas.conceptos' =>
                    'Uno de los pedidos seleccionados no está disponible: debe estar recibido por Compras y ser visible para tu perfil.',
            ]);
        }
    }

    /**
     * Pedidos que se pueden adjuntar a un concepto de ruta: visibles para
     * el usuario y ya recibidos por Compras (tienen folio de Compras).
     */
    private function consultaPedidosAdjuntables()
    {
        return app(PedidoQueryService::class)
            ->consulta(Auth::user())
            ->whereHas('folioCompras');
    }

    private function pedidosAdjuntables()
    {
        return $this->consultaPedidosAdjuntables()
            ->with('folioCompras:id,pedido_id,folio')
            ->orderByDesc('id')
            ->get(['pedidos.id', 'pedidos.folio']);
    }

    /**
     * Crea el registro de detalle correspondiente al tipo de oficio.
     *
     * Cada tipo usa un campo de clave foránea distinto:
     * - repse y productos usan oficios_id
     * - comisiones y rutas usan oficio_id
     */
    private function crearDetalleOficio(
        Oficios $oficio,
        string $campoDetalle,
        array $detalle
    ): void {
        match ($campoDetalle) {
            'repse' => OficiosRepse::create(
                array_merge($detalle, ['oficio_id' => $oficio->id])
            ),
            'productos' => OficiosProductos::create(
                array_merge($detalle, ['oficios_id' => $oficio->id])
            ),
            'comisiones' => OficiosComisiones::create(
                array_merge($detalle, ['oficio_id' => $oficio->id])
            ),
            'rutas' => app(OficioRutaService::class)
                ->guardarConceptos($oficio, $detalle),
            default => null,
        };
    }

    /**
     * Listado en formato JSON.
     */
    public function index()
    {
        return response()->json([
            'data' => Oficios::all(),
        ], 200);
    }

    /**
     * Consulta en formato JSON.
     */
    public function create()
    {
        $oficios = Oficios::all();

        return response()->json([
            'status' => true,
            'data' => $oficios,
        ], 200);
    }

    /**
     * Guardar un nuevo oficio y su detalle correspondiente.
     */
    public function store(StoreOficiosRequest $request)
    {

        Gate::authorize('create', Oficios::class);
        $datos = $request->validated();
        $idsDestinatarios = array_values(array_unique(
            array_map('intval', $datos['destinatarios'])
        ));
        $destinatarios = Usuario::query()
            ->whereIn('id', $idsDestinatarios)
            ->whereNotNull('correo')
            ->where('correo', '<>', '')
            ->get();

        if (
            $destinatarios->count() !== count($idsDestinatarios)
            || $destinatarios->contains(
                fn (Usuario $usuario) => ! filter_var(
                    $usuario->correo,
                    FILTER_VALIDATE_EMAIL
                )
            )
        ) {
            throw ValidationException::withMessages([
                'destinatarios' => 'Selecciona destinatarios con un correo válido.',
            ]);
        }

        unset($datos['destinatarios']);

        // Los contratos solo los registra Compras.
        Gate::authorize(
            'usarTipo',
            [Oficios::class, TipoOficio::findOrFail($datos['tipo_oficio_id'])]
        );

        $this->validarPedidosAdjuntos($datos);
        
        $oficio = DB::transaction(function () use ($datos, $idsDestinatarios) {
            
            // Obtener el tipo de oficio seleccionado.
            $tipoOficio = TipoOficio::findOrFail(
                $datos['tipo_oficio_id']
                );
                
            $esOficioGeneral = $tipoOficio->esGeneral();

            // Arreglo del formulario con el detalle de este tipo.
            $campoDetalle = $tipoOficio->detalle()['campo'] ?? null;
            
            if (!$esOficioGeneral && (
                !$campoDetalle ||
                empty($datos[$campoDetalle]) ||
                !is_array($datos[$campoDetalle])
                )) {
                    throw ValidationException::withMessages([
                        'tipo_oficio_id' =>
                        'Debes completar el formulario correspondiente al tipo de oficio seleccionado.',
                ]);
            }
            
            $lugarEmisionId = $this->resolverLugarEmision($datos);

            // Crear el oficio principal.
            $oficio = Oficios::create([
                'folio' => $this->generarFolio(true, $tipoOficio),
                'fecha' => now()->toDateString(),
                'lugar_emision_id' => $lugarEmisionId,
                'created_by' => Auth::id(),
                'asunto' => $datos['asunto'],
                // Los contratos no usan cuerpo: el texto lo arma su PDF.
                'cuerpo' => $datos['cuerpo'] ?? '',
                'tipo_oficio_id' => $datos['tipo_oficio_id'],
                // El estado se captura al editar, después de enviado el oficio.
                'estado_id' => Estado::firstOrCreate(
                    ['nombre_estado' => 'En espera']
                )->id,
                'cargos_generales' => $datos['cargos_generales'] ?? '',
            ]);

            // Obtener únicamente los datos del detalle seleccionado.
            if (!$esOficioGeneral) {
                $detalle = $datos[$campoDetalle];

                $this->crearDetalleOficio(
                    $oficio,
                    $campoDetalle,
                    $detalle
                );
            }

            $oficio->destinatarios()->sync($idsDestinatarios);

            return $oficio;
        });

        $correoEnviado = app(OficioCorreoService::class)
            ->enviarPdf($oficio);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'message' => $correoEnviado
                    ? 'Oficio registrado y enviado a sus destinatarios.'
                    : 'El oficio se registró, pero no se pudo confirmar el envío a todos sus destinatarios.',
                'mail_sent' => $correoEnviado,
                'data' => $oficio->load('destinatarios'),
            ], 201);
        }

        $respuesta = redirect()
            ->route('oficios.index')
            ->with(
                'success',
                $correoEnviado
                    ? 'Oficio registrado y enviado a sus destinatarios.'
                    : 'El oficio se registró, pero no se pudo confirmar el envío a todos sus destinatarios.'
            );

        return $correoEnviado
            ? $respuesta
            : $respuesta->with(
                'warning',
                'Verifica con soporte qué destinatarios recibieron el correo antes de volver a enviarlo, para evitar duplicados.'
            );
    }

    /**
     * Mostrar un oficio.
     */
    public function show(Oficios $oficios)
    {
        return response()->json([
            'status' => true,
            'data' => $oficios
        ], 200);
    }

    /**
     * Método original de edición.
     */
    public function edit(Oficios $oficios)
    {
        return $this->vistaEdit($oficios);
    }

    /**
     * Eliminar lógicamente un oficio.
     */
    public function destroy(Request $request, Oficios $oficios)
    {
        Gate::authorize('delete', $oficios);

        $oficios->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'message' => 'Oficio eliminado correctamente.',
            ], 200);
        }

        return redirect()
            ->route('oficios.index')
            ->with(
                'success',
                'Oficio eliminado correctamente.'
            );
    }

    /**
     * Actualizar un oficio desde el formulario web.
     */
    
    public function update(
        UpdateOficiosRequest $request,
        Oficios $oficios
    ) {

        Gate::authorize('update', $oficios);
        $datos = $request->validated();

        $this->validarPedidosAdjuntos(
            $datos,
            $oficios->oficiosRutas()
                ->pluck('pedido_id')
                ->map(fn ($id) => (int) $id)
                ->all()
        );

        // Identificar el tipo de oficio seleccionado.
        $tipoOficio = TipoOficio::findOrFail($datos['tipo_oficio_id']);

        // No se puede cambiar a un contrato sin ser de Compras.
        Gate::authorize('usarTipo', [Oficios::class, $tipoOficio]);

        // Campo del formulario y relación del detalle de este tipo.
        $configuracion = $tipoOficio->detalle();

        $esOficioGeneral = $tipoOficio->esGeneral();

        if (!$esOficioGeneral && (
            !$configuracion ||
            empty($datos[$configuracion['campo']])
        )) {
            return back()
                ->withErrors([
                    'detalle' =>
                        'Debes completar los datos del tipo de oficio seleccionado.'
                ])
                ->withInput();
        }


        \Illuminate\Support\Facades\DB::transaction(function () use (
            $datos,
            $oficios,
            $configuracion,
            $esOficioGeneral
        ) {
            // Separar los datos generales de los datos de detalle.
            $lugarEmisionId = $this->resolverLugarEmision($datos);
            $detalle = $esOficioGeneral
                ? null
                : $datos[$configuracion['campo']];

            unset(
                $datos['folio'],
                $datos['fecha'],
                $datos['repse'],
                $datos['productos'],
                $datos['comisiones'],
                $datos['rutas'],
                $datos['nuevo_lugar'],
                $datos['nuevo_municipio'],
                $datos['nuevo_estado'],
                $datos['reenviar']
            );

            $datos['lugar_emision_id'] = $lugarEmisionId;
            // Los contratos no usan cuerpo (columna no nula).
            $datos['cuerpo'] = $datos['cuerpo'] ?? '';
            // Actualizar los datos generales.
            $oficios->update($datos);

            // Relaciones de detalle del oficio.
            $relaciones = TipoOficio::relacionesDetalle();

            foreach ($relaciones as $nombreRelacion) {

                $relacion = $oficios->{$nombreRelacion}();

                if (
                    !$esOficioGeneral &&
                    $nombreRelacion === $configuracion['relacion']
                ) {

                    // Rutas utiliza varios conceptos.
                    if ($nombreRelacion === 'oficiosRutas') {

                        app(OficioRutaService::class)
                            ->actualizarConceptos(
                                $oficios,
                                $detalle
                            );

                        continue;
                    }

                    // Los demás tipos conservan su funcionamiento.
                    $registro = $relacion->first();

                    if ($registro) {

                        $registro->update($detalle);

                        $relacion
                            ->where('id', '!=', $registro->id)
                            ->delete();

                    } else {

                        $relacion->create($detalle);
                    }

                } else {

                    // Conservar el comportamiento existente
                    // para los detalles que ya no corresponden.
                    $relacion->delete();
                }
            }
        });

        // "Guardar cambios y volver a enviar": reenvía el PDF actualizado
        // a los mismos destinatarios.
        if ($request->boolean('reenviar')) {
            $correoEnviado = app(OficioCorreoService::class)
                ->enviarPdf($oficios->fresh());

            $respuesta = redirect()
                ->route('oficios.index')
                ->with(
                    'success',
                    $correoEnviado
                        ? 'Oficio actualizado y enviado nuevamente a sus destinatarios.'
                        : 'El oficio se actualizó, pero no se pudo confirmar el envío a todos sus destinatarios.'
                );

            return $correoEnviado
                ? $respuesta
                : $respuesta->with(
                    'warning',
                    'Verifica con soporte qué destinatarios recibieron el correo antes de volver a enviarlo, para evitar duplicados.'
                );
        }

        return redirect()
            ->route('oficios.index')
            ->with('success', 'Oficio actualizado correctamente.');
    }

    private function resolverLugarEmision(array $datos): int
    {
        if (($datos['lugar_emision_id'] ?? null) !== 'nuevo') {
            return (int) $datos['lugar_emision_id'];
        }

        $municipio = trim($datos['nuevo_municipio']);
        $estado = trim($datos['nuevo_estado']);

        $lugar = LugarEmision::firstOrCreate([
            'municipio' => $municipio,
            'estado' => $estado,
        ]);

        return $lugar->id;
    }

}
