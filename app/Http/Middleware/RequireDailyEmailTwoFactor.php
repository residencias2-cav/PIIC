<?php

namespace App\Http\Middleware;

use App\Models\Usuarios\Usuario;
use App\Services\EmailTwoFactorPolicy;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RequireDailyEmailTwoFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard(config('fortify.guard', 'web'));
        $usuario = $guard->user();

        if (
            ! $guard->viaRemember()
            || ! $usuario instanceof Usuario
            || ! $usuario->email_2fa_enabled
            || ! app(EmailTwoFactorPolicy::class)
                ->requiresChallenge($usuario, $request)
        ) {
            return $next($request);
        }

        $guard->logout();
        $request->session()->invalidate();

        return redirect()
            ->route('login')
            ->withErrors([
                'usuario' => 'Tu sesión recordada venció para la verificación diaria. Inicia sesión nuevamente.',
            ]);
    }
}
