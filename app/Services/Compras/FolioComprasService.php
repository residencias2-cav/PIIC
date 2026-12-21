<?php

namespace App\Services\Compras;

use App\Models\Compras\FolioCompras;
use App\Models\Compras\Pedido;
use App\Services\FolioService;

/**
 * Genera el folio de Compras de un pedido.
 *
 * Formato: GER-C-{NNN}/{AA}  (ejemplo: GER-C-001/26)
 * El consecutivo es global (todas las gerencias) y se reinicia cada año.
 */
class FolioComprasService
{
    public const PREFIJO = 'GER-C';

    public function __construct(
        private readonly FolioService $folioService
    ) {
    }

    /**
     * Siguiente folio de Compras disponible.
     *
     * Con $bloquearRegistros = true (dentro de una transacción) se aplica
     * lockForUpdate sobre los folios existentes.
     */
    public function generar(bool $bloquearRegistros = false): string
    {
        $consulta = FolioCompras::withTrashed()
            ->where('folio', 'like', self::PREFIJO . '-%');

        if ($bloquearRegistros) {
            $consulta->lockForUpdate();
        }

        return $this->folioService->generarSiguiente(
            self::PREFIJO,
            $consulta->pluck('folio')
        );
    }

    /**
     * Crea el folio de Compras del pedido si todavía no existe.
     */
    public function crearPara(
        Pedido $pedido,
        bool $bloquearRegistros = false
    ): FolioCompras {
        $existente = FolioCompras::withTrashed()
            ->where('pedido_id', $pedido->getKey())
            ->first();

        if ($existente !== null) {
            return $existente;
        }

        return FolioCompras::create([
            'pedido_id' => $pedido->getKey(),
            'fecha' => now()->toDateString(),
            'folio' => $this->generar($bloquearRegistros),
            'notas_autorizacion' => '',
            'observaciones' => '',
        ]);
    }
}
