<?php

namespace App\Services\Documentos;

use Illuminate\Http\Response;

class PdfResponseService
{
    public function visualizar(
        string $contenido,
        string $nombreArchivo
    ): Response {
        return $this->responder(
            $contenido,
            $nombreArchivo,
            'inline'
        );
    }

    public function descargar(
        string $contenido,
        string $nombreArchivo
    ): Response {
        return $this->responder(
            $contenido,
            $nombreArchivo,
            'attachment'
        );
    }

    private function responder(
        string $contenido,
        string $nombreArchivo,
        string $disposicion
    ): Response {
        $nombreSeguro = str_replace(
            ['/', '\\', '"', "\r", "\n"],
            '-',
            $nombreArchivo
        );

        return response($contenido, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' =>
                $disposicion . '; filename="' .
                $nombreSeguro . '"',
            'Content-Length' => strlen($contenido),
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}