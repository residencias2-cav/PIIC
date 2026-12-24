<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <x-favicon />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Registrar oficio</title>

    <link
        rel="stylesheet"
        href="{{ asset('css/catalogos.css') }}"
    >
</head>

<body>

@php
    $destinatariosSeleccionados = array_map(
        'strval',
        (array) old('destinatarios', [])
    );
@endphp

<div class="pagina-interna">

<div class="decoracion decoracion-superior"></div>
<div class="decoracion decoracion-inferior"></div>

<div class="linea-diagonal linea-superior-1"></div>
<div class="linea-diagonal linea-superior-2"></div>
<div class="linea-diagonal linea-inferior-1"></div>
<div class="linea-diagonal linea-inferior-2"></div>

<main class="formulario-card">

    <header class="formulario-header">

        <div class="catalogo-linea"></div>

        <div>
            <h1 class="formulario-titulo">
                Registrar oficio
            </h1>

            <p class="formulario-descripcion">
                Ingresa la información general del oficio.
            </p>
        </div>

    </header>

    @if ($errors->any())
        <div class="mensaje-error">

            <strong>
                Revisa la información:
            </strong>

            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>

        </div>
    @endif

    <form
        action="{{ route('oficios.store') }}"
        method="POST"
    >

        @csrf

        {{-- IDENTIFICACIÓN --}}

        <section class="formulario-seccion">

            <h2 class="formulario-seccion-titulo">
                Identificación
            </h2>

            <div class="formulario-grid">

                <div class="campo campo-bloqueado">

                    <label for="fecha_visual">
                        Fecha
                    </label>

                    <input
                        type="date"
                        id="fecha_visual"
                        value="{{ $fechaInicial }}"
                        readonly
                    >

                </div>

                <div class="campo campo-bloqueado">

                    <label for="folio_visual">
                        Folio
                    </label>

                    <input
                        type="text"
                        id="folio_visual"
                        value="{{ $siguienteFolio }}"
                        readonly
                    >

                </div>

            </div>

        </section>

        @include('Oficios.Compartidos.lugar-emision', [
            'lugaresEmision' => $lugaresEmision,
        ])

        {{-- CLASIFICACIÓN --}}

        <section class="formulario-seccion">

            <h2 class="formulario-seccion-titulo">
                Clasificación
            </h2>

            <div class="formulario-grid">

                <div class="campo">

                    <label for="tipo_oficio_id">
                        Tipo de oficio
                    </label>

                    <select
                        id="tipo_oficio_id"
                        name="tipo_oficio_id"
                        required
                    >

                        <option value="">
                            Selecciona un tipo
                        </option>

                        @foreach ($tiposOficio as $tipoOficio)

                            <option
                                value="{{ $tipoOficio->id }}"
                                data-folio="{{ $foliosPorTipo[$tipoOficio->id] ?? $siguienteFolio }}"
                                data-seccion="{{ $tipoOficio->detalle()['seccion'] ?? '' }}"
                                data-contrato="{{ $tipoOficio->usaCuerpo() ? '0' : '1' }}"
                                @selected(old('tipo_oficio_id') == $tipoOficio->id)
                            >
                                {{ $tipoOficio->nombre }}
                            </option>

                        @endforeach

                    </select>

                </div>

            </div>

        </section>

        {{-- CONTENIDO --}}

        <section class="formulario-seccion">

            <h2 class="formulario-seccion-titulo">
                Contenido
            </h2>

            <div class="campo">

                <label for="asunto">
                    Asunto
                </label>

                <input
                    type="text"
                    id="asunto"
                    name="asunto"
                    value="{{ old('asunto') }}"
                    placeholder="Asunto del oficio"
                    required
                >

            </div>

            {{-- Se oculta en contratos y comisiones: su texto lo arma el PDF. --}}
            <div class="campo" id="campo-cuerpo">

                <label for="cuerpo">
                    Cuerpo del oficio
                </label>

                <textarea
                    id="cuerpo"
                    name="cuerpo"
                    rows="8"
                    placeholder="Contenido del oficio"
                    required
                >{{ old('cuerpo') }}</textarea>

            </div>

        </section>

        {{-- DESTINATARIOS DEL OFICIO --}}

        @php
            $destinatariosSeleccionados = old(
                'destinatarios',
                $destinatariosSeleccionados ?? ['']
            );

            if (empty($destinatariosSeleccionados)) {
                $destinatariosSeleccionados = [''];
            }
        @endphp

        @include('Oficios.Compartidos.destinatarios', [
            'usuariosDestinatarios' => $usuariosDestinatarios,
            'destinatariosSeleccionados' => old('destinatarios', ['']),
        ])

        {{-- DETALLES SEGÚN EL TIPO DE OFICIO --}}

        <div id="detalles-oficio">

            {{-- REPSE --}}

            <section
                id="seccion-repse"
                class="formulario-seccion detalle-oficio"
                style="display: none;"
            >
                @includeIf('Oficios.OficiosRepse._form')
            </section>

            {{-- PRODUCTOS --}}

            <section
                id="seccion-productos"
                class="formulario-seccion detalle-oficio"
                style="display: none;"
            >
                @includeIf('Oficios.OficiosProductos._form')
            </section>

            {{-- COMISIONES --}}

            <section
                id="seccion-comisiones"
                class="formulario-seccion detalle-oficio"
                style="display: none;"
            >
                @includeIf('Oficios.OficiosComisiones._form')
            </section>

            {{-- RUTAS --}}

            <section
                id="seccion-rutas"
                class="formulario-seccion detalle-oficio"
                style="display: none;"
            >
                @includeIf('Oficios.OficiosRutas._form')
            </section>

        </div>

        {{-- BOTONES --}}

        <div class="formulario-acciones">

            <a
                href="{{ route('oficios.index') }}"
                class="btn btn-secundario"
            >
                Cancelar
            </a>

            <button
                type="submit"
                class="btn btn-principal"
            >
                Guardar oficio
            </button>

        </div>

    </form>

</main>

</div>

<script
    src="{{ asset('js/oficios/tipo-oficio.js') }}"
    defer
></script>

<script
    src="{{ asset('js/oficios/contratos-calculos.js') }}"
    defer
></script>

<script
    src="{{ asset('js/oficios/destinatarios.js') }}"
    defer
></script>

<script
    src="{{ asset('js/oficios/lugar-emision.js') }}"
    defer
></script>

<script
    src="{{ asset('js/oficios/rutas-conceptos.js') }}"
    defer
></script>

</body>
</html>