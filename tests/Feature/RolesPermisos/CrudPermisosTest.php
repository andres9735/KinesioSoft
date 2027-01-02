<?php

namespace Tests\Feature\RolesPermisos;

use App\Enums\RoleEnum;
use App\Models\Auditoria;
use App\Models\Role;
use App\Models\User;
use App\Services\RolesPermisos\CatalogoPermisosFuncionales;
use App\Services\RolesPermisos\ConciliarIdentidadRolesService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

final class CrudPermisosTest extends TestCase
{
    use RefreshDatabase;

    private User $administrador;

    private Role $rol;

    protected function setUp(): void
    {
        parent::setUp();

        if (\PDO::getAvailableDrivers() !== ['sqlite'] || DB::connection()->getName() !== 'sqlite'
            || DB::connection()->getDatabaseName() !== ':memory:') {
            throw new \LogicException('El CRUD de permisos se verifica exclusivamente en SQLite en memoria.');
        }

        Http::preventStrayRequests();
        Mail::fake();
        Queue::fake();
        $this->withoutVite();
        foreach (RoleEnum::cases() as $rol) {
            Role::create(['name' => $rol->value, 'guard_name' => 'web']);
        }
        $this->rol = Role::create(['name' => 'Recepción', 'guard_name' => 'web']);
        app(ConciliarIdentidadRolesService::class)->ejecutar([], true);
        $this->administrador = $this->cuenta('administrador');
        $this->actingAs($this->administrador);
        session()->start();
        $this->withCookie(config('session.cookie'), session()->getId())->withCredentials();
    }

    public function test_p01_autoriza_administradores_vigentes_y_revalida_actor_al_confirmar(): void
    {
        $super = $this->cuenta('superadmin');
        $this->actingAs($super)->get(route('permisos.index'))->assertOk();
        $permiso = $this->crear();
        $this->get(route('permisos.editar.formulario', $permiso))->assertOk();
        $this->get(route('permisos.baja.formulario', $permiso))->assertOk();

        foreach ([$this->cuenta($this->rol), $this->cuenta('administrador', ['activo' => false]), $this->cuenta('administrador', ['email_verified_at' => null])] as $actor) {
            foreach ([
                ['getJson', 'permisos.index', []],
                ['postJson', 'permisos.crear.revisar', []],
                ['putJson', 'permisos.editar.confirmar', [$permiso]],
                ['deleteJson', 'permisos.baja.confirmar', [$permiso]],
            ] as [$metodo, $ruta, $parametros]) {
                $this->actingAs($actor);
                $respuesta = $this->{$metodo}(route($ruta, $parametros));
                if ($actor->activo) {
                    $respuesta->assertForbidden();
                } else {
                    $respuesta->assertRedirect(route('login'));
                }
            }
        }
        $this->actingAs($this->administrador);
        $contexto = $this->revisarAlta('tecnicas.consultar');
        $this->administrador->update(['activo' => false]);
        $this->postJson(route('permisos.crear.confirmar'), compact('contexto'))->assertRedirect(route('login'));
        $this->assertDatabaseCount('role_operation_receipts', 1);
        $this->assertDatabaseMissing('permissions', ['capability_key' => 'tecnicas.consultar']);
    }

    public function test_p02_filtra_catalogo_y_muestra_detalle_protegido(): void
    {
        $activo = $this->crear('colegios.consultar', 'Consulta de colegios');
        $retirado = $this->crear('tecnicas.consultar', 'Consulta técnica');
        $this->baja($retirado);
        $this->get(route('permisos.index'))->assertOk()->assertSeeText($activo->display_name)->assertDontSeeText($retirado->display_name);
        $this->get(route('permisos.index', ['estado' => 'retirados', 'tipo' => 'administrables', 'buscar' => $retirado->name]))
            ->assertOk()->assertSeeText($retirado->display_name)->assertDontSeeText($activo->display_name);
        $this->get(route('permisos.index', ['estado' => 'todos', 'tipo' => 'sistema']))
            ->assertOk()->assertSeeText('catalogos.consultar')->assertDontSeeText($activo->display_name);
        $this->get(route('permisos.detalle', $retirado))->assertOk()->assertSeeText('Dado de baja')->assertDontSeeText('Editar permiso');
        $this->get(route('permisos.detalle', Permission::findByName('catalogos.consultar')))->assertOk()
            ->assertSeeText('Del sistema')->assertDontSeeText('Editar permiso')->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_p03_revisa_alta_escapa_entradas_y_rechaza_funcion_manipulada_o_duplicada(): void
    {
        $this->get(route('permisos.crear.formulario'))->assertOk()->assertSeeText('Qué habilita')
            ->assertSee('name="funcion"', false)->assertDontSee('name="ambito"', false);
        $contexto = $this->revisarAlta('colegios.consultar', '<b>Revisión</b>');
        $this->assertDatabaseMissing('permissions', ['capability_key' => 'colegios.consultar']);
        $this->post(route('permisos.crear.confirmar'), compact('contexto'))->assertRedirect()->assertSessionHas('success', 'Permiso creado.');
        $this->assertDatabaseHas('permissions', ['guard_name' => 'web', 'display_name' => '<b>Revisión</b>', 'capability_key' => 'colegios.consultar']);
        $this->assertDatabaseCount('role_has_permissions', 0);
        $this->assertDatabaseCount('model_has_permissions', 0);

        foreach (['colegios.consultar', 'historias-clinicas.abrir'] as $funcion) {
            $this->postJson(route('permisos.crear.revisar'), $this->propuesta('Otro permiso', $funcion))
                ->assertUnprocessable()->assertJsonValidationErrors('funcion');
        }
        $this->assertSame(1, Permission::whereNotNull('capability_key')->count());
    }

    public function test_p04_edicion_y_no_op_preservan_asociaciones_y_acceso(): void
    {
        $permiso = $this->crear();
        $this->configurarRol([$permiso->id]);
        $usuario = $this->cuenta($this->rol);
        $this->actingAs($usuario)->get(route('catalogos.colegios.index'))->assertOk();
        $this->actingAs($this->administrador);
        $propuesta = $this->propuesta('Nombre nuevo') + ['funcion' => 'especialidades.gestionar'];
        $revision = $this->post(route('permisos.editar.revisar', $permiso), $propuesta)->assertOk()
            ->assertSeeText('Situación actual')->assertSeeText('Resultado propuesto');
        $this->put(route('permisos.editar.confirmar', $permiso), ['contexto' => $revision->viewData('contexto')])
            ->assertRedirect()->assertSessionHas('success', 'Permiso actualizado.');
        $this->assertDatabaseHas('permissions', ['id' => $permiso->id, 'name' => $permiso->name, 'display_name' => 'Nombre nuevo', 'capability_key' => 'colegios.consultar']);
        $this->assertDatabaseHas('role_has_permissions', ['role_id' => $this->rol->id, 'permission_id' => $permiso->id]);
        $this->actingAs($usuario)->get(route('catalogos.colegios.index'))->assertOk();
        $this->get(route('catalogos.especialidades.create'))->assertForbidden();

        $this->actingAs($this->administrador);
        $revisionGlobal = DB::table('role_module_state')->value('revision');
        $contexto = $this->post(route('permisos.editar.revisar', $permiso), $propuesta)->assertOk()->viewData('contexto');
        $this->put(route('permisos.editar.confirmar', $permiso), compact('contexto'))->assertSessionHas('info', 'No hay cambios efectivos.');
        $this->assertSame($revisionGlobal, DB::table('role_module_state')->value('revision'));
        $this->assertSame(1, DB::table('auditorias')->where('evento', 'permiso_editado')->count());
    }

    public function test_p05_protege_las_cinco_definiciones_del_sistema(): void
    {
        foreach (['catalogos.consultar', 'catalogos.gestionar', ...app(CatalogoPermisosFuncionales::class)->nombresObligatorios()] as $codigo) {
            $permiso = Permission::findOrCreate($codigo, 'web');
            $this->get(route('permisos.detalle', $permiso))->assertOk()->assertSeeText('Del sistema');
            $this->get(route('permisos.editar.formulario', $permiso))->assertForbidden();
            $this->postJson(route('permisos.editar.revisar', $permiso), $this->propuesta('Cambio'))->assertForbidden();
            $this->postJson(route('permisos.baja.revisar', $permiso))->assertForbidden();
            $this->assertNull($permiso->fresh()->retired_at);
        }
        $this->assertDatabaseCount('role_operation_receipts', 0);
        $this->assertSame(10, DB::table('auditorias')->where('evento', 'gestion_roles_rechazada')->count());
    }

    public function test_p06_baja_bloqueada_por_roles_vigentes_y_permitida_con_historia(): void
    {
        $permiso = $this->crear();
        $contextoViejo = $this->post(route('permisos.baja.revisar', $permiso))->assertOk()->viewData('contexto');
        $this->configurarRol([$permiso->id]);
        $this->delete(route('permisos.baja.confirmar', $permiso), ['contexto' => $contextoViejo])->assertConflict();
        $this->post(route('permisos.baja.revisar', $permiso))->assertConflict()->assertSeeText('Retirá primero');
        $this->cuenta($this->rol, ['activo' => false]);
        $this->post(route('permisos.baja.revisar', $permiso))->assertConflict();
        $this->assertNull($permiso->fresh()->retired_at);

        $this->rol->forceFill(['deleted_at' => now()])->save();
        $this->baja($permiso);
        $this->assertNotNull($permiso->fresh()->retired_at);
        $this->assertDatabaseHas('role_has_permissions', ['role_id' => $this->rol->id, 'permission_id' => $permiso->id]);
        $this->get(route('permisos.detalle', $permiso))->assertOk()->assertSeeText('Roles históricos')->assertSeeText('Recepción');
        $reemplazo = $this->crear();
        $this->assertNotSame($permiso->name, $reemplazo->name);
        $this->assertSame($permiso->capability_key, $reemplazo->capability_key);
    }

    public function test_p07_ocultar_una_funcion_solo_afecta_el_alta(): void
    {
        $permiso = $this->crear();
        $this->configurarRol([$permiso->id]);
        $usuario = $this->cuenta($this->rol);
        app()->instance(CatalogoPermisosFuncionales::class, new class extends CatalogoPermisosFuncionales
        {
            public function opcionesAlta(): array
            {
                return array_diff_key(parent::opcionesAlta(), ['colegios.consultar' => true]);
            }
        });

        $this->get(route('permisos.crear.formulario'))->assertOk()->assertDontSee('value="colegios.consultar"', false);
        $this->postJson(route('permisos.crear.revisar'), $this->propuesta('Inyección', 'colegios.consultar'))
            ->assertUnprocessable()->assertJsonValidationErrors('funcion');
        $this->get(route('permisos.detalle', $permiso))->assertOk()->assertSeeText('Recepción');
        $this->get(route('permisos.editar.formulario', $permiso))->assertOk();
        $this->actingAs($usuario)->get(route('catalogos.colegios.index'))->assertOk();
        $this->assertDatabaseHas('role_has_permissions', ['role_id' => $this->rol->id, 'permission_id' => $permiso->id]);
    }

    public function test_p08_configuracion_real_conserva_rol_unico_y_protecciones(): void
    {
        $permiso = $this->crear();
        $usuario = $this->cuenta($this->rol);
        $this->get(route('roles.permisos.formulario', $this->rol))->assertOk()->assertSeeTextInOrder(['Colegios emisores', $permiso->display_name]);
        $this->post(route('roles.permisos.revisar', $this->rol), ['permisos_presentes' => 1, 'permisos' => [$permiso->id]])->assertOk()
            ->assertSeeTextInOrder(['Se agregan', $permiso->display_name, 'Colegios emisores'])
            ->assertSee('value="'.$permiso->id.'"', false);
        $this->configurarRol([$permiso->id]);
        $this->assertSame([$this->rol->id], $usuario->roles()->pluck('roles.id')->all());
        $this->get(route('usuarios.permisos-efectivos', $usuario))->assertOk()->assertSeeText($permiso->display_name);
        $rolPropio = $this->administrador->roles()->firstOrFail();
        $this->postJson(route('roles.permisos.revisar', $rolPropio), ['permisos_presentes' => 1, 'permisos' => [$permiso->id]])->assertForbidden();

        $clinicos = collect(app(CatalogoPermisosFuncionales::class)->nombresObligatorios())->map(fn ($nombre) => Permission::findOrCreate($nombre, 'web')->id);
        $this->postJson(route('roles.permisos.revisar', $this->rol), ['permisos_presentes' => 1, 'permisos' => $clinicos->all()])->assertUnprocessable();
        $kinesiologo = Role::where('name', 'kinesiologo')->firstOrFail();
        $kinesiologo->syncPermissions($clinicos->all());
        $this->postJson(route('roles.permisos.revisar', $kinesiologo), ['permisos_presentes' => 1, 'permisos' => [$permiso->id]])->assertUnprocessable();
    }

    public static function catalogos(): array
    {
        return [
            'colegios' => ['colegios', 'especialidades', 'colegios_emisores'],
            'especialidades' => ['especialidades', 'tecnicas', 'especialidades_kinesiologia'],
            'tecnicas' => ['tecnicas', 'colegios', 'tecnicas_terapeuticas'],
        ];
    }

    #[DataProvider('catalogos')]
    public function test_p09_autoriza_rutas_y_escritura_solo_en_el_ambito(string $ambito, string $ajeno, string $tabla): void
    {
        $consulta = $this->crear($ambito.'.consultar');
        $gestion = $this->crear($ambito.'.gestionar');
        $base = 'catalogos.'.$ambito;
        $otro = 'catalogos.'.$ajeno;
        $jurisdiccion = DB::table('jurisdicciones')->insertGetId(['nombre' => 'Provincia de prueba', 'slug' => 'provincia-de-prueba', 'activo' => true]);
        $datos = match ($ambito) {
            'colegios' => ['nombre' => 'Colegio de prueba', 'sigla' => 'CP', 'jurisdiccion_id' => $jurisdiccion],
            'tecnicas' => ['nombre' => 'Técnica de prueba', 'codigo' => 'TEC-PRUEBA', 'sistema_origen' => 'INTERNO'],
            default => ['nombre' => 'Especialidad de prueba'],
        };
        $usuario = $this->cuenta($this->rol);
        $this->postJson(route('roles.permisos.revisar', $this->rol), ['permisos_presentes' => 1, 'permisos' => [$gestion->id]])
            ->assertUnprocessable()->assertJsonValidationErrors('permisos');
        $this->configurarRol([$consulta->id]);
        $this->actingAs($usuario)->get(route('catalogos.index'))->assertOk()->assertSee(route($base.'.index'))->assertDontSee(route($otro.'.index'));
        $this->get(route($base.'.index'))->assertOk();
        $this->get(route($otro.'.index'))->assertForbidden();
        $this->get(route($base.'.create'))->assertForbidden();
        $this->post(route($base.'.store'), $datos)->assertForbidden();
        $this->assertDatabaseMissing($tabla, ['nombre' => $datos['nombre']]);

        $this->actingAs($this->administrador);
        $this->configurarRol([$consulta->id, $gestion->id]);
        $this->actingAs($usuario)->get(route($base.'.create'))->assertOk();
        $this->post(route($base.'.store'), $datos)->assertRedirect(route($base.'.index'));
        $fila = DB::table($tabla)->where('nombre', $datos['nombre'])->first();
        $this->assertNotNull($fila);
        $this->get(route($base.'.show', $fila->id))->assertOk()->assertSeeText($datos['nombre']);
        $this->get(route($base.'.edit', $fila->id))->assertOk();
        $this->patch(route($base.'.inactivar', $fila->id))->assertRedirect(route($base.'.index'));
        $this->assertDatabaseHas($tabla, ['id' => $fila->id, 'activo' => false]);
        $this->post(route($otro.'.store'), $datos)->assertForbidden();
        $this->get(route('permisos.index'))->assertForbidden();

        $this->actingAs($this->administrador);
        $general = Permission::findByName('catalogos.consultar');
        $this->configurarRol([$general->id, $gestion->id]);
        $this->actingAs($usuario)->get(route($base.'.create'))->assertOk();
        $this->get(route($otro.'.index'))->assertOk();
        $this->get(route($otro.'.create'))->assertForbidden();
    }

    public function test_p10_replay_vencimiento_contexto_y_rollback_de_auditoria(): void
    {
        $contexto = $this->revisarAlta('colegios.consultar');
        $this->postJson(route('permisos.crear.confirmar'), ['contexto' => '!'.substr($contexto, 1)])->assertUnprocessable()->assertJsonValidationErrors('contexto');
        $this->post(route('permisos.crear.confirmar'), compact('contexto'))->assertRedirect();
        $this->post(route('permisos.crear.confirmar'), compact('contexto'))->assertRedirect();
        $this->assertDatabaseCount('role_operation_receipts', 1);
        $this->assertSame(1, DB::table('auditorias')->where('evento', 'permiso_creado')->count());

        $contexto = $this->revisarAlta('tecnicas.consultar');
        $this->travel(16)->minutes();
        $this->post(route('permisos.crear.confirmar'), compact('contexto'))->assertConflict();
        $this->travelBack();
        $contexto = $this->revisarAlta('tecnicas.consultar');
        $revision = DB::table('role_module_state')->value('revision');
        Auditoria::creating(fn () => throw new \RuntimeException('fallo sintético de auditoría'));
        $this->post(route('permisos.crear.confirmar'), compact('contexto'))->assertStatus(503)->assertSee('data-permiso-error', false);
        $this->assertDatabaseMissing('permissions', ['capability_key' => 'tecnicas.consultar']);
        $this->assertDatabaseCount('role_operation_receipts', 1);
        $this->assertSame($revision, DB::table('role_module_state')->value('revision'));
    }

    public function test_p10_cache_fallida_despues_de_baja_conserva_confirmacion(): void
    {
        $permiso = $this->crear();
        $contexto = $this->post(route('permisos.baja.revisar', $permiso))->assertOk()->viewData('contexto');
        $real = app(PermissionRegistrar::class);
        $doble = new class(app('cache'), $permiso->id) extends PermissionRegistrar
        {
            public function __construct($cache, private int $permiso)
            {
                parent::__construct($cache);
            }

            public function forgetCachedPermissions()
            {
                if (Permission::findOrFail($this->permiso)->retired_at !== null) {
                    throw new \RuntimeException('fallo sintético posterior a baja');
                }

                return parent::forgetCachedPermissions();
            }
        };
        app()->instance(PermissionRegistrar::class, $doble);
        Log::spy();
        try {
            $this->delete(route('permisos.baja.confirmar', $permiso), compact('contexto'))->assertRedirect();
            $this->delete(route('permisos.baja.confirmar', $permiso), compact('contexto'))->assertRedirect();
            $this->assertNotNull($permiso->fresh()->retired_at);
            Log::shouldHaveReceived('warning')->once();
        } finally {
            app()->instance(PermissionRegistrar::class, $real);
        }
        $this->postJson(route('roles.permisos.revisar', $this->rol), ['permisos_presentes' => 1, 'permisos' => [$permiso->id]])->assertUnprocessable();
        $this->assertDatabaseCount('role_operation_receipts', 2);
        $this->assertSame(1, DB::table('auditorias')->where('evento', 'permiso_dado_baja')->count());
    }

    private function cuenta(string|Role $rol, array $atributos = []): User
    {
        $usuario = User::factory()->create($atributos);
        $usuario->assignRole($rol);

        return $usuario;
    }

    private function propuesta(string $nombre, ?string $funcion = null): array
    {
        $propuesta = ['nombre' => $nombre, 'descripcion' => 'Definición sintética.'];
        if ($funcion !== null) {
            $propuesta['funcion'] = $funcion;
        }

        return $propuesta;
    }

    private function revisarAlta(string $funcion, string $nombre = 'Permiso de prueba'): string
    {
        return $this->post(route('permisos.crear.revisar'), $this->propuesta($nombre, $funcion))->assertOk()
            ->assertSee('data-revision-permiso', false)->assertSeeText($nombre)->assertSeeText('Confirmar creación')->viewData('contexto');
    }

    private function crear(string $funcion = 'colegios.consultar', string $nombre = 'Permiso de prueba'): Permission
    {
        $contexto = $this->revisarAlta($funcion, $nombre);
        $this->post(route('permisos.crear.confirmar'), compact('contexto'))->assertRedirect();

        return Permission::where('capability_key', $funcion)->whereNull('retired_at')->sole();
    }

    private function configurarRol(array $permisos): void
    {
        $contexto = $this->post(route('roles.permisos.revisar', $this->rol), ['permisos_presentes' => 1, 'permisos' => $permisos])->assertOk()->viewData('contexto');
        $this->put(route('roles.permisos.confirmar', $this->rol), compact('contexto'))->assertRedirect(route('roles.index'));
    }

    private function baja(Permission $permiso): void
    {
        $contexto = $this->post(route('permisos.baja.revisar', $permiso))->assertOk()
            ->assertSee('data-revision-permiso', false)->assertSeeText('Confirmar baja')->viewData('contexto');
        $this->delete(route('permisos.baja.confirmar', $permiso), compact('contexto'))->assertRedirect()->assertSessionHas('success', 'Permiso dado de baja.');
    }
}
