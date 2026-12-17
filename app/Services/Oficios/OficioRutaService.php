<?php

namespace App\Services\Oficios;

use App\Models\Oficios\Oficios;
use App\Models\Oficios\OficiosRutas;
use Illuminate\Validation\ValidationException;

class OficioRutaService
{
    public function guardarConceptos(
        Oficios $oficio,
        array $datos
    ): void {
        $conceptos = $datos['conceptos'] ?? [];

        if (
            !is_array($conceptos) ||
            count($conceptos) < 1 ||
            count($conceptos) > 10
        ) {
            throw ValidationException::withMessages([
                'rutas.conceptos' =>
                    'Debes registrar entre 1 y 10 conceptos de ruta.',
            ]);
        }

        $ruta = $datos['ruta'];
        $trabajadorId = $datos['trabajador_id'];

        foreach ($conceptos as $concepto) {

            OficiosRutas::create([
                'oficio_id' => $oficio->id,
                'ruta' => $ruta,
                'trabajador_id' => $trabajadorId,

                'tipo' => $concepto['tipo'],
                'folio_ac' => $concepto['folio_ac'],
                'carta_porte' => $concepto['carta_porte'],
                'factura' => $concepto['factura'],
                'no_recoleccion' => $concepto['no_recoleccion'],
                'observaciones' =>
                    $concepto['observaciones'] ?? null,
            ]);
        }
    }

    public function actualizarConceptos(
        Oficios $oficio,
        array $datos
    ): void {

        $conceptos = $datos['conceptos'] ?? [];

        if (
            !is_array($conceptos) ||
            count($conceptos) < 1 ||
            count($conceptos) > 10
        ) {
            throw ValidationException::withMessages([
                'rutas.conceptos' =>
                    'Debes registrar entre 1 y 10 conceptos.',
            ]);
        }

        $ruta = $datos['ruta'];
        $trabajadorId = $datos['trabajador_id'];

        foreach ($conceptos as $concepto) {

            $valores = [
                'ruta' => $ruta,
                'trabajador_id' => $trabajadorId,
                'tipo' => $concepto['tipo'],
                'folio_ac' => $concepto['folio_ac'],
                'carta_porte' => $concepto['carta_porte'],
                'factura' => $concepto['factura'],
                'no_recoleccion' => $concepto['no_recoleccion'],
                'observaciones' =>
                    $concepto['observaciones'] ?? null,
            ];

            if (!empty($concepto['id'])) {

                $registro = $oficio->oficiosRutas()
                    ->whereKey($concepto['id'])
                    ->first();

                if (!$registro) {
                    throw ValidationException::withMessages([
                        'rutas.conceptos' =>
                            'Uno de los conceptos no pertenece al oficio.',
                    ]);
                }

                $registro->update($valores);

            } else {

                $oficio->oficiosRutas()->create($valores);
            }
        }
    }
}