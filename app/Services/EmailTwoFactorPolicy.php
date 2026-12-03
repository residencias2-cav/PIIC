<?php

namespace App\Services;

use App\Models\Usuarios\Usuario;
use Illuminate\Http\Request;

class EmailTwoFactorPolicy
{
    public const DEVICE_VERIFIED_COOKIE = 'email_2fa_device_verified';
    public const TIMEZONE = 'America/Mexico_City';

    /**
     * Determina si el usuario debe completar
     * el segundo factor para iniciar sesión.
     */
    public function requiresChallenge(
        Usuario $usuario,
        Request $request
    ): bool {
        if (! $usuario->email_2fa_enabled) {
            return false;
        }

        $verificacionDispositivo = $request->cookie(
            self::DEVICE_VERIFIED_COOKIE
        );
        $verificacionEsperada = $usuario->getKey().'|'
            .now(self::TIMEZONE)->toDateString();

        return ! is_string($verificacionDispositivo)
            || ! hash_equals(
                $verificacionEsperada,
                $verificacionDispositivo
            );
    }
}