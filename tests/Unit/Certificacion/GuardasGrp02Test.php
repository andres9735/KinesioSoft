<?php

namespace Tests\Unit\Certificacion;

use Carbon\Carbon;
use Illuminate\Database\MySqlConnection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Integration\Certificacion\Support\GuardasCertificacion as G;

class GuardasGrp02Test extends TestCase
{
    private const RESERVA = 'insert into `role_name_reservations` (`role_id`, `denomination`, `normalized_key`, `normalizer_version`, `registered_at`) values (?, ?, ?, ?, ?)';

    private const RECIBO = 'insert into `role_operation_receipts` (`id`, `actor_user_id`, `operation`, `request_fingerprint`, `result`, `auditoria_id`, `created_at`) values (?, ?, ?, ?, ?, ?, ?)';

    private const ESTADO = 'update `role_module_state` set `revision` = ? where `id` = ?';

    public function test_plantillas_preparadas_son_limitadas_y_transaccionales(): void
    {
        G::sql(self::RESERVA, true, [10, 'Apoyo', 'apoyo', 1, '2026-11-30 12:00:00']);
        G::sql(self::RECIBO, true, ['12345678-1234-1234-1234-123456789abc', 10, 'crear_rol', str_repeat('a', 64), '{"role_id":12,"denominacion":"Apoyo"}', 22, '2026-11-30 12:00:00']);
        G::sql(self::ESTADO, true, [2, 1]);
        $this->addToAssertionCount(3);
    }

    public function test_sql_real_del_query_builder_y_fecha_carbon_sin_mariadb(): void
    {
        $db = new MySqlConnection(new \PDO('sqlite::memory:'));
        $capturadas = 0;
        $db->beforeExecuting(function ($sql, $bindings) use (&$capturadas): void {
            G::sql($sql, true, $bindings);
            $capturadas++;
            throw new \LogicException('SQL validado sin enviarlo a PDO.');
        });
        $operaciones = [
            fn () => $db->table('role_name_reservations')->insert(['role_id' => 10, 'denomination' => 'Apoyo', 'normalized_key' => 'apoyo', 'normalizer_version' => 1, 'registered_at' => Carbon::now()]),
            fn () => $db->table('role_operation_receipts')->insert(['id' => '12345678-1234-1234-1234-123456789abc', 'actor_user_id' => 10, 'operation' => 'crear_rol', 'request_fingerprint' => str_repeat('a', 64), 'result' => '{"role_id":12,"denominacion":"Apoyo"}', 'auditoria_id' => 22, 'created_at' => Carbon::now()]),
            fn () => $db->table('role_module_state')->where('id', 1)->update(['revision' => 2]),
        ];
        foreach ($operaciones as $operacion) {
            try {
                $operacion();
                $this->fail('El SQL no debe ejecutarse.');
            } catch (\LogicException $error) {
                $this->assertSame('SQL validado sin enviarlo a PDO.', $error->getMessage());
            }
        }
        $this->assertSame(3, $capturadas);
    }

    public static function fueraDePerfil(): array
    {
        return [
            [self::RESERVA, false, [10, 'Apoyo', 'apoyo', 1, 'fecha']],
            [self::RESERVA, true, [10, 'Apoyo', 'otra', 1, 'fecha']],
            [self::RESERVA, true, [10, 'Apoyo', 'apoyo', 2, 'fecha']],
            [self::ESTADO, true, [2, 2]], [self::ESTADO, true, [-1, 1]], [self::ESTADO, false, [2, 1]],
            ['update `role_module_state` set `phase` = ? where `id` = ?', true, ['activado', 1]],
            ['delete from `role_name_reservations` where `id` = ?', true, [1]],
            ['update `role_name_reservations` set `role_id` = ? where `id` = ?', true, [2, 1]],
            ['delete from `role_operation_receipts` where `id` = ?', true, ['id']],
            [self::RESERVA.'; delete from roles', true, []],
            ['insert into `otro`.`role_name_reservations` values (?)', true, [1]],
            [self::RECIBO, true, ['12345678-1234-1234-1234-123456789abc', 10, 'otra_operacion', str_repeat('a', 64), '{"role_id":12,"denominacion":"Apoyo"}', 22, 'fecha']],
            ['update `migrations` set `batch` = ? where `id` = ?', true, [1, 1]],
        ];
    }

    #[DataProvider('fueraDePerfil')]
    public function test_rechaza_desviaciones_sin_abrir_conexion(string $sql, bool $transaccion, array $bindings): void
    {
        $this->expectException(\RuntimeException::class);
        G::sql($sql, $transaccion, $bindings);
    }
}
