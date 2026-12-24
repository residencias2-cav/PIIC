<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <x-favicon />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Administración de usuarios | PIIC</title>

    <link rel="stylesheet" href="{{ asset('css/usuarios.css') }}">

    <style>
        .usuarios-buscador {
            display: flex;
            flex-direction: column;
            gap: 8px;
            margin: 20px 0;
            max-width: 480px;
        }

        .usuarios-buscador label {
            font-weight: 600;
            color: #374151;
        }

        .usuarios-buscador input {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: 14px;
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s;
        }

        .usuarios-buscador input:focus {
            border-color: #991b1b;
            box-shadow: 0 0 0 3px rgba(153, 27, 27, 0.10);
        }

        .usuarios-contador {
            color: #6b7280;
            font-size: 13px;
            margin-top: 5px;
        }

        .usuario-sin-resultados {
            display: none;
            text-align: center;
            padding: 25px;
            color: #6b7280;
        }
    </style>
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

            <div class="catalogo-regresar">

                <a href="{{ route('panel') }}" class="btn btn-secundario">
                    Regresar al panel
                </a>

            </div>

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
                    <strong id="totalUsuarios">{{ $usuarios->count() }}</strong>
                </p>
            </div>

        </div>

        <div class="usuarios-buscador">

            <label for="buscarUsuario">
                Buscar usuario
            </label>

            <input
                type="search"
                id="buscarUsuario"
                placeholder="Buscar por usuario, nombre, correo o gerencia..."
                autocomplete="off"
            >

            <span class="usuarios-contador" id="resultadoBusqueda">
                Mostrando {{ $usuarios->count() }} usuarios.
            </span>

        </div>

        <x-buscador-tabla tabla="tabla-usuario" placeholder="Buscar usuarios..." />

        <div class="tabla-responsive">

            <table id="tabla-usuario" class="catalogo-tabla">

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

                <tbody id="listaUsuarios">

                    @forelse($usuarios as $usuario)

                        <tr class="fila-usuario">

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

                            <td>
                                {{ $usuario->correo }}
                            </td>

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

            <div id="sinResultados" class="usuario-sin-resultados">
                No se encontraron usuarios que coincidan con la búsqueda.
            </div>

        </div>

    </section>

</main>

<script>
    document.addEventListener('DOMContentLoaded', function () {

        const buscador = document.getElementById('buscarUsuario');
        const filas = document.querySelectorAll('.fila-usuario');
        const contador = document.getElementById('resultadoBusqueda');
        const sinResultados = document.getElementById('sinResultados');

        const totalUsuarios = filas.length;

        buscador.addEventListener('input', function () {

            const busqueda = this.value
                .toLowerCase()
                .trim()
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '');

            let encontrados = 0;

            filas.forEach(function (fila) {

                const contenido = fila.textContent
                    .toLowerCase()
                    .normalize('NFD')
                    .replace(/[\u0300-\u036f]/g, '');

                const coincide = contenido.includes(busqueda);

                fila.style.display = coincide ? '' : 'none';

                if (coincide) {
                    encontrados++;
                }

            });

            contador.textContent =
                'Mostrando ' + encontrados + ' de ' + totalUsuarios + ' usuarios.';

            sinResultados.style.display =
                encontrados === 0 && totalUsuarios > 0 ? 'block' : 'none';

        });

    });
</script>

</body>
</html>