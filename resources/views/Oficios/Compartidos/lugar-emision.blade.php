@php
    $lugarSeleccionado = old(
        'lugar_emision_id',
        $oficios->lugar_emision_id ?? ''
    );

    $agregarNuevoLugar = old('nuevo_lugar', '0') === '1';
@endphp

<section class="formulario-seccion">

    <h2 class="formulario-seccion-titulo">
        Lugar de emisión
    </h2>

    <div class="formulario-grid">

        <div class="campo">

            <label for="lugar_emision_id">
                Municipio y estado
            </label>

            <select
                id="lugar_emision_id"
                name="lugar_emision_id"
                required
            >

                <option value="">
                    Selecciona un lugar
                </option>

                @foreach ($lugaresEmision as $lugar)

                    <option
                        value="{{ $lugar->id }}"
                        @selected(
                            !$agregarNuevoLugar &&
                            (string) $lugarSeleccionado === (string) $lugar->id
                        )
                    >
                        {{ $lugar->municipio }},
                        {{ $lugar->estado }}
                    </option>

                @endforeach

                <option
                    value="nuevo"
                    @selected($agregarNuevoLugar)
                >
                    + Agregar otro lugar
                </option>

            </select>

        </div>

    </div>

    <div
        id="campos-nuevo-lugar"
        class="formulario-grid"
        style="display: none;"
    >

        <div class="campo">

            <label for="nuevo_municipio">
                Municipio
            </label>

            <input
                type="text"
                id="nuevo_municipio"
                name="nuevo_municipio"
                value="{{ old('nuevo_municipio') }}"
                maxlength="100"
                placeholder="Ej. Fresnillo"
            >

        </div>

        <div class="campo">

            <label for="nuevo_estado">
                Estado
            </label>

            <input
                type="text"
                id="nuevo_estado"
                name="nuevo_estado"
                value="{{ old('nuevo_estado') }}"
                maxlength="100"
                placeholder="Ej. Zacatecas"
            >

        </div>

    </div>

    <input
        type="hidden"
        name="nuevo_lugar"
        id="nuevo_lugar"
        value="{{ $agregarNuevoLugar ? '1' : '0' }}"
    >

</section>