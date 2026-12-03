<?php

namespace App\Http\Controllers\Api\Compras;

use App\Http\Controllers\Controller;
use App\Models\Compras\Pedido;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Color;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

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

        $nombreArchivo = $this->nombreArchivo($pedido, 'pdf');
        $orientacion = strtolower(trim($pedido->tipoPedido?->nombre ?? '')) === 'pedido interno'
            ? 'portrait'
            : 'landscape';

        return Pdf::loadView('Compras.Pedido.reportes.pdf', [
            'pedido' => $pedido,
            'membrete' => 'data:image/jpeg;base64,'.base64_encode($contenidoMembrete),
        ])
            ->setPaper('letter', $orientacion)
            ->download($nombreArchivo);
    }

    public function excel(Pedido $pedido)
    {
        $this->cargarPedido($pedido);

        $archivoTemporal = tempnam(sys_get_temp_dir(), 'piic-pedido-');
        if ($archivoTemporal === false) {
            throw new RuntimeException('No se pudo preparar el archivo Excel del reporte.');
        }

        $writer = new Writer();
        $titulo = (new Style())
            ->setFontBold()
            ->setFontSize(16)
            ->setFontColor('991B1B');
        $encabezado = (new Style())
            ->setFontBold()
            ->setFontColor(Color::WHITE)
            ->setBackgroundColor('991B1B');

        try {
            $writer->openToFile($archivoTemporal);
            $hoja = $writer->getCurrentSheet();
            $hoja->setName('Reporte');
            $hoja->setColumnWidth(12, 1, 2, 6, 7);
            $hoja->setColumnWidth(28, 3, 8);
            $hoja->setColumnWidth(42, 4, 5);

            $nombreTipo = $pedido->tipoPedido?->nombre ?? 'Pedido';
            $writer->addRow(Row::fromValues(['Reporte de '.$nombreTipo], $titulo));
            $writer->addRow(Row::fromValues(['']));
            $writer->addRow(Row::fromValues([
                'Folio', $pedido->folio, 'Fecha', $pedido->fecha?->format('d/m/Y'),
                'Gerencia', $pedido->gerencia?->nombre,
            ]));
            $writer->addRow(Row::fromValues([
                'Solicitante', $this->nombreSolicitante($pedido),
                'Empresa', $pedido->empresa?->nombre,
                'Proyecto', $pedido->proyecto?->nombre,
            ]));
            $writer->addRow(Row::fromValues([
                'Ubicación', $pedido->ubicacion?->nombre,
                'Tipo de compra', $pedido->tipoCompra?->nombre,
                'Estado', $pedido->getRawOriginal('estado_solicitud'),
            ]));
            $writer->addRow(Row::fromValues([
                'Monto', $pedido->monto,
                'Monto de crédito', $pedido->monto_credito,
                'Referencia de Compras', $pedido->folioCompras?->folio,
            ]));
            $writer->addRow(Row::fromValues(['']));
            $writer->addRow(Row::fromValues([
                'Partida',
                'Cantidad',
                'Unidad',
                'Descripción',
                'Uso',
                'A crédito',
                'Fecha de pago',
                'Código',
            ], $encabezado));

            foreach ($pedido->detallesPedido as $detalle) {
                $writer->addRow(Row::fromValues([
                    $detalle->partida,
                    $detalle->cantidad,
                    $detalle->unidad?->nombre ?? '',
                    $detalle->descripcion,
                    $detalle->uso,
                    $detalle->credito ? 'Sí' : 'No',
                    $detalle->fecha_pago?->format('d/m/Y') ?? '',
                    $detalle->codigo,
                ]));
            }

            if ($pedido->detallesPedido->isEmpty()) {
                $writer->addRow(Row::fromValues(['Sin partidas registradas']));
            }

            if ($pedido->pedidosInternos->isNotEmpty()) {
                $writer->addRow(Row::fromValues(['']));
                $writer->addRow(Row::fromValues(['Detalle del servicio interno'], $encabezado));
                $writer->addRow(Row::fromValues([
                    'Tipo de servicio',
                    'Descripción',
                    'Fecha de entrega',
                    'Fecha de devolución',
                ], $encabezado));

                foreach ($pedido->pedidosInternos as $interno) {
                    $writer->addRow(Row::fromValues([
                        $interno->tipoServicio?->nombre ?? '',
                        $interno->descripcion,
                        $interno->fecha_entrega?->format('d/m/Y') ?? '',
                        $interno->fecha_devolucion?->format('d/m/Y') ?? '',
                    ]));
                }
            }

            $writer->addRow(Row::fromValues(['']));
            $writer->addRow(Row::fromValues(['Observaciones', $pedido->observaciones]));
            $writer->addRow(Row::fromValues(['']));
            $writer->addRow(Row::fromValues([
                'Solicitante: ____________________',
                'Gerencia: ____________________',
                'Compras: ____________________',
            ]));
            $writer->close();
        } catch (Throwable $exception) {
            if (is_file($archivoTemporal)) {
                unlink($archivoTemporal);
            }

            throw $exception;
        }

        return response()
            ->download(
                $archivoTemporal,
                $this->nombreArchivo($pedido, 'xlsx'),
                ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
            )
            ->deleteFileAfterSend(true);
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
        return 'pedido-'.(Str::slug($pedido->folio) ?: $pedido->getKey()).'.'.$extension;
    }
}
