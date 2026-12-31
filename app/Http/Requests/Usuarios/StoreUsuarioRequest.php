<?php

namespace App\Http\Requests\Usuarios;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreUsuarioRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            //
            'trabajador_id' => ['required', 'integer', 'exists:trabajadors,id', 'unique:usuarios,trabajador_id'],
            'usuario' => ['required', 'string', 'max:20', 'unique:usuarios,usuario'],
            'tipo_usuario_id' => ['required', 'integer', 'exists:tipo_usuarios,id'],
            // "tipos_usuario_ch" no se captura: el controlador lo fija con
            // Usuario::SISTEMA_COMPRAS. "password" (campo heredado, sin uso)
            // queda en NULL.
            'contrasena' => ['required', 'string', 'max:20'],
            'correo' => ['required', 'email', 'max:50'],
            'password' => ['nullable', 'string', 'max:255'],
            // Imagen escaneada de la firma (opcional).
            'firma' => ['nullable', 'file', 'mimes:png,jpg,jpeg', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'trabajador_id.required' => 'Debe seleccionar un trabajador.',
            'trabajador_id.exists' => 'El trabajador seleccionado no existe.',
            'trabajador_id.unique' => 'Este trabajador ya tiene un usuario.',

            'usuario.required' => 'El usuario es obligatorio.',
            'usuario.unique' => 'Ya existe este usuario.',
            'contrasena.required' => 'La contraseña es obligatoria.',

            'tipo_usuario_id.required' => 'Debe seleccionar un tipo de usuario.',
            'tipo_usuario_id.exists' => 'El tipo de usuario seleccionado no existe.',


            'correo.required' => 'El correo es obligatorio.',
            'password.required' => 'La contraseña del correo es obligatoria.',

            'firma.mimes' => 'La firma debe ser una imagen PNG o JPG.',
            'firma.max' => 'La imagen de la firma no debe pesar más de 2 MB.',

            'twofa_code.required' => 'El código 2FA es obligatorio.',
            'twofa_attempts.required' => 'El número de intentos del 2FA es obligatorio.',
        ];
    }
}
