{{--
    Botón de acceso rápido del panel.
    Uso: <x-panel.acceso-rapido :href="route('pedido.create')" titulo="Crear pedido" texto="General, interno o almacén" />
--}}
@props(['href', 'titulo', 'texto', 'icono' => '+'])

<a
    href="{{ $href }}"
    class="acceso-rapido"
>
    <span class="acceso-rapido-icono" aria-hidden="true">{{ $icono }}</span>

    <span class="acceso-rapido-texto">
        <strong>{{ $titulo }}</strong>
        <small>{{ $texto }}</small>
    </span>
</a>
