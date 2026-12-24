<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <x-favicon />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Nueva gerencia</title>

    <link rel="stylesheet" href="{{ asset('css/catalogos.css') }}">
</head>

<body>

    <div class="pagina-interna">

        <div class="decoracion decoracion-superior"></div>
        <div class="decoracion decoracion-inferior"></div>

        <div class="linea-diagonal linea-superior-1"></div>
        <div class="linea-diagonal linea-superior-2"></div>
        <div class="linea-diagonal linea-inferior-1"></div>
        <div class="linea-diagonal linea-inferior-2"></div>

        <main class="formulario-card">

            {{-- Encabezado --}}
            <header class="formulario-header">

                <div class="catalogo-linea"></div>

                <div>
                    <h1 class="formulario-titulo">
                        Registrar Gerencia
                    </h1>

                    <p class="formulario-descripcion">
                        Ingresa el nombre y código de la nueva gerencia.
                    </p>
                </div>

            </header>


            {{-- Formulario --}}
            <form
                action="{{ route('gerencia.store') }}"
                method="POST"
            >

                @csrf


                {{-- Nombre --}}
                <div class="campo">

                    <label for="nombre">
                        Nombre de la gerencia
                    </label>

                    <input
                        type="text"
                        id="nombre"
                        name="nombre"
                        value="{{ old('nombre') }}"
                        placeholder="Ejemplo: Capital Humano"
                        maxlength="50"
                        required
                        autofocus
                    >

                    @error('nombre')
                        <p class="mensaje-error">
                            {{ $message }}
                        </p>
                    @enderror

                </div>


                {{-- Código --}}
                <div class="campo">

                    <label for="code">
                        Código
                    </label>

                    <input
                        type="text"
                        id="code"
                        name="code"
                        value="{{ old('code') }}"
                        placeholder="Ejemplo: GCHSO"
                        maxlength="50"
                        required
                    >

                    @error('code')
                        <p class="mensaje-error">
                            {{ $message }}
                        </p>
                    @enderror

                </div>


                {{-- Acciones --}}
                <div class="formulario-acciones">

                    <a
                        href="{{ route('gerencia.index') }}"
                        class="btn btn-secundario"
                    >
                        Cancelar
                    </a>

                    <button
                        type="submit"
                        class="btn btn-principal"
                    >
                        Guardar gerencia
                    </button>

                </div>

            </form>

        </main>

    </div>

</body>

</html>