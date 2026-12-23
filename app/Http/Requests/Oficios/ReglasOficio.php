<?php

namespace App\Http\Requests\Oficios;

use App\Models\Catalogos\TipoOficio;
use App\Models\Oficios\OficiosProductos;
use Illuminate\Validation\Rule;

/**
 * Reglas de validación compartidas por StoreOficiosRequest y
 * UpdateOficiosRequest.
 */
class ReglasOficio
{
    /**
     * El cuerpo no aplica a contratos ni comisiones: su texto lo arma el PDF.
     */
    public static function cuerpo(?TipoOficio $tipo): array
    {
        return [
            'cuerpo' => $tipo && ! $tipo->usaCuerpo()
                ? ['nullable', 'string']
                : ['required', 'string'],
        ];
    }

    /**
     * Oficio de comisión (arreglo "comisiones" del formulario).
     */
    public static function comisiones(): array
    {
        return [
            'comisiones' => ['nullable', 'array'],

            'comisiones.trabajador_id' => ['required_with:comisiones', 'integer', 'exists:trabajadors,id'],
            'comisiones.vehiculo_id' => [
                'required_with:comisiones',
                'integer',
                Rule::exists('vehiculos', 'id')->where('activo', true),
            ],
            'comisiones.comision' => ['required_with:comisiones', 'string', 'max:2000'],
            'comisiones.ciudad_destino' => ['required_with:comisiones', 'string', 'max:150'],

            // Oficio que solicita la comisión.
            'comisiones.oficio_solicitante' => ['required_with:comisiones', 'string', 'max:100'],
            'comisiones.emite_oficio' => ['required_with:comisiones', 'string', 'max:150'],
            'comisiones.fecha_oficio' => ['required_with:comisiones', 'date'],

            'comisiones.fecha_hora_inicio' => ['required_with:comisiones', 'date'],
            'comisiones.fecha_hora_termino' => ['required_with:comisiones', 'date', 'after_or_equal:comisiones.fecha_hora_inicio'],
            'comisiones.dias' => ['required_with:comisiones', 'integer', 'min:1', 'max:365'],
        ];
    }

    /**
     * Contrato de compraventa (arreglo "productos" del formulario).
     */
    public static function compraventa(): array
    {
        $anticipo = 'required_if:productos.factura,' . OficiosProductos::PAGO_ANTICIPO;

        return [
            'productos' => ['nullable', 'array'],

            'productos.empresa_id' => ['required_with:productos', 'integer', 'exists:empresas,id'],
            'productos.proveedor_id' => ['required_with:productos', 'integer', 'exists:proveedors,id'],
            'productos.productos' => ['required_with:productos', 'string', 'max:2000'],
            'productos.monto_total' => ['required_with:productos', 'numeric', 'min:0'],
            'productos.iva' => ['required_with:productos', 'numeric', 'min:0', 'max:100'],
            'productos.factura' => ['required_with:productos', Rule::in(OficiosProductos::TIPOS_PAGO)],
            'productos.monto' => ['required_with:productos', 'numeric', 'min:0'],
            'productos.folio_factura' => ['required_with:productos', 'string', 'max:20'],
            'productos.fecha_entrega' => ['required_with:productos', 'date'],
            'productos.fecha_firma' => ['required_with:productos', 'date'],

            // Pago parcial y garantía: solo cuando el pago es un anticipo.
            'productos.porcentaje' => [$anticipo, 'nullable', 'numeric', 'min:0', 'max:100'],
            'productos.resto_pagara' => [$anticipo, 'nullable', 'string', 'max:150'],
            'productos.notificacion' => [$anticipo, 'nullable', 'integer', 'min:1', 'max:365'],
            'productos.descuento' => [$anticipo, 'nullable', 'numeric', 'min:0', 'max:100'],
        ];
    }

    /**
     * Contrato REPSE (arreglo "repse" del formulario).
     */
    public static function repse(): array
    {
        return [
            'repse' => ['nullable', 'array'],

            'repse.empresa_id' => ['required_with:repse', 'integer', 'exists:empresas,id'],
            'repse.proveedor_id' => ['required_with:repse', 'integer', 'exists:proveedors,id'],

            // Declaraciones
            'repse.ob_social_ctt' => ['required_with:repse', 'string', 'max:2000'],
            'repse.identificacion' => ['required_with:repse', 'string', 'max:50'],
            'repse.ob_social_cts' => ['required_with:repse', 'string', 'max:2000'],
            'repse.repse' => ['required_with:repse', 'string', 'max:50'],
            'repse.folio_actividad' => ['required_with:repse', 'string', 'max:20'],
            'repse.actividad' => ['required_with:repse', 'string', 'max:150'],

            // Objeto y plazo
            'repse.actividad_realizar' => ['required_with:repse', 'string', 'max:2000'],
            'repse.vigencia' => ['required_with:repse', 'string', 'max:50'],
            'repse.fecha_inicio' => ['required_with:repse', 'date'],
            'repse.fecha_fin' => ['required_with:repse', 'date', 'after_or_equal:repse.fecha_inicio'],

            // Contraprestación y pago
            'repse.servicio_prestado' => ['required_with:repse', 'string', 'max:2000'],
            'repse.precio' => ['required_with:repse', 'numeric', 'min:0'],
            'repse.iva' => ['required_with:repse', 'numeric', 'min:0'],
            'repse.total' => ['required_with:repse', 'numeric', 'min:0'],
            'repse.observaciones' => ['nullable', 'string', 'max:2000'],
            'repse.pago_servicio' => ['required_with:repse', 'string', 'max:100'],
            'repse.correos_contacto' => ['required_with:repse', 'string', 'max:255'],

            // Terminación, contacto y firma
            'repse.terminacion' => ['required_with:repse', 'string', 'max:100'],
            // Usuario de Compras (firma como testigo).
            'repse.contacto_usuario_id' => [
                'required_with:repse',
                'integer',
                Rule::exists('usuarios', 'id')->where(
                    fn ($consulta) => $consulta->whereIn(
                        'gerencia_id',
                        \App\Models\Catalogos\Gerencia::where('code', 'GComp')->select('id')
                    )
                ),
            ],
            'repse.fecha_firma' => ['required_with:repse', 'date'],
        ];
    }

    public static function mensajesContratos(): array
    {
        return [
            'productos.porcentaje.required_if' => 'Con pago de anticipo, indica el porcentaje solicitado.',
            'productos.resto_pagara.required_if' => 'Con pago de anticipo, indica cómo se pagará el resto.',
            'productos.notificacion.required_if' => 'Con pago de anticipo, indica los días hábiles de notificación.',
            'productos.descuento.required_if' => 'Con pago de anticipo, indica el porcentaje de descuento.',
            'repse.fecha_fin.after_or_equal' => 'La fecha de término no puede ser anterior a la de inicio.',
            'repse.contacto_usuario_id.exists' => 'El contacto del contratante debe ser un usuario de Compras.',
            'comisiones.vehiculo_id.exists' => 'Selecciona un vehículo activo.',
            'comisiones.fecha_hora_termino.after_or_equal' => 'El término de la comisión no puede ser anterior a su inicio.',
        ];
    }
}
