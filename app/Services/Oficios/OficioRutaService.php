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
            count($conceptos) < 1
        ) {
            throw ValidationException::withMessages([
                'rutas.conceptos' =>
                    'Debe registrarse por lo menos 1 concepto.',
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
                'pedido_id' => $concepto['pedido_id'],
                'carta_porte' => $concepto['carta_porte'],
                'factura' => $concepto['factura'],
                'no_recoleccion' => $concepto['no_recoleccion'],
                'observaciones' =>
                    $concepto['observaciones'] ?? null,
                'recoleccion_completa' =>
                    (bool) ($concepto['recoleccion_completa'] ?? false),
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
            count($conceptos) < 1
        ) {
            throw ValidationException::withMessages([
                'rutas.conceptos' =>
                    'Debe registrarse por lo menos 1 concepto.',
            ]);
        }

        $ruta = $datos['ruta'];
        $trabajadorId = $datos['trabajador_id'];

        $idsConservados = [];

        foreach ($conceptos as $concepto) {

            $valores = [
                'ruta' => $ruta,
                'trabajador_id' => $trabajadorId,
                'tipo' => $concepto['tipo'],
                'pedido_id' => $concepto['pedido_id'],
                'carta_porte' => $concepto['carta_porte'],
                'factura' => $concepto['factura'],
                'no_recoleccion' => $concepto['no_recoleccion'],
                'observaciones' =>
                    $concepto['observaciones'] ?? null,
                'recoleccion_completa' =>
                    (bool) ($concepto['recoleccion_completa'] ?? false),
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
                $idsConservados[] = $registro->id;

            } else {

                $idsConservados[] = $oficio->oficiosRutas()
                    ->create($valores)->id;
            }
        }

        // Eliminar los conceptos que el usuario quitó del formulario.
        $oficio->oficiosRutas()
            ->whereNotIn('id', $idsConservados)
            ->delete();
    }
}