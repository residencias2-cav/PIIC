<?php

namespace App\Http\Controllers\Api\Compras;

use App\Http\Controllers\Controller;
use App\Models\Catalogos\TipoPedido;
use App\Models\Compras\Pedido;
use App\Services\Compras\PedidoQueryService;
use App\Services\Documentos\PdfResponseService;
use App\Services\PedidoRetentionService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Reporte en PDF de los pedidos de un solo tipo, "del ___ al ___" por fecha
 * del pedido. Solo lo generan los gerentes, con los pedidos de su gerencia
 * (PedidoQueryService::paraReporte): un bloque por pedido con sus partidas
 * debajo. Se abre en el navegador, como los demás PDF.
 */
class PedidoReporteRangoController extends Controller
{
    /** Tipo 2: los pedidos internos describen servicios en lugar de partidas. */
    private const TIPO_INTERNO = 2;

    public function __invoke(Request $request): Response
    {
        Gate::authorize('generarReporteRango', Pedido::class);

        $datos = $request->validate([
            'tipo' => ['required', 'integer', 'exists:tipo_pedidos,id'],
            'desde' => ['required', 'date'],
            'hasta' => ['required', 'date', 'after_or_equal:desde'],
            // Gerente de Compras: su gerencia o la etapa de Compras de todas.
            'alcance' => ['nullable', 'in:' . PedidoQueryService::REPORTE_SU_GERENCIA . ',' . PedidoQueryService::REPORTE_COMPRAS],
        ], [
            'hasta.after_or_equal' => 'La fecha final no puede ser anterior a la inicial.',
            'alcance.in' => 'Elige un alcance válido para el reporte.',
        ]);

        $usuario = Auth::user();
        $alcance = $datos['alcance'] ?? PedidoQueryService::REPORTE_SU_GERENCIA;

        if ($alcance === PedidoQueryService::REPORTE_COMPRAS && ! $usuario->esGerenteCompras()) {
            abort(403, 'Solo el Gerente de Compras genera el reporte de todas las gerencias.');
        }

        app(PedidoRetentionService::class)->expireDrafts();

        $tipo = TipoPedido::findOrFail($datos['tipo']);
        $esInterno = (int) $tipo->getKey() === self::TIPO_INTERNO;
        $desde = Carbon::parse($datos['desde']);
        $hasta = Carbon::parse($datos['hasta']);

        $pedidos = app(PedidoQueryService::class)
            ->paraReporte($usuario, $alcance)
            ->where('tipo_pedido_id', $tipo->getKey())
            ->whereBetween('fecha', [$desde->toDateString(), $hasta->toDateString()])
            ->with([
                'gerencia', 'empresa', 'proyecto', 'proveedor', 'estado', 'folioCompras',
                'creador.trabajador',
                $esInterno ? 'pedidosInternos.tipoServicio' : 'detallesPedido.unidad',
            ])
            ->orderBy('fecha')
            ->orderBy('id')
            ->get();

        $pdf = Pdf::loadView('Compras.Pedido.reportes.rango', [
            'tipo' => $tipo,
            'esInterno' => $esInterno,
            'desde' => $desde,
            'hasta' => $hasta,
            'pedidos' => $pedidos,
            'alcance' => $alcance === PedidoQueryService::REPORTE_COMPRAS
                ? 'Etapa de Compras · todas las gerencias'
                : ($usuario->gerencia?->nombre ?? 'Su gerencia'),
            'estado' => fn (Pedido $pedido) => $this->estado($pedido),
            'membrete' => $this->membrete(),
        ])
            ->setPaper('letter', 'portrait')
            ->output();

        return app(PdfResponseService::class)->visualizar(
            $pdf,
            'reporte-' . Str::slug($tipo->nombre) . '-' . $desde->format('Y-m-d') . '-a-' . $hasta->format('Y-m-d') . '.pdf'
        );
    }

    private function estado(Pedido $pedido): string
    {
        $texto = (string) ($pedido->getAttributes()['estado_solicitud'] ?? '');

        // En proceso: se agrega el estado operativo de Compras.
        return $pedido->estado && $texto === 'En proceso'
            ? $texto . ' (' . $pedido->estado->nombre_estado . ')'
            : $texto;
    }

    private function membrete(): string
    {
        $ruta = public_path('images/membrete_blanco.jpg');
        $contenido = is_file($ruta) ? file_get_contents($ruta) : false;

        if ($contenido === false) {
            throw new RuntimeException('No se encontró el membrete para generar el reporte.');
        }

        return 'data:image/jpeg;base64,' . base64_encode($contenido);
    }
}
