<?php

namespace App\Services\Compras;

use App\Enums\EstadoSolicitudPedido;
use App\Models\Catalogos\Estado;
use App\Models\Compras\Pedido;
use App\Models\Usuarios\Usuario;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Alta y edición de pedidos con sus partidas y su detalle de pedido interno.
 *
 * Cada operación corre en su propia transacción. Si se pide, el pedido se
 * envía a Gerencia dentro de la misma transacción; la notificación por
 * correo la manda el llamador después, para que un fallo del correo no
 * revierta el cambio.
 */
class PedidoRegistroService
{
    /**
     * Campos que no se toman del formulario: los asigna el sistema.
     */
    private const CAMPOS_DEL_SISTEMA = [
        'created_by',
        'gerencia_id',
        'folio',
        'estado_id',
        'estado_solicitud',
    ];

    public function __construct(
        private readonly PedidoFolioService $folios,
        private readonly PedidoAutorizacionService $autorizaciones,
        private readonly PedidoTrackingService $tracking
    ) {
    }

    /**
     * Registrar un pedido como borrador y, si se pide, enviarlo a Gerencia.
     *
     * @param  array  $datos  Datos validados (StorePedidoRequest).
     */
    public function crear(
        Usuario $usuario,
        array $datos,
        bool $enviarAGerencia
    ): Pedido {
        return DB::transaction(function () use ($usuario, $datos, $enviarAGerencia) {
            $pedidoInterno = $datos['pedido_interno'] ?? null;
            $partidas = $datos['detalles'] ?? [];

            $pedido = Pedido::create(array_merge(
                $this->datosGenerales($datos),
                [
                    'created_by' => $usuario->id,
                    'gerencia_id' => $usuario->gerencia_id,
                    'estado_solicitud' => EstadoSolicitudPedido::BORRADOR,
                    'folio' => $this->folios->generar(
                        $usuario,
                        (int) $datos['tipo_pedido_id'],
                        true
                    ),
                    'estado_id' => Estado::where('nombre_estado', 'En espera')
                        ->firstOrFail()
                        ->id,
                ]
            ));

            if ($pedidoInterno !== null) {
                $pedido->pedidosInternos()->create($pedidoInterno);
            }

            foreach (array_values($partidas) as $indice => $partida) {
                $pedido->detallesPedido()->create(
                    array_merge($partida, ['partida' => $indice + 1])
                );
            }

            $this->tracking->registrarEvento(
                $pedido,
                $usuario,
                'pedido_creado',
                null,
                EstadoSolicitudPedido::BORRADOR->value
            );

            if ($enviarAGerencia) {
                $this->autorizaciones->enviarAGerencia($pedido);
            }

            

            return $pedido;
        });
    }

    /**
     * Actualizar un pedido y, si se pide, enviarlo a Gerencia.
     *
     * Bloquea el pedido y vuelve a revisar los permisos sobre el registro
     * bloqueado, por si otro usuario cambió su estado mientras tanto.
     *
     * @param  array  $datos  Datos validados (UpdatePedidoRequest).
     * @param  array|null  $partidas  Partidas del formulario; null si no se
     *                                enviaron (se conservan las actuales).
     */
    public function actualizar(
        Pedido $pedido,
        Usuario $usuario,
        array $datos,
        ?array $partidas,
        bool $enviarAGerencia
    ): void {
        DB::transaction(function () use ($pedido, $usuario, $datos, $partidas, $enviarAGerencia) {
            $bloqueado = $pedido->bloquear();

            Gate::forUser($usuario)->authorize('update', $bloqueado);

            if ($enviarAGerencia) {
                Gate::forUser($usuario)->authorize('enviarAGerencia', $bloqueado);
            }

            $estadoAnterior = $bloqueado->getRawOriginal('estado_solicitud');
            $bloqueado->update($this->datosGenerales($datos));

            if ($partidas !== null) {
                $this->sincronizarPartidas($bloqueado, $partidas);
            }

            if ($enviarAGerencia) {
                $this->autorizaciones->enviarAGerencia($bloqueado);

                return;
            }

            $this->tracking->registrarEvento(
                $bloqueado,
                $usuario,
                'pedido_actualizado',
                $estadoAnterior,
                $bloqueado->getRawOriginal('estado_solicitud')
            );
        });
    }

    /**
     * Datos del pedido sin las partidas, el detalle interno, las banderas
     * del formulario ni los campos que asigna el sistema.
     */
    private function datosGenerales(array $datos): array
    {
        return collect($datos)
            ->except([
                ...self::CAMPOS_DEL_SISTEMA,
                'pedido_interno',
                'detalles',
                'detalles_presente',
                'enviar_a_gerencia',
            ])
            ->all();
    }

    /**
     * Deja el pedido con exactamente las partidas recibidas: actualiza las
     * que traen id, crea las nuevas y elimina las que ya no vienen.
     * Renumera las partidas en el orden recibido.
     */
    private function sincronizarPartidas(Pedido $pedido, array $partidas): void
    {
        $existentes = $pedido->detallesPedido()->get()->keyBy('id');

        foreach (array_values($partidas) as $indice => $partida) {
            $id = $partida['id'] ?? null;
            $valores = array_merge(
                collect($partida)->except('id')->all(),
                ['partida' => $indice + 1]
            );

            if ($id === null) {
                $pedido->detallesPedido()->create($valores);

                continue;
            }

            $existente = $existentes->pull($id);

            if ($existente === null) {
                throw ValidationException::withMessages([
                    'detalles' => 'Una de las partidas ya no está disponible para actualizar.',
                ]);
            }

            $existente->update($valores);
        }

        $existentes->each->delete();
    }
}
