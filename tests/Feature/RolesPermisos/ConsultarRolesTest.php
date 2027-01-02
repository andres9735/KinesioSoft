<?php

namespace Tests\Feature\RolesPermisos;

use App\Enums\RoleEnum;
use App\Http\Middleware\EnsureUserProfileIsComplete;
use App\Models\User;
use App\Services\RolesPermisos\ConciliarIdentidadRolesService;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ConsultarRolesTest extends TestCase
{
    use RefreshDatabase;

    public function createApplication(): Application
    {
        $app = parent::createApplication();
        if (! $app->environment('testing') || $app->configurationIsCached()
            || config('database.default') !== 'sqlite'
            || config('database.connections.sqlite.database') !== ':memory:'
            || \PDO::getAvailableDrivers() !== ['sqlite']) {
            throw new LogicException('GRP-01 exige el arnés aislado SQLite en memoria, sin PDO MySQL.');
        }

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Mail::fake();
        Queue::fake();
        $this->withoutVite();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        // El orden no identifica autoridad: en la instalación administrativa precede a superadmin.
        foreach ([RoleEnum::ADMINISTRADOR, RoleEnum::PACIENTE, RoleEnum::KINESIOLOGO, RoleEnum::SUPERADMIN] as $rol) {
            Role::create(['name' => $rol->value, 'guard_name' => 'web']);
        }
        foreach (['consultar', 'abrir', 'revisar'] as $operacion) {
            Permission::create(['name' => 'historias-clinicas.'.$operacion, 'guard_name' => 'web']);
        }
    }

    public static function actoresAdministrativos(): array
    {
        return [['administrador'], ['superadmin']];
    }

    #[DataProvider('actoresAdministrativos')]
    public function test_administradores_consultan_los_tres_recorridos(string $nombre): void
    {
        $actor = $this->usuario($nombre);
        $this->actingAs($actor);
        $this->get(route('roles.index'))->assertOk()->assertViewIs('roles.index')
            ->assertSeeText('Roles y permisos')->assertSeeText('Canónico')->assertSeeText('Protegido');
        $this->get(route('roles.show', $this->rol('paciente')->id))->assertOk()->assertViewIs('roles.show');
        $this->get(route('permisos.index'))->assertOk()->assertViewIs('roles.permisos');
    }

    public static function actoresOrdinarios(): array
    {
        return [['paciente'], ['kinesiologo']];
    }

    #[DataProvider('actoresOrdinarios')]
    public function test_usuarios_ordinarios_no_acceden_por_ruta_directa(string $nombre): void
    {
        $this->withoutMiddleware(EnsureUserProfileIsComplete::class);
        $this->actingAs($this->usuario($nombre));
        foreach ($this->rutas() as $ruta) {
            $this->get($ruta)->assertForbidden();
        }
    }

    public function test_invitado_no_accede(): void
    {
        foreach ($this->rutas() as $ruta) {
            $this->get($ruta)->assertRedirect(route('login'));
        }
    }

    public function test_cuenta_no_verificada_no_accede(): void
    {
        $actor = $this->usuario('administrador');
        $actor->forceFill(['email_verified_at' => null])->save();
        $this->actingAs($actor)->get(route('roles.index'))->assertRedirect(route('verification.notice'));
    }

    public function test_revalida_rol_aunque_guard_y_relaciones_conserven_el_anterior(): void
    {
        $actor = $this->usuario('administrador');
        $actor->load('roles');
        $this->actingAs($actor);
        DB::table('model_has_roles')->where('model_id', $actor->id)->delete();
        foreach ($this->rutas() as $ruta) {
            $this->get($ruta)->assertForbidden();
        }
    }

    public function test_revalida_habilitacion_de_cuenta_sin_confiar_en_el_guard(): void
    {
        $actor = $this->usuario('administrador');
        $this->actingAs($actor);
        User::whereKey($actor->id)->update(['activo' => false]);
        $this->get(route('roles.index'))->assertForbidden();
    }

    public function test_una_composicion_administrativa_con_perfil_clinico_se_rechaza(): void
    {
        $this->withoutMiddleware(EnsureUserProfileIsComplete::class);
        $actor = $this->usuario('administrador');
        $actor->assignRole(RoleEnum::KINESIOLOGO->value);
        $this->actingAs($actor)->get(route('roles.index'))->assertForbidden();
    }

    public function test_dos_roles_administrativos_se_rechazan_sin_normalizar_asignaciones(): void
    {
        $actor = $this->usuario(RoleEnum::ADMINISTRADOR->value);
        $actor->assignRole(RoleEnum::SUPERADMIN->value);
        $actor->load('roles');
        $this->assertFalse($actor->esSuperadmin());
        $this->assertFalse($actor->esAdministrador());
        $tablas = ['roles', 'permissions', 'model_has_roles', 'model_has_permissions', 'role_has_permissions', 'users', 'auditorias'];
        $antes = $this->inventario($tablas);
        $this->actingAs($actor)->get(route('dashboard'))->assertForbidden();
        $this->get(route('roles.index'))->assertForbidden();
        $this->get(route('permisos.index'))->assertForbidden();
        $this->assertSame($antes, $this->inventario($tablas));
        $this->assertCount(2, $actor->fresh()->roles);
    }

    public function test_listado_filtra_diferencia_personalizados_y_conserva_paginacion(): void
    {
        for ($i = 0; $i < 14; $i++) {
            Role::create(['name' => sprintf('Complementario %02d', $i), 'guard_name' => 'web']);
        }
        $this->actingAs($this->usuario('administrador'));
        $response = $this->get(route('roles.index', ['tipo' => 'personalizado', 'buscar' => 'Complementario', 'page' => 2]));
        $response->assertOk()->assertSeeText('Personalizado')->assertSeeText('Ordinario')
            ->assertSeeText('Complementario 12')->assertDontSeeText('Complementario 00')
            ->assertSee('tipo=personalizado', false)->assertSee('buscar=Complementario', false);
        $this->assertSame(14, $response->viewData('roles')->total());

        $id = $response->viewData('roles')->first()['id'];
        $filtros = ['buscar' => 'Complementario', 'tipo' => 'personalizado', 'page' => 2];
        $response->assertSee('id="rol-'.$id.'"', false)
            ->assertSee('href="'.e(route('roles.show', ['rol' => $id, ...$filtros])).'"', false);
        $this->get(route('roles.show', ['rol' => $id, ...$filtros, 'miembros_pagina' => 1]))
            ->assertOk()->assertSee('href="'.e(route('roles.index', $filtros)).'#rol-'.$id.'"', false);

        $this->get(route('roles.index', ['tipo' => 'canonico']))->assertOk()
            ->assertViewHas('roles', fn ($roles) => $roles->total() === 4);
    }

    public function test_vacios_distinguen_personalizados_y_busqueda_sin_coincidencias(): void
    {
        $this->actingAs($this->usuario('administrador'));
        $this->get(route('roles.index', ['tipo' => 'personalizado']))->assertOk()->assertSeeText('No hay roles personalizados');
        $this->get(route('roles.index', ['buscar' => 'Inexistente']))->assertOk()->assertSeeText('No se encontraron coincidencias');
    }

    public function test_filtros_invalidos_son_rechazados(): void
    {
        $this->actingAs($this->usuario('administrador'))->getJson(route('roles.index', [
            'tipo' => 'arbitrario', 'buscar' => ['incorrecto'], 'page' => 0,
        ]))->assertUnprocessable()->assertJsonValidationErrors(['tipo', 'buscar', 'page']);
    }

    public function test_detalle_vacio_es_explicito_y_no_ofrece_escrituras(): void
    {
        $rol = Role::create(['name' => 'Asistencia', 'guard_name' => 'web']);
        $this->actingAs($this->usuario('administrador'))->get(route('roles.show', $rol->id))
            ->assertOk()->assertSeeText('Este rol todavía no tiene permisos asignados.')
            ->assertSeeText('Personalizado')->assertSeeText('incluidos los inactivos')
            ->assertDontSee('action="'.route('roles.show', $rol->id).'"', false);
    }

    public function test_detalle_muestra_permisos_asociados_y_sus_restricciones(): void
    {
        $this->rol('kinesiologo')->givePermissionTo(Permission::where('name', 'like', 'historias-clinicas.%')->get());
        $response = $this->actingAs($this->usuario('superadmin'))->get(route('roles.show', $this->rol('kinesiologo')->id));
        $response->assertOk()->assertSeeText('Obligatorio')->assertSeeText('Sensible')
            ->assertSeeText('fuente de herencia: kinesiologo')->assertSeeText('No revocables')
            ->assertSeeText('habilitación profesional')->assertDontSeeText('Pendiente de herencia desde');
        $this->assertCount(3, $response->viewData('permisos'));
    }

    public function test_detalle_separa_obligatorios_adicionales_e_incidencias(): void
    {
        $rol = $this->rol('kinesiologo');
        foreach (['catalogos.consultar', 'catalogos.gestionar', 'permiso.sin.clasificar'] as $nombre) {
            Permission::query()->firstOrCreate(['name' => $nombre, 'guard_name' => 'web']);
        }
        $rol->givePermissionTo(Permission::where('guard_name', 'web')->get());

        $respuesta = $this->actingAs($this->usuario('administrador'))->get(route('roles.show', $rol->id))
            ->assertOk()
            ->assertSee('href="'.route('roles.permisos.formulario', $rol->id).'"', false)
            ->assertDontSee(route('roles.renombrar.formulario', $rol->id), false)
            ->assertDontSee(route('roles.baja.formulario', $rol->id), false);

        $documento = new \DOMDocument;
        @$documento->loadHTML('<?xml encoding="utf-8" ?>'.$respuesta->getContent());
        $xpath = new \DOMXPath($documento);

        $this->assertSame(3, $xpath->query('//section[@aria-labelledby="obligatorios-titulo"]//code')->length);
        $this->assertSame(1, $xpath->query('//section[@aria-labelledby="permisos-titulo"]//*[text()="historias-clinicas.abrir"]')->length);
        $this->assertSame(1, $xpath->query('//section[@aria-labelledby="adicionales-titulo"]//*[text()="catalogos.gestionar"]')->length);
        $this->assertSame(1, $xpath->query('//section[@aria-labelledby="incidencias-titulo"]//article[h3="permiso.sin.clasificar"]')->length);
        $this->assertSame(0, $xpath->query('//section[@aria-labelledby="adicionales-titulo"]//article[h3="permiso.sin.clasificar"]')->length);
    }

    public function test_concesion_directa_no_se_presenta_como_herencia_del_rol(): void
    {
        $profesional = $this->usuario('kinesiologo');
        $profesional->givePermissionTo(Permission::where('name', 'like', 'historias-clinicas.%')->get());
        $response = $this->actingAs($this->usuario('administrador'))->get(route('roles.show', $this->rol('kinesiologo')->id));
        $response->assertOk()->assertSeeText('Estado provisional previo al cierre de AT-10.')
            ->assertSeeText('Pendiente de herencia desde kinesiologo.')
            ->assertSeeText('Este rol todavía no tiene permisos asignados.')
            ->assertDontSeeText('Asociado a este rol; fuente de herencia: kinesiologo.');
        $this->assertTrue($response->viewData('directosClinicos'));
        $this->assertCount(0, $response->viewData('permisos'));
        $this->assertDatabaseCount('model_has_permissions', 3);
        $this->assertDatabaseCount('role_has_permissions', 0);
    }

    public function test_asociaciones_por_rol_no_ocultan_directos_residuales(): void
    {
        $this->rol('kinesiologo')->givePermissionTo(Permission::all());
        $this->usuario('kinesiologo')->givePermissionTo(Permission::all());
        $this->actingAs($this->usuario('superadmin'))->get(route('roles.show', $this->rol('kinesiologo')->id))
            ->assertOk()->assertSeeText('Estado provisional previo al cierre de AT-10.');
    }

    public function test_catalogo_interseca_definiciones_reales_y_no_inventa_reservados(): void
    {
        Permission::where('name', 'historias-clinicas.abrir')->delete();
        Permission::create(['name' => 'sin.consumidor', 'guard_name' => 'web']);
        Permission::create(['name' => 'otro.guard', 'guard_name' => 'api']);
        $response = $this->actingAs($this->usuario('administrador'))->get(route('permisos.index'));
        $response->assertOk()->assertSeeText('Permisos existentes y reconocidos: 4')
            ->assertSeeText('sin.consumidor')->assertSeeText('Incidencias de integridad')
            ->assertDontSeeText('historias-clinicas.abrir')->assertDontSeeText('otro.guard')
            ->assertSeeText('No hay permisos reservados implementados')
            ->assertSeeText('Consultar catálogos y Gestionar catálogos son delegables');
    }

    public function test_definicion_obligatoria_ausente_es_incidencia_no_herencia(): void
    {
        Permission::where('name', 'historias-clinicas.abrir')->delete();
        $this->actingAs($this->usuario('administrador'))->get(route('roles.show', $this->rol('kinesiologo')->id))
            ->assertOk()->assertSeeText('Incidencia: definición obligatoria no registrada.');
    }

    public function test_dt01_admin_ve_ordinarios_y_su_cuenta_sin_filtrar_identidades_privilegiadas(): void
    {
        $actor = $this->usuario('administrador', 'AdminPropio');
        $this->usuario('administrador', 'AdminAjenoSecreto');
        $this->usuario('superadmin', 'SuperAjenoSecreto');
        $paciente = $this->usuario('paciente', 'PacienteVisible');
        $profesional = $this->usuario('kinesiologo', 'ProfesionalVisible');
        $profesional->forceFill(['activo' => false])->save();
        $ambiguo = $this->usuario('paciente', 'CuentaPrivilegiadaMixta');
        $ambiguo->assignRole('superadmin');
        $rol = Role::create(['name' => 'Compartido', 'guard_name' => 'web']);
        foreach (User::all() as $usuario) {
            if ($usuario->id !== $actor->id) {
                $usuario->assignRole($rol);
            }
        }

        $response = $this->actingAs($actor)->get(route('roles.show', $rol->id));
        $response->assertOk()->assertSeeText('PacienteVisible')->assertSeeText('ProfesionalVisible')
            ->assertDontSeeText('AdminAjenoSecreto')->assertDontSeeText('SuperAjenoSecreto')
            ->assertDontSeeText('CuentaPrivilegiadaMixta');
        $this->assertSame(2, $response->viewData('miembros')->total());
        $this->assertSame([$paciente->id, $profesional->id], $response->viewData('miembros')->pluck('id')->all());
        $listado = $this->get(route('roles.index'));
        $this->assertSame(2, $listado->viewData('roles')->firstWhere('id', $rol->id)['usuarios_visibles']);
        $this->get(route('roles.show', $this->rol('administrador')->id))->assertOk()
            ->assertSeeText('AdminPropio')->assertDontSeeText('AdminAjenoSecreto');
        $this->get(route('roles.show', $this->rol('superadmin')->id))->assertOk()
            ->assertViewHas('miembros', fn ($miembros) => $miembros->total() === 0);
    }

    public function test_dt01_superadmin_consulta_cuentas_privilegiadas_con_paginacion(): void
    {
        $actor = $this->usuario('superadmin', 'SuperPropio');
        for ($i = 0; $i < 11; $i++) {
            $this->usuario('administrador', 'AdminVisible'.$i);
        }
        $response = $this->actingAs($actor)->get(route('roles.show', [
            'rol' => $this->rol('administrador')->id, 'miembros_pagina' => 2, 'buscar' => 'admin', 'tipo' => 'canonico', 'page' => 1,
        ]));
        $response->assertOk()->assertSeeText('AdminVisible10')->assertDontSeeText('AdminVisible0')
            ->assertSee('buscar=admin', false)->assertSee('tipo=canonico', false);
        $this->assertSame(11, $response->viewData('miembros')->total());
        $this->get(route('roles.show', $this->rol('superadmin')->id))->assertOk()->assertSeeText('SuperPropio');
    }

    public function test_recursos_ajenos_al_guard_o_inexistentes_no_exponen_datos(): void
    {
        $ajeno = Role::create(['name' => 'GuardNoAutorizado', 'guard_name' => 'api']);
        $this->actingAs($this->usuario('administrador'));
        $this->get(route('roles.show', $ajeno->id))->assertNotFound()->assertDontSeeText('GuardNoAutorizado');
        $this->get(route('roles.show', 999999))->assertNotFound();
        $this->get('/roles/no-numerico')->assertNotFound();
    }

    public function test_get_head_no_cambian_asociaciones_usuarios_ni_auditoria(): void
    {
        $actor = $this->usuario('administrador');
        $this->usuario('kinesiologo')->givePermissionTo(Permission::all());
        $tablas = ['roles', 'permissions', 'model_has_roles', 'model_has_permissions', 'role_has_permissions', 'users', 'auditorias'];
        $antes = $this->inventario($tablas);
        $this->actingAs($actor);
        foreach ($this->rutas() as $ruta) {
            $this->get($ruta)->assertOk()->assertHeader('Cache-Control', 'no-store, private');
            $this->head($ruta)->assertOk();
        }
        $this->assertSame($antes, $this->inventario($tablas));
    }

    public function test_no_se_habilitan_otras_modificaciones_ni_creacion_directa_sin_revision(): void
    {
        $this->actingAs($this->usuario('superadmin'));
        // GRP-02 incorpora POST, pero estos perfiles todavía no están conciliados y falta la revisión.
        $this->post('/roles', ['name' => 'NoCrear'])->assertForbidden();
        $this->putJson('/roles/'.$this->rol('paciente')->id, ['name' => 'NoRenombrar'])->assertForbidden();
        $this->deleteJson('/roles/'.$this->rol('paciente')->id)->assertForbidden();
        $permisos = Permission::count();
        $this->postJson('/permisos', ['name' => 'NoCrear'])->assertUnprocessable()->assertJsonValidationErrors('contexto');
        $this->assertSame($permisos, Permission::count());
        $this->assertDatabaseCount('role_operation_receipts', 0);
    }

    public function test_fallo_de_consulta_no_muestra_sql_ni_resultados_parciales(): void
    {
        $actor = $this->usuario('administrador');
        $actor->load('roles');
        $this->actingAs($actor);
        Schema::rename('roles', 'roles_no_disponibles');
        $this->get(route('roles.index'))->assertStatus(503)
            ->assertSeeText('No se pudo recuperar el listado.')
            ->assertSeeText('No se presenta un resultado parcial.')
            ->assertDontSeeText('SQLSTATE')->assertDontSeeText('roles_no_disponibles');
    }

    public function test_interfaz_escapa_denominaciones_y_tiene_navegacion_responsive(): void
    {
        $rol = Role::create(['name' => '<script>alert("rol")</script>', 'guard_name' => 'web']);
        $response = $this->actingAs($this->usuario('administrador'))->get(route('roles.index'));
        $response->assertOk()->assertDontSee($rol->name, false)->assertSee(e($rol->name), false)
            ->assertSee('scope="col"', false)->assertSee('aria-label="Tabla de roles"', false)
            ->assertSee('responsive-navigation-menu', false)->assertSee('Roles y permisos');
        $this->get(route('roles.show', $rol->id))->assertOk()->assertDontSee($rol->name, false);
    }

    public function test_formulario_conserva_filtros_con_etiquetas_y_errores_accesibles(): void
    {
        $this->actingAs($this->usuario('administrador'));
        $respuesta = $this->get(route('roles.index', ['buscar' => 'Asistencia', 'tipo' => 'personalizado']))->assertOk();
        $documento = new \DOMDocument;
        @$documento->loadHTML('<?xml encoding="utf-8" ?>'.$respuesta->getContent());
        $xpath = new \DOMXPath($documento);
        $this->assertSame(1, $xpath->query('//form[@method="GET"]//input[@id="filtro-buscar"][@name="buscar"][@value="Asistencia"]')->length);
        $this->assertSame(1, $xpath->query('//label[@for="filtro-buscar"]')->length);
        $this->assertSame(1, $xpath->query('//label[@for="filtro-tipo"]')->length);
        $this->assertSame(1, $xpath->query('//select[@id="filtro-tipo"]/option[@value="personalizado"][@selected]')->length);
        $this->from(route('roles.index'))->followingRedirects()->get(route('roles.index', ['tipo' => 'inventado']))
            ->assertOk()->assertSeeText('Revisá los filtros de consulta')->assertSeeText('Seleccioná un tipo de rol válido.')
            ->assertSee('autofocus', false)->assertSee('aria-invalid="true"', false)->assertSee('href="#filtro-tipo"', false);
        $this->from(route('roles.index'))->followingRedirects()->get(route('roles.index', ['buscar' => ['no-es-texto']]))
            ->assertOk()->assertSeeText('La búsqueda debe ser un texto.');
        $this->from(route('roles.index'))->followingRedirects()->get(route('roles.index', ['page' => 0]))
            ->assertOk()->assertSee('href="#resultados-titulo"', false);
    }

    public function test_concesion_que_colisiona_con_gate_no_sustituye_autorizacion_vigente(): void
    {
        $actor = $this->usuario('administrador');
        $actor->givePermissionTo(Permission::create(['name' => 'consultarListadoRoles', 'guard_name' => 'web']));
        $actor->load('roles');
        $this->actingAs($actor);
        DB::table('model_has_roles')->where('model_id', $actor->id)->delete();
        $this->get(route('roles.index'))->assertForbidden();
    }

    public function test_paginacion_local_espanola_en_listado_y_beneficiarios(): void
    {
        for ($i = 0; $i < 13; $i++) {
            Role::create(['name' => sprintf('Apoyo de coordinación %02d', $i), 'guard_name' => 'web']);
        }
        for ($i = 0; $i < 11; $i++) {
            $this->usuario(RoleEnum::KINESIOLOGO->value, sprintf('Profesional de prueba %02d', $i));
        }
        $this->actingAs($this->usuario(RoleEnum::SUPERADMIN->value));
        $listado = $this->get(route('roles.index', ['tipo' => 'personalizado', 'buscar' => 'Apoyo']))->assertOk();
        $detalle = $this->get(route('roles.show', $this->rol('kinesiologo')->id))->assertOk();
        $catalogo = $this->get(route('permisos.index'))->assertOk();

        foreach ([$listado, $detalle] as $respuesta) {
            $respuesta->assertSeeText('Mostrando')->assertSeeText('Página 1 de 2.')
                ->assertSeeText('Anterior')->assertSeeText('Siguiente')
                ->assertSee('aria-label="Ir a la página siguiente"', false)
                ->assertDontSeeText('Showing')->assertDontSeeText('pagination.next');
        }
        $listado->assertSee('tipo=personalizado', false)->assertSee('buscar=Apoyo', false);
        $detalle->assertSee('miembros_pagina=2', false);

        if (getenv('GRP01_EXPORTAR_VISUAL') === '1') {
            $directorio = storage_path('visual-cruda');
            if (! is_dir($directorio)) {
                mkdir($directorio, 0700, true);
            }
            foreach (['roles' => $listado, 'detalle' => $detalle, 'permisos' => $catalogo] as $nombre => $respuesta) {
                file_put_contents($directorio.'/'.$nombre.'.html', $respuesta->getContent());
            }
        }
    }

    /** GRP-V11-02-01; CA-GRP-01-02/06 y CA-GRP-03-07: reservas propias, escapadas y consulta inmutable. */
    public function test_v11_02_01_reservas_de_la_identidad_sin_escrituras(): void
    {
        $rol = Role::create(['name' => 'Coordinación vigente', 'guard_name' => 'web']);
        $ajeno = Role::create(['name' => 'Otra identidad', 'guard_name' => 'web']);
        app(ConciliarIdentidadRolesService::class)->ejecutar([
            $rol->id => ['<b>Anterior reservado</b>'], $ajeno->id => ['Reserva ajena secreta'],
        ], true);
        $antes = $this->inventario(['roles', 'role_name_reservations', 'role_module_state', 'role_operation_receipts', 'permissions', 'model_has_roles', 'model_has_permissions', 'role_has_permissions', 'users', 'auditorias']);
        foreach (['administrador', 'superadmin'] as $nombre) {
            $actor = $this->usuario($nombre);
            $previo = $this->inventario(['roles', 'role_name_reservations', 'role_module_state', 'role_operation_receipts', 'permissions', 'model_has_roles', 'model_has_permissions', 'role_has_permissions', 'users', 'auditorias']);
            $this->actingAs($actor)->get(route('roles.show', $rol->id))->assertOk()
                ->assertSeeText('Denominaciones reservadas para esta identidad')->assertSeeText('Coordinación vigente')
                ->assertSee(e('<b>Anterior reservado</b>'), false)->assertDontSee('<b>Anterior reservado</b>', false)
                ->assertDontSeeText('Reserva ajena secreta');
            $this->assertSame($previo, $this->inventario(array_keys($previo)));
        }
        $this->assertSame($antes['role_name_reservations'], $this->inventario(['role_name_reservations'])['role_name_reservations']);
    }

    /** GRP-V11-02-01: el esquema anterior sin reservas mantiene la consulta informativa. */
    public function test_v11_02_01_detalle_sin_tabla_de_reservas(): void
    {
        Schema::drop('role_name_reservations');
        $this->actingAs($this->usuario('administrador'))->get(route('roles.show', $this->rol('paciente')->id))
            ->assertOk()->assertDontSeeText('Denominaciones reservadas para esta identidad');
        $this->assertDatabaseCount('auditorias', 0);
    }

    private function usuario(string $rol, string $nombre = 'CuentaPrueba'): User
    {
        $usuario = User::factory()->create(['name' => $nombre, 'apellido' => 'Sintetico']);
        $usuario->assignRole($this->rol($rol));

        return $usuario;
    }

    private function rol(string $nombre): Role
    {
        return Role::query()->where('name', $nombre)->where('guard_name', 'web')->firstOrFail();
    }

    private function rutas(): array
    {
        return [route('roles.index'), route('roles.show', $this->rol('paciente')->id), route('permisos.index')];
    }

    private function inventario(array $tablas): array
    {
        $resultado = [];
        foreach ($tablas as $tabla) {
            $filas = DB::table($tabla)->get()->map(fn ($fila) => json_encode($fila, JSON_THROW_ON_ERROR))->sort()->values()->all();
            $resultado[$tabla] = $filas;
        }

        return $resultado;
    }
}
