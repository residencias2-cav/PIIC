<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CodigoAccesoDosFactores extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $codigo
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Código de verificación de PIIC')
            ->view('emails.auth.codigo-verificacion', [
                'codigo' => $this->codigo,
            ]);
    }
}