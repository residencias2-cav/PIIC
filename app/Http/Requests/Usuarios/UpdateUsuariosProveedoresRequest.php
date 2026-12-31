<?php

namespace App\Http\Requests\Usuarios;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUsuariosProveedoresRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('administrar-usuarios') ?? false;
    }

    /**
     * El proveedor no se cambia: la cuenta queda ligada a él.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $cuenta = $this->route('usuario_proveedor');

        return [
            'usuario' => [
                'required', 'string', 'max:80',
                Rule::unique('usuarios_proveedores', 'usuario')->ignore($cuenta),
                'unique:usuarios,usuario',
            ],
            'correo' => ['required', 'email', 'max:50'],
            // Vacía: se conserva la contraseña actual.
            'contrasena' => ['nullable', 'string', 'min:8', 'max:255'],
            'email_2fa_enabled' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'usuario.required' => 'El nombre de usuario es obligatorio.',
            'usuario.unique' => 'Ya existe este nombre de usuario.',
            'correo.required' => 'El correo es obligatorio para la verificación en dos pasos.',
            'correo.email' => 'El correo no tiene un formato válido.',
            'contrasena.min' => 'La contraseña debe tener al menos 8 caracteres.',
        ];
    }
}
