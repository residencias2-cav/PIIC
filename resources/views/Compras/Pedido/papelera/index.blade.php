<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Papelera de pedidos</title>
    <link rel="stylesheet" href="{{ asset('css/cavi.css') }}">
    <link rel="stylesheet" href="{{ asset('css/catalogos.css') }}">
</head>
<body>
<main class="catalogo-contenedor">
    <header class="catalogo-header">
        <div class="catalogo-header-info">
            <div class="catalogo-linea"></div>
            <div>
                <h1 class="catalogo-titulo">Papelera de pedidos</h1>
                <p class="catalogo-descripcion">
                    Los borradores vencen siete días después de su creación. La purga automática de la papelera
                    a los 90 días está desactivada; por ahora, la eliminación definitiva es manual.
                </p>
            </div>
        </div>
        <div class="acciones">
            <a href="{{ route('panel') }}" class="btn btn-secundario">Regresar al panel</a>
        </div>
    </header>

    @if (session('success'))
        <div class="mensaje-exito" role="status">{{ session('success') }}</div>
    @endif

    <section class="catalogo-card">
        <div class="tabla-responsive">
            <table class="catalogo-tabla">
                <thead>
                    <tr>
                        <th>Folio</th>
                        <th>Tipo</th>
                        <th>Gerencia</th>
                        <th>Estado</th>
                        <th>En papelera desde</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pedidos as $pedido)
                        <tr>
                            <td>{{ $pedido->folio }}</td>
                            <td>{{ $pedido->tipoPedido?->nombre ?? 'Sin tipo' }}</td>
                            <td>{{ $pedido->gerencia?->nombre ?? 'Sin gerencia' }}</td>
                            <td>{{ $pedido->getRawOriginal('estado_solicitud') ?? 'Sin estado' }}</td>
                            <td>{{ $pedido->deleted_at?->format('d/m/Y H:i') ?? '—' }}</td>
                            <td>
                                <div class="papelera-acciones">
                                    <a
                                        href="{{ route('pedido.papelera.show', $pedido->id) }}"
                                        class="btn btn-secundario"
                                    >Ver contenido</a>
                                    <form
                                        method="POST"
                                        action="{{ route('pedido.papelera.restore', $pedido->id) }}"
                                    >
                                        @csrf
                                        <button type="submit" class="btn btn-principal">Restaurar</button>
                                    </form>
                                    <form
                                        method="POST"
                                        action="{{ route('pedido.papelera.force-delete', $pedido->id) }}"
                                        data-system-confirm="¿Eliminar definitivamente el pedido {{ $pedido->folio }}? Esta acción no se puede deshacer."
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-eliminar">Eliminar definitivamente</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="estado-vacio">
                                <p class="estado-vacio-titulo">La papelera está vacía</p>
                                <p class="estado-vacio-texto">Los pedidos eliminados aparecerán aquí.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="panel-footer">{{ $pedidos->links() }}</div>
    </section>
</main>
@include('Components.system-dialogs')
</body>
</html>
