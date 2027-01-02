<?php

namespace Tests\Unit\Certificacion;

use PDO;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Integration\Certificacion\Aislada\Entorno;
use Tests\Integration\Certificacion\Aislada\ObservadorInnoDb;

final class ObservadorInnoDbTest extends TestCase
{
    public function test_espacia_las_muestras_y_registra_processlist_y_la_espera_por_separado(): void
    {
        $pdo = $this->metadatos();
        $pdo->exec("INSERT INTO information_schema.PROCESSLIST VALUES (11, 'grpaislada', 'kinesiosoft_grp_aislada', 'Opening tables', 'sentencia sintética ajena')");
        $tiempo = 0;
        $muestras = [];
        $espera = (new ObservadorInnoDb($pdo))->esperar(
            11,
            10,
            'role_module_state',
            static function (array $muestra) use (&$muestras): void {
                $muestras[] = $muestra;
            },
            static function () use (&$tiempo): int {
                return $tiempo;
            },
            function (int $microsegundos) use ($pdo, &$tiempo): void {
                self::assertGreaterThan(100_000, $microsegundos);
                $tiempo += $microsegundos * 1000;
                $pdo->prepare('UPDATE information_schema.PROCESSLIST SET STATE=?, INFO=? WHERE ID=11')
                    ->execute(['Statistics', 'select * from `role_module_state` where `id` = ? limit 1 for update']);
                $this->simularRelacion($pdo, 'role_module_state');
            },
        );

        self::assertCount(2, $muestras);
        self::assertSame(11, $muestras[0]['conexion_observada']);
        self::assertSame('apertura_tablas', $muestras[0]['estado']);
        self::assertSame('otra_sentencia', $muestras[0]['sentencia']);
        self::assertSame('sin_coincidencia', $muestras[0]['resultado_innodb']);
        self::assertSame(11, $muestras[1]['conexion_observada']);
        self::assertSame('estadisticas', $muestras[1]['estado']);
        self::assertSame('for_update_objetivo', $muestras[1]['sentencia']);
        self::assertSame('relacion_observada', $muestras[1]['resultado_innodb']);
        self::assertGreaterThan(100_000_000, $muestras[1]['innodb_inicio_ns'] - $muestras[0]['innodb_fin_ns']);
        self::assertStringNotContainsString('sentencia sintética ajena', json_encode($muestras, JSON_THROW_ON_ERROR));
        self::assertStringNotContainsString('select *', json_encode($muestras, JSON_THROW_ON_ERROR));
        self::assertSame(['pid_espera' => 11, 'pid_bloqueante' => 10, 'tabla' => '`kinesiosoft_grp_aislada`.`role_module_state`'], $espera);
    }

    public function test_processlist_sin_la_relacion_innodb_correcta_agota_el_plazo(): void
    {
        $pdo = $this->metadatos();
        $pdo->prepare('INSERT INTO information_schema.PROCESSLIST VALUES (11, ?, ?, ?, ?)')
            ->execute(['grpaislada', Entorno::BASE, 'Statistics', 'select * from `role_module_state` where `id` = 1 limit 1 for update']);
        $this->simularRelacion($pdo, 'role_module_state', receptor: 12);
        $ultimaMuestra = null;
        $tiempo = 0;

        try {
            (new ObservadorInnoDb($pdo))->esperar(
                11,
                10,
                'role_module_state',
                static function (array $muestra) use (&$ultimaMuestra): void {
                    $ultimaMuestra = $muestra;
                },
                static function () use (&$tiempo): int {
                    return $tiempo;
                },
                static function (int $microsegundos) use (&$tiempo): void {
                    $tiempo += $microsegundos * 1000;
                },
            );
            self::fail('Una sentencia en PROCESSLIST no acredita la relación de espera.');
        } catch (RuntimeException $e) {
            self::assertStringContainsString('Barrera agotó plazo', $e->getMessage());
        }

        self::assertGreaterThanOrEqual(10_000_000_000, $tiempo);
        self::assertSame(11, $ultimaMuestra['conexion_observada']);
        self::assertSame('for_update_objetivo', $ultimaMuestra['sentencia']);
        self::assertSame('sin_coincidencia', $ultimaMuestra['resultado_innodb']);
    }

    public function test_descarta_la_sesion_ajena_y_rechaza_una_espera_en_otra_tabla(): void
    {
        $pdo = $this->metadatos();
        $pdo->prepare('INSERT INTO information_schema.PROCESSLIST VALUES (11, ?, ?, ?, ?)')
            ->execute(['grpaislada', 'base_ajena', 'Statistics', 'select * from `role_module_state` where `id` = 1 limit 1 for update']);
        $pdo->prepare('INSERT INTO information_schema.PROCESSLIST VALUES (11, ?, ?, ?, ?)')
            ->execute(['usuario_ajeno', Entorno::BASE, 'Statistics', 'select * from `role_module_state` where `id` = 1 limit 1 for update']);
        $this->simularRelacion($pdo, 'users');
        $muestras = [];

        try {
            (new ObservadorInnoDb($pdo))->esperar(11, 10, 'role_module_state', static function (array $muestra) use (&$muestras): void {
                $muestras[] = $muestra;
            });
            self::fail('La espera se produjo sobre una tabla distinta de la prevista.');
        } catch (RuntimeException $e) {
            self::assertSame('LOCK_FUERA_DE_OBJETIVO', $e->getMessage());
        }

        self::assertCount(1, $muestras);
        self::assertNull($muestras[0]['conexion_observada']);
        self::assertSame('sin_sentencia', $muestras[0]['sentencia']);
        self::assertSame('relacion_observada', $muestras[0]['resultado_innodb']);
    }

    private function metadatos(): PDO
    {
        self::assertNotContains('mysql', PDO::getAvailableDrivers());
        $pdo = new PDO('sqlite::memory:');
        $pdo->exec("ATTACH DATABASE ':memory:' AS information_schema");
        $pdo->exec('CREATE TABLE information_schema.PROCESSLIST (ID INTEGER, USER TEXT, DB TEXT, STATE TEXT, INFO TEXT)');
        $pdo->exec('CREATE TABLE information_schema.INNODB_TRX (trx_id INTEGER, trx_mysql_thread_id INTEGER)');
        $pdo->exec('CREATE TABLE information_schema.INNODB_LOCK_WAITS (requesting_trx_id INTEGER, blocking_trx_id INTEGER, requested_lock_id TEXT)');
        $pdo->exec('CREATE TABLE information_schema.INNODB_LOCKS (lock_id TEXT, lock_table TEXT)');

        return $pdo;
    }

    private function simularRelacion(PDO $pdo, string $tabla, int $receptor = 11): void
    {
        $pdo->prepare('INSERT INTO information_schema.INNODB_TRX VALUES (101, ?), (102, 10)')->execute([$receptor]);
        $pdo->exec("INSERT INTO information_schema.INNODB_LOCK_WAITS VALUES (101, 102, 'registro')");
        $pdo->prepare("INSERT INTO information_schema.INNODB_LOCKS VALUES ('registro', ?)")
            ->execute(['`'.Entorno::BASE.'`.`'.$tabla.'`']);
    }
}
