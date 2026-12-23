<?php

namespace App\Models\Oficios;

use App\Models\Catalogos\Empresa;
use App\Models\Proveedores\Proveedor;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Detalle del contrato de compraventa (tabla oficios_productos).
 */
class OficiosProductos extends Model
{
    use HasFactory;

    /** Tipo de pago con el que aplican las cláusulas de garantía. */
    public const PAGO_ANTICIPO = 'Anticipo';

    public const TIPOS_PAGO = [
        self::PAGO_ANTICIPO,
        'Pago total',
    ];

    protected $table = 'oficios_productos';

    protected $fillable = [
        'oficios_id',
        'empresa_id',
        'proveedor_id',
        'fecha_firma',
        'productos',
        'monto_total',
        'iva',
        'factura',
        'monto',
        'porcentaje',
        'folio_factura',
        'resto_pagara',
        'fecha_entrega',
        'notificacion',
        'descuento',
    ];

    protected function casts(): array
    {
        return [
            'fecha_firma' => 'date',
            'fecha_entrega' => 'date',
            'monto_total' => 'decimal:2',
            'iva' => 'decimal:2',
            'monto' => 'decimal:2',
            'porcentaje' => 'decimal:2',
            'descuento' => 'decimal:2',
        ];
    }

    protected $hidden = [
        'created_at',
        'updated_at',
    ];

    protected static function booted(): void
    {
        // Con pago total no aplican el pago parcial ni la garantía.
        static::saving(function (OficiosProductos $contrato) {
            if (! $contrato->esAnticipo()) {
                $contrato->porcentaje = 100;
                $contrato->resto_pagara = null;
                $contrato->notificacion = null;
                $contrato->descuento = null;
            }
        });
    }

    public function esAnticipo(): bool
    {
        return $this->factura === self::PAGO_ANTICIPO;
    }

    public function oficio()
    {
        return $this->belongsTo(Oficios::class, 'oficios_id');
    }

    public function empresa()
    {
        return $this->belongsTo(Empresa::class);
    }

    public function proveedor()
    {
        return $this->belongsTo(Proveedor::class);
    }
}
