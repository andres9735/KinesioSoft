<?php

namespace Tests\Integration\Certificacion;

use App\Http\Middleware\EnsureUserProfileIsComplete;
use App\Models\User;
use App\Services\AuditoriaService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use RuntimeException;
use Tests\Integration\Certificacion\Support\MariaDbCertificacionTestCase;

final class ConsultarRolesMariaDbTest extends MariaDbCertificacionTestCase
{
    #[Group('grp01-piloto')]
    public function test_piloto_consulta_autorizada_del_listado(): void
    {
        $actor = $this->usuarioPropio('administrador');
        $rol = $this->rolPropio();
        $respuesta = $this->actingAs($actor)->get(route('roles.index', ['buscar' => $this->namespaceFixture]));

        $this->assertSame(200, $respuesta->status());
        $this->assertSame('roles.index', $respuesta->original->name());
        $this->assertSame([$rol->id], $respuesta->viewData('roles')->pluck('id')->all());
        $this->assertStringContainsString($rol->name, $respuesta->getContent());
        $this->assertDatabaseHas('model_has_roles', ['model_id' => $actor->id, 'role_id' => $actor->roles->sole()->id, 'model_type' => User::class], 'cert');
    }

    public function test_catalogo_autorizado_interseca_definiciones_y_conserva_incidencias(): void
    {
        $actor = $this->usuarioPropio('superadmin');
        $propio = $this->permisoPropio();
        foreach (['consultar', 'abrir', 'revisar'] as $operacion) {
            $this->permisoClinico($operacion);
        }
        $respuesta = $this->actingAs($actor)->get(route('permisos.index'));

        $this->assertSame(200, $respuesta->status());
        $this->assertSame('roles.permisos', $respuesta->original->name());
        $this->assertTrue($respuesta->viewData('incidencias')->contains('id', $propio->id));
        foreach (['consultar', 'abrir', 'revisar'] as $operacion) {
            $this->assertTrue($respuesta->viewData('permisos')->contains('nombre', 'historias-clinicas.'.$operacion));
        }
    }

    public function test_detalle_muestra_permisos_y_miembros_del_rol_propio(): void
    {
        $actor = $this->usuarioPropio('administrador');
        $rol = $this->rolPropio();
        $permiso = $this->permisoPropio();
        $beneficiario = $this->usuarioPropio('paciente', 'Beneficiario');
        $beneficiario->assignRole($rol);
        $rol->givePermissionTo($permiso);
        $respuesta = $this->actingAs($actor)->get(route('roles.show', $rol->id));

        $this->assertSame(200, $respuesta->status());
        $this->assertSame($rol->id, $respuesta->viewData('rol')['id']);
        $this->assertSame([$permiso->id], $respuesta->viewData('permisos')->pluck('id')->all());
        $this->assertSame([$beneficiario->id], $respuesta->viewData('miembros')->pluck('id')->all());
    }

    public static function actoresOrdinarios(): array
    {
        return [['paciente'], ['kinesiologo']];
    }

    #[DataProvider('actoresOrdinarios')]
    public function test_actor_ordinario_no_accede_a_los_tres_recorridos(string $rolActor): void
    {
        $this->withoutMiddleware(EnsureUserProfileIsComplete::class);
        $actor = $this->usuarioPropio($rolActor);
        $rol = $this->rolPropio();
        $this->actingAs($actor);
        foreach ([route('roles.index'), route('roles.show', $rol->id), route('permisos.index')] as $ruta) {
            $this->assertSame(403, $this->get($ruta)->status());
        }
    }

    public static function actoresAdministrativos(): array
    {
        return [['administrador'], ['superadmin']];
    }

    #[DataProvider('actoresAdministrativos')]
    public function test_visibilidad_de_beneficiarios_segun_el_actor(string $rolActor): void
    {
        $actor = $this->usuarioPropio($rolActor);
        $rol = $this->rolPropio('Compartido');
        $paciente = $this->usuarioPropio('paciente', 'Paciente');
        $profesional = $this->usuarioPropio('kinesiologo', 'Profesional');
        $profesional->forceFill(['activo' => false])->save();
        $administrador = $this->usuarioPropio('administrador', 'Privilegiado');
        $superadmin = $this->usuarioPropio('superadmin', 'PrivilegiadoMayor');
        $mixto = $this->usuarioPropio('paciente', 'Mixto');
        $mixto->assignRole($this->rolCanonico('superadmin'));
        foreach ([$paciente, $profesional, $administrador, $superadmin, $mixto] as $usuario) {
            $usuario->assignRole($rol);
        }
        $respuesta = $this->actingAs($actor)->get(route('roles.show', $rol->id));
        $this->assertSame(200, $respuesta->status());
        $esperados = $rolActor === 'superadmin'
            ? [$paciente->id, $profesional->id, $administrador->id, $superadmin->id, $mixto->id]
            : [$paciente->id, $profesional->id];
        $this->assertEqualsCanonicalizing($esperados, $respuesta->viewData('miembros')->pluck('id')->all());
        $listado = $this->get(route('roles.index', ['buscar' => $this->namespaceFixture]));
        $this->assertSame(200, $listado->status());
        $this->assertSame(count($esperados), $listado->viewData('roles')->firstWhere('id', $rol->id)['usuarios_visibles']);
    }

    public function test_asociaciones_spatie_son_integras_idempotentes_y_distinguen_directos(): void
    {
        $usuario = $this->usuarioPropio('paciente');
        $rol = $this->rolPropio();
        $permiso = $this->permisoPropio();
        $usuario->assignRole($rol);
        $usuario->assignRole($rol);
        $rol->givePermissionTo($permiso);
        $usuario->givePermissionTo($permiso);

        $this->assertDatabaseHas('model_has_roles', ['role_id' => $rol->id, 'model_id' => $usuario->id, 'model_type' => User::class], 'cert');
        $this->assertDatabaseHas('role_has_permissions', ['role_id' => $rol->id, 'permission_id' => $permiso->id], 'cert');
        $this->assertDatabaseHas('model_has_permissions', ['permission_id' => $permiso->id, 'model_id' => $usuario->id, 'model_type' => User::class], 'cert');
        $this->assertSame(1, DB::table('model_has_roles')->where('role_id', $rol->id)->where('model_id', $usuario->id)->count());
        $this->assertTrue($usuario->fresh()->hasPermissionTo($permiso, 'web'));
        $this->assertSame([$permiso->id], $rol->fresh()->permissions->pluck('id')->all());
        $auditoria = app(AuditoriaService::class)->registrar('prueba_grp01', 'Certificacion', $rol, [], ['fixture' => $this->namespaceFixture], $usuario);
        $this->registrarIdFixture('auditorias', $auditoria->id);
        $this->assertSame(DB::connection()->getPdo(), $auditoria->getConnection()->getPdo());
        $this->assertDatabaseHas('auditorias', ['id' => $auditoria->id, 'auditable_id' => $rol->id, 'actor_user_id' => $usuario->id], 'cert');
    }

    public function test_fallo_de_consulta_se_simula_sin_ddl(): void
    {
        $actor = $this->usuarioPropio('administrador');
        $this->rolPropio();
        $actor->load('roles');
        $armada = true;
        DB::connection()->beforeExecuting(function ($sql) use (&$armada): void {
            if ($armada && preg_match('/\A\s*select\s+count\(\*\).*?\bfrom\s+`roles`/i', $sql)) {
                $armada = false;
                throw new QueryException('cert', 'SELECT [fallo simulado]', [], new RuntimeException('Fallo sintético de consulta'));
            }
        });
        $respuesta = $this->actingAs($actor)->get(route('roles.index', ['buscar' => $this->namespaceFixture]));

        $this->assertFalse($armada, 'La consulta prevista debe atravesar la simulación.');
        $this->assertSame(503, $respuesta->status());
        $this->assertStringContainsString('No se pudo recuperar el listado.', $respuesta->getContent());
        $this->assertStringNotContainsString('SQLSTATE', $respuesta->getContent());
        $this->assertStringNotContainsString('fallo simulado', $respuesta->getContent());
    }
}
