<?php

namespace Tests\Integration\Certificacion;

use App\Http\Middleware\EnsureUserProfileIsComplete;
use App\Models\Role;
use App\Services\RolesPermisos\EstadoGestionRoles;
use App\Services\RolesPermisos\NormalizarDenominacionRol;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\Integration\Certificacion\Support\MariaDbCertificacionTestCase;

/** Implementada sin certificación física. Descubrimiento B-A; sólo selección individual y baseline B/C bajo autorización nueva. */
#[Group('grp02-preparado')]
final class CrearRolesMariaDbTest extends MariaDbCertificacionTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        app(EstadoGestionRoles::class)->exigir();
        app(EstadoGestionRoles::class)->verificarReservas();
    }

    private function contexto(string $nombre): string
    {
        $respuesta = $this->post(route('roles.review'), ['denominacion' => $nombre])->assertOk();
        $this->withCookie(config('session.cookie'), session()->getId());

        return $respuesta->viewData('contexto');
    }

    private function registrarCreacion(string $contexto): Role
    {
        $datos = json_decode(Crypt::decryptString($contexto), true);
        $recibo = DB::table('role_operation_receipts')->where('id', $datos['comprobante'])->first();
        $rol = Role::findOrFail(json_decode($recibo->result, true)['role_id']);
        foreach (['roles' => $rol->id, 'auditorias' => (int) $recibo->auditoria_id, 'role_operation_receipts' => $recibo->id,
            'role_name_reservations' => (int) DB::table('role_name_reservations')->where('role_id', $rol->id)->where('normalized_key', $datos['nombre']['clave'])->value('id')] as $tabla => $id) {
            $this->registrarIdFixture($tabla, $id);
        }

        return $rol;
    }

    public static function administrativos(): array
    {
        return [['administrador'], ['superadmin']];
    }

    #[DataProvider('administrativos')]
    public function test_creacion_identidad_reserva_comprobante_auditoria_y_repeticion(string $perfil): void
    {
        $actor = $this->usuarioPropio($perfil);
        $this->actingAs($actor);
        $ctx = $this->contexto($this->namespaceFixture.' Coordinación');
        $primera = $this->post(route('roles.store'), ['contexto' => $ctx])->assertRedirect()->assertSessionHas('success');
        $rol = $this->registrarCreacion($ctx);
        $this->assertNull($rol->canonical_code);
        $this->assertSame('web', $rol->guard_name);
        $this->assertCount(0, $rol->permissions);
        $this->assertCount(0, $rol->users);
        $this->assertSame(DB::connection()->getPdo(), $rol->getConnection()->getPdo());
        $this->post(route('roles.store'), ['contexto' => $ctx])->assertRedirect($primera->headers->get('Location'));
        $this->assertSame(1, DB::table('role_operation_receipts')->where('actor_user_id', $actor->id)->count());
        $this->get(route('roles.show', $rol->id))->assertOk()->assertSeeText($rol->name);
        $this->postJson(route('roles.review'), ['denominacion' => strtolower(str_replace('ó', 'o', $rol->name))])->assertUnprocessable();
    }

    public static function incompatibles(): array
    {
        return [['doble'], ['paciente'], ['kinesiologo']];
    }

    #[DataProvider('incompatibles')]
    public function test_actor_incompatible_y_revision_sin_escritura_funcional(string $perfil): void
    {
        $actor = $this->usuarioPropio('administrador');
        $this->actingAs($actor);
        $nombre = $this->namespaceFixture.' Cancelado';
        $this->contexto($nombre);
        $this->assertDatabaseMissing('roles', ['name' => $nombre], 'cert');
        $this->assertSame(0, DB::table('role_operation_receipts')->where('actor_user_id', $actor->id)->count());
        if ($perfil === 'doble') {
            $actor->assignRole($this->rolCanonico('superadmin'));
        } else {
            $actor->syncRoles([$perfil]);
        }
        $this->withoutMiddleware(EnsureUserProfileIsComplete::class);
        $this->get(route('roles.create'))->assertForbidden();
        $this->post(route('roles.review'), ['denominacion' => $nombre])->assertForbidden();
        $this->post(route('roles.store'), ['contexto' => 'no autorizado'])->assertForbidden();
    }

    public function test_contexto_obsoleto_historico_y_reserva_protegida(): void
    {
        $this->actingAs($this->usuarioPropio('administrador'));
        $obsoleto = $this->contexto($this->namespaceFixture.' Obsoleto');
        $ctx = $this->contexto($this->namespaceFixture.' Actual');
        $this->post(route('roles.store'), ['contexto' => $ctx])->assertRedirect();
        $rol = $this->registrarCreacion($ctx);
        $this->post(route('roles.store'), ['contexto' => $obsoleto])->assertConflict();
        $this->postJson(route('roles.store'), ['contexto' => 'alterado'])->assertUnprocessable();
        $anterior = $this->namespaceFixture.' Histórico';
        $normalizado = app(NormalizarDenominacionRol::class)->normalizar($anterior);
        DB::table('role_name_reservations')->insert(['role_id' => $rol->id, 'denomination' => $anterior,
            'normalized_key' => $normalizado['clave'], 'normalizer_version' => 1, 'registered_at' => now()]);
        $id = (int) DB::table('role_name_reservations')->where('normalized_key', $normalizado['clave'])->value('id');
        $this->registrarIdFixture('role_name_reservations', $id);
        $this->postJson(route('roles.review'), ['denominacion' => strtoupper(str_replace('ó', 'o', $anterior))])->assertUnprocessable();
        $this->postJson(route('roles.review'), ['denominacion' => 'SUPERADMIN'])->assertUnprocessable();
    }

    public function test_fallo_de_auditoria_revierte_creacion_reserva_revision_y_comprobante(): void
    {
        $actor = $this->usuarioPropio('superadmin');
        $this->actingAs($actor);
        $nombre = $this->namespaceFixture.' Fallo';
        $ctx = $this->contexto($nombre);
        $revision = DB::table('role_module_state')->where('id', 1)->value('revision');
        $fallar = true;
        DB::connection()->beforeExecuting(function ($sql) use (&$fallar): void {
            if ($fallar && str_starts_with($sql, 'insert into `auditorias`')) {
                $fallar = false;
                throw new QueryException('cert', 'INSERT [fallo sintético]', [], new \RuntimeException('auditoría obligatoria'));
            }
        });
        $this->post(route('roles.store'), ['contexto' => $ctx])->assertStatus(503);
        $this->assertFalse($fallar);
        $this->assertDatabaseMissing('roles', ['name' => $nombre], 'cert');
        $this->assertSame($revision, DB::table('role_module_state')->where('id', 1)->value('revision'));
        $this->assertSame(0, DB::table('role_operation_receipts')->where('actor_user_id', $actor->id)->count());
        $this->assertSame(0, DB::table('role_name_reservations')->where('denomination', $nombre)->count());
    }
}
