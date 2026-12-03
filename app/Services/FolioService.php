<?php

namespace App\Services;

class FolioService
{
    /**
     * Obtener los últimos dos dígitos del año.
     */
    public function anioCorto(): string
    {
        return now()->format('y');
    }

    /**
     * Construir un folio.
     *
     * Ejemplo:
     * GTI-001/26
     */
    public function generar(
        string $prefijo,
        int $numero,
        int $digitos = 3
    ): string {
        $numeroFormateado = str_pad(
            (string) $numero,
            $digitos,
            '0',
            STR_PAD_LEFT
        );

        return sprintf(
            '%s-%s/%s',
            $prefijo,
            $numeroFormateado,
            $this->anioCorto()
        );
    }

    /**
     * Generate the next folio while preserving counters from legacy folios.
     *
     * Legacy folios without a year remain part of the current sequence; folios
     * with a year only count when they belong to the current year.
     *
     * @param iterable<string> $folios
     */
    public function generarSiguiente(
        string $prefijo,
        iterable $folios,
        int $digitos = 3
    ): string {
        $prefijo = trim($prefijo, '-');
        $prefijoRegex = preg_quote($prefijo, '/');
        $patrones = [
            '/^'.$prefijoRegex.'-(\d+)$/i',
            '/^'.$prefijoRegex.'-(\d+)\/'
                .preg_quote($this->anioCorto(), '/').'$/i',
        ];
        $ultimoNumero = 0;

        foreach ($folios as $folio) {
            foreach ($patrones as $patron) {
                if (preg_match($patron, (string) $folio, $coincidencias)) {
                    $ultimoNumero = max(
                        $ultimoNumero,
                        (int) $coincidencias[1]
                    );
                    break;
                }
            }
        }

        return $this->generar($prefijo, $ultimoNumero + 1, $digitos);
    }
}