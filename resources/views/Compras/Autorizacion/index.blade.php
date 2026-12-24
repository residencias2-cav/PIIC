<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <x-favicon />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Autorizaciones pendientes</title>
    <link rel="stylesheet" href="{{ asset('css/cavi.css') }}">
    <link rel="stylesheet" href="{{ asset('css/catalogos.css') }}">
</head>
<body>

<div class="cavi-page cavi-page-interna">
<x-cavi-background />
<main class="catalogo-contenedor">

    <header class="catalogo-header">
        <div class="catalogo-header-info">
            <div class="catalogo-linea"></div>
            <div>
                <h1 class="catalogo-titulo">
                    Autorizaciones pendientes
                </h1>
                <p class="catalogo-descripcion">
                    Revisa los pedidos pendientes de decisión gerencial o de recepción por Compras.
                </p>
            </div>
        </div>
    </header>

    @if(session('success'))
        <div class="mensaje-exito">
            {{ session('success') }}
        </div>
    @endif
    @if(session('warning'))
        <div class="mensaje-error" role="alert">
            {{ session('warning') }}
        </div>
    @endif

    @if(session('error'))
        <div class="mensaje-error">
            {{ session('error') }}
        </div>
    @endif

    <section class="catalogo-card">

        @if($autorizaciones->count() > 0)

            <div class="tabla-responsive">
                <table class="catalogo-tabla">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Usuario</th>
                            <th>Pedido</th>
                            <th>Etapa</th>
                            <th>Fecha de recepción</th>
                            <th>Observaciones</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach($autorizaciones as $autorizacion)
                            <tr>
                                <td>{{ $autorizacion->id }}</td>

                                <td>
                                    @if($autorizacion->usuario?->trabajador)
                                        {{ $autorizacion->usuario->trabajador->nombre }}
                                        {{ $autorizacion->usuario->trabajador->apellido_paterno }}
                                        {{ $autorizacion->usuario->trabajador->apellido_materno }}
                                    @else
                                        {{ $autorizacion->usuario?->usuario ?? 'Sin usuario' }}
                                    @endif
                                </td>

                                <td>
                                    {{ $autorizacion->pedido?->folio ?? 'Sin pedido' }}
                                </td>

                                <td>
                                    {{ $autorizacion->tipo_autorizacion === 'Compras'
                                        ? 'Pendiente de recepción'
                                        : 'Pendiente de autorización gerencial' }}
                                </td>

                                <td>{{ $autorizacion->fecha_autorizacion }}</td>

                                <td>{{ $autorizacion->observaciones }}</td>

                                <td>
                                    <div class="acciones">
                                        <a href="{{ route('autorizacion.edit', $autorizacion->id) }}"
                                           class="btn btn-editar">
                                            Revisar pedido
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{ $autorizaciones->links() }}

        @else

            <div class="estado-vacio">
                <h2 class="estado-vacio-titulo">
                    No hay autorizaciones pendientes
                </h2>

                <p class="estado-vacio-texto">
                    Actualmente no hay pedidos pendientes de recepción ni de autorización gerencial.
                </p>
            </div>

        @endif

    </section>

</main>
</div>

</body>
</html>