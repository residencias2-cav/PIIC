
@php
    $oficio = $oficios;
    $registrosRuta = $oficio->oficiosRutas;

    $detalleRuta = $registrosRuta->first();

    $conceptosRuta = $registrosRuta->map(function ($registro) {
        return [
            'id' => $registro->id,
            'tipo' => $registro->tipo,
            'pedido_id' => $registro->pedido_id,
            'carta_porte' => $registro->carta_porte,
            'factura' => $registro->factura ? '1' : '0',
            'no_recoleccion' => $registro->no_recoleccion,
            'observaciones' => $registro->observaciones,
            'recoleccion_completa' => $registro->recoleccion_completa ? '1' : '0',
        ];
    })->values()->all();

    $tipoSeleccionado = old('tipo_oficio_id', $oficio->tipo_oficio_id);
@endphp

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <x-favicon />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Editar oficio</title>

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

    <header class="formulario-header">
        <div class="catalogo-linea"></div>

        <div>
            <h1 class="formulario-titulo">Editar oficio</h1>

            <p class="formulario-descripcion">
                Modifica la información general y los datos del oficio.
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
        action="{{ route('oficios.update', $oficio) }}"
        method="POST"
    >
        @csrf
        @method('PUT')

        {{-- IDENTIFICACIÓN --}}
        <section class="formulario-seccion">

            <h2 class="formulario-seccion-titulo">
                Identificación
            </h2>

            <div class="formulario-grid">

                <div class="campo campo-bloqueado">
                    <label for="fecha">Fecha</label>

                    <input
                        type="date"
                        id="fecha"
                        value="{{ $oficio->fecha?->format('Y-m-d') }}"
                        readonly
                    >
                </div>

                <div class="campo campo-bloqueado">
                    <label for="folio">Folio</label>

                    <input
                        type="text"
                        id="folio"
                        value="{{ $oficio->folio }}"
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
                        @foreach ($tiposOficio as $tipoOficio)
                            <option
                                value="{{ $tipoOficio->id }}"
                                data-seccion="{{ $tipoOficio->detalle()['seccion'] ?? '' }}"
                                data-contrato="{{ $tipoOficio->usaCuerpo() ? '0' : '1' }}"
                                @selected($tipoSeleccionado == $tipoOficio->id)
                            >
                                {{ $tipoOficio->nombre }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="campo">
                    <label for="estado_id">Estado</label>

                    <select
                        id="estado_id"
                        name="estado_id"
                        required
                    >
                        @foreach ($estados as $estado)
                            <option
                                value="{{ $estado->id }}"
                                @selected(
                                    old('estado_id', $oficio->estado_id) == $estado->id
                                )
                            >
                                {{ $estado->nombre_estado }}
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
                <label for="asunto">Asunto</label>

                <input
                    type="text"
                    id="asunto"
                    name="asunto"
                    value="{{ old('asunto', $oficio->asunto) }}"
                    required
                >
            </div>

            {{-- Se oculta en contratos y comisiones: su texto lo arma el PDF. --}}
            <div class="campo" id="campo-cuerpo">
                <label for="cuerpo">Cuerpo del oficio</label>

                <textarea
                    id="cuerpo"
                    name="cuerpo"
                    rows="8"
                    required
                >{{ old('cuerpo', $oficio->cuerpo) }}</textarea>
            </div>

        </section>

        {{-- INFORMACIÓN ADICIONAL --}}
        <section class="formulario-seccion">

            <h2 class="formulario-seccion-titulo">
                Información adicional
            </h2>

            <div class="campo">
                <label for="cargos_generales">Cargos generales</label>

                <textarea
                    id="cargos_generales"
                    name="cargos_generales"
                    rows="3"
                >{{ old('cargos_generales', $oficio->cargos_generales) }}</textarea>
            </div>

        </section>

        {{-- CONTRATO REPSE --}}
        <section
            id="seccion-repse"
            class="formulario-seccion detalle-oficio"
            style="display: none;"
        >
            @include('Oficios.OficiosRepse._form', [
                'proveedores' => $proveedores,
                'empresas' => $empresas,
                'detalleRepse' => $oficio->oficiosRepSe->first(),
            ])
        </section>

        {{-- CONTRATO DE COMPRAVENTA --}}
        <section
            id="seccion-productos"
            class="formulario-seccion detalle-oficio"
            style="display: none;"
        >
            @include('Oficios.OficiosProductos._form', [
                'proveedores' => $proveedores,
                'empresas' => $empresas,
                'detalleProducto' => $oficio->oficiosProducto->first(),
            ])
        </section>

        {{-- DETALLE COMISIONES --}}
        <section
            id="seccion-comisiones"
            class="formulario-seccion detalle-oficio"
            style="display: none;"
        >
            @include('Oficios.OficiosComisiones._form', [
                'trabajadores' => $trabajadores,
                'vehiculos' => $vehiculos,
                'detalleComision' => $oficio->oficiosComisiones->first(),
            ])
        </section>

        {{-- DETALLE RUTAS --}}
        <section
            id="seccion-rutas"
            class="formulario-seccion detalle-oficio"
            style="display: none;"
        >
            <h2 class="formulario-seccion-titulo">
                Detalle Rutas
            </h2>

            @include('Oficios.OficiosRutas._form', [
                'trabajadores' => $trabajadores,
                'pedidos' => $pedidos,
                'detalleRuta' => $detalleRuta,
                'conceptosRuta' => $conceptosRuta,
            ])
        </section>

        {{-- ACCIONES --}}
        <div class="formulario-acciones">

            <a
                href="{{ route('oficios.index') }}"
                class="btn btn-secundario"
            >
                Cancelar
            </a>

            <button
                type="submit"
                class="btn btn-secundario"
            >
                Guardar cambios
            </button>

            {{-- Reenvía el PDF actualizado a los mismos destinatarios.
                 Pide confirmación con el aviso del sistema. --}}
            @php
                $totalDestinatarios = $oficio->destinatarios()->count();
            @endphp

            <button
                type="submit"
                name="reenviar"
                value="1"
                class="btn btn-principal"
                data-system-confirm="Se guardarán los cambios y se enviará nuevamente el PDF a {{ $totalDestinatarios }} {{ $totalDestinatarios === 1 ? 'destinatario' : 'destinatarios' }}, que ya lo recibieron antes. ¿Deseas continuar?"
            >
                Guardar cambios y volver a enviar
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
    src="{{ asset('js/oficios/rutas-conceptos.js') }}"
    defer
></script>

<script
    src="{{ asset('js/oficios/lugar-emision.js') }}"
    defer
></script>

@include('components.system-dialogs')

</body>
</html>