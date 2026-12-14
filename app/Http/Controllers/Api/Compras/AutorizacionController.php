<?php

namespace App\Http\Controllers\Api\Compras;

use App\Enums\EstadoSolicitudPedido;
use App\Http\Controllers\Controller;
use App\Models\Compras\Autorizacion;
use App\Models\Compras\Pedido;
use App\Services\Compras\PedidoTrackingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class AutorizacionController extends Controller
{
    /**
     * Mostrar las autorizaciones pendientes del usuario.
     */
    public function vistaIndex()
    {
        $usuario = Auth::user();

        $consulta = Autorizacion::with([
            'usuario.trabajador',
            'pedido.tipoPedido',
            'pedido.gerencia',
            'pedido.empresa',
        ])
            ->where('resultado', 'Pendiente');

        if ($usuario->esGerenteCompras()) {
            $consulta->where(function ($query) use ($usuario) {
                $query
                    ->where('usuarios_id', $usuario->id)
                    ->orWhere('tipo_autorizacion', 'Compras');
            });
        } else {
            $consulta
                ->where('usuarios_id', $usuario->id)
                ->where('tipo_autorizacion', '!=', 'Compras');
        }

        $autorizaciones = $consulta
            ->orderByDesc('id')
            ->paginate(10);

        return view(
            'Compras.Autorizacion.index',
            compact('autorizaciones')
        );
    }

    /**
     * No se permite crear autorizaciones manualmente.
     */
    public function vistaCreate()
    {
        return redirect()
            ->route('autorizacion.index');
    }

    public function store(Request $request)
    {
        return redirect()
            ->route('autorizacion.index')
            ->with(
                'error',
                'Las autorizaciones se generan mediante el proceso de pedidos.'
            );
    }

    /**
     * Mostrar el pedido que requiere autorización.
     */
    public function vistaEdit(Autorizacion $autorizacion)
    {
        if (!$this->perteneceAlUsuario($autorizacion)) {
            abort(403, 'No tienes permiso para consultar esta autorización.');
        }

        if ($autorizacion->resultado !== 'Pendiente') {
            return redirect()
                ->route('autorizacion.index')
                ->with('error', 'Esta autorización ya fue procesada.');
        }

        $autorizacion->load([
            'usuario.trabajador',
            'pedido.tipoPedido',
            'pedido.gerencia',
            'pedido.empresa',
            'pedido.proyecto',
            'pedido.ubicacion',
            'pedido.tipoCompra',
            'pedido.estado',
            'pedido.creador.trabajador',
            'pedido.detallesPedido.unidad',
            'pedido.pedidosInternos.tipoServicio',
        ]);

        return view(
            'Compras.Autorizacion.edit',
            compact('autorizacion')
        );
    }

    /**
     * Autorizar, rechazar o recibir un pedido.
     */
    public function update(Request $request, Autorizacion $autorizacion)
    {
        if (!$this->perteneceAlUsuario($autorizacion)) {
            abort(403, 'No tienes permiso para procesar esta autorización.');
        }

        if ($autorizacion->resultado !== 'Pendiente') {
            return redirect()
                ->route('autorizacion.index')
                ->with('error', 'Esta autorización ya fue procesada.');
        }

        $pedido = $autorizacion->pedido;

        if (!$pedido) {
            return redirect()
                ->route('autorizacion.index')
                ->with('error', 'No se encontró el pedido relacionado.');
        }

        $esCompras = $autorizacion->tipo_autorizacion === 'Compras';

        $resultadosPermitidos = $esCompras
            ? ['Recibido', 'Devuelto', 'Rechazado']
            : ['Autorizado', 'Rechazado'];

        $reglas = [
            'resultado' => [
                'required',
                'in:' . implode(',', $resultadosPermitidos),
            ],
            'observaciones' => [
                'nullable',
                'string',
                'max:150',
                'required_if:resultado,Devuelto,Rechazado',
            ],
        ];

        /*
         * Los datos económicos solamente pueden capturarse
         * cuando Gerencia de Compras recibe el pedido.
         */
        if ($esCompras) {
            $reglas['monto'] = [
                'required_if:resultado,Recibido',
                'numeric',
                'min:0',
            ];

            $reglas['monto_credito'] = [
                'required_if:resultado,Recibido',
                'numeric',
                'min:0',
            ];

            $reglas['observaciones_pedido'] = [
                'nullable',
                'string',
                'max:200',
            ];
        } else {
            $reglas['monto'] = ['prohibited'];
            $reglas['monto_credito'] = ['prohibited'];
            $reglas['observaciones_pedido'] = ['prohibited'];
        }

        $datos = $request->validate($reglas);

        $resultado = $datos['resultado'];

        /*
         * Validar permisos y determinar el nuevo estado.
         */
        if ($autorizacion->tipo_autorizacion === 'Gerencia') {
            Gate::authorize(
                $resultado === 'Autorizado'
                    ? 'autorizar'
                    : 'rechazar',
                $pedido
            );

            $nuevoEstado = $resultado === 'Autorizado'
                ? EstadoSolicitudPedido::AUTORIZADO_GERENCIA
                : EstadoSolicitudPedido::RECHAZADO_GERENCIA;

        } elseif ($esCompras) {
            Gate::authorize(
                $resultado === 'Rechazado'
                    ? 'rechazarCompras'
                    : 'procesar',
                $pedido
            );

            $nuevoEstado = $resultado === 'Recibido'
                ? EstadoSolicitudPedido::EN_PROCESO
                : (
                    $resultado === 'Devuelto'
                        ? EstadoSolicitudPedido::DEVUELTO_COMPRAS
                        : EstadoSolicitudPedido::RECHAZADO_COMPRAS
                );

        } else {
            return redirect()
                ->route('autorizacion.index')
                ->with('error', 'El tipo de autorización no es válido.');
        }

        DB::transaction(function () use (
            $autorizacion,
            $pedido,
            $resultado,
            $nuevoEstado,
            $datos
        ) {
            $autorizacionBloqueada = Autorizacion::whereKey(
                $autorizacion->getKey()
            )
                ->lockForUpdate()
                ->firstOrFail();

            if (
                !$this->perteneceAlUsuario($autorizacionBloqueada)
                || $autorizacionBloqueada->resultado !== 'Pendiente'
            ) {
                throw ValidationException::withMessages([
                    'autorizacion' =>
                        'Esta autorización ya no está disponible para procesarse.',
                ]);
            }

            $pedidoBloqueado = Pedido::whereKey($pedido->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $esAutorizacionGerencia =
                $autorizacionBloqueada->tipo_autorizacion === 'Gerencia';

            Gate::authorize(
                $esAutorizacionGerencia
                    ? (
                        $resultado === 'Autorizado'
                            ? 'autorizar'
                            : 'rechazar'
                    )
                    : (
                        $resultado === 'Rechazado'
                            ? 'rechazarCompras'
                            : 'procesar'
                    ),
                $pedidoBloqueado
            );

            $estadoAnterior = $pedidoBloqueado
                ->getRawOriginal('estado_solicitud');

            /*
             * Estas observaciones pertenecen a la autorización,
             * no al campo observaciones del pedido.
             */
            $observacionesAutorizacion =
                $datos['observaciones'] ?? '';

            $autorizacionBloqueada->update([
                'proceso_autorizado' => in_array(
                    $resultado,
                    ['Autorizado', 'Recibido'],
                    true
                ),
                'resultado' => $resultado,
                'fecha_autorizacion' => now()->format('d/m/Y H:i'),
                'observaciones' => $observacionesAutorizacion,
            ]);

            /*
             * Cuando Compras recibe el pedido,
             * guarda los datos económicos y las observaciones
             * directamente en el pedido.
             */
            if (
                $autorizacionBloqueada->tipo_autorizacion === 'Compras'
                && $resultado === 'Recibido'
            ) {
                $pedidoBloqueado->update([
                    'monto' => $datos['monto'],
                    'monto_credito' => $datos['monto_credito'],
                    'observaciones' =>
                        $datos['observaciones_pedido'] ?? null,
                ]);

                app(PedidoTrackingService::class)
                    ->registrarRecepcionCompras($pedidoBloqueado);

            } else {
                $pedidoBloqueado->update([
                    'estado_solicitud' => $nuevoEstado,
                ]);
            }

            app(PedidoTrackingService::class)->registrarEvento(
                $pedidoBloqueado,
                Auth::user(),
                strtolower(
                    $autorizacionBloqueada->tipo_autorizacion
                ) . '_' . $resultado,
                $estadoAnterior,
                $nuevoEstado->value,
                $observacionesAutorizacion
            );
        });

        app(PedidoTrackingService::class)->registrarNotificacion(
            $pedido,
            'Supervisor',
            (int) $pedido->created_by
        );

        $mensaje = $autorizacion->tipo_autorizacion === 'Gerencia'
            ? (
                $resultado === 'Autorizado'
                    ? 'El pedido fue autorizado por Gerencia.'
                    : 'Gerencia devolvió el pedido al supervisor para correcciones.'
            )
            : (
                $resultado === 'Recibido'
                    ? 'Compras registró la recepción del pedido y sus datos económicos.'
                    : (
                        $resultado === 'Devuelto'
                            ? 'Compras devolvió el pedido para correcciones.'
                            : 'El pedido fue rechazado definitivamente por Compras.'
                    )
            );

        return redirect()
            ->route('autorizacion.index')
            ->with('success', $mensaje);
    }

    /**
     * No se permite eliminar autorizaciones.
     */
    public function destroy(Autorizacion $autorizacion)
    {
        return redirect()
            ->route('autorizacion.index')
            ->with(
                'error',
                'No se permite eliminar autorizaciones desde este módulo.'
            );
    }

    /**
     * Verificar que la autorización esté asignada al usuario actual.
     */
    private function perteneceAlUsuario(Autorizacion $autorizacion): bool
    {
        if ($autorizacion->tipo_autorizacion === 'Compras') {
            return $autorizacion->resultado === 'Pendiente'
                && Auth::user()?->esGerenteCompras();
        }

        return (int) $autorizacion->usuarios_id === (int) Auth::id();
    }
}