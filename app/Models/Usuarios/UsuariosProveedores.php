<?php

namespace App\Models\Usuarios;

use App\Models\Catalogos\TipoUsuario;
use App\Models\Proveedores\Proveedor;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Cuenta de acceso de un proveedor. Es independiente de "usuarios" para que
 * los datos del proveedor no se mezclen con los de los trabajadores.
 */
class UsuariosProveedores extends Model
{
    /** @use HasFactory<\Database\Factories\UsuariosProveedoresFactory> */
    use HasFactory;

    protected $table = 'usuarios_proveedores';

    protected $fillable = [
        'usuario',
        'contrasena',
        'correo',
        'proveedor_id',
        'tipo_usuario_id',
        'email_2fa_enabled',
    ];

    protected $hidden = [
        'contrasena',
        'email_2fa_code_hash',
        'created_at',
        'updated_at'
    ];

    protected function casts(): array
    {
        return [
            'contrasena' => 'hashed',
            'email_2fa_enabled' => 'boolean',
            'email_2fa_expires_at' => 'datetime',
            'email_2fa_last_sent_at' => 'datetime',
            'email_2fa_verified_at' => 'datetime',
            'email_2fa_attempts' => 'integer',
        ];
    }

    public function proveedor()
    {
        return $this->belongsTo(Proveedor::class);
    }

    public function tipoUsuario()
    {
        return $this->belongsTo(TipoUsuario::class);
    }
}
