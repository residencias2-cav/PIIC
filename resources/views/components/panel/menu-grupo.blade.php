{{--
    Apartado desplegable del menú lateral (cerrado al entrar al panel).
    Uso: <x-panel.menu-grupo titulo="Pedidos"> …opciones… </x-panel.menu-grupo>
--}}
@props(['titulo'])

<details class="menu-grupo">
    <summary class="menu-grupo-titulo">
        <span>{{ $titulo }}</span>
        <span class="menu-grupo-flecha" aria-hidden="true"></span>
    </summary>

    <div class="menu-grupo-opciones">
        {{ $slot }}
    </div>
</details>
