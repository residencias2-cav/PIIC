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
    Contrato,
    Empresa,    
    LugarEmision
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

        $tiposOficio = TipoOficio::orderBy('nombre')->get();

        $estados = Estado::orderBy('nombre_estado')->get();

        $contratos = Contrato::orderBy('nombre')->get();

        $proveedores = Proveedor::orderBy('nombre')->get();

        $empresas = Empresa::orderBy('nombre')->get();

        $trabajadores = Trabajador::orderBy('nombre')
            ->orderBy('apellido_paterno')
            ->orderBy('apellido_materno')
            ->get();

        $usuariosDestinatarios = Usuario::query()
            ->whereNotNull('correo')
            ->where('correo', '<>', '')
            ->with('trabajador')
            ->orderBy('usuario')
            ->get();

        $siguienteFolio = $this->generarFolio();

        $fechaInicial = now()->toDateString();

        $pedidos = $this->pedidosAdjuntables();

        $lugaresEmision = LugarEmision::query()
            ->orderBy('estado')
            ->orderBy('municipio')
            ->get();

        return view('Oficios.Oficios.create', compact(
            'tiposOficio',
            'estados',
            'contratos',
            'proveedores',
            'empresas',
            'trabajadores',
            'usuariosDestinatarios',
            'siguienteFolio',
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
        $tiposOficio = TipoOficio::orderBy('nombre')->get();

        $estados = Estado::orderBy('nombre_estado')->get();

        $contratos = Contrato::orderBy('nombre')->get();

        $proveedores = Proveedor::orderBy('nombre')->get();

        $empresas = Empresa::orderBy('nombre')->get();

        $trabajadores = Trabajador::orderBy('nombre')
            ->orderBy('apellido_paterno')
            ->orderBy('apellido_materno')
            ->get();

        // Incluye los pedidos ya adjuntos aunque este usuario no los vea
        // normalmente (por ejemplo, adjuntados por el otro encargado).
        $pedidos = $this->pedidosAdjuntables()
            ->concat(
                Pedido::query()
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

        return view('Oficios.Oficios.edit', compact(
            'oficios',
            'tiposOficio',
            'estados',
            'contratos',
            'proveedores',
            'empresas',
            'trabajadores',
            'pedidos',
            'lugaresEmision'
        ));
    }


    /**
     * Genera el siguiente folio de oficio.
     */
    private function generarFolio(bool $bloquearRegistros = false): string
    {
        return app(OficioFolioService::class)->generar(
            Auth::user(),
            $bloquearRegistros
        );
    }

    /**
     * El tipo "general" no tiene formulario de detalle.
     * Acepta el nombre del seeder y el de bases ya existentes.
     */
    private function esOficioGeneral(TipoOficio $tipoOficio): bool
    {
        return in_array(
            $tipoOficio->nombre,
            ['Oficios generales', 'Oficio general'],
            true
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

        $permitidos = app(PedidoQueryService::class)
            ->consulta(Auth::user())
            ->whereIn('pedidos.id', $ids->all())
            ->pluck('pedidos.id');

        if ($permitidos->count() !== $ids->count()) {
            throw ValidationException::withMessages([
                'rutas.conceptos' =>
                    'Uno de los pedidos seleccionados no está disponible para tu perfil.',
            ]);
        }
    }

    /**
     * Pedidos que el usuario puede adjuntar a un oficio de rutas.
     */
    private function pedidosAdjuntables()
    {
        return app(PedidoQueryService::class)
            ->consulta(Auth::user())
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

        $this->validarPedidosAdjuntos($datos);
        
        $oficio = DB::transaction(function () use ($datos, $idsDestinatarios) {
            
            // Obtener el tipo de oficio seleccionado.
            $tipoOficio = TipoOficio::findOrFail(
                $datos['tipo_oficio_id']
                );
                
            $esOficioGeneral = $this->esOficioGeneral($tipoOficio);

            // Relacionar cada tipo con su formulario.
            $detalles = [
                'Oficios RepSe' => 'repse',
                'Oficios producto' => 'productos',
                'Oficios comisiones' => 'comisiones',
                'Oficios rutas' => 'rutas',
            ];

            $esOficioGeneral = $this->esOficioGeneral($tipoOficio);
            
            $campoDetalle = $detalles[$tipoOficio->nombre] ?? null;
            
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
                'folio' => $this->generarFolio(true),
                'fecha' => now()->toDateString(),
                'lugar_emision_id' => $lugarEmisionId,
                'created_by' => Auth::id(),
                'asunto' => $datos['asunto'],
                'cuerpo' => $datos['cuerpo'],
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

        // Relacionar cada tipo con su sección y relación.
        $tipos = [
        'Oficios RepSe' => [
            'campo' => 'repse',
            'relacion' => 'oficiosRepSe',
        ],

        'Oficios producto' => [
            'campo' => 'productos',
            'relacion' => 'oficiosProducto',
        ],

        'Oficios comisiones' => [
            'campo' => 'comisiones',
            'relacion' => 'oficiosComisiones',
        ],

        'Oficios rutas' => [
            'campo' => 'rutas',
            'relacion' => 'oficiosRutas',
        ],
    ];

        $configuracion = $tipos[$tipoOficio->nombre] ?? null;

        $esOficioGeneral = $this->esOficioGeneral($tipoOficio);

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
                $datos['nuevo_estado']
            );

            $datos['lugar_emision_id'] = $lugarEmisionId;
            // Actualizar los datos generales.
            $oficios->update($datos);

            // Relaciones de detalle del oficio.
            $relaciones = [
                'oficiosRepSe',
                'oficiosProducto',
                'oficiosComisiones',
                'oficiosRutas',
            ];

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
