{{--
    Contrato REPSE (arreglo "repse").
    Variables: $empresas, $proveedores y, al editar, $detalleRepse.
--}}
@php
    $detalleRepse = $detalleRepse ?? null;

    $valor = function ($campo, $predeterminado = '') use ($detalleRepse) {
        return old(
            'repse.' . $campo,
            $detalleRepse ? $detalleRepse->{$campo} : $predeterminado
        );
    };

    $fecha = function ($campo) use ($valor) {
        $dato = $valor($campo);

        return $dato
            ? \Illuminate\Support\Carbon::parse($dato)->format('Y-m-d')
            : '';
    };
@endphp

<h2 class="formulario-seccion-titulo">
    Contrato REPSE
</h2>

<h3 class="formulario-seccion-titulo">Partes</h3>

<div class="formulario-grid">

    <div class="campo">
        <label for="repse_empresa_id">Empresa (contratante)</label>

        <select id="repse_empresa_id" name="repse[empresa_id]" data-required="true">
            <option value="">Selecciona una empresa</option>

            @foreach ($empresas as $empresa)
                <option
                    value="{{ $empresa->id }}"
                    @selected((string) $valor('empresa_id') === (string) $empresa->id)
                >
                    {{ $empresa->nombre }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="campo">
        <label for="repse_proveedor_id">Proveedor (contratista)</label>

        <select id="repse_proveedor_id" name="repse[proveedor_id]" data-required="true">
            <option value="">Selecciona un proveedor</option>

            @foreach ($proveedores as $proveedor)
                <option
                    value="{{ $proveedor->id }}"
                    @selected((string) $valor('proveedor_id') === (string) $proveedor->id)
                >
                    {{ $proveedor->nombre }}
                </option>
            @endforeach
        </select>
    </div>

</div>

<h3 class="formulario-seccion-titulo">Declaraciones</h3>

<div class="campo">
    <label for="repse_ob_social_ctt">Objeto social del contratante</label>

    <textarea id="repse_ob_social_ctt" name="repse[ob_social_ctt]" rows="2"
        maxlength="2000" data-required="true">{{ $valor('ob_social_ctt') }}</textarea>
</div>

<div class="campo">
    <label for="repse_ob_social_cts">Objeto social del contratista</label>

    <textarea id="repse_ob_social_cts" name="repse[ob_social_cts]" rows="2"
        maxlength="2000" data-required="true">{{ $valor('ob_social_cts') }}</textarea>
</div>

<div class="formulario-grid">

    <div class="campo">
        <label for="repse_identificacion">No. de credencial de elector del contratista</label>

        <input type="text" id="repse_identificacion" name="repse[identificacion]"
            value="{{ $valor('identificacion') }}" maxlength="50" data-required="true">
    </div>

    <div class="campo">
        <label for="repse_repse">No. de registro REPSE</label>

        <input type="text" id="repse_repse" name="repse[repse]"
            value="{{ $valor('repse') }}" maxlength="50" data-required="true">
    </div>

    <div class="campo">
        <label for="repse_folio_actividad">Folio de la actividad especializada</label>

        <input type="text" id="repse_folio_actividad" name="repse[folio_actividad]"
            value="{{ $valor('folio_actividad') }}" maxlength="20" data-required="true">
    </div>

    <div class="campo">
        <label for="repse_actividad">Actividad especializada</label>

        <input type="text" id="repse_actividad" name="repse[actividad]"
            value="{{ $valor('actividad') }}" maxlength="150" data-required="true">
    </div>

</div>

<h3 class="formulario-seccion-titulo">Objeto y plazo (cláusulas primera y segunda)</h3>

<div class="campo">
    <label for="repse_actividad_realizar">Servicio que realizará el contratista</label>

    <textarea id="repse_actividad_realizar" name="repse[actividad_realizar]" rows="3"
        maxlength="2000" data-required="true">{{ $valor('actividad_realizar') }}</textarea>

    <small>Se lee: "el servicio consistente en <em>el mantenimiento preventivo de…</em>".</small>
</div>

<div class="formulario-grid">

    <div class="campo">
        <label for="repse_fecha_inicio">Fecha de inicio</label>

        <input type="date" id="repse_fecha_inicio" name="repse[fecha_inicio]"
            value="{{ $fecha('fecha_inicio') }}" data-required="true">
    </div>

    <div class="campo">
        <label for="repse_fecha_fin">Fecha de término</label>

        <input type="date" id="repse_fecha_fin" name="repse[fecha_fin]"
            value="{{ $fecha('fecha_fin') }}" data-required="true">
    </div>

    <div class="campo">
        <label for="repse_vigencia">Vigencia</label>

        <input type="text" id="repse_vigencia" name="repse[vigencia]"
            value="{{ $valor('vigencia') }}" maxlength="50"
            placeholder="Ej. 6 meses" data-required="true"
            data-calculo="vigencia" data-origen="repse_fecha_inicio,repse_fecha_fin">

        <small>Se calcula con las fechas; puedes editarla.
            Se lee: "tendrá una vigencia de <em>6 meses</em>".</small>
    </div>

</div>

<h3 class="formulario-seccion-titulo">Contraprestación y pago (cláusulas tercera y cuarta)</h3>

<div class="campo">
    <label for="repse_servicio_prestado">Servicios prestados</label>

    <textarea id="repse_servicio_prestado" name="repse[servicio_prestado]" rows="3"
        maxlength="2000" data-required="true">{{ $valor('servicio_prestado') }}</textarea>
</div>

<div class="formulario-grid">

    <div class="campo">
        <label for="repse_precio">Precio</label>

        <input type="number" step="0.01" min="0" id="repse_precio" name="repse[precio]"
            value="{{ $valor('precio') }}" data-required="true">
    </div>

    <div class="campo">
        <label for="repse_iva">IVA (monto en pesos)</label>

        <input type="number" step="0.01" min="0" id="repse_iva" name="repse[iva]"
            value="{{ $valor('iva') }}" data-required="true">

        <small>Cantidad de impuesto que se suma al precio, no el porcentaje.</small>
    </div>

    <div class="campo">
        <label for="repse_total">Total</label>

        <input type="number" step="0.01" min="0" id="repse_total" name="repse[total]"
            value="{{ $valor('total') }}" data-required="true"
            data-calculo="suma" data-origen="repse_precio,repse_iva">

        <small>Precio + IVA; puedes editarlo.</small>
    </div>

</div>

<div class="campo">
    <label for="repse_observaciones">Observaciones de la contraprestación (opcional)</label>

    <textarea id="repse_observaciones" name="repse[observaciones]" rows="2"
        maxlength="2000">{{ $valor('observaciones') }}</textarea>
</div>

<div class="formulario-grid">

    <div class="campo">
        <label for="repse_pago_servicio">Plazo de pago</label>

        <input type="text" id="repse_pago_servicio" name="repse[pago_servicio]"
            value="{{ $valor('pago_servicio') }}" maxlength="100"
            placeholder="Ej. 30 días naturales" data-required="true">

        <small>Se lee: "se realizará dentro de los <em>30 días naturales</em>, contados a partir…".</small>
    </div>

    <div class="campo">
        <label for="repse_correos_contacto">Correos para envío de facturas</label>

        <input type="text" id="repse_correos_contacto" name="repse[correos_contacto]"
            value="{{ $valor('correos_contacto') }}" maxlength="255"
            placeholder="Separados por coma" data-required="true">
    </div>

</div>

<h3 class="formulario-seccion-titulo">Terminación, contactos y firma</h3>

<div class="formulario-grid">

    <div class="campo">
        <label for="repse_terminacion">Aviso de terminación anticipada</label>

        <input type="text" id="repse_terminacion" name="repse[terminacion]"
            value="{{ $valor('terminacion') }}" maxlength="100"
            placeholder="Ej. 15 días naturales de anticipación" data-required="true">

        <small>Se lee: "entregada a EL CONTRATISTA con <em>15 días naturales de anticipación</em>".</small>
    </div>

    <div class="campo">
        <label for="repse_contacto_usuario_id">Contacto del contratante (coordinador de Compras)</label>

        <select id="repse_contacto_usuario_id" name="repse[contacto_usuario_id]" data-required="true">
            <option value="">Selecciona un usuario de Compras</option>

            @foreach ($usuariosCompras as $usuarioCompras)
                <option
                    value="{{ $usuarioCompras->id }}"
                    @selected((string) $valor('contacto_usuario_id') === (string) $usuarioCompras->id)
                >
                    {{ trim(implode(' ', array_filter([
                        $usuarioCompras->trabajador?->nombre,
                        $usuarioCompras->trabajador?->apellido_paterno,
                        $usuarioCompras->trabajador?->apellido_materno,
                    ]))) ?: $usuarioCompras->usuario }}
                </option>
            @endforeach
        </select>

        <small>Firma como testigo con su firma registrada o su nombre.</small>
    </div>

    <div class="campo">
        <label for="repse_fecha_firma">Fecha de firma</label>

        <input type="date" id="repse_fecha_firma" name="repse[fecha_firma]"
            value="{{ $fecha('fecha_firma') }}" data-required="true">
    </div>

</div>
