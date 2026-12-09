<?php

namespace Tests\Unit;

use App\Models\Catalogos\TipoPedido;
use App\Models\Compras\Pedido;
use App\Models\Catalogos\TipoOficio;
use App\Models\Oficios\Oficios;
use App\Notifications\CodigoAccesoDosFactores;
use App\Notifications\OficioGenerado;
use App\Notifications\PedidoSiguienteFase;
use Barryvdh\DomPDF\Facade\Pdf;
use Tests\TestCase;

class OutgoingMailNotificationsTest extends TestCase
{
    public function test_two_factor_notification_contains_the_access_code(): void
    {
        $message = (new CodigoAccesoDosFactores('123456'))
            ->toMail(new \stdClass());

        $this->assertSame('Código de verificación de PIIC', $message->subject);
        $this->assertContains('123456', $message->introLines);
    }

    public function test_office_notification_attaches_the_generated_pdf(): void
    {
        $message = (new OficioGenerado(
            'OFI-001/26',
            'Solicitud de servicio',
            '%PDF-contenido'
        ))->toMail(new \stdClass());

        $this->assertSame('Oficio OFI-001/26: Solicitud de servicio', $message->subject);
        $this->assertCount(1, $message->rawAttachments);
        $this->assertSame('%PDF-contenido', $message->rawAttachments[0]['data']);
        $this->assertSame('oficio-ofi-001-26.pdf', $message->rawAttachments[0]['name']);
        $this->assertSame(
            'application/pdf',
            $message->rawAttachments[0]['options']['mime']
        );
    }

    public function test_office_report_view_generates_a_pdf_document(): void
    {
        $oficio = new Oficios();
        $oficio->forceFill([
            'folio' => 'OFI-001/26',
            'fecha' => '2026-12-04',
            'asunto' => 'Solicitud de prueba',
            'cuerpo' => 'Contenido de prueba',
            'cargos_generales' => '',
            'observaciones' => '',
        ]);
        $oficio->setRelation(
            'tipoOficio',
            new TipoOficio(['nombre' => 'Oficios comisiones'])
        );

        $pdf = Pdf::loadView('Oficios.Oficios.reportes.pdf', [
            'oficio' => $oficio,
            'detalle' => [],
        ])->setPaper('letter', 'portrait')->output();

        $this->assertStringStartsWith('%PDF', $pdf);
    }

    public function test_order_notification_includes_phase_and_current_state(): void
    {
        $pedido = new Pedido();
        $pedido->setRawAttributes([
            'id' => 12,
            'folio' => 'GComp-001/26',
            'estado_solicitud' => 'Pendiente de gerencia',
        ]);
        $pedido->setRelation(
            'tipoPedido',
            new TipoPedido(['nombre' => 'Pedido interno'])
        );

        $message = (new PedidoSiguienteFase($pedido, 'Gerencia'))
            ->toMail(new \stdClass());

        $this->assertStringContainsString('requiere revisión de Gerencia', $message->subject);
        $this->assertSame([
            'Un pedido requiere revisión de Gerencia.',
            'Folio: GComp-001/26',
            'Tipo de pedido: Pedido interno',
            'Estado actual: Pendiente de gerencia',
        ], $message->introLines);
        $this->assertContains(
            'Este mensaje fue generado automáticamente por PIIC.',
            $message->outroLines
        );
    }
}
