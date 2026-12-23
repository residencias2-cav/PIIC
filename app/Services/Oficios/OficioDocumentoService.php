<?php

namespace App\Services\Oficios;

use App\Models\Catalogos\TipoOficio;
use App\Models\Oficios\Oficios;
use App\Models\Usuarios\Usuario;
use App\Services\Usuarios\FirmaUsuarioService;
use Barryvdh\DomPDF\Facade\Pdf;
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
            'lugarEmision',
            'creador.trabajador',
            'creador.gerencia',
        ]);

        // Rutas, contratos y comisiones tienen formato propio y no dependen
        // del destinatario.
        if ($oficio->tipoOficio?->esRutas()) {
            return $this->generarRutas($oficio);
        }

        if ($oficio->tipoOficio?->esContrato()) {
            return $this->generarContrato($oficio);
        }

        if ($oficio->tipoOficio?->esComision()) {
            return $this->generarComision($oficio);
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

        $firmaElaborador = $this->firmaUsuario($creador);

        // Generar PDF.
        return Pdf::loadView(
            'Oficios.Oficios.reportes.pdf',
            [
                'oficio' => $oficio,

                'membrete' => $membrete,

                'nombreDestinatario' => $nombreDestinatario,

                'cargoDestinatario' => $cargoDestinatario,

                // Todavía no existe una relación histórica
                // confirmada con el creador del oficio.
                'nombreElaborador' => $nombreElaborador,
                'firmaElaborador' => $firmaElaborador,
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
            'creador.trabajador',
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
                'recoleccion_completa' => $registro->recoleccion_completa ? 'Sí' : 'No',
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
                'firmaElaborador' => $this->firmaUsuario($oficio->creador),
            ]
        )
            // Carta horizontal: misma proporción que el membrete y el papel
            // de uso común, para que al imprimir no se recorte ni se deforme.
            ->setPaper('letter', 'landscape')
            ->output();
    }

    /**
     * Generar el PDF de un contrato (compraventa o REPSE).
     *
     * El texto de las cláusulas está en la vista; aquí se reúnen los datos
     * de la empresa, el proveedor y quien firma por la empresa (el usuario
     * que elaboró el oficio).
     */
    private function generarContrato(Oficios $oficio): string
    {
        $esRepse = $oficio->tipoOficio->nombre === TipoOficio::REPSE;

        $relacion = $esRepse ? 'oficiosRepSe' : 'oficiosProducto';

        $oficio->load([
            'estado',
            'lugarEmision',
            'creador.trabajador',
            'creador.gerencia',
            $relacion . '.empresa',
            $relacion . '.proveedor',
        ]);

        if ($esRepse) {
            $oficio->load('oficiosRepSe.contacto.trabajador');
        }

        $detalle = $oficio->getRelation($relacion)->first();

        if ($detalle === null) {
            throw new RuntimeException(
                'El contrato no tiene sus datos registrados.'
            );
        }

        $proveedor = $detalle->proveedor;

        // Domicilio y contacto del proveedor: registro más reciente
        // de datos del proveedor.
        $contactoProveedor = $proveedor?->datosProveedor()
            ->latest('fecha')
            ->first();

        $lugar = $oficio->lugarEmision;
        $creador = $oficio->creador;
        $cancelado = $oficio->estado?->nombre_estado === 'Cancelado';

        return Pdf::loadView(
            'Oficios.Contratos.reportes.pdf',
            [
                'esRepse' => $esRepse,
                'oficio' => $oficio,
                'detalle' => $detalle,
                'membrete' => $this->obtenerMembrete(
                    $cancelado
                        ? config('oficios.contratos.membrete_cancelado_path')
                        : null
                ),

                'empresa' => [
                    'nombre' => $detalle->empresa?->nombre ?? '',
                    'rfc' => $detalle->empresa?->rfc ?? '',
                    'domicilio' => $detalle->empresa?->dom_fiscal ?? '',
                ],

                'proveedor' => [
                    'nombre' => $proveedor?->razon_social
                        ?: ($proveedor?->nombre ?? ''),
                    'rfc' => $proveedor?->rfc ?? '',
                    'domicilio' => $contactoProveedor?->direccion ?? '',
                    'telefono' => $contactoProveedor?->telefono ?? '',
                    'correo' => $contactoProveedor?->correo ?? '',
                ],

                'representante' => [
                    'nombre' => $creador
                        ? $this->nombreUsuario($creador)
                        : 'No registrado',
                    'cargo' => $creador?->gerencia?->nombre ?? '',
                    'firma' => $this->firmaUsuario($creador),
                ],

                // REPSE: coordinador de Compras (contacto y testigo).
                'coordinador' => $esRepse
                    ? [
                        'nombre' => $detalle->contacto
                            ? $this->nombreUsuario($detalle->contacto)
                            : '',
                        'firma' => $this->firmaUsuario($detalle->contacto),
                    ]
                    : null,

                'lugarEmision' => $lugar
                    ? "{$lugar->municipio}, {$lugar->estado}"
                    : '',
            ]
        )
            ->setPaper('letter', 'portrait')
            ->output();
    }

    /**
     * Generar el PDF del oficio de comisión.
     *
     * Va dirigido al trabajador comisionado; firman quien elaboró el oficio
     * y el comisionado. Si el comisionado tiene usuario con firma, se usa;
     * si no, queda el recuadro vacío para firmar a mano.
     */
    private function generarComision(Oficios $oficio): string
    {
        $oficio->load([
            'estado',
            'lugarEmision',
            'creador.trabajador',
            'creador.gerencia',
            'oficiosComisiones.comisionado',
            'oficiosComisiones.vehiculo',
        ]);

        $detalle = $oficio->oficiosComisiones->first();

        if ($detalle === null) {
            throw new RuntimeException(
                'El oficio de comisión no tiene sus datos registrados.'
            );
        }

        $trabajador = $detalle->comisionado;

        $nombreComisionado = $trabajador
            ? trim(implode(' ', array_filter([
                $trabajador->nombre,
                $trabajador->apellido_paterno,
                $trabajador->apellido_materno,
            ])))
            : '';

        $usuarioComisionado = $trabajador
            ? Usuario::where('trabajador_id', $trabajador->id)->first()
            : null;

        $lugar = $oficio->lugarEmision;
        $creador = $oficio->creador;
        $cancelado = $oficio->estado?->nombre_estado === 'Cancelado';

        return Pdf::loadView(
            'Oficios.Comisiones.reportes.pdf',
            [
                'oficio' => $oficio,
                'detalle' => $detalle,
                'membrete' => $this->obtenerMembrete(
                    $cancelado
                        ? config('oficios.comisiones.membrete_cancelado_path')
                        : null
                ),
                'lugarEmision' => $lugar
                    ? "{$lugar->municipio}, {$lugar->estado}"
                    : '',
                'vehiculo' => $detalle->vehiculo?->descripcion() ?? '',
                'comisionado' => [
                    'nombre' => $nombreComisionado,
                    'firma' => $this->firmaUsuario($usuarioComisionado),
                ],
                'elaborador' => [
                    'nombre' => $creador
                        ? $this->nombreUsuario($creador)
                        : 'No registrado',
                    'cargo' => $creador?->gerencia?->nombre ?? '',
                    'firma' => $this->firmaUsuario($creador),
                ],
            ]
        )
            ->setPaper('letter', 'portrait')
            ->output();
    }

    /**
     * Firma digital del usuario (usuarios.firma_path) como data URI,
     * o null si no tiene una registrada.
     */
    private function firmaUsuario(?Usuario $usuario): ?string
    {
        return app(FirmaUsuarioService::class)->comoDataUri($usuario);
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
}
