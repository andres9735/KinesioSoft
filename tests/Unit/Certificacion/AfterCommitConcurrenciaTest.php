<?php

namespace Tests\Unit\Certificacion;

use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Database\DatabaseServiceProvider;
use Illuminate\Events\Dispatcher;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Facade;
use PDO;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use RuntimeException;
use Tests\Integration\Certificacion\Support\Concurrencia\ConexionConcurrencia;
use Tests\Integration\Certificacion\Support\Concurrencia\DiarioTransaccion;
use Tests\Integration\Certificacion\Support\Concurrencia\EntornoConcurrencia;
use Tests\Integration\Certificacion\Support\Concurrencia\GestorConcurrencia;
use Tests\Integration\Certificacion\Support\Concurrencia\PlanConcurrencia;
use Tests\Integration\Certificacion\Support\Concurrencia\RegistroEnsayo;
use Tests\Integration\Certificacion\Support\RegistroFixtures;

final class AfterCommitConcurrenciaTest extends TestCase
{
    private array $previos;

    private $appAnterior;

    private $containerAnterior;

    protected function setUp(): void
    {
        $this->assertSame(['sqlite'], PDO::getAvailableDrivers());
        $this->appAnterior = Facade::getFacadeApplication();
        $this->containerAnterior = Container::getInstance();
        foreach (['directorio', 'password'] as $name) {
            $this->previos[$name] = (new ReflectionProperty(EntornoConcurrencia::class, $name))->getValue();
        }
        // Sólo el contexto estático de aislamiento es sintético; se ejecutan las guardas reales.
        (new ReflectionProperty(EntornoConcurrencia::class, 'directorio'))->setValue(null, getenv('BM3C_OFFLINE_AREA'));
        (new ReflectionProperty(EntornoConcurrencia::class, 'password'))->setValue(null, 'SINTETICO_SIN_CUENTA_REAL');
    }

    protected function tearDown(): void
    {
        DB::clearResolvedInstance('db');
        Facade::setFacadeApplication($this->appAnterior);
        Container::setInstance($this->containerAnterior);
        foreach ($this->previos as $name => $value) {
            (new ReflectionProperty(EntornoConcurrencia::class, $name))->setValue(null, $value);
        }
    }

    private function crear(): array
    {
        $dir = getenv('BM3C_OFFLINE_AREA').'/aftercommit-'.bin2hex(random_bytes(8));
        mkdir($dir, 0700);
        $app = new Application(dirname(__DIR__, 3));
        $app->useBootstrapPath($dir.'/bootstrap');
        $app->instance('env', 'testing');
        // La configuración declarada sigue pasando las guardas cert. El PDO inyectado es SQLite.
        $app->instance('config', new Repository([
            'app' => ['env' => 'testing'],
            'database' => ['default' => 'cert', 'connections' => ['cert' => [
                'name' => 'cert', 'driver' => 'mysql', 'host' => '127.0.0.1', 'port' => 3307,
                'database' => 'kinesiosoftcert', 'username' => 'kscertrun', 'password' => 'SINTETICO_SIN_CUENTA_REAL', 'engine' => 'InnoDB',
            ]]],
            'cache' => ['default' => 'array'], 'session' => ['driver' => 'array'],
            'queue' => ['default' => 'sync'], 'mail' => ['default' => 'array'],
            'permission' => ['cache' => ['store' => 'array']], 'logging' => ['default' => 'null'],
        ]));
        $app->instance('events', new Dispatcher($app));
        $app->register(DatabaseServiceProvider::class);
        $pdo = new PdoAfterCommitObservado($dir);
        $this->assertSame('', $pdo->query('PRAGMA database_list')->fetch(PDO::FETCH_ASSOC)['file']);
        foreach (PlanConcurrencia::TABLAS as $table) {
            $pdo->exec('CREATE TABLE `'.$table.'` (id INTEGER PRIMARY KEY'.($table === 'role_module_state' ? ', revision INTEGER' : '').')');
        }
        $pdo->exec('INSERT INTO role_module_state VALUES (1,5)');
        $pdo->exec('INSERT INTO users VALUES (1)');
        $registry = new RegistroFixtures;
        $registry->registrar('users', 1);
        $connection = new ConexionConcurrencia($pdo, ['name' => 'cert'], fn () => EntornoConcurrencia::validarAplicacion($app),
            $registry, 'BMC3-0123456789abcdef-a', RegistroEnsayo::callback($dir, 'C'));
        $connection->habilitarEscrituras();
        $manager = new GestorConcurrencia($app, $connection);
        $app->instance('db', $manager);
        $result = compact('app', 'pdo', 'connection', 'manager', 'dir');
        $this->usar($result);

        return $result;
    }

    private function usar(array $context): void
    {
        Container::setInstance($context['app']);
        Facade::setFacadeApplication($context['app']);
        DB::swap($context['manager']);
    }

    private function modificar(array $c): void
    {
        // Se simula únicamente el resultado de FOR UPDATE, que SQLite no implementa.
        (new ReflectionProperty($c['connection'], 'revisionBloqueada'))->setValue($c['connection'], 5);
        (new ReflectionProperty($c['connection'], 'antesMutacion'))->setValue($c['connection'], DiarioTransaccion::huellas($c['pdo']));
        DB::update('update `role_module_state` set `revision` = ? where `id` = ?', [6, 1]);
    }

    private function estados(array $c): array
    {
        return array_map(fn ($p) => DiarioTransaccion::leer($p)['etapa'], glob($c['dir'].'/ids-*.json'));
    }

    public function test_db_transaction_ejecuta_callback_una_vez_despues_del_commit_y_diario(): void
    {
        $c = $this->crear();
        $seen = [];
        DB::transaction(function () use ($c, &$seen): void {
            $this->modificar($c);
            $this->assertCount(1, $c['app']['db.transactions']->getPendingTransactions());
            DB::afterCommit(function () use ($c, &$seen): void {
                $seen[] = [(int) $c['pdo']->query('SELECT revision FROM role_module_state')->fetchColumn(), $c['pdo']->inTransaction(), DB::transactionLevel()];
                $this->assertContains('COMMIT_CONFIRMADO', $this->estados($c));
            });
            $this->assertSame([], $seen);
        });
        $this->assertSame([[6, false, 0]], $seen);
        $this->assertSame(['COMMIT_SOLICITADO'], $c['pdo']->antesDelCommit);
        $this->assertSame(['OPERACION_PREPARADA', 'COMMIT_SOLICITADO', 'COMMIT_CONFIRMADO'], $this->estados($c));
        $this->assertCount(0, $c['app']['db.transactions']->getPendingTransactions());
    }

    public function test_rollback_no_ejecuta_callback_ni_confirma_datos(): void
    {
        $c = $this->crear();
        $calls = 0;
        try {
            DB::transaction(function () use ($c, &$calls): void {
                $this->modificar($c);
                DB::afterCommit(function () use (&$calls): void {
                    $calls++;
                });
                throw new RuntimeException('Rollback sintetico.');
            });
        } catch (RuntimeException) {
        }
        $this->assertSame(0, $calls);
        $this->assertSame(5, (int) $c['pdo']->query('SELECT revision FROM role_module_state')->fetchColumn());
        $this->assertSame(0, DB::transactionLevel());
        $this->assertContains('TRANSACCION_REVERTIDA', $this->estados($c));
        $this->assertCount(0, $c['app']['db.transactions']->getPendingTransactions());
    }

    public function test_savepoints_difieren_callbacks_y_descartan_solo_el_revertido(): void
    {
        $c = $this->crear();
        $seen = [];
        DB::transaction(function () use ($c, &$seen): void {
            $this->modificar($c);
            DB::afterCommit(function () use (&$seen): void {
                $seen[] = 'exterior';
            });
            DB::transaction(function () use (&$seen): void {
                $this->assertSame(2, DB::transactionLevel());
                DB::afterCommit(function () use (&$seen): void {
                    $seen[] = 'interior';
                });
            });
            try {
                DB::transaction(function () use (&$seen): void {
                    DB::afterCommit(function () use (&$seen): void {
                        $seen[] = 'descartado';
                    });
                    throw new RuntimeException('Revertir savepoint sintetico.');
                });
            } catch (RuntimeException) {
            }
            $this->assertSame([], $seen);
            $this->assertSame(1, DB::transactionLevel());
        });
        sort($seen);
        $this->assertSame(['exterior', 'interior'], $seen);
        $this->assertSame(1, count(array_filter($this->estados($c), fn ($s) => $s === 'COMMIT_CONFIRMADO')));
    }

    public function test_dos_gestores_independientes_no_comparten_callbacks(): void
    {
        $a = $this->crear();
        $b = $this->crear();
        $this->assertNotSame($a['app']['db.transactions'], $b['app']['db.transactions']);
        $seen = [];
        $this->usar($a);
        DB::beginTransaction();
        $this->modificar($a);
        DB::afterCommit(function () use (&$seen): void {
            $seen[] = 'A';
        });
        $this->usar($b);
        DB::beginTransaction();
        $this->modificar($b);
        DB::afterCommit(function () use (&$seen): void {
            $seen[] = 'B';
        });
        $this->usar($a);
        DB::rollBack();
        $this->assertSame([], $seen);
        $this->usar($b);
        DB::commit();
        $this->assertSame(['B'], $seen);
        $this->assertSame(5, (int) $a['pdo']->query('SELECT revision FROM role_module_state')->fetchColumn());
        $this->assertSame(6, (int) $b['pdo']->query('SELECT revision FROM role_module_state')->fetchColumn());
    }

    public function test_fallo_callback_no_se_confunde_con_rollback_ni_commit_incierto(): void
    {
        $c = $this->crear();
        $calls = 0;
        try {
            DB::transaction(function () use ($c, &$calls): void {
                $this->modificar($c);
                DB::afterCommit(function () use (&$calls): void {
                    $calls++;
                    throw new RuntimeException('Fallo posterior sintetico.');
                });
            });
            $this->fail('El error del callback debe propagarse.');
        } catch (RuntimeException $e) {
            $this->assertSame('Fallo posterior sintetico.', $e->getMessage());
        }
        $this->assertSame(1, $calls);
        $this->assertFalse($c['pdo']->inTransaction());
        $this->assertSame(6, (int) $c['pdo']->query('SELECT revision FROM role_module_state')->fetchColumn());
        $this->assertSame(['OPERACION_PREPARADA', 'COMMIT_SOLICITADO', 'COMMIT_CONFIRMADO'], $this->estados($c));
        $this->assertSame(0, DB::transactionLevel());
    }

    public static function operacionesProhibidas(): array
    {
        return [['otra'], ['reconnect']];
    }

    #[DataProvider('operacionesProhibidas')]
    public function test_configuracion_nativa_no_habilita_conexiones_adicionales(string $operation): void
    {
        $this->crear();
        $this->expectException(RuntimeException::class);
        $operation === 'otra' ? DB::connection('otra') : DB::reconnect();
    }
}
final class PdoAfterCommitObservado extends PDO
{
    public array $antesDelCommit = [];

    public function __construct(private string $dir)
    {
        parent::__construct('sqlite::memory:');
    }

    public function commit(): bool
    {
        $files = glob($this->dir.'/ids-C-*.json');
        sort($files, SORT_STRING);
        $record = DiarioTransaccion::leer(end($files));
        if ($record['etapa'] !== 'COMMIT_SOLICITADO' || ! $this->inTransaction()) {
            throw new RuntimeException('PDO no puede confirmar sin diario previo valido.');
        }
        $this->antesDelCommit[] = $record['etapa'];

        return parent::commit();
    }
}
