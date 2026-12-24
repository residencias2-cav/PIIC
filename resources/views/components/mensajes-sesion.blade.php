{{--
    Mensajes de la sesión después de guardar: éxito (success) y aviso (warning).
    Uso: <x-mensajes-sesion />
--}}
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
