<?php

namespace App\Http\Controllers\Api\Compras;

use App\Enums\EstadoSolicitudPedido;
use App\Http\Controllers\Controller;
use App\Models\Compras\Autorizacion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class AutorizacionController extends Controller
{
    /**
     * Mostrar las autorizaciones pendientes del usuario.
     */
    public function vistaIndex()
    {
        $usuario = Auth::user();

        $autorizaciones = Autorizacion::with([
            'usuario.trabajador',
            'pedido.tipoPedido',
            'pedido.gerencia',
            'pedido.empresa',
        ])
            ->where('usuarios_id', $usuario->id)
            ->where('resultado', 'Pendiente')
            ->orderByDesc('id')
            ->paginate(10);

        return view('Compras.Autorizacion.index', compact('autorizaciones'));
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

        $datos = $request->validate([
            'resultado' => 'required|in:Autorizado,Rechazado',
            'observaciones' => 'nullable|string|max:150',
        ]);

        $pedido = $autorizacion->pedido;

        if (!$pedido) {
            return redirect()
                ->route('autorizacion.index')
                ->with('error', 'No se encontró el pedido relacionado.');
        }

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
                $resultado === 'Autorizado' ? 'autorizarCompras' : 'rechazarCompras',
                $pedido
            );

            $nuevoEstado = $resultado === 'Autorizado'
                ? EstadoSolicitudPedido::EN_PROCESO
                : EstadoSolicitudPedido::RECHAZADO_COMPRAS;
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
            $autorizacion->update([
                'proceso_autorizado' => true,
                'resultado' => $resultado,
                'fecha_autorizacion' => now()->format('d/m/Y H:i'),
                'observaciones' => $datos['observaciones'] ?? '',
            ]);

            $pedido->update([
                'estado_solicitud' => $nuevoEstado,
            ]);
        });

        $mensaje = $resultado === 'Autorizado'
            ? 'El pedido fue autorizado correctamente.'
            : 'El pedido fue rechazado correctamente.';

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
            ->with('error', 'No se permite eliminar autorizaciones desde este módulo.');
    }

    /**
     * Verificar que la autorización esté asignada al usuario actual.
     */
    private function perteneceAlUsuario(Autorizacion $autorizacion): bool
    {
        return (int) $autorizacion->usuarios_id === (int) Auth::id();
    }
}