{{--
    Oficio de comisión (arreglo "comisiones").
    Variables: $trabajadores, $vehiculos y, al editar, $detalleComision.
--}}
@php
    $detalleComision = $detalleComision ?? null;

    $valor = function ($campo, $predeterminado = '') use ($detalleComision) {
        return old(
            'comisiones.' . $campo,
            $detalleComision ? $detalleComision->{$campo} : $predeterminado
        );
    };

    $fecha = function ($campo, $formato) use ($valor) {
        $dato = $valor($campo);

        return $dato
            ? \Illuminate\Support\Carbon::parse($dato)->format($formato)
            : '';
    };
@endphp

<h2 class="formulario-seccion-titulo">
    Oficio de comisión
</h2>

<div class="formulario-grid">

    <div class="campo">
        <label for="comision_trabajador_id">Comisionado / chofer</label>

        <select id="comision_trabajador_id" name="comisiones[trabajador_id]" data-required="true">
            <option value="">Selecciona un trabajador</option>

            @foreach ($trabajadores as $trabajador)
                <option
                    value="{{ $trabajador->id }}"
                    @selected((string) $valor('trabajador_id') === (string) $trabajador->id)
                >
                    {{ trim(implode(' ', array_filter([
                        $trabajador->nombre,
                        $trabajador->apellido_paterno,
                        $trabajador->apellido_materno,
                    ]))) }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="campo">
        <label for="comision_vehiculo_id">Vehículo</label>

        <select id="comision_vehiculo_id" name="comisiones[vehiculo_id]" data-required="true">
            <option value="">Selecciona un vehículo</option>

            @foreach ($vehiculos as $vehiculo)
                <option
                    value="{{ $vehiculo->id }}"
                    @selected((string) $valor('vehiculo_id') === (string) $vehiculo->id)
                >
                    {{ $vehiculo->descripcion() }}
                </option>
            @endforeach
        </select>
    </div>

</div>

<div class="campo">
    <label for="comision_descripcion">Comisión</label>

    <textarea id="comision_descripcion" name="comisiones[comision]" rows="3"
        maxlength="2000" data-required="true">{{ $valor('comision') }}</textarea>

    <small>Se lee: "Solicitamos su apoyo para: <em>trasladar material</em> a la ciudad de…".</small>
</div>

<div class="campo">
    <label for="comision_ciudad_destino">Ciudad destino</label>

    <input type="text" id="comision_ciudad_destino" name="comisiones[ciudad_destino]"
        value="{{ $valor('ciudad_destino') }}" maxlength="150" data-required="true">
</div>

<h3 class="formulario-seccion-titulo">Oficio que solicita la comisión</h3>

<div class="formulario-grid">

    <div class="campo">
        <label for="comision_oficio_solicitante">Folio del oficio</label>

        <input type="text" id="comision_oficio_solicitante" name="comisiones[oficio_solicitante]"
            value="{{ $valor('oficio_solicitante') }}" maxlength="100" data-required="true">
    </div>

    <div class="campo">
        <label for="comision_emite_oficio">Emitido por</label>

        <input type="text" id="comision_emite_oficio" name="comisiones[emite_oficio]"
            value="{{ $valor('emite_oficio') }}" maxlength="150" data-required="true">
    </div>

    <div class="campo">
        <label for="comision_fecha_oficio">Fecha del oficio</label>

        <input type="date" id="comision_fecha_oficio" name="comisiones[fecha_oficio]"
            value="{{ $fecha('fecha_oficio', 'Y-m-d') }}" data-required="true">
    </div>

</div>

<h3 class="formulario-seccion-titulo">Duración</h3>

<div class="formulario-grid">

    <div class="campo">
        <label for="comision_fecha_inicio">Inicio (fecha y hora)</label>

        <input type="datetime-local" id="comision_fecha_inicio" name="comisiones[fecha_hora_inicio]"
            value="{{ $fecha('fecha_hora_inicio', 'Y-m-d\TH:i') }}" data-required="true">
    </div>

    <div class="campo">
        <label for="comision_fecha_termino">Término (fecha y hora)</label>

        <input type="datetime-local" id="comision_fecha_termino" name="comisiones[fecha_hora_termino]"
            value="{{ $fecha('fecha_hora_termino', 'Y-m-d\TH:i') }}" data-required="true">
    </div>

    <div class="campo">
        <label for="comision_dias">Días de comisión</label>

        <input type="number" id="comision_dias" name="comisiones[dias]"
            value="{{ $valor('dias') }}" min="1" max="365" data-required="true"
            data-calculo="dias" data-origen="comision_fecha_inicio,comision_fecha_termino">

        <small>Se calcula con las fechas (días naturales, contando el de inicio y el de término); puedes editarlo.</small>
    </div>

</div>
