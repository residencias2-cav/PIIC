<?php

namespace App\Models\Compras;

use App\Enums\EstadoSolicitudPedido;
use App\Models\Catalogos\{
    Empresa,
    Estado,
    Gerencia,
    Proyecto,
    TipoCompra,
    TipoPedido, 
    Ubicacion};
use App\Models\Oficios\Mantenimientos;
use App\Models\Compras\{
    FolioCompras,
    DetallePedido,
    PedidoInterno,
    Autorizacion,
    Cotizacion};
use App\Models\Epp\Categoria;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Usuarios\Usuario;
use Illuminate\Database\Eloquent\Builder;

class Pedido extends Model
{
    /** @use HasFactory<\Database\Factories\PedidoFactory> */
    use HasFactory, SoftDeletes;

    public const BORRADOR_DURACION_DIAS = 7;

    /**
     * Relaciones que acompañan al pedido en listados y respuestas JSON.
     */
    public const RELACIONES_RESUMEN = [
        'tipoPedido',
        'gerencia',
        'empresa',
        'proyecto',
        'ubicacion',
        'tipoCompra',
        'estado',
        'pedidosInternos',
        'detallesPedido',
    ];

    /**
     * Estados operativos (tabla estados) que Compras puede asignar durante
     * el seguimiento de un pedido en proceso.
     */
    public const ESTADOS_SEGUIMIENTO = [
        'Revisión Solicitante',
        'Detenido',
        'Surtido en Almacén',
        'Solicitud Surtido',
        'En Almacén',
        'Recabando doctos',
        'Cotizando',
        'En proceso de surtir',
    ];

    protected $table = 'pedidos';

    protected $fillable = [
        'fecha',
        'folio',
        'tipo_pedido_id',
        'gerencia_id',
        'empresa_id',
        'proyecto_id',
        'proveedor_id',
        'ubicacion_id',
        'tipo_compra_id',
        'estado_id',
        'estado_solicitud',
        'observaciones',
        'monto_credito',
        'monto',
        'created_by',
    ];

    protected static function booted(): void
    {
        static::creating(function (Pedido $pedido) {
            if (
                ($pedido->getAttributes()['estado_solicitud'] ?? null)
                    === EstadoSolicitudPedido::BORRADOR->value
                && ! $pedido->borrador_expira_at
            ) {
                $pedido->borrador_expira_at = now()->addDays(
                    self::BORRADOR_DURACION_DIAS
                );
            }
        });
    }

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'borrador_expira_at' => 'datetime',
            'estado_solicitud'=>EstadoSolicitudPedido::class,
            'monto_credito' => 'integer',
            'monto' => 'integer',
            'created_by' => 'integer',
        ];
    }

    protected $hidden = [
        'updated_at',
        'created_at',
        'borrador_expira_at',
    ];

    public function tipoPedido()
    {
        return $this->belongsTo(TipoPedido::class);
    }

    public function gerencia()
    {
        return $this->belongsTo(Gerencia::class);
    }

    public function empresa()
    {
        return $this->belongsTo(Empresa::class);
    }

    public function proyecto()
    {
        return $this->belongsTo(Proyecto::class);
    }

    public function proveedor()
    {
        return $this->belongsTo(\App\Models\Proveedores\Proveedor::class);
    }

    public function ubicacion()
    {
        return $this->belongsTo(Ubicacion::class);
    }

    public function tipoCompra()
    {
        return $this->belongsTo(TipoCompra::class);
    }

    public function estado()
    {
        return $this->belongsTo(Estado::class);
    }

    public function mantenimientos()
    {
        return $this->hasMany(Mantenimientos::class);
    }

    public function folioCompras()
    {
        return $this->hasOne(FolioCompras::class);
    }

    public function detallesPedido()
    {
        return $this->hasMany(DetallePedido::class);
    }

    public function pedidosInternos()
    {
        return $this->hasMany(PedidoInterno::class);
    }

    public function autorizacion()
    {
        return $this->hasOne(Autorizacion::class, 'pedidos_id');
    }

    public function autorizaciones()
    {
        return $this->hasMany(Autorizacion::class, 'pedidos_id');
    }

    public function eventos()
    {
        return $this->hasMany(PedidoEvento::class);
    }

    public function ultimoEventoResolucion()
{
    return $this->hasOne(PedidoEvento::class, 'pedido_id')
        ->whereIn('estado_nuevo', [
            EstadoSolicitudPedido::ATENDIDO->value,
            EstadoSolicitudPedido::RECHAZADO_COMPRAS->value,
        ])
        ->latestOfMany('id');
    }

    public function creador()
    {
        return $this->belongsTo(Usuario::class, 'created_by');
    }

    public function cotizacion()
    {
        return $this->hasOne(Cotizacion::class);
    }

    public function Categoria()
    {
        return $this->hasOne(Categoria::class);
    }

    public function scopeDeGerencia(Builder $query, Usuario $usuario): Builder {
        return $query->where('gerencia_id', $usuario->gerencia_id);
    }

    public function scopeCreadosPor(Builder $query, Usuario $usuario): Builder {
        return $query->where('created_by', $usuario->getKey());
}

    /**
     * Búsqueda por folio o por nombre de gerencia, empresa o proyecto.
     * Sin texto no filtra.
     */
    public function scopeBuscar(Builder $query, ?string $texto): Builder
    {
        if ($texto === null || $texto === '') {
            return $query;
        }

        $patron = "%{$texto}%";

        return $query->where(function (Builder $filtro) use ($patron) {
            $filtro
                ->where('folio', 'like', $patron)
                ->orWhereHas('gerencia', fn ($q) => $q->where('nombre', 'like', $patron))
                ->orWhereHas('empresa', fn ($q) => $q->where('nombre', 'like', $patron))
                ->orWhereHas('proyecto', fn ($q) => $q->where('nombre', 'like', $patron));
        });
    }

    /**
     * Nombre completo del usuario que creó el pedido (o su usuario si no
     * tiene trabajador). Requiere cargar creador.trabajador.
     */
    public function nombreCreador(): string
    {
        $trabajador = $this->creador?->trabajador;

        $nombre = $trabajador
            ? trim(implode(' ', array_filter([
                $trabajador->nombre,
                $trabajador->apellido_paterno,
                $trabajador->apellido_materno,
            ])))
            : '';

        return $nombre !== '' ? $nombre : ($this->creador?->usuario ?? 'Sin usuario');
    }

    /**
     * Vuelve a leer el pedido con bloqueo de escritura (SELECT … FOR UPDATE).
     * Usar dentro de una transacción antes de cambiar su estado.
     */
    public function bloquear(): self
    {
        return static::whereKey($this->getKey())
            ->lockForUpdate()
            ->firstOrFail();
    }

    public function scopeSinBorradoresVencidos(Builder $query): Builder
    {
        $fechaLimite = now()->subDays(self::BORRADOR_DURACION_DIAS);
        $ahora = now();

        return $query->where(function (Builder $query) use ($fechaLimite, $ahora) {
            $query
                ->where(
                    'estado_solicitud',
                    '!=',
                    EstadoSolicitudPedido::BORRADOR->value
                )
                ->orWhere(function (Builder $query) use ($fechaLimite, $ahora) {
                    $query
                        ->where(
                            'estado_solicitud',
                            EstadoSolicitudPedido::BORRADOR->value
                        )->where(function (Builder $query) use ($fechaLimite, $ahora) {
                            $query
                                ->where('borrador_expira_at', '>', $ahora)
                                ->orWhere(function (Builder $query) use ($fechaLimite) {
                                    $query
                                        ->whereNull('borrador_expira_at')
                                        ->where('created_at', '>', $fechaLimite);
                                });
                        });
                });
        });
    }

    public function borradorVencido(): bool
    {
        if (
            $this->getRawOriginal('estado_solicitud')
            !== EstadoSolicitudPedido::BORRADOR->value
        ) {
            return false;
        }

        $fechaExpiracion = $this->borrador_expira_at;
        if ($fechaExpiracion === null && $this->created_at !== null) {
            $fechaExpiracion = $this->created_at->copy()->addDays(
                self::BORRADOR_DURACION_DIAS
            );
        }

        return $fechaExpiracion !== null && $fechaExpiracion->lte(now());
    }
}
