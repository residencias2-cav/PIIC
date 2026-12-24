{{--
    Menú lateral del panel de trabajo. Cada opción aparece según los
    permisos del usuario.
    Uso: <x-panel.menu :usuario="$usuario" :tipos-pedido="$tiposPedidoVisibles" />
--}}
@props(['usuario', 'tiposPedido' => []])

@php
    $gruposPedido = collect([
        1 => ['general', 'Pedido General'],
        3 => ['alm', 'Pedido ALM'],
        2 => ['int', 'Pedido INT'],
    ])->only($tiposPedido);
@endphp

<aside class="sidebar">

    <div class="marca">
        <strong>GRUPO CAVI</strong>
        <p>Sistema de Pedidos</p>
    </div>

    <button type="button" class="menu-opcion activo" data-panel="inicio">
        Inicio
    </button>

    @if ($gruposPedido->isNotEmpty())

        <div class="menu-titulo">PEDIDOS</div>

        @foreach ($gruposPedido as [$grupo, $nombre])
            <button type="button" class="menu-opcion" data-panel="{{ $grupo }}" data-menu-parent="{{ $grupo }}">
                {{ $nombre }}
            </button>

            <div class="submenu">
                <button type="button" class="menu-opcion" data-panel="{{ $grupo }}">
                    Actuales
                </button>
                <button type="button" class="menu-opcion" data-panel="historial-{{ $grupo }}">
                    Historial
                </button>
            </div>
        @endforeach

        @if ($usuario->esAdmin() || $usuario->esGerente())
            <a href="{{ route('pedido.papelera.index') }}" class="menu-opcion">
                Papelera de pedidos
            </a>
        @endif

    @endif

    <div class="menu-titulo">OFICIOS</div>

    <button type="button" class="menu-opcion" data-panel="oficios-recibidos">
        Recibidos
    </button>

    @can('create', App\Models\Oficios\Oficios::class)
        <button type="button" class="menu-opcion" data-panel="oficios-enviados">
            Enviados
        </button>
    @endcan

    <button type="button" class="menu-opcion" data-panel="historial-oficios">
        Historial
    </button>

    @can('viewAny', App\Models\Oficios\Oficios::class)
        <a href="{{ route('oficios.index') }}" class="menu-opcion">
            Consultar oficios
        </a>
    @endcan

    @can('administrar-catalogos')

        <div class="menu-titulo">
            CATEGORÍAS
        </div>

        @foreach ([
            'articulo.index' => 'Artículos',
            'empresa.index' => 'Empresas',
            'lugar.index' => 'Lugares',
            'gerencia.index' => 'Gerencias',
            'ubicacion.index' => 'Ubicaciones',
            'proyecto.index' => 'Proyectos',
            'obra.index' => 'Obras',
            'inf_contrato.index' => 'Información de contratos',
            'inf_credito.index' => 'Información de créditos',
            'producto_servicio.index' => 'Productos y servicios',
        ] as $ruta => $nombre)
            <a
                href="{{ route($ruta) }}"
                class="menu-opcion"
            >
                {{ $nombre }}
            </a>
        @endforeach

    @endcan

    @can('administrar-usuarios')

        <div class="menu-titulo">
            ADMINISTRACIÓN DE USUARIOS
        </div>

        <a
            href="{{ route('admin.usuarios.index') }}"
            class="menu-opcion"
        >
            Consultar usuarios
        </a>

    @endcan

    @can('administrar-catalogos')

        <div class="menu-titulo">
            ADMINISTRACIÓN DE PROVEEDORES
        </div>

        <a
            href="{{ route('proveedor.index') }}"
            class="menu-opcion"
        >
            Consultar proveedores
        </a>

    @endcan

</aside>
