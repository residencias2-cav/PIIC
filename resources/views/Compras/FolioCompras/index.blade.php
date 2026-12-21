<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Folios de compras</title>
    <link rel="stylesheet" href="{{ asset('css/catalogos.css') }}">
</head>
<body>

<main class="catalogo-contenedor">

    <header class="catalogo-header">
        <div class="catalogo-header-info">
            <div class="catalogo-linea"></div>
            <div>
                <h1 class="catalogo-titulo">Folios de compras</h1>
                <p class="catalogo-descripcion">
                    Consulta los folios de compras. Se generan automáticamente
                    cuando Compras recibe un pedido.
                </p>
            </div>
        </div>
    </header>

    <section class="catalogo-card">
        <div class="tabla-responsive">

            <table class="catalogo-tabla">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Pedido</th>
                        <th>Fecha</th>
                        <th>Folio</th>
                        <th>Notas de autorización</th>
                        <th>Observaciones</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($folioCompras as $folioCompra)
                        <tr>
                            <td>{{ $folioCompra->id }}</td>

                            <td>
                                {{ $folioCompra->pedido?->folio ?? $folioCompra->pedido_id }}
                            </td>

                            <td>
                                {{ $folioCompra->fecha }}
                            </td>

                            <td>
                                {{ $folioCompra->folio }}
                            </td>

                            <td>
                                {{ $folioCompra->notas_autorizacion }}
                            </td>

                            <td>
                                {{ $folioCompra->observaciones }}
                            </td>

                        </tr>

                    @empty
                        <tr>
                            <td colspan="6" class="estado-vacio">
                                <p class="estado-vacio-titulo">
                                    No hay folios de compras registrados.
                                </p>

                                <p class="estado-vacio-texto">
                                    Se generan cuando Compras recibe un pedido.
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

        </div>

        @if(method_exists($folioCompras, 'links'))
            {{ $folioCompras->links() }}
        @endif

    </section>

</main>

    @include('Components.system-dialogs')

</body>
</html>