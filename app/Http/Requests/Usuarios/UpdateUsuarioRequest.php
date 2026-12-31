<?php

namespace App\Http\Requests\Usuarios;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUsuarioRequest extends FormRequest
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
            'trabajador_id' => [
                'sometimes',
                'integer',
                'exists:trabajadors,id',
                Rule::unique('usuarios', 'trabajador_id')->ignore($this->route('usuario')),
            ],
            'gerencia_id' => ['sometimes', 'integer', 'exists:gerencias,id'],
            'usuario' => [
                'sometimes',
                'string',
                'max:20',
                Rule::unique('usuarios', 'usuario')->ignore($this->route('usuario')),
            ],
            'tipo_usuario_id' => ['sometimes', 'integer', 'exists:tipo_usuarios,id'],
            // Vacía = conservar la contraseña actual.
            'contrasena' => ['nullable', 'string', 'max:20'],
            'correo' => ['sometimes', 'string', 'max:50'],
            'password' => ['sometimes', 'string', 'max:255'],
            // Imagen escaneada de la firma (opcional) y opción para quitarla.
            'firma' => ['nullable', 'file', 'mimes:png,jpg,jpeg', 'max:2048'],
            'quitar_firma' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'trabajador_id.unique' => 'Este trabajador ya tiene un usuario.',
            'firma.mimes' => 'La firma debe ser una imagen PNG o JPG.',
            'firma.max' => 'La imagen de la firma no debe pesar más de 2 MB.',
        ];
    }
}
