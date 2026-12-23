<?php

namespace App\Models\Oficios;

use App\Models\Catalogos\Empresa;
use App\Models\Proveedores\Proveedor;
use App\Models\Usuarios\Usuario;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Detalle del contrato REPSE (tabla oficios_repses).
 */
class OficiosRepse extends Model
{
    /** @use HasFactory<\Database\Factories\OficiosRepseFactory> */
    use HasFactory;

    protected $table = 'oficios_repses';

    protected $fillable = [
        'oficio_id',
        'empresa_id',
        'proveedor_id',
        'fecha_firma',
        'fecha_inicio',
        'fecha_fin',
        'ob_social_ctt',
        'identificacion',
        'ob_social_cts',
        'repse',
        'folio_actividad',
        'actividad',
        'actividad_realizar',
        'vigencia',
        'servicio_prestado',
        'precio',
        'iva',
        'total',
        'observaciones',
        'pago_servicio',
        'correos_contacto',
        'terminacion',
        'contacto_usuario_id',
    ];

    protected function casts(): array
    {
        return [
            'fecha_firma' => 'date',
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
            'precio' => 'decimal:2',
            'iva' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    protected $hidden = [
        'created_at',
        'updated_at'
    ];

    public function oficio()
    {
        return $this->belongsTo(Oficios::class, 'oficio_id');
    }

    public function proveedor()
    {
        return $this->belongsTo(Proveedor::class);
    }

    public function empresa()
    {
        return $this->belongsTo(Empresa::class);
    }

    /**
     * Coordinador de Compras: contacto del contratante y testigo.
     */
    public function contacto()
    {
        return $this->belongsTo(Usuario::class, 'contacto_usuario_id');
    }
}
