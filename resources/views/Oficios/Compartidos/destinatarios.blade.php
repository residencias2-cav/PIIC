@php
    $destinatariosSeleccionados = old(
        'destinatarios',
        $destinatariosSeleccionados ?? ['']
    );

    if (empty($destinatariosSeleccionados)) {
        $destinatariosSeleccionados = [''];
    }
@endphp

<section class="formulario-seccion">

    <h2 class="formulario-seccion-titulo">
        Dirigido a
    </h2>

    <p class="formulario-descripcion">
        Selecciona los destinatarios del oficio.
        Puedes agregar más de uno.
    </p>

    <div id="contenedor-destinatarios">

        @foreach ($destinatariosSeleccionados as $indice => $seleccionado)

            <div class="fila-destinatario">

                <div class="campo">

                    <label class="etiqueta-destinatario">
                        Destinatario {{ $indice + 1 }}
                    </label>

                    <div class="destinatario-controles">

                        <select
                            name="destinatarios[]"
                            class="select-destinatario"
                            aria-label="Seleccionar destinatario"
                            required
                        >

                            <option value="">
                                Selecciona un destinatario
                            </option>

                            @foreach ($usuariosDestinatarios as $usuario)

                                @php
                                    $trabajador = $usuario->trabajador;

                                    $nombre = $trabajador
                                        ? trim(implode(' ', array_filter([
                                            $trabajador->nombre,
                                            $trabajador->apellido_paterno,
                                            $trabajador->apellido_materno,
                                        ])))
                                        : $usuario->usuario;
                                @endphp

                                <option
                                    value="{{ $usuario->id }}"
                                    @selected(
                                        (string) $seleccionado === (string) $usuario->id
                                    )
                                >
                                    {{ $nombre }}
                                    ({{ $usuario->correo }})
                                </option>

                            @endforeach

                        </select>

                        <button
                            type="button"
                            class="btn btn-secundario btn-quitar-destinatario"
                        >
                            Quitar
                        </button>

                    </div>

                </div>

            </div>

        @endforeach

    </div>

    <button
        type="button"
        id="agregar-destinatario"
        class="btn btn-secundario"
    >
        + Agregar destinatario
    </button>

</section>