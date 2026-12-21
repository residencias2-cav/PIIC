<?php

namespace App\Services\Oficios;

use App\Models\Catalogos\Gerencia;
use App\Models\Oficios\Oficios;
use App\Models\Usuarios\Usuario;
use App\Services\FolioService;
use Illuminate\Validation\ValidationException;

/**
 * Genera el folio de un oficio con el código de la gerencia que lo crea.
 *
 * Formato: {CODIGO_GERENCIA}-{NNN}/{AA}  (ejemplo: DLyA-001/26)
 *
 * Con $bloquearRegistros = true (dentro de una transacción) se aplica
 * lockForUpdate sobre la gerencia y sobre los folios existentes.
 */
class OficioFolioService
{
    public function __construct(
        private readonly FolioService $folioService
    ) {
    }

    public function generar(
        Usuario $usuario,
        bool $bloquearRegistros = false
    ): string {
        $consultaGerencia = Gerencia::whereKey($usuario->gerencia_id);

        if ($bloquearRegistros) {
            $consultaGerencia->lockForUpdate();
        }

        $gerencia = $consultaGerencia->first();

        $prefijo = preg_replace(
            '/[^A-Za-z0-9]/',
            '',
            (string) $gerencia?->code
        );

        if ($prefijo === '') {
            throw ValidationException::withMessages([
                'gerencia' => 'La gerencia del usuario no tiene un código válido para generar folios.',
            ]);
        }

        // El folio es único en toda la tabla, por eso se consideran
        // todos los oficios (incluidos los eliminados) del mismo prefijo.
        $consultaFolios = Oficios::withTrashed()
            ->where('folio', 'like', $prefijo . '-%');

        if ($bloquearRegistros) {
            $consultaFolios->lockForUpdate();
        }

        $folio = $this->folioService->generarSiguiente(
            $prefijo,
            $consultaFolios->pluck('folio')
        );

        if (strlen($folio) > 50) {
            throw ValidationException::withMessages([
                'gerencia' => 'El código de gerencia es demasiado largo para generar el folio del oficio.',
            ]);
        }

        return $folio;
    }
}
