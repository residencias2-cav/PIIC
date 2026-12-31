<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <x-favicon />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Pedidos</title>

    <link
        rel="stylesheet"
        href="{{ asset('css/catalogos.css') }}"
    >
</head>

<body>

<main class="catalogo-contenedor">

    <header class="catalogo-header">

        <div class="catalogo-header-info">

            <div class="catalogo-linea"></div>

            <div>

                <h1 class="catalogo-titulo">
                    {{ $tipoPedido ? 'Pedidos de '.$tipoPedido->nombre : 'Pedidos' }}
                </h1>

                <p class="catalogo-descripcion">
                    {{ $tipoPedido
                        ? 'Consulta los pedidos de este tipo que están disponibles según tu perfil.'
                        : 'Consulta los pedidos disponibles según tu perfil.' }}
                </p>

            </div>

        </div>

        <div class="acciones">

            @can('create', \App\Models\Compras\Pedido::class)

                <a
                    href="{{ route('pedido.create') }}"
                    class="btn btn-principal"
                >
                    Nuevo pedido
                </a>

            @endcan

        </div>

    </header>


    @if (session('success'))

        <div class="mensaje-exito">
            {{ session('success') }}
        </div>

    @endif
    @if (session('warning'))
        <div class="mensaje-error" role="alert">
            {{ session('warning') }}
        </div>
    @endif


    @if ($errors->any())
        <div class="mensaje-error" role="alert">
            {{ $errors->first() }}
        </div>
    @endif

    {{-- Reporte en PDF del tipo de pedido que se está consultando (pestaña nueva). Solo gerentes. --}}
    @if ($tipoPedido && auth()->user()->can('generarReporteRango', \App\Models\Compras\Pedido::class))
        <section class="catalogo-card reporte-rango">
            <form
                action="{{ route('pedido.reporte.rango') }}"
                method="GET"
                target="_blank"
                class="reporte-rango-formulario"
            >
                <input type="hidden" name="tipo" value="{{ $tipoPedido->id }}">

                <strong>Reporte en PDF</strong>

                {{-- El Gerente de Compras elige: su gerencia o la etapa de Compras de todas. --}}
                @if (auth()->user()->esGerenteCompras())
                    <label>
                        De
                        <select name="alcance">
                            <option value="{{ \App\Services\Compras\PedidoQueryService::REPORTE_SU_GERENCIA }}">
                                Solo mi gerencia
                            </option>
                            <option value="{{ \App\Services\Compras\PedidoQueryService::REPORTE_COMPRAS }}">
                                Todas las gerencias (etapa de Compras)
                            </option>
                        </select>
                    </label>
                @endif

                <label>
                    Del
                    <input type="date" name="desde" value="{{ old('desde', now()->startOfMonth()->toDateString()) }}" required>
                </label>

                <label>
                    al
                    <input type="date" name="hasta" value="{{ old('hasta', now()->toDateString()) }}" required>
                </label>

                <button type="submit" class="btn btn-principal">
                    Ver reporte
                </button>
            </form>
        </section>
    @endif

    <section class="catalogo-card">

        {{-- Búsqueda instantánea en el navegador, por todas las columnas o una. --}}
        <x-buscador-tabla
            tabla="tabla-pedidos"
            placeholder="Buscar pedidos..."
            :valor="request('buscar', '')"
            :columnas="['Folio', 'Fecha', 'Creado por', 'Tipo pedido', 'Gerencia', 'Empresa', 'Proyecto', 'Estado', 'Monto']"
        />

        <div class="tabla-responsive">

            <table id="tabla-pedidos" class="catalogo-tabla" data-paginar="10">

                <thead>

                    <tr>
                        <th>Folio</th>
                        <th>Fecha</th>
                        <th>Creado por</th>
                        <th>Tipo pedido</th>
                        <th>Gerencia</th>
                        <th>Empresa</th>
                        <th>Proyecto</th>
                        <th>Estado</th>
                        <th>Monto</th>
                        <th>Acciones</th>
                    </tr>

                </thead>

                <tbody>

                    @forelse ($pedidos as $pedido)

                        <tr>

                            <td>
                                {{ $pedido->folio }}
                            </td>

                            <td>
                                {{ $pedido->fecha?->format('d/m/Y') }}
                            </td>

                            <td>
                                {{ $pedido->nombreCreador() }}
                            </td>

                            <td>
                                {{ $pedido->tipoPedido?->nombre ?? 'Sin tipo' }}
                            </td>

                            <td>
                                {{ $pedido->gerencia?->nombre ?? 'Sin gerencia' }}
                            </td>

                            <td>
                                {{ $pedido->empresa?->nombre ?? 'Sin empresa' }}
                            </td>

                            <td>
                                {{ $pedido->proyecto?->nombre ?? 'Sin proyecto' }}
                            </td>

                            <td>
                                <x-pedido.estado :pedido="$pedido" />
                            </td>

                            <td>
                                ${{ number_format($pedido->monto ?? 0, 2) }}
                            </td>

                            <td>

                                @include('Compras.Pedido.partials.acciones', [
                                    'pedido' => $pedido,
                                    'mostrarReportes' => true,
                                ])

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="10" class="estado-vacio">

                                <p class="estado-vacio-titulo">
                                    No hay pedidos registrados
                                </p>

                                <p class="estado-vacio-texto">
                                    Registra un pedido para comenzar.
                                </p>

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        {{-- "Mostrando x a y de z" y páginas: los dibuja buscador-tabla.js. --}}
        <div data-paginacion-de="tabla-pedidos"></div>

    </section>

</main>

    @include('components.system-dialogs')

</body>

</html>
