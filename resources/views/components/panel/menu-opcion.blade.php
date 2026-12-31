{{--
    Opción del menú lateral: muestra una sección del panel (panel="id") o
    lleva a otra página (href). La descripción es opcional.

    <x-panel.menu-opcion panel="general" titulo="Pedido General" descripcion="…" />
    <x-panel.menu-opcion :href="route('oficios.index')" titulo="Consultar oficios" />
--}}
@props(['titulo', 'descripcion' => null, 'panel' => null, 'href' => null])

@if ($panel)
    <button type="button" class="menu-opcion" data-panel="{{ $panel }}">
@else
    <a href="{{ $href }}" class="menu-opcion">
@endif
        <span class="menu-opcion-titulo">{{ $titulo }}</span>
        @if ($descripcion)
            <small class="menu-opcion-descripcion">{{ $descripcion }}</small>
        @endif
@if ($panel)
    </button>
@else
    </a>
@endif
