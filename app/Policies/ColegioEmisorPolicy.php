<?php

namespace App\Policies;

use App\Models\ColegioEmisor;
use App\Models\User;
use App\Services\RolesPermisos\ResolverPermisosEfectivos;

class ColegioEmisorPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->puedeAdministrarCatalogos($user, false);
    }

    public function view(User $user, ColegioEmisor $colegio): bool
    {
        return $this->puedeAdministrarCatalogos($user, false);
    }

    public function create(User $user): bool
    {
        return $this->puedeAdministrarCatalogos($user);
    }

    public function update(User $user, ColegioEmisor $colegio): bool
    {
        return $this->puedeAdministrarCatalogos($user);
    }

    public function inactivar(User $user, ColegioEmisor $colegio): bool
    {
        return $this->puedeAdministrarCatalogos($user);
    }

    public function reactivar(User $user, ColegioEmisor $colegio): bool
    {
        return $this->puedeAdministrarCatalogos($user);
    }

    private function puedeAdministrarCatalogos(User $user, bool $escritura = true): bool
    {
        return app(ResolverPermisosEfectivos::class)->catalogos($user, $escritura, 'colegios');
    }
}
