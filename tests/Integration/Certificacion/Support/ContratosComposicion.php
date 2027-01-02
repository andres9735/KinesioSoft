<?php

namespace Tests\Integration\Certificacion\Support;

use App\Actions\RolesPermisos\ConfigurarPermisosRolAction;
use App\Services\RolesPermisos\ResolverPermisosEfectivos;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

trait ContratosComposicion
{
    /** MDB-06/adicionales; CA-GRP-04-04/07/08, T-05. Ambos actores, obligatorios y consumidor. */
    public function test_mdb06_adicionales_clinicos(): void
    {
        $rol = $this->prepararComposicionCompartida();
        $profesional = $this->profesionalCert()->user;
        $futuro = null;
        $obligatorios = ['historias-clinicas.abrir', 'historias-clinicas.consultar', 'historias-clinicas.revisar'];
        foreach (['administrador', 'superadmin'] as $perfil) {
            $actor = $this->usuarioPropio($perfil);
            foreach ([['catalogos.consultar'], ['catalogos.consultar', 'catalogos.gestionar'], []] as $adicionales) {
                $nombres = [...$obligatorios, ...$adicionales];
                $ids = array_map(fn ($n) => (int) $this->permisoReal($n)->id, $nombres);
                $ctx = $this->revisionCert($actor, 'permisos', $rol->id, ['permisos' => $ids]);
                $resultado = app(ConfigurarPermisosRolAction::class)->ejecutar($actor, $rol->id, $ctx, 'certificacion-individual');
                $this->assertTrue($resultado['modificado']);
                sort($nombres);
                $this->assertSame($nombres, app(ResolverPermisosEfectivos::class)->permisos($rol));
                if ($futuro === null) {
                    $futuro = $this->usuarioPropio('kinesiologo', 'Futuro');
                }
                foreach ([$profesional, $futuro] as $u) {
                    $this->assertSame($adicionales !== [], app(ResolverPermisosEfectivos::class)->permite($u, 'catalogos.consultar'));
                    $this->assertTrue(app(ResolverPermisosEfectivos::class)->permite($u, 'historias-clinicas.consultar'));
                }
                $this->actingAs($profesional)->get(route('catalogos.jurisdicciones.index'))->assertStatus($adicionales ? 200 : 403);
                $this->actingAs($actor);
                $evento = DB::table('auditorias')->where('actor_user_id', $actor->id)->where('evento', 'permisos_rol_modificados')->orderByDesc('id')->first();
                $this->assertNotNull($evento);
                $datos = json_decode($evento->valores_nuevos, true);
                $this->assertSame($nombres, $datos['permisos']);
                $this->assertContains($profesional->id, $datos['beneficiarios']);
                $this->assertSame(0, DB::table('model_has_permissions')->whereIn('model_id', [$profesional->id, $futuro->id])->count());
            }
        }
    }

    /** MDB-06/noop; mismo conjunto: comprobante con auditoria_id null, sin evento ficticio. */
    public function test_mdb06_noop(): void
    {
        $rol = $this->prepararComposicionCompartida();
        $actor = $this->usuarioPropio('administrador');
        $ids = $rol->permissions()->pluck('permissions.id')->map(fn ($i) => (int) $i)->all();
        $revision = DB::table('role_module_state')->where('id', 1)->value('revision');
        $ctx = $this->revisionCert($actor, 'permisos', $rol->id, ['permisos' => $ids]);
        $a = app(ConfigurarPermisosRolAction::class);
        $r = $a->ejecutar($actor, $rol->id, $ctx, 'certificacion-individual');
        $this->assertFalse($r['modificado']);
        $this->assertSame($r, $a->ejecutar($actor, $rol->id, $ctx, 'certificacion-individual'));
        $this->assertSame($revision, DB::table('role_module_state')->where('id', 1)->value('revision'));
        $recibos = DB::table('role_operation_receipts')->where('actor_user_id', $actor->id)->get();
        $this->assertCount(1, $recibos);
        $this->assertNull($recibos->sole()->auditoria_id);
        $this->assertSame(0, DB::table('auditorias')->where('actor_user_id', $actor->id)->count());
    }

    /** MDB-06/fallo-auditoria; el fallo obligatorio revierte pivotes, revisión y comprobante. */
    public function test_mdb06_rollback_auditoria(): void
    {
        $rol = $this->prepararComposicionCompartida();
        $actor = $this->usuarioPropio('superadmin');
        $antes = app(ResolverPermisosEfectivos::class)->permisos($rol);
        $ids = $rol->permissions()->pluck('permissions.id')->map(fn ($i) => (int) $i)->all();
        $ids[] = (int) $this->permisoReal('catalogos.consultar')->id;
        $revision = DB::table('role_module_state')->where('id', 1)->value('revision');
        $ctx = $this->revisionCert($actor, 'permisos', $rol->id, ['permisos' => $ids]);
        $fallo = $this->fallarSiguienteAuditoria();
        try {
            app(ConfigurarPermisosRolAction::class)->ejecutar($actor, $rol->id, $ctx, 'certificacion-individual');
            $this->fail('La auditoría obligatoria no debe omitirse.');
        } catch (QueryException) {
            $this->assertTrue($fallo->alcanzada);
        }
        $this->assertSame($antes, app(ResolverPermisosEfectivos::class)->permisos($rol));
        $this->assertSame($revision, DB::table('role_module_state')->where('id', 1)->value('revision'));
        $this->assertSame(0, DB::table('role_operation_receipts')->where('actor_user_id', $actor->id)->count());
        $this->assertSame(0, DB::table('auditorias')->where('actor_user_id', $actor->id)->count());
    }
}
