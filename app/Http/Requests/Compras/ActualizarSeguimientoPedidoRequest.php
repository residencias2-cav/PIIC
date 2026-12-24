<?php

namespace App\Http\Requests\Compras;

use App\Enums\EstadoSurtidoPartida;
use App\Models\Catalogos\Estado;
use App\Models\Compras\Pedido;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Compras actualiza el estado operativo del pedido y el surtido de sus
 * partidas (ruta pedido.seguimiento).
 */
class ActualizarSeguimientoPedidoRequest extends FormRequest
{
    private ?Estado $estadoOperativo = null;

    /**
     * Se revisa antes de validar: sin permiso responde 403 aunque los
     * datos sean incorrectos.
     */
    public function authorize(): bool
    {
        return $this->user()->can('actualizarEstadoOperativo', $this->route('pedido'));
    }

    public function rules(): array
    {
        return [
            'estado_id' => ['required', 'integer', 'exists:estados,id'],
            'observaciones' => ['nullable', 'string', 'max:1000'],
            'detalles' => ['sometimes', 'array'],
            'detalles.*.id' => ['required', 'integer', 'distinct'],
            'detalles.*.estado_surtido' => ['required', 'string', Rule::enum(EstadoSurtidoPartida::class)],
            'detalles.*.cantidad_surtida' => ['required', 'integer', 'min:0'],
        ];
    }

    /**
     * El estado debe ser uno de los operativos de Compras.
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->has('estado_id')) {
                    return;
                }

                $this->estadoOperativo = Estado::whereKey($this->input('estado_id'))
                    ->whereIn('nombre_estado', Pedido::ESTADOS_SEGUIMIENTO)
                    ->first();

                if ($this->estadoOperativo === null) {
                    $validator->errors()->add(
                        'estado_id',
                        'Selecciona un estado operativo de Compras válido.'
                    );
                }
            },
        ];
    }

    public function estadoOperativo(): Estado
    {
        return $this->estadoOperativo;
    }
}
