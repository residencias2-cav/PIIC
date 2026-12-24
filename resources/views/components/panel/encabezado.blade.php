{{--
    Barra superior del panel: título, datos del usuario y cierre de sesión.
    Uso: <x-panel.encabezado :usuario="$usuario" titulo="Panel de trabajo" descripcion="…" />
--}}
@props(['usuario', 'titulo', 'descripcion'])

<header class="topbar">

    <div class="titulo-panel">
        <h1>{{ $titulo }}</h1>
        <p>{{ $descripcion }}</p>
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
