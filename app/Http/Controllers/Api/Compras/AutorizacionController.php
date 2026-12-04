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
            ->with('error', 'Las autorizaciones se generan mediante el proceso de pedidos.');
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

        return view('Compras.Autorizacion.edit', compact('autorizacion'));
    }

    /**
     * Autorizar o rechazar un pedido.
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

        $resultadosPermitidos = $autorizacion->tipo_autorizacion === 'Compras'
            ? ['Recibido', 'Devuelto', 'Rechazado']
            : ['Autorizado', 'Rechazado'];

        $datos = $request->validate([
            'resultado' => ['required', 'in:'.implode(',', $resultadosPermitidos)],
            'observaciones' => [
                'nullable',
                'string',
                'max:150',
                'required_if:resultado,Devuelto,Rechazado',
            ],
        ]);

        $resultado = $datos['resultado'];

        if ($autorizacion->tipo_autorizacion === 'Gerencia') {
            Gate::authorize(
                $resultado === 'Autorizado' ? 'autorizar' : 'rechazar',
                $pedido
            );

            $nuevoEstado = $resultado === 'Autorizado'
                ? EstadoSolicitudPedido::AUTORIZADO_GERENCIA
                : EstadoSolicitudPedido::RECHAZADO_GERENCIA;
        } elseif ($autorizacion->tipo_autorizacion === 'Compras') {
            Gate::authorize(
                $resultado === 'Rechazado' ? 'rechazarCompras' : 'procesar',
                $pedido
            );

            $nuevoEstado = $resultado === 'Recibido'
                ? EstadoSolicitudPedido::EN_PROCESO
                : ($resultado === 'Devuelto'
                    ? EstadoSolicitudPedido::DEVUELTO_COMPRAS
                    : EstadoSolicitudPedido::RECHAZADO_COMPRAS);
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
                    'autorizacion' => 'Esta autorización ya no está disponible para procesarse.',
                ]);
            }

            $pedidoBloqueado = Pedido::whereKey($pedido->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            Gate::authorize(
                $autorizacionBloqueada->tipo_autorizacion === 'Gerencia'
                    ? ($resultado === 'Autorizado' ? 'autorizar' : 'rechazar')
                    : ($resultado === 'Rechazado' ? 'rechazarCompras' : 'procesar'),
                $pedidoBloqueado
            );

            $estadoAnterior = $pedidoBloqueado->getRawOriginal('estado_solicitud');
            $observaciones = $datos['observaciones'] ?? '';

            $autorizacionBloqueada->update([
                'proceso_autorizado' => in_array(
                    $resultado,
                    ['Autorizado', 'Recibido'],
                    true
                ),
                'resultado' => $resultado,
                'fecha_autorizacion' => now()->format('d/m/Y H:i'),
                'observaciones' => $observaciones,
            ]);

            if (
                $autorizacionBloqueada->tipo_autorizacion === 'Compras'
                && $resultado === 'Recibido'
            ) {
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
                strtolower($autorizacionBloqueada->tipo_autorizacion).'_'.$resultado,
                $estadoAnterior,
                $nuevoEstado->value,
                $observaciones
            );
        });

        $notificacionEnviada = app(PedidoTrackingService::class)->registrarNotificacion(
            $pedido,
            'Supervisor',
            (int) $pedido->created_by
        );

        $mensaje = $autorizacion->tipo_autorizacion === 'Gerencia'
            ? ($resultado === 'Autorizado'
                ? 'El pedido fue autorizado por Gerencia.'
                : 'Gerencia devolvió el pedido al supervisor para correcciones.')
            : ($resultado === 'Recibido'
                ? 'Compras registró la recepción del pedido.'
                : ($resultado === 'Devuelto'
                    ? 'Compras devolvió el pedido para correcciones.'
                    : 'El pedido fue rechazado definitivamente por Compras.'));

        $respuesta = redirect()
            ->route('autorizacion.index')
            ->with('success', $mensaje);

        return $notificacionEnviada
            ? $respuesta
            : $respuesta->with(
                'warning',
                'El cambio se guardó, pero no fue posible enviar el correo. Contacta al área de soporte.'
            );
    }

    /**
     * No se permite eliminar autorizaciones.
     */
    public function destroy(Autorizacion $autorizacion)
    {
        return redirect()
            ->route('autorizacion.index')
            ->with('error', 'No se permite eliminar autorizaciones desde este módulo.');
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