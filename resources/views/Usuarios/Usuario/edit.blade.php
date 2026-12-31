<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <x-favicon />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Editar usuario</title>

    <link rel="stylesheet" href="{{ asset('css/catalogos.css') }}">
</head>

<body>

    <main class="formulario-card">

        <header class="formulario-header">

            <div class="catalogo-linea"></div>

            <div>
                <h1 class="formulario-titulo">
                    Editar usuario
                </h1>

                <p class="formulario-descripcion">
                    Actualiza la información del usuario {{ $usuario->usuario }}.
                </p>
            </div>

        </header>

        @if ($errors->any())
            <div class="mensaje-error">
                <strong>Revisa la información:</strong>

                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form
            action="{{ route('admin.usuarios.update', $usuario) }}"
            method="POST"
            enctype="multipart/form-data"
        >
            @csrf
            @method('PUT')

            <section class="formulario-seccion">

                <h2 class="formulario-seccion-titulo">
                    Trabajador
                </h2>

                <div class="formulario-grid">

                    <div class="campo">
                        <label for="trabajador_id">Trabajador</label>

                        <select name="trabajador_id" id="trabajador_id" required>
                            <option value="">Selecciona un trabajador</option>

                            @foreach ($trabajadores as $trabajador)
                                <option
                                    value="{{ $trabajador->id }}"
                                    @selected(old('trabajador_id', $usuario->trabajador_id) == $trabajador->id)
                                >
                                    {{ $trabajador->nombre }}
                                    {{ $trabajador->apellido_paterno }}
                                    {{ $trabajador->apellido_materno }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="campo">
                        <label for="gerencia_id">Gerencia</label>

                        <select name="gerencia_id" id="gerencia_id" required>
                            <option value="">Selecciona una gerencia</option>

                            @foreach ($gerencias as $gerencia)
                                <option
                                    value="{{ $gerencia->id }}"
                                    @selected(old('gerencia_id', $usuario->gerencia_id) == $gerencia->id)
                                >
                                    {{ $gerencia->nombre }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                </div>

            </section>

            <section class="formulario-seccion">

                <h2 class="formulario-seccion-titulo">
                    Cuenta de acceso
                </h2>

                <div class="formulario-grid">

                    <div class="campo">
                        <label for="usuario">Nombre de usuario</label>

                        <input
                            type="text"
                            name="usuario"
                            id="usuario"
                            maxlength="20"
                            value="{{ old('usuario', $usuario->usuario) }}"
                            placeholder="Nombre de usuario"
                            required
                        >
                    </div>

                    <div class="campo">
                        <label for="tipo_usuario_id">Tipo de usuario</label>

                        <select name="tipo_usuario_id" id="tipo_usuario_id" required>
                            <option value="">Selecciona un tipo</option>

                            @foreach ($tiposUsuario as $tipo)
                                <option
                                    value="{{ $tipo->id }}"
                                    @selected(old('tipo_usuario_id', $usuario->tipo_usuario_id) == $tipo->id)
                                >
                                    {{ $tipo->nombre }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="campo">
                        <label for="correo">Correo electrónico</label>

                        <input
                            type="email"
                            name="correo"
                            id="correo"
                            maxlength="50"
                            value="{{ old('correo', $usuario->correo) }}"
                            placeholder="correo@empresa.com"
                            required
                        >
                    </div>

                    <div class="campo">
                        <label for="contrasena">Nueva contraseña</label>

                        <input
                            type="password"
                            name="contrasena"
                            id="contrasena"
                            minlength="8"
                            placeholder="Dejar vacío para conservar la actual"
                            autocomplete="new-password"
                        >

                        <p class="campo-ayuda">
                            Solo captura una contraseña si deseas cambiar la actual.
                        </p>
                    </div>

                </div>

            </section>

            <section class="formulario-seccion">

                <h2 class="formulario-seccion-titulo">
                    Firma digital
                </h2>

                <div class="campo">
                    <label for="firma">
                        Estado actual:
                        {{ $usuario->firma_path ? 'Firma registrada' : 'Sin firma (se usa el nombre)' }}
                    </label>

                    <input
                        type="file"
                        name="firma"
                        id="firma"
                        accept="image/png,image/jpeg"
                    >

                    <p class="campo-ayuda">
                        Selecciona una imagen PNG o JPG (máximo 2 MB) solo si
                        deseas registrar o reemplazar la firma.
                    </p>
                </div>

                @if ($usuario->firma_path)
                    <label class="campo-casilla">
                        <input type="checkbox" name="quitar_firma" value="1">
                        Quitar la firma registrada
                    </label>
                @endif

            </section>

            <div class="formulario-acciones">
                <a href="{{ route('admin.usuarios.show', $usuario) }}" class="btn btn-secundario">
                    Cancelar
                </a>

                <button type="submit" class="btn btn-principal">
                    Guardar cambios
                </button>
            </div>

        </form>

    </main>

</body>

</html>
