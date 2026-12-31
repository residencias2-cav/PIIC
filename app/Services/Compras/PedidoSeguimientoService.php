<?php

namespace App\Services\Compras;

use App\Enums\EstadoSolicitudPedido;
use App\Enums\EstadoSurtidoPartida;
use App\Models\Catalogos\Estado;
use App\Models\Compras\DetallePedido;
use App\Models\Compras\Pedido;
use App\Models\Usuarios\Usuario;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Seguimiento del pedido después de que Compras lo recibe: estado
 * operativo, surtido de cada partida y confirmación final del Supervisor.
 */
class PedidoSeguimientoService
{
    public function __construct(
        private readonly PedidoTrackingService $tracking
    ) {
    }

    /**
     * Compras actualiza el estado operativo y el surtido de las partidas.
     *
     * @param  array  $cambios  [['id' => …, 'estado_surtido' => …, 'cantidad_surtida' => …], …]
     */
    public function actualizar(
        Pedido $pedido,
        Usuario $usuario,
        Estado $estadoOperativo,
        array $cambios,
        ?string $observaciones
    ): void {
        DB::transaction(function () use ($pedido, $usuario, $estadoOperativo, $cambios, $observaciones) {
            $bloqueado = $pedido->bloquear();

            Gate::forUser($usuario)->authorize('actualizarEstadoOperativo', $bloqueado);

            $estadoAnterior = $bloqueado->estado?->nombre_estado;
            $bloqueado->estado_id = $estadoOperativo->getKey();
            $bloqueado->save();

            foreach ($cambios as $cambio) {
                $this->actualizarPartida($bloqueado, $usuario, $cambio, $observaciones);
            }

            $this->tracking->registrarEvento(
                $bloqueado,
                $usuario,
                'seguimiento_compras_actualizado',
                $estadoAnterior,
                $estadoOperativo->nombre_estado,
                $observaciones
            );
        });
    }

    /**
     * El Supervisor confirma que recibió lo surtido; el pedido queda atendido.
     * Todas las partidas deben estar cerradas (surtidas, no surtidas o
     * canceladas).
     */
    public function confirmarSurtido(
        Pedido $pedido,
        Usuario $usuario,
        ?string $observaciones
    ): void {
        DB::transaction(function () use ($pedido, $usuario, $observaciones) {
            $bloqueado = $pedido->bloquear();

            Gate::forUser($usuario)->authorize('confirmarSurtido', $bloqueado);

            $pendiente = $bloqueado->detallesPedido()
                ->whereIn('estado_surtido', [
                    EstadoSurtidoPartida::PENDIENTE->value,
                    EstadoSurtidoPartida::PARCIAL->value,
                ])
                ->exists();

            if ($pendiente) {
                throw ValidationException::withMessages([
                    'pedido' => 'Todas las partidas deben quedar surtidas, no surtidas o canceladas antes de confirmar.',
                ]);
            }

            $estadoAnterior = $bloqueado->getRawOriginal('estado_solicitud');

            $bloqueado->update([
                'estado_solicitud' => EstadoSolicitudPedido::ATENDIDO,
                'estado_id' => Estado::where('nombre_estado', 'Surtido')
                    ->firstOrFail()
                    ->getKey(),
            ]);

            $this->tracking->registrarEvento(
                $bloqueado,
                $usuario,
                'surtido_confirmado_por_supervisor',
                $estadoAnterior,
                EstadoSolicitudPedido::ATENDIDO->value,
                $observaciones
            );
        });
    }

    private function actualizarPartida(
        Pedido $pedido,
        Usuario $usuario,
        array $cambio,
        ?string $observaciones
    ): void {
        $detalle = $pedido->detallesPedido()
            ->whereKey($cambio['id'])
            ->lockForUpdate()
            ->first();

        if (! $detalle) {
            throw ValidationException::withMessages([
                'detalles' => 'Una de las partidas no pertenece a este pedido.',
            ]);
        }

        $estadoSurtido = EstadoSurtidoPartida::from($cambio['estado_surtido']);
        $cantidadSurtida = (int) $cambio['cantidad_surtida'];

        if (! $this->cantidadCoincide($detalle, $estadoSurtido, $cantidadSurtida)) {
            throw ValidationException::withMessages([
                'detalles' => "La cantidad surtida no coincide con el estado de la partida {$detalle->partida}.",
            ]);
        }

        $estadoAnterior = $detalle->estado_surtido?->value;
        $cantidadAnterior = $detalle->cantidad_surtida;

        $detalle->update([
            'estado_surtido' => $estadoSurtido,
            'cantidad_surtida' => $cantidadSurtida,
        ]);

        if (
            $estadoAnterior === $estadoSurtido->value
            && $cantidadAnterior === $cantidadSurtida
        ) {
            return;
        }

        $this->tracking->registrarEvento(
            $pedido,
            $usuario,
            'partida_actualizada',
            $estadoAnterior,
            $estadoSurtido->value,
            $observaciones,
            [
                'detalle_pedido_id' => $detalle->getKey(),
                'cantidad_anterior' => $cantidadAnterior,
                'cantidad_surtida' => $cantidadSurtida,
            ]
        );
    }

    /**
     * Reglas entre el estado de surtido y la cantidad surtida:
     * - Surtido: la cantidad solicitada completa.
     * - Parcialmente surtido: al menos 1 y menos de lo solicitado.
     * - Pendiente, no surtido o cancelado: 0.
     * Nunca más de lo solicitado.
     */
    private function cantidadCoincide(
        DetallePedido $detalle,
        EstadoSurtidoPartida $estado,
        int $cantidad
    ): bool {
        $solicitada = (int) $detalle->cantidad;

        if ($cantidad > $solicitada) {
            return false;
        }

        return match ($estado) {
            EstadoSurtidoPartida::SURTIDO => $cantidad === $solicitada,
            EstadoSurtidoPartida::PARCIAL => $cantidad >= 1 && $cantidad < $solicitada,
            EstadoSurtidoPartida::PENDIENTE,
            EstadoSurtidoPartida::NO_SURTIDO,
            EstadoSurtidoPartida::CANCELADO => $cantidad === 0,
        };
    }

    /**
     * Actualizar montos sin modificar el seguimiento operativo.
     */
    public function actualizarMontos(
        Pedido $pedido,
        Usuario $usuario,
        array $datos
    ): void {

        DB::transaction(function () use ($pedido, $usuario, $datos) {

            $bloqueado = $pedido->bloquear();

            Gate::forUser($usuario)->authorize(
                'actualizarMontos',
                $bloqueado
            );

            $anteriores = [
                'monto' => $bloqueado->monto,
                'monto_credito' => $bloqueado->monto_credito,
            ];

            $cambios = [];

            foreach (['monto', 'monto_credito'] as $campo) {
                if (
                    array_key_exists($campo, $datos)
                    && $datos[$campo] !== null
                    && $datos[$campo] !== ''
                ) {
                    $cambios[$campo] = $datos[$campo];
                }
            }

            if (empty($cambios)) {
                return;
            }

            $bloqueado->update($cambios);

            $this->tracking->registrarEvento(
                $bloqueado,
                $usuario,
                'montos_actualizados',
                $bloqueado->getRawOriginal('estado_solicitud'),
                $bloqueado->getRawOriginal('estado_solicitud'),
                'Actualización de información financiera.',
                [
                    'monto_anterior' => $anteriores['monto'],
                    'monto_nuevo' => $bloqueado->monto,
                    'monto_credito_anterior' => $anteriores['monto_credito'],
                    'monto_credito_nuevo' => $bloqueado->monto_credito,
                ]
            );
        });
    }
}
