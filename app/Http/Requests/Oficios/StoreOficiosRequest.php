<?php
namespace App\Http\Requests\Oficios;

use Illuminate\Foundation\Http\FormRequest;

class StoreOficiosRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [

            // INFORMACIÓN GENERAL

            'asunto' => ['required', 'string', 'max:200'],
            ...ReglasOficio::cuerpo(
                \App\Models\Catalogos\TipoOficio::find($this->input('tipo_oficio_id'))
            ),

            'tipo_oficio_id' => [
                'required',
                'integer',
                'exists:tipo_oficios,id'
            ],

            'destinatarios' => ['required', 'array', 'min:1'],
            'destinatarios.*' => [
                'required',
                'integer',
                'distinct',
                'exists:usuarios,id',
            ],

            // LUGAR DE EMISIÓN

            'lugar_emision_id' => [
                'required',
                function ($attribute, $value, $fail) {
                    if (
                        $value !== 'nuevo' &&
                        !\App\Models\Catalogos\LugarEmision::whereKey($value)->exists()
                    ) {
                        $fail('Selecciona un lugar de emisión válido.');
                    }
                },
            ],

            'nuevo_lugar' => ['required', 'boolean'],

            'nuevo_municipio' => [
                'required_if:lugar_emision_id,nuevo',
                'nullable',
                'string',
                'max:100',
            ],

            'nuevo_estado' => [
                'required_if:lugar_emision_id,nuevo',
                'nullable',
                'string',
                'max:100',
            ],

            // CONTRATOS (REPSE y compraventa)

            ...ReglasOficio::repse(),
            ...ReglasOficio::compraventa(),


            // DETALLE COMISIONES

            ...ReglasOficio::comisiones(),

            // DETALLE RUTAS

            'rutas' => ['nullable', 'array'],
            'rutas.ruta' => [ 'required_with:rutas', 'string', 'max:100',],
            'rutas.trabajador_id' => [ 'required_with:rutas', 'integer', 'exists:trabajadors,id',],
            'rutas.conceptos' => ['required_with:rutas','array','min:1',],
            'rutas.conceptos.*.tipo' => ['required','in:aviso ordinario,aviso de requisicion,solicitud de anticipo',],
            'rutas.conceptos.*.pedido_id' => ['required','integer','exists:pedidos,id',],
            'rutas.conceptos.*.carta_porte' => [ 'required','in:Si,No',], 
            'rutas.conceptos.*.factura' => ['required','boolean',],
            'rutas.conceptos.*.no_recoleccion' => ['required','integer','min:0',],
            'rutas.conceptos.*.observaciones' => ['nullable','string','max:100',],
            'rutas.conceptos.*.recoleccion_completa' => ['nullable','boolean',],
        ];
    }

    public function messages(): array
    {
        return [
            'asunto.required' => 'El asunto del oficio es obligatorio.',
            'cuerpo.required' => 'El cuerpo del oficio es obligatorio.',
            'tipo_oficio_id.required' => 'Debes seleccionar un tipo de oficio.',
            'tipo_oficio_id.exists' => 'El tipo de oficio seleccionado no existe.',
            ...ReglasOficio::mensajesContratos(),
        ];
    }
}
