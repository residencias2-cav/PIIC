<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <x-favicon />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Editar usuario de proveedor</title>

    <link rel="stylesheet" href="{{ asset('css/catalogos.css') }}">
</head>

<body>

    <main class="formulario-card">

        <header class="formulario-header">

            <div class="catalogo-linea"></div>

            <div>
                <h1 class="formulario-titulo">
                    Editar usuario de proveedor
                </h1>

                <p class="formulario-descripcion">
                    {{ $cuenta->proveedor?->nombre }}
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

        <form action="{{ route('admin.usuarios_proveedores.update', $cuenta) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="formulario-grid">

                <div class="campo">
                    <label for="usuario">Nombre de usuario</label>

                    <input
                        type="text"
                        name="usuario"
                        id="usuario"
                        maxlength="80"
                        value="{{ old('usuario', $cuenta->usuario) }}"
                        required
                    >
                </div>

                <div class="campo">
                    <label for="correo">Correo electrónico</label>

                    <input
                        type="email"
                        name="correo"
                        id="correo"
                        maxlength="50"
                        value="{{ old('correo', $cuenta->correo) }}"
                        required
                    >
                </div>

                <div class="campo">
                    <label for="email_2fa_enabled">Verificación en dos pasos</label>

                    <select name="email_2fa_enabled" id="email_2fa_enabled">
                        <option value="1" @selected(old('email_2fa_enabled', $cuenta->email_2fa_enabled))>
                            Activada
                        </option>
                        <option value="0" @selected(! old('email_2fa_enabled', $cuenta->email_2fa_enabled))>
                            Desactivada
                        </option>
                    </select>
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
                </div>

            </div>

            <div class="formulario-acciones">
                <a href="{{ route('admin.usuarios_proveedores.index') }}" class="btn btn-secundario">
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
