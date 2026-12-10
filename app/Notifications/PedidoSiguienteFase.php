<?php

namespace App\Notifications;

use App\Models\Compras\Pedido;
use BackedEnum;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PedidoSiguienteFase extends Notification
{
    use Queueable;

    public function __construct(
        private readonly Pedido $pedido,
        private readonly string $fase
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $folio = $this->pedido->folio;
        $tipo = $this->pedido->tipoPedido?->nombre ?? 'Pedido';
        $estadoSolicitud = $this->pedido->estado_solicitud;
        $estado = $estadoSolicitud instanceof BackedEnum
            ? $estadoSolicitud->value
            : (string) $estadoSolicitud;

        $mensaje = match ($this->fase) {
            'Gerencia' => 'Un pedido requiere revisión de Gerencia.',
            'Compras' => 'Un pedido autorizado requiere atención de Compras.',
            default => 'El pedido tuvo una actualización y requiere tu atención.',
        };

        return (new MailMessage)
            ->subject("{$mensaje} Folio {$folio}")
        /*   
            ->greeting('Notificación de PIIC')
            ->line($mensaje)
            ->line("Folio: {$folio}")
            ->line("Tipo de pedido: {$tipo}")
            ->line("Estado actual: {$estado}")
            ->action('Consultar pedido', route('pedido.show', $this->pedido))
            ->line('Este mensaje fue generado automáticamente por PIIC.');
        */
            ->view('emails.auth.notificacion', [
                'mensaje' => $mensaje,
                'folio' => $folio,
                'tipo' => $tipo,
                'estado' => $estado,
                'url' => route('pedido.show', $this->pedido),
            ]);
            }
}
