<?php

namespace App\Http\Requests\Compras;

use App\Models\Catalogos\TipoPedido;
use App\Models\Compras\Pedido;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePedidoRequest extends FormRequest
{
    /**
     * Determinar si el usuario está autorizado.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Reglas de validación.
     */
    public function rules(): array
    {
        $pedido = $this->route('pedido');

        $pedidoId = $pedido instanceof Pedido
            ? $pedido->getKey()
            : null;

        $tipoPedido = TipoPedido::find(
            $this->input('tipo_pedido_id')
        );

        $nombreTipoPedido = strtolower(
            trim($tipoPedido?->nombre ?? '')
        );

        $requierePartidas = $tipoPedido !== null;

        $rules = [

            // DATOS GENERALES
            'fecha' => [
                'required',
                'date',
            ],

            'tipo_pedido_id' => [
                'required',
                'integer',
                'exists:tipo_pedidos,id',
            ],

            'gerencia_id' => [
                'required',
                'integer',
                'exists:gerencias,id',
            ],

            'empresa_id' => [
                'required',
                'integer',
                'exists:empresas,id',
            ],

            'proyecto_id' => [
                'required',
                'integer',
                'exists:proyectos,id',
            ],

            'ubicacion_id' => [
                'required',
                'integer',
                'exists:ubicacions,id',
            ],

            'tipo_compra_id' => [
                'required',
                'integer',
                'exists:tipo_compras,id',
            ],

            /*
             * Los siguientes campos son exclusivos del proceso
             * de recepción de Gerencia de Compras.
             */
            'observaciones' => [
                'prohibited',
            ],

            'monto_credito' => [
                'prohibited',
            ],

            'monto' => [
                'prohibited',
            ],

            'enviar_a_gerencia' => [
                'sometimes',
                'boolean',
            ],

            'detalles_presente' => [
                'sometimes',
                'boolean',
            ],
        ];

        // ==========================================
        // PARTIDAS
        // ==========================================

        if ($requierePartidas) {

            $rules = array_merge($rules, [

                'detalles' => [
                    'sometimes',
                    'array',
                ],

                'detalles.*.id' => [
                    'nullable',
                    'integer',
                    'distinct',
                    Rule::exists('detalle_pedidos', 'id')->where(
                        fn ($query) => $query
                            ->where('pedido_id', $pedidoId)
                            ->whereNull('deleted_at')
                    ),
                ],

                'detalles.*.cantidad' => [
                    'required',
                    'integer',
                    'min:1',
                ],

                'detalles.*.unidad_id' => [
                    'required',
                    'integer',
                    'exists:unidads,id',
                ],

                'detalles.*.descripcion' => [
                    'required',
                    'string',
                    'max:100',
                ],

                'detalles.*.uso' => [
                    'required',
                    'string',
                ],

                'detalles.*.credito' => [
                    'required',
                    'boolean',
                ],

                'detalles.*.fecha_pago' => [
                    'required',
                    'date',
                ],

                'detalles.*.codigo' => [
                    'required',
                    'string',
                ],

            ]);

        } else {

            // No permitir partidas si el tipo no existe.
            $rules['detalles'] = [
                'prohibited',
            ];
        }

        return $rules;
    }

    /**
     * Mensajes personalizados.
     */
    public function messages(): array
    {
        return [

            // DATOS GENERALES
            'fecha.required' => 'El campo fecha es requerido.',
            'fecha.date' => 'La fecha no tiene un formato válido.',

            'tipo_pedido_id.required' => 'El campo tipo de pedido es requerido.',
            'tipo_pedido_id.exists' => 'El tipo de pedido seleccionado no existe.',

            'gerencia_id.required' => 'El campo gerencia es requerido.',
            'gerencia_id.exists' => 'La gerencia seleccionada no existe.',

            'empresa_id.required' => 'El campo empresa es requerido.',
            'empresa_id.exists' => 'La empresa seleccionada no existe.',

            'proyecto_id.required' => 'El campo proyecto es requerido.',
            'proyecto_id.exists' => 'El proyecto seleccionado no existe.',

            'ubicacion_id.required' => 'El campo ubicación es requerido.',
            'ubicacion_id.exists' => 'La ubicación seleccionada no existe.',

            'tipo_compra_id.required' => 'El campo tipo de compra es requerido.',
            'tipo_compra_id.exists' => 'El tipo de compra seleccionado no existe.',

            'observaciones.prohibited' => 'Las observaciones del pedido solamente pueden ser modificadas por Gerencia de Compras.',

            'monto.prohibited' => 'El monto solamente puede ser modificado por Gerencia de Compras.',

            'monto_credito.prohibited' => 'El monto de crédito solamente puede ser modificado por Gerencia de Compras.',

            // PARTIDAS
            'detalles.array' => 'Las partidas deben tener un formato válido.',

            'detalles.*.id.integer' => 'El identificador de la partida no es válido.',
            'detalles.*.id.distinct' => 'No puedes enviar una partida más de una vez.',
            'detalles.*.id.exists' => 'La partida seleccionada no pertenece a este pedido.',

            'detalles.*.cantidad.required' => 'La cantidad es requerida.',
            'detalles.*.cantidad.integer' => 'La cantidad debe ser un número entero.',
            'detalles.*.cantidad.min' => 'La cantidad debe ser mayor que cero.',

            'detalles.*.unidad_id.required' => 'Selecciona una unidad.',
            'detalles.*.unidad_id.exists' => 'La unidad seleccionada no existe.',

            'detalles.*.descripcion.required' => 'La descripción de la partida es requerida.',
            'detalles.*.descripcion.max' => 'La descripción no debe superar los 100 caracteres.',

            'detalles.*.uso.required' => 'El uso de la partida es requerido.',

            'detalles.*.credito.required' => 'Indica si la partida es a crédito.',
            'detalles.*.credito.boolean' => 'El valor de crédito no es válido.',

            'detalles.*.fecha_pago.required' => 'La fecha de pago es requerida.',
            'detalles.*.fecha_pago.date' => 'La fecha de pago no es válida.',

            'detalles.*.codigo.required' => 'El código de la partida es requerido.',
        ];
    }
}