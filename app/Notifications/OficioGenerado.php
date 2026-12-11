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

        $nombreArchivo = 'oficio-' .
            (Str::slug($folioParaArchivo) ?: 'documento') .
            '.pdf';

        return (new MailMessage)
            ->subject("Oficio {$this->folio}: {$this->asunto}")
            ->view('emails.auth.notificacion-oficio', [
                'mensaje' => 'Se adjunta el oficio generado en PIIC.',
                'folio' => $this->folio,
                'asunto' => $this->asunto,
                'nombreArchivo' => $nombreArchivo,
            ])
            ->attachData(
                $this->pdf,
                $nombreArchivo,
                [
                    'mime' => 'application/pdf',
                ]
            );
    }
}