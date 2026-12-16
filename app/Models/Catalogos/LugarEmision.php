<?php

namespace App\Models\Catalogos;

use App\Models\Oficios\Oficios;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LugarEmision extends Model
{
    protected $table = 'lugares_emision';

    protected $fillable = [
        'municipio',
        'estado',
    ];

    protected $hidden = [
        'updated_at',
        'created_at',
    ];

    public function oficios(): HasMany
    {
        return $this->hasMany(
            Oficios::class,
            'lugar_emision_id'
        );
    }
}