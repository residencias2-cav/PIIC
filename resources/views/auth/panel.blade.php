<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Pedidos | Grupo CAVI</title>
    <link
    rel="stylesheet"
    href="{{ asset('css/cavi.css') }}"
    >
    <link
        rel="stylesheet"
        href="{{ asset('css/panel.css') }}"
    >
</head>
<body>

<div class="cavi-page cavi-page-interna">
<x-cavi-background />
<div class="app">

    {{-- MENÚ LATERAL --}}
    <aside class="sidebar">

        <div class="marca">
            <strong>GRUPO CAVI</strong>
            <p>Sistema de Pedidos</p>
        </div>

        <button type="button" class="menu-opcion activo" data-panel="inicio">
            Inicio
        </button>

        <div class="menu-titulo">PEDIDOS</div>

        <button type="button" class="menu-opcion" data-panel="general" data-menu-parent="general">
            Pedido General
        </button>

        <div class="submenu">
            <button type="button" class="menu-opcion" data-panel="general">
                Actuales
            </button>
            <button type="button" class="menu-opcion" data-panel="historial-general">
                Historial
            </button>
        </div>

        <button type="button" class="menu-opcion" data-panel="alm" data-menu-parent="alm">
            Pedido ALM
        </button>

        <div class="submenu">
            <button type="button" class="menu-opcion" data-panel="alm">
                Actuales
            </button>
            <button type="button" class="menu-opcion" data-panel="historial-alm">
                Historial
            </button>
        </div>

        <button type="button" class="menu-opcion" data-panel="int" data-menu-parent="int">
            Pedido INT
        </button>

        <div class="submenu">
            <button type="button" class="menu-opcion" data-panel="int">
                Actuales
            </button>
            <button type="button" class="menu-opcion" data-panel="historial-int">
                Historial
            </button>
        </div>

        @if ($usuario->esAdmin() || $usuario->esGerente())
            <a href="{{ route('pedido.papelera.index') }}" class="menu-opcion">
                Papelera de pedidos
            </a>
        @endif

        <div class="menu-titulo">OFICIOS</div>

        <button type="button" class="menu-opcion" data-panel="oficios-recibidos">
            Recibidos
        </button>

        <button type="button" class="menu-opcion" data-panel="oficios-enviados">
            Enviados
        </button>

        <button type="button" class="menu-opcion" data-panel="historial-oficios">
            Historial
        </button>

        
    {{-- =====================================================
    CATÁLOGOS ADMINISTRATIVOS
    ===================================================== --}}

@can('administrar-catalogos')

    <div class="menu-titulo">
        CATEGORÍAS
    </div>

    <a
        href="{{ route('articulo.index') }}"
        class="menu-opcion"
    >
        Artículos
    </a>

    <a
        href="{{ route('empresa.index') }}"
        class="menu-opcion"
    >
        Empresas
    </a>

    <a
        href="{{ route('lugar.index') }}"
        class="menu-opcion"
    >
        Lugares
    </a>

    <a
        href="{{ route('gerencia.index') }}"
        class="menu-opcion"
    >
        Gerencias
    </a>

    <a
        href="{{ route('ubicacion.index') }}"
        class="menu-opcion"
    >
        Ubicaciones
    </a>

    <a
        href="{{ route('proyecto.index') }}"
        class="menu-opcion"
    >
        Proyectos
    </a>

    <a
        href="{{ route('obra.index') }}"
        class="menu-opcion"
    >
        Obras
    </a>

    <a
        href="{{ route('inf_contrato.index') }}"
        class="menu-opcion"
    >
        Información de contratos
    </a>

    <a
        href="{{ route('inf_credito.index') }}"
        class="menu-opcion"
    >
        Información de créditos
    </a>

    <a
        href="{{ route('producto_servicio.index') }}"
        class="menu-opcion"
    >
        Productos y servicios
    </a>

@endcan

{{-- =====================================================
    ADMINISTRACIÓN DE USUARIOS
    ===================================================== --}}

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

{{-- =====================================================
    ADMINISTRACIÓN DE PROVEEDORES
    ===================================================== --}}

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

    {{-- CONTENIDO PRINCIPAL --}}
    <main class="contenido">
        
        <header class="topbar">

            <div class="titulo-panel">
                <h1>Panel de trabajo</h1>
                <p>Consulta y administra la información del sistema.</p>
            </div>

            <div class="usuario">

                <div class="usuario-info">

                    <strong>
                        {{ $usuario->trabajador?->nombre ?? 'Usuario' }}
                        {{ $usuario->trabajador?->apellido_paterno ?? '' }}
                        {{ $usuario->trabajador?->apellido_materno ?? '' }}
                    </strong>

                    <small>
                        {{ $usuario->gerencia?->nombre ?? 'Sin gerencia' }}
                    </small>

                    <div class="usuario-seguridad">
                        <small>
                            Verificación en dos pasos:
                            <strong>
                                {{ $usuario->email_2fa_enabled ? 'Activada' : 'Desactivada' }}
                            </strong>
                        </small>
                    </div>

                </div>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="logout-btn">
                        Cerrar sesión
                    </button>
                </form>

            </div>

        </header>

        @if (session('success'))
            <div class="mensaje-exito" role="status">
                {{ session('success') }}
            </div>
        @endif
        @if (session('warning'))
            <div class="mensaje-error" role="alert">
                {{ session('warning') }}
            </div>
        @endif

        {{-- INICIO --}}
        <section id="inicio" class="inicio">

            {{-- =====================================================
            ACCESOS RÁPIDOS
            ===================================================== --}}

        @if(
            $puedeCrearPedidos ||
            $usuario->esGerenteCompras() ||
            ($usuario->esGerente() && $usuario->gerencia?->code === 'DLyA') ||
            $usuario->can('administrar-usuarios') ||
            $usuario->can('administrar-catalogos')
        )
            <section class="tarjeta actividad">
                <h2>
                    Accesos rápidos
                </h2>

                <div class="acciones-rapidas">

                    {{-- Primera columna: pedido y usuario --}}
                    <div class="columna-accesos-rapidos" style="display: flex; flex-direction: column; gap: 12px;">

                        @can('create', App\Models\Compras\Pedido::class)
                            <a
                                href="{{ route('pedido.create') }}"
                                class="acceso-rapido"
                            >
                                <span class="acceso-rapido-icono">+</span>
                                <span class="acceso-rapido-texto">
                                    <strong>Crear pedido</strong>
                                    <small>General, interno o almacén</small>
                                </span>
                            </a>
                        @endcan

                        @can('administrar-usuarios')
                            <a
                                href="{{ route('admin.usuarios.create') }}"
                                class="acceso-rapido"
                            >
                                <span class="acceso-rapido-icono">+</span>
                                <span class="acceso-rapido-texto">
                                    <strong>Crear usuario</strong>
                                    <small>Registrar un nuevo usuario</small>
                                </span>
                            </a>
                        @endcan

                    </div>

                    {{-- Segunda columna: oficio y proveedor --}}
                    <div class="columna-accesos-rapidos" style="display: flex; flex-direction: column; gap: 12px;">

                        @can('administrar-catalogos')
                            <a
                                href="{{ route('proveedor.create') }}"
                                class="acceso-rapido"
                            >
                                <span class="acceso-rapido-icono">+</span>
                                <span class="acceso-rapido-texto">
                                    <strong>Crear proveedor</strong>
                                    <small>Registrar un nuevo proveedor</small>
                                </span>
                            </a>
                        @endcan

                    </div>

                    @if($usuario->esGerenteCompras() || ($usuario->esGerente() && $usuario->gerencia?->code === 'DLyA'))
                        <a
                            href="{{ route('oficios.create') }}"
                            class="acceso-rapido"
                            style="grid-column: 1 / -1; width: 100%;"
                        >
                            <span class="acceso-rapido-icono">+</span>
                            <span class="acceso-rapido-texto">
                                <strong>Crear oficio</strong>
                                <small>Registrar un nuevo oficio</small>
                            </span>
                        </a>
                    @endif

                </div>
            </section>
        @endif

            {{-- RESUMEN --}}
            <div class="resumen">

                <article class="tarjeta roja">
                    <span class="etiqueta">Pedido General</span>
                    <div class="numero">{{ $pedidosGeneral }}</div>
                    <small>Pedidos registrados</small>
                </article>

                <article class="tarjeta roja">
                    <span class="etiqueta">Pedido ALM</span>
                    <div class="numero">{{ $pedidosAlm }}</div>
                    <small>Pedidos registrados</small>
                </article>

                <article class="tarjeta roja">
                    <span class="etiqueta">Pedido INT</span>
                    <div class="numero">{{ $pedidosInt }}</div>
                    <small>Pedidos registrados</small>
                </article>

                <article class="tarjeta roja">
                    <span class="etiqueta">Total de pedidos</span>
                    <div class="numero">{{ $totalPedidos }}</div>
                    <small>Pedidos visibles</small>
                </article>

            </div>

            {{-- ACTIVIDAD PENDIENTE --}}
            <section class="tarjeta actividad">

                <h2>Actividad pendiente</h2>

                @if($pedidosPendientesAccion->isEmpty() && $autorizaciones->isEmpty())
                    <div class="estado-vacio">
                        No tienes actividad pendiente.
                    </div>
                @else
                    @foreach($pedidosPendientesAccion as $pedido)
                        <div class="actividad-item">
                            <strong>{{ $pedido->tipoPedido?->nombre ?? 'Pedido' }}</strong>
                            <span>{{ $pedido->folio }}</span>
                            @php($estadoSolicitud = \App\Enums\EstadoSolicitudPedido::tryFrom((string) $pedido->getRawOriginal('estado_solicitud')))
                            <span class="estado estado-{{ $estadoSolicitud?->claseCss() ?? 'sin-estado' }}">
                                {{ $estadoSolicitud?->value ?? $pedido->getRawOriginal('estado_solicitud') ?? 'Sin estado' }}
                            </span>
                            <small>
                                Disponible desde
                                {{ ($pedido->updated_at ?? $pedido->created_at)?->format('d/m/Y H:i') ?? '—' }}
                            </small>
                            @include('Compras.Pedido.partials.acciones', [
                                'pedido' => $pedido,
                                'mostrarVer' => $usuario->esGerente(),
                            ])
                        </div>
                    @endforeach

                    @foreach($autorizaciones as $autorizacion)
                        <div class="actividad-item">
                            <strong>{{ $autorizacion->pedido?->tipoPedido?->nombre ?? 'Pedido' }}</strong>
                            <span>{{ $autorizacion->pedido?->folio ?? 'Sin folio' }}</span>
                            <span class="estado estado-pendiente">
                                Autorización pendiente
                            </span>
                            <small>
                                En espera desde
                                {{ $autorizacion->created_at?->format('d/m/Y H:i') ?? '—' }}
                            </small>
                            <a
                                href="{{ route('autorizacion.edit', $autorizacion) }}"
                                class="icono-accion"
                                title="Revisar pedido"
                                aria-label="Revisar pedido"
                            >
                                @include('Compras.Pedido.partials.icono', ['icono' => 'ver'])
                            </a>
                        </div>
                    @endforeach
                @endif

            </section>

        </section>

        {{-- PANELES DE PEDIDOS --}}
        <section class="paneles">

            {{-- PEDIDO GENERAL ACTUAL --}}
            <article class="panel" id="general">

                <header class="panel-header">
                    <h2>Pedido General</h2>
                    <p>Pedidos generales recientes; consulta aquí los últimos ocho registros.</p>
                </header>

                <div class="panel-body">

                    <div class="filtros">
                        <input type="search" placeholder="Buscar pedido..." data-busqueda="tabla-general">
                    </div>

                    <div class="tabla-responsive lista-pedidos-recientes">
                        <table id="tabla-general">

                            <thead>
                                <tr>
                                    <th>Folio</th>
                                    <th>Fecha</th>
                                    <th>Registrado</th>
                                    <th>Gerencia</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>

                            <tbody>

                                @forelse($pedidosActuales->where('tipo_pedido_id', 1)->take(8) as $pedido)

                                    <tr>
                                        <td>{{ $pedido->folio }}</td>
                                        <td>{{ $pedido->fecha?->format('d/m/Y') ?? 'Sin fecha' }}</td>
                                        <td>{{ $pedido->created_at?->format('d/m/Y H:i') ?? '—' }}</td>
                                        <td>{{ $pedido->gerencia?->nombre ?? 'Sin gerencia' }}</td>
                                        <td>
                                            @php($estadoSolicitud = \App\Enums\EstadoSolicitudPedido::tryFrom((string) $pedido->getRawOriginal('estado_solicitud')))
                                            <span class="estado estado-{{ $estadoSolicitud?->claseCss() ?? 'sin-estado' }}">
                                                {{ $estadoSolicitud?->value ?? $pedido->getRawOriginal('estado_solicitud') ?? 'Sin estado' }}
                                            </span>
                                        </td>
                                        <td>
                                            @include('Compras.Pedido.partials.acciones', ['pedido' => $pedido])
                                        </td>
                                    </tr>

                                @empty

                                    <tr>
                                        <td colspan="6" class="sin-registros">
                                            No hay pedidos generales actuales.
                                        </td>
                                    </tr>

                                @endforelse

                            </tbody>
                        </table>
                    </div>

                    @if ($puedeVerPedidos && in_array(1, $tiposPedidoVisibles, true))
                        <div class="panel-footer">
                            <a href="{{ route('pedido.index', ['tipo' => 1]) }}" class="btn btn-secundario">
                                Ver todos los pedidos generales
                            </a>
                        </div>
                    @endif

                </div>
            </article>

            {{-- HISTORIAL GENERAL --}}
            <article class="panel" id="historial-general">

                <header class="panel-header">
                    <h2>Historial de Pedido General</h2>
                    <p>Pedidos generales atendidos o rechazados.</p>
                </header>

                <div class="panel-body">

                    <div class="filtros">
                        <input type="search" placeholder="Buscar pedido..." data-busqueda="tabla-historial-general">
                    </div>

                    <div class="tabla-responsive lista-pedidos-recientes">
                        <table id="tabla-historial-general">

                            <thead>
                                <tr>
                                    <th>Folio</th>
                                    <th>Fecha</th>
                                    <th>Registrado</th>
                                    <th>Gerencia</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>

                            <tbody>

                                @forelse($pedidosHistorial->where('tipo_pedido_id', 1)->take(8) as $pedido)

                                    <tr>
                                        <td>{{ $pedido->folio }}</td>
                                        <td>{{ $pedido->fecha?->format('d/m/Y') ?? 'Sin fecha' }}</td>
                                        <td>{{ $pedido->created_at?->format('d/m/Y H:i') ?? '—' }}</td>
                                        <td>{{ $pedido->gerencia?->nombre ?? 'Sin gerencia' }}</td>
                                        <td>
                                            @php($estadoSolicitud = \App\Enums\EstadoSolicitudPedido::tryFrom((string) $pedido->getRawOriginal('estado_solicitud')))
                                            <span class="estado estado-{{ $estadoSolicitud?->claseCss() ?? 'sin-estado' }}">
                                                {{ $estadoSolicitud?->value ?? $pedido->getRawOriginal('estado_solicitud') ?? 'Sin estado' }}
                                            </span>
                                        </td>
                                        <td>
                                            @include('Compras.Pedido.partials.acciones', [
                                                'pedido' => $pedido,
                                                'mostrarReportes' => true,
                                            ])
                                        </td>
                                    </tr>

                                @empty

                                    <tr>
                                        <td colspan="6" class="sin-registros">
                                            No hay pedidos generales en el historial.
                                        </td>
                                    </tr>

                                @endforelse

                            </tbody>
                        </table>
                    </div>

                    @if ($puedeVerPedidos && in_array(1, $tiposPedidoVisibles, true))
                        <div class="panel-footer">
                            <a href="{{ route('pedido.index', ['tipo' => 1]) }}" class="btn btn-secundario">
                                Ver todos los pedidos generales
                            </a>
                        </div>
                    @endif

                </div>
            </article>

            {{-- PEDIDO ALM ACTUAL --}}
            <article class="panel" id="alm">

                <header class="panel-header">
                    <h2>Pedido ALM</h2>
                    <p>Pedidos de almacén recientes; consulta aquí los últimos ocho registros.</p>
                </header>

                <div class="panel-body">

                    <div class="filtros">
                        <input type="search" placeholder="Buscar pedido..." data-busqueda="tabla-alm">
                    </div>

                    <div class="tabla-responsive lista-pedidos-recientes">
                        <table id="tabla-alm">

                            <thead>
                                <tr>
                                    <th>Folio</th>
                                    <th>Fecha</th>
                                    <th>Registrado</th>
                                    <th>Gerencia</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>

                            <tbody>

                                @forelse($pedidosActuales->where('tipo_pedido_id', 3)->take(8) as $pedido)

                                    <tr>
                                        <td>{{ $pedido->folio }}</td>
                                        <td>{{ $pedido->fecha?->format('d/m/Y') ?? 'Sin fecha' }}</td>
                                        <td>{{ $pedido->created_at?->format('d/m/Y H:i') ?? '—' }}</td>
                                        <td>{{ $pedido->gerencia?->nombre ?? 'Sin gerencia' }}</td>
                                        <td>
                                            @php($estadoSolicitud = \App\Enums\EstadoSolicitudPedido::tryFrom((string) $pedido->getRawOriginal('estado_solicitud')))
                                            <span class="estado estado-{{ $estadoSolicitud?->claseCss() ?? 'sin-estado' }}">
                                                {{ $estadoSolicitud?->value ?? $pedido->getRawOriginal('estado_solicitud') ?? 'Sin estado' }}
                                            </span>
                                        </td>
                                        <td>
                                            @include('Compras.Pedido.partials.acciones', ['pedido' => $pedido])
                                        </td>
                                    </tr>

                                @empty

                                    <tr>
                                        <td colspan="6" class="sin-registros">
                                            No hay pedidos de almacén actuales.
                                        </td>
                                    </tr>

                                @endforelse

                            </tbody>
                        </table>
                    </div>

                    @if ($puedeVerPedidos && in_array(3, $tiposPedidoVisibles, true))
                        <div class="panel-footer">
                            <a href="{{ route('pedido.index', ['tipo' => 3]) }}" class="btn btn-secundario">
                                Ver todos los pedidos ALM
                            </a>
                        </div>
                    @endif

                </div>
            </article>

            {{-- HISTORIAL ALM --}}
            <article class="panel" id="historial-alm">

                <header class="panel-header">
                    <h2>Historial Pedido ALM</h2>
                    <p>Pedidos de almacén atendidos o rechazados.</p>
                </header>

                <div class="panel-body">

                    <div class="filtros">
                        <input type="search" placeholder="Buscar pedido..." data-busqueda="tabla-historial-alm">
                    </div>

                    <div class="tabla-responsive lista-pedidos-recientes">
                        <table id="tabla-historial-alm">

                            <thead>
                                <tr>
                                    <th>Folio</th>
                                    <th>Fecha</th>
                                    <th>Registrado</th>
                                    <th>Gerencia</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>

                            <tbody>

                                @forelse($pedidosHistorial->where('tipo_pedido_id', 3)->take(8) as $pedido)

                                    <tr>
                                        <td>{{ $pedido->folio }}</td>
                                        <td>{{ $pedido->fecha?->format('d/m/Y') ?? 'Sin fecha' }}</td>
                                        <td>{{ $pedido->created_at?->format('d/m/Y H:i') ?? '—' }}</td>
                                        <td>{{ $pedido->gerencia?->nombre ?? 'Sin gerencia' }}</td>
                                        <td>
                                            @php($estadoSolicitud = \App\Enums\EstadoSolicitudPedido::tryFrom((string) $pedido->getRawOriginal('estado_solicitud')))
                                            <span class="estado estado-{{ $estadoSolicitud?->claseCss() ?? 'sin-estado' }}">
                                                {{ $estadoSolicitud?->value ?? $pedido->getRawOriginal('estado_solicitud') ?? 'Sin estado' }}
                                            </span>
                                        </td>
                                        <td>
                                            @include('Compras.Pedido.partials.acciones', [
                                                'pedido' => $pedido,
                                                'mostrarReportes' => true,
                                            ])
                                        </td>
                                    </tr>

                                @empty

                                    <tr>
                                        <td colspan="6" class="sin-registros">
                                            No hay pedidos de almacén en el historial.
                                        </td>
                                    </tr>

                                @endforelse

                            </tbody>
                        </table>
                    </div>

                    @if ($puedeVerPedidos && in_array(3, $tiposPedidoVisibles, true))
                        <div class="panel-footer">
                            <a href="{{ route('pedido.index', ['tipo' => 3]) }}" class="btn btn-secundario">
                                Ver todos los pedidos ALM
                            </a>
                        </div>
                    @endif

                </div>
            </article>

            {{-- PEDIDO INT ACTUAL --}}
            <article class="panel" id="int">

                <header class="panel-header">
                    <h2>Pedido INT</h2>
                    <p>Pedidos internos recientes; consulta aquí los últimos ocho registros.</p>
                </header>

                <div class="panel-body">

                    <div class="filtros">
                        <input type="search" placeholder="Buscar pedido..." data-busqueda="tabla-int">
                    </div>

                    <div class="tabla-responsive lista-pedidos-recientes">
                        <table id="tabla-int">

                            <thead>
                                <tr>
                                    <th>Folio</th>
                                    <th>Fecha</th>
                                    <th>Registrado</th>
                                    <th>Gerencia</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>

                            <tbody>

                                @forelse($pedidosActuales->where('tipo_pedido_id', 2)->take(8) as $pedido)

                                    <tr>
                                        <td>{{ $pedido->folio }}</td>
                                        <td>{{ $pedido->fecha?->format('d/m/Y') ?? 'Sin fecha' }}</td>
                                        <td>{{ $pedido->created_at?->format('d/m/Y H:i') ?? '—' }}</td>
                                        <td>{{ $pedido->gerencia?->nombre ?? 'Sin gerencia' }}</td>
                                        <td>
                                            @php($estadoSolicitud = \App\Enums\EstadoSolicitudPedido::tryFrom((string) $pedido->getRawOriginal('estado_solicitud')))
                                            <span class="estado estado-{{ $estadoSolicitud?->claseCss() ?? 'sin-estado' }}">
                                                {{ $estadoSolicitud?->value ?? $pedido->getRawOriginal('estado_solicitud') ?? 'Sin estado' }}
                                            </span>
                                        </td>
                                        <td>
                                            @include('Compras.Pedido.partials.acciones', ['pedido' => $pedido])
                                        </td>
                                    </tr>

                                @empty

                                    <tr>
                                        <td colspan="6" class="sin-registros">
                                            No hay pedidos internos actuales.
                                        </td>
                                    </tr>

                                @endforelse

                            </tbody>
                        </table>
                    </div>

                    @if ($puedeVerPedidos && in_array(2, $tiposPedidoVisibles, true))
                        <div class="panel-footer">
                            <a href="{{ route('pedido.index', ['tipo' => 2]) }}" class="btn btn-secundario">
                                Ver todos los pedidos INT
                            </a>
                        </div>
                    @endif

                </div>
            </article>

            {{-- HISTORIAL INT --}}
            <article class="panel" id="historial-int">

                <header class="panel-header">
                    <h2>Historial Pedido INT</h2>
                    <p>Pedidos internos atendidos o rechazados.</p>
                </header>

                <div class="panel-body">

                    <div class="filtros">
                        <input type="search" placeholder="Buscar pedido..." data-busqueda="tabla-historial-int">
                    </div>

                    <div class="tabla-responsive lista-pedidos-recientes">
                        <table id="tabla-historial-int">

                            <thead>
                                <tr>
                                    <th>Folio</th>
                                    <th>Fecha</th>
                                    <th>Registrado</th>
                                    <th>Gerencia</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>

                            <tbody>

                                @forelse($pedidosHistorial->where('tipo_pedido_id', 2)->take(8) as $pedido)

                                    <tr>
                                        <td>{{ $pedido->folio }}</td>
                                        <td>{{ $pedido->fecha?->format('d/m/Y') ?? 'Sin fecha' }}</td>
                                        <td>{{ $pedido->created_at?->format('d/m/Y H:i') ?? '—' }}</td>
                                        <td>{{ $pedido->gerencia?->nombre ?? 'Sin gerencia' }}</td>
                                        <td>
                                            @php($estadoSolicitud = \App\Enums\EstadoSolicitudPedido::tryFrom((string) $pedido->getRawOriginal('estado_solicitud')))
                                            <span class="estado estado-{{ $estadoSolicitud?->claseCss() ?? 'sin-estado' }}">
                                                {{ $estadoSolicitud?->value ?? $pedido->getRawOriginal('estado_solicitud') ?? 'Sin estado' }}
                                            </span>
                                        </td>
                                        <td>
                                            @include('Compras.Pedido.partials.acciones', [
                                                'pedido' => $pedido,
                                                'mostrarReportes' => true,
                                            ])
                                        </td>
                                    </tr>

                                @empty

                                    <tr>
                                        <td colspan="6" class="sin-registros">
                                            No hay pedidos internos en el historial.
                                        </td>
                                    </tr>

                                @endforelse

                            </tbody>
                        </table>
                    </div>

                    @if ($puedeVerPedidos && in_array(2, $tiposPedidoVisibles, true))
                        <div class="panel-footer">
                            <a href="{{ route('pedido.index', ['tipo' => 2]) }}" class="btn btn-secundario">
                                Ver todos los pedidos INT
                            </a>
                        </div>
                    @endif

                </div>
            </article>

            {{-- OFICIOS RECIBIDOS --}}
            <article class="panel" id="oficios-recibidos">

                <header class="panel-header">
                    <h2>Oficios recibidos</h2>
                    <p>Consulta de oficios recibidos.</p>
                </header>

                <div class="panel-body">
                    <div class="estado-vacio">
                        La información de oficios se conectará con su módulo correspondiente.
                    </div>
                </div>

            </article>

            {{-- OFICIOS ENVIADOS --}}
            <article class="panel" id="oficios-enviados">

                <header class="panel-header">
                    <h2>Oficios enviados</h2>
                    <p>Consulta de oficios enviados.</p>
                </header>

                <div class="panel-body">
                    <div class="estado-vacio">
                        La información de oficios se conectará con su módulo correspondiente.
                    </div>
                </div>

            </article>

            {{-- HISTORIAL DE OFICIOS --}}
            <article class="panel" id="historial-oficios">

                <header class="panel-header">
                    <h2>Historial de Oficios</h2>
                    <p>Consulta de oficios registrados.</p>
                </header>

                <div class="panel-body">
                    <div class="estado-vacio">
                        El historial se conectará con el módulo de oficios.
                    </div>
                </div>

            </article>

        </section>

    </main>

</div>

{{-- FUNCIONAMIENTO DEL MENÚ Y BÚSQUEDAS --}}
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const botones = document.querySelectorAll('[data-panel]');
    const inicio = document.getElementById('inicio');
    const paneles = document.querySelectorAll('.panel');
    const contenido = document.querySelector('.contenido');

    function mostrarPanel(panelId) {

        contenido.scrollTop = 0;
        inicio.style.display = panelId === 'inicio' ? 'block' : 'none';

        paneles.forEach(function (panel) {
            panel.classList.toggle('visible', panel.id === panelId);
        });

        botones.forEach(function (boton) {
            const grupoActivo = panelId.startsWith('historial-')
                ? panelId.slice('historial-'.length)
                : ['general', 'alm', 'int'].includes(panelId)
                    ? panelId
                    : null;
            const panelSeleccionado = boton.dataset.panel === panelId;
            const grupoSeleccionado = boton.dataset.menuParent === grupoActivo;

            boton.classList.toggle('activo', panelSeleccionado || grupoSeleccionado);
        });

    }

    botones.forEach(function (boton) {

        boton.addEventListener('click', function (evento) {
            if (boton.hasAttribute('href')) {
                evento.preventDefault();
            }

            mostrarPanel(boton.dataset.panel);
        });

    });

    // Búsqueda dentro de las tablas
    document.querySelectorAll('[data-busqueda]').forEach(function (input) {

        input.addEventListener('input', function () {

            const tablaId = input.dataset.busqueda;
            const tabla = document.getElementById(tablaId);

            if (!tabla) {
                return;
            }

            const texto = input.value.toLowerCase().trim();

            tabla.querySelectorAll('tbody tr').forEach(function (fila) {

                fila.style.display = fila.textContent.toLowerCase().includes(texto)
                    ? ''
                    : 'none';

            });

        });

    });

    // Al entrar al panel se muestra Inicio
    mostrarPanel('inicio');

});
</script>

</body>
</html>