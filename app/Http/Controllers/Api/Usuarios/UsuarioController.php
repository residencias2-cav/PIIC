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
        $usuario = Usuario::create($request->validated());

        return response()->json([
            'status' => true,
            'message' => 'Usuario registrado correctamente',
            'data' => $usuario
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
        $trabajadores = \App\Models\Usuarios\Trabajador::orderBy('nombre')->get();

        $gerencias = \App\Models\Catalogos\Gerencia::orderBy('nombre')->get();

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
        $datos = $request->safe()->except(['firma']);

        $usuario = Usuario::create($datos);

        if ($request->hasFile('firma')) {
            app(FirmaUsuarioService::class)->guardar(
                $usuario,
                $request->file('firma')
            );
        }

        return redirect()
            ->route('admin.usuarios.index')
            ->with('success', 'Usuario registrado correctamente.');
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
        $trabajadores = \App\Models\Usuarios\Trabajador::orderBy('nombre')->get();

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