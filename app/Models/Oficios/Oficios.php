<?php

namespace App\Models\Oficios;

use App\Models\Catalogos\{
    Estado,
    TipoOficio,
    LugarEmision};
use App\Models\Epp\Categoria;
use App\Models\Oficios\{
    OficiosProductos,
    OficiosRepse,
    OficiosComisiones,
    };
use App\Models\Usuarios\Usuario;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Oficios extends Model
{
    /** @use HasFactory<\Database\Factories\OficiosFactory> */
    use HasFactory; 
    use SoftDeletes;

    protected $table = 'oficios';

    protected $fillable = [
        'folio',
        'fecha',
        'asunto',
        'cuerpo',
        'tipo_oficio_id',
        'estado_id',
        'observaciones',
        'cargos_generales',
        'lugar_emision_id',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
        ];
    }

    protected $hidden = [
        'updated_at',
        'created_at',
        'deleted_at',
    ];

    public function tipoOficio()
    {
        return $this->belongsTo(TipoOficio::class);
    }

    public function estado()
    {
        return $this->belongsTo(Estado::class);
    }

    public function oficiosProducto()
    {
        return $this->hasMany(OficiosProductos::class, 'oficios_id');
    }

    public function oficiosRepSe()
    {
        return $this->hasMany(OficiosRepse::class, 'oficio_id');
    }

    public function oficiosRutas()
    {
        return $this->hasMany(OficiosRutas::class, 'oficio_id');
    }

    public function oficiosComisiones()
    {
        return $this->hasMany(OficiosComisiones::class, 'oficio_id');
    }

    public function categoria()
    {
        return $this->hasOne(Categoria::class);
    }

    public function destinatarios()
    {
        return $this->belongsToMany(
            Usuario::class,
            'destinatarios',
            'oficios_id',
            'usuario_id'
        );
    }

    public function lugarEmision()
    {
        return $this->belongsTo(
            LugarEmision::class,
            'lugar_emision_id'
        );
    }

    public function creador()
    {
        return $this->belongsTo(
            Usuario::class,
            'created_by'
        );
    }
}
