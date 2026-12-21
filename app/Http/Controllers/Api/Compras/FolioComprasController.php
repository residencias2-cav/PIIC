<?php

namespace App\Http\Controllers\Api\Compras;

use App\Http\Controllers\Controller;
use App\Models\Compras\FolioCompras;
use App\Services\Compras\PedidoQueryService;
use Illuminate\Support\Facades\Auth;

/**
 * Consulta de folios de Compras.
 *
 * Los folios los genera el sistema al recibir el pedido en Compras
 * (PedidoTrackingService::registrarRecepcionCompras), por lo que
 * este controlador es de solo lectura.
 */
class FolioComprasController extends Controller
{
    /**
     * Mostrar los folios de compras registrados.
     */
    public function index()
    {
        // Cada usuario ve solo los folios de los pedidos que puede consultar.
        $pedidosVisibles = app(PedidoQueryService::class)
            ->consulta(Auth::user())
            ->select('pedidos.id');

        $folioCompras = FolioCompras::with('pedido')
            ->whereIn('pedido_id', $pedidosVisibles)
            ->latest()
            ->paginate(10);

        return view(
            'Compras.FolioCompras.index',
            compact('folioCompras')
        );
    }
}
