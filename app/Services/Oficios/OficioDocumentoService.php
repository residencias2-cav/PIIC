<?php

namespace App\Services\Oficios;

use App\Models\Oficios\Oficios;
use App\Models\Usuarios\Usuario;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;
use RuntimeException;

class OficioDocumentoService
{
    /**
     * Generar el PDF personalizado para un destinatario.
     */
    public function generar(
        Oficios $oficio,
        Usuario $destinatario
    ): string {

        // Cargar información del oficio.
        $oficio->load([
            'tipoOficio',
            'estado',

            'oficiosProducto.proveedor',
            'oficiosProducto.contrato',

            'oficiosRepSe.contrato',
            'oficiosRepSe.proveedor',
            'oficiosRepSe.empresa',

            'oficiosRutas.trabajador',
            'oficiosRutas.pedido',
            'oficiosComisiones',
            'lugarEmision',
            'creador.trabajador',
            'creador.gerencia',
        ]);

        // El oficio de rutas tiene un formato propio (horizontal, en tabla).
        if ($oficio->tipoOficio?->nombre === 'Oficios rutas') {
            return $this->generarRutas($oficio);
        }

        // Cargar información del destinatario.
        $destinatario->load([
            'trabajador',
            'gerencia',
        ]);

        // Obtener nombre completo.
        $nombreDestinatario = $this->nombreUsuario(
            $destinatario
        );

        // Nombre completo de la gerencia.
        $cargoDestinatario =
            $destinatario->gerencia?->nombre ?? '';

        // Obtener datos específicos del oficio.
        $detalle = $this->detalleParaPdf($oficio);

        // Preparar membrete institucional.
        $membrete = $this->obtenerMembrete();

        $creador = $oficio->creador;

        $nombreElaborador = $creador
            ? $this->nombreUsuario($creador)
            : 'No registrado';

        $gerenciaElaborador = $creador?->gerencia?->nombre ?? '';

        $lugar = $oficio->lugarEmision;

        $lugarEmision = $lugar
            ? "{$lugar->municipio}, {$lugar->estado}"
            : '';

        // Generar PDF.
        return Pdf::loadView(
            'Oficios.Oficios.reportes.pdf',
            [
                'oficio' => $oficio,
                'detalle' => $detalle,

                'membrete' => $membrete,

                'nombreDestinatario' => $nombreDestinatario,

                'cargoDestinatario' => $cargoDestinatario,

                // Todavía no existe una relación histórica
                // confirmada con el creador del oficio.
                'nombreElaborador' => $nombreElaborador,
                'cargoElaborador' => $gerenciaElaborador,
                'lugarEmision' => $lugarEmision,
            ]
        )
            ->setPaper('letter', 'portrait')
            ->output();
    }

    /**
     * Generar el PDF del oficio de rutas.
     *
     * Una fila por concepto. Cada concepto toma de su pedido el proveedor,
     * el proyecto, el folio de Compras y el folio de gerencia.
     */
    private function generarRutas(Oficios $oficio): string
    {
        $oficio->load([
            'estado',
            'lugarEmision',
            'oficiosRutas' => fn ($consulta) => $consulta->orderBy('id'),
            'oficiosRutas.trabajador',
            'oficiosRutas.pedido.proveedor',
            'oficiosRutas.pedido.proyecto',
            'oficiosRutas.pedido.folioCompras',
        ]);

        $registros = $oficio->oficiosRutas;
        $primero = $registros->first();

        $conceptos = $registros->map(function ($registro) {
            $pedido = $registro->pedido;

            return [
                'proveedor' => $pedido?->proveedor?->nombre ?? '',
                'proyecto' => $pedido?->proyecto?->nombre ?? '',
                'folio_compras' => $pedido?->folioCompras?->folio ?? '',
                'folio_gerencia' => $pedido?->folio ?? '',
                'carta_porte' => $registro->carta_porte === 'Si'
                    ? 'Sí'
                    : (string) $registro->carta_porte,
                'factura' => $registro->factura ? 'Sí' : 'No',
                'no_recoleccion' => (string) $registro->no_recoleccion,
                'observaciones' => (string) $registro->observaciones,
            ];
        })->all();

        $trabajador = $primero?->trabajador;

        $chofer = $trabajador
            ? trim(implode(' ', array_filter([
                $trabajador->nombre,
                $trabajador->apellido_paterno,
                $trabajador->apellido_materno,
            ])))
            : '';

        $lugar = $oficio->lugarEmision;

        // Un oficio cancelado usa el membrete de cancelado.
        $cancelado = $oficio->estado?->nombre_estado === 'Cancelado';

        $membrete = $this->obtenerMembrete(
            config(
                $cancelado
                    ? 'oficios.rutas.membrete_cancelado_path'
                    : 'oficios.rutas.membrete_path'
            )
        );

        return Pdf::loadView(
            'Oficios.OficiosRutas.reportes.pdf',
            [
                'oficio' => $oficio,
                'membrete' => $membrete,
                'lugarEmision' => $lugar
                    ? "{$lugar->municipio}, {$lugar->estado}"
                    : '',
                'ruta' => $primero?->ruta ?? '',
                'chofer' => $chofer,
                'conceptos' => $conceptos,
                'nombreElaborador' => $oficio->creador
                    ? $this->nombreUsuario($oficio->creador)
                    : 'No registrado',
            ]
        )
            ->setPaper('a4', 'landscape')
            ->output();
    }

    /**
     * Obtener el nombre del usuario.
     */
    private function nombreUsuario(
        Usuario $usuario
    ): string {

        $trabajador = $usuario->trabajador;

        if (!$trabajador) {
            return $usuario->usuario;
        }

        $nombre = trim(implode(' ', array_filter([
            $trabajador->nombre,
            $trabajador->apellido_paterno,
            $trabajador->apellido_materno,
        ])));



        return $nombre !== ''
            ? $nombre
            : $usuario->usuario;
    }

    /**
     * Preparar el membrete institucional.
     */
    private function obtenerMembrete(?string $ruta = null): ?string
    {
        // Por defecto, el membrete vertical de config/oficios.php.
        $ruta ??= config('oficios.membrete_path');

        if (!$ruta || !is_file($ruta)) {
            return null;
        }

        $contenido = file_get_contents($ruta);

        if ($contenido === false) {
            throw new RuntimeException(
                'No fue posible leer el membrete institucional.'
            );
        }

        $mime = mime_content_type($ruta);

        if (!in_array($mime, [
            'image/png',
            'image/jpeg',
        ], true)) {
            throw new RuntimeException(
                'El membrete debe ser una imagen PNG o JPEG.'
            );
        }

        return 'data:' . $mime . ';base64,' .
            base64_encode($contenido);
    }

    /**
     * Obtener el detalle correspondiente al tipo.
     */
    private function detalleParaPdf(
        Oficios $oficio
    ): array {

        $relacion = match (
            $oficio->tipoOficio?->nombre
        ) {
            'Oficios RepSe' => 'oficiosRepSe',
            'Oficios producto' => 'oficiosProducto',
            'Oficios comisiones' => 'oficiosComisiones',
            'Oficios rutas' => 'oficiosRutas',
            default => null,
        };

        if ($relacion === null) {
            return [];
        }

        $registro = $oficio
            ->getRelation($relacion)
            ->first();

        if (!$registro) {
            return [];
        }

        $detalle = [];

        foreach (
            $registro->getAttributes()
            as $campo => $valor
        ) {

            if (
                $campo === 'id' ||
                str_ends_with($campo, '_id') ||
                in_array($campo, [
                    'created_at',
                    'updated_at',
                ], true) ||
                $valor === null ||
                $valor === ''
            ) {
                continue;
            }

            if ($campo === 'factura') {
                $valor = (bool) $valor
                    ? 'Sí'
                    : 'No';
            }

            $detalle[Str::headline($campo)] =
                (string) $valor;
        }

        // Referencias legibles.
        $referencias = match ($relacion) {

            'oficiosRepSe' => [
                'Contrato' =>
                    $registro->contrato?->nombre,

                'Proveedor' =>
                    $registro->proveedor?->nombre,

                'Empresa' =>
                    $registro->empresa?->nombre,
            ],

            'oficiosProducto' => [
                'Proveedor' =>
                    $registro->proveedor?->nombre,

                'Contrato' =>
                    $registro->contrato?->nombre,
            ],

            'oficiosRutas' => [
                'Pedido' => $registro->pedido?->folio,
                'Trabajador' =>
                    $registro->trabajador
                        ? trim(implode(' ', array_filter([
                            $registro->trabajador->nombre,
                            $registro->trabajador->apellido_paterno,
                            $registro->trabajador->apellido_materno,
                        ])))
                        : null,
            ],

            default => [],
        };

        foreach ($referencias as $campo => $valor) {

            if ($valor !== null && $valor !== '') {
                $detalle[$campo] = $valor;
            }
        }

        return $detalle;
    }
}