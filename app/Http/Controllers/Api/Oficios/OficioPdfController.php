<?php

namespace App\Http\Controllers\Api\Oficios;

use App\Http\Controllers\Controller;
use App\Models\Oficios\Oficios;
use App\Models\Usuarios\Usuario;
use App\Services\Documentos\PdfResponseService;
use App\Services\Oficios\OficioDocumentoService;
use Illuminate\Support\Facades\Gate;

/**
 * PDF de un oficio para uno de sus destinatarios (OficiosPolicy::verPdf):
 * quien gestiona oficios ve cualquier copia; el destinatario, la suya.
 */
class OficioPdfController extends Controller
{
    public function __construct(
        private readonly OficioDocumentoService $documentos,
        private readonly PdfResponseService $respuestas
    ) {
    }

    public function visualizar(Oficios $oficios, Usuario $destinatario)
    {
        return $this->respuestas->visualizar(
            $this->generar($oficios, $destinatario),
            "oficio-{$oficios->folio}.pdf"
        );
    }

    public function descargar(Oficios $oficios, Usuario $destinatario)
    {
        return $this->respuestas->descargar(
            $this->generar($oficios, $destinatario),
            "oficio-{$oficios->folio}.pdf"
        );
    }

    private function generar(Oficios $oficios, Usuario $destinatario): string
    {
        Gate::authorize('verPdf', [$oficios, $destinatario]);

        return $this->documentos->generar($oficios, $destinatario);
    }
}
