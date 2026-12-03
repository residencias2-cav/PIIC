@php
    $usuarioActual = auth()->user();
    $autorizacionPendiente = $pedido->autorizaciones->first(
        fn ($autorizacion) => $autorizacion->resultado === 'Pendiente'
            && (
                (int) $autorizacion->usuarios_id === (int) $usuarioActual?->id
                || (
                    $autorizacion->tipo_autorizacion === 'Compras'
                    && $usuarioActual?->esGerenteCompras()
                )
            )
    );
    $soloEditar = $usuarioActual?->esSupervisor()
        && (int) $pedido->created_by === (int) $usuarioActual->id
        && in_array(
            $pedido->getRawOriginal('estado_solicitud'),
            [
                \App\Enums\EstadoSolicitudPedido::BORRADOR->value,
                \App\Enums\EstadoSolicitudPedido::RECHAZADO_GERENCIA->value,
                \App\Enums\EstadoSolicitudPedido::DEVUELTO_COMPRAS->value,
            ],
            true
        );
@endphp

<div class="pedido-acciones">
    @if ($mostrarReportes ?? false)
        @can('view', $pedido)
            <a
                href="{{ route('pedido.reporte.pdf', $pedido) }}"
                class="icono-accion pedido-reporte-accion"
                title="Descargar reporte PDF"
                aria-label="Descargar reporte PDF de {{ $pedido->folio }}"
            >PDF</a>
            <a
                href="{{ route('pedido.reporte.excel', $pedido) }}"
                class="icono-accion pedido-reporte-accion"
                title="Descargar reporte Excel"
                aria-label="Descargar reporte Excel de {{ $pedido->folio }}"
            >XLSX</a>
        @endcan
    @endif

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
                data-system-confirm="¿Deseas eliminar el pedido {{ $pedido->folio }}? Se quitará de la lista activa."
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
            @if ($autorizacionPendiente)
                <a
                    href="{{ route('autorizacion.edit', $autorizacionPendiente) }}"
                    class="icono-accion"
                    title="Revisar pedido antes de decidir"
                    aria-label="Revisar pedido antes de decidir"
                >
                    @include('Compras.Pedido.partials.icono', ['icono' => 'ver'])
                </a>
            @endif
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

    @can('procesar', $pedido)
        @if ($autorizacionPendiente)
            <a
                href="{{ route('autorizacion.edit', $autorizacionPendiente) }}"
                class="icono-accion"
                title="Revisar pedido y registrar su recepción"
                aria-label="Revisar pedido y registrar su recepción"
            >
                @include('Compras.Pedido.partials.icono', ['icono' => 'ver'])
            </a>
        @endif
    @endcan
</div>
