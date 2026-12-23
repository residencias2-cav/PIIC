<?php

namespace App\Models\Oficios;

use App\Models\Usuarios\Trabajador;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OficiosRutas extends Model
{
    /** @use HasFactory<\Database\Factories\OficiosRutasFactory> */
    use HasFactory;

    protected $table = 'oficios_rutas';
    
    protected $fillable = [
        'oficio_id',
        'pedido_id',
        'ruta',
        'trabajador_id',
        'tipo',
        'carta_porte',
        'factura',
        'no_recoleccion',
        'recoleccion_completa',
        'observaciones'
    ];

    protected function casts(): array
    {
        return [
            'factura' => 'boolean',
            'recoleccion_completa' => 'boolean',
            'no_recoleccion' => 'integer'
        ];
    }

    protected $hidden = [
        'created_at',
        'updated_at'
    ];

    public function oficio()
    {
        return $this->belongsTo(Oficios::class);
    }

    public function pedido()
    {
        return $this->belongsTo(\App\Models\Compras\Pedido::class);
    }

    public function trabajador()
    {
        return $this->belongsTo(Trabajador::class);
    }
}
