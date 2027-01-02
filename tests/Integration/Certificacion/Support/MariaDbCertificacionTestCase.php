<?php

namespace Tests\Integration\Certificacion\Support;

use App\Models\Role;
use App\Models\User;
use App\Services\RolesPermisos\EstadoGestionRoles;
use App\Services\RolesPermisos\NormalizarDenominacionRol;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use PDO;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\Integration\Certificacion\ConfigurarPermisosMariaDbTest;
use Tests\Integration\Certificacion\ConsultarRolesMariaDbTest;
use Tests\Integration\Certificacion\CrearRolesMariaDbTest;
use Tests\Integration\Certificacion\IdentidadesRolesMariaDbTest;
use Tests\Integration\Certificacion\SustituirRolMariaDbTest;
use Tests\TestCase;

abstract class MariaDbCertificacionTestCase extends TestCase
{
    use DatabaseTransactions;
    use FixturesTransaccionalesGrp;

    protected array $connectionsToTransact = ['cert'];

    protected string $namespaceFixture;

    private ?PDO $pdoCertificacion = null;

    private ?array $estadoInicial = null;

    final public function createApplication(): Application
    {
        $seleccion = ContextoCertificacion::seleccion();
        SeleccionCertificacion::exigirEjecutable($seleccion);
        if (static::class !== $seleccion['clase'] || $this->name() !== $seleccion['metodo'] || ($seleccion['dataset'] !== null && $this->dataName() !== $seleccion['dataset'])) {
            throw new RuntimeException('Certificación: test ejecutado distinto de la selección validada.');
        }
        $traits = class_uses_recursive(static::class);
        if (! in_array(static::class, [ConsultarRolesMariaDbTest::class, CrearRolesMariaDbTest::class, IdentidadesRolesMariaDbTest::class, ConfigurarPermisosMariaDbTest::class, SustituirRolMariaDbTest::class], true)
            || array_intersect([RefreshDatabase::class, DatabaseMigrations::class, DatabaseTruncation::class], $traits) !== []) {
            throw new RuntimeException('Certificación: clase o trait no autorizado.');
        }
        $app = ContextoCertificacion::aplicacion();
        $this->pdoCertificacion = $app['db']->connection()->getPdo();

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp(); // DatabaseTransactions comienza aquí, después del preflight de createApplication.
        $this->withoutVite();
        Mail::fake();
        Notification::fake();
        Queue::fake();
        Http::preventStrayRequests();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->namespaceFixture = 'GRP-'.bin2hex(random_bytes(8));
        if (ContextoCertificacion::seleccion()['estadoEsquema'] !== 'A') {
            $this->estadoInicial = $this->pdoCertificacion->query('SELECT id,phase,revision FROM kinesiosoftcert.role_module_state ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
        }
        $this->assertSame('mysql', $this->pdoCertificacion->getAttribute(PDO::ATTR_DRIVER_NAME));
        if (in_array(ContextoCertificacion::seleccion()['caso'], ['MDB-02', 'MDB-06', 'MDB-07'], true)) {
            app(EstadoGestionRoles::class)->exigir();
            app(EstadoGestionRoles::class)->verificarReservas();
        }
        $this->assertTrue($this->pdoCertificacion->inTransaction());
        $this->assertSame(1, app('db')->connection()->transactionLevel());
    }

    protected function tearDown(): void
    {
        try {
            if ($this->app && $this->pdoCertificacion?->inTransaction()) {
                app(PermissionRegistrar::class)->forgetCachedPermissions();
                Mail::assertNothingSent();
                Notification::assertNothingSent();
                Queue::assertNothingPushed();
            }
        } finally {
            try {
                parent::tearDown(); // rollback y desconexión de DatabaseTransactions, aun ante una aserción fallida.
            } finally {
                // Si el teardown de Laravel falla, nunca se confirma una transacción pendiente.
                if ($this->pdoCertificacion?->inTransaction()) {
                    $this->pdoCertificacion->rollBack();
                    throw new RuntimeException('Certificación: se necesitó rollback de emergencia.');
                }
            }
        }
        $idsNuevos = ContextoCertificacion::fixtures()->ids();
        if ($this->pdoCertificacion !== null) {
            foreach ($idsNuevos as $tabla => $ids) {
                $this->assertSame(0, $this->contarIds($tabla, 'id', $ids), 'Un fixture no debe sobrevivir al rollback.');
            }
            foreach (['model_has_roles', 'model_has_permissions'] as $tabla) {
                $this->assertSame(0, $this->contarIds($tabla, 'model_id', $idsNuevos['users'] ?? []));
            }
            $this->assertSame(0, $this->contarIds('model_has_roles', 'role_id', $idsNuevos['roles'] ?? []));
            $this->assertSame(0, $this->contarIds('model_has_permissions', 'permission_id', $idsNuevos['permissions'] ?? []));
            $this->assertSame(0, $this->contarIds('role_has_permissions', 'role_id', $idsNuevos['roles'] ?? []));
            $this->assertSame(0, $this->contarIds('role_has_permissions', 'permission_id', $idsNuevos['permissions'] ?? []));
        }
        if ($this->estadoInicial !== null) {
            $this->assertSame($this->estadoInicial, $this->pdoCertificacion->query('SELECT id,phase,revision FROM kinesiosoftcert.role_module_state ORDER BY id')->fetchAll(PDO::FETCH_ASSOC));
        }
        if ($this->pdoCertificacion !== null) {
            foreach ($this->composicionesIniciales as $rol => $antes) {
                $q = $this->pdoCertificacion->prepare('SELECT * FROM kinesiosoftcert.role_has_permissions WHERE role_id=? ORDER BY permission_id');
                $q->execute([$rol]);
                $this->assertSame($antes, $q->fetchAll(PDO::FETCH_ASSOC), 'La composición compartida debe restaurarse por rollback.');
            }
            if (in_array(ContextoCertificacion::seleccion()['caso'], ['MDB-06', 'MDB-07'], true)) {
                $this->assertSame(0, $this->contarIds('kinesiologa_especialidad', 'kinesiologa_id', $idsNuevos['kinesiologas'] ?? []));
                $this->assertSame(0, $this->contarIds('revisiones_enlace_asistencia_turno', 'turno_id', $idsNuevos['turnos'] ?? []));
            }
            $this->registroCert()->cerrarComposicionCompartida();
            ContextoCertificacion::limpiezaVerificada();
        }
        $this->pdoCertificacion = null;
    }

    protected function rolCanonico(string $nombre): Role
    {
        $this->exigirTransaccion();

        $rol = Role::firstOrCreate(['name' => $nombre, 'guard_name' => 'web']);
        if ($rol->wasRecentlyCreated) {
            $this->registrarIdFixture('roles', $rol->id);
            $this->reservarNombrePropio($rol);
        }

        return $rol;
    }

    protected function rolPropio(string $sufijo = 'Rol'): Role
    {
        $this->exigirTransaccion();

        $rol = Role::create(['name' => $this->namespaceFixture.'-'.$sufijo, 'guard_name' => 'web']);
        $this->registrarIdFixture('roles', $rol->id);
        $this->reservarNombrePropio($rol);

        return $rol;
    }

    protected function permisoPropio(): Permission
    {
        $this->exigirTransaccion();

        $permiso = Permission::create(['name' => $this->namespaceFixture.'.consulta', 'guard_name' => 'web']);
        $this->registrarIdFixture('permissions', $permiso->id);

        return $permiso;
    }

    protected function permisoClinico(string $operacion): Permission
    {
        $this->exigirTransaccion();
        $permiso = Permission::firstOrCreate(['name' => 'historias-clinicas.'.$operacion, 'guard_name' => 'web']);
        if ($permiso->wasRecentlyCreated) {
            $this->registrarIdFixture('permissions', $permiso->id);
        }

        return $permiso;
    }

    protected function registrarIdFixture(string $tabla, int|string $id): void
    {
        if (! in_array($tabla, $this->registroCert()->tablasId(), true)) {
            throw new RuntimeException('Certificación: registro de fixture fuera del alcance.');
        }
        ContextoCertificacion::fixtures()->registrar($tabla, $id);
    }

    protected function usuarioPropio(string $rol, string $sufijo = 'Actor'): User
    {
        $this->exigirTransaccion();
        $usuario = User::factory()->create([
            'name' => $this->namespaceFixture.'-'.$sufijo, 'apellido' => 'Sintetico',
            'email' => strtolower($this->namespaceFixture.'-'.bin2hex(random_bytes(5))).'@example.invalid',
            'remember_token' => null,
        ]);
        $this->registrarIdFixture('users', $usuario->id);
        $usuario->assignRole($this->rolCanonico($rol));

        return $usuario;
    }

    private function reservarNombrePropio(Role $rol): void
    {
        if (ContextoCertificacion::seleccion()['estadoEsquema'] === 'A') {
            return;
        }
        $n = app(NormalizarDenominacionRol::class)->normalizar($rol->name);
        DB::table('role_name_reservations')->insert(['role_id' => $rol->id, 'denomination' => $n['nombre'],
            'normalized_key' => $n['clave'], 'normalizer_version' => $n['version'], 'registered_at' => now()]);
    }

    private function exigirTransaccion(): void
    {
        ContextoCertificacion::validarAplicacion($this->app);
        if (! $this->pdoCertificacion?->inTransaction() || app('db')->connection()->transactionLevel() !== 1) {
            throw new RuntimeException('Certificación: fixtures sin transacción exterior.');
        }
    }

    protected function registroCert(): RegistroFixtures
    {
        return ContextoCertificacion::fixtures();
    }

    protected function autorizarCompartidoCert(): bool
    {
        return ContextoCertificacion::rolCompartidoAutorizado();
    }

    protected function comprobarIndiceReserva(): void
    {
        $filas = $this->pdoCertificacion->query("SELECT INDEX_NAME,COLUMN_NAME,SUB_PART,NON_UNIQUE FROM information_schema.STATISTICS WHERE TABLE_SCHEMA='kinesiosoftcert' AND TABLE_NAME='role_name_reservations' AND INDEX_NAME='role_name_reservations_normalized_key_unique' ORDER BY SEQ_IN_INDEX")->fetchAll(PDO::FETCH_ASSOC);
        $this->assertCount(1, $filas);
        $this->assertSame('normalized_key', $filas[0]['COLUMN_NAME']);
        $this->assertNull($filas[0]['SUB_PART']);
        $this->assertSame(0, (int) $filas[0]['NON_UNIQUE']);
    }

    private function contarIds(string $tabla, string $columna, array $ids): int
    {
        if ($ids === []) {
            return 0;
        }
        // Tablas/columnas proceden únicamente de las listas cerradas de este arnés.
        // No se cargan ni se enumeran filas históricas para comprobar el rollback.
        $consulta = $this->pdoCertificacion->prepare('SELECT COUNT(*) FROM kinesiosoftcert.`'.$tabla.'` WHERE `'.$columna.'` IN ('.implode(',', array_fill(0, count($ids), '?')).')');
        $consulta->execute($ids);

        return (int) $consulta->fetchColumn();
    }
}
