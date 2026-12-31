<?php

namespace App\Http\Controllers\Api\Usuarios;

use App\Http\Controllers\Controller;
use App\Http\Requests\Usuarios\{
    StoreUsuariosProveedoresRequest,
    UpdateUsuariosProveedoresRequest
};
use App\Models\Catalogos\TipoUsuario;
use App\Models\Proveedores\Proveedor;
use App\Models\Usuarios\UsuariosProveedores;

/**
 * Cuentas de acceso de los proveedores. Las crea el administrador a partir de
 * un proveedor que Compras ya registró.
 */
class UsuariosProveedoresController extends Controller
{
    public function vistaIndex()
    {
        $proveedores = Proveedor::with(['usuariosProveedores', 'datosProveedor'])
            ->orderBy('nombre')
            ->get();

        return view('Usuarios.UsuarioProveedor.index', compact('proveedores'));
    }

    public function vistaCreate()
    {
        $proveedores = Proveedor::with('datosProveedor')
            ->whereDoesntHave('usuariosProveedores')
            ->orderBy('nombre')
            ->get();

        return view('Usuarios.UsuarioProveedor.create', compact('proveedores'));
    }

    public function store(StoreUsuariosProveedoresRequest $request)
    {
        $datos = $request->validated();
        $datos['tipo_usuario_id'] = TipoUsuario::firstOrCreate(['nombre' => 'Proveedor'])->id;

        UsuariosProveedores::create($datos);

        return redirect()
            ->route('admin.usuarios_proveedores.index')
            ->with('success', 'Usuario del proveedor registrado correctamente.');
    }

    public function vistaEdit(UsuariosProveedores $usuario_proveedor)
    {
        $usuario_proveedor->load('proveedor');

        return view('Usuarios.UsuarioProveedor.edit', [
            'cuenta' => $usuario_proveedor,
        ]);
    }

    public function update(
        UpdateUsuariosProveedoresRequest $request,
        UsuariosProveedores $usuario_proveedor
    ) {
        $datos = $request->validated();

        // Contraseña vacía: se conserva la actual.
        if (blank($datos['contrasena'] ?? null)) {
            unset($datos['contrasena']);
        }

        $datos['email_2fa_enabled'] = $request->boolean('email_2fa_enabled');

        $usuario_proveedor->update($datos);

        return redirect()
            ->route('admin.usuarios_proveedores.index')
            ->with('success', 'Usuario del proveedor actualizado correctamente.');
    }
}
