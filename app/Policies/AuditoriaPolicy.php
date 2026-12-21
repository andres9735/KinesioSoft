<?php

namespace App\Policies;

use App\Models\Auditoria;
use App\Models\User;
use App\Services\RolesPermisos\AccesoConsultaRoles;

class AuditoriaPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->puedeConsultarAuditoria($user);
    }

    public function view(
        User $user,
        Auditoria $auditoria
    ): bool {
        return $this->puedeConsultarAuditoria($user);
    }

    public function export(User $user): bool
    {
        return $this->puedeConsultarAuditoria($user);
    }

    private function puedeConsultarAuditoria(
        User $user
    ): bool {
        return app(AccesoConsultaRoles::class)->actorVigente($user) !== null;
    }
}
