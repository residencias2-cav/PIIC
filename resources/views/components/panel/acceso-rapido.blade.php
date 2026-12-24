{{--
    Botón de acceso rápido del panel.
    Uso: <x-panel.acceso-rapido :href="route('pedido.create')" titulo="Crear pedido" texto="General, interno o almacén" />
--}}
@props(['href', 'titulo', 'texto'])

<a
    href="{{ $href }}"
    class="acceso-rapido"
>
    <span class="acceso-rapido-icono">+</span>

    <span class="acceso-rapido-texto">
        <strong>{{ $titulo }}</strong>
        <small>{{ $texto }}</small>
    </span>
</a>
