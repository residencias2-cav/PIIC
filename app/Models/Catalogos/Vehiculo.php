<?php

namespace App\Models\Catalogos;

use App\Models\Oficios\OficiosComisiones;
use Illuminate\Database\Eloquent\Model;

/**
 * Vehículo de la empresa. Catálogo sin pantallas por ahora.
 */
class Vehiculo extends Model
{
    protected $table = 'vehiculos';

    protected $fillable = [
        'numero_economico',
        'marca',
        'modelo',
        'anio',
        'placas',
        'color',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'anio' => 'integer',
            'activo' => 'boolean',
        ];
    }

    protected $hidden = [
        'created_at',
        'updated_at',
    ];

    /**
     * Texto para listas y para el oficio, por ejemplo:
     * "Nissan NP300 2020, placas ZAC-1234 (No. económico U-01)".
     */
    public function descripcion(): string
    {
        $texto = trim("{$this->marca} {$this->modelo} {$this->anio}")
            . ", placas {$this->placas}";

        return $this->numero_economico
            ? "{$texto} (No. económico {$this->numero_economico})"
            : $texto;
    }

    public function oficiosComisiones()
    {
        return $this->hasMany(OficiosComisiones::class);
    }
}
