<?php

namespace App\Services;

use App\Models\Oficios\Oficios;
use App\Notifications\OficioGenerado;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Throwable;

class OficioCorreoService
{
    public function enviarPdf(Oficios $oficio): bool
    {
        try {
            $oficio->load([
                'tipoOficio',
                'estado',
                'oficiosProducto.proveedor',
                'oficiosProducto.contrato',
                'oficiosRepSe.contrato',
                'oficiosRepSe.proveedor',
                'oficiosRepSe.empresa',
                'oficiosRutas.trabajador',
                'oficiosComisiones',
                'destinatarios',
            ]);

            $destinatarios = $oficio->destinatarios
                ->filter(fn ($usuario) => filter_var(
                    $usuario->correo,
                    FILTER_VALIDATE_EMAIL
                ))
                ->values();

            if ($destinatarios->isEmpty()) {
                Log::warning('No se envió el oficio: no hay destinatarios con correo válido.', [
                    'oficio_id' => $oficio->getKey(),
                    'folio' => $oficio->folio,
                ]);

                return false;
            }

            $rutaMembrete = public_path('images/membrete_blanco.jpg');
            if (!is_file($rutaMembrete)) {
                throw new RuntimeException('No se encontró el membrete para generar el reporte.');
            }

            $contenidoMembrete = file_get_contents($rutaMembrete);
            if ($contenidoMembrete === false) {
                throw new RuntimeException('No se pudo leer el membrete para generar el reporte.');
            }

            $pdf = Pdf::loadView('Oficios.Oficios.reportes.pdf', [
                'oficio' => $oficio,
                'membrete' => 'data:image/jpeg;base64,' . base64_encode($contenidoMembrete),
                'detalle' => $this->detalleParaPdf($oficio),
            ])
                ->setPaper('letter', 'portrait')
                ->output();
        } catch (Throwable $exception) {
            Log::error('No se pudo preparar el PDF del oficio para su envío.', [
                'oficio_id' => $oficio->getKey(),
                'folio' => $oficio->folio,
                'exception_class' => $exception::class,
                'error' => $exception->getMessage(),
            ]);

            return false;
        }

        $destinatariosFallidos = [];
        foreach ($destinatarios as $destinatario) {
            try {
                Notification::send(
                    $destinatario,
                    new OficioGenerado(
                        $oficio->folio,
                        $oficio->asunto,
                        $pdf
                    )
                );
            } catch (Throwable $exception) {
                $destinatariosFallidos[] = $destinatario->getKey();

                Log::error('Falló el envío de oficio a un destinatario.', [
                    'oficio_id' => $oficio->getKey(),
                    'folio' => $oficio->folio,
                    'usuario_id' => $destinatario->getKey(),
                    'exception_class' => $exception::class,
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        if ($destinatariosFallidos !== []) {
            Log::warning('El envío del oficio no se completó para todos los destinatarios.', [
                'oficio_id' => $oficio->getKey(),
                'folio' => $oficio->folio,
                'usuarios_fallidos' => $destinatariosFallidos,
            ]);

            return false;
        }

        Log::info('PDF de oficio enviado a todos sus destinatarios.', [
            'oficio_id' => $oficio->getKey(),
            'folio' => $oficio->folio,
            'destinatarios_count' => $destinatarios->count(),
        ]);

        return true;
    }

    /**
     * @return array<string, string>
     */
    private function detalleParaPdf(Oficios $oficio): array
    {
        $relacion = match ($oficio->tipoOficio?->nombre) {
            'Oficios repse' => 'oficiosRepSe',
            'Oficios productos' => 'oficiosProducto',
            'Oficios comisiones' => 'oficiosComisiones',
            'Oficios rutas' => 'oficiosRutas',
            default => null,
        };

        $registro = $relacion !== null
            ? $oficio->getRelation($relacion)->first()
            : null;

        if ($registro === null) {
            return [];
        }

        $detalle = [];
        foreach ($registro->getAttributes() as $campo => $valor) {
            if (
                $campo === 'id'
                || str_ends_with($campo, '_id')
                || in_array($campo, ['created_at', 'updated_at'], true)
                || $valor === null
                || $valor === ''
            ) {
                continue;
            }

            if (is_bool($valor) || $campo === 'factura') {
                $valor = (bool) $valor ? 'Sí' : 'No';
            }

            $detalle[Str::headline($campo)] = (string) $valor;
        }

        foreach ($this->referenciasLegibles($relacion, $registro) as $etiqueta => $valor) {
            if ($valor !== null && $valor !== '') {
                $detalle[$etiqueta] = $valor;
            }
        }

        return $detalle;
    }

    /**
     * @return array<string, string|null>
     */
    private function referenciasLegibles(
        string $relacion,
        mixed $registro
    ): array {
        return match ($relacion) {
            'oficiosRepSe' => [
                'Contrato' => $registro->contrato?->nombre,
                'Proveedor' => $registro->proveedor?->nombre,
                'Empresa' => $registro->empresa?->nombre,
            ],
            'oficiosProducto' => [
                'Proveedor' => $registro->proveedor?->nombre,
                'Contrato' => $registro->contrato?->nombre,
            ],
            'oficiosRutas' => [
                'Trabajador' => $registro->trabajador
                    ? trim(implode(' ', array_filter([
                        $registro->trabajador->nombre,
                        $registro->trabajador->apellido_paterno,
                        $registro->trabajador->apellido_materno,
                    ])))
                    : null,
            ],
            default => [],
        };
    }
}
