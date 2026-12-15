<?php

namespace App\Policies\Oficios;

use App\Models\Oficios\Oficios;
use App\Models\Usuarios\Usuario;

class OficiosPolicy
{
    private function puedeGestionarOficios(Usuario $user): bool
    {
        return $user->esGerenteCompras()
            || (
                $user->esGerente()
                && strcasecmp(
                    trim((string) $user->gerencia?->code),
                    'DLyA'
                ) === 0
            );
    }

    public function viewAny(Usuario $user): bool
    {
        return $this->puedeGestionarOficios($user);
    }

    public function view(Usuario $user, Oficios $oficios): bool
    {
        return $this->puedeGestionarOficios($user);
    }

    public function create(Usuario $user): bool
    {
        return $this->puedeGestionarOficios($user);
    }

    public function update(Usuario $user, Oficios $oficios): bool
    {
        return $this->puedeGestionarOficios($user);
    }

    public function delete(Usuario $user, Oficios $oficios): bool
    {
        return $this->puedeGestionarOficios($user);
    }

    public function restore(Usuario $user, Oficios $oficios): bool
    {
        return $this->puedeGestionarOficios($user);
    }

    public function forceDelete(Usuario $user, Oficios $oficios): bool
    {
        return false;
    }

    public function restaurar(int $id)
{
    $oficio = Oficios::withTrashed()
        ->findOrFail($id);

    Gate::authorize('restore', $oficio);

    $oficio->restore();

    return redirect()
        ->route('oficios.index')
        ->with(
            'success',
            'Oficio restaurado correctamente.'
        );
}
}