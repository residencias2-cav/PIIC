<?php

namespace App\Models\Compras;

use App\Models\Usuarios\Usuario;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Autorizacion extends Model
{
    use HasFactory;

    protected $table = 'autorizacions';

    protected $fillable = [
        'usuarios_id',
        'pedidos_id',
        'proceso_autorizado',
        'tipo_autorizacion',
        'resultado',
        'fecha_autorizacion',
        'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'proceso_autorizado' => 'boolean',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuarios_id');
    }

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class, 'pedidos_id');
    }
}