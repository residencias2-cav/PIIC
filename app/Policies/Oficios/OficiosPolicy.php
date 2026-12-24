<?php

namespace App\Policies\Oficios;

use App\Models\Catalogos\TipoOficio;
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

    /**
     * PDF del oficio para un destinatario: quienes gestionan oficios ven el
     * de cualquier destinatario; cualquier otro usuario, solo su propia copia
     * de un oficio que se le envió.
     */
    public function verPdf(Usuario $user, Oficios $oficios, Usuario $destinatario): bool
    {
        if (! $oficios->destinatarios()->whereKey($destinatario->getKey())->exists()) {
            return false;
        }

        return $this->puedeGestionarOficios($user)
            || (int) $user->getKey() === (int) $destinatario->getKey();
    }

    public function create(Usuario $user): bool
    {
        return $this->puedeGestionarOficios($user);
    }

    public function update(Usuario $user, Oficios $oficios): bool
    {
        return $this->puedeGestionarOficios($user)
            && $this->puedeUsarTipo($user, $oficios->tipoOficio);
    }

    public function delete(Usuario $user, Oficios $oficios): bool
    {
        return $this->puedeGestionarOficios($user)
            && $this->puedeUsarTipo($user, $oficios->tipoOficio);
    }

    /**
     * Tipos de oficio que el usuario puede elegir al crear o editar.
     * Los contratos (compraventa y REPSE) son exclusivos de Compras.
     * Uso: Gate::allows('usarTipo', [Oficios::class, $tipo]).
     */
    public function usarTipo(Usuario $user, ?TipoOficio $tipo): bool
    {
        return $this->puedeGestionarOficios($user)
            && $this->puedeUsarTipo($user, $tipo);
    }

    private function puedeUsarTipo(Usuario $user, ?TipoOficio $tipo): bool
    {
        return ! $tipo?->esContrato() || $user->esGerenteCompras();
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