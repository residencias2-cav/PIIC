<?php

namespace App\Models\Catalogos;

use App\Models\Oficios\Oficios;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TipoOficio extends Model
{
    /** @use HasFactory<\Database\Factories\TipoOficioFactory> */
    use HasFactory;

    /*
    | Nombres de los tipos (tabla tipo_oficios). Usar estas constantes en lugar
    | de escribir el nombre como texto en controladores, servicios o vistas.
    */
    public const GENERAL = 'Oficios generales';
    public const RUTAS = 'Oficios rutas';
    public const COMPRAVENTA = 'Contrato compraventa';
    public const REPSE = 'Contrato REPSE';
    public const COMISIONES = 'Oficios comisiones';

    /**
     * Para cada tipo con detalle: arreglo del formulario, relación en
     * Oficios y sección del formulario que se muestra.
     */
    private const DETALLES = [
        self::RUTAS => [
            'campo' => 'rutas',
            'relacion' => 'oficiosRutas',
            'seccion' => 'seccion-rutas',
        ],
        self::COMPRAVENTA => [
            'campo' => 'productos',
            'relacion' => 'oficiosProducto',
            'seccion' => 'seccion-productos',
        ],
        self::REPSE => [
            'campo' => 'repse',
            'relacion' => 'oficiosRepSe',
            'seccion' => 'seccion-repse',
        ],
        self::COMISIONES => [
            'campo' => 'comisiones',
            'relacion' => 'oficiosComisiones',
            'seccion' => 'seccion-comisiones',
        ],
    ];

    protected $table = 'tipo_oficios';

    protected $fillable = [
        'nombre',
    ];

    protected $hidden = [
        'updated_at',
        'created_at',
    ];

    public function oficios()
    {
        return $this->hasMany(Oficios::class);
    }

    /**
     * El oficio general no tiene detalle. Acepta también el nombre usado
     * en bases anteriores.
     */
    public function esGeneral(): bool
    {
        return in_array($this->nombre, [self::GENERAL, 'Oficio general'], true);
    }

    public function esRutas(): bool
    {
        return $this->nombre === self::RUTAS;
    }

    public function esContrato(): bool
    {
        return in_array($this->nombre, [self::COMPRAVENTA, self::REPSE], true);
    }

    public function esComision(): bool
    {
        return $this->nombre === self::COMISIONES;
    }

    /**
     * Contratos y comisiones no usan el cuerpo del oficio: su texto lo
     * arma el PDF con los datos capturados.
     */
    public function usaCuerpo(): bool
    {
        return ! ($this->esContrato() || $this->esComision());
    }

    /**
     * Configuración del detalle (campo, relación y sección), o null.
     */
    public function detalle(): ?array
    {
        return self::DETALLES[$this->nombre] ?? null;
    }

    /**
     * Relaciones de detalle de todos los tipos.
     */
    public static function relacionesDetalle(): array
    {
        return array_column(self::DETALLES, 'relacion');
    }

    /**
     * El PDF es el mismo para todos los destinatarios (no lleva el nombre
     * del destinatario): rutas, contratos y comisiones (va dirigido al
     * comisionado).
     */
    public function pdfEsIgualParaTodos(): bool
    {
        return $this->esRutas() || $this->esContrato() || $this->esComision();
    }
}
