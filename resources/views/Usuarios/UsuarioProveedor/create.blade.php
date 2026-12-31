<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <x-favicon />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Crear usuario de proveedor | Grupo CAVI</title>

    <link rel="stylesheet" href="{{ asset('css/catalogos.css') }}">
</head>

<body>

    <main class="formulario-card">

        <header class="formulario-header">

            <div class="catalogo-linea"></div>

            <div>
                <h1 class="formulario-titulo">
                    Crear usuario de proveedor
                </h1>

                <p class="formulario-descripcion">
                    Selecciona un proveedor registrado por Compras y asígnale su acceso.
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

        <form action="{{ route('admin.usuarios_proveedores.store') }}" method="POST">
            @csrf

            <div class="campo">
                <label for="proveedor_id">Proveedor</label>

                <select name="proveedor_id" id="proveedor_id" required>
                    <option value="">Selecciona un proveedor</option>

                    @foreach ($proveedores as $proveedor)
                        <option
                            value="{{ $proveedor->id }}"
                            data-correo="{{ $proveedor->datosProveedor?->correo }}"
                            @selected(old('proveedor_id', request('proveedor')) == $proveedor->id)
                        >
                            {{ $proveedor->nombre }}
                        </option>
                    @endforeach
                </select>

                @if ($proveedores->isEmpty())
                    <p class="campo-ayuda">Todos los proveedores registrados ya tienen usuario.</p>
                @endif
            </div>

            <div class="formulario-grid">

                <div class="campo">
                    <label for="usuario">Nombre de usuario</label>

                    <input
                        type="text"
                        name="usuario"
                        id="usuario"
                        maxlength="80"
                        value="{{ old('usuario') }}"
                        placeholder="Ingresa el nombre de usuario"
                        autocomplete="off"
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
                        value="{{ old('correo') }}"
                        placeholder="correo@proveedor.com"
                        required
                    >

                    <p class="campo-ayuda">
                        Se toma del registro del proveedor y a este correo llegará
                        el código de la verificación en dos pasos.
                    </p>
                </div>

            </div>

            <div class="campo">
                <label for="contrasena">Contraseña</label>

                <input
                    type="password"
                    name="contrasena"
                    id="contrasena"
                    minlength="8"
                    placeholder="Mínimo 8 caracteres"
                    autocomplete="new-password"
                    required
                >
            </div>

            <div class="formulario-acciones">
                <a href="{{ route('admin.usuarios_proveedores.index') }}" class="btn btn-secundario">
                    Cancelar
                </a>

                <button type="submit" class="btn btn-principal">
                    Crear usuario
                </button>
            </div>

        </form>

    </main>

    <script>
        // Al elegir el proveedor se propone el correo de su registro, si el campo está vacío.
        (function () {
            const proveedor = document.getElementById('proveedor_id');
            const correo = document.getElementById('correo');
            let propuesto = '';

            function proponer() {
                const sugerido = proveedor.selectedOptions[0]?.dataset.correo || '';

                if (correo.value === '' || correo.value === propuesto) {
                    correo.value = sugerido;
                }

                propuesto = sugerido;
            }

            proveedor.addEventListener('change', proponer);
            proponer();
        })();
    </script>

</body>

</html>
