<?php

namespace App\Http\Controllers\Api\Usuarios;

use App\Http\Controllers\Controller;
use App\Models\Usuarios\Usuario;
use App\Services\Usuarios\FirmaUsuarioService;
use Illuminate\Http\Request;
use App\Http\Requests\Usuarios\{
    StoreUsuarioRequest,
    UpdateUsuarioRequest
};
use App\Models\catalogos\Gerencia;
use Illuminate\Support\Facades\Auth;
use App\Models\Usuarios\Trabajador;

class UsuarioController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return response()->json([
            'data' => Usuario::all(),
        ], 200);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $usuario = Usuario::all();

        return response()->json([
            'status' => true,
            'data' => $usuario,
        ], 200);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreUsuarioRequest $request)
    {
        $datos = $request->validated();

        $trabajador = Trabajador::findOrFail(
            $datos['trabajador_id']
        );

        if (!$trabajador->gerencia_id) {
            return response()->json([
                'status' => false,
                'message' =>
                    'El trabajador seleccionado no tiene una gerencia asignada.',
            ], 422);
        }

        $datos['gerencia_id'] = $trabajador->gerencia_id;
        $datos['tipos_usuario_ch'] = Usuario::SISTEMA_COMPRAS;

        unset($datos['firma']);

        $usuario = Usuario::create($datos);

        return response()->json([
            'status' => true,
            'message' => 'Usuario registrado correctamente',
            'data' => $usuario,
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Usuario $usuario)
    {
        return response()->json([
            'status' => true,
            'data' => $usuario,
        ], 200);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Usuario $usuario)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateUsuarioRequest $request, Usuario $usuario)
    {
        $usuario->update($request->validated());

        return response()->json([
            'status' => true,
            'message' => 'Usuario actualizado correctamente',
            'data' => $usuario
        ], 200);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Usuario $usuario)
    {
        $usuario->delete();

        return response()->json([
            'status' => true,
            'message' => 'Usuario eliminado correctamente',
        ], 200);
    }

    /**
     * Mostrar todos los usuarios en una sola lista.
     */
    public function vistaIndex()
    {
        $usuarios = Usuario::with([
            'trabajador',
            'gerencia',
            'tipoUsuario',
        ])
            ->orderByDesc('id')
            ->get();

        return view('Usuarios.Usuario.index', compact('usuarios'));
    }

    /**
     * Mostrar formulario para registrar un usuario.
     */
    public function vistaCreate()
    {
        // Un trabajador solo puede tener un usuario: se ofrecen los que aún no lo tienen.
        $trabajadores = Trabajador::with('gerencia')
            ->whereNotIn(
                'id',
                Usuario::select('trabajador_id')
            )
            ->orderBy('nombre')
            ->get();
            
        $gerencias = Gerencia::select('id', 'nombre')->orderBy('nombre')->get();

        $tiposUsuario = \App\Models\Catalogos\TipoUsuario::orderBy('nombre')->get();

        return view('Usuarios.Usuario.create', compact(
            'trabajadores',
            'gerencias',
            'tiposUsuario'
        ));
    }

    /**
     * Guardar usuario desde el formulario web.
     */
    public function guardarWeb(StoreUsuarioRequest $request)
    {
        $datos = $request->safe()->except([
            'firma',
            'gerencia_id',
        ]);
        $trabajador = Trabajador::findOrFail(
            $datos['trabajador_id']
        );
        if (!$trabajador->gerencia_id) {
            return back()
                ->withErrors([
                    'trabajador_id' =>
                        'El trabajador seleccionado no tiene una gerencia asignada.',
                ])
                ->withInput();
        }
        $datos['gerencia_id'] = $trabajador->gerencia_id;
        // Toda cuenta creada aquí pertenece al sistema de Compras.
        $datos['tipos_usuario_ch'] = Usuario::SISTEMA_COMPRAS;
        $usuario = Usuario::create($datos);
        if ($request->hasFile('firma')) {
            app(FirmaUsuarioService::class)->guardar(
                $usuario,
                $request->file('firma')
            );
        }           
        return redirect()
            ->route('admin.usuarios.index')
            ->with(
                'success',
                'Usuario registrado correctamente.'
            );
    }

    /**
     * Mostrar información de un usuario.
     */
    public function vistaShow(Usuario $usuario)
    {
        $usuario->load([
            'trabajador',
            'gerencia',
            'tipoUsuario',
        ]);

        return view('Usuarios.Usuario.show', compact('usuario'));
    }

    /**
     * Mostrar formulario para editar un usuario.
     */
    public function vistaEdit(Usuario $usuario)
    {
        // El trabajador actual más los que aún no tienen usuario.
        $trabajadores = \App\Models\Usuarios\Trabajador::where(function ($consulta) use ($usuario) {
            $consulta->whereNotIn('id', Usuario::select('trabajador_id'))
                ->orWhere('id', $usuario->trabajador_id);
        })
            ->orderBy('nombre')
            ->get();

        $gerencias = \App\Models\Catalogos\Gerencia::orderBy('nombre')->get();

        $tiposUsuario = \App\Models\Catalogos\TipoUsuario::orderBy('nombre')->get();

        return view('Usuarios.Usuario.edit', compact(
            'usuario',
            'trabajadores',
            'gerencias',
            'tiposUsuario'
        ));
    }

    /**
     * Actualizar usuario desde el formulario web.
     */
    public function actualizarWeb(
        UpdateUsuarioRequest $request,
        Usuario $usuario
    ) {
        $datos = $request->safe()->except(['firma', 'quitar_firma']);

        // Contraseña vacía: se conserva la actual.
        if (blank($datos['contrasena'] ?? null)) {
            unset($datos['contrasena']);
        }

        $usuario->update($datos);

        $firmas = app(FirmaUsuarioService::class);

        if ($request->hasFile('firma')) {
            $firmas->guardar($usuario, $request->file('firma'));
        } elseif ($request->boolean('quitar_firma')) {
            $firmas->eliminar($usuario);
        }

        return redirect()
            ->route('admin.usuarios.show', $usuario)
            ->with('success', 'Usuario actualizado correctamente.');
    }
}