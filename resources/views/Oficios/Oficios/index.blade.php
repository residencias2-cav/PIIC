<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <x-favicon />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Oficios</title>

    <link
        rel="stylesheet"
        href="{{ asset('css/catalogos.css') }}"
    >
</head>

<body>

<div class="pagina-interna">

<div class="decoracion decoracion-superior"></div>
<div class="decoracion decoracion-inferior"></div>

<div class="linea-diagonal linea-superior-1"></div>
<div class="linea-diagonal linea-superior-2"></div>
<div class="linea-diagonal linea-inferior-1"></div>
<div class="linea-diagonal linea-inferior-2"></div>

<main class="catalogo-contenedor">

    <header class="catalogo-header">

        <div class="catalogo-header-info">

            <div class="catalogo-linea"></div>

            <div>

                <h1 class="catalogo-titulo">
                    Oficios
                </h1>

                <p class="catalogo-descripcion">
                    Consulta y administra los oficios registrados.
                </p>

            </div>

        </div>


        <div class="acciones">

            @can('create', \App\Models\Oficios\Oficios::class)

                <a
                    href="{{ route('oficios.create') }}"
                    class="btn btn-principal"
                >
                    Nuevo oficio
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


    <section class="catalogo-card">

        <x-buscador-tabla tabla="tabla-oficios" placeholder="Buscar oficios..." />

        <div class="tabla-responsive">

            <table id="tabla-oficios" class="catalogo-tabla">

                <thead>

                    <tr>
                        <th>Folio</th>
                        <th>Fecha</th>
                        <th>Asunto</th>
                        <th>Tipo</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>

                </thead>

                <tbody>

                    @forelse ($oficios as $oficio)

                        <tr>

                            <td>
                                {{ $oficio->folio }}
                            </td>

                            <td>
                                {{ $oficio->fecha?->format('d/m/Y') }}
                            </td>

                            <td>
                                {{ $oficio->asunto }}
                            </td>

                            <td>
                                {{ $oficio->tipoOficio?->nombre ?? 'Sin tipo' }}
                            </td>

                            <td>
                                {{ $oficio->estado?->nombre_estado ?? 'Sin estado' }}
                            </td>

                            <td>

                                <div class="acciones">

                                    {{-- Ver el PDF en una pestaña nueva (sin descargarlo). --}}
                                    @php
                                        $nombreDestinatario = function ($usuario) {
                                            $t = $usuario->trabajador;

                                            $nombre = $t
                                                ? trim(implode(' ', array_filter([
                                                    $t->nombre,
                                                    $t->apellido_paterno,
                                                    $t->apellido_materno,
                                                ])))
                                                : '';

                                            return $nombre !== '' ? $nombre : $usuario->usuario;
                                        };

                                        // Rutas y contratos tienen un solo PDF para todos.
                                        $destinatariosPdf = $oficio->tipoOficio?->pdfEsIgualParaTodos()
                                            ? $oficio->destinatarios->take(1)
                                            : $oficio->destinatarios;
                                    @endphp

                                    @if ($destinatariosPdf->count() === 1)

                                        <a
                                            href="{{ route('oficios.pdf.visualizar', [$oficio, $destinatariosPdf->first()]) }}"
                                            target="_blank"
                                            rel="noopener"
                                            class="btn btn-secundario"
                                        >
                                            Ver PDF
                                        </a>

                                    @elseif ($destinatariosPdf->count() > 1)

                                        <details>
                                            <summary class="btn btn-secundario">
                                                Ver PDF
                                            </summary>

                                            @foreach ($destinatariosPdf as $destinatario)
                                                <div>
                                                    <a
                                                        href="{{ route('oficios.pdf.visualizar', [$oficio, $destinatario]) }}"
                                                        target="_blank"
                                                        rel="noopener"
                                                    >
                                                        {{ $nombreDestinatario($destinatario) }}
                                                    </a>
                                                </div>
                                            @endforeach
                                        </details>

                                    @endif

                                    {{-- Los contratos solo los edita o elimina Compras. --}}
                                    @can('update', $oficio)
                                    <a
                                        href="{{ route(
                                            'oficios.edit',
                                            $oficio
                                        ) }}"
                                        class="btn btn-editar"
                                    >
                                        Editar
                                    </a>
                                    @endcan

                                    @can('delete', $oficio)
                                    <form
                                        action="{{ route(
                                            'oficios.destroy',
                                            $oficio
                                        ) }}"
                                        method="POST"
                                        data-system-confirm="¿Deseas eliminar este oficio?"
                                    >

                                        @csrf
                                        @method('DELETE')

                                        <button
                                            type="submit"
                                            class="btn btn-eliminar"
                                        >
                                            Eliminar
                                        </button>

                                    </form>
                                    @endcan

                                </div>

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td
                                colspan="6"
                                class="estado-vacio"
                            >

                                <p class="estado-vacio-titulo">
                                    No hay oficios registrados
                                </p>

                                <p class="estado-vacio-texto">
                                    Registra un oficio para comenzar.
                                </p>

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </section>

</main>

</div>

    @include('components.system-dialogs')

</body>

</html>