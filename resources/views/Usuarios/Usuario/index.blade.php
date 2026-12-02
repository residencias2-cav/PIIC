<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administración de usuarios | PIIC</title>
    <link rel="stylesheet" href="{{ asset('css/usuarios.css') }}">
</head>
<body>

<main class="catalogo-contenedor">

    <header class="catalogo-header">
        <div class="catalogo-header-info">
            <div class="catalogo-linea"></div>

            <h1 class="catalogo-titulo">
                Administración de usuarios
            </h1>

            <p class="catalogo-descripcion">
                Consulta y administra las cuentas de acceso al sistema PIIC.
            </p>
        </div>

        <div class="catalogo-header-acciones">
            <a href="{{ route('admin.usuarios.create') }}"
               class="btn btn-principal">
                + Registrar usuario
            </a>
        </div>
    </header>

    @if(session('success'))
        <div class="mensaje-exito">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="mensaje-error">
            {{ session('error') }}
        </div>
    @endif

    <section class="catalogo-card">

        <div class="catalogo-card-header">
            <div>
                <h2>Usuarios registrados</h2>
                <p>
                    Total de registros:
                    <strong>{{ $usuarios->total() }}</strong>
                </p>
            </div>
        </div>

        <div class="tabla-responsive">
            <table class="catalogo-tabla">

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
                    @forelse($usuarios as $usuario)
                        <tr>
                            <td>{{ $usuario->id }}</td>

                            <td>
                                <strong>{{ $usuario->usuario }}</strong>
                            </td>

                            <td>
                                @if($usuario->trabajador)
                                    {{ $usuario->trabajador->nombre }}
                                    {{ $usuario->trabajador->apellido_paterno }}
                                    {{ $usuario->trabajador->apellido_materno }}
                                @else
                                    No asignado
                                @endif
                            </td>

                            <td>
                                {{ $usuario->gerencia?->nombre ?? 'No asignada' }}
                            </td>

                            <td>
                                {{ $usuario->tipoUsuario?->nombre ?? 'Sin tipo' }}
                            </td>

                            <td>{{ $usuario->correo }}</td>

                            <td>
                                <div class="acciones">
                                    <a href="{{ route('admin.usuarios.show', $usuario) }}"
                                       class="btn btn-ver">
                                        Ver
                                    </a>

                                    <a href="{{ route('admin.usuarios.edit', $usuario) }}"
                                       class="btn btn-editar">
                                        Editar
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="tabla-vacia">
                                No hay usuarios registrados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>

            </table>
        </div>

        @if($usuarios->hasPages())
            <div class="paginacion">
                {{ $usuarios->links() }}
            </div>
        @endif

    </section>

    <div class="catalogo-regresar">
        <a href="{{ route('panel') }}" class="btn btn-secundario">
            Regresar al panel
        </a>
    </div>

</main>

</body>
</html>