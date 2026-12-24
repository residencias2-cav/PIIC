 <!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <x-favicon />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalles del usuario | PIIC</title>
    <link rel="stylesheet" href="{{ asset('css/usuarios.css') }}">
</head>
<body>
<main class="catalogo-contenedor">

    <header class="catalogo-header">
        <div>
            <h1 class="catalogo-titulo">Detalles del usuario</h1>
            <p class="catalogo-descripcion">Información de la cuenta registrada en el sistema.</p>
        </div>
    </header>

    @if(session('success'))
        <div class="mensaje mensaje-exito">{{ session('success') }}</div>
    @endif

    <section class="catalogo-card">
        <h2>Información de la cuenta</h2>

        <table class="catalogo-tabla">
            <tbody>
                <tr>
                    <th>ID</th>
                    <td>{{ $usuario->id }}</td>
                </tr>
                <tr>
                    <th>Nombre de usuario</th>
                    <td>{{ $usuario->usuario }}</td>
                </tr>
                <tr>
                    <th>Trabajador</th>
                    <td>
                        @if($usuario->trabajador)
                            {{ $usuario->trabajador->nombre }}
                            {{ $usuario->trabajador->apellido_paterno }}
                            {{ $usuario->trabajador->apellido_materno }}
                        @else
                            No asignado
                        @endif
                    </td>
                </tr>
                <tr>
                    <th>Gerencia</th>
                    <td>{{ $usuario->gerencia?->nombre ?? 'No asignada' }}</td>
                </tr>
                <tr>
                    <th>Tipo de usuario</th>
                    <td>{{ $usuario->tipoUsuario?->nombre ?? 'Sin tipo' }}</td>
                </tr>
                <tr>
                    <th>Correo electrónico</th>
                    <td>{{ $usuario->correo }}</td>
                </tr>
                <tr>
                    <th>Firma digital</th>
                    <td>{{ $usuario->firma_path ? 'Registrada' : 'Sin firma (se usa el nombre)' }}</td>
                </tr>
                <tr>
                    <th>Autenticación de dos factores</th>
                    <td>{{ $usuario->email_2fa_enabled ? 'Activada' : 'Desactivada' }}</td>
                </tr>
            </tbody>
        </table>
    </section>

    <div class="acciones">
        <a href="{{ route('admin.usuarios.edit', $usuario) }}" class="btn btn-editar">
            Editar usuario
        </a>

        <a href="{{ route('admin.usuarios.index') }}" class="btn btn-secundario">
            Regresar a usuarios
        </a>
    </div>

</main>
</body>
</html>