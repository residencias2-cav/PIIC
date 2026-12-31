{{--
    Sección del panel con una tabla de pedidos recientes y su buscador.

    Uso:
    <x-panel.tabla-pedidos
        id="general"
        titulo="Pedido General"
        descripcion="…"
        :pedidos="$pedidos"
        vacio="No hay pedidos generales actuales."
        :enlace-todos="route('pedido.index', ['tipo' => 1])"   (opcional)
        texto-todos="Ver todos los pedidos generales"
        :historial="true"   (muestra el reporte PDF en las acciones)
        grupo="general"     (opcional: se muestra junto con las demás del grupo)
    />
--}}
@props([
    'id',
    'titulo',
    'descripcion',
    'pedidos',
    'vacio',
    'enlaceTodos' => null,
    'textoTodos' => null,
    'historial' => false,
    'grupo' => null,
])

{{-- data-grupo: la opción del menú con ese id muestra juntas las tablas del grupo. --}}
<article class="panel" id="{{ $id }}" @if ($grupo) data-grupo="{{ $grupo }}" @endif>

    <header class="panel-header">
        <h2>{{ $titulo }}</h2>
        <p>{{ $descripcion }}</p>
    </header>

    <div class="panel-body">

        <div class="filtros">
            <input type="search" placeholder="Buscar pedido..." data-busqueda="tabla-{{ $id }}">
        </div>

        <div class="tabla-responsive lista-pedidos-recientes">
            <table id="tabla-{{ $id }}">

                <thead>
                    <tr>
                        <th>Folio</th>
                        <th>{{ $historial ? 'Fecha de resolución' : 'Fecha' }}</th>
                        <th>Registrado</th>
                        <th>Gerencia</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($pedidos as $pedido)

                        <tr>
                            <td>{{ $pedido->folio }}</td>
                            <td>
                                @if ($historial)
                                    {{ $pedido->ultimoEventoResolucion?->created_at?->format('d/m/Y H:i') ?? 'Sin fecha de resolución' }}
                                @else
                                    {{ $pedido->fecha?->format('d/m/Y') ?? 'Sin fecha' }}
                                @endif
                            </td>
                            <td>{{ $pedido->created_at?->format('d/m/Y H:i') ?? '—' }}</td>
                            <td>{{ $pedido->gerencia?->nombre ?? 'Sin gerencia' }}</td>
                            <td>
                                <x-pedido.estado :pedido="$pedido" />
                            </td>
                            <td>
                                @include('Compras.Pedido.partials.acciones', [
                                    'pedido' => $pedido,
                                    'mostrarReportes' => $historial,
                                ])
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
