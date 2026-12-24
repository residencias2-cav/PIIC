<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <x-favicon />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Editar usuario</title>

    <link rel="stylesheet" href="{{ asset('css/usuarios.css') }}">
</head>

<body>

<div class="pagina-interna">

    {{-- Esquinas decorativas iguales a las del inicio de sesión --}}
    <div class="decoracion decoracion-superior"></div>
    <div class="decoracion decoracion-inferior"></div>

    <div class="linea-diagonal linea-superior-1"></div>
    <div class="linea-diagonal linea-superior-2"></div>
    <div class="linea-diagonal linea-inferior-1"></div>
    <div class="linea-diagonal linea-inferior-2"></div>

    <main class="usuario-form-card">

        <header class="usuario-form-header">
            <h1>Editar usuario</h1>
            <p class="usuario-form-subtitulo">
                Actualiza la información del usuario
            </p>
        </header>

        @if($errors->any())
            <div class="mensaje-error">
                <strong>Revisa la siguiente información:</strong>

                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form
            action="{{ route('admin.usuarios.update', $usuario) }}"
            method="POST"
            class="usuario-form"
            enctype="multipart/form-data"
        >
            @csrf
            @method('PUT')

            <div class="usuario-form-grid">

                <div class="usuario-campo">
                    <label for="trabajador_id">Trabajador</label>

                    <select name="trabajador_id" id="trabajador_id" required>
                        <option value="">Selecciona un trabajador</option>

                        @foreach($trabajadores as $trabajador)
                            <option
                                value="{{ $trabajador->id }}"
                                {{ old('trabajador_id', $usuario->trabajador_id) == $trabajador->id ? 'selected' : '' }}
                            >
                                {{ $trabajador->nombre }}
                                {{ $trabajador->apellido_paterno }}
                                {{ $trabajador->apellido_materno }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="usuario-campo">
                    <label for="gerencia_id">Gerencia</label>

                    <select name="gerencia_id" id="gerencia_id" required>
                        <option value="">Selecciona una gerencia</option>

                        @foreach($gerencias as $gerencia)
                            <option
                                value="{{ $gerencia->id }}"
                                {{ old('gerencia_id', $usuario->gerencia_id) == $gerencia->id ? 'selected' : '' }}
                            >
                                {{ $gerencia->nombre }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="usuario-campo">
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

                <div class="usuario-campo">
                    <label for="tipo_usuario_id">Tipo de usuario</label>

                    <select name="tipo_usuario_id" id="tipo_usuario_id" required>
                        <option value="">Selecciona un tipo</option>

                        @foreach($tiposUsuario as $tipo)
                            <option
                                value="{{ $tipo->id }}"
                                {{ old('tipo_usuario_id', $usuario->tipo_usuario_id) == $tipo->id ? 'selected' : '' }}
                            >
                                {{ $tipo->nombre }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="usuario-campo">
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

                <div class="usuario-campo">
                    <label for="tipos_usuario_ch">Configuración adicional</label>

                    <select
                        name="tipos_usuario_ch"
                        id="tipos_usuario_ch"
                        required
                    >
                        <option
                            value="0"
                            {{ old('tipos_usuario_ch', $usuario->tipos_usuario_ch) == 0 ? 'selected' : '' }}
                        >
                            No
                        </option>

                        <option
                            value="1"
                            {{ old('tipos_usuario_ch', $usuario->tipos_usuario_ch) == 1 ? 'selected' : '' }}
                        >
                            Sí
                        </option>
                    </select>
                </div>

                <div class="usuario-campo usuario-campo-completo">
                    <label for="contrasena">Nueva contraseña</label>

                    <input
                        type="password"
                        name="contrasena"
                        id="contrasena"
                        minlength="8"
                        placeholder="Dejar vacío para conservar la actual"
                        autocomplete="new-password"
                    >

                    <small>
                        Solo captura una contraseña si deseas cambiar la actual.
                    </small>
                </div>

                <div class="usuario-campo usuario-campo-completo">
                    <label for="firma">Firma digital</label>

                    <p>
                        Estado actual:
                        <strong>{{ $usuario->firma_path ? 'Firma registrada' : 'Sin firma (se usa el nombre)' }}</strong>
                    </p>

                    <input
                        type="file"
                        name="firma"
                        id="firma"
                        accept="image/png,image/jpeg"
                    >

                    <small>
                        Selecciona una imagen PNG o JPG (máximo 2 MB) solo si
                        deseas registrar o reemplazar la firma.
                    </small>

                    @if ($usuario->firma_path)
                        <label>
                            <input
                                type="checkbox"
                                name="quitar_firma"
                                value="1"
                            >
                            Quitar la firma registrada
                        </label>
                    @endif
                </div>

            </div>

            <div class="usuario-form-acciones">

                <button type="submit" class="usuario-btn-guardar">
                    Guardar cambios
                </button>

                <a
                    href="{{ route('admin.usuarios.show', $usuario) }}"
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