@php
    $detalleRuta = $detalleRuta ?? null;

    $ruta = old('rutas.ruta', $detalleRuta?->ruta ?? '');
    $trabajadorId = old(
        'rutas.trabajador_id',
        $detalleRuta?->trabajador_id ?? ''
    );

    $conceptos = old(
        'rutas.conceptos',
        $conceptosRuta ?? [
            [
                'id' => '',
                'tipo' => '',
                'pedido_id' => '',
                'carta_porte' => '',
                'factura' => '',
                'no_recoleccion' => '',
                'observaciones' => '',
                'recoleccion_completa' => '0',
            ],
        ]
    );

    if (empty($conceptos)) {
        $conceptos = [[]];
    }
@endphp

<h2 class="formulario-seccion-titulo">
    Asignación de ruta
</h2>

<div class="formulario-grid">

    <div class="campo">
        <label for="ruta_nombre">Ruta</label>

        <input
            type="text"
            id="ruta_nombre"
            name="rutas[ruta]"
            value="{{ $ruta }}"
            maxlength="100"
            data-required="true"
        >
    </div>

    <div class="campo">
        <label for="ruta_trabajador_id">
            Chofer designado
        </label>

        <select
            id="ruta_trabajador_id"
            name="rutas[trabajador_id]"
            data-required="true"
        >
            <option value="">Selecciona un trabajador</option>

            @foreach ($trabajadores as $trabajador)
                <option
                    value="{{ $trabajador->id }}"
                    @selected((string) $trabajadorId === (string) $trabajador->id)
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

</div>

<h3 class="formulario-seccion-titulo">
    Conceptos de recolección
</h3>

<p class="formulario-descripcion">
    Registra los avisos de compra incluidos en la asignación.
    Puedes agregar hasta diez conceptos.
</p>

<div id="contenedor-conceptos-ruta">

    @foreach ($conceptos as $indice => $concepto)

        <div class="concepto-ruta">
            <input
                type="hidden"
                name="rutas[conceptos][{{ $indice }}][id]"
                data-campo="id"
                value="{{ $concepto['id'] ?? '' }}"
            >

            <h4 class="titulo-concepto-ruta">
                Concepto {{ $loop->iteration }}
            </h4>

            <div class="formulario-grid">

                <div class="campo">
                    <label>Tipo de aviso</label>

                    <select
                        name="rutas[conceptos][{{ $indice }}][tipo]"
                        data-campo="tipo"
                        data-required="true"
                    >
                        <option value="">Selecciona un tipo</option>

                        @foreach ([
                            'aviso ordinario' => 'Aviso ordinario',
                            'aviso de requisicion' => 'Aviso de requisición',
                            'solicitud de anticipo' => 'Solicitud de anticipo',
                        ] as $valor => $etiqueta)
                            <option
                                value="{{ $valor }}"
                                @selected(($concepto['tipo'] ?? '') === $valor)
                            >
                                {{ $etiqueta }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="campo">
                    <label>Pedido adjunto</label>

                    <select
                        name="rutas[conceptos][{{ $indice }}][pedido_id]"
                        data-campo="pedido_id"
                        data-required="true"
                    >
                        <option value="">Selecciona un pedido</option>

                        @foreach (($pedidos ?? []) as $pedido)
                            <option
                                value="{{ $pedido->id }}"
                                @selected((string) ($concepto['pedido_id'] ?? '') === (string) $pedido->id)
                            >
                                {{ $pedido->folio }}
                                @if ($pedido->folioCompras)
                                    · {{ $pedido->folioCompras->folio }}
                                @endif
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="campo">
                    <label>Carta porte</label>

                    <select
                        name="rutas[conceptos][{{ $indice }}][carta_porte]"
                        data-campo="carta_porte"
                        data-required="true"
                    >
                        <option value="">Selecciona una opción</option>
                        <option value="Si"
                            @selected(($concepto['carta_porte'] ?? '') === 'Si')
                        >Sí</option>
                        <option value="No"
                            @selected(($concepto['carta_porte'] ?? '') === 'No')
                        >No</option>
                    </select>
                </div>

                <div class="campo">
                    <label>Factura</label>

                    <select
                        name="rutas[conceptos][{{ $indice }}][factura]"
                        data-campo="factura"
                        data-required="true"
                    >
                        <option value="">Selecciona una opción</option>
                        <option value="1"
                            @selected((string) ($concepto['factura'] ?? '') === '1')
                        >Sí</option>
                        <option value="0"
                            @selected((string) ($concepto['factura'] ?? '') === '0')
                        >No</option>
                    </select>
                </div>

                <div class="campo">
                    <label>Número de recolección</label>

                    <input
                        type="number"
                        name="rutas[conceptos][{{ $indice }}][no_recoleccion]"
                        data-campo="no_recoleccion"
                        value="{{ $concepto['no_recoleccion'] ?? '' }}"
                        min="0"
                        step="1"
                        data-required="true"
                    >
                </div>

                <div class="campo">
                    <label>Observaciones</label>

                    <input
                        type="text"
                        name="rutas[conceptos][{{ $indice }}][observaciones]"
                        data-campo="observaciones"
                        value="{{ $concepto['observaciones'] ?? '' }}"
                        maxlength="100"
                    >
                </div>

                <div class="campo">
                    <label>Recolección completa</label>

                    <select
                        name="rutas[conceptos][{{ $indice }}][recoleccion_completa]"
                        data-campo="recoleccion_completa"
                        data-valor-inicial="0"
                    >
                        <option value="0"
                            @selected((string) ($concepto['recoleccion_completa'] ?? '0') !== '1')
                        >No</option>
                        <option value="1"
                            @selected((string) ($concepto['recoleccion_completa'] ?? '0') === '1')
                        >Sí</option>
                    </select>
                </div>

            </div>

            <button
                type="button"
                class="btn btn-secundario btn-quitar-concepto"
            >
                Quitar concepto
            </button>

        </div>

    @endforeach

</div>

<button
    type="button"
    id="agregar-concepto-ruta"
    class="btn btn-secundario"
>
    + Agregar concepto
</button>