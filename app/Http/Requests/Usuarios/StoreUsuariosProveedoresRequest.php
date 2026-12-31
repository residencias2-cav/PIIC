<?php

namespace App\Http\Requests\Usuarios;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreUsuariosProveedoresRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('administrar-usuarios') ?? false;
    }

    /**
     * El tipo de usuario no se captura: siempre es "Proveedor".
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'proveedor_id' => ['required', 'integer', 'exists:proveedors,id', 'unique:usuarios_proveedores,proveedor_id'],
            // También se compara con "usuarios" para que un nombre no se repita entre ambas cuentas.
            'usuario' => ['required', 'string', 'max:80', 'unique:usuarios_proveedores,usuario', 'unique:usuarios,usuario'],
            'correo' => ['required', 'email', 'max:50'],
            'contrasena' => ['required', 'string', 'min:8', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'proveedor_id.required' => 'Debes seleccionar un proveedor.',
            'proveedor_id.exists' => 'El proveedor seleccionado no existe.',
            'proveedor_id.unique' => 'Este proveedor ya tiene un usuario.',
            'usuario.required' => 'El nombre de usuario es obligatorio.',
            'usuario.unique' => 'Ya existe este nombre de usuario.',
            'correo.required' => 'El correo es obligatorio para la verificación en dos pasos.',
            'correo.email' => 'El correo no tiene un formato válido.',
            'contrasena.required' => 'La contraseña es obligatoria.',
            'contrasena.min' => 'La contraseña debe tener al menos 8 caracteres.',
        ];
    }
}
