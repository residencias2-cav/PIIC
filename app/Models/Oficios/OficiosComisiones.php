<?php

namespace App\Models\Oficios;

use App\Models\Catalogos\Vehiculo;
use App\Models\Usuarios\Trabajador;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Detalle del oficio de comisión (tabla oficios_comisiones).
 */
class OficiosComisiones extends Model
{
    /** @use HasFactory<\Database\Factories\OficiosComisionesFactory> */
    use HasFactory;

    protected $table = 'oficios_comisiones';

    protected $fillable = [
        'oficio_id',
        'trabajador_id',
        'vehiculo_id',
        'comision',
        'ciudad_destino',
        'oficio_solicitante',
        'emite_oficio',
        'fecha_oficio',
        'fecha_hora_inicio',
        'fecha_hora_termino',
        'dias',
    ];

    protected function casts(): array
    {
        return [
            'dias' => 'integer',
            'fecha_oficio' => 'date',
            'fecha_hora_inicio' => 'datetime',
            'fecha_hora_termino' => 'datetime',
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

    /**
     * Trabajador comisionado (chofer).
     */
    public function comisionado()
    {
        return $this->belongsTo(Trabajador::class, 'trabajador_id');
    }

    public function vehiculo()
    {
        return $this->belongsTo(Vehiculo::class);
    }
}
