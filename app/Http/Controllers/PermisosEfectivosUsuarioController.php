<?php

namespace App\Http\Controllers;

use App\Http\Requests\GestionRolesRequest;
use App\Models\User;
use App\Services\RolesPermisos\AccesoConsultaRoles;
use App\Services\RolesPermisos\CatalogoPermisosFuncionales;
use App\Services\RolesPermisos\ResolverPermisosEfectivos;
use Illuminate\Support\Facades\DB;

final class PermisosEfectivosUsuarioController extends Controller
{
    public function __invoke(GestionRolesRequest $request, int $user)
    {
        $usuario = app(AccesoConsultaRoles::class)->limitarUsuarios(User::query()->useWritePdo(), $request->user())->findOrFail($user);
        $resolver = app(ResolverPermisosEfectivos::class);
        $rol = $resolver->rol($usuario);
        $catalogo = app(CatalogoPermisosFuncionales::class);
        $permisos = $rol ? collect($resolver->permisos($rol))->map(fn ($p) => [...$catalogo->definicion($p), 'compatible' => $catalogo->compatible($p, $rol)]) : collect();
        $directos = DB::table('model_has_permissions')->useWritePdo()->where('model_type', $usuario->getMorphClass())->where('model_id', $usuario->id)->exists();
        $herenciaActiva = $resolver->herenciaActivada();

        $condiciones = ['Cuenta '.($usuario->activo ? 'activa' : 'inactiva'), 'Correo '.($usuario->hasVerifiedEmail() ? 'verificado' : 'sin verificar')];
        if ($rol?->name === 'kinesiologo') {
            $completo = $usuario->tieneDatosPersonalesCompletos() && $usuario->tienePerfilProfesionalKinesiologiaCompleto();
            $condiciones[] = $completo ? 'Perfil profesional completo' : 'Perfil profesional incompleto';
            $condiciones[] = 'La habilitación y el acceso a un turno y paciente concretos no se evalúan en esta consulta.';
        } elseif ($rol?->name === 'paciente') {
            $condiciones[] = $usuario->tieneDatosPersonalesCompletos() ? 'Datos personales completos' : 'Datos personales incompletos';
            $condiciones[] = 'La completitud clínica del perfil no se evalúa en esta consulta.';
        } elseif ($rol) {
            $condiciones[] = 'Este rol no acredita un perfil clínico.';
        }

        return response()->view('usuarios.permisos-efectivos', compact('usuario', 'rol', 'permisos', 'directos', 'herenciaActiva', 'condiciones'))->header('Cache-Control', 'private, no-store');
    }
}
