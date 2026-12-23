<?php

namespace App\Services\Oficios;

use App\Models\Catalogos\Gerencia;
use App\Models\Catalogos\TipoOficio;
use App\Models\Oficios\Oficios;
use App\Models\Usuarios\Usuario;
use App\Services\FolioService;
use Illuminate\Validation\ValidationException;

/**
 * Genera el folio de un oficio según su tipo.
 *
 * - Oficio de rutas:   ASIGNACION DE RUTA {NNN}/{AA}   (ej. ASIGNACION DE RUTA 033/24)
 *   Consecutivo único para todo el sistema; reinicia cada año.
 * - Oficio general y contratos: GCOMP {NNN}/{AA}       (ej. GCOMP 012/26)
 *   Compraventa, REPSE y oficio general comparten el consecutivo, porque el
 *   folio es único en la tabla oficios; reinicia cada año.
 * - Comisiones:        GCOMP COM {NNN}/{AA}            (ej. GCOMP COM 004/26)
 *   Consecutivo propio; reinicia cada año.
 * - Oficio general sin oficios.generales.prefijo_folio:
 *                      {CODIGO_GERENCIA}-{NNN}/{AA}    (ej. DLyA-001/26)
 *   Consecutivo por gerencia del usuario que crea el oficio; reinicia cada año.
 *
 * Con $bloquearRegistros = true (dentro de una transacción) se aplica
 * lockForUpdate sobre los folios existentes para evitar duplicados.
 */
class OficioFolioService
{
    public function __construct(
        private readonly FolioService $folioService
    ) {
    }

    public function generar(
        Usuario $usuario,
        bool $bloquearRegistros = false,
        ?TipoOficio $tipo = null
    ): string {
        [$prefijo, $separador] = match (true) {
            (bool) $tipo?->esRutas() =>
                [(string) config('oficios.rutas.prefijo_folio'), ' '],
            (bool) $tipo?->esContrato() =>
                [(string) config('oficios.contratos.prefijo_folio'), ' '],
            (bool) $tipo?->esComision() =>
                [(string) config('oficios.comisiones.prefijo_folio'), ' '],
            // Oficio general: prefijo fijo (comparte consecutivo con los
            // contratos) o, si no está configurado, código de la gerencia.
            filled(config('oficios.generales.prefijo_folio')) =>
                [(string) config('oficios.generales.prefijo_folio'), ' '],
            default =>
                [$this->prefijoGerencia($usuario, $bloquearRegistros), '-'],
        };

        // El folio es único en toda la tabla, por eso se consideran
        // todos los oficios (incluidos los eliminados) del mismo prefijo.
        $consultaFolios = Oficios::withTrashed()
            ->where('folio', 'like', $prefijo . $separador . '%');

        if ($bloquearRegistros) {
            $consultaFolios->lockForUpdate();
        }

        $folio = $this->folioService->generarSiguiente(
            $prefijo,
            $consultaFolios->pluck('folio'),
            3,
            $separador
        );

        if (strlen($folio) > 50) {
            throw ValidationException::withMessages([
                'gerencia' => 'El prefijo es demasiado largo para generar el folio del oficio.',
            ]);
        }

        return $folio;
    }

    private function prefijoGerencia(
        Usuario $usuario,
        bool $bloquearRegistros
    ): string {
        $consultaGerencia = Gerencia::whereKey($usuario->gerencia_id);

        if ($bloquearRegistros) {
            $consultaGerencia->lockForUpdate();
        }

        $prefijo = preg_replace(
            '/[^A-Za-z0-9]/',
            '',
            (string) $consultaGerencia->first()?->code
        );

        if ($prefijo === '') {
            throw ValidationException::withMessages([
                'gerencia' => 'La gerencia del usuario no tiene un código válido para generar folios.',
            ]);
        }

        return $prefijo;
    }
}
