<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class OficioGenerado extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $folio,
        private readonly string $asunto,
        private readonly string $pdf
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $folioParaArchivo = str_replace('/', '-', $this->folio);
        $nombreArchivo = 'oficio-'.(Str::slug($folioParaArchivo) ?: 'documento').'.pdf';

        return (new MailMessage)
            ->subject("Oficio {$this->folio}: {$this->asunto}")
            ->greeting('Notificación de PIIC')
            ->line('Se adjunta el oficio generado en PIIC.')
            ->line("Folio: {$this->folio}")
            ->line("Asunto: {$this->asunto}")
            ->attachData($this->pdf, $nombreArchivo, [
                'mime' => 'application/pdf',
            ]);
    }
}
