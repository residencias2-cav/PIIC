{{--
    Sección del panel con una tabla de oficios y su buscador.

    Uso:
    <x-panel.tabla-oficios
        id="oficios-recibidos"
        titulo="Oficios recibidos"
        descripcion="…"
        :oficios="$oficios"
        vacio="No tienes oficios recibidos."
        :usuario="$usuario"            (recibidos: se abre la copia del usuario)
        :enlace-todos="route('oficios.index')"   (opcional)
        texto-todos="Ver todos los oficios"
    />

    En los oficios enviados (sin :usuario) el PDF que se abre es el del
    primer destinatario.
--}}
@props([
    'id',
    'titulo',
    'descripcion',
    'oficios',
    'vacio',
    'usuario' => null,
    'enlaceTodos' => null,
    'textoTodos' => null,
])

<article class="panel" id="{{ $id }}">

    <header class="panel-header">
        <h2>{{ $titulo }}</h2>
        <p>{{ $descripcion }}</p>
    </header>

    <div class="panel-body">

        <div class="filtros">
            <input type="search" placeholder="Buscar oficio..." data-busqueda="tabla-{{ $id }}">
        </div>

        <div class="tabla-responsive lista-pedidos-recientes">
            <table id="tabla-{{ $id }}">

                <thead>
                    <tr>
                        <th>Folio</th>
                        <th>Fecha</th>
                        <th>Tipo</th>
                        <th>Asunto</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($oficios as $oficio)
                        @php
                            $estado = $oficio->estado?->nombre_estado;
                            $destinatario = $usuario ?? $oficio->destinatarios->first();
                        @endphp

                        <tr>
                            <td>{{ $oficio->folio }}</td>
                            <td>{{ $oficio->fecha?->format('d/m/Y') ?? 'Sin fecha' }}</td>
                            <td>{{ $oficio->tipoOficio?->nombre ?? 'Sin tipo' }}</td>
                            <td>{{ $oficio->asunto }}</td>
                            <td>
                                <span @class([
                                    'estado',
                                    'estado-pendiente' => $estado === 'En espera',
                                    'estado-cancelado' => $estado === 'Cancelado',
                                    'estado-atendido' => ! in_array($estado, ['En espera', 'Cancelado'], true),
                                ])>
                                    {{ $estado ?? 'Sin estado' }}
                                </span>
                            </td>
                            <td>
                                <div class="pedido-acciones">
                                    @if ($destinatario && auth()->user()->can('verPdf', [$oficio, $destinatario]))
                                        <a
                                            href="{{ route('oficios.pdf.visualizar', [$oficio, $destinatario]) }}"
                                            class="icono-accion"
                                            title="Ver oficio"
                                            aria-label="Ver oficio {{ $oficio->folio }}"
                                            target="_blank"
                                            rel="noopener"
                                        >
                                            @include('Compras.Pedido.partials.icono', ['icono' => 'ver'])
                                        </a>
                                    @endif

                                    @can('update', $oficio)
                                        <a
                                            href="{{ route('oficios.edit', $oficio) }}"
                                            class="icono-accion"
                                            title="Editar oficio"
                                            aria-label="Editar oficio {{ $oficio->folio }}"
                                        >
                                            @include('Compras.Pedido.partials.icono', ['icono' => 'editar'])
                                        </a>
                                    @endcan
                                </div>
                            </td>
                        </tr>

                    @empty

                        <tr>
                            <td colspan="6" class="sin-registros">
                                {{ $vacio }}
                            </td>
                        </tr>

                    @endforelse

                </tbody>
            </table>
        </div>

        @if ($enlaceTodos)
            <div class="panel-footer">
                <a href="{{ $enlaceTodos }}" class="btn btn-secundario">
                    {{ $textoTodos }}
                </a>
            </div>
        @endif

    </div>
</article>
