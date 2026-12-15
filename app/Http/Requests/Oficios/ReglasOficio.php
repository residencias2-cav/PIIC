<?php

namespace App\Http\Requests\Oficios;

class ReglasOficio
{
    public static function generales(): array
    {
        return [
            'asunto' => [
                'required',
                'string',
                'max:200',
            ],

            'cuerpo' => [
                'required',
                'string',
            ],

            'tipo_oficio_id' => [
                'required',
                'integer',
                'exists:tipo_oficios,id',
            ],

            'estado_id' => [
                'required',
                'integer',
                'exists:estados,id',
            ],

            'observaciones' => [
                'nullable',
                'string',
                'max:200',
            ],

            'cargos_generales' => [
                'nullable',
                'string',
                'max:150',
            ],
        ];
    }

    public static function destinatarios(): array
    {
        return [
            'destinatarios' => [
                'required',
                'array',
                'min:1',
            ],

            'destinatarios.*' => [
                'required',
                'integer',
                'distinct',
                'exists:usuarios,id',
            ],
        ];
    }
}