<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <x-favicon />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Detalles del usuario | PIIC</title>

    <link rel="stylesheet" href="{{ asset('css/catalogos.css') }}">
</head>

<body>

    <main class="catalogo-contenedor">

        <header class="catalogo-header">

            <div class="catalogo-header-info">

                <div class="catalogo-linea"></div>

                <div>
                    <h1 class="catalogo-titulo">
                        {{ $usuario->usuario }}
                    </h1>

                    <p class="catalogo-descripcion">
                        Información de la cuenta registrada en el sistema.
                    </p>
                </div>

            </div>

            <div class="acciones">
                <a href="{{ route('admin.usuarios.index') }}" class="btn btn-secundario">
                    Regresar a usuarios
                </a>

                <a href="{{ route('admin.usuarios.edit', $usuario) }}" class="btn btn-principal">
                    Editar usuario
                </a>
            </div>

        </header>

        <x-mensajes-sesion />

        <section class="pedido-detalle-card">

            <h2>Información de la cuenta</h2>

            <dl class="pedido-detalle-grid">
                <div>
                    <dt>ID</dt>
                    <dd>{{ $usuario->id }}</dd>
                </div>

                <div>
                    <dt>Nombre de usuario</dt>
                    <dd>{{ $usuario->usuario }}</dd>
                </div>

                <div>
                    <dt>Trabajador</dt>
                    <dd>
                        @if ($usuario->trabajador)
                            {{ $usuario->trabajador->nombre }}
                            {{ $usuario->trabajador->apellido_paterno }}
                            {{ $usuario->trabajador->apellido_materno }}
                        @else
                            No asignado
                        @endif
                    </dd>
                </div>

                <div>
                    <dt>Gerencia</dt>
                    <dd>{{ $usuario->gerencia?->nombre ?? 'No asignada' }}</dd>
                </div>

                <div>
                    <dt>Tipo de usuario</dt>
                    <dd>{{ $usuario->tipoUsuario?->nombre ?? 'Sin tipo' }}</dd>
                </div>

                <div>
                    <dt>Correo electrónico</dt>
                    <dd>{{ $usuario->correo }}</dd>
                </div>

                <div>
                    <dt>Firma digital</dt>
                    <dd>{{ $usuario->firma_path ? 'Registrada' : 'Sin firma (se usa el nombre)' }}</dd>
                </div>

                <div>
                    <dt>Verificación en dos pasos</dt>
                    <dd>{{ $usuario->email_2fa_enabled ? 'Activada' : 'Desactivada' }}</dd>
                </div>
            </dl>

        </section>

    </main>

</body>

</html>
