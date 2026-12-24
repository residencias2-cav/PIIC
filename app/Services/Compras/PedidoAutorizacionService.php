<?php

namespace App\Services\Compras;

use App\Enums\EstadoSolicitudPedido;
use App\Models\Compras\Autorizacion;
use App\Models\Compras\Pedido;
use App\Models\Usuarios\Usuario;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Gestiona el ciclo de vida de los registros Autorizacion
 * relacionados con un pedido.
 *
 * Responsabilidades:
 * - Crear autorizaciones pendientes (Gerencia o Compras).
 * - Buscar el usuario responsable correcto.
 * - Cambiar estado_solicitud del pedido al enviarlo.
 * - Registrar el evento correspondiente vía PedidoTrackingService.
 * - Resolver (cerrar) autorizaciones pendientes al tomar una decisión.
 * - Avisar al responsable de la autorización pendiente.
 *
 * Todos los métodos que escriben en base de datos deben ejecutarse
 * dentro de una transacción DB con lockForUpdate ya aplicado
 * sobre el pedido en el llamador.
 */
class PedidoAutorizacionService
{
    public function __construct(
        private readonly PedidoTrackingService $tracking
    ) {
    }

    /**
     * Crea una autorización pendiente de Gerencia y actualiza el estado
     * del pedido a PENDIENTE_GERENCIA.
     *
     * Estados permitidos de origen: BORRADOR, RECHAZADO_GERENCIA, DEVUELTO_COMPRAS.
     *
     * @throws ValidationException  Si el estado no es válido o no existe gerente.
     */
    public function enviarAGerencia(Pedido $pedido): void
    {
        if (
            ! in_array(
                $pedido->getRawOriginal('estado_solicitud'),
                [
                    EstadoSolicitudPedido::BORRADOR->value,
                    EstadoSolicitudPedido::RECHAZADO_GERENCIA->value,
                    EstadoSolicitudPedido::DEVUELTO_COMPRAS->value,
                ],
                true
            )
        ) {
            throw ValidationException::withMessages([
                'pedido' => 'El pedido no se encuentra disponible para enviarse a Gerencia.',
            ]);
        }

        $gerente = Usuario::where('gerencia_id', $pedido->gerencia_id)
            ->whereHas('tipoUsuario', function ($query) {
                $query->where('nombre', 'Gerente');
            })
            ->first();

        if (! $gerente) {
            throw ValidationException::withMessages([
                'gerencia' => 'No se encontró un gerente responsable para esta gerencia.',
            ]);
        }

        $this->registrarPendiente($pedido, $gerente, 'Gerencia');

        $estadoAnterior = $pedido->getRawOriginal('estado_solicitud');
        $pedido->update([
            'estado_solicitud' => EstadoSolicitudPedido::PENDIENTE_GERENCIA,
        ]);

        $this->tracking->registrarEvento(
            $pedido,
            Auth::user(),
            'pedido_enviado_a_gerencia',
            $estadoAnterior,
            EstadoSolicitudPedido::PENDIENTE_GERENCIA->value
        );
    }

    /**
     * Crea una autorización pendiente de Compras y actualiza el estado
     * del pedido a ENVIADO_COMPRAS.
     *
     * Estado requerido de origen: AUTORIZADO_GERENCIA.
     *
     * @throws ValidationException  Si el estado no es válido o no existe gerente de Compras.
     */
    public function enviarACompras(Pedido $pedido): void
    {
        if (
            $pedido->getRawOriginal('estado_solicitud')
            !== EstadoSolicitudPedido::AUTORIZADO_GERENCIA->value
        ) {
            throw ValidationException::withMessages([
                'pedido' => 'El pedido no está autorizado por Gerencia o ya fue enviado a Compras.',
            ]);
        }

        $compras = Usuario::query()
            ->whereHas('tipoUsuario', function ($query) {
                $query->where('nombre', 'Gerente');
            })
            ->whereHas('gerencia', function ($query) {
                $query->where('code', 'GComp');
            })
            ->first();

        if (! $compras) {
            throw ValidationException::withMessages([
                'compras' => 'No se encontró al gerente responsable de Compras en la gerencia GComp.',
            ]);
        }

        $this->registrarPendiente($pedido, $compras, 'Compras');

        $estadoAnterior = $pedido->getRawOriginal('estado_solicitud');
        $pedido->update([
            'estado_solicitud' => EstadoSolicitudPedido::ENVIADO_COMPRAS,
        ]);

        $this->tracking->registrarEvento(
            $pedido,
            Auth::user(),
            'pedido_enviado_a_compras',
            $estadoAnterior,
            EstadoSolicitudPedido::ENVIADO_COMPRAS->value
        );
    }

    /**
     * Gerencia o Compras toman una decisión sobre el pedido: cambia su
     * estado, cierra la autorización pendiente y registra el evento
     * (por ejemplo "gerencia_Autorizado").
     *
     * Debe ejecutarse dentro de una transacción con lockForUpdate
     * ya activo sobre el pedido.
     */
    public function decidir(
        Pedido $pedido,
        string $tipo,
        string $resultado,
        EstadoSolicitudPedido $nuevoEstado,
        ?string $observaciones = null
    ): void {
        $estadoAnterior = $pedido->getRawOriginal('estado_solicitud');

        $pedido->update(['estado_solicitud' => $nuevoEstado]);

        $this->resolver($pedido, $tipo, $resultado, $observaciones);

        $this->tracking->registrarEvento(
            $pedido,
            Auth::user(),
            strtolower($tipo) . '_' . $resultado,
            $estadoAnterior,
            $nuevoEstado->value,
            $observaciones
        );
    }

    /**
     * Compras recibe el pedido: queda en proceso, se genera su folio de
     * Compras y se cierra la autorización de Compras como "Recibido".
     *
     * Debe ejecutarse dentro de una transacción con lockForUpdate
     * ya activo sobre el pedido.
     */
    public function recibirEnCompras(Pedido $pedido): void
    {
        $estadoAnterior = $pedido->getRawOriginal('estado_solicitud');

        $this->tracking->registrarRecepcionCompras($pedido);

        $this->resolver($pedido, 'Compras', 'Recibido');

        $this->tracking->registrarEvento(
            $pedido,
            Auth::user(),
            'compras_recibio_pedido',
            $estadoAnterior,
            EstadoSolicitudPedido::EN_PROCESO->value
        );
    }

    /**
     * Avisa por correo al responsable de la autorización pendiente
     * ("Gerencia" o "Compras"). Llamar después de la transacción.
     *
     * @return bool  false si no se pudo enviar el correo.
     */
    public function notificarResponsable(Pedido $pedido, string $tipo): bool
    {
        return $this->tracking->registrarNotificacion(
            $pedido,
            $tipo,
            $this->autorizacionPendiente($pedido, $tipo)?->usuarios_id
        );
    }

    /**
     * Cierra todas las autorizaciones pendientes de un tipo dado,
     * actualizando resultado, proceso_autorizado, fecha y observaciones.
     *
     * Debe ejecutarse dentro de una transacción con lockForUpdate
     * ya activo sobre el pedido.
     */
    public function resolver(
        Pedido $pedido,
        string $tipo,
        string $resultado,
        ?string $observaciones = null
    ): void {
        $autorizaciones = Autorizacion::where('pedidos_id', $pedido->id)
            ->where('tipo_autorizacion', $tipo)
            ->where('resultado', 'Pendiente')
            ->lockForUpdate()
            ->get();

        foreach ($autorizaciones as $autorizacion) {
            $autorizacion->update([
                'proceso_autorizado' => in_array(
                    $resultado,
                    ['Autorizado', 'Recibido'],
                    true
                ),
                'resultado'           => $resultado,
                'fecha_autorizacion'  => now()->format('d/m/Y H:i'),
                'observaciones'       => $observaciones ?? '',
            ]);
        }
    }

    /**
     * Retorna la última autorización pendiente de un tipo dado para el pedido,
     * o null si no existe ninguna.
     *
     * Uso típico: obtener el usuario_id del responsable para enviarle
     * la notificación después de completar la transacción.
     */
    public function autorizacionPendiente(
        Pedido $pedido,
        string $tipo
    ): ?Autorizacion {
        return Autorizacion::where('pedidos_id', $pedido->id)
            ->where('tipo_autorizacion', $tipo)
            ->where('resultado', 'Pendiente')
            ->latest('id')
            ->first();
    }

    /**
     * Registra una nueva autorización pendiente para el responsable dado.
     *
     * Aplica lockForUpdate para evitar duplicados en concurrencia.
     *
     * @throws ValidationException  Si ya existe una autorización pendiente del mismo tipo.
     */
    private function registrarPendiente(
        Pedido $pedido,
        Usuario $responsable,
        string $tipoAutorizacion
    ): void {
        $pendiente = Autorizacion::where('pedidos_id', $pedido->id)
            ->where('tipo_autorizacion', $tipoAutorizacion)
            ->where('resultado', 'Pendiente')
            ->lockForUpdate()
            ->exists();

        if ($pendiente) {
            throw ValidationException::withMessages([
                'pedido' => "Este pedido ya tiene una autorización pendiente de {$tipoAutorizacion}.",
            ]);
        }

        Autorizacion::create([
            'usuarios_id'        => $responsable->id,
            'pedidos_id'         => $pedido->id,
            'proceso_autorizado' => false,
            'tipo_autorizacion'  => $tipoAutorizacion,
            'resultado'          => 'Pendiente',
            'fecha_autorizacion' => '',
            'observaciones'      => '',
        ]);
    }
}
