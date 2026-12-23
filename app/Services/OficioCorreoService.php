<?php

namespace App\Services;

use App\Models\Oficios\Oficios;
use App\Notifications\OficioGenerado;
use App\Services\Oficios\OficioDocumentoService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

class OficioCorreoService
{
    public function __construct(
        private readonly OficioDocumentoService $documentos
    ) {
    }

    /**
     * Enviar un PDF personalizado a cada destinatario.
     */
    public function enviarPdf(Oficios $oficio): bool
    {
        // Obtener destinatarios y sus relaciones.
        $oficio->load([
            'tipoOficio',
            'destinatarios.trabajador',
            'destinatarios.gerencia',
        ]);

        $destinatarios = $oficio->destinatarios
            ->filter(fn ($usuario) => filter_var(
                $usuario->correo,
                FILTER_VALIDATE_EMAIL
            ))
            ->values();

        if ($destinatarios->isEmpty()) {
            Log::warning(
                'No se envió el oficio: no hay destinatarios con correo válido.',
                [
                    'oficio_id' => $oficio->getKey(),
                    'folio' => $oficio->folio,
                ]
            );

            return false;
        }

        $destinatariosFallidos = [];

        // Rutas y contratos no se personalizan por destinatario:
        // el PDF se genera una sola vez y se reutiliza.
        $esRutas = (bool) $oficio->tipoOficio?->pdfEsIgualParaTodos();
        $pdfComun = null;

        foreach ($destinatarios as $destinatario) {
            try {
                // Generar un PDF exclusivo para este destinatario
                // (o reutilizar el común en rutas).
                $pdf = $esRutas && $pdfComun !== null
                    ? $pdfComun
                    : $this->documentos->generar(
                        $oficio,
                        $destinatario
                    );

                if ($esRutas) {
                    $pdfComun = $pdf;
                }

                // Enviar únicamente su PDF.
                Notification::send(
                    $destinatario,
                    new OficioGenerado(
                        $oficio->folio,
                        $oficio->asunto,
                        $pdf
                    )
                );

            } catch (Throwable $exception) {
                $destinatariosFallidos[] = $destinatario->getKey();

                Log::error(
                    'Falló la preparación o envío de oficio a un destinatario.',
                    [
                        'oficio_id' => $oficio->getKey(),
                        'folio' => $oficio->folio,
                        'usuario_id' => $destinatario->getKey(),
                        'exception_class' => $exception::class,
                        'error' => $exception->getMessage(),
                    ]
                );
            }
        }

        if ($destinatariosFallidos !== []) {
            Log::warning(
                'El envío del oficio no se completó para todos los destinatarios.',
                [
                    'oficio_id' => $oficio->getKey(),
                    'folio' => $oficio->folio,
                    'usuarios_fallidos' => $destinatariosFallidos,
                ]
            );

            return false;
        }

        Log::info(
            'PDF de oficio enviado a todos sus destinatarios.',
            [
                'oficio_id' => $oficio->getKey(),
                'folio' => $oficio->folio,
                'destinatarios_count' => $destinatarios->count(),
            ]
        );

        return true;
    }
}