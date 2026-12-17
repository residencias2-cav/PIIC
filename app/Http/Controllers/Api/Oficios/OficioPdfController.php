<?php

namespace App\Http\Controllers\Api\Oficios;

use App\Http\Controllers\Controller;
use App\Models\Oficios\Oficios;
use App\Models\Usuarios\Usuario;
use App\Services\Documentos\PdfResponseService;
use App\Services\Oficios\OficioDocumentoService;
use App\Services\Oficios\OficioRutaService;
use Illuminate\Support\Facades\Gate;

class OficioPdfController extends Controller
{
    public function visualizar(
        Oficios $oficios,
        Usuario $destinatario,
        OficioDocumentoService $documentos,
        PdfResponseService $respuestas
    ) {
        Gate::authorize('view', $oficios);

        abort_unless(
            $oficios->destinatarios()
                ->whereKey($destinatario->getKey())
                ->exists(),
            404
        );

        $pdf = $documentos->generar(
            $oficios,
            $destinatario
        );

        return $respuestas->visualizar(
            $pdf,
            "oficio-{$oficios->folio}.pdf"
        );
    }

    public function descargar(
        Oficios $oficios,
        Usuario $destinatario,
        OficioDocumentoService $documentos,
        PdfResponseService $respuestas
    ) {
        Gate::authorize('view', $oficios);

        abort_unless(
            $oficios->destinatarios()
                ->whereKey($destinatario->getKey())
                ->exists(),
            404
        );

        $pdf = $documentos->generar(
            $oficios,
            $destinatario
        );

        return $respuestas->descargar(
            $pdf,
            "oficio-{$oficios->folio}.pdf"
        );
    }
}