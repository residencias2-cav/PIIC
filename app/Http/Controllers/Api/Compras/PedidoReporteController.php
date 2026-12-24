<?php

namespace App\Http\Controllers\Api\Compras;

use App\Http\Controllers\Controller;
use App\Models\Compras\Pedido;
use App\Models\Usuarios\Usuario;
use App\Services\Documentos\PdfResponseService;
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

        // Se muestra en el navegador (pestaña nueva) en lugar de descargarse.
        $pdf = Pdf::loadView('Compras.Pedido.reportes.pdf', [
            'pedido' => $pedido,
            'membrete' => 'data:image/jpeg;base64,' . base64_encode($contenidoMembrete),
            'nombreSolicitante' => $this->nombreUsuario($pedido->creador),
            // Quien autorizó en Gerencia y quien recibió en Compras.
            'nombreGerente' => $this->nombreQuienResolvio($pedido, 'Gerencia', 'Autorizado'),
            'nombreResponsableCompras' => $this->nombreQuienResolvio($pedido, 'Compras', 'Recibido'),
        ])
            ->setPaper('letter', 'portrait')
            ->output();

        return app(PdfResponseService::class)->visualizar(
            $pdf,
            $this->nombreArchivo($pedido, 'pdf')
        );
    }

    private function cargarPedido(Pedido $pedido): void
    {
        Gate::authorize('descargarReporte', $pedido);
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
            'autorizaciones.usuario.trabajador',
        ]);
    }

    /**
     * Nombre de quien resolvió la autorización (la más reciente con ese
     * resultado), o null si no existe.
     */
    private function nombreQuienResolvio(Pedido $pedido, string $tipo, string $resultado): ?string
    {
        $autorizacion = $pedido->autorizaciones
            ->where('tipo_autorizacion', $tipo)
            ->where('resultado', $resultado)
            ->sortByDesc('id')
            ->first();

        return $autorizacion ? $this->nombreUsuario($autorizacion->usuario) : null;
    }

    private function nombreUsuario(?Usuario $usuario): string
    {
        $trabajador = $usuario?->trabajador;
        if ($trabajador === null) {
            return $usuario?->usuario ?? 'Sin usuario';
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
