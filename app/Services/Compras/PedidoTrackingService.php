<?php

namespace App\Services\Compras;

use App\Models\Compras\Pedido;
use App\Models\Compras\FolioCompras;
use App\Models\Catalogos\Estado;
use App\Enums\EstadoSolicitudPedido;
use App\Models\Usuarios\Usuario;
use App\Notifications\PedidoSiguienteFase;
use Illuminate\Support\Facades\Log;
use Throwable;

class PedidoTrackingService
{
    public function registrarRecepcionCompras(Pedido $pedido): void
    {
        $estadoRecibido = Estado::where(
            'nombre_estado',
            'Recibido'
        )->firstOrFail();

        $pedido->update([
            'estado_solicitud' => EstadoSolicitudPedido::EN_PROCESO,
            'estado_id' => $estadoRecibido->getKey(),
        ]);

        FolioCompras::firstOrCreate(
            ['pedido_id' => $pedido->getKey()],
            [
                'fecha' => now()->toDateString(),
                'folio' => 'COM-'.$pedido->getKey(),
                'notas_autorizacion' => '',
                'observaciones' => '',
            ]
        );
    }

    public function registrarEvento(
        Pedido $pedido,
        ?Usuario $usuario,
        string $tipo,
        ?string $estadoAnterior = null,
        ?string $estadoNuevo = null,
        ?string $observaciones = null,
        array $datos = []
    ): void {
        $pedido->eventos()->create([
            'detalle_pedido_id' => $datos['detalle_pedido_id'] ?? null,
            'usuario_id' => $usuario?->getKey(),
            'tipo' => $tipo,
            'estado_anterior' => $estadoAnterior,
            'estado_nuevo' => $estadoNuevo,
            'observaciones' => $observaciones,
            'datos' => $datos ?: null,
        ]);
    }

    public function registrarNotificacion(
        Pedido $pedido,
        string $destinatario,
        ?int $usuarioId = null
    ): bool {
        try {
            $usuario = $usuarioId !== null
                ? Usuario::find($usuarioId)
                : null;

            if (
                $usuario === null
                || ! filter_var($usuario->correo, FILTER_VALIDATE_EMAIL)
            ) {
                Log::warning('No se pudo notificar el siguiente responsable del pedido.', [
                    'pedido_id' => $pedido->getKey(),
                    'folio' => $pedido->folio,
                    'fase' => $destinatario,
                    'usuario_id' => $usuarioId,
                ]);

                return false;
            }

            $pedido->refresh();
            $pedido->load('tipoPedido');
            $usuario->notify(new PedidoSiguienteFase($pedido, $destinatario));
        } catch (Throwable $exception) {
            Log::error('Falló el envío de correo de cambio de proceso del pedido.', [
                'pedido_id' => $pedido->getKey(),
                'folio' => $pedido->folio,
                'fase' => $destinatario,
                'usuario_id' => $usuarioId,
                'exception_class' => $exception::class,
            ]);

            return false;
        }

        Log::info('Correo de cambio de proceso del pedido enviado.', [
            'pedido_id' => $pedido->getKey(),
            'folio' => $pedido->folio,
            'fase' => $destinatario,
            'usuario_id' => $usuarioId,
        ]);

        return true;
    }
}
