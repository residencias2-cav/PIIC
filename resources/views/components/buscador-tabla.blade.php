{{--
    Buscador instantáneo para una tabla (public/js/buscador-tabla.js).

    Uso:
    <x-buscador-tabla tabla="tabla-empresas" placeholder="Buscar empresas..." />

    Con selector de columna (por defecto busca en todas):
    <x-buscador-tabla tabla="tabla-pedidos" :columnas="['Folio', 'Fecha', …]" />
    El orden de :columnas debe coincidir con el de las columnas de la tabla;
    las que no se quieran ofrecer se pueden omitir con su índice como clave:
    :columnas="[0 => 'Folio', 2 => 'Creado por']".
--}}
@props(['tabla', 'placeholder' => 'Buscar...', 'columnas' => [], 'valor' => ''])

<div class="filtros filtros-buscador">
    @if ($columnas)
        <select
            id="{{ $tabla }}-columna"
            aria-label="Columna en la que se busca"
        >
            <option value="">Todas las columnas</option>
            @foreach ($columnas as $indice => $nombre)
                <option value="{{ $indice }}">{{ $nombre }}</option>
            @endforeach
        </select>
    @endif

    <input
        type="search"
        placeholder="{{ $placeholder }}"
        aria-label="{{ $placeholder }}"
        value="{{ $valor }}"
        data-buscador-tabla="{{ $tabla }}"
        @if ($columnas)
            data-buscador-columna="{{ $tabla }}-columna"
            data-buscador-orden="{{ $tabla }}-orden"
        @endif
        autocomplete="off"
    >

    @if ($columnas)
        {{-- Ordena por la columna elegida; cada clic invierte el sentido. --}}
        <button
            type="button"
            id="{{ $tabla }}-orden"
            class="btn btn-secundario boton-orden"
            disabled
            title="Elige una columna para ordenar"
        >
            Ordenar
        </button>
    @endif
</div>

@once
    <script src="{{ asset('js/buscador-tabla.js') }}" defer></script>
@endonce
