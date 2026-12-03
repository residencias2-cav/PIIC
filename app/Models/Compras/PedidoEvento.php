<?php

namespace App\Models\Compras;

use App\Models\Usuarios\Usuario;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PedidoEvento extends Model
{
    protected $table = 'pedido_eventos';

    protected $fillable = [
        'pedido_id',
        'detalle_pedido_id',
        'usuario_id',
        'tipo',
        'estado_anterior',
        'estado_nuevo',
        'observaciones',
        'datos',
    ];

    protected function casts(): array
    {
        return [
            'datos' => 'array',
        ];
    }

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class);
    }

    public function detallePedido(): BelongsTo
    {
        return $this->belongsTo(DetallePedido::class, 'detalle_pedido_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class);
    }
}
