<?php
namespace App\Http\Requests\Compras;

use App\Models\Catalogos\TipoPedido;
use Illuminate\Foundation\Http\FormRequest;

class StorePedidoRequest extends FormRequest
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
        // Obtener el tipo de pedido seleccionado.
        $tipoPedido = TipoPedido::find($this->input('tipo_pedido_id'));

        $nombreTipo = strtolower(trim($tipoPedido?->nombre ?? ''));

        // Identificar el tipo de pedido.
        $esInterno = $nombreTipo === 'pedido interno';
        $requierePartidas = $tipoPedido !== null;

        $rules = [

            // DATOS GENERALES
            'fecha' => [
                'required',
                'date',
            ],

            'folio' => ['prohibited'],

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

            'observaciones' => [
                'required',
                'string',
                'max:200',
            ],

            'monto_credito' => [
                'required',
                'integer',
                'min:0',
            ],

            'monto' => [
                'required',
                'integer',
                'min:0',
            ],

            'enviar_a_gerencia' => [
                'sometimes',
                'boolean',
            ],
        ];


        // ==========================================
        // PEDIDO INTERNO
        // ==========================================

        if ($esInterno) {

            $rules = array_merge($rules, [

                'pedido_interno' => [
                    'required',
                    'array',
                ],

                'pedido_interno.tipo_servicio_id' => [
                    'required',
                    'integer',
                    'exists:tipo_servicios,id',
                ],

                'pedido_interno.descripcion' => [
                    'required',
                    'string',
                    'max:100',
                ],

                'pedido_interno.fecha_devolucion' => [
                    'required',
                    'date',
                ],

                'pedido_interno.fecha_entrega' => [
                    'required',
                    'date',
                ],

            ]);

        } else {

            // No permitir datos de pedido interno
            // cuando el tipo seleccionado sea diferente.
            $rules['pedido_interno'] = [
                'prohibited',
            ];
        }


        // Las partidas son opcionales; las enviadas deben estar completas.

        if ($requierePartidas) {

            $rules = array_merge($rules, [

                'detalles' => [
                    'sometimes',
                    'array',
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

        // PROVEEDOR: obligatorio salvo en pedidos internos y de almacén,
        // donde por ahora no se captura.
        $sinProveedor = $tipoPedido === null
            || in_array($nombreTipo, [
                'pedido interno',
                'pedido almacen',
                'pedido almacén',
            ], true);

        $rules['proveedor_id'] = $sinProveedor
            ? ['prohibited']
            : ['required', 'integer', 'exists:proveedors,id'];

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

            'observaciones.required' => 'El campo observaciones es requerido.',
            'observaciones.max' => 'Las observaciones no deben superar los 200 caracteres.',

            'monto_credito.required' => 'El campo monto del crédito es requerido.',
            'monto_credito.integer' => 'El monto del crédito debe ser un número entero.',
            'monto_credito.min' => 'El monto del crédito no puede ser negativo.',

            'monto.required' => 'El campo monto es requerido.',
            'monto.integer' => 'El monto debe ser un número entero.',
            'monto.min' => 'El monto no puede ser negativo.',

            'proveedor_id.required' => 'El campo proveedor es requerido.',
            'proveedor_id.exists' => 'El proveedor seleccionado no existe.',
            'proveedor_id.prohibited' => 'Este tipo de pedido no lleva proveedor.',


            // PEDIDO INTERNO
            'pedido_interno.required' => 'La información del pedido interno es requerida.',
            'pedido_interno.array' => 'La información del pedido interno no tiene un formato válido.',

            'pedido_interno.tipo_servicio_id.required' => 'Selecciona un tipo de servicio.',
            'pedido_interno.tipo_servicio_id.exists' => 'El tipo de servicio seleccionado no existe.',

            'pedido_interno.descripcion.required' => 'La descripción del pedido interno es requerida.',
            'pedido_interno.descripcion.max' => 'La descripción no debe superar los 100 caracteres.',

            'pedido_interno.fecha_devolucion.required' => 'La fecha de devolución es requerida.',
            'pedido_interno.fecha_devolucion.date' => 'La fecha de devolución no es válida.',

            'pedido_interno.fecha_entrega.required' => 'La fecha de entrega es requerida.',
            'pedido_interno.fecha_entrega.date' => 'La fecha de entrega no es válida.',


            // PARTIDAS
            'detalles.array' => 'Las partidas deben tener un formato válido.',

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

    /**
     * Preparar datos antes de validar.
     */
    protected function prepareForValidation(): void
    {
        $this->replace(
            $this->except(['folio', 'estado_id'])
        );
    }
}