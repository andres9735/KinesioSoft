<?php

namespace Tests\Unit\Certificacion;

use App\Models\User;
use Illuminate\Database\MySqlConnection;
use PDO;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Integration\Certificacion\Support\ConexionCertificacion;
use Tests\Integration\Certificacion\Support\GuardasCertificacion;
use Tests\Integration\Certificacion\Support\RegistroFixtures;

final class DesasociacionPropiaCertificacionTest extends TestCase
{
    private const SQL = 'delete from `model_has_roles` where `model_has_roles`.`model_id` = ? and `model_type` = ?';

    public function test_detach_calificado_solo_de_usuario_propio_revierte_con_el_exterior(): void
    {
        $compilerPdo = $this->createMock(PDO::class);
        $compilerPdo->method('quote')->willReturnCallback(fn ($value) => "'".str_replace("'", "''", $value)."'");
        $compilerPdo->expects($this->never())->method('prepare');
        $compiler = new MySqlConnection($compilerPdo, 'kinesiosoftcert');
        $observadas = [];
        $compiler->beforeExecuting(function ($sql, $values) use (&$observadas): void {
            $observadas[] = [$sql, $values];
        });
        $compiler->pretend(fn ($db) => $db->table('model_has_roles')->where('model_has_roles.model_id', 1)->where('model_type', User::class)->delete());
        $this->assertSame([[self::SQL, [1, User::class]]], $observadas);
        $pdo = new PDO('sqlite::memory:');
        $pdo->exec('CREATE TABLE model_has_roles (role_id INTEGER, model_id INTEGER, model_type TEXT)');
        $stmt = $pdo->prepare('INSERT INTO model_has_roles VALUES (10,?,?)');
        foreach ([1, 99] as $id) {
            $stmt->execute([$id, User::class]);
        }
        $antes = $pdo->query('SELECT * FROM model_has_roles ORDER BY model_id')->fetchAll(PDO::FETCH_ASSOC);
        $registry = new RegistroFixtures;
        $registry->registrar('users', 1);
        $connection = new ConexionCertificacion($pdo, ['name' => 'cert'], fn () => null, $registry);
        $connection->beginTransaction();
        try {
            $this->assertSame(1, $connection->delete(self::SQL, [1, User::class]));
            $this->assertSame(1, (int) $pdo->query('SELECT COUNT(*) FROM model_has_roles WHERE model_id=99')->fetchColumn());
        } finally {
            $connection->rollBack();
        }
        $this->assertSame($antes, $pdo->query('SELECT * FROM model_has_roles ORDER BY model_id')->fetchAll(PDO::FETCH_ASSOC));
    }

    public static function ajenos(): array
    {
        return [['id'], ['tipo'], ['extra'], ['calificacion'], ['or'], ['sin-transaccion']];
    }

    public function test_detach_calificado_compartido_exige_capacidad_y_rollback(): void
    {
        $sql = 'delete from `role_has_permissions` where `role_has_permissions`.`role_id` = ?';
        $pdo = new PDO('sqlite::memory:');
        $pdo->exec('CREATE TABLE role_has_permissions (role_id INTEGER, permission_id INTEGER)');
        $pdo->exec('INSERT INTO role_has_permissions VALUES (10,1),(99,2)');
        $antes = $pdo->query('SELECT * FROM role_has_permissions ORDER BY role_id')->fetchAll(PDO::FETCH_ASSOC);
        $registry = new RegistroFixtures(true);
        $registry->autorizarComposicionCompartida('MDB-06', true, 10, [1]);
        $connection = new ConexionCertificacion($pdo, ['name' => 'cert'], fn () => null, $registry);
        $connection->beginTransaction();
        try {
            $this->assertSame(1, $connection->delete($sql, [10]));
            $this->assertSame(1, (int) $pdo->query('SELECT COUNT(*) FROM role_has_permissions WHERE role_id=99')->fetchColumn());
            foreach ([[99], [10, 99]] as $bindings) {
                try {
                    $registry->validar($sql, $bindings);
                    $this->fail('No admitir identidades o parámetros ajenos a la plantilla.');
                } catch (RuntimeException) {
                    $this->addToAssertionCount(1);
                }
            }
        } finally {
            $connection->rollBack();
            $registry->cerrarComposicionCompartida();
        }
        $this->assertSame($antes, $pdo->query('SELECT * FROM role_has_permissions ORDER BY role_id')->fetchAll(PDO::FETCH_ASSOC));
        $this->expectException(RuntimeException::class);
        $registry->validar($sql, [10]);
    }

    #[DataProvider('ajenos')]
    public function test_no_habilita_desasociar_otros_recursos_ni_otra_forma_sql(string $variant): void
    {
        $registry = new RegistroFixtures;
        $registry->registrar('users', 1);
        $sql = self::SQL;
        $bindings = [1, User::class];
        if ($variant === 'id') {
            $bindings[0] = 99;
        }
        if ($variant === 'tipo') {
            $bindings[1] = 'OtroModelo';
        }
        if ($variant === 'extra') {
            $bindings[] = 1;
        }
        if ($variant === 'calificacion') {
            $sql = str_replace('`model_has_roles`.`model_id`', '`users`.`id`', $sql);
        }
        if ($variant === 'or') {
            $sql .= ' or 1=1';
        }
        $this->expectException(RuntimeException::class);
        if ($variant === 'sin-transaccion') {
            GuardasCertificacion::sql($sql, false, $bindings, $registry);
        } else {
            $registry->validar($sql, $bindings);
        }
    }
}
