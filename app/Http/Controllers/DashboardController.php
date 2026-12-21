<?php

namespace App\Http\Controllers;

use App\Enums\RoleEnum;
use App\Models\User;
use App\Services\RolesPermisos\ResolverPermisosEfectivos;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        [$dashboardPartial, $rolLabel] = match (true) {
            $user->esSuperadmin() => [
                'dashboard.partials.administrativo',
                'Superadministrador',
            ],

            $user->esAdministrador() => [
                'dashboard.partials.administrativo',
                'Administrador',
            ],

            $user->esKinesiologo() => [
                'dashboard.partials.kinesiologo',
                'Kinesiólogo',
            ],

            $user->esPaciente() => [
                'dashboard.partials.paciente',
                'Paciente',
            ],

            default => $this->personalizado($user),
        };

        return view('dashboard', [
            'user' => $user,
            'dashboardPartial' => $dashboardPartial,
            'rolLabel' => $rolLabel,
        ]);
    }

    private function personalizado(User $user): array
    {
        $rol = app(ResolverPermisosEfectivos::class)->rol($user);
        abort_unless($rol && $rol->canonical_code === null && RoleEnum::tryFrom($rol->name) === null, 403);

        return ['dashboard.partials.personalizado', $rol->name];
    }
}
