<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <x-favicon />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrar usuario | Grupo CAVI</title>

    <link rel="stylesheet" href="{{ asset('css/usuarios.css') }}">
</head>
<body>

<div class="pagina-interna">

    <!-- DECORACIONES DE LAS ESQUINAS -->
    <div class="decoracion decoracion-superior"></div>
    <div class="decoracion decoracion-inferior"></div>

    <div class="linea-diagonal linea-superior-1"></div>
    <div class="linea-diagonal linea-superior-2"></div>
    <div class="linea-diagonal linea-inferior-1"></div>
    <div class="linea-diagonal linea-inferior-2"></div>

    <!-- FORMULARIO -->
    <main class="usuario-form-card">

        <div class="usuario-form-header">
            <h1>Registrar usuario</h1>
            <p class="usuario-form-subtitulo">
                Ingresa la información necesaria para registrar un nuevo usuario.
            </p>
        </div>

        @if ($errors->any())
            <div class="mensaje-error">
                <strong>Verifica la información ingresada:</strong>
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
            class="usuario-form"
            enctype="multipart/form-data"
        >
            @csrf

            <div class="usuario-form-grid">

                <!-- TRABAJADOR -->
                <div class="usuario-campo">
                    <label for="trabajador_id">Trabajador</label>

                    <select
                        name="trabajador_id"
                        id="trabajador_id"
                        required
                    >
                        <option value="">Selecciona un trabajador</option>

                        @foreach ($trabajadores as $trabajador)
                            <option
                                value="{{ $trabajador->id }}"
                                {{ old('trabajador_id') == $trabajador->id ? 'selected' : '' }}
                            >
                                {{ $trabajador->nombre }}
                                {{ $trabajador->apellido_paterno }}
                                {{ $trabajador->apellido_materno }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- GERENCIA -->
                <div class="usuario-campo">
                    <label for="gerencia_id">Gerencia</label>

                    <select
                        name="gerencia_id"
                        id="gerencia_id"
                        required
                    >
                        <option value="">Selecciona una gerencia</option>

                        @foreach ($gerencias as $gerencia)
                            <option
                                value="{{ $gerencia->id }}"
                                {{ old('gerencia_id') == $gerencia->id ? 'selected' : '' }}
                            >
                                {{ $gerencia->nombre }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- NOMBRE DE USUARIO -->
                <div class="usuario-campo">
                    <label for="usuario">Nombre de usuario</label>

                    <input
                        type="text"
                        name="usuario"
                        id="usuario"
                        value="{{ old('usuario') }}"
                        placeholder="Ingresa el nombre de usuario"
                        required
                    >
                </div>

                <!-- TIPO DE USUARIO -->
                <div class="usuario-campo">
                    <label for="tipo_usuario_id">Tipo de usuario</label>

                    <select
                        name="tipo_usuario_id"
                        id="tipo_usuario_id"
                        required
                    >
                        <option value="">Selecciona un tipo</option>

                        @foreach ($tiposUsuario as $tipo)
                            <option
                                value="{{ $tipo->id }}"
                                {{ old('tipo_usuario_id') == $tipo->id ? 'selected' : '' }}
                            >
                                {{ $tipo->nombre }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- CORREO -->
                <div class="usuario-campo">
                    <label for="correo">Correo electrónico</label>

                    <input
                        type="email"
                        name="correo"
                        id="correo"
                        value="{{ old('correo') }}"
                        placeholder="ejemplo@correo.com"
                    >
                </div>

                <!-- CONTRASEÑA -->
                <div class="usuario-campo">
                    <label for="contrasena">Contraseña</label>

                    <input
                        type="password"
                        name="contrasena"
                        id="contrasena"
                        placeholder="Ingresa una contraseña"
                        required
                    >
                </div>

                <!-- FIRMA DIGITAL -->
                <div class="usuario-campo usuario-campo-completo">
                    <label for="firma">Firma digital (opcional)</label>

                    <input
                        type="file"
                        name="firma"
                        id="firma"
                        accept="image/png,image/jpeg"
                    >

                    <small>
                        Imagen escaneada de la firma en PNG o JPG, máximo 2 MB.
                        Se usa en los oficios que elabore este usuario; si no
                        tiene firma, en su lugar aparece su nombre.
                    </small>
                </div>

            </div>

            <!-- BOTONES -->
            <div class="usuario-form-acciones">

                <button type="submit" class="usuario-btn-guardar">
                    Registrar usuario
                </button>

                <a
                    href="{{ route('admin.usuarios.index') }}"
                    class="usuario-btn-cancelar"
                >
                    Cancelar
                </a>

            </div>

        </form>

    </main>

</div>

</body>
</html>