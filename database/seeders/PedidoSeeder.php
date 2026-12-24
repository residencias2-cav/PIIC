<?php

namespace Database\Seeders;

use App\Enums\EstadoSolicitudPedido;
use App\Models\Catalogos\Empresa;
use App\Models\Catalogos\Estado;
use App\Models\Catalogos\Gerencia;
use App\Models\Catalogos\Proyecto;
use App\Models\Catalogos\TipoCompra;
use App\Models\Catalogos\TipoPedido;
use App\Models\Catalogos\TipoServicio;
use App\Models\Catalogos\Ubicacion;
use App\Models\Proveedores\Proveedor;
use App\Services\Compras\FolioComprasService;
use App\Models\Catalogos\Unidad;
use App\Models\Compras\Autorizacion;
use App\Models\Compras\Pedido;
use App\Models\Usuarios\Usuario;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PedidoSeeder extends Seeder
{
    public function run(): void
    {
        /*
        |--------------------------------------------------------------------------
        | Catálogos generales
        |--------------------------------------------------------------------------
        */

        $empresa = Empresa::where(
            'rfc',
            'EPP261125T01'
        )->firstOrFail();

        $proyecto = Proyecto::where(
            'nombre',
            'Proyecto PIIC de Prueba'
        )->firstOrFail();

        $ubicacion = Ubicacion::where(
            'nombre',
            'Oficinas centrales'
        )->firstOrFail();

        $estadoInicial = Estado::where(
            'nombre_estado',
            'En espera'
        )->firstOrFail();

        /*
        |--------------------------------------------------------------------------
        | Tipos de pedido
        |--------------------------------------------------------------------------
        */

        $tipoGeneral = TipoPedido::where(
            'nombre',
            'Pedido general'
        )->firstOrFail();

        $tipoInterno = TipoPedido::where(
            'nombre',
            'Pedido interno'
        )->firstOrFail();

        $tipoAlmacen = TipoPedido::where(
            'nombre',
            'Pedido almacen'
        )->firstOrFail();

        /*
        |--------------------------------------------------------------------------
        | Tipos de compra
        |--------------------------------------------------------------------------
        */

        $compraGeneral = TipoCompra::where(
            'nombre',
            'General'
        )->firstOrFail();

        $compraPapeleria = TipoCompra::where(
            'nombre',
            'Papeleria'
        )->firstOrFail();

        /*
        |--------------------------------------------------------------------------
        | Gerencias
        |--------------------------------------------------------------------------
        */

        $gerenciaGti = Gerencia::where(
            'code',
            'GTI'
        )->firstOrFail();

        $gerenciaGchso = Gerencia::where(
            'code',
            'GCHSO'
        )->firstOrFail();

        /*
        |--------------------------------------------------------------------------
        | Supervisores propietarios
        |--------------------------------------------------------------------------
        */

        $supervisorGti = Usuario::where(
            'usuario',
            'sup_gti'
        )->firstOrFail();

        $supervisorGchso = Usuario::where(
            'usuario',
            'sup_gchso'
        )->firstOrFail();

        DB::transaction(function () use (
            $empresa,
            $proyecto,
            $ubicacion,
            $estadoInicial,
            $tipoGeneral,
            $tipoInterno,
            $tipoAlmacen,
            $compraGeneral,
            $compraPapeleria,
            $gerenciaGti,
            $gerenciaGchso,
            $supervisorGti,
            $supervisorGchso
        ): void {
            /*
            |--------------------------------------------------------------------------
            | Pedidos generales de GTI
            |--------------------------------------------------------------------------
            |
            | Un pedido por cada estado del flujo principal.
            |
            */

            $pedidosGti = [
                [
                    'folio' => 'TEST-GTI-001',
                    'estado' =>
                        EstadoSolicitudPedido::BORRADOR,
                    'observaciones' =>
                        'Pedido GTI en borrador. El Supervisor puede visualizarlo, editarlo y solicitar revisión.',
                    'monto_credito' => 0,
                    'monto' => 1000,
                    'dias_atras' => 8,
                ],
                [
                    'folio' => 'TEST-GTI-002',
                    'estado' =>
                        EstadoSolicitudPedido::PENDIENTE_GERENCIA,
                    'observaciones' =>
                        'Pedido GTI pendiente de revisión. El Gerente puede visualizarlo, autorizarlo o rechazarlo.',
                    'monto_credito' => 0,
                    'monto' => 2500,
                    'dias_atras' => 7,
                ],
                [
                    'folio' => 'TEST-GTI-003',
                    'estado' =>
                        EstadoSolicitudPedido::RECHAZADO_GERENCIA,
                    'observaciones' =>
                        'Pedido rechazado por Gerencia. El Supervisor puede corregirlo y solicitar revisión nuevamente.',
                    'monto_credito' => 0,
                    'monto' => 1750,
                    'dias_atras' => 6,
                ],
                [
                    'folio' => 'TEST-GTI-004',
                    'estado' =>
                        EstadoSolicitudPedido::AUTORIZADO_GERENCIA,
                    'observaciones' =>
                        'Pedido autorizado por Gerencia. El Supervisor puede confirmarlo para Compras.',
                    'monto_credito' => 0,
                    'monto' => 4000,
                    'dias_atras' => 5,
                ],
                [
                    'folio' => 'TEST-GTI-005',
                    'estado' =>
                        EstadoSolicitudPedido::ENVIADO_COMPRAS,
                    'observaciones' =>
                        'Pedido confirmado por el Supervisor y disponible para autorización de Compras.',
                    'monto_credito' => 1000,
                    'monto' => 5250,
                    'dias_atras' => 4,
                ],
                [
                    'folio' => 'TEST-GTI-006',
                    'estado' =>
                        EstadoSolicitudPedido::RECHAZADO_COMPRAS,
                    'observaciones' =>
                        'Pedido rechazado definitivamente por Compras. Sólo puede visualizarse.',
                    'monto_credito' => 0,
                    'monto' => 6800,
                    'dias_atras' => 3,
                ],
                [
                    'folio' => 'TEST-GTI-007',
                    'estado' =>
                        EstadoSolicitudPedido::EN_PROCESO,
                    'observaciones' =>
                        'Pedido autorizado por Compras y actualmente en proceso.',
                    'monto_credito' => 2500,
                    'monto' => 8700,
                    'dias_atras' => 2,
                ],
                [
                    'folio' => 'TEST-GTI-008',
                    'estado' =>
                        EstadoSolicitudPedido::ATENDIDO,
                    'observaciones' =>
                        'Pedido atendido y concluido para pruebas de historial.',
                    'monto_credito' => 0,
                    'monto' => 3200,
                    'dias_atras' => 1,
                ],
            ];

            foreach ($pedidosGti as $datosPedido) {
                $this->crearPedido(
                    folio: $datosPedido['folio'],
                    fecha: now()
                        ->subDays(
                            $datosPedido['dias_atras']
                        )
                        ->toDateString(),
                    tipoPedidoId: $tipoGeneral->id,
                    gerenciaId: $gerenciaGti->id,
                    empresaId: $empresa->id,
                    proyectoId: $proyecto->id,
                    ubicacionId: $ubicacion->id,
                    tipoCompraId: $compraGeneral->id,
                    estadoId: $estadoInicial->id,
                    estadoSolicitud:
                        $datosPedido['estado'],
                    createdBy: $supervisorGti->id,
                    observaciones:
                        $datosPedido['observaciones'],
                    montoCredito:
                        $datosPedido['monto_credito'],
                    monto:
                        $datosPedido['monto']
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Pedidos generales de Capital Humano
            |--------------------------------------------------------------------------
            |
            | Permiten probar aislamiento entre gerencias.
            |
            */

            $pedidosGchso = [
                [
                    'folio' => 'TEST-GCHSO-001',
                    'estado' =>
                        EstadoSolicitudPedido::BORRADOR,
                    'observaciones' =>
                        'Pedido de Capital Humano en borrador.',
                    'monto_credito' => 0,
                    'monto' => 1200,
                    'dias_atras' => 6,
                ],
                [
                    'folio' => 'TEST-GCHSO-002',
                    'estado' =>
                        EstadoSolicitudPedido::PENDIENTE_GERENCIA,
                    'observaciones' =>
                        'Pedido de Capital Humano pendiente de revisión gerencial.',
                    'monto_credito' => 0,
                    'monto' => 3600,
                    'dias_atras' => 5,
                ],
                [
                    'folio' => 'TEST-GCHSO-003',
                    'estado' =>
                        EstadoSolicitudPedido::RECHAZADO_GERENCIA,
                    'observaciones' =>
                        'Pedido de Capital Humano rechazado por Gerencia para corrección.',
                    'monto_credito' => 0,
                    'monto' => 2200,
                    'dias_atras' => 4,
                ],
                [
                    'folio' => 'TEST-GCHSO-004',
                    'estado' =>
                        EstadoSolicitudPedido::AUTORIZADO_GERENCIA,
                    'observaciones' =>
                        'Pedido de Capital Humano autorizado por Gerencia.',
                    'monto_credito' => 0,
                    'monto' => 4100,
                    'dias_atras' => 3,
                ],
                [
                    'folio' => 'TEST-GCHSO-005',
                    'estado' =>
                        EstadoSolicitudPedido::ENVIADO_COMPRAS,
                    'observaciones' =>
                        'Pedido de Capital Humano disponible para autorización de Compras.',
                    'monto_credito' => 500,
                    'monto' => 4700,
                    'dias_atras' => 2,
                ],
                [
                    'folio' => 'TEST-GCHSO-006',
                    'estado' =>
                        EstadoSolicitudPedido::RECHAZADO_COMPRAS,
                    'observaciones' =>
                        'Pedido de Capital Humano rechazado definitivamente por Compras.',
                    'monto_credito' => 0,
                    'monto' => 5500,
                    'dias_atras' => 1,
                ],
            ];

            foreach ($pedidosGchso as $datosPedido) {
                $this->crearPedido(
                    folio: $datosPedido['folio'],
                    fecha: now()
                        ->subDays(
                            $datosPedido['dias_atras']
                        )
                        ->toDateString(),
                    tipoPedidoId: $tipoGeneral->id,
                    gerenciaId: $gerenciaGchso->id,
                    empresaId: $empresa->id,
                    proyectoId: $proyecto->id,
                    ubicacionId: $ubicacion->id,
                    tipoCompraId: $compraGeneral->id,
                    estadoId: $estadoInicial->id,
                    estadoSolicitud:
                        $datosPedido['estado'],
                    createdBy: $supervisorGchso->id,
                    observaciones:
                        $datosPedido['observaciones'],
                    montoCredito:
                        $datosPedido['monto_credito'],
                    monto:
                        $datosPedido['monto']
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Pedidos internos GTI
            |--------------------------------------------------------------------------
            */

            $tipoServicio = TipoServicio::where(
                'nombre',
                'Mantenimientos'
            )->firstOrFail();

            $pedidoInternoBorrador =
                $this->crearPedido(
                    folio: 'TEST-GTI-INT-01',
                    fecha: now()
                        ->subDays(3)
                        ->toDateString(),
                    tipoPedidoId: $tipoInterno->id,
                    gerenciaId: $gerenciaGti->id,
                    empresaId: $empresa->id,
                    proyectoId: $proyecto->id,
                    ubicacionId: $ubicacion->id,
                    tipoCompraId: $compraGeneral->id,
                    estadoId: $estadoInicial->id,
                    estadoSolicitud:
                        EstadoSolicitudPedido::BORRADOR,
                    createdBy: $supervisorGti->id,
                    observaciones:
                        'Servicio interno de mantenimiento en borrador.',
                    montoCredito: 0,
                    monto: 800
                );

            $this->crearPedidoInterno(
                pedidoId: $pedidoInternoBorrador->id,
                tipoServicioId: $tipoServicio->id,
                descripcion:
                    'Mantenimiento preventivo de equipo.',
                fechaEntrega: now()
                    ->addDays(2)
                    ->toDateString(),
                fechaDevolucion: now()
                    ->addDays(7)
                    ->toDateString()
            );

            $pedidoInternoPendiente =
                $this->crearPedido(
                    folio: 'TEST-GTI-INT-02',
                    fecha: now()
                        ->subDays(2)
                        ->toDateString(),
                    tipoPedidoId: $tipoInterno->id,
                    gerenciaId: $gerenciaGti->id,
                    empresaId: $empresa->id,
                    proyectoId: $proyecto->id,
                    ubicacionId: $ubicacion->id,
                    tipoCompraId: $compraGeneral->id,
                    estadoId: $estadoInicial->id,
                    estadoSolicitud:
                        EstadoSolicitudPedido::PENDIENTE_GERENCIA,
                    createdBy: $supervisorGti->id,
                    observaciones:
                        'Servicio interno pendiente de revisión gerencial.',
                    montoCredito: 0,
                    monto: 1400
                );

            $this->crearPedidoInterno(
                pedidoId: $pedidoInternoPendiente->id,
                tipoServicioId: $tipoServicio->id,
                descripcion:
                    'Revisión preventiva del equipo de red.',
                fechaEntrega: now()
                    ->addDays(3)
                    ->toDateString(),
                fechaDevolucion: now()
                    ->addDays(10)
                    ->toDateString()
            );

            /*
            |--------------------------------------------------------------------------
            | Pedidos de almacén GTI
            |--------------------------------------------------------------------------
            */

            $unidadPieza = Unidad::where(
                'nombre',
                'Pieza'
            )->firstOrFail();

            $unidadCaja = Unidad::where(
                'nombre',
                'Caja'
            )->firstOrFail();

            $pedidoAlmacenBorrador =
                $this->crearPedido(
                    folio: 'TEST-GTI-ALM-01',
                    fecha: now()
                        ->subDays(3)
                        ->toDateString(),
                    tipoPedidoId: $tipoAlmacen->id,
                    gerenciaId: $gerenciaGti->id,
                    empresaId: $empresa->id,
                    proyectoId: $proyecto->id,
                    ubicacionId: $ubicacion->id,
                    tipoCompraId: $compraPapeleria->id,
                    estadoId: $estadoInicial->id,
                    estadoSolicitud:
                        EstadoSolicitudPedido::BORRADOR,
                    createdBy: $supervisorGti->id,
                    observaciones:
                        'Pedido de almacén en borrador con partidas de prueba.',
                    montoCredito: 500,
                    monto: 1500
                );

            $this->crearDetalle(
                pedidoId: $pedidoAlmacenBorrador->id,
                partida: 1,
                cantidad: 10,
                unidadId: $unidadPieza->id,
                descripcion:
                    'Carpeta tamaño carta',
                uso:
                    'Uso administrativo',
                credito: false,
                fechaPago: now()->toDateString(),
                codigo:
                    'TEST-CARP-001'
            );

            $this->crearDetalle(
                pedidoId: $pedidoAlmacenBorrador->id,
                partida: 2,
                cantidad: 2,
                unidadId: $unidadCaja->id,
                descripcion:
                    'Papel tamaño carta',
                uso:
                    'Impresiones administrativas',
                credito: true,
                fechaPago: now()
                    ->addDays(30)
                    ->toDateString(),
                codigo:
                    'TEST-PAPEL-001'
            );

            $pedidoAlmacenCompras =
                $this->crearPedido(
                    folio: 'TEST-GTI-ALM-02',
                    fecha: now()
                        ->subDay()
                        ->toDateString(),
                    tipoPedidoId: $tipoAlmacen->id,
                    gerenciaId: $gerenciaGti->id,
                    empresaId: $empresa->id,
                    proyectoId: $proyecto->id,
                    ubicacionId: $ubicacion->id,
                    tipoCompraId: $compraPapeleria->id,
                    estadoId: $estadoInicial->id,
                    estadoSolicitud:
                        EstadoSolicitudPedido::ENVIADO_COMPRAS,
                    createdBy: $supervisorGti->id,
                    observaciones:
                        'Pedido de almacén listo para autorización de Compras.',
                    montoCredito: 1000,
                    monto: 2800
                );

            $this->crearDetalle(
                pedidoId: $pedidoAlmacenCompras->id,
                partida: 1,
                cantidad: 4,
                unidadId: $unidadCaja->id,
                descripcion:
                    'Caja de tóner para impresora',
                uso:
                    'Impresión de documentación administrativa',
                credito: true,
                fechaPago: now()
                    ->addDays(30)
                    ->toDateString(),
                codigo:
                    'TEST-TONER-001'
            );

            $gerenciasPrueba = [
                [
                    'gerencia' => $gerenciaGti,
                    'supervisor' => $supervisorGti,
                ],
                [
                    'gerencia' => $gerenciaGchso,
                    'supervisor' => $supervisorGchso,
                ],
            ];

            $estadosFlujo = [
                EstadoSolicitudPedido::BORRADOR,
                EstadoSolicitudPedido::PENDIENTE_GERENCIA,
                EstadoSolicitudPedido::RECHAZADO_GERENCIA,
                EstadoSolicitudPedido::AUTORIZADO_GERENCIA,
                EstadoSolicitudPedido::ENVIADO_COMPRAS,
                EstadoSolicitudPedido::EN_PROCESO,
                EstadoSolicitudPedido::RECHAZADO_COMPRAS,
                EstadoSolicitudPedido::ATENDIDO,
            ];

            for ($numero = 1; $numero <= 32; $numero++) {
                $indice = $numero - 1;
                $contexto = $gerenciasPrueba[$indice % 2];
                $estadoSolicitud = $estadosFlujo[
                    intdiv($indice, 2) % count($estadosFlujo)
                ];
                $tipoIndex = $indice % 3;

                if ($tipoIndex === 0) {
                    $tipoPedidoId = $tipoGeneral->id;
                } elseif ($tipoIndex === 1) {
                    $tipoPedidoId = $tipoInterno->id;
                } else {
                    $tipoPedidoId = $tipoAlmacen->id;
                }

                $consecutivo = str_pad(
                    (string) $numero,
                    3,
                    '0',
                    STR_PAD_LEFT
                );

                $pedidoLote = $this->crearPedido(
                    folio: 'TEST-POBLADO-'.$consecutivo,
                    fecha: now()
                        ->subDays(10 + $numero)
                        ->toDateString(),
                    tipoPedidoId: $tipoPedidoId,
                    gerenciaId: $contexto['gerencia']->id,
                    empresaId: $empresa->id,
                    proyectoId: $proyecto->id,
                    ubicacionId: $ubicacion->id,
                    tipoCompraId: $tipoIndex === 2
                        ? $compraPapeleria->id
                        : $compraGeneral->id,
                    estadoId: $estadoInicial->id,
                    estadoSolicitud: $estadoSolicitud,
                    createdBy: $contexto['supervisor']->id,
                    observaciones:
                        'Pedido de prueba de lote '.$consecutivo
                        .' para revisar busquedas y filtros.',
                    montoCredito: $numero % 4 === 0 ? 500 : 0,
                    monto: 750 + ($numero * 275)
                );

                if ($tipoIndex === 1) {
                    $this->crearPedidoInterno(
                        pedidoId: $pedidoLote->id,
                        tipoServicioId: $tipoServicio->id,
                        descripcion:
                            'Servicio de prueba de lote '.$consecutivo,
                        fechaEntrega: now()
                            ->addDays(2 + ($numero % 6))
                            ->toDateString(),
                        fechaDevolucion: now()
                            ->addDays(7 + ($numero % 8))
                            ->toDateString()
                    );
                } elseif ($tipoIndex === 2) {
                    $this->crearDetalle(
                        pedidoId: $pedidoLote->id,
                        partida: 1,
                        cantidad: 2 + ($numero % 8),
                        unidadId: $numero % 2 === 0
                            ? $unidadPieza->id
                            : $unidadCaja->id,
                        descripcion:
                            'Material de prueba de lote '.$consecutivo,
                        uso:
                            'Prueba de filtros por tipo, estado y gerencia.',
                        credito: $numero % 3 === 0,
                        fechaPago: now()
                            ->addDays(10 + ($numero % 20))
                            ->toDateString(),
                        codigo: 'LOTE-'.$consecutivo
                    );
                }
            }
        });

        if ($this->command) {
            $this->command->info(
                'Pedidos de prueba creados correctamente.'
            );
        }
    }

    /**
     * Crear o actualizar un pedido.
     */
    private function crearPedido(
        string $folio,
        string $fecha,
        int $tipoPedidoId,
        int $gerenciaId,
        int $empresaId,
        int $proyectoId,
        int $ubicacionId,
        int $tipoCompraId,
        int $estadoId,
        EstadoSolicitudPedido $estadoSolicitud,
        int $createdBy,
        string $observaciones,
        int $montoCredito,
        int $monto
    ): Pedido {
        $pedido = Pedido::updateOrCreate(
            [
                'folio' => $folio,
            ],
            [
                'fecha' => $fecha,
                'tipo_pedido_id' => $tipoPedidoId,
                'gerencia_id' => $gerenciaId,
                'empresa_id' => $empresaId,
                'proyecto_id' => $proyectoId,
                'ubicacion_id' => $ubicacionId,
                'tipo_compra_id' => $tipoCompraId,
                'estado_id' => $estadoId,
                'estado_solicitud' => $estadoSolicitud,
                'observaciones' => $observaciones,
                'monto_credito' => $montoCredito,
                'monto' => $monto,
                'created_by' => $createdBy,
            ]
        );

        $tipoPedido = TipoPedido::findOrFail($tipoPedidoId);

        // Solo los pedidos generales llevan proveedor.
        if (strtolower(trim($tipoPedido->nombre)) === 'pedido general') {
            $pedido->update([
                'proveedor_id' => Proveedor::orderBy('id')->value('id'),
            ]);
        }

        if (
            strtolower(trim($tipoPedido->nombre)) !== 'pedido almacen'
            && !$pedido->detallesPedido()->exists()
        ) {
            $unidad = Unidad::where('nombre', 'Pieza')->firstOrFail();
            $this->crearDetalle(
                pedidoId: $pedido->id,
                partida: 1,
                cantidad: 1,
                unidadId: $unidad->id,
                descripcion: 'Partida de muestra '.$pedido->folio,
                uso: $observaciones,
                credito: false,
                fechaPago: $fecha,
                codigo: 'SEED-'.$pedido->id
            );
        }

        // Los pedidos ya recibidos por Compras tienen su folio de Compras,
        // igual que al marcarlos como recibidos en el sistema.
        if (in_array($estadoSolicitud, [
            EstadoSolicitudPedido::EN_PROCESO,
            EstadoSolicitudPedido::ATENDIDO,
        ], true)) {
            app(FolioComprasService::class)->crearPara($pedido);
        }

        $this->registrarAutorizaciones($pedido, $estadoSolicitud, $gerenciaId);

        return $pedido;
    }

    /**
     * Autorizaciones que el flujo real deja según el estado del pedido:
     * la de Gerencia desde que se envía a revisión y la de Compras desde
     * que el Supervisor lo confirma. Sin ellas, el Gerente o Compras no
     * tendrían la acción para resolver el pedido desde el panel.
     */
    private function registrarAutorizaciones(
        Pedido $pedido,
        EstadoSolicitudPedido $estado,
        int $gerenciaId
    ): void {
        $resultadoGerencia = match ($estado) {
            EstadoSolicitudPedido::BORRADOR => null,
            EstadoSolicitudPedido::PENDIENTE_GERENCIA => 'Pendiente',
            EstadoSolicitudPedido::RECHAZADO_GERENCIA => 'Rechazado',
            default => 'Autorizado',
        };

        $resultadoCompras = match ($estado) {
            EstadoSolicitudPedido::ENVIADO_COMPRAS => 'Pendiente',
            EstadoSolicitudPedido::EN_PROCESO,
            EstadoSolicitudPedido::ATENDIDO => 'Recibido',
            EstadoSolicitudPedido::RECHAZADO_COMPRAS => 'Rechazado',
            default => null,
        };

        $gerente = fn ($consulta) => Usuario::query()
            ->whereHas('tipoUsuario', fn ($q) => $q->where('nombre', 'Gerente'))
            ->tap($consulta)
            ->firstOrFail();

        if ($resultadoGerencia !== null) {
            $this->registrarAutorizacion(
                $pedido,
                'Gerencia',
                $resultadoGerencia,
                $gerente(fn ($q) => $q->where('gerencia_id', $gerenciaId))
            );
        }

        if ($resultadoCompras !== null) {
            $this->registrarAutorizacion(
                $pedido,
                'Compras',
                $resultadoCompras,
                $gerente(fn ($q) => $q->whereHas('gerencia', fn ($g) => $g->where('code', 'GComp')))
            );
        }
    }

    /**
     * Una autorización por pedido y tipo; al volver a ejecutar el seeder
     * se actualiza en lugar de duplicarse.
     */
    private function registrarAutorizacion(
        Pedido $pedido,
        string $tipo,
        string $resultado,
        Usuario $responsable
    ): void {
        $pendiente = $resultado === 'Pendiente';

        Autorizacion::updateOrCreate(
            [
                'pedidos_id' => $pedido->id,
                'tipo_autorizacion' => $tipo,
            ],
            [
                'usuarios_id' => $responsable->id,
                'resultado' => $resultado,
                'proceso_autorizado' => in_array($resultado, ['Autorizado', 'Recibido'], true),
                'fecha_autorizacion' => $pendiente ? '' : now()->format('d/m/Y H:i'),
                'observaciones' => $resultado === 'Rechazado' ? 'Rechazo de prueba.' : '',
            ]
        );
    }

    /**
     * Crear o actualizar información
     * de un pedido interno.
     */
    private function crearPedidoInterno(
        int $pedidoId,
        int $tipoServicioId,
        string $descripcion,
        string $fechaEntrega,
        string $fechaDevolucion
    ): void {
        DB::table('pedido_internos')->updateOrInsert(
            [
                'pedido_id' => $pedidoId,
            ],
            [
                'tipo_servicio_id' =>
                    $tipoServicioId,

                'descripcion' =>
                    $descripcion,

                'fecha_entrega' =>
                    $fechaEntrega,

                'fecha_devolucion' =>
                    $fechaDevolucion,

                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }

    /**
     * Crear o actualizar una partida
     * de un pedido de almacén.
     */
    private function crearDetalle(
        int $pedidoId,
        int $partida,
        int $cantidad,
        int $unidadId,
        string $descripcion,
        string $uso,
        bool $credito,
        string $fechaPago,
        string $codigo
    ): void {
        DB::table('detalle_pedidos')->updateOrInsert(
            [
                'pedido_id' => $pedidoId,
                'partida' => $partida,
            ],
            [
                'cantidad' => $cantidad,
                'unidad_id' => $unidadId,
                'descripcion' => $descripcion,
                'uso' => $uso,
                'credito' => $credito,
                'fecha_pago' => $fechaPago,
                'codigo' => $codigo,
                'deleted_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }
}