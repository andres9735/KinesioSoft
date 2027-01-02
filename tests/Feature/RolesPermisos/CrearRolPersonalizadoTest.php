<?php

namespace Tests\Feature\RolesPermisos;

use App\Enums\RoleEnum;
use App\Http\Middleware\EnsureUserProfileIsComplete;
use App\Models\Role;
use App\Models\User;
use App\Services\RolesPermisos\ConciliarIdentidadRolesService;
use App\Services\RolesPermisos\NormalizarDenominacionRol;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CrearRolPersonalizadoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Mail::fake();
        Queue::fake();
        if (! app()->environment('testing') || DB::getDriverName() !== 'sqlite'
            || config('database.connections.sqlite.database') !== ':memory:' || \PDO::getAvailableDrivers() !== ['sqlite']) {
            throw new \LogicException('GRP-02 exige SQLite en memoria, sin PDO MySQL.');
        }
        $this->withoutVite();
        foreach (RoleEnum::cases() as $rol) {
            Role::create(['name' => $rol->value, 'guard_name' => 'web']);
        }
        app(ConciliarIdentidadRolesService::class)->ejecutar([], true);
    }

    private function actor(string $rol = 'administrador'): User
    {
        $actor = User::factory()->create();
        $actor->assignRole($rol);
        $this->actingAs($actor);

        return $actor;
    }

    private function revisar(string $nombre = 'Coordinación de recepción'): string
    {
        $respuesta = $this->post(route('roles.review'), ['denominacion' => $nombre])->assertOk()->assertViewIs('roles.review');
        $this->withCookie(config('session.cookie'), session()->getId());

        return $respuesta->viewData('contexto');
    }

    private function confirmar(string $contexto)
    {
        return $this->post(route('roles.store'), ['contexto' => $contexto]);
    }

    public static function administrativos(): array
    {
        return [['administrador'], ['superadmin']];
    }

    #[DataProvider('administrativos')]
    public function test_ca01_ca02_recorrido_crea_identidad_vacia_y_ca06_audita(string $perfil): void
    {
        $actor = $this->actor($perfil);
        $this->get(route('roles.index'))->assertOk()->assertSeeText('Añadir nuevo rol');
        $this->get(route('roles.create'))->assertOk()->assertSeeText('Revisar creación')->assertDontSee('name="permisos"', false);
        $revision = DB::table('role_module_state')->value('revision');
        $contexto = $this->revisar('  Coordinación de recepción  ');
        $this->assertDatabaseMissing('roles', ['name' => 'Coordinación de recepción']);
        $this->confirmar($contexto)->assertRedirect()->assertSessionHas('success');
        $rol = Role::where('name', 'Coordinación de recepción')->sole();
        $this->assertNull($rol->canonical_code);
        $this->assertNull($rol->deleted_at);
        $this->assertSame('web', $rol->guard_name);
        $this->assertCount(0, $rol->permissions);
        $this->assertCount(0, $rol->users);
        $this->assertFalse($actor->fresh()->hasRole($rol));
        $this->assertDatabaseHas('role_name_reservations', ['role_id' => $rol->id, 'normalized_key' => 'coordinacion de recepcion']);
        $this->assertDatabaseHas('auditorias', ['evento' => 'rol_creado', 'actor_user_id' => $actor->id, 'auditable_id' => $rol->id]);
        $this->assertDatabaseCount('role_operation_receipts', 1);
        $this->assertSame($revision + 1, DB::table('role_module_state')->value('revision'));
        $this->get(route('roles.show', $rol))->assertOk()->assertSeeText('Coordinación de recepción');
    }

    public static function nombresInvalidos(): array
    {
        return [[''], ['   '], ["\u{00a0}\u{2003}"], ['ADMINISTRADOR'], [' kínesiólogo '], ['SUPERADMIN'], ['paciente'],
            ['Superadministrador'], [str_repeat('a', 101)], ["Recep\u{200b}cion"], ["Apoyo\nEquipo"]];
    }

    #[DataProvider('nombresInvalidos')]
    public function test_ca03_ca04_rechaza_nombres_invalidos_o_canonicos(string $nombre): void
    {
        $this->actor();
        $this->postJson(route('roles.review'), ['denominacion' => $nombre])->assertUnprocessable()->assertJsonValidationErrors('denominacion');
        $this->assertDatabaseCount('roles', 4);
        $this->assertDatabaseCount('role_operation_receipts', 0);
    }

    public function test_ca03_historial_y_baja_no_liberan_nombre(): void
    {
        $rol = Role::create(['name' => 'Nombre actual', 'guard_name' => 'web']);
        app(ConciliarIdentidadRolesService::class)->ejecutar([$rol->id => ['Coordinación antigua']], true);
        DB::table('roles')->where('id', $rol->id)->update(['deleted_at' => now()]);
        $this->actor();
        foreach (['nombre ACTUAL', ' coordinacion ANTIGUA '] as $nombre) {
            $this->postJson(route('roles.review'), ['denominacion' => $nombre])->assertUnprocessable();
        }
        $this->assertNull(Role::find($rol->id));
        $this->assertDatabaseHas('role_name_reservations', ['role_id' => $rol->id, 'normalized_key' => 'coordinacion antigua']);
    }

    public function test_ca04_unicode_compuesto_descompuesto_y_tildes_son_equivalentes(): void
    {
        $this->actor();
        $this->confirmar($this->revisar('COORDINACIÓN'))->assertRedirect();
        foreach (["coordinacio\u{0301}n", ' coordinacion ', 'Coordinación'] as $nombre) {
            $this->postJson(route('roles.review'), ['denominacion' => $nombre])->assertUnprocessable();
        }
        $this->assertDatabaseCount('roles', 5);
    }

    public function test_normalizador_conserva_espacios_interiores_y_signos_y_casefold(): void
    {
        $n = app(NormalizarDenominacionRol::class);
        $this->assertSame('apoyo  + equipo', $n->normalizar(' Apoyo  + Equipo ')['clave']);
        $this->assertNotSame($n->normalizar('Apoyo Equipo')['clave'], $n->normalizar('Apoyo  Equipo')['clave']);
        $this->assertSame($n->normalizar('Straße')['clave'], $n->normalizar('STRASSE')['clave']);
        $this->assertSame(str_repeat('é', 100), $n->normalizar(str_repeat('é', 100))['nombre']);
    }

    public function test_espacios_interiores_distintos_persisten_y_la_sesion_no_se_transfiere(): void
    {
        $this->actor();
        foreach (['Apoyo Equipo', 'Apoyo  Equipo', 'Apoyo + Equipo'] as $nombre) {
            $this->confirmar($this->revisar($nombre))->assertRedirect()->assertSessionHas('success');
            $this->assertDatabaseHas('roles', ['name' => $nombre]);
        }
        $ctx = $this->revisar('Otra sesión');
        $this->withCookie(config('session.cookie'), str_repeat('a', 40));
        $this->postJson(route('roles.store'), ['contexto' => $ctx])->assertUnprocessable();
        $this->assertDatabaseMissing('roles', ['name' => 'Otra sesión']);
    }

    public function test_repeticion_reconocida_tampoco_conserva_autoridad_revocada(): void
    {
        $actor = $this->actor();
        $ctx = $this->revisar();
        $this->confirmar($ctx)->assertRedirect();
        DB::table('model_has_roles')->where('model_id', $actor->id)->delete();
        $this->confirmar($ctx)->assertForbidden();
        $this->assertDatabaseCount('role_operation_receipts', 1);
    }

    public function test_preflight_efectivo_solo_sqlite_en_memoria(): void
    {
        $this->assertSame(['sqlite'], \PDO::getAvailableDrivers());
        $this->assertSame('sqlite', DB::connection()->getPdo()->getAttribute(\PDO::ATTR_DRIVER_NAME));
        foreach (DB::select('PRAGMA database_list') as $base) {
            $this->assertSame('', $base->file);
        }
        $this->assertSame('array', config('mail.default'));
        $this->assertSame('array', config('cache.default'));
        $this->assertSame('array', config('session.driver'));
        $this->assertSame('sync', config('queue.default'));
        $this->assertFalse(app()->configurationIsCached());
    }

    public static function incompatibles(): array
    {
        return [['paciente'], ['kinesiologo'], ['doble'], ['sin_rol'], ['complementario'], ['api']];
    }

    #[DataProvider('incompatibles')]
    public function test_ca05_identidad_incompatible_no_accede_a_ninguna_etapa(string $tipo): void
    {
        $actor = $this->actor('administrador');
        if ($tipo === 'doble') {
            $actor->assignRole('superadmin');
        } elseif ($tipo === 'complementario') {
            $actor->assignRole(Role::create(['name' => 'Complementario', 'guard_name' => 'web']));
        } else {
            DB::table('model_has_roles')->where('model_id', $actor->id)->delete();
            if (in_array($tipo, ['paciente', 'kinesiologo'], true)) {
                $actor->assignRole($tipo);
            } elseif ($tipo === 'api') {
                $rol = \Spatie\Permission\Models\Role::create(['name' => 'administrador', 'guard_name' => 'api']);
                DB::table('model_has_roles')->insert(['model_id' => $actor->id, 'model_type' => User::class, 'role_id' => $rol->id]);
            }
        }
        $this->withoutMiddleware(EnsureUserProfileIsComplete::class);
        $this->get(route('roles.create'))->assertForbidden();
        $this->post(route('roles.review'), ['denominacion' => 'Nuevo'])->assertForbidden();
        $this->confirmar('invalido')->assertForbidden();
        $this->assertDatabaseCount('role_operation_receipts', 0);
    }

    public function test_ca05_revalida_actor_aunque_relaciones_esten_cargadas(): void
    {
        $actor = $this->actor();
        $ctx = $this->revisar();
        $actor->load('roles');
        DB::table('model_has_roles')->where('model_id', $actor->id)->delete();
        $this->confirmar($ctx)->assertForbidden();
        $this->assertDatabaseCount('role_operation_receipts', 0);
    }

    public function test_cuenta_inactiva_y_no_verificada_no_crean(): void
    {
        $actor = $this->actor();
        $ctx = $this->revisar();
        $actor->update(['activo' => false]);
        $this->confirmar($ctx)->assertRedirect();
        $this->assertDatabaseCount('role_operation_receipts', 0);
        $actor->forceFill(['activo' => true, 'email_verified_at' => null])->save();
        $this->actingAs($actor)->get(route('roles.create'))->assertRedirect(route('verification.notice'));
        $this->assertDatabaseCount('role_operation_receipts', 0);
    }

    public function test_revision_y_cancelacion_no_escriben(): void
    {
        $this->actor();
        $antes = $this->inventario();
        $this->revisar();
        $this->get(route('roles.index'))->assertOk();
        $this->assertSame($antes, $this->inventario());
    }

    public function test_ca06_repeticion_incluso_con_revision_avanzada_recupera_resultado(): void
    {
        $this->actor();
        $ctx = $this->revisar();
        $primera = $this->confirmar($ctx)->assertRedirect();
        $antes = $this->inventario();
        $this->travel(16)->minutes();
        $this->confirmar($ctx)->assertRedirect($primera->headers->get('Location'));
        $this->assertSame($antes, $this->inventario());
    }

    public function test_comprobante_reutilizado_con_otra_propuesta_es_conflicto(): void
    {
        $this->actor();
        $ctx = $this->revisar();
        $this->confirmar($ctx)->assertRedirect();
        $datos = json_decode(Crypt::decryptString($ctx), true);
        $datos['nombre'] = app(NormalizarDenominacionRol::class)->normalizar('Otra propuesta');
        $otro = Crypt::encryptString(json_encode($datos));
        $this->confirmar($otro)->assertConflict();
        $this->assertDatabaseCount('role_operation_receipts', 1);
    }

    public function test_ca05_revision_obsoleta_y_limite_de_vencimiento(): void
    {
        $this->actor();
        $ctx = $this->revisar();
        DB::table('role_module_state')->where('id', 1)->increment('revision');
        $this->confirmar($ctx)->assertConflict();
        $ctx = $this->revisar();
        $this->travel(15)->minutes();
        $this->confirmar($ctx)->assertConflict();
        $this->assertDatabaseCount('role_operation_receipts', 0);
    }

    public function test_contexto_alterado_actor_distinto_y_campos_extra_no_crean(): void
    {
        $this->actor();
        $ctx = $this->revisar();
        $this->postJson(route('roles.store'), ['contexto' => 'alterado'])->assertUnprocessable();
        $this->postJson(route('roles.store'), ['contexto' => $ctx, 'denominacion' => 'Manipulada'])->assertUnprocessable();
        $this->actor('superadmin');
        $this->postJson(route('roles.store'), ['contexto' => $ctx])->assertUnprocessable();
        $this->assertDatabaseCount('role_operation_receipts', 0);
    }

    public function test_nombre_ocupado_despues_de_revisar_se_revalida(): void
    {
        $this->actor();
        $ctx = $this->revisar('Reservado');
        $otro = Role::create(['name' => 'Otro vigente', 'guard_name' => 'web']);
        DB::table('role_name_reservations')->insert(['role_id' => $otro->id, 'denomination' => 'Reservado', 'normalized_key' => 'reservado', 'normalizer_version' => 1, 'registered_at' => now()]);
        app(ConciliarIdentidadRolesService::class)->ejecutar([], true);
        // Mismo contexto sólo para aislar aquí la reserva frente a la revisión global.
        $datos = json_decode(Crypt::decryptString($ctx), true);
        $datos['revision'] = DB::table('role_module_state')->value('revision');
        $this->postJson(route('roles.store'), ['contexto' => Crypt::encryptString(json_encode($datos))])->assertUnprocessable();
        $this->assertDatabaseMissing('roles', ['name' => 'Reservado']);
    }

    public function test_ca06_fallo_obligatorio_de_auditoria_revierte_todo(): void
    {
        $this->actor();
        $ctx = $this->revisar();
        $antes = $this->inventario();
        $fallar = true;
        DB::connection()->beforeExecuting(function ($sql) use (&$fallar): void {
            if ($fallar && preg_match('/^insert into ["`]auditorias/i', $sql)) {
                $fallar = false;
                throw new QueryException('sqlite', 'INSERT [fallo sintético]', [], new \RuntimeException('auditoria obligatoria'));
            }
        });
        $this->confirmar($ctx)->assertStatus(503)->assertDontSeeText('SQLSTATE');
        $this->assertFalse($fallar);
        $this->assertSame($antes, $this->inventario());
    }

    public function test_conciliacion_idempotente_y_colision_no_se_repara(): void
    {
        $antes = $this->inventario();
        app(ConciliarIdentidadRolesService::class)->ejecutar([], true);
        $this->assertSame($antes, $this->inventario());
        Role::create(['name' => 'APOYO', 'guard_name' => 'web']);
        Role::create(['name' => 'apoyo', 'guard_name' => 'web']);
        $antes = $this->inventario();
        try {
            app(ConciliarIdentidadRolesService::class)->ejecutar([], true);
            $this->fail('Debe detectar la colisión.');
        } catch (\LogicException) {
            $this->assertSame($antes, $this->inventario());
        }
    }

    public function test_esquema_antiguo_conserva_grp01_y_bloquea_grp02(): void
    {
        $this->actor();
        Schema::table('roles', fn ($table) => $table->dropUnique(['canonical_code']));
        Schema::table('roles', fn ($table) => $table->dropColumn(['canonical_code', 'deleted_at']));
        $this->get(route('roles.index'))->assertOk()->assertDontSeeText('Añadir nuevo rol');
        $this->get(route('roles.create'))->assertStatus(503);
        $this->post(route('roles.review'), ['denominacion' => 'Nuevo'])->assertStatus(503);
        $this->assertDatabaseCount('role_operation_receipts', 0);
    }

    public function test_clave_completa_unica_y_referencia_historica_restringida(): void
    {
        $reserva = (array) DB::table('role_name_reservations')->first();
        unset($reserva['id']);
        $this->expectException(UniqueConstraintViolationException::class);
        DB::table('role_name_reservations')->insert($reserva);
    }

    public function test_fk_impide_borrado_fisico_de_identidad_reservada(): void
    {
        $id = Role::where('name', 'paciente')->value('id');
        $this->assertSame(1, (int) DB::selectOne('PRAGMA foreign_keys')->foreign_keys);
        $this->expectException(QueryException::class);
        DB::table('roles')->where('id', $id)->delete();
    }

    public function test_fila_coordinadora_unica_en_persistencia(): void
    {
        $this->expectException(QueryException::class);
        DB::table('role_module_state')->insert(['id' => 2, 'phase' => 'preparacion', 'revision' => 0]);
    }

    public function test_migracion_aditiva_concilia_ids_preexistentes_y_no_activa_automaticamente(): void
    {
        $ids = DB::table('roles')->orderBy('id')->pluck('id', 'name')->all();
        foreach (['role_operation_receipts', 'role_name_reservations', 'role_module_state'] as $tabla) {
            Schema::drop($tabla); // Sólo el SQLite :memory: aislado de esta prueba.
        }
        Schema::table('roles', fn ($table) => $table->dropUnique(['canonical_code']));
        Schema::table('roles', fn ($table) => $table->dropColumn(['canonical_code', 'deleted_at']));
        $migration = require database_path('migrations/2026_11_30_000001_add_role_identity_and_name_reservations.php');
        $migration->up();
        $this->assertSame($ids, DB::table('roles')->orderBy('id')->pluck('id', 'name')->all());
        $this->assertDatabaseCount('role_name_reservations', 0);
        $this->assertDatabaseCount('role_module_state', 0);
        app(ConciliarIdentidadRolesService::class)->ejecutar([], true);
        $this->assertSame($ids, DB::table('roles')->orderBy('id')->pluck('id', 'name')->all());
        $this->assertDatabaseHas('role_module_state', ['id' => 1, 'phase' => 'identidades_preparadas']);
        $this->assertDatabaseHas('roles', ['id' => $ids['superadmin'], 'canonical_code' => 'superadmin']);
    }

    public function test_ux_controles_etiquetas_revisiones_y_exportacion_aislada(): void
    {
        $this->actor();
        $formulario = $this->get(route('roles.create'))->assertOk();
        $revision = $this->post(route('roles.review'), ['denominacion' => 'Coordinación de recepción'])->assertOk();
        $this->withCookie(config('session.cookie'), session()->getId());
        $error = $this->from(route('roles.create'))->followingRedirects()->post(route('roles.review'), ['denominacion' => ''])->assertOk();
        $dom = new \DOMDocument;
        @$dom->loadHTML('<?xml encoding="UTF-8">'.$formulario->getContent());
        $xp = new \DOMXPath($dom);
        $this->assertSame(1, $xp->query('//label[@for="denominacion"]')->length);
        $this->assertSame(1, $xp->query('//input[@id="denominacion"][@required][@maxlength="100"][@aria-describedby]')->length);
        $this->assertSame(1, $xp->query('//form[@action="'.route('roles.review').'"]//input[@name="_token"]')->length);
        $revision->assertSeeText('Confirmar creación')
            ->assertSeeText('El rol personalizado empieza sin permisos ni usuarios asignados.')
            ->assertDontSeeText('Denominación para comparar equivalencias')
            ->assertSee('data-revision-rol', false)->assertSee('value="Coordinación de recepción"', false)
            ->assertSeeText('Volver a la propuesta');
        @$dom->loadHTML('<?xml encoding="UTF-8">'.$revision->getContent());
        $xp = new \DOMXPath($dom);
        $this->assertSame(1, $xp->query('//dialog//form[@action="'.route('roles.store').'"]//input[@name="contexto"]')->length);
        $this->assertSame(0, $xp->query('//dialog//form[@action="'.route('roles.store').'"]//input[@name="denominacion"]')->length);
        $error->assertSee('role="alert"', false)->assertSee('href="#denominacion"', false);
        if (getenv('GRP02_EXPORTAR_VISUAL') === '1') {
            $dir = base_path('storage/framework/testing/grp02-20261130-implementation/visual');
            if (! is_dir($dir)) {
                mkdir($dir, 0700, true);
            }
            foreach (['crear' => $formulario, 'revision' => $revision, 'error' => $error] as $nombre => $respuesta) {
                file_put_contents($dir.'/'.$nombre.'.html', $respuesta->getContent());
            }
        }
    }

    public static function catalogosDeCreacion(): array
    {
        return [['presentes'], ['ausentes']];
    }

    /** GRP-V11-01-01; CA-GRP-02-01 y DT-03: textos fieles al catálogo real y alta vacía. */
    #[DataProvider('catalogosDeCreacion')]
    public function test_v11_01_01_mensajes_de_rol_unico_y_catalogo_real(string $catalogo): void
    {
        $this->actor();
        if ($catalogo === 'ausentes') {
            DB::table('permissions')->whereIn('name', ['catalogos.consultar', 'catalogos.gestionar'])->delete();
        }
        $antes = $this->inventario();
        $formulario = $this->get(route('roles.create'))->assertOk()->assertDontSeeText('complementario')->assertSeeText('único rol');
        $revision = $this->post(route('roles.review'), ['denominacion' => 'Coordinación'])->assertOk()
            ->assertSeeText('El rol personalizado empieza sin permisos ni usuarios asignados.')->assertSeeText('único rol');
        foreach ([$formulario, $revision] as $respuesta) {
            if ($catalogo === 'presentes') {
                $respuesta->assertSeeText('Consultar catálogos')->assertSeeText('Gestionar catálogos')->assertDontSeeText('Actualmente no hay permisos operativos delegables');
            } else {
                $respuesta->assertSeeText('Actualmente no hay permisos operativos delegables');
            }
        }
        $this->assertSame($antes, $this->inventario());
    }

    private function inventario(): array
    {
        $datos = [];
        foreach (['roles', 'role_name_reservations', 'role_module_state', 'role_operation_receipts', 'auditorias', 'model_has_roles', 'role_has_permissions', 'model_has_permissions'] as $tabla) {
            $datos[$tabla] = DB::table($tabla)->get()->map(fn ($fila) => (array) $fila)->all();
        }

        return $datos;
    }
}
