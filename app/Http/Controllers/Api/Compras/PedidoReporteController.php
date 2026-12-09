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
use OpenSpout\Common\Entity\Style\CellAlignment;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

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
            ->setPaper('letter', 'portrait')
            ->download($nombreArchivo);
    }

    public function excel(Pedido $pedido)
    {
        $this->cargarPedido($pedido);
        $spreadsheet = new Spreadsheet();
        $hoja = $spreadsheet->getActiveSheet();
        $hoja->setTitle('Reporte');

        /*
        |--------------------------------------------------------------------------
        | CONFIGURACIÓN GENERAL
        |--------------------------------------------------------------------------
        */
        $spreadsheet->getProperties()
            ->setCreator('Grupo CAVI')
            ->setTitle('Reporte de Pedido ' . $pedido->folio)
            ->setSubject('Reporte generado desde PIIC');
        $hoja->getDefaultRowDimension()->setRowHeight(20);
        $hoja->getStyle('A1:H100')
            ->getFont()
            ->setName('Arial')
            ->setSize(10);

        /*
        |--------------------------------------------------------------------------
        | ANCHOS DE COLUMNAS
        |--------------------------------------------------------------------------
        */
        $anchos = [
            'A' => 15,
            'B' => 18,
            'C' => 20,
            'D' => 35,
            'E' => 35,
            'F' => 18,
            'G' => 20,
            'H' => 24,
        ];
        foreach ($anchos as $columna => $ancho) {
            $hoja->getColumnDimension($columna)
                ->setWidth($ancho);
        }

        /*
        |--------------------------------------------------------------------------
        | ENCABEZADO INSTITUCIONAL
        |--------------------------------------------------------------------------
        */
        $hoja->mergeCells('A1:H2');

        $hoja->setCellValue(
            'A1',
            'GRUPO CAVI'
        );
        $hoja->getStyle('A1:H2')->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 18,
                'color' => [
                    'rgb' => 'FFFFFF',
                ],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => [
                    'rgb' => '991B1B',
                ],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);
        $hoja->getRowDimension(1)->setRowHeight(25);
        $hoja->getRowDimension(2)->setRowHeight(25);

        /*
        |--------------------------------------------------------------------------
        | TÍTULO DEL REPORTE
        |--------------------------------------------------------------------------
        */
        $nombreTipo = $pedido->tipoPedido?->nombre ?? 'Pedido';

        $hoja->mergeCells('A4:H4');

        $hoja->setCellValue(
            'A4',
            'REPORTE DE ' . mb_strtoupper($nombreTipo)
        );

        $hoja->getStyle('A4:H4')->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 14,
                'color' => [
                    'rgb' => '1E293B',
                ],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
            ],
        ]);

        /*
        |--------------------------------------------------------------------------
        | INFORMACIÓN GENERAL
        |--------------------------------------------------------------------------
        */

        $hoja->mergeCells('A6:H6');
        $hoja->setCellValue('A6', 'INFORMACIÓN GENERAL');

        $hoja->fromArray([
            [
                'Folio',
                $pedido->folio,
                'Fecha',
                $pedido->fecha?->format('d/m/Y') ?? '',
                'Gerencia',
                $pedido->gerencia?->nombre ?? '',
            ],
            [
                'Solicitante',
                $this->nombreSolicitante($pedido),
                'Empresa',
                $pedido->empresa?->nombre ?? '',
                'Proyecto',
                $pedido->proyecto?->nombre ?? '',
            ],
            [
                'Ubicación',
                $pedido->ubicacion?->nombre ?? '',
                'Tipo de compra',
                $pedido->tipoCompra?->nombre ?? '',
                'Estado',
                $pedido->getRawOriginal('estado_solicitud'),
            ],
            [
                'Monto',
                $pedido->monto ?? 0,
                'Monto de crédito',
                $pedido->monto_credito ?? 0,
                'Folio Compras',
                $pedido->folioCompras?->folio ?? '',
            ],
        ], null, 'A7');

        /*
        |--------------------------------------------------------------------------
        | FORMATO DE ETIQUETAS
        |--------------------------------------------------------------------------
        */

        foreach (range(7, 10) as $fila) {
            foreach (['A', 'C', 'E'] as $columna) {

                $hoja->getStyle($columna . $fila)
                    ->applyFromArray([
                        'font' => [
                            'bold' => true,
                            'color' => [
                                'rgb' => '475569',
                            ],
                        ],
                        'fill' => [
                            'fillType' => Fill::FILL_SOLID,
                            'startColor' => [
                                'rgb' => 'E2E8F0',
                            ],
                        ],
                    ]);
            }
        }
        $hoja->getStyle('B10')->getNumberFormat()
            ->setFormatCode('"$"#,##0.00');
        $hoja->getStyle('D10')->getNumberFormat()
            ->setFormatCode('"$"#,##0.00');

        /*
        |--------------------------------------------------------------------------
        | RELACIÓN DE PARTIDAS
        |--------------------------------------------------------------------------
        */

        $fila = 13;
        $hoja->mergeCells("A{$fila}:H{$fila}");
        $hoja->setCellValue(
            "A{$fila}",
            'RELACIÓN DE PARTIDAS'
        );
        $fila++;
        $encabezados = [
            'Partida',
            'Cantidad',
            'Unidad',
            'Descripción',
            'Uso',
            'A crédito',
            'Fecha de pago',
            'Código',
        ];
        $hoja->fromArray(
            $encabezados,
            null,
            "A{$fila}"
        );
        $hoja->getStyle("A{$fila}:H{$fila}")
            ->applyFromArray([
                'font' => [
                    'bold' => true,
                    'color' => [
                        'rgb' => 'FFFFFF',
                    ],
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => [
                        'rgb' => '991B1B',
                    ],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                ],
            ]);
        $fila++;
        foreach ($pedido->detallesPedido as $detalle) {
            $hoja->fromArray([
                $detalle->partida,
                $detalle->cantidad,
                $detalle->unidad?->nombre ?? '',
                $detalle->descripcion,
                $detalle->uso,
                $detalle->credito ? 'Sí' : 'No',
                $detalle->fecha_pago?->format('d/m/Y') ?? '',
                $detalle->codigo,
            ], null, "A{$fila}");
            if ($fila % 2 === 0) {
                $hoja->getStyle("A{$fila}:H{$fila}")
                    ->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()
                    ->setRGB('F1F5F9');
            }
            $hoja->getStyle("A{$fila}:H{$fila}")
                ->getAlignment()
                ->setWrapText(true);
            $fila++;
        }
        if ($pedido->detallesPedido->isEmpty()) {
            $hoja->mergeCells("A{$fila}:H{$fila}");
            $hoja->setCellValue(
                "A{$fila}",
                'Sin partidas registradas'
            );
            $fila++;
        }

        /*
        |--------------------------------------------------------------------------
        | DETALLE DEL SERVICIO INTERNO
        |--------------------------------------------------------------------------
        */
        if ($pedido->pedidosInternos->isNotEmpty()) {
            $fila += 2;
            $hoja->mergeCells("A{$fila}:H{$fila}");
            $hoja->setCellValue(
                "A{$fila}",
                'DETALLE DEL SERVICIO INTERNO'
            );
            $fila++;
            $hoja->fromArray([
                'Tipo de servicio',
                'Descripción',
                'Fecha de entrega',
                'Fecha de devolución',
            ], null, "A{$fila}");
            $hoja->getStyle("A{$fila}:D{$fila}")
                ->getFont()
                ->setBold(true);
            $fila++;
            foreach ($pedido->pedidosInternos as $interno) {
                $hoja->fromArray([
                    $interno->tipoServicio?->nombre ?? '',
                    $interno->descripcion,
                    $interno->fecha_entrega?->format('d/m/Y') ?? '',
                    $interno->fecha_devolucion?->format('d/m/Y') ?? '',
                ], null, "A{$fila}");
                $fila++;
            }
        }

        /*
        |--------------------------------------------------------------------------
        | OBSERVACIONES
        |--------------------------------------------------------------------------
        */
        $fila += 2;
        $hoja->mergeCells("A{$fila}:H{$fila}");
        $hoja->setCellValue(
            "A{$fila}",
            'OBSERVACIONES'
        );
        $fila++;
        $hoja->mergeCells("A{$fila}:H" . ($fila + 2));
        $hoja->setCellValue(
            "A{$fila}",
            $pedido->observaciones ?: 'Sin observaciones'
        );
        $hoja->getStyle("A{$fila}:H" . ($fila + 2))
            ->getAlignment()
            ->setWrapText(true);

        /*
        |--------------------------------------------------------------------------
        | FIRMAS
        |--------------------------------------------------------------------------
        */
        $fila += 6;
        $hoja->setCellValue(
            "B{$fila}",
            '________________________'
        );
        $hoja->setCellValue(
            "D{$fila}",
            '________________________'
        );
        $hoja->setCellValue(
            "F{$fila}",
            '________________________'
        );
        $fila++;
        $hoja->setCellValue("B{$fila}", 'Solicitante');
        $hoja->setCellValue("D{$fila}", 'Gerencia');
        $hoja->setCellValue("F{$fila}", 'Compras');

        /*
        |--------------------------------------------------------------------------
        | ESTILOS DE SECCIONES
        |--------------------------------------------------------------------------
        */
        foreach (['A6:H6', 'A13:H13'] as $rango) {
            $hoja->getStyle($rango)->applyFromArray([
                'font' => [
                    'bold' => true,
                    'color' => [
                        'rgb' => 'FFFFFF',
                    ],
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => [
                        'rgb' => '991B1B',
                    ],
                ],
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | CONFIGURACIÓN DE IMPRESIÓN
        |--------------------------------------------------------------------------
        */
        $hoja->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setPaperSize(PageSetup::PAPERSIZE_LETTER)
            ->setFitToWidth(1)
            ->setFitToHeight(0);
        $hoja->getPageSetup()->setFitToPage(true);
        $hoja->getPageMargins()
            ->setTop(0.5)
            ->setBottom(0.5)
            ->setLeft(0.4)
            ->setRight(0.4);
        $hoja->getPageSetup()
            ->setPrintArea("A1:H{$fila}");

        /*
        |--------------------------------------------------------------------------
        | GENERAR ARCHIVO
        |--------------------------------------------------------------------------
        */
        $archivoTemporal = tempnam(
            sys_get_temp_dir(),
            'piic-excel-'
        );
        if ($archivoTemporal === false) {
            throw new \RuntimeException(
                'No se pudo crear el archivo temporal.'
            );
        }
        try {

            $writer = new Xlsx($spreadsheet);
            $writer->save($archivoTemporal);
        } catch (\Throwable $exception) {
            if (is_file($archivoTemporal)) {
                unlink($archivoTemporal);
            }
            throw $exception;
        } finally {
            $spreadsheet->disconnectWorksheets();
        }
        return response()
            ->download(
                $archivoTemporal,
                $this->nombreArchivo($pedido, 'xlsx'),
                [
                    'Content-Type' =>
                        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                ]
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
