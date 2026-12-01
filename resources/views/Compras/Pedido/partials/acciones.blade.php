@php
    $usuarioActual = auth()->user();
    $soloEditar = $usuarioActual?->esSupervisor()
        && (int) $pedido->created_by === (int) $usuarioActual->id
        && in_array(
            $pedido->getRawOriginal('estado_solicitud'),
            [
                \App\Enums\EstadoSolicitudPedido::BORRADOR->value,
                \App\Enums\EstadoSolicitudPedido::RECHAZADO_GERENCIA->value,
            ],
            true
        );
@endphp

<div class="pedido-acciones">
    @if (! $soloEditar && ($mostrarVer ?? true))
        @can('view', $pedido)
            <a
                href="{{ route('pedido.show', $pedido) }}"
                class="icono-accion"
                title="Ver pedido"
                aria-label="Ver pedido"
            >
                @include('Compras.Pedido.partials.icono', ['icono' => 'ver'])
            </a>
        @endcan
    @endif

    @can('update', $pedido)
        <a
            href="{{ route('pedido.edit', $pedido) }}"
            class="icono-accion"
            title="Editar pedido"
            aria-label="Editar pedido"
        >
            @include('Compras.Pedido.partials.icono', ['icono' => 'editar'])
        </a>
    @endcan

    @if (! $soloEditar)
        @can('delete', $pedido)
            <form
                action="{{ route('pedido.destroy', $pedido) }}"
                method="POST"
                onsubmit="return confirm('¿Deseas eliminar este pedido?');"
            >
                @csrf
                @method('DELETE')
                <button type="submit" class="icono-accion" title="Eliminar pedido" aria-label="Eliminar pedido">
                    @include('Compras.Pedido.partials.icono', ['icono' => 'eliminar'])
                </button>
            </form>
        @endcan
    @endif

    @if ($mostrarAccionesGerencia ?? false)
        @can('autorizar', $pedido)
            <form action="{{ route('pedido.gerencia.autorizar', $pedido) }}" method="POST">
                @csrf
                @method('PATCH')
                <button type="submit" class="icono-accion" title="Autorizar pedido" aria-label="Autorizar pedido">
                    @include('Compras.Pedido.partials.icono', ['icono' => 'autorizar'])
                </button>
            </form>

            <form action="{{ route('pedido.gerencia.rechazar', $pedido) }}" method="POST">
                @csrf
                @method('PATCH')
                <button type="submit" class="icono-accion" title="Rechazar pedido" aria-label="Rechazar pedido">
                    @include('Compras.Pedido.partials.icono', ['icono' => 'rechazar'])
                </button>
            </form>
        @endcan
    @endif

    @can('enviarACompras', $pedido)
        <form action="{{ route('pedido.compras.enviar', $pedido) }}" method="POST">
            @csrf
            @method('PATCH')
            <button type="submit" class="icono-accion" title="Enviar a Compras" aria-label="Enviar a Compras">
                @include('Compras.Pedido.partials.icono', ['icono' => 'enviar'])
            </button>
        </form>
    @endcan

    @can('autorizarCompras', $pedido)
        <form action="{{ route('pedido.compras.autorizar', $pedido) }}" method="POST">
            @csrf
            @method('PATCH')
            <button type="submit" class="icono-accion" title="Autorizar pedido" aria-label="Autorizar pedido">
                @include('Compras.Pedido.partials.icono', ['icono' => 'autorizar'])
            </button>
        </form>

        <form
            action="{{ route('pedido.compras.rechazar', $pedido) }}"
            method="POST"
            onsubmit="return confirm('El rechazo de Compras es definitivo y el pedido no podrá editarse. ¿Continuar?');"
        >
            @csrf
            @method('PATCH')
            <button type="submit" class="icono-accion" title="Rechazar pedido definitivamente" aria-label="Rechazar pedido definitivamente">
                @include('Compras.Pedido.partials.icono', ['icono' => 'rechazar'])
            </button>
        </form>
    @endcan
</div>
