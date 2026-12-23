{{--
    Contrato de compraventa (arreglo "productos").
    Variables: $empresas, $proveedores y, al editar, $detalleProducto.
--}}
@php
    $detalleProducto = $detalleProducto ?? null;

    $valor = function ($campo, $predeterminado = '') use ($detalleProducto) {
        return old(
            'productos.' . $campo,
            $detalleProducto ? $detalleProducto->{$campo} : $predeterminado
        );
    };

    $fecha = function ($campo) use ($valor) {
        $dato = $valor($campo);

        return $dato
            ? \Illuminate\Support\Carbon::parse($dato)->format('Y-m-d')
            : '';
    };

    $anticipo = \App\Models\Oficios\OficiosProductos::PAGO_ANTICIPO;
@endphp

<h2 class="formulario-seccion-titulo">
    Contrato de compraventa
</h2>

<h3 class="formulario-seccion-titulo">Partes</h3>

<div class="formulario-grid">

    <div class="campo">
        <label for="cv_empresa_id">Empresa (cliente)</label>

        <select id="cv_empresa_id" name="productos[empresa_id]" data-required="true">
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
        <label for="cv_proveedor_id">Proveedor</label>

        <select id="cv_proveedor_id" name="productos[proveedor_id]" data-required="true">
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

<h3 class="formulario-seccion-titulo">Productos y monto (cláusula primera)</h3>

<div class="campo">
    <label for="cv_productos">Productos que se entregan</label>

    <textarea
        id="cv_productos"
        name="productos[productos]"
        rows="3"
        maxlength="2000"
        data-required="true"
    >{{ $valor('productos') }}</textarea>

    <small>Se lee: "El proveedor se obliga a la entrega de <em>10 rollos de cable…</em>".</small>
</div>

<div class="formulario-grid">

    <div class="campo">
        <label for="cv_monto_total">Monto total (con IVA)</label>

        <input
            type="number" step="0.01" min="0"
            id="cv_monto_total"
            name="productos[monto_total]"
            value="{{ $valor('monto_total') }}"
            data-required="true"
        >
    </div>

    <div class="campo">
        <label for="cv_iva">IVA incluido (%)</label>

        <input
            type="number" step="0.01" min="0" max="100"
            id="cv_iva"
            name="productos[iva]"
            value="{{ $valor('iva', '16') }}"
            data-required="true"
        >
    </div>

</div>

<h3 class="formulario-seccion-titulo">Pago (cláusula segunda)</h3>

<div class="formulario-grid">

    <div class="campo">
        <label for="cv_factura">Tipo de pago</label>

        <select id="cv_factura" name="productos[factura]" data-required="true">
            <option value="">Selecciona un tipo</option>

            @foreach (\App\Models\Oficios\OficiosProductos::TIPOS_PAGO as $tipoPago)
                <option value="{{ $tipoPago }}" @selected($valor('factura') === $tipoPago)>
                    {{ $tipoPago }}
                </option>
            @endforeach
        </select>

        <small>Con <strong>{{ $anticipo }}</strong> (pago parcial) se piden el porcentaje, cómo se pagará el resto y la garantía.</small>
    </div>

    <div class="campo">
        <label for="cv_folio_factura">Folio de factura</label>

        <input
            type="text"
            id="cv_folio_factura"
            name="productos[folio_factura]"
            value="{{ $valor('folio_factura') }}"
            maxlength="20"
            data-required="true"
        >
    </div>

</div>

{{-- Solo con pago parcial (anticipo). --}}
<div data-mostrar-si="cv_factura={{ $anticipo }}">

    <div class="formulario-grid">

        <div class="campo">
            <label for="cv_porcentaje">Porcentaje solicitado (%)</label>

            <input
                type="number" step="0.01" min="0" max="100"
                id="cv_porcentaje"
                name="productos[porcentaje]"
                value="{{ $valor('porcentaje') }}"
                data-required="true"
            >
        </div>

        <div class="campo">
            <label for="cv_resto_pagara">El resto se pagará…</label>

            <input
                type="text"
                id="cv_resto_pagara"
                name="productos[resto_pagara]"
                value="{{ $valor('resto_pagara') }}"
                maxlength="150"
                placeholder="Ej. contra entrega de los productos"
                data-required="true"
            >

            <small>Se lee: "acordando que el resto se pagará <em>contra entrega de los productos</em>".</small>
        </div>

    </div>

</div>

<div class="campo">
    <label for="cv_monto">Monto a pagar</label>

    <input
        type="number" step="0.01" min="0"
        id="cv_monto"
        name="productos[monto]"
        value="{{ $valor('monto') }}"
        data-required="true"
        data-calculo="pago"
        data-origen="cv_monto_total,cv_porcentaje,cv_factura"
    >

    <small>Pago total: igual al monto total. Anticipo: monto total × porcentaje. Puedes editarlo.</small>
</div>

<h3 class="formulario-seccion-titulo">Entrega y firma</h3>

<div class="formulario-grid">

    <div class="campo">
        <label for="cv_fecha_entrega">Fecha de entrega (cláusula tercera)</label>

        <input
            type="date"
            id="cv_fecha_entrega"
            name="productos[fecha_entrega]"
            value="{{ $fecha('fecha_entrega') }}"
            data-required="true"
        >
    </div>

    <div class="campo">
        <label for="cv_fecha_firma">Fecha de firma</label>

        <input
            type="date"
            id="cv_fecha_firma"
            name="productos[fecha_firma]"
            value="{{ $fecha('fecha_firma') }}"
            data-required="true"
        >
    </div>

</div>

{{-- Solo con pago parcial (anticipo). --}}
<div data-mostrar-si="cv_factura={{ $anticipo }}">

    <h3 class="formulario-seccion-titulo">Garantía, verificación y rescisión (cláusulas cuarta a sexta)</h3>

    <p class="formulario-descripcion">
        La garantía (cuarta) usa los dos datos siguientes. La verificación de la
        mercancía (quinta) y la rescisión (sexta) son texto fijo: se agregan
        al contrato sin capturar nada más.
    </p>

    <div class="formulario-grid">

        <div class="campo">
            <label for="cv_notificacion">Días hábiles de notificación</label>

            <input
                type="number" step="1" min="1" max="365"
                id="cv_notificacion"
                name="productos[notificacion]"
                value="{{ $valor('notificacion') }}"
                data-required="true"
            >

            <small>Aviso previo si la entrega no se cumple en la fecha.</small>
        </div>

        <div class="campo">
            <label for="cv_descuento">Descuento por incumplimiento (%)</label>

            <input
                type="number" step="0.01" min="0" max="100"
                id="cv_descuento"
                name="productos[descuento]"
                value="{{ $valor('descuento') }}"
                data-required="true"
            >

            <small>Se descuenta del último pago.</small>
        </div>

    </div>

</div>
