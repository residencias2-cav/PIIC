<?php

namespace App\Http\Controllers\Api\Compras;

use App\Http\Controllers\Controller;
use App\Models\Compras\Pedido;
use App\Models\Usuarios\Usuario;
use App\Services\PedidoRetentionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PedidoPapeleraController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewTrashedAny', Pedido::class);
        app(PedidoRetentionService::class)->expireDrafts();

        /** @var Usuario $usuario */
        $usuario = Auth::user();
        $consulta = Pedido::onlyTrashed()
            ->with(['tipoPedido', 'gerencia'])
            ->latest('deleted_at');

        if ($usuario->esGerente()) {
            $consulta->where('gerencia_id', $usuario->gerencia_id);
        }

        $pedidos = $consulta->paginate(25);

        return view('Compras.Pedido.papelera.index', compact('pedidos'));
    }

    public function show(int $pedido): View
    {
        $pedido = Pedido::onlyTrashed()
            ->with([
                'tipoPedido',
                'gerencia',
                'empresa',
                'proyecto',
                'ubicacion',
                'tipoCompra',
                'creador.trabajador',
                'detallesPedido.unidad',
                'pedidosInternos.tipoServicio',
            ])
            ->findOrFail($pedido);

        Gate::authorize('viewTrashed', $pedido);

        return view('Compras.Pedido.papelera.show', compact('pedido'));
    }

    public function restore(int $pedido): RedirectResponse
    {
        $pedido = Pedido::onlyTrashed()->findOrFail($pedido);
        Gate::authorize('restore', $pedido);

        if (
            $pedido->getRawOriginal('estado_solicitud')
            === \App\Enums\EstadoSolicitudPedido::BORRADOR->value
        ) {
            $pedido->borrador_expira_at = now()->addDays(
                Pedido::BORRADOR_DURACION_DIAS
            );
        }

        $pedido->restore();

        return redirect()
            ->route('pedido.papelera.index')
            ->with('success', "El pedido {$pedido->folio} fue restaurado.");
    }

    public function forceDelete(int $pedido): RedirectResponse
    {
        $pedido = Pedido::onlyTrashed()->findOrFail($pedido);
        Gate::authorize('forceDelete', $pedido);

        DB::transaction(function () use ($pedido) {
            $pedido->forceDelete();
        });

        return redirect()
            ->route('pedido.papelera.index')
            ->with('success', 'El pedido se eliminó definitivamente.');
    }
}
