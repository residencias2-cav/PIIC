<?php

namespace App\Http\Controllers\Api\Compras;

use App\Http\Controllers\Controller;
use App\Models\Compras\Pedido;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

class PedidoReporteController extends Controller
{
    public function pdf(Pedido $pedido): Response
    {
        $this->cargarPedido($pedido);

        $rutaMembrete = public_path('images/membrete_blanco.jpg');
        if (!is_file($rutaMembrete)) {
            throw new RuntimeException('No se encontró el membrete para generar el reporte.');
        }

        $contenidoMembrete = file_get_contents($rutaMembrete);
        if ($contenidoMembrete === false) {
            throw new RuntimeException('No se pudo leer el membrete para generar el reporte.');
        }

        return Pdf::loadView('Compras.Pedido.reportes.pdf', [
            'pedido' => $pedido,
            'membrete' => 'data:image/jpeg;base64,' . base64_encode($contenidoMembrete),
        ])
            ->setPaper('letter', 'portrait')
            ->download($this->nombreArchivo($pedido, 'pdf'));
    }

    private function cargarPedido(Pedido $pedido): void
    {
        Gate::authorize('view', $pedido);
        $pedido->load([
            'tipoPedido',
            'gerencia',
            'empresa',
            'proyecto',
            'ubicacion',
            'tipoCompra',
            'folioCompras',
            'creador.trabajador',
            'detallesPedido.unidad',
            'pedidosInternos.tipoServicio',
        ]);
    }

    private function nombreSolicitante(Pedido $pedido): string
    {
        $trabajador = $pedido->creador?->trabajador;
        if ($trabajador === null) {
            return $pedido->creador?->usuario ?? 'Sin usuario';
        }

        return trim(implode(' ', array_filter([
            $trabajador->nombre,
            $trabajador->apellido_paterno,
            $trabajador->apellido_materno,
        ])));
    }

    private function nombreArchivo(Pedido $pedido, string $extension): string
    {
        return 'pedido-' . (Str::slug($pedido->folio) ?: $pedido->getKey()) . '.' . $extension;
    }
}
