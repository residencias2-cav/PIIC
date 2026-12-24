{{--
    Tarjeta "Actividad pendiente" de la pantalla de inicio.

    Con un solo grupo se ve como siempre. Con varios (por ejemplo, el
    Gerente de Compras: por autorizar de su gerencia y por recibir en
    Compras), arriba aparece un botón por grupo con su total; el primero
    está seleccionado al entrar y cada botón muestra solo su lista, así
    ninguna lista larga oculta a las demás.

    Uso: <x-panel.actividad :grupos="$actividad" :usuario="$usuario" />
    Cada grupo: ['titulo', 'pedidos', 'autorizaciones', 'oficios', 'vacio'] (ver PanelController).
--}}
@props(['grupos', 'usuario'])

@php
    $total = fn ($grupo) => $grupo['pedidos']->count()
        + $grupo['autorizaciones']->count()
        + $grupo['oficios']->count();
    $conPestanas = count($grupos) > 1;
@endphp

<section class="tarjeta actividad" @if($conPestanas) data-pestanas @endif>

    <h2>Actividad pendiente</h2>

    @if ($conPestanas)
        <div class="actividad-pestanas" role="tablist">
            @foreach ($grupos as $i => $grupo)
                <button
                    type="button"
                    role="tab"
                    id="pestana-actividad-{{ $i }}"
                    class="actividad-pestana {{ $i === 0 ? 'activo' : '' }}"
                    aria-selected="{{ $i === 0 ? 'true' : 'false' }}"
                    aria-controls="lista-actividad-{{ $i }}"
                    data-pestana="lista-actividad-{{ $i }}"
                >
                    {{ $grupo['titulo'] }}
                    <span class="actividad-pestana-total">{{ $total($grupo) }}</span>
                </button>
            @endforeach
        </div>
    @endif

    @foreach ($grupos as $i => $grupo)
        <div
            id="lista-actividad-{{ $i }}"
            @if ($conPestanas)
                role="tabpanel"
                aria-labelledby="pestana-actividad-{{ $i }}"
                @if ($i > 0) hidden @endif
            @endif
        >
            @if ($total($grupo) === 0)
                <div class="estado-vacio">
                    {{ $grupo['vacio'] }}
                </div>
            @else
                @foreach ($grupo['pedidos'] as $pedido)
                    <div class="actividad-item">
                        <strong>{{ $pedido->tipoPedido?->nombre ?? 'Pedido' }}</strong>
                        <span>{{ $pedido->folio }}</span>
                        <x-pedido.estado :pedido="$pedido" />
                        <small>
                            Disponible desde
                            {{ ($pedido->updated_at ?? $pedido->created_at)?->format('d/m/Y H:i') ?? '—' }}
                        </small>
                        @include('Compras.Pedido.partials.acciones', [
                            'pedido' => $pedido,
                            'mostrarVer' => $usuario->esGerente(),
                        ])
                    </div>
                @endforeach

                @foreach ($grupo['autorizaciones'] as $autorizacion)
                    <div class="actividad-item">
                        <strong>{{ $autorizacion->pedido?->tipoPedido?->nombre ?? 'Pedido' }}</strong>
                        <span>{{ $autorizacion->pedido?->folio ?? 'Sin folio' }}</span>
                        <span class="estado estado-pendiente">
                            Autorización pendiente
                        </span>
                        <small>
                            En espera desde
                            {{ $autorizacion->created_at?->format('d/m/Y H:i') ?? '—' }}
                        </small>
                        <a
                            href="{{ route('autorizacion.edit', $autorizacion) }}"
                            class="icono-accion"
                            title="Revisar pedido"
                            aria-label="Revisar pedido"
                        >
                            @include('Compras.Pedido.partials.icono', ['icono' => 'ver'])
                        </a>
                    </div>
                @endforeach

                @foreach ($grupo['oficios'] as $oficio)
                    <div class="actividad-item">
                        <strong>{{ $oficio->tipoOficio?->nombre ?? 'Oficio' }}</strong>
                        <span>{{ $oficio->folio }}</span>
                        <span class="estado estado-pendiente">
                            {{ $oficio->estado?->nombre_estado ?? 'En espera' }}
                        </span>
                        <small>
                            {{ $oficio->asunto }} · Recibido el
                            {{ $oficio->fecha?->format('d/m/Y') ?? '—' }}
                        </small>
                        <a
                            href="{{ route('oficios.pdf.visualizar', [$oficio, $usuario]) }}"
                            class="icono-accion"
                            title="Ver oficio"
                            aria-label="Ver oficio {{ $oficio->folio }}"
                            target="_blank"
                            rel="noopener"
                        >
                            @include('Compras.Pedido.partials.icono', ['icono' => 'ver'])
                        </a>
                    </div>
                @endforeach
            @endif
        </div>
    @endforeach

</section>
