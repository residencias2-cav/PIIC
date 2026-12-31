<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <x-favicon />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Administración de usuarios | PIIC</title>

    <link rel="stylesheet" href="{{ asset('css/catalogos.css') }}">
</head>

<body>

    <main class="catalogo-contenedor">

        <header class="catalogo-header">

            <div class="catalogo-header-info">

                <div class="catalogo-linea"></div>

                <div>
                    <h1 class="catalogo-titulo">
                        Administración de usuarios
                    </h1>

                    <p class="catalogo-descripcion">
                        Consulta y administra las cuentas de acceso al sistema PIIC.
                    </p>
                </div>

            </div>

            <a
                href="{{ route('admin.usuarios.create') }}"
                class="btn btn-principal"
            >
                Registrar usuario
            </a>

        </header>

        <x-mensajes-sesion />

        @if (session('error'))
            <div class="mensaje-error" role="alert">
                {{ session('error') }}
            </div>
        @endif

        <section class="catalogo-card">

            <x-buscador-tabla
                tabla="tabla-usuario"
                placeholder="Buscar usuarios..."
                :columnas="['ID', 'Usuario', 'Nombre del trabajador', 'Gerencia', 'Tipo de usuario', 'Correo']"
            />

            <div class="tabla-responsive">

                <table id="tabla-usuario" class="catalogo-tabla" data-paginar="15">

                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Usuario</th>
                            <th>Nombre del trabajador</th>
                            <th>Gerencia</th>
                            <th>Tipo de usuario</th>
                            <th>Correo</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse ($usuarios as $usuario)

                            <tr>
                                <td>{{ $usuario->id }}</td>

                                <td>
                                    <strong>{{ $usuario->usuario }}</strong>
                                </td>

                                <td>
                                    @if ($usuario->trabajador)
                                        {{ $usuario->trabajador->nombre }}
                                        {{ $usuario->trabajador->apellido_paterno }}
                                        {{ $usuario->trabajador->apellido_materno }}
                                    @else
                                        No asignado
                                    @endif
                                </td>

                                <td>{{ $usuario->gerencia?->nombre ?? 'No asignada' }}</td>

                                <td>{{ $usuario->tipoUsuario?->nombre ?? 'Sin tipo' }}</td>

                                <td>{{ $usuario->correo }}</td>

                                <td>
                                    <div class="acciones">
                                        <a
                                            href="{{ route('admin.usuarios.show', $usuario) }}"
                                            class="btn btn-secundario"
                                        >
                                            Ver
                                        </a>

                                        <a
                                            href="{{ route('admin.usuarios.edit', $usuario) }}"
                                            class="btn btn-editar"
                                        >
                                            Editar
                                        </a>
                                    </div>
                                </td>
                            </tr>

                        @empty

                            <tr>
                                <td colspan="7" class="estado-vacio">
                                    <p class="estado-vacio-titulo">
                                        No hay usuarios registrados
                                    </p>

                                    <p class="estado-vacio-texto">
                                        Registra un usuario para comenzar.
                                    </p>
                                </td>
                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

            {{-- "Mostrando x a y de z" y páginas: los dibuja buscador-tabla.js. --}}
            <div data-paginacion-de="tabla-usuario"></div>

        </section>

    </main>

</body>

</html>
