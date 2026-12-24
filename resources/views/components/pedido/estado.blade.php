{{--
    Etiqueta con el estado de solicitud de un pedido.
    Uso: <x-pedido.estado :pedido="$pedido" />
--}}
@props(['pedido'])

@php
    $valor = $pedido->getRawOriginal('estado_solicitud');
    $estado = \App\Enums\EstadoSolicitudPedido::tryFrom((string) $valor);
@endphp

<span {{ $attributes->class(['estado', 'estado-' . ($estado?->claseCss() ?? 'sin-estado')]) }}>
    {{ $estado?->value ?? $valor ?? 'Sin estado' }}
</span>
