<?php

namespace App\Services\Compras;

use App\Models\Catalogos\Gerencia;
use App\Models\Catalogos\TipoPedido;
use App\Models\Compras\Pedido;
use App\Models\Usuarios\Usuario;
use App\Services\FolioService;
use Illuminate\Validation\ValidationException;

/**
 * Genera el folio de un pedido a partir del usuario y el tipo de pedido.
 *
 * El folio sigue el patrón: {CODIGO_GERENCIA}-{NNN}/{AA}
 * Para pedidos de tipo almacén el prefijo es: {CODIGO_GERENCIA}-ALM
 *
 * Cuando $bloquearRegistros = true (usar dentro de una transacción DB),
 * aplica lockForUpdate sobre Gerencia y sobre los folios existentes
 * para evitar duplicados en concurrencia.
 */
class PedidoFolioService
{
    public function __construct(
        private readonly FolioService $folioService
    ) {
    }

    /**
     * Genera el siguiente folio disponible para el pedido.
     *
     * @throws ValidationException  Si la gerencia no tiene código válido
     *                              o si el folio resultante supera 20 caracteres.
     */
    public function generar(
        Usuario $usuario,
        int $tipoPedidoId,
        bool $bloquearRegistros = false
    ): string {
        $consultaGerencia = Gerencia::whereKey($usuario->gerencia_id);

        if ($bloquearRegistros) {
            $consultaGerencia->lockForUpdate();
        }

        $gerencia = $consultaGerencia->firstOrFail();
        $tipoPedido = TipoPedido::findOrFail($tipoPedidoId);

        $codigoGerencia = preg_replace(
            '/[^A-Za-z0-9]/',
            '',
            (string) $gerencia->code
        );

        if ($codigoGerencia === '') {
            throw ValidationException::withMessages([
                'gerencia' => 'La gerencia no tiene un código válido para generar folios.',
            ]);
        }

        $esAlmacen = in_array(
            mb_strtolower(trim($tipoPedido->nombre)),
            ['pedido almacen', 'pedido almacén'],
            true
        );
        $prefijo = $codigoGerencia . ($esAlmacen ? '-ALM' : '');

        $consultaFolios = Pedido::withTrashed()
            ->where('gerencia_id', $gerencia->getKey());

        if ($bloquearRegistros) {
            $consultaFolios->lockForUpdate();
        }

        $folio = $this->folioService->generarSiguiente(
            $prefijo,
            $consultaFolios->pluck('folio')
        );

        if (strlen($folio) > 20) {
            throw ValidationException::withMessages([
                'gerencia' => 'El código de gerencia es demasiado largo para generar el folio del pedido.',
            ]);
        }

        return $folio;
    }
}
