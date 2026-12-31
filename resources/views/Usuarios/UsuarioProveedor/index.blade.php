<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <x-favicon />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Usuarios de proveedores | PIIC</title>

    <link rel="stylesheet" href="{{ asset('css/catalogos.css') }}">
</head>

<body>

    <main class="catalogo-contenedor">

        <header class="catalogo-header">

            <div class="catalogo-header-info">

                <div class="catalogo-linea"></div>

                <div>
                    <h1 class="catalogo-titulo">
                        Usuarios de proveedores
                    </h1>

                    <p class="catalogo-descripcion">
                        Cuentas de acceso de los proveedores registrados por Compras.
                    </p>
                </div>

            </div>

            <a
                href="{{ route('admin.usuarios_proveedores.create') }}"
                class="btn btn-principal"
            >
                Crear usuario de proveedor
            </a>

        </header>

        <x-mensajes-sesion />

        <section class="catalogo-card">

            <x-buscador-tabla tabla="tabla-usuarios-proveedores" placeholder="Buscar proveedores..." />

            <div class="tabla-responsive">

                <table id="tabla-usuarios-proveedores" class="catalogo-tabla">

                    <thead>
                        <tr>
                            <th>Proveedor</th>
                            <th>Usuario</th>
                            <th>Correo</th>
                            <th>Verificación en dos pasos</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse ($proveedores as $proveedor)

                            @php($cuenta = $proveedor->usuariosProveedores)

                            <tr>
                                <td>{{ $proveedor->nombre }}</td>

                                @if ($cuenta)
                                    <td><strong>{{ $cuenta->usuario }}</strong></td>
                                    <td>{{ $cuenta->correo }}</td>
                                    <td>{{ $cuenta->email_2fa_enabled ? 'Activada' : 'Desactivada' }}</td>
                                    <td>
                                        <div class="acciones">
                                            <a
                                                href="{{ route('admin.usuarios_proveedores.edit', $cuenta) }}"
                                                class="btn btn-editar"
                                            >
                                                Editar
                                            </a>
                                        </div>
                                    </td>
                                @else
                                    <td colspan="3">Sin usuario</td>
                                    <td>
                                        <div class="acciones">
                                            <a
                                                href="{{ route('admin.usuarios_proveedores.create', ['proveedor' => $proveedor->id]) }}"
                                                class="btn btn-principal"
                                            >
                                                Crear usuario
                                            </a>
                                        </div>
                                    </td>
                                @endif
                            </tr>

                        @empty

                            <tr>
                                <td colspan="5" class="estado-vacio">
                                    <p class="estado-vacio-titulo">
                                        No hay proveedores registrados
                                    </p>

                                    <p class="estado-vacio-texto">
                                        Compras todavía no ha registrado proveedores.
                                    </p>
                                </td>
                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

        </section>

    </main>

</body>

</html>
