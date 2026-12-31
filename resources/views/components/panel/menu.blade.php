{{--
    Menú lateral del panel de trabajo. Cada apartado es un desplegable
    (cerrado al entrar) para que todos se vean de un vistazo; al abrirlo
    aparecen sus opciones con una breve descripción. Cada opción aparece
    según los permisos del usuario.

    - Pedidos: una opción por tipo que muestra juntos los pedidos recientes
      y su historial. Para quien tiene consulta global (Director) la opción
      lleva directo al listado completo de ese tipo.

    Uso: <x-panel.menu :usuario="$usuario" :tipos-pedido="$tiposPedidoVisibles" />
--}}
@props(['usuario', 'tiposPedido' => []])

@php
    $gruposPedido = collect([
        1 => ['general', 'Pedido General', 'generales'],
        3 => ['alm', 'Pedido ALM', 'de almacén'],
        2 => ['int', 'Pedido INT', 'internos'],
    ])->only($tiposPedido);

    $consultaGlobal = $usuario->esConsultaGlobal();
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
        <x-panel.menu-grupo titulo="Pedidos">

            @foreach ($gruposPedido as $tipo => [$grupo, $nombre, $plural])
                @if ($consultaGlobal)
                    <x-panel.menu-opcion
                        :href="route('pedido.index', ['tipo' => $tipo])"
                        :titulo="$nombre"
                        :descripcion="'Consulta global de todos los pedidos ' . $plural"
                    />
                @else
                    <x-panel.menu-opcion
                        :panel="$grupo"
                        :titulo="$nombre"
                        :descripcion="'Pedidos ' . $plural . ' recientes y su historial'"
                    />
                @endif
            @endforeach

            @if ($usuario->esAdmin() || $usuario->esGerente())
                <x-panel.menu-opcion
                    :href="route('pedido.papelera.index')"
                    titulo="Papelera de pedidos"
                    descripcion="Pedidos eliminados que se pueden restaurar"
                />
            @endif

        </x-panel.menu-grupo>
    @endif

    <x-panel.menu-grupo titulo="Oficios">

        <x-panel.menu-opcion
            panel="oficios-recibidos"
            titulo="Recibidos"
            descripcion="Oficios que te enviaron y siguen en espera"
        />

        @can('create', App\Models\Oficios\Oficios::class)
            <x-panel.menu-opcion
                panel="oficios-enviados"
                titulo="Enviados"
                descripcion="Oficios que elaboraste recientemente"
            />
        @endcan

        <x-panel.menu-opcion
            panel="historial-oficios"
            titulo="Historial"
            descripcion="Oficios recibidos ya atendidos o cancelados"
        />

        @can('viewAny', App\Models\Oficios\Oficios::class)
            <x-panel.menu-opcion
                :href="route('oficios.index')"
                titulo="Consultar oficios"
                descripcion="Listado completo de oficios"
            />
        @endcan

    </x-panel.menu-grupo>

    @can('administrar-catalogos')
        <x-panel.menu-grupo titulo="Categorías">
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
                <x-panel.menu-opcion :href="route($ruta)" :titulo="$nombre" />
            @endforeach
        </x-panel.menu-grupo>
    @endcan

    @can('administrar-usuarios')
        <x-panel.menu-grupo titulo="Administración de usuarios">
            <x-panel.menu-opcion
                :href="route('admin.usuarios.index')"
                titulo="Consultar usuarios"
                descripcion="Cuentas de los trabajadores"
            />
            <x-panel.menu-opcion
                :href="route('admin.usuarios_proveedores.index')"
                titulo="Usuarios de proveedores"
                descripcion="Cuentas de acceso de los proveedores"
            />
        </x-panel.menu-grupo>
    @endcan

    @can('administrar-catalogos')
        <x-panel.menu-grupo titulo="Administración de proveedores">
            <x-panel.menu-opcion
                :href="route('proveedor.index')"
                titulo="Consultar proveedores"
                descripcion="Proveedores registrados por Compras"
            />
        </x-panel.menu-grupo>
    @endcan

</aside>
