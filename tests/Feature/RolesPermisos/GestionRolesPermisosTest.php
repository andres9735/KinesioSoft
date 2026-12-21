<?php

namespace Tests\Feature\RolesPermisos;

use App\Actions\RolesPermisos\CambiarRolUsuarioAction;
use App\Actions\RolesPermisos\ConfigurarPermisosRolAction;
use App\Actions\RolesPermisos\CrearRolPersonalizadoAction;
use App\Actions\RolesPermisos\DarBajaRolAction;
use App\Actions\RolesPermisos\RenombrarRolAction;
use App\Enums\RoleEnum;
use App\Models\HistoriaClinica;
use App\Models\Kinesiologa;
use App\Models\Role;
use App\Models\Turno;
use App\Models\User;
use App\Models\VersionDatosClinicosBase;
use App\Services\Auditorias\AuditoriaQueryService;
use App\Services\AuditoriaService;
use App\Services\RolesPermisos\ConciliarIdentidadRolesService;
use App\Services\RolesPermisos\ContextoCreacionRol;
use App\Services\RolesPermisos\ContextoGestionRoles;
use App\Services\RolesPermisos\NormalizarDenominacionRol;
use App\Services\RolesPermisos\ResolverPermisosEfectivos;
use App\Services\RolesPermisos\RevisarGestionRolesService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\CreaPerfilesUc07;
use Tests\TestCase;

class GestionRolesPermisosTest extends TestCase
{
    use CreaPerfilesUc07;
    use RefreshDatabase;

    private User $actor;

    private Role $personalizado;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Mail::fake();
        Queue::fake();
        if (DB::getDriverName() !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:' || \PDO::getAvailableDrivers() !== ['sqlite']) {
            throw new \LogicException('Las pruebas de roles requieren exclusivamente SQLite en memoria.');
        }
        $this->withoutVite();
        foreach (RoleEnum::cases() as $rol) {
            Role::create(['name' => $rol->value, 'guard_name' => 'web']);
        }
        $this->personalizado = Role::create(['name' => 'Recepción', 'guard_name' => 'web']);
        app(ConciliarIdentidadRolesService::class)->ejecutar([], true);
        $this->actor = User::factory()->create();
        $this->actor->assignRole('administrador');
        $this->actingAs($this->actor);
    }

    private function contexto(string $operacion, int $objetivo, array $propuesta = []): string
    {
        $revision = app(RevisarGestionRolesService::class)->preparar($this->actor, $operacion, $objetivo, $propuesta);

        return app(ContextoGestionRoles::class)->emitir($this->actor, 'prueba', $operacion, $objetivo,
            $revision['propuesta'], $revision['snapshot'], (int) DB::table('role_module_state')->value('revision'));
    }

    private function permiso(string $nombre): int
    {
        return (int) Permission::findOrCreate($nombre, 'web')->id;
    }

    private function cuenta(string|Role $rol): User
    {
        $usuario = User::factory()->create(['apellido' => 'Prueba']);
        $usuario->assignRole($rol);

        return $usuario;
    }

    public function test_renombrar_preserva_identidad_permisos_usuarios_y_reserva_ambos_nombres(): void
    {
        $usuario = $this->cuenta($this->personalizado);
        $this->personalizado->givePermissionTo('catalogos.consultar');
        $contexto = $this->contexto('renombrar', $this->personalizado->id, ['denominacion' => 'Coordinación']);
        $action = app(RenombrarRolAction::class);
        $resultado = $action->ejecutar($this->actor, $this->personalizado->id, $contexto, 'prueba');
        $this->assertSame($resultado, $action->ejecutar($this->actor, $this->personalizado->id, $contexto, 'prueba'));
        $this->assertSame('Coordinación', $this->personalizado->fresh()->name);
        $this->assertSame($this->personalizado->id, app(ResolverPermisosEfectivos::class)->rol($usuario)->id);
        $this->assertTrue(app(ResolverPermisosEfectivos::class)->permite($usuario, 'catalogos.consultar'));
        $this->assertDatabaseCount('role_operation_receipts', 1);
        $this->assertDatabaseCount('auditorias', 1);
        $this->assertDatabaseHas('role_name_reservations', ['role_id' => $this->personalizado->id, 'denomination' => 'Recepción']);
        $this->assertDatabaseHas('role_name_reservations', ['role_id' => $this->personalizado->id, 'denomination' => 'Coordinación']);
        $vuelta = $this->contexto('renombrar', $this->personalizado->id, ['denominacion' => 'Recepción']);
        $action->ejecutar($this->actor, $this->personalizado->id, $vuelta, 'prueba');
        $this->assertSame('Recepción', $this->personalizado->fresh()->name);
    }

    public function test_baja_logica_repetible_conserva_permisos_reservas_y_no_borra_identidad(): void
    {
        $this->personalizado->givePermissionTo('catalogos.consultar');
        $contexto = $this->contexto('baja', $this->personalizado->id);
        $action = app(DarBajaRolAction::class);
        $resultado = $action->ejecutar($this->actor, $this->personalizado->id, $contexto, 'prueba');
        $this->assertSame($resultado, $action->ejecutar($this->actor, $this->personalizado->id, $contexto, 'prueba'));
        $this->assertNull(Role::find($this->personalizado->id));
        $this->assertDatabaseHas('roles', ['id' => $this->personalizado->id, 'name' => 'Recepción']);
        $this->assertDatabaseHas('role_has_permissions', ['role_id' => $this->personalizado->id]);
        $this->assertDatabaseHas('role_name_reservations', ['role_id' => $this->personalizado->id]);
        $this->assertDatabaseCount('auditorias', 1);
    }

    public function test_asignacion_sobrevenida_incluso_inactiva_impide_baja(): void
    {
        $contexto = $this->contexto('baja', $this->personalizado->id);
        $this->cuenta($this->personalizado)->update(['activo' => false]);
        try {
            app(DarBajaRolAction::class)->ejecutar($this->actor, $this->personalizado->id, $contexto, 'prueba');
            $this->fail('Debió rechazar la baja.');
        } catch (HttpException $error) {
            $this->assertSame(409, $error->getStatusCode());
        }
        $this->assertNotNull($this->personalizado->fresh());
        $this->assertDatabaseHas('auditorias', ['evento' => 'gestion_roles_rechazada']);
        $this->assertDatabaseMissing('auditorias', ['evento' => 'rol_dado_baja']);
    }

    public function test_modal_de_baja_informa_y_bloquea_una_asignacion_sobrevenida(): void
    {
        $rol = $this->personalizado;
        $formulario = route('roles.baja.formulario', $rol);
        $this->get($formulario)->assertOk()->assertSee('bg-amber-50', false)
            ->assertSeeText('La baja requiere que el rol esté libre de asignaciones, incluidas las de cuentas inactivas.');
        $revision = $this->post(route('roles.baja.revisar', $rol))->assertOk()
            ->assertSee('data-revision-rol', false)->assertSeeTextInOrder(['Estado actual', 'Vigente', 'Si confirmás', 'Retirado'])
            ->assertSeeText('Su identificador, su historial y los nombres reservados para este rol.');
        $this->cuenta($rol)->update(['activo' => false]);

        $this->withCookie(config('session.cookie'), session()->getId());
        $this->delete(route('roles.baja.confirmar', $rol), ['contexto' => $revision->viewData('contexto')])
            ->assertConflict()->assertSeeText('Baja bloqueada')->assertSee('data-error-revision-rol', false)
            ->assertDontSee('name="contexto"', false);
        $this->get($formulario)->assertConflict()->assertSeeText('Gestión de Usuarios')->assertDontSee('revisar-rol', false);
        $this->assertDatabaseHas('roles', ['id' => $rol->id, 'deleted_at' => null]);
        $this->assertDatabaseMissing('auditorias', ['evento' => 'rol_dado_baja']);
    }

    public function test_modal_de_renombrado_preserva_borrador_y_distingue_confirmacion_sin_cambios(): void
    {
        $rol = $this->personalizado;
        $revisar = route('roles.renombrar.revisar', $rol);
        $this->post($revisar, ['denominacion' => 'Coordinación & apoyo'])->assertOk()
            ->assertSeeTextInOrder(['Nombre actual', 'Recepción', 'Nombre nuevo', 'Coordinación & apoyo'])
            ->assertSee('value="Coordinación &amp; apoyo"', false)->assertSeeText('El nombre anterior queda reservado para este mismo rol');
        $sinCambios = $this->post($revisar, ['denominacion' => $rol->name])->assertOk()
            ->assertSeeText('Confirmar sin cambios')->assertDontSeeText('El nombre anterior queda reservado para este mismo rol');

        $this->withCookie(config('session.cookie'), session()->getId());
        $this->put(route('roles.renombrar.confirmar', $rol), ['contexto' => $sinCambios->viewData('contexto')])
            ->assertRedirect(route('roles.index'))->assertSessionHas('info', 'No hay cambios efectivos.');
        $this->put(route('roles.renombrar.confirmar', $rol), ['contexto' => 'contexto alterado'])
            ->assertRedirect(route('roles.renombrar.formulario', $rol))->assertSessionHasErrors('contexto')
            ->assertSessionHas('error')->assertSessionMissing('_old_input.contexto');
        $this->assertDatabaseMissing('auditorias', ['evento' => 'rol_renombrado']);
        $this->assertDatabaseHas('role_operation_receipts', ['auditoria_id' => null]);
    }

    public static function canonicos(): array
    {
        return [['paciente'], ['kinesiologo'], ['administrador'], ['superadmin']];
    }

    #[DataProvider('canonicos')]
    public function test_canonicos_no_se_renombran_ni_se_dan_baja(string $nombre): void
    {
        $id = Role::findByName($nombre, 'web')->id;
        $this->get(route('roles.renombrar.formulario', $id))->assertForbidden();
        $this->get(route('roles.baja.formulario', $id))->assertForbidden();
        $this->assertDatabaseHas('roles', ['id' => $id, 'name' => $nombre, 'deleted_at' => null]);
    }

    public function test_noop_tiene_comprobante_sin_auditoria_ficticia(): void
    {
        $contexto = $this->contexto('renombrar', $this->personalizado->id, ['denominacion' => $this->personalizado->name]);
        $resultado = app(RenombrarRolAction::class)->ejecutar($this->actor, $this->personalizado->id, $contexto, 'prueba');
        $this->assertFalse($resultado['modificado']);
        $this->assertDatabaseCount('auditorias', 0);
        $this->assertDatabaseHas('role_operation_receipts', ['auditoria_id' => null]);
    }

    public function test_cambio_de_rol_atomico_preserva_originales_y_es_repetible(): void
    {
        $usuario = $this->cuenta('kinesiologo');
        $profesional = Kinesiologa::create(['user_id' => $usuario->id]);
        $this->personalizado->givePermissionTo('catalogos.consultar');
        $contexto = $this->contexto('asignar', $usuario->id, ['rol_id' => $this->personalizado->id]);
        $action = app(CambiarRolUsuarioAction::class);
        $resultado = $action->ejecutar($this->actor, $usuario->id, $contexto, 'prueba');
        $this->assertSame($resultado, $action->ejecutar($this->actor, $usuario->id, $contexto, 'prueba'));
        $this->assertCount(1, $usuario->fresh()->roles);
        $this->assertSame($this->personalizado->id, $usuario->fresh()->roles->sole()->id);
        $this->assertFalse($usuario->esKinesiologo());
        $this->assertDatabaseHas('kinesiologas', ['id' => $profesional->id, 'user_id' => $usuario->id]);
        $this->assertDatabaseCount('auditorias', 1);
    }

    public function test_datos_basicos_no_modifican_rol_y_entrada_antigua_no_evade_revision(): void
    {
        $usuario = $this->cuenta($this->personalizado);
        $datos = ['name' => 'Nombre actualizado', 'apellido' => $usuario->apellido, 'email' => $usuario->email];
        $this->put(route('usuarios.update', $usuario), $datos)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame($this->personalizado->id, $usuario->fresh()->roles->sole()->id);
        $this->putJson(route('usuarios.update', $usuario), [...$datos, 'rol' => 'paciente'])->assertUnprocessable();
        $this->assertSame($this->personalizado->id, $usuario->fresh()->roles->sole()->id);
    }

    public function test_herencia_revocada_con_sesion_y_relaciones_precargadas(): void
    {
        $usuario = $this->cuenta($this->personalizado);
        $this->personalizado->givePermissionTo('catalogos.consultar');
        $usuario->load('roles.permissions');
        $this->actingAs($usuario)->get(route('dashboard'))->assertOk()->assertSeeText('Recepción');
        $this->get(route('catalogos.diagnosticos.index'))->assertOk();
        $this->get(route('catalogos.diagnosticos.create'))->assertForbidden();
        $this->get(route('usuarios.index'))->assertForbidden();
        $this->get(route('roles.index'))->assertForbidden();
        $this->actingAs($this->actor);
        $contexto = $this->contexto('permisos', $this->personalizado->id, ['permisos' => []]);
        app(ConfigurarPermisosRolAction::class)->ejecutar($this->actor, $this->personalizado->id, $contexto, 'prueba');
        $this->actingAs($usuario)->get(route('catalogos.diagnosticos.index'))->assertForbidden();
        $this->get(route('dashboard'))->assertOk()->assertSeeText('Tu rol todavía no tiene funciones disponibles');
    }

    public function test_gestionar_catalogos_exige_consultar_y_habilita_operacion_real(): void
    {
        $gestionar = $this->permiso('catalogos.gestionar');
        try {
            $this->contexto('permisos', $this->personalizado->id, ['permisos' => [$gestionar]]);
            $this->fail('Falta la dependencia consultar.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('permisos', $error->errors());
        }
        $contexto = $this->contexto('permisos', $this->personalizado->id, ['permisos' => [$gestionar, $this->permiso('catalogos.consultar')]]);
        app(ConfigurarPermisosRolAction::class)->ejecutar($this->actor, $this->personalizado->id, $contexto, 'prueba');
        $usuario = $this->cuenta($this->personalizado);
        $this->actingAs($usuario)->get(route('catalogos.jurisdicciones.create'))->assertOk();
        $this->post(route('catalogos.jurisdicciones.store'), ['nombre' => 'Provincia de prueba'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('jurisdicciones', ['nombre' => 'Provincia de prueba']);
    }

    public function test_clinicos_no_delegables_y_obligatorios_no_revocables(): void
    {
        $clinicos = array_map(fn ($n) => $this->permiso('historias-clinicas.'.$n), ['consultar', 'abrir', 'revisar']);
        try {
            $this->contexto('permisos', $this->personalizado->id, ['permisos' => $clinicos]);
            $this->fail('No debe delegar acceso clínico.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('permisos', $error->errors());
        }
        $rol = Role::findByName('kinesiologo', 'web');
        $rol->syncPermissions($clinicos);
        $this->expectException(ValidationException::class);
        $this->contexto('permisos', $rol->id, ['permisos' => []]);
    }

    public function test_cuenta_con_varios_roles_no_obtiene_herencia_ni_se_normaliza(): void
    {
        $usuario = $this->cuenta($this->personalizado);
        $usuario->assignRole('administrador');
        $this->actingAs($usuario)->get(route('roles.index'))->assertForbidden();
        $this->get(route('dashboard'))->assertForbidden();
        $this->assertFalse(app(ResolverPermisosEfectivos::class)->permite($usuario, 'catalogos.consultar'));
        $this->assertCount(2, $usuario->fresh()->roles);
    }

    public function test_consulta_efectiva_respeta_ambito_y_no_escribe(): void
    {
        $usuario = $this->cuenta($this->personalizado);
        $this->personalizado->givePermissionTo('catalogos.consultar');
        $ajeno = $this->cuenta('superadmin');
        $this->get(route('usuarios.permisos-efectivos', $usuario))->assertOk()->assertSeeText('Consultar catálogos')->assertSeeText('Fuente: Recepción');
        $this->get(route('usuarios.permisos-efectivos', $this->actor))->assertOk();
        $this->get(route('usuarios.permisos-efectivos', $ajeno))->assertNotFound();
        $this->get(route('usuarios.index'))->assertOk()->assertDontSeeText($ajeno->email);
        $this->assertDatabaseCount('auditorias', 0);
    }

    public function test_recorrido_http_revision_y_confirmacion_no_acepta_mutacion_directa(): void
    {
        $respuesta = $this->post(route('roles.renombrar.revisar', $this->personalizado->id), ['denominacion' => 'Coordinación'])->assertOk();
        $this->assertDatabaseMissing('roles', ['name' => 'Coordinación']);
        $this->withCookie(config('session.cookie'), session()->getId());
        $this->putJson(route('roles.renombrar.confirmar', $this->personalizado->id), ['denominacion' => 'Sin revisión'])->assertUnprocessable();
        $this->put(route('roles.renombrar.confirmar', $this->personalizado->id), ['contexto' => $respuesta->viewData('contexto')])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('roles', ['id' => $this->personalizado->id, 'name' => 'Coordinación']);
    }

    public function test_contexto_no_se_transfiere_a_otra_sesion(): void
    {
        $contexto = $this->contexto('baja', $this->personalizado->id);
        $this->expectException(ValidationException::class);
        app(DarBajaRolAction::class)->ejecutar($this->actor, $this->personalizado->id, $contexto, 'otra-sesion');
    }

    public function test_fallo_de_auditoria_revierte_nombre_reserva_y_comprobante(): void
    {
        $contexto = $this->contexto('renombrar', $this->personalizado->id, ['denominacion' => 'Nuevo nombre']);
        DB::unprepared("CREATE TEMP TRIGGER fallo_auditoria_roles BEFORE INSERT ON auditorias BEGIN SELECT RAISE(ABORT, 'fallo_auditoria_simulado'); END");
        try {
            app(RenombrarRolAction::class)->ejecutar($this->actor, $this->personalizado->id, $contexto, 'prueba');
            $this->fail('Debió revertir.');
        } catch (QueryException $error) {
            $this->assertStringContainsString('fallo_auditoria_simulado', $error->getMessage());
        } finally {
            DB::unprepared('DROP TRIGGER fallo_auditoria_roles');
        }
        $this->assertSame('Recepción', $this->personalizado->fresh()->name);
        $this->assertDatabaseMissing('role_name_reservations', ['denomination' => 'Nuevo nombre']);
        $this->assertDatabaseCount('role_operation_receipts', 0);
    }

    public function test_revision_obsoleta_no_sobrescribe_cambios(): void
    {
        $contexto = $this->contexto('renombrar', $this->personalizado->id, ['denominacion' => 'Nombre revisado']);
        DB::table('role_module_state')->where('id', 1)->increment('revision');
        $this->expectException(HttpException::class);
        app(RenombrarRolAction::class)->ejecutar($this->actor, $this->personalizado->id, $contexto, 'prueba');
    }

    public function test_recorrido_http_permisos_impacto_y_asignacion_unica(): void
    {
        $usuario = $this->cuenta($this->personalizado);
        $this->get(route('roles.permisos.formulario', $this->personalizado->id))->assertOk()->assertSeeText('Consultar catálogos');
        $revision = $this->post(route('roles.permisos.revisar', $this->personalizado->id),
            ['permisos_presentes' => 1, 'permisos' => [$this->permiso('catalogos.consultar')]])->assertOk()->assertSeeText($usuario->name);
        $this->withCookie(config('session.cookie'), session()->getId());
        $this->put(route('roles.permisos.confirmar', $this->personalizado->id), ['contexto' => $revision->viewData('contexto')])->assertRedirect()->assertSessionHasNoErrors();
        $otro = $this->cuenta('kinesiologo');
        $revision = $this->post(route('usuarios.roles.revisar', $otro->id), ['rol_id' => $this->personalizado->id])->assertOk();
        $this->assertTrue($otro->fresh()->esKinesiologo());
        $this->withCookie(config('session.cookie'), session()->getId());
        $this->put(route('usuarios.roles.confirmar', $otro->id), ['contexto' => $revision->viewData('contexto')])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertCount(1, $otro->fresh()->roles);
        $this->actingAs($otro)->get(route('catalogos.index'))->assertOk();
    }

    public function test_alta_administrativa_admite_un_personalizado_como_unico_rol(): void
    {
        $this->get(route('usuarios.create'))->assertOk()->assertSeeText('Recepción');
        $this->post(route('usuarios.store'), ['name' => 'Nueva cuenta', 'apellido' => 'Prueba', 'email' => 'rol.unico@example.test',
            'password' => 'password123', 'password_confirmation' => 'password123', 'rol' => $this->personalizado->name])->assertRedirect()->assertSessionHasNoErrors();
        $usuario = User::where('email', 'rol.unico@example.test')->sole();
        $this->assertCount(1, $usuario->roles);
        $this->assertSame($this->personalizado->id, $usuario->roles->sole()->id);
        $this->assertNull($usuario->paciente);
        $this->assertNull($usuario->kinesiologa);
    }

    public function test_get_head_de_formularios_no_modifican_estado(): void
    {
        $revision = DB::table('role_module_state')->value('revision');
        foreach (['renombrar', 'baja', 'permisos'] as $operacion) {
            $this->get(route('roles.'.$operacion.'.formulario', $this->personalizado->id))->assertOk();
            $this->head(route('roles.'.$operacion.'.formulario', $this->personalizado->id))->assertOk();
        }
        $this->assertDatabaseCount('auditorias', 0);
        $this->assertDatabaseCount('role_operation_receipts', 0);
        $this->assertSame($revision, DB::table('role_module_state')->value('revision'));
    }

    public function test_rechaza_asignacion_multiple_y_autoasignacion(): void
    {
        $usuario = $this->cuenta('kinesiologo');
        $this->postJson(route('usuarios.roles.revisar', $usuario->id), ['rol_id' => [$this->personalizado->id, Role::findByName('paciente', 'web')->id]])->assertUnprocessable();
        $this->postJson(route('usuarios.roles.revisar', $this->actor->id), ['rol_id' => $this->personalizado->id])->assertForbidden();
        $this->assertCount(1, $usuario->fresh()->roles);
        $this->assertCount(1, $this->actor->fresh()->roles);
    }

    public function test_actor_revocado_no_recupera_un_comprobante_como_autorizacion(): void
    {
        $contexto = $this->contexto('renombrar', $this->personalizado->id, ['denominacion' => 'Nombre nuevo']);
        app(RenombrarRolAction::class)->ejecutar($this->actor, $this->personalizado->id, $contexto, 'prueba');
        $this->actor->load('roles.permissions');
        $this->actor->update(['activo' => false]);
        $this->expectException(AuthorizationException::class);
        app(RenombrarRolAction::class)->ejecutar($this->actor, $this->personalizado->id, $contexto, 'prueba');
    }

    public function test_vencimiento_exacto_no_confirma_una_operacion_nueva(): void
    {
        $contexto = $this->contexto('renombrar', $this->personalizado->id, ['denominacion' => 'Nombre nuevo']);
        $this->travel(15)->minutes();
        try {
            app(RenombrarRolAction::class)->ejecutar($this->actor, $this->personalizado->id, $contexto, 'prueba');
            $this->fail('No debe confirmar una revisión vencida.');
        } catch (HttpException $error) {
            $this->assertSame(409, $error->getStatusCode());
        }
        $this->assertSame('Recepción', $this->personalizado->fresh()->name);
        $this->assertDatabaseHas('auditorias', ['evento' => 'gestion_roles_rechazada']);
        $this->assertDatabaseMissing('auditorias', ['evento' => 'rol_renombrado']);
    }

    public function test_desconocidos_y_definiciones_incompatibles_no_se_delegan(): void
    {
        $permiso = $this->permiso('seguridad.inventada');
        $this->postJson(route('roles.permisos.revisar', $this->personalizado->id), ['permisos_presentes' => 1, 'permisos' => [$permiso]])->assertUnprocessable();
        $this->assertDatabaseCount('role_has_permissions', 0);
        $usuario = $this->cuenta('administrador');
        $usuario->assignRole($this->personalizado);
        $this->get(route('usuarios.edit', $usuario))->assertForbidden();
        $this->get(route('usuarios.permisos-efectivos', $usuario))->assertNotFound();
    }

    public function test_rollback_de_cambio_revierte_rol_y_perfil_creado(): void
    {
        $usuario = $this->cuenta($this->personalizado);
        $contexto = $this->contexto('asignar', $usuario->id, ['rol_id' => Role::findByName('paciente', 'web')->id]);
        DB::unprepared("CREATE TEMP TRIGGER fallo_cambio_rol BEFORE INSERT ON auditorias BEGIN SELECT RAISE(ABORT, 'fallo_cambio_rol'); END");
        try {
            app(CambiarRolUsuarioAction::class)->ejecutar($this->actor, $usuario->id, $contexto, 'prueba');
            $this->fail('Debió revertir el cambio.');
        } catch (QueryException $error) {
            $this->assertStringContainsString('fallo_cambio_rol', $error->getMessage());
        } finally {
            DB::unprepared('DROP TRIGGER fallo_cambio_rol');
        }
        $this->assertSame($this->personalizado->id, $usuario->fresh()->roles->sole()->id);
        $this->assertNull($usuario->fresh()->paciente);
        $this->assertDatabaseCount('role_operation_receipts', 0);
    }

    public static function catalogos(): array
    {
        return array_map(fn ($nombre) => [$nombre], ['jurisdicciones', 'titulos', 'colegios', 'especialidades', 'diagnosticos', 'pruebas', 'tecnicas', 'categorias', 'ejercicios', 'tipos-equipo']);
    }

    public function test_auditoria_no_revela_actores_objetivos_o_beneficiarios_privilegiados(): void
    {
        $privilegiado = $this->cuenta('superadmin');
        $auditoria = app(AuditoriaService::class);
        $auditoria->registrar('visible_prueba', 'Roles y permisos', $this->personalizado, actor: $this->actor);
        $auditoria->registrar('actor_restringido_prueba', 'Roles y permisos', $this->personalizado, actor: $privilegiado);
        $auditoria->registrar('objetivo_restringido_prueba', 'Roles y permisos', $privilegiado, actor: $this->actor);
        $auditoria->registrar('beneficiario_restringido_prueba', 'Roles y permisos', $this->personalizado,
            valoresNuevos: ['beneficiarios' => [(int) $privilegiado->id]], actor: $this->actor);
        $eventos = app(AuditoriaQueryService::class)->consultaFiltrada()->pluck('evento')->all();
        $this->assertSame(['visible_prueba'], $eventos);
        $this->get(route('auditorias.index'))->assertOk()->assertSeeText('Visible prueba')->assertDontSee('actor_restringido_prueba', false)
            ->assertDontSee('objetivo_restringido_prueba', false)->assertDontSee('beneficiario_restringido_prueba', false);
    }

    #[DataProvider('catalogos')]
    public function test_consulta_delegada_alcanza_catalogos_sin_habilitar_escrituras(string $catalogo): void
    {
        $this->personalizado->givePermissionTo('catalogos.consultar');
        $usuario = $this->cuenta($this->personalizado);
        $this->actingAs($usuario)->get(route('catalogos.'.$catalogo.'.index'))->assertOk()
            ->assertDontSee('href="'.route('catalogos.'.$catalogo.'.create').'"', false);
        $this->get(route('catalogos.'.$catalogo.'.create'))->assertForbidden();
        $this->postJson(route('catalogos.'.$catalogo.'.store'), [])->assertForbidden();
    }

    private function inventarioBl(array $excluir = []): array
    {
        $resultado = [];
        foreach (Schema::getTableListing() as $tabla) {
            $tabla = Str::afterLast($tabla, '.');
            if (! in_array($tabla, $excluir, true)) {
                $filas = DB::table($tabla)->get()->map(fn ($fila) => json_encode($fila, JSON_THROW_ON_ERROR))->sort()->values()->all();
                $resultado[$tabla] = hash('sha256', json_encode($filas, JSON_THROW_ON_ERROR));
            }
        }
        ksort($resultado);

        return $resultado;
    }

    public static function denominacionesBl(): array
    {
        return [[str_repeat('é', 100), true], [str_repeat('a', 101), false], ['', false], ["\u{00a0}\u{2003}", false], ["Apoyo\nEquipo", false], [str_repeat("e\u{0301}", 100), true]];
    }

    /** GRP-V11-03-01; CA-GRP-03-01/02: límite normalizado y rechazo sin escrituras. */
    #[DataProvider('denominacionesBl')]
    public function test_v11_03_01_limites_del_renombrado(string $nombre, bool $valido): void
    {
        $this->get(route('roles.renombrar.formulario', $this->personalizado))->assertOk()->assertSee('maxlength="100"', false);
        $antes = $this->inventarioBl();
        $respuesta = $this->postJson(route('roles.renombrar.revisar', $this->personalizado), ['denominacion' => $nombre]);
        if ($valido) {
            $respuesta->assertOk()->assertViewHas('revision', fn ($r) => mb_strlen($r['propuesta']['denominacion']) === 100);
        } else {
            $respuesta->assertUnprocessable()->assertJsonValidationErrors('denominacion');
        }
        $this->assertSame($antes, $this->inventarioBl());
    }

    /** GRP-V11-03-02; UX-04/05/06: errores enlazados y propuesta escapada. */
    public function test_v11_03_02_errores_accesibles_en_formularios(): void
    {
        $usuario = $this->cuenta($this->personalizado);
        $nombre = '<script>propuesta</script>'.str_repeat('a', 101);
        $casos = [
            [route('roles.renombrar.formulario', $this->personalizado), route('roles.renombrar.revisar', $this->personalizado), ['denominacion' => $nombre], 'denominacion', 'denominacion-error'],
            [route('roles.permisos.formulario', $this->personalizado), route('roles.permisos.revisar', $this->personalizado), ['permisos_presentes' => 1, 'permisos' => [$this->permiso('catalogos.gestionar')]], 'permisos', 'permisos-error'],
            [route('usuarios.roles.edit', $usuario), route('usuarios.roles.revisar', $usuario), ['rol_id' => 0], 'rol_id', 'rol-error'],
        ];
        foreach ($casos as [$formulario, $revision, $datos, $campo, $error]) {
            $respuesta = $this->from($formulario)->followingRedirects()->post($revision, $datos)->assertOk()->assertSee('href="#'.$campo.'"', false)->assertSee('aria-invalid="true"', false)->assertDontSee('<script>propuesta</script>', false);
            $dom = new \DOMDocument;
            @$dom->loadHTML('<?xml encoding="utf-8" ?>'.$respuesta->getContent());
            $xp = new \DOMXPath($dom);
            $this->assertSame(1, $xp->query('//*[@role="alert"][@tabindex="-1"][@autofocus]')->length);
            $this->assertSame(1, $xp->query('//*[@id="'.$campo.'"][@aria-describedby]')->length);
            $this->assertSame(1, $xp->query('//*[@id="'.$error.'"]')->length);
            if ($campo === 'denominacion') {
                $this->assertSame($nombre, $xp->query('//*[@id="denominacion"]')->item(0)->getAttribute('value'));
            }
            if ($campo === 'permisos') {
                $this->assertSame(1, $xp->query('//input[@name="permisos[]"][@value="'.$this->permiso('catalogos.gestionar').'"][@checked]')->length);
            }
        }
        $this->assertDatabaseCount('role_operation_receipts', 0);
    }

    public static function deltasBl(): array
    {
        return [['personalizado', [], ['catalogos.consultar']], ['personalizado', ['catalogos.consultar', 'catalogos.gestionar'], ['catalogos.consultar']], ['kinesiologo', ['catalogos.consultar'], ['catalogos.consultar', 'catalogos.gestionar']]];
    }

    /** GRP-V11-05-01; CA-GRP-04-06/DT-03.5: delta e impacto sin escribir durante revisión. */
    #[DataProvider('deltasBl')]
    public function test_v11_05_01_delta_de_configuracion_y_sustitucion(string $tipo, array $previos, array $nuevos): void
    {
        $rol = $tipo === 'personalizado' ? $this->personalizado : Role::findByName('kinesiologo', 'web');
        if ($tipo === 'kinesiologo') {
            $clinicos = ['historias-clinicas.abrir', 'historias-clinicas.consultar', 'historias-clinicas.revisar'];
            foreach ($clinicos as $permiso) {
                $this->permiso($permiso);
            }
            $previos = [...$previos, ...$clinicos];
            $nuevos = [...$nuevos, ...$clinicos];
        }
        $rol->syncPermissions($previos);
        $miembro = $this->cuenta($rol);
        $ids = array_map(fn ($n) => $this->permiso($n), $nuevos);
        $antes = $this->inventarioBl();
        $respuesta = $this->post(route('roles.permisos.revisar', $rol), ['permisos_presentes' => 1, 'permisos' => $ids])->assertOk()
            ->assertSee('data-revision-rol', false)->assertSeeText($miembro->name)->assertSeeText('futuras asignaciones')
            ->assertSeeText('Total de cuentas asignadas');
        sort($previos);
        sort($nuevos);
        $esperado = ['altas' => array_values(array_diff($nuevos, $previos)), 'bajas' => array_values(array_diff($previos, $nuevos)), 'permanencias' => array_values(array_intersect($previos, $nuevos))];
        $this->assertSame($esperado, $respuesta->viewData('revision')['diferencias']);
        foreach (array_keys($esperado) as $grupo) {
            $respuesta->assertSee('data-delta="'.$grupo.'"', false);
        }
        $this->assertSame($antes, $this->inventarioBl());
        $destino = Role::create(['name' => 'Destino compatible', 'guard_name' => 'web']);
        $destino->givePermissionTo('catalogos.consultar');
        $usuario = $this->cuenta($this->personalizado);
        $respuesta = $this->post(route('usuarios.roles.revisar', $usuario), ['rol_id' => $destino->id])->assertOk()
            ->assertSeeText('reemplaza al actual')->assertSeeTextInOrder(['Rol anterior', 'Recepción', 'Rol nuevo', 'Destino compatible'])
            ->assertSee('value="'.$destino->id.'" selected', false);
        $this->assertSame(['catalogos.consultar'], $respuesta->viewData('revision')['despues']['permisos']);
        $previosUsuario = app(ResolverPermisosEfectivos::class)->permisos($this->personalizado);
        $this->assertSame([
            'altas' => array_values(array_diff(['catalogos.consultar'], $previosUsuario)),
            'bajas' => array_values(array_diff($previosUsuario, ['catalogos.consultar'])),
            'permanencias' => array_values(array_intersect($previosUsuario, ['catalogos.consultar'])),
        ], $respuesta->viewData('revision')['diferencias']);
        $this->assertSame($this->personalizado->id, $usuario->fresh()->roles->sole()->id);
    }

    public static function destinosInvalidosBl(): array
    {
        return [['omitido'], ['cero'], ['inexistente'], ['baja'], ['api'], ['incompatible'], ['dependencia']];
    }

    /** GRP-V11-06-02; CA-GRP-05-02/06: destinos incompatibles excluidos y rechazados. */
    #[DataProvider('destinosInvalidosBl')]
    public function test_v11_06_02_destino_invalido_no_sustituye(string $tipo): void
    {
        $usuario = $this->cuenta('paciente');
        $datos = ['rol_id' => 999999];
        $esperado = 404;
        if (in_array($tipo, ['baja', 'api', 'incompatible', 'dependencia'], true)) {
            $destino = Role::create(['name' => 'Destino no disponible', 'guard_name' => $tipo === 'api' ? 'api' : 'web']);
            if ($tipo === 'baja') {
                DB::table('roles')->where('id', $destino->id)->update(['deleted_at' => now()]);
            }
            if ($tipo === 'incompatible') {
                $destino->givePermissionTo(Permission::findOrCreate('seguridad.inventada', 'web'));
            }
            if ($tipo === 'dependencia') {
                $destino->givePermissionTo('catalogos.gestionar');
            }
            $datos = ['rol_id' => $destino->id];
            if (in_array($tipo, ['incompatible', 'dependencia'], true)) {
                $esperado = 409;
            }
        } elseif ($tipo === 'omitido') {
            $datos = [];
            $esperado = 422;
        } elseif ($tipo === 'cero') {
            $datos = ['rol_id' => 0];
            $esperado = 422;
        }
        $antes = $this->inventarioBl();
        $formulario = $this->get(route('usuarios.roles.edit', $usuario))->assertOk()->assertSeeText('Canónico')->assertSeeText('Personalizado');
        if (isset($destino)) {
            $formulario->assertDontSee('value="'.$destino->id.'"', false);
        }
        $this->postJson(route('usuarios.roles.revisar', $usuario), $datos)->assertStatus($esperado);
        $this->assertSame($antes, $this->inventarioBl());
        $this->assertNull($usuario->fresh()->paciente);
    }

    public static function cardinalidadesBl(): array
    {
        return [[0], [2]];
    }

    /** GRP-V11-06-03; CA-GRP-05-01/02/06: incidencia del objetivo, sin reparación automática. */
    #[DataProvider('cardinalidadesBl')]
    public function test_v11_06_03_objetivo_sin_rol_unico_no_se_repara(int $cantidad): void
    {
        $usuario = $this->cuenta($this->personalizado);
        if ($cantidad === 0) {
            $usuario->roles()->detach();
        } else {
            $usuario->assignRole('paciente');
        }
        $antes = $this->inventarioBl();
        $this->get(route('usuarios.roles.edit', $usuario))->assertConflict();
        $this->postJson(route('usuarios.roles.revisar', $usuario), ['rol_id' => $this->personalizado->id])->assertConflict();
        $this->assertSame($antes, $this->inventarioBl());
        $this->assertCount($cantidad, $usuario->fresh()->roles);
    }

    public static function consultasBl(): array
    {
        return [['personalizado', true], ['kinesiologo', false], ['profesional_completo', true], ['paciente', false], ['propia', true], ['privilegiada', true]];
    }

    /** GRP-V11-07-01; CA-GRP-06-01/03/04/05: condiciones administrativas sin leer pacientes ni expedientes. */
    #[DataProvider('consultasBl')]
    public function test_v11_07_01_clasificacion_condiciones_y_ambito(string $tipo, bool $activa): void
    {
        if ($tipo === 'profesional_completo') {
            $usuario = $this->profesionalUc07()->user;
        } elseif ($tipo === 'propia') {
            $usuario = $this->actor;
        } elseif ($tipo === 'privilegiada') {
            $usuario = $this->cuenta('superadmin');
        } else {
            $usuario = $this->cuenta($tipo === 'personalizado' ? $this->personalizado : $tipo);
        }
        $usuario->forceFill(['activo' => $activa])->save();
        if (! $activa) {
            $usuario->forceFill(['email_verified_at' => null])->save();
        }
        $super = $tipo === 'privilegiada' ? $this->cuenta('superadmin') : null;
        $antes = $this->inventarioBl();
        $lecturas = [];
        DB::listen(function ($q) use (&$lecturas): void {
            if (preg_match('/\b(?:from|join)\s+["\x60]?(?:pacientes|historias_clinicas|declaraciones_salud_paciente)\b/i', $q->sql)) {
                $lecturas[] = $q->sql;
            }
        });
        $respuesta = $this->get(route('usuarios.permisos-efectivos', $usuario));
        if ($tipo === 'privilegiada') {
            $respuesta->assertNotFound()->assertDontSeeText($usuario->email);
            $this->actingAs($super)->get(route('usuarios.permisos-efectivos', $usuario))->assertOk()->assertSeeText('Canónico');
        } else {
            $respuesta->assertOk()->assertSeeText($tipo === 'personalizado' ? 'Personalizado' : 'Canónico')->assertSeeText('Condiciones conocidas');
            if ($tipo === 'kinesiologo') {
                $respuesta->assertSeeText('Perfil profesional incompleto')->assertSeeText('inactiva');
            }
            if ($tipo === 'profesional_completo') {
                $respuesta->assertSeeText('Perfil profesional completo');
            }
            if ($tipo === 'paciente') {
                $respuesta->assertSeeText('Datos personales incompletos');
            }
        }
        $this->assertSame([], $lecturas);
        $this->assertSame($antes, $this->inventarioBl());
        $this->assertDatabaseCount('auditorias', 0);
    }

    public static function incidenciasConsultaBl(): array
    {
        return [['cero'], ['multiple'], ['baja'], ['api'], ['valido']];
    }

    /** GRP-V11-07-02; CA-GRP-06-01/02: incidencia sin unión válida, fuentes sin duplicados. */
    #[DataProvider('incidenciasConsultaBl')]
    public function test_v11_07_02_cardinalidad_y_fuentes_de_consulta(string $caso): void
    {
        $actor = $this->cuenta('superadmin');
        $usuario = $this->cuenta($this->personalizado);
        $this->personalizado->syncPermissions(['catalogos.consultar', 'catalogos.gestionar']);
        if ($caso === 'cero') {
            $usuario->roles()->detach();
        }
        if ($caso === 'multiple') {
            $usuario->assignRole('paciente');
        }
        if ($caso === 'baja') {
            DB::table('roles')->where('id', $this->personalizado->id)->update(['deleted_at' => now()]);
        }
        if ($caso === 'api') {
            $usuario->roles()->detach();
            $api = Role::create(['name' => 'Externo', 'guard_name' => 'api']);
            DB::table('model_has_roles')->insert(['role_id' => $api->id, 'model_id' => $usuario->id, 'model_type' => User::class]);
        }
        $antes = $this->inventarioBl();
        $respuesta = $this->actingAs($actor)->get(route('usuarios.permisos-efectivos', $usuario))->assertOk();
        if ($caso === 'valido') {
            $this->assertCount(2, $respuesta->viewData('permisos'));
            $this->assertSame(2, substr_count($respuesta->getContent(), 'Fuente: Recepción.'));
        } else {
            $respuesta->assertSeeText('No se puede determinar una herencia válida')->assertDontSeeText('Fuente: Recepción');
            $this->assertCount(0, $respuesta->viewData('permisos'));
        }
        $this->assertSame($antes, $this->inventarioBl());
    }

    public static function fasesConsultaBl(): array
    {
        return [['identidades_preparadas'], ['herencia_pendiente_verificacion'], ['herencia_activa']];
    }

    /** GRP-V11-07-03; CA-GRP-06-01/06/AT-10: directos separados de herencia, sin escritura. */
    #[DataProvider('fasesConsultaBl')]
    public function test_v11_07_03_procedencia_directa_segun_fase(string $fase): void
    {
        $usuario = $this->cuenta('kinesiologo');
        $rol = Role::findByName('kinesiologo', 'web');
        $rol->givePermissionTo(Permission::findOrCreate('historias-clinicas.consultar', 'web'));
        $usuario->givePermissionTo(Permission::findOrCreate('historias-clinicas.abrir', 'web'));
        DB::table('role_module_state')->where('id', 1)->update(['phase' => $fase]);
        $antes = $this->inventarioBl();
        $respuesta = $this->get(route('usuarios.permisos-efectivos', $usuario))->assertOk();
        $this->assertSame(['historias-clinicas.consultar'], $respuesta->viewData('permisos')->pluck('nombre')->all());
        $respuesta->assertSeeText('Permisos heredados del rol')->assertSeeText('Condiciones de uso');
        if ($fase === 'identidades_preparadas') {
            $respuesta->assertSeeText('Concesiones directas provisionales')->assertDontSee('id="incidencias-titulo"', false);
        } else {
            $respuesta->assertSeeText('Incidencias')->assertSeeText('permisos directos residuales')->assertDontSee('id="provisionales-titulo"', false);
        }
        $respuesta->assertDontSeeText('Abrir historia clínica');
        $this->assertSame($antes, $this->inventarioBl());
    }

    /** GRP-V11-07-05; CA-GRP-06-06: error seguro, sin mostrar un resultado parcial como vigente. */
    public function test_v11_07_05_fallo_de_consulta_no_expone_estado_parcial(): void
    {
        $usuario = $this->cuenta($this->personalizado);
        $antes = $this->inventarioBl();
        $fallo = false;
        DB::connection()->beforeExecuting(function ($sql) use (&$fallo): void {
            if (! $fallo && str_contains($sql, 'from "model_has_permissions"')) {
                $fallo = true;
                throw new QueryException('sqlite', 'SELECT [sintético]', [], new \RuntimeException('indisponibilidad sintética'));
            }
        });
        $this->get(route('usuarios.permisos-efectivos', $usuario))->assertStatus(503)->assertSeeText('volver a intentarlo')->assertDontSeeText('SQLSTATE')->assertDontSeeText('Fuente: Recepción');
        $this->assertTrue($fallo);
        $this->assertSame($antes, $this->inventarioBl());
    }

    private function accionBl(string $operacion): object
    {
        return app(match ($operacion) {
            'renombrar' => RenombrarRolAction::class, 'baja' => DarBajaRolAction::class, 'permisos' => ConfigurarPermisosRolAction::class, 'asignar' => CambiarRolUsuarioAction::class
        });
    }

    private function rechazoBl(callable $operacion, int $codigo): void
    {
        try {
            $operacion();
            $this->fail('La operación debía ser rechazada.');
        } catch (ValidationException $error) {
            $this->assertSame(422, $codigo);
        } catch (AuthorizationException $error) {
            $this->assertSame(403, $codigo);
        } catch (HttpException $error) {
            $this->assertSame($codigo, $error->getStatusCode());
        }
    }

    public static function reservasBl(): array
    {
        return [['COORDINACION', false], [" coordinacio\u{0301}n ", false], ['Coordinación', true]];
    }

    /** GRP-V11-02-02; CA-GRP-03-02/06/07: reservas ajenas, incluso de baja, no apropiables. */
    #[DataProvider('reservasBl')]
    public function test_v11_02_02_renombrar_no_apropia_reservas_ajenas(string $nombre, bool $baja): void
    {
        $otro = Role::create(['name' => 'Identidad ajena', 'guard_name' => 'web']);
        app(ConciliarIdentidadRolesService::class)->ejecutar([$otro->id => ['Coordinación']], true);
        if ($baja) {
            DB::table('roles')->where('id', $otro->id)->update(['deleted_at' => now()]);
        }
        $antes = $this->inventarioBl();
        $this->postJson(route('roles.renombrar.revisar', $this->personalizado), ['denominacion' => $nombre])->assertUnprocessable()->assertJsonValidationErrors('denominacion');
        $this->assertSame($antes, $this->inventarioBl());
        $ctx = $this->contexto('renombrar', $this->personalizado->id, ['denominacion' => 'Reserva sobrevenida']);
        DB::table('role_name_reservations')->insert(['role_id' => $otro->id, 'denomination' => 'Reserva sobrevenida', 'normalized_key' => 'reserva sobrevenida', 'normalizer_version' => 1, 'registered_at' => now()]);
        $antes = $this->inventarioBl(['auditorias']);
        $this->rechazoBl(fn () => $this->accionBl('renombrar')->ejecutar($this->actor, $this->personalizado->id, $ctx, 'prueba'), 422);
        $this->assertSame($antes, $this->inventarioBl(['auditorias']));
    }

    public static function contextosBl(): array
    {
        $casos = [];
        foreach (['renombrar', 'baja', 'permisos', 'asignar'] as $op) {
            foreach (['actor', 'sesion', 'proposito', 'objetivo', 'alterado', 'extra', 'vencido'] as $tipo) {
                $casos[] = [$op, $tipo];
            }
        }

        return $casos;
    }

    /** GRP-V11-03-03; T-01/03/04: contexto ligado a actor, sesión, propósito, objetivo y plazo. */
    #[DataProvider('contextosBl')]
    public function test_v11_03_03_contextos_no_transferibles(string $op, string $tipo): void
    {
        $objetivo = $op === 'asignar' ? $this->cuenta('paciente')->id : $this->personalizado->id;
        $propuesta = match ($op) {
            'renombrar' => ['denominacion' => 'Nombre revisado'], 'permisos' => ['permisos' => [$this->permiso('catalogos.consultar')]], 'asignar' => ['rol_id' => $this->personalizado->id], default => []
        };
        $ctx = $this->contexto($op, $objetivo, $propuesta);
        $actor = $this->actor;
        $sesion = 'prueba';
        if ($tipo === 'actor') {
            $actor = $this->cuenta('superadmin');
        }
        if ($tipo === 'sesion') {
            $sesion = 'otra';
        }
        if ($tipo === 'alterado') {
            $ctx = 'contexto-no-autentico';
        }
        if (in_array($tipo, ['proposito', 'objetivo'], true)) {
            $datos = json_decode(Crypt::decryptString($ctx), true);
            $datos[$tipo] = $tipo === 'proposito' ? 'otro-proposito' : $objetivo + 1000;
            $ctx = Crypt::encryptString(json_encode($datos));
        }
        if ($tipo === 'vencido') {
            $this->travel(15)->minutes();
        }
        $antes = $this->inventarioBl(['auditorias']);
        if ($tipo === 'extra') {
            $this->get(route('roles.index'))->assertOk();
            $revision = app(RevisarGestionRolesService::class)->preparar($this->actor, $op, $objetivo, $propuesta);
            $ctx = app(ContextoGestionRoles::class)->emitir($this->actor, session()->getId(), $op, $objetivo, $revision['propuesta'], $revision['snapshot'], (int) DB::table('role_module_state')->value('revision'));
            $this->withCookie(config('session.cookie'), session()->getId());
            $ruta = $op === 'asignar' ? route('usuarios.roles.confirmar', $objetivo) : route('roles.'.$op.'.confirmar', $objetivo);
            $this->json($op === 'baja' ? 'DELETE' : 'PUT', $ruta, ['contexto' => $ctx, 'denominacion' => 'extra'])->assertUnprocessable()->assertJsonValidationErrors('contexto');
        } else {
            $this->rechazoBl(fn () => $this->accionBl($op)->ejecutar($actor, $objetivo, $ctx, $sesion), $tipo === 'vencido' ? 409 : 422);
        }
        $this->assertSame($antes, $this->inventarioBl(['auditorias']));
        $this->assertDatabaseCount('role_operation_receipts', 0);
    }

    public static function administrativosBl(): array
    {
        return [['administrador'], ['superadmin']];
    }

    /** GRP-V11-04-01; CA-GRP-04-02/03/04: ambos actores gestionan adicionales y preservan clínicos. */
    #[DataProvider('administrativosBl')]
    public function test_v11_04_01_adicionales_de_kinesiologo_para_ambos_actores(string $perfil): void
    {
        $this->actor->syncRoles([$perfil]);
        $clinicos = ['historias-clinicas.abrir', 'historias-clinicas.consultar', 'historias-clinicas.revisar'];
        foreach ($clinicos as $nombre) {
            $this->permiso($nombre);
        }
        $rol = Role::findByName('kinesiologo', 'web');
        $rol->syncPermissions($clinicos);
        $actual = $this->profesionalUc07()->user;
        $futuro = null;
        $dotacionAnterior = $clinicos;
        foreach ([['catalogos.consultar'], ['catalogos.consultar', 'catalogos.gestionar'], []] as $indice => $adicionales) {
            $nombres = [...$clinicos, ...$adicionales];
            $ids = array_map(fn ($n) => $this->permiso($n), $nombres);
            $ctx = $this->contexto('permisos', $rol->id, ['permisos' => $ids]);
            $this->accionBl('permisos')->ejecutar($this->actor, $rol->id, $ctx, 'prueba');
            sort($nombres);
            $this->assertSame($nombres, app(ResolverPermisosEfectivos::class)->permisos($rol));
            $evento = DB::table('auditorias')->where('evento', 'permisos_rol_modificados')->orderByDesc('id')->first();
            $datos = json_decode($evento->valores_nuevos, true);
            $this->assertSame($nombres, $datos['permisos']);
            $estadoAnterior = json_decode($evento->valores_anteriores, true);
            sort($dotacionAnterior);
            $this->assertSame($dotacionAnterior, $estadoAnterior['permisos']);
            $dotacionAnterior = $nombres;
            $esperados = [$actual->id];
            if ($futuro) {
                $esperados[] = $futuro->id;
            } sort($esperados);
            $beneficiarios = $datos['beneficiarios'];
            sort($beneficiarios);
            $this->assertSame($esperados, $beneficiarios);
            if ($indice === 0) {
                $futuro = $this->profesionalUc07()->user;
            }
            foreach ([$actual, $futuro] as $usuario) {
                $this->assertSame($adicionales !== [], app(ResolverPermisosEfectivos::class)->permite($usuario, 'catalogos.consultar'));
                $this->assertTrue(app(ResolverPermisosEfectivos::class)->permite($usuario, 'historias-clinicas.consultar'));
            }
            $this->actingAs($actual)->get(route('catalogos.jurisdicciones.index'))->assertStatus($adicionales ? 200 : 403);
            if ($indice === 1) {
                $this->get(route('catalogos.jurisdicciones.create'))->assertOk();
            }
            $this->actingAs($this->actor);
        }
        $this->assertDatabaseCount('auditorias', 3);
        $this->assertDatabaseCount('role_operation_receipts', 3);
        $this->assertDatabaseCount('model_has_permissions', 0);
    }

    /** GRP-V11-04-02; CA-GRP-04-03/07: formulario ordinario no completa AT-10. */
    public function test_v11_04_02_obligatorios_pendientes_no_se_completan(): void
    {
        $rol = Role::findByName('kinesiologo', 'web');
        $id = $this->permiso('catalogos.consultar');
        $antes = $this->inventarioBl();
        $this->get(route('roles.permisos.formulario', $rol))->assertOk()->assertSeeText('transición supervisada');
        $this->postJson(route('roles.permisos.revisar', $rol), ['permisos_presentes' => 1, 'permisos' => [$id]])->assertConflict();
        $this->assertSame($antes, $this->inventarioBl());
    }

    public static function noopsBl(): array
    {
        return [['permisos'], ['asignar']];
    }

    /** GRP-V11-05-02; CA-GRP-04-08 y DT-03.8: comprobante sin modificación ficticia. */
    #[DataProvider('noopsBl')]
    public function test_v11_05_02_noop_de_permisos_y_asignacion(string $op): void
    {
        $this->personalizado->givePermissionTo('catalogos.consultar');
        $objetivo = $op === 'asignar' ? $this->cuenta($this->personalizado)->id : $this->personalizado->id;
        $propuesta = $op === 'asignar' ? ['rol_id' => $this->personalizado->id] : ['permisos' => [$this->permiso('catalogos.consultar')]];
        $ctx = $this->contexto($op, $objetivo, $propuesta);
        $antes = $this->inventarioBl(['role_operation_receipts']);
        $resultado = $this->accionBl($op)->ejecutar($this->actor, $objetivo, $ctx, 'prueba');
        $this->assertFalse($resultado['modificado']);
        $this->assertSame($resultado, $this->accionBl($op)->ejecutar($this->actor, $objetivo, $ctx, 'prueba'));
        $this->assertSame($antes, $this->inventarioBl(['role_operation_receipts']));
        $this->assertDatabaseCount('role_operation_receipts', 1);
        $this->assertDatabaseHas('role_operation_receipts', ['auditoria_id' => null]);
        $this->assertDatabaseCount('auditorias', 0);
    }

    public static function conflictosBl(): array
    {
        return [['nombre'], ['permisos'], ['miembros'], ['rol_actual'], ['cuenta'], ['revision']];
    }

    /** GRP-V11-05-03; CA-GRP-03-06/04-07/05-06/08: snapshot obsoleto no pierde el cambio intervenido. */
    #[DataProvider('conflictosBl')]
    public function test_v11_05_03_conflicto_de_snapshot_preserva_estado_intervenido(string $caso): void
    {
        app(ConciliarIdentidadRolesService::class)->ejecutar([$this->personalizado->id => ['Nombre intervenido']], true);
        $usuario = $this->cuenta('paciente');
        $otro = $this->cuenta($this->personalizado);
        $op = match ($caso) {
            'rol_actual', 'cuenta' => 'asignar',
            'permisos', 'miembros' => 'permisos',
            default => 'renombrar',
        };
        $objetivo = $op === 'asignar' ? $usuario->id : $this->personalizado->id;
        $propuesta = match ($op) {
            'asignar' => ['rol_id' => $this->personalizado->id],
            'permisos' => ['permisos' => [$this->permiso('catalogos.consultar')]],
            default => ['denominacion' => 'Nombre propuesto'],
        };
        $ctx = $this->contexto($op, $objetivo, $propuesta);
        match ($caso) {
            'nombre' => DB::table('roles')->where('id', $objetivo)->update(['name' => 'Nombre intervenido']),
            'permisos' => $this->personalizado->givePermissionTo('catalogos.consultar'),
            'miembros' => $this->cuenta($this->personalizado),
            'rol_actual' => $usuario->syncRoles(['kinesiologo']),
            'cuenta' => $usuario->update(['activo' => false]),
            'revision' => DB::table('role_module_state')->where('id', 1)->increment('revision'),
        };
        $antes = $this->inventarioBl(['auditorias']);
        $this->rechazoBl(fn () => $this->accionBl($op)->ejecutar($this->actor, $objetivo, $ctx, 'prueba'), 409);
        $this->assertSame($antes, $this->inventarioBl(['auditorias']));
        $this->assertDatabaseCount('role_operation_receipts', 0);
        $this->assertDatabaseMissing('auditorias', ['evento' => match ($op) {
            'asignar' => 'rol_cambiado', 'permisos' => 'permisos_rol_modificados', default => 'rol_renombrado'
        }]);
    }

    public static function rollbacksBl(): array
    {
        return [['baja'], ['permisos']];
    }

    /** GRP-V11-05-04; CA-GRP-03-04/04-07 y T-05: rollback específico de baja y composición. */
    #[DataProvider('rollbacksBl')]
    public function test_v11_05_04_auditoria_fallida_revierte_baja_y_permisos(string $op): void
    {
        $ids = $op === 'permisos' ? [$this->permiso('catalogos.consultar')] : [];
        $ctx = $this->contexto($op, $this->personalizado->id, ['permisos' => $ids]);
        $antes = $this->inventarioBl();
        $fallo = false;
        DB::connection()->beforeExecuting(function ($sql) use (&$fallo): void {
            if (! $fallo && str_starts_with($sql, 'insert into "auditorias"')) {
                $fallo = true;
                throw new QueryException('sqlite', 'INSERT [sintético]', [], new \RuntimeException('auditoría sintética'));
            }
        });
        try {
            $this->accionBl($op)->ejecutar($this->actor, $this->personalizado->id, $ctx, 'prueba');
            $this->fail('Debía fallar auditoría');
        } catch (QueryException) {
            $this->assertTrue($fallo);
        }
        $this->assertSame($antes, $this->inventarioBl());
    }

    /** GRP-V11-05-05; CA-GRP-04-03/05 y T-03/04/08: protecciones para ambos actores, en todas las entradas. */
    #[DataProvider('administrativosBl')]
    public function test_v11_05_05_configuracion_protegida_y_propuesta_mixta(string $perfil): void
    {
        $this->actor->syncRoles([$perfil]);
        foreach (['administrador', 'superadmin', 'paciente'] as $nombre) {
            $rol = Role::findByName($nombre, 'web');
            $antes = $this->inventarioBl(['auditorias']);
            $this->get(route('roles.permisos.formulario', $rol))->assertForbidden();
            $this->postJson(route('roles.permisos.revisar', $rol), ['permisos_presentes' => 1, 'permisos' => []])->assertForbidden();
            $ctx = app(ContextoGestionRoles::class)->emitir($this->actor, 'prueba', 'permisos', $rol->id, ['permisos' => []], [], (int) DB::table('role_module_state')->value('revision'));
            $this->rechazoBl(fn () => $this->accionBl('permisos')->ejecutar($this->actor, $rol->id, $ctx, 'prueba'), 403);
            $this->assertSame($antes, $this->inventarioBl(['auditorias']));
        }
        $clinicos = array_map(fn ($n) => $this->permiso('historias-clinicas.'.$n), ['consultar', 'abrir', 'revisar']);
        $rol = Role::findByName('kinesiologo', 'web');
        $rol->syncPermissions($clinicos);
        $antes = $this->inventarioBl(['auditorias']);
        $this->postJson(route('roles.permisos.revisar', $this->personalizado), ['permisos_presentes' => 1, 'permisos' => $clinicos])->assertUnprocessable();
        $this->postJson(route('roles.permisos.revisar', $rol), ['permisos_presentes' => 1, 'permisos' => [$clinicos[0], $clinicos[1], $this->permiso('catalogos.consultar')]])->assertUnprocessable();
        $this->assertSame($antes, $this->inventarioBl(['auditorias']));
        $this->assertDatabaseCount('role_operation_receipts', 0);
    }

    public static function cancelacionesBl(): array
    {
        return [['renombrar'], ['baja'], ['permisos'], ['asignar']];
    }

    /** GRP-V11-05-06; alternativas de GRP-03/04/05: revisar y salir no modifica persistencia. */
    #[DataProvider('cancelacionesBl')]
    public function test_v11_05_06_cancelar_revision_conserva_todas_las_tablas(string $op): void
    {
        $usuario = $this->cuenta('paciente');
        $antes = $this->inventarioBl();
        $datos = match ($op) {
            'renombrar' => ['denominacion' => 'Propuesta sin confirmar'],'permisos' => ['permisos_presentes' => 1, 'permisos' => [$this->permiso('catalogos.consultar')]],'asignar' => ['rol_id' => $this->personalizado->id],default => []
        };
        $ruta = $op === 'asignar' ? route('usuarios.roles.revisar', $usuario) : route('roles.'.$op.'.revisar', $this->personalizado);
        $this->post($ruta, $datos)->assertOk();
        $this->get($op === 'asignar' ? route('usuarios.index') : route('roles.index'))->assertOk();
        $this->assertSame($antes, $this->inventarioBl());
    }

    private function historiaSinteticaBl(): array
    {
        $profesional = $this->profesionalUc07();
        $paciente = $this->pacienteUc07();
        $turno = Turno::factory()->for($profesional)->for($paciente)->create();
        $historia = HistoriaClinica::create(['paciente_id' => $paciente->id, 'nro_historia_clinica' => 'HC-SINTETICA-BL', 'activa' => true]);
        $version = VersionDatosClinicosBase::create(['historia_clinica_id' => $historia->id, 'kinesiologa_id' => $profesional->id, 'autor_user_id' => $profesional->user_id, 'especialidad_id' => $profesional->especialidades()->first()->id, 'turno_origen_id' => $turno->id, 'numero_version' => 1, 'clave_apertura' => (string) Str::uuid(), 'huella_solicitud' => str_repeat('a', 64), 'autor_nombre_snapshot' => 'Autor sintético', 'especialidad_nombre_snapshot' => 'Especialidad sintética', 'origen' => 'CARGA_PROFESIONAL_DIRECTA', 'procedencia_relevamiento' => 'REFERIDO_PACIENTE', 'relevamientos' => [], 'resultado_nucleo_familiar' => 'INFORMACION_NO_DISPONIBLE', 'altura_cm' => '170.25', 'created_at' => now()]);
        $version->items()->create(['tipo' => 'personales', 'descripcion' => 'Contenido sintético inmutable', 'procedencia' => 'REFERIDO_PACIENTE', 'estado_codificacion' => 'PENDIENTE_CODIFICACION']);
        $paciente->declaracionesSalud()->sole()->items()->create(['tipo' => 'ANTECEDENTE', 'descripcion' => 'Declaración sintética original']);
        foreach (['consultar', 'abrir', 'revisar'] as $n) {
            $this->permiso('historias-clinicas.'.$n);
        }
        Role::findByName('kinesiologo', 'web')->syncPermissions(['historias-clinicas.consultar', 'historias-clinicas.abrir', 'historias-clinicas.revisar']);

        return compact('profesional', 'paciente', 'turno', 'historia', 'version');
    }

    public static function historiasBl(): array
    {
        return [['profesional'], ['paciente']];
    }

    /** GRP-V11-06-01; CA-GRP-05-07/08/T-07: conservar historia, perfiles, matrículas, turnos y autorías al sustituir y volver. */
    #[DataProvider('historiasBl')]
    public function test_v11_06_01_sustitucion_conserva_historia_integral(string $tipo): void
    {
        $f = $this->historiaSinteticaBl();
        $usuario = $f[$tipo]->user;
        $rolAnterior = $usuario->roles->sole();
        $antes = $this->inventarioBl(['model_has_roles', 'role_module_state', 'role_operation_receipts', 'auditorias']);
        $ctx = $this->contexto('asignar', $usuario->id, ['rol_id' => $this->personalizado->id]);
        $this->accionBl('asignar')->ejecutar($this->actor, $usuario->id, $ctx, 'prueba');
        $this->assertSame($antes, $this->inventarioBl(['model_has_roles', 'role_module_state', 'role_operation_receipts', 'auditorias']));
        $this->assertCount(1, $usuario->fresh()->roles);
        $this->assertSame($this->personalizado->id, $usuario->fresh()->roles->sole()->id);
        $this->actingAs($usuario)->get(route('historia-clinica.desde-turno', $f['turno']))->assertForbidden();
        $this->actingAs($this->actor);
        $ctx = $this->contexto('asignar', $usuario->id, ['rol_id' => $rolAnterior->id]);
        $this->accionBl('asignar')->ejecutar($this->actor, $usuario->id, $ctx, 'prueba');
        $this->assertSame($antes, $this->inventarioBl(['model_has_roles', 'role_module_state', 'role_operation_receipts', 'auditorias']));
        $this->assertSame($rolAnterior->id, $usuario->fresh()->roles->sole()->id);
        $this->assertSame($f['profesional']->user_id, $f['version']->fresh()->autor_user_id);
        $this->assertDatabaseCount('versiones_datos_clinicos_base', 1);
        $this->assertDatabaseCount('historias_clinicas', 1);
        $this->assertDatabaseCount('auditorias', 2);
        $this->assertDatabaseCount('role_operation_receipts', 2);
    }

    /** GRP-V11-06-04; CA-GRP-05-03/04/05/08: rutas específicas protegen cuentas y asignaciones propias. */
    #[DataProvider('administrativosBl')]
    public function test_v11_06_04_protecciones_en_ruta_de_sustitucion(string $perfil): void
    {
        $this->actor->syncRoles([$perfil]);
        $ordinario = $this->cuenta('paciente');
        $privilegiado = $this->cuenta('superadmin');
        $admin = $this->cuenta('administrador');
        $antes = $this->inventarioBl(['auditorias']);
        $this->postJson(route('usuarios.roles.revisar', $this->actor), ['rol_id' => $this->personalizado->id])->assertForbidden();
        $this->postJson(route('usuarios.roles.revisar', $privilegiado), ['rol_id' => $this->personalizado->id])->assertStatus($perfil === 'administrador' ? 404 : 403)->assertDontSeeText($privilegiado->email);
        $this->postJson(route('usuarios.roles.revisar', $ordinario), ['rol_id' => Role::findByName('superadmin', 'web')->id])->assertForbidden();
        if ($perfil === 'administrador') {
            $this->postJson(route('usuarios.roles.revisar', $admin), ['rol_id' => $this->personalizado->id])->assertNotFound();
            $this->postJson(route('usuarios.roles.revisar', $ordinario), ['rol_id' => Role::findByName('administrador', 'web')->id])->assertForbidden();
        }
        $this->putJson(route('usuarios.update', $ordinario), ['name' => $ordinario->name, 'apellido' => $ordinario->apellido, 'email' => $ordinario->email, 'rol' => 'kinesiologo'])->assertUnprocessable();
        $this->assertSame($antes, $this->inventarioBl(['auditorias']));
        $respuesta = $this->post(route('usuarios.roles.revisar', $ordinario), ['rol_id' => $this->personalizado->id])->assertOk();
        $this->withCookie(config('session.cookie'), session()->getId());
        $this->put(route('usuarios.roles.confirmar', $ordinario), ['contexto' => $respuesta->viewData('contexto')])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame($this->personalizado->id, $ordinario->fresh()->roles->sole()->id);
        $this->assertDatabaseCount('role_operation_receipts', 1);
    }

    public static function destinosConsultaBl(): array
    {
        return [['consulta'], ['vacio']];
    }

    /** GRP-V11-07-04; CA-GRP-06-02/04/06: consulta vigente tras sustitución, sin acumulación ni escrituras. */
    #[DataProvider('destinosConsultaBl')]
    public function test_v11_07_04_consulta_tras_sustitucion_no_acumula(string $tipo): void
    {
        $f = $this->historiaSinteticaBl();
        $usuario = $f['profesional']->user;
        $rol = $usuario->roles->sole();
        $rol->givePermissionTo(['catalogos.consultar', 'catalogos.gestionar']);
        if ($tipo === 'consulta') {
            $this->personalizado->givePermissionTo('catalogos.consultar');
        }
        $usuario->load('roles.permissions');
        $ctx = $this->contexto('asignar', $usuario->id, ['rol_id' => $this->personalizado->id]);
        $this->accionBl('asignar')->ejecutar($this->actor, $usuario->id, $ctx, 'prueba');
        $antes = $this->inventarioBl();
        $respuesta = $this->get(route('usuarios.permisos-efectivos', $usuario))->assertOk()->assertDontSeeText('Gestionar catálogos')->assertDontSeeText('Fuente: kinesiologo');
        $this->assertSame($tipo === 'consulta' ? ['catalogos.consultar'] : [], $respuesta->viewData('permisos')->pluck('nombre')->all());
        $this->get(route('historia-clinica.desde-turno', $f['turno']))->assertForbidden();
        $this->actingAs($usuario)->get(route('historia-clinica.desde-turno', $f['turno']))->assertForbidden();
        $this->assertSame($antes, $this->inventarioBl());
    }

    /** GRP-V11-08-01; T-06/07/AT-09: fallo del callback posterior no revierte ni conserva permiso revocado. */
    #[DataProvider('noopsBl')]
    public function test_v11_08_01_invalidacion_fallida_no_rehabilita_permiso(string $op): void
    {
        $f = $this->historiaSinteticaBl();
        $usuario = $f['profesional']->user;
        $usuario->syncRoles([$this->personalizado]);
        $this->personalizado->syncPermissions(['catalogos.consultar', 'catalogos.gestionar']);
        $destino = Role::create(['name' => 'Sólo consulta', 'guard_name' => 'web']);
        $destino->givePermissionTo('catalogos.consultar');
        app(ConciliarIdentidadRolesService::class)->ejecutar([], true);
        $usuario->load('roles.permissions');
        $this->assertTrue($usuario->hasPermissionTo('catalogos.gestionar'));
        $this->actingAs($usuario)->get(route('catalogos.jurisdicciones.create'))->assertOk();
        $this->actingAs($this->actor);
        $objetivo = $op === 'asignar' ? $usuario->id : $this->personalizado->id;
        $propuesta = $op === 'asignar' ? ['rol_id' => $destino->id] : ['permisos' => [$this->permiso('catalogos.consultar')]];
        $ctx = $this->contexto($op, $objetivo, $propuesta);
        $historia = $this->inventarioBl(['roles', 'permissions', 'model_has_roles', 'role_has_permissions', 'role_module_state', 'role_operation_receipts', 'auditorias']);
        $real = app(PermissionRegistrar::class);
        $doble = new class(app('cache')) extends PermissionRegistrar
        {
            public bool $fallo = false;

            public function forgetCachedPermissions()
            {
                if (DB::table('role_operation_receipts')->count() === 1) {
                    $this->fallo = true;
                    throw new \RuntimeException('fallo sintético posterior');
                }

                return parent::forgetCachedPermissions();
            }
        };
        app()->instance(PermissionRegistrar::class, $doble);
        Log::spy();
        try {
            $resultado = $this->accionBl($op)->ejecutar($this->actor, $objetivo, $ctx, 'prueba');
            $this->assertTrue($resultado['modificado']);
            $this->assertTrue($doble->fallo);
            $this->assertSame($resultado, $this->accionBl($op)->ejecutar($this->actor, $objetivo, $ctx, 'prueba'));
            $this->actingAs($usuario)->get(route('catalogos.jurisdicciones.create'))->assertForbidden();
            $this->get(route('catalogos.jurisdicciones.index'))->assertOk();
            $this->assertAuthenticatedAs($usuario);
            Log::shouldHaveReceived('warning')->once()->with('No se pudo invalidar la caché de roles. La operación está confirmada; no repetir la modificación.');
        } finally {
            app()->instance(PermissionRegistrar::class, $real);
        }
        $this->assertDatabaseCount('role_operation_receipts', 1);
        $this->assertDatabaseCount('auditorias', 1);
        $this->assertSame($historia, $this->inventarioBl(['roles', 'permissions', 'model_has_roles', 'role_has_permissions', 'role_module_state', 'role_operation_receipts', 'auditorias']));
    }

    public static function revocacionesActorBl(): array
    {
        $casos = [];
        foreach (['crear', 'renombrar', 'baja', 'permisos', 'asignar'] as $op) {
            foreach (['membresia', 'actividad', 'verificacion'] as $motivo) {
                foreach ([false, true] as $replay) {
                    $casos[] = [$op, $motivo, $replay];
                }
            }
        }

        return $casos;
    }

    /** GRP-V11-08-02; CA-GRP-02-05/T-01/06: revisión o replay no preservan autoridad revocada. */
    #[DataProvider('revocacionesActorBl')]
    public function test_v11_08_02_revocacion_impide_confirmacion_y_replay(string $op, string $motivo, bool $replay): void
    {
        $objetivo = $op === 'asignar' ? $this->cuenta('paciente')->id : $this->personalizado->id;
        if ($op === 'crear') {
            $nombre = app(NormalizarDenominacionRol::class)->normalizar('Creación revisada');
            $ctx = app(ContextoCreacionRol::class)->emitir($this->actor, $nombre, (int) DB::table('role_module_state')->value('revision'), 'prueba');
            $ejecutar = fn () => app(CrearRolPersonalizadoAction::class)->ejecutar($this->actor, $ctx, 'prueba');
        } else {
            $propuesta = match ($op) {
                'renombrar' => ['denominacion' => 'Nombre confirmado'],'permisos' => ['permisos' => [$this->permiso('catalogos.consultar')]],'asignar' => ['rol_id' => $this->personalizado->id],default => []
            };
            $ctx = $this->contexto($op, $objetivo, $propuesta);
            $ejecutar = fn () => $this->accionBl($op)->ejecutar($this->actor, $objetivo, $ctx, 'prueba');
        }
        if ($replay) {
            $ejecutar();
        }
        $this->actor->load('roles.permissions');
        match ($motivo) {
            'membresia' => DB::table('model_has_roles')->where('model_id', $this->actor->id)->delete(),'actividad' => $this->actor->update(['activo' => false]),'verificacion' => $this->actor->forceFill(['email_verified_at' => null])->save()
        };
        $antes = $this->inventarioBl(['auditorias']);
        $this->rechazoBl($ejecutar, 403);
        $this->assertSame($antes, $this->inventarioBl(['auditorias']));
        $this->assertDatabaseCount('role_operation_receipts', $replay ? 1 : 0);
    }

    public static function rechazosAuditablesBl(): array
    {
        return [['propio', 'autoescalamiento', 403], ['canonico', 'alteracion_protegida', 403], ['delegacion', 'delegacion_reservada', 422], ['ambito', 'fuera_ambito', 404], ['creacion', 'alteracion_protegida', 422], ['actor', 'fuera_ambito', 403]];
    }

    /** GRP-V11-09-01; D-08.8/9/12: cuatro clases de rechazo diferenciadas desde su primera capa. */
    #[DataProvider('rechazosAuditablesBl')]
    public function test_v11_09_01_rechazo_identificable_tiene_evidencia_unica(string $caso, string $categoria, int $codigo): void
    {
        $privilegiado = $this->cuenta('superadmin');
        if ($caso === 'actor') {
            $this->actor->syncRoles([$this->personalizado]);
        }$clinico = $this->permiso('historias-clinicas.consultar');
        $antes = $this->inventarioBl(['auditorias']);
        $respuesta = match ($caso) {
            'propio' => $this->postJson(route('usuarios.roles.revisar', $this->actor), ['rol_id' => $this->personalizado->id]),'canonico' => $this->postJson(route('roles.renombrar.revisar', Role::findByName('paciente', 'web')), ['denominacion' => 'Cambio prohibido']),'delegacion' => $this->postJson(route('roles.permisos.revisar', $this->personalizado), ['permisos_presentes' => 1, 'permisos' => [$clinico]]),'ambito' => $this->postJson(route('usuarios.roles.revisar', $privilegiado), ['rol_id' => $this->personalizado->id]),'creacion' => $this->postJson(route('roles.review'), ['denominacion' => 'SUPERADMIN']),'actor' => $this->postJson(route('roles.renombrar.revisar', $this->personalizado), ['denominacion' => 'Intento fuera de ámbito'])
        };
        $respuesta->assertStatus($codigo);
        $this->assertSame($antes, $this->inventarioBl(['auditorias']));
        $this->assertDatabaseCount('auditorias', 1);
        $evento = DB::table('auditorias')->sole();
        $datos = json_decode($evento->valores_nuevos, true);
        $this->assertSame('gestion_roles_rechazada', $evento->evento);
        $this->assertSame($categoria, $datos['categoria']);
        $this->assertSame('rechazado', $datos['resultado']);
        $this->assertSame($this->actor->id, $evento->actor_user_id);
        $this->assertSame($caso === 'ambito' ? $privilegiado->id : $this->actor->id, $evento->auditable_id);
        if ($caso === 'ambito') {
            $this->assertFalse(app(AuditoriaQueryService::class)->consultaFiltrada()->whereKey($evento->id)->exists());
            $this->actingAs($privilegiado);
            $this->assertTrue(app(AuditoriaQueryService::class)->consultaFiltrada()->whereKey($evento->id)->exists());
        }
    }

    /** GRP-V11-09-02; D-08.13: fallo de evidencia no concede autoridad ni modifica dominio. */
    public function test_v11_09_02_fallo_al_auditar_rechazo_mantiene_denegacion(): void
    {
        $antes = $this->inventarioBl();
        $fallo = false;
        DB::connection()->beforeExecuting(function ($sql) use (&$fallo): void {
            if (! $fallo && str_starts_with($sql, 'insert into "auditorias"')) {
                $fallo = true;
                throw new QueryException('sqlite', 'INSERT [sintético]', [], new \RuntimeException('evidencia no disponible'));
            }
        });
        $this->postJson(route('usuarios.roles.revisar', $this->actor), ['rol_id' => $this->personalizado->id])->assertForbidden()->assertDontSeeText('SQLSTATE');
        $this->assertTrue($fallo);
        $this->assertSame($antes, $this->inventarioBl());
    }

    /** GRP-V11-09-03; D-08.7/9/12/DT-01: sanitización, deduplicación y separación de consultas/errores/no-op/conflictos. */
    public function test_v11_09_03_evidencia_minima_sin_auditoria_indiscriminada(): void
    {
        $rol = Role::findByName('paciente', 'web');
        $revision = $this->post(route('roles.renombrar.revisar', $this->personalizado), ['denominacion' => 'Cambio prohibido'])->assertOk();
        $datos = json_decode(Crypt::decryptString($revision->viewData('contexto')), true);
        $datos['objetivo'] = (int) $rol->id;
        $datos['propuesta']['token'] = 'MARCADOR_PRIVADO_BL';
        $datos['propuesta']['detalle_clinico'] = 'MARCADOR_CLINICO_BL';
        $ctx = Crypt::encryptString(json_encode($datos));
        $this->withCookie(config('session.cookie'), session()->getId());
        $this->withCredentials()->withHeader('User-Agent', 'MARCADOR_AGENTE_BL')->putJson(route('roles.renombrar.confirmar', $rol), ['contexto' => $ctx])->assertForbidden();
        $this->assertDatabaseCount('auditorias', 1);
        $datos = DB::table('auditorias')->sole();
        $serializado = json_encode($datos);
        foreach (['MARCADOR_PRIVADO_BL', 'MARCADOR_CLINICO_BL', 'MARCADOR_AGENTE_BL', $ctx] as $secreto) {
            $this->assertStringNotContainsString($secreto, $serializado);
        }
        $this->get(route('roles.index'))->assertOk();
        $this->postJson(route('roles.renombrar.revisar', $this->personalizado), ['denominacion' => ''])->assertUnprocessable();
        $this->assertDatabaseCount('auditorias', 1);
        $noop = $this->contexto('renombrar', $this->personalizado->id, ['denominacion' => $this->personalizado->name]);
        $this->accionBl('renombrar')->ejecutar($this->actor, $this->personalizado->id, $noop, 'prueba');
        $this->assertDatabaseCount('auditorias', 1);
        $conflicto = $this->contexto('renombrar', $this->personalizado->id, ['denominacion' => 'Propuesta vieja']);
        DB::table('role_module_state')->where('id', 1)->increment('revision');
        $this->rechazoBl(fn () => $this->accionBl('renombrar')->ejecutar($this->actor, $this->personalizado->id, $conflicto, 'prueba'), 409);
        $categorias = DB::table('auditorias')->get()->map(fn ($a) => json_decode($a->valores_nuevos, true)['categoria'] ?? null)->filter(fn ($c) => in_array($c, ['autoescalamiento', 'alteracion_protegida', 'delegacion_reservada', 'fuera_ambito'], true));
        $this->assertCount(1, $categorias);
        $this->assertDatabaseMissing('auditorias', ['evento' => 'rol_renombrado']);
    }
}
