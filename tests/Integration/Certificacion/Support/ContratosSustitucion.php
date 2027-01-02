<?php

namespace Tests\Integration\Certificacion\Support;

use App\Actions\RolesPermisos\CambiarRolUsuarioAction;
use App\Services\RolesPermisos\ResolverPermisosEfectivos;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

trait ContratosSustitucion
{
    /** MDB-07/historia; CA-GRP-05-01/07/08 y CA-GRP-06-01/03/04. */
    public function test_mdb07_historia_conservada(): void
    {
        $f = $this->historiaCert();
        $antes = $this->huellasHistoriaPropia();
        $usuario = $f['k']->user;
        $actor = $this->usuarioPropio('administrador');
        $rol = $this->rolPropio('Administrativo');
        $rol->givePermissionTo($this->permisoReal('catalogos.consultar'));
        $accion = app(CambiarRolUsuarioAction::class);
        $ctx = $this->revisionCert($actor, 'asignar', $usuario->id, ['rol_id' => $rol->id]);
        $resultado = $accion->ejecutar($actor, $usuario->id, $ctx, 'certificacion-individual');
        $this->assertTrue($resultado['modificado']);
        $this->assertSame([$rol->id], $usuario->fresh()->roles()->pluck('roles.id')->all());
        $this->assertSame($antes, $this->huellasHistoriaPropia());
        $this->actingAs($usuario)->get(route('historia-clinica.desde-turno', $f['t']->id))->assertForbidden();
        $this->actingAs($actor)->get(route('usuarios.permisos-efectivos', $usuario->id))
            ->assertOk()->assertHeader('Cache-Control', 'no-store, private')
            ->assertViewHas('rol', fn ($r) => $r->id === $rol->id)
            ->assertViewHas('permisos', fn ($p) => $p->pluck('nombre')->all() === ['catalogos.consultar']);
        $this->assertSame($resultado, $accion->ejecutar($actor, $usuario->id, $ctx, 'certificacion-individual'));
        $this->assertSame(1, DB::table('auditorias')->where('actor_user_id', $actor->id)->where('evento', 'rol_cambiado')->count());
        $ctx = $this->revisionCert($actor, 'asignar', $usuario->id, ['rol_id' => $this->rolCanonico('kinesiologo')->id]);
        $accion->ejecutar($actor, $usuario->id, $ctx, 'certificacion-individual');
        $this->assertSame(['kinesiologo'], $usuario->fresh()->roles()->pluck('name')->all());
        $this->assertFalse(app(ResolverPermisosEfectivos::class)->permite($usuario, 'catalogos.consultar'));
        $this->assertSame($antes, $this->huellasHistoriaPropia());
        $this->assertSame(2, DB::table('role_operation_receipts')->where('actor_user_id', $actor->id)->count());
    }

    /** MDB-07/fallo-auditoria; CA-GRP-05-08; T-05. Perfil nuevo, pivote y recibo revierten juntos. */
    public function test_mdb07_rollback_auditoria(): void
    {
        $f = $this->historiaCert();
        $antes = $this->huellasHistoriaPropia();
        $usuario = $f['k']->user;
        $actor = $this->usuarioPropio('superadmin');
        $this->assertFalse($usuario->paciente()->exists());
        $revision = DB::table('role_module_state')->where('id', 1)->value('revision');
        $ctx = $this->revisionCert($actor, 'asignar', $usuario->id, ['rol_id' => $this->rolCanonico('paciente')->id]);
        $fallo = $this->fallarSiguienteAuditoria();
        try {
            app(CambiarRolUsuarioAction::class)->ejecutar($actor, $usuario->id, $ctx, 'certificacion-individual');
            $this->fail('La auditoría obligatoria debe abortar toda la sustitución.');
        } catch (QueryException) {
            $this->assertTrue($fallo->alcanzada);
        }
        $this->assertSame(['kinesiologo'], $usuario->fresh()->roles()->pluck('name')->all());
        $this->assertFalse($usuario->paciente()->exists());
        $this->assertSame($antes, $this->huellasHistoriaPropia());
        $this->assertSame($revision, DB::table('role_module_state')->where('id', 1)->value('revision'));
        $this->assertSame(0, DB::table('role_operation_receipts')->where('actor_user_id', $actor->id)->count());
        $this->assertSame(0, DB::table('auditorias')->where('actor_user_id', $actor->id)->count());
    }
}
