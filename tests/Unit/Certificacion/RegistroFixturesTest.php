<?php

namespace Tests\Unit\Certificacion;

use App\Models\User;
use PDO;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Integration\Certificacion\Support\ConexionCertificacion;
use Tests\Integration\Certificacion\Support\GuardasCertificacion as G;
use Tests\Integration\Certificacion\Support\RegistroFixtures;

final class RegistroFixturesTest extends TestCase
{
    public function test_conexion_captura_ids_y_no_toca_recursos_ajenos(): void
    {
        $this->assertSame(['sqlite'], PDO::getAvailableDrivers());
        $pdo = new PDO('sqlite::memory:');
        $pdo->exec('CREATE TABLE roles (id INTEGER PRIMARY KEY, name TEXT)');
        $pdo->exec("INSERT INTO roles VALUES (9, 'Historia sintetica')");
        $r = new RegistroFixtures;
        $c = new ConexionCertificacion($pdo, ['name' => 'cert'], fn () => null, $r);
        $c->beginTransaction();
        try {
            $c->insert('insert into '.chr(96).'roles'.chr(96).' ('.chr(96).'id'.chr(96).', '.chr(96).'name'.chr(96).') values (?, ?)', [1, 'Propio']);
            $this->assertSame(['roles' => [1]], $r->ids());
            $c->update('update '.chr(96).'roles'.chr(96).' set '.chr(96).'name'.chr(96).' = ? where '.chr(96).'id'.chr(96).' = ?', ['Cambio', 1]);
            try {
                $c->update('update '.chr(96).'roles'.chr(96).' set '.chr(96).'name'.chr(96).' = ? where '.chr(96).'id'.chr(96).' = ?', ['Ajeno', 9]);
                $this->fail('No debe alcanzar el driver.');
            } catch (RuntimeException) {
                $this->assertSame('Historia sintetica', $pdo->query('SELECT name FROM roles WHERE id=9')->fetchColumn());
            }
        } finally {
            $c->rollBack();
        }
        $this->assertSame(0, (int) $pdo->query('SELECT COUNT(*) FROM roles WHERE id=1')->fetchColumn());
        $this->assertSame(1, (int) $pdo->query('SELECT COUNT(*) FROM roles WHERE id=9')->fetchColumn());
    }

    public function test_callback_no_puede_redirigir_un_update_a_id_ajeno(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->exec('CREATE TABLE roles (id INTEGER PRIMARY KEY, name TEXT)');
        $pdo->exec("INSERT INTO roles VALUES (9, 'Historia sintetica')");
        $r = new RegistroFixtures;
        $r->registrar('roles', 1);
        $c = new ConexionCertificacion($pdo, ['name' => 'cert'], fn () => null, $r);
        $c->beginTransaction();
        $c->beforeExecuting(function ($sql, &$bindings): void {
            $bindings[1] = 9;
        });
        try {
            $this->expectException(RuntimeException::class);
            $c->update('update '.chr(96).'roles'.chr(96).' set '.chr(96).'name'.chr(96).' = ? where '.chr(96).'id'.chr(96).' = ?', ['Ajeno', 1]);
        } finally {
            $c->rollBack();
            $this->assertSame('Historia sintetica', $pdo->query('SELECT name FROM roles WHERE id=9')->fetchColumn());
        }
    }

    public static function ajenos(): array
    {
        $q = chr(96);

        return [
            ["update {$q}roles{$q} set {$q}name{$q} = ? where {$q}id{$q} = ?", ['Ajeno', 99]],
            ["delete from {$q}model_has_roles{$q} where {$q}model_id{$q} = ?", [99]],
            ["delete from {$q}role_has_permissions{$q} where {$q}role_id{$q} = ?", [99]],
            ["update {$q}roles{$q} set {$q}name{$q} = ? where {$q}id{$q} = ? or 1=1", ['Ajeno', 1]],
            ["insert into {$q}model_has_roles{$q} ({$q}model_id{$q}, {$q}model_type{$q}, {$q}role_id{$q}) values (?, ?, ?)", [99, User::class, 1]],
            ["insert into {$q}role_has_permissions{$q} ({$q}role_id{$q}, {$q}permission_id{$q}) values (?, ?)", [99, 1]],
            ["insert into {$q}role_name_reservations{$q} ({$q}role_id{$q}) values (?)", [99]],
            ["insert into {$q}auditorias{$q} ({$q}actor_user_id{$q}) values (?)", [99]],
        ];
    }

    #[DataProvider('ajenos')]
    public function test_pertenencia_rechaza_mutaciones_de_historia(string $sql, array $bindings): void
    {
        $r = new RegistroFixtures;
        $r->registrar('roles', 1);
        $r->registrar('users', 1);
        $this->expectException(RuntimeException::class);
        $r->validar($sql, $bindings);
    }

    public static function comprobantes(): array
    {
        return [['renombrar', true, 22], ['baja', true, 22], ['permisos', true, 22], ['asignar', true, 22], ['permisos', false, null], ['asignar', false, null]];
    }

    #[DataProvider('comprobantes')]
    public function test_comprobantes_reales_y_noop_sin_auditoria_ficticia(string $operacion, bool $cambio, ?int $auditoria): void
    {
        $datos = ['role_id' => 12];
        if ($operacion === 'asignar') {
            $datos['user_id'] = 13;
        }
        $datos['modificado'] = $cambio;
        $q = chr(96);
        $sql = 'insert into '.$q.'role_operation_receipts'.$q.' ('.implode(', ', array_map(fn ($c) => $q.$c.$q, ['id', 'actor_user_id', 'operation', 'request_fingerprint', 'result', 'auditoria_id', 'created_at'])).') values (?, ?, ?, ?, ?, ?, ?)';
        G::sql($sql, true, ['12345678-1234-1234-1234-123456789abc', 10, $operacion, str_repeat('a', 64), json_encode($datos), $auditoria, '2026-12-05 12:00:00']);
        $this->addToAssertionCount(1);

        $this->expectException(RuntimeException::class);
        G::sql($sql, true, ['12345678-1234-1234-1234-123456789abc', 10, $operacion, str_repeat('a', 64), json_encode($datos), $cambio ? null : 22, '2026-12-05 12:00:00']);

    }

    public function test_lecturas_de_historia_no_se_habilitan_por_ampliar_el_catalogo(): void
    {
        $this->expectException(RuntimeException::class);
        G::sql('select * from historias_clinicas', true);
    }
}
