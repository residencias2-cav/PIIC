<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <x-favicon />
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

@php
    // Tablas de pedidos del panel: una de actuales y una de historial por tipo.
    $tablasPedidos = [
        ['id' => 'general', 'tipo' => 1, 'titulo' => 'Pedido General', 'nombre' => 'pedidos generales', 'enlace' => 'pedidos generales',
            'actuales' => 'Pedidos generales con movimiento en los últimos 7 días (hasta ocho).',
            'historial' => 'Historial de Pedido General', 'descripcionHistorial' => 'Últimos pedidos generales que terminaron el proceso: atendidos o rechazados por Compras.'],
        ['id' => 'alm', 'tipo' => 3, 'titulo' => 'Pedido ALM', 'nombre' => 'pedidos de almacén', 'enlace' => 'pedidos ALM',
            'actuales' => 'Pedidos de almacén con movimiento en los últimos 7 días (hasta ocho).',
            'historial' => 'Historial Pedido ALM', 'descripcionHistorial' => 'Últimos pedidos de almacén que terminaron el proceso: atendidos o rechazados por Compras.'],
        ['id' => 'int', 'tipo' => 2, 'titulo' => 'Pedido INT', 'nombre' => 'pedidos internos', 'enlace' => 'pedidos INT',
            'actuales' => 'Pedidos internos con movimiento en los últimos 7 días (hasta ocho).',
            'historial' => 'Historial Pedido INT', 'descripcionHistorial' => 'Últimos pedidos internos que terminaron el proceso: atendidos o rechazados por Compras.'],
    ];

    $tablasPedidos = array_values(array_filter(
        $tablasPedidos,
        fn ($tabla) => in_array($tabla['tipo'], $tiposPedidoVisibles, true)
    ));

    $puedeCrearOficios = $usuario->can('create', App\Models\Oficios\Oficios::class);
    $enlaceOficios = $usuario->can('viewAny', App\Models\Oficios\Oficios::class)
        ? route('oficios.index')
        : null;
@endphp

<div class="cavi-page cavi-page-interna">
<x-cavi-background />
<div class="app">

    <x-panel.menu :usuario="$usuario" :tipos-pedido="$tiposPedidoVisibles" />

    {{-- CONTENIDO PRINCIPAL --}}
    <main class="contenido">

        <x-panel.encabezado
            :usuario="$usuario"
            titulo="Panel de trabajo"
            descripcion="Consulta y administra la información del sistema."
        />

        <x-mensajes-sesion />

        {{-- INICIO --}}
        <section id="inicio" class="inicio">

            @if(
                $puedeCrearPedidos ||
                $puedeCrearOficios ||
                $usuario->can('administrar-usuarios') ||
                $usuario->can('administrar-catalogos')
            )
                <section class="tarjeta actividad">
                    <h2>
                        Accesos rápidos
                    </h2>

                    <div class="acciones-rapidas">

                        @can('create', App\Models\Compras\Pedido::class)
                            <x-panel.acceso-rapido :href="route('pedido.create')" titulo="Crear pedido" texto="General, interno o almacén" />
                        @endcan

                        @can('administrar-usuarios')
                            <x-panel.acceso-rapido :href="route('admin.usuarios.create')" titulo="Crear usuario" texto="Registrar un nuevo usuario" />
                        @endcan

                        @can('administrar-catalogos')
                            <x-panel.acceso-rapido :href="route('proveedor.create')" titulo="Crear proveedor" texto="Registrar un nuevo proveedor" />
                        @endcan

                        @if($puedeCrearOficios)
                            <x-panel.acceso-rapido :href="route('oficios.create')" titulo="Crear oficio" texto="Registrar un nuevo oficio" />
                        @endif



                    </div>
                </section>
            @endif

            {{-- RESUMEN --}}
            @if ($puedeVerPedidos)
                <div class="resumen">

                    @foreach ([
                        ['Pedido General', $pedidosGeneral, 'Pedidos registrados'],
                        ['Pedido ALM', $pedidosAlm, 'Pedidos registrados'],
                        ['Pedido INT', $pedidosInt, 'Pedidos registrados'],
                        ['Total de pedidos', $totalPedidos, 'Pedidos visibles'],
                    ] as [$etiqueta, $numero, $detalle])
                        <article class="tarjeta roja">
                            <span class="etiqueta">{{ $etiqueta }}</span>
                            <div class="numero">{{ $numero }}</div>
                            <small>{{ $detalle }}</small>
                        </article>
                    @endforeach

                </div>
            @endif

            {{-- ACTIVIDAD PENDIENTE: una pestaña por origen si hay varios --}}
            <x-panel.actividad :grupos="$actividad" :usuario="$usuario" />

        </section>

        {{-- PANELES DE PEDIDOS --}}
        <section class="paneles">

            @foreach ($tablasPedidos as $tabla)
                @php
                    $enlaceTodos = route('pedido.index', ['tipo' => $tabla['tipo']]);
                @endphp

                <x-panel.tabla-pedidos
                    :id="$tabla['id']"
                    :titulo="$tabla['titulo']"
                    :descripcion="$tabla['actuales']"
                    :pedidos="$pedidosActuales->where('tipo_pedido_id', $tabla['tipo'])->take(8)"
                    :vacio="'No hay ' . $tabla['nombre'] . ' con movimiento reciente.'"
                    :enlace-todos="$enlaceTodos"
                    :texto-todos="'Ver todos los ' . $tabla['enlace']"
                    :grupo="$tabla['id']"
                />

                {{-- Se muestra junto con la tabla anterior (misma opción del menú). --}}
                <x-panel.tabla-pedidos
                    :id="'historial-' . $tabla['id']"
                    :titulo="$tabla['historial']"
                    :descripcion="$tabla['descripcionHistorial']"
                    :pedidos="$pedidosHistorial->where('tipo_pedido_id', $tabla['tipo'])->take(8)"
                    :vacio="'No hay ' . $tabla['nombre'] . ' en el historial.'"
                    :enlace-todos="$enlaceTodos"
                    :texto-todos="'Ver todos los ' . $tabla['enlace']"
                    :historial="true"
                    :grupo="$tabla['id']"
                />
            @endforeach

            {{-- OFICIOS --}}
            <x-panel.tabla-oficios
                id="oficios-recibidos"
                titulo="Oficios recibidos"
                descripcion="Oficios que te enviaron y siguen en espera; consulta aquí los últimos ocho."
                :oficios="$oficiosRecibidos"
                vacio="No tienes oficios recibidos en espera."
                :usuario="$usuario"
            />

            @if ($oficiosEnviados !== null)
                <x-panel.tabla-oficios
                    id="oficios-enviados"
                    titulo="Oficios enviados"
                    descripcion="Oficios que elaboraste con movimiento en los últimos 7 días."
                    :oficios="$oficiosEnviados"
                    vacio="No has enviado oficios."
                    :enlace-todos="$enlaceOficios"
                    texto-todos="Ver todos los oficios"
                />
            @endif

            <x-panel.tabla-oficios
                id="historial-oficios"
                titulo="Historial de Oficios"
                descripcion="Oficios que te enviaron y fueron atendidos o cancelados en los últimos 7 días."
                :oficios="$oficiosHistorial"
                vacio="No hay oficios recibidos en el historial."
                :usuario="$usuario"
            />

        </section>

    </main>

</div>
</div>

<script src="{{ asset('js/panel.js') }}" defer></script>

</body>
</html>
