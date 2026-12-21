<?php

namespace Tests\Feature\RolesPermisos;

use App\Enums\RoleEnum;
use App\Models\Kinesiologa;
use App\Models\Role;
use App\Models\User;
use App\Services\RolesPermisos\ConciliarIdentidadRolesService;
use App\Services\RolesPermisos\ResolverPermisosEfectivos;
use App\Services\RolesPermisos\TransicionarPermisosClinicosService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Spatie\Permission\Models\Permission;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class TransicionPermisosClinicosTest extends TestCase
{
    use RefreshDatabase;

    private User $actor;

    private array $profesionales = [];

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Mail::fake();
        Queue::fake();
        if (DB::getDriverName() !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:' || \PDO::getAvailableDrivers() !== ['sqlite']) {
            throw new \LogicException('La transición se ensaya exclusivamente en SQLite en memoria.');
        }
        foreach (RoleEnum::cases() as $rol) {
            Role::create(['name' => $rol->value, 'guard_name' => 'web']);
        }
        foreach (['consultar', 'abrir', 'revisar'] as $accion) {
            Permission::findOrCreate('historias-clinicas.'.$accion, 'web');
        }
        app(ConciliarIdentidadRolesService::class)->ejecutar([], true);
        $this->actor = User::factory()->create();
        $this->actor->assignRole('superadmin');
        foreach (range(1, 5) as $numero) {
            $usuario = User::factory()->create();
            $usuario->assignRole('kinesiologo');
            Kinesiologa::create(['user_id' => $usuario->id]);
            $usuario->givePermissionTo(Permission::where('name', 'like', 'historias-clinicas.%')->get());
            $this->profesionales[] = $usuario;
        }
    }

    public function test_preflight_sin_escrituras_y_transicion_con_verificacion_separada(): void
    {
        $servicio = app(TransicionarPermisosClinicosService::class);
        $inventario = $servicio->inventariar($this->actor);
        $this->assertDatabaseCount('model_has_permissions', 15);
        $this->assertDatabaseCount('role_has_permissions', 0);
        $this->assertDatabaseCount('auditorias', 0);
        // El archivo JSON del operador debe poder realizar el mismo recorrido.
        $inventario = json_decode(json_encode($inventario, JSON_THROW_ON_ERROR), true, 32, JSON_THROW_ON_ERROR);
        $resultado = $servicio->aplicar($this->actor, $inventario);
        $this->assertSame('herencia_pendiente_verificacion', $resultado['phase']);
        $this->assertSame($resultado, $servicio->aplicar($this->actor, $inventario));
        $this->assertDatabaseCount('model_has_permissions', 0);
        $this->assertDatabaseCount('role_has_permissions', 3);
        $this->assertDatabaseCount('auditorias', 1);
        foreach ($this->profesionales as $usuario) {
            $this->assertSame(['historias-clinicas.abrir', 'historias-clinicas.consultar', 'historias-clinicas.revisar'],
                app(ResolverPermisosEfectivos::class)->permisos(app(ResolverPermisosEfectivos::class)->rol($usuario)));
        }
        $verificado = $servicio->verificar($this->actor, $inventario);
        $this->assertSame('herencia_activa', $verificado['phase']);
        $this->assertSame($verificado, $servicio->verificar($this->actor, $inventario));
        $this->assertDatabaseCount('auditorias', 2);
        $this->assertDatabaseCount('role_operation_receipts', 2);
        $this->profesionales[0]->givePermissionTo('catalogos.consultar');
        $this->assertFalse(app(ResolverPermisosEfectivos::class)->permite($this->profesionales[0], 'catalogos.consultar'));
        $this->profesionales[0]->givePermissionTo('historias-clinicas.consultar');
        Role::findByName('kinesiologo', 'web')->revokePermissionTo('historias-clinicas.consultar');
        $this->assertFalse(app(ResolverPermisosEfectivos::class)->permite($this->profesionales[0], 'historias-clinicas.consultar'));
    }

    public function test_inventario_desactualizado_no_retira_concesiones(): void
    {
        $servicio = app(TransicionarPermisosClinicosService::class);
        $inventario = $servicio->inventariar($this->actor);
        $this->profesionales[0]->givePermissionTo('catalogos.consultar');
        try {
            $servicio->aplicar($this->actor, $inventario);
            $this->fail('Debió rechazar un inventario distinto.');
        } catch (HttpException $error) {
            $this->assertSame(409, $error->getStatusCode());
        }
        $this->assertDatabaseCount('model_has_permissions', 16);
        $this->assertDatabaseCount('role_has_permissions', 0);
        $this->assertDatabaseCount('auditorias', 0);
    }

    public function test_fallo_auditoria_revierte_transicion_completa(): void
    {
        $servicio = app(TransicionarPermisosClinicosService::class);
        $inventario = $servicio->inventariar($this->actor);
        DB::unprepared("CREATE TEMP TRIGGER fallo_transicion BEFORE INSERT ON auditorias BEGIN SELECT RAISE(ABORT, 'fallo_transicion_simulado'); END");
        try {
            $servicio->aplicar($this->actor, $inventario);
            $this->fail('Debió revertir.');
        } catch (QueryException $error) {
            $this->assertStringContainsString('fallo_transicion_simulado', $error->getMessage());
        } finally {
            DB::unprepared('DROP TRIGGER fallo_transicion');
        }
        $this->assertDatabaseCount('model_has_permissions', 15);
        $this->assertDatabaseCount('role_has_permissions', 0);
        $this->assertDatabaseCount('role_operation_receipts', 0);
        $this->assertDatabaseHas('role_module_state', ['phase' => 'identidades_preparadas']);
    }

    public function test_verificacion_fallida_no_activa_y_no_restaura_directos(): void
    {
        $servicio = app(TransicionarPermisosClinicosService::class);
        $inventario = $servicio->inventariar($this->actor);
        $servicio->aplicar($this->actor, $inventario);
        $this->profesionales[0]->givePermissionTo('historias-clinicas.consultar');
        try {
            $servicio->verificar($this->actor, $inventario);
            $this->fail('No debe activar con residuales.');
        } catch (HttpException $error) {
            $this->assertSame(409, $error->getStatusCode());
        }
        $this->assertDatabaseHas('role_module_state', ['phase' => 'herencia_pendiente_verificacion']);
        $this->assertDatabaseCount('model_has_permissions', 1);
    }
}
