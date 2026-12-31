<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <x-favicon />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Registrar usuario | Grupo CAVI</title>

    <link rel="stylesheet" href="{{ asset('css/catalogos.css') }}">
</head>

<body>

    <main class="formulario-card">

        <header class="formulario-header">

            <div class="catalogo-linea"></div>

            <div>
                <h1 class="formulario-titulo">
                    Registrar usuario
                </h1>

                <p class="formulario-descripcion">
                    Ingresa la información necesaria para registrar un nuevo usuario.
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
            action="{{ route('admin.usuarios.store') }}"
            method="POST"
            enctype="multipart/form-data"
        >
            @csrf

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
                                    data-gerencia-id="{{ $trabajador->gerencia?->id }}"
                                    data-gerencia-nombre="{{ $trabajador->gerencia?->nombre }}"
                                    @selected(old('trabajador_id') == $trabajador->id)
                                >
                                    {{ $trabajador->nombre }}
                                    {{ $trabajador->apellido_paterno }}
                                    {{ $trabajador->apellido_materno }}
                                </option>
                            @endforeach
                        </select>

                        <p class="campo-ayuda">
                            Solo aparecen los trabajadores que todavía no tienen usuario.
                        </p>
                    </div>

                    <div class="campo campo-bloqueado">
                        <label for="gerencia_visual">Gerencia</label>

                        <input
                            type="text"
                            id="gerencia_visual"
                            readonly
                            placeholder="Selecciona un trabajador"
                        >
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
                            value="{{ old('usuario') }}"
                            placeholder="Ingresa el nombre de usuario"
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
                                    @selected(old('tipo_usuario_id') == $tipo->id)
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
                            value="{{ old('correo') }}"
                            placeholder="ejemplo@correo.com"
                            required
                        >
                    </div>

                    <div class="campo">
                        <label for="contrasena">Contraseña</label>

                        <input
                            type="password"
                            name="contrasena"
                            id="contrasena"
                            placeholder="Ingresa una contraseña"
                            autocomplete="new-password"
                            required
                        >
                    </div>

                </div>

            </section>

            <section class="formulario-seccion">

                <h2 class="formulario-seccion-titulo">
                    Firma digital (opcional)
                </h2>

                <div class="campo">
                    <label for="firma">Imagen de la firma</label>

                    <input
                        type="file"
                        name="firma"
                        id="firma"
                        accept="image/png,image/jpeg"
                    >

                    <p class="campo-ayuda">
                        Imagen escaneada de la firma en PNG o JPG, máximo 2 MB.
                        Se usa en los oficios que elabore este usuario; si no
                        tiene firma, en su lugar aparece su nombre.
                    </p>
                </div>

            </section>

            <div class="formulario-acciones">
                <a href="{{ route('admin.usuarios.index') }}" class="btn btn-secundario">
                    Cancelar
                </a>

                <button type="submit" class="btn btn-principal">
                    Registrar usuario
                </button>
            </div>

        </form>

    </main>

</body>
<script src="{{ asset('js/usuarios/gerencia-trabajador.js') }}"></script>
</html>
