<?php

namespace Tests\Unit\Certificacion;

use Illuminate\Database\MySqlConnection;
use Illuminate\Database\Schema\Grammars\MySqlGrammar;
use PDO;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Integration\Certificacion\Support\ConexionCertificacion;
use Tests\Integration\Certificacion\Support\GuardasCertificacion;

final class ExistenciaEsquemaCertificacionTest extends TestCase
{
    public static function consultas(): array
    {
        return [[null, 'role_module_state'], [null, 'role_name_reservations'], ['kinesiosoftcert', 'role_module_state'], ['kinesiosoftcert', 'role_name_reservations']];
    }

    private static function compilar(?string $schema, string $table): string
    {
        $connection = new MySqlConnection(fn () => throw new RuntimeException('PDO prohibido en validación pura.'), 'kinesiosoftcert');

        return (new MySqlGrammar($connection))->compileTableExists($schema, $table);
    }

    #[DataProvider('consultas')]
    public function test_solo_existencia_real_laravel_de_los_dos_objetos_revisados(?string $schema, string $table): void
    {
        [$sql, $bindings] = GuardasCertificacion::prepararColumnas(self::compilar($schema, $table), []);
        $this->assertSame(['kinesiosoftcert', $table], $bindings);
        $this->assertStringNotContainsString('schema()', $sql);
        GuardasCertificacion::sql($sql, false, $bindings);
        $pdo = $this->createMock(PDO::class);
        $pdo->method('inTransaction')->willReturn(false);
        $pdo->method('quote')->willReturnCallback(fn ($v) => "'".$v."'");
        $pdo->expects($this->never())->method('prepare');
        $connection = new ConexionCertificacion($pdo, ['name' => 'cert'], fn () => null);
        $observadas = [];
        $connection->beforeExecuting(function ($query, $values) use (&$observadas): void {
            $observadas[] = [$query, $values];
        });
        $connection->pretend(fn ($db) => $db->getSchemaBuilder()->hasTable($schema ? $schema.'.'.$table : $table));
        $this->assertSame([[$sql, $bindings]], $observadas);
    }

    public static function desviaciones(): array
    {
        return [['schema'], ['tabla'], ['sql'], ['bindings-extra'], ['bindings-previos'], ['esquema-literal'], ['tabla-literal']];
    }

    public function test_binding_alterado_de_existencia_no_llega_al_driver(): void
    {
        [$sql, $bindings] = GuardasCertificacion::prepararColumnas(self::compilar(null, 'role_module_state'), []);
        $pdo = $this->createMock(PDO::class);
        $pdo->method('inTransaction')->willReturn(false);
        $pdo->expects($this->never())->method('prepare');
        $connection = new ConexionCertificacion($pdo, ['name' => 'cert'], fn () => null);
        $connection->beforeExecuting(function ($query, &$values): void {
            $values[0] = 'kinesiosoft_db';
        });
        $this->expectException(RuntimeException::class);
        $connection->selectFromWriteConnection($sql, $bindings);
    }

    #[DataProvider('desviaciones')]
    public function test_rechaza_otros_destinos_objetos_y_formas_sin_ejecutar_sql(string $variante): void
    {
        [$sql, $bindings] = GuardasCertificacion::prepararColumnas(self::compilar(null, 'role_module_state'), []);
        switch ($variante) {
            case 'schema': $bindings[0] = 'kinesiosoft_db';
                break;
            case 'tabla': $bindings[1] = 'users';
                break;
            case 'sql': $sql .= ' or 1=1';
                break;
            case 'bindings-extra': $bindings[] = 'extra';
                break;
            case 'bindings-previos': [$sql, $bindings] = GuardasCertificacion::prepararColumnas(self::compilar(null, 'role_module_state'), [1]);
                break;
            case 'esquema-literal': [$sql, $bindings] = GuardasCertificacion::prepararColumnas(self::compilar('kinesiosoft_db', 'role_module_state'), []);
                break;
            case 'tabla-literal': [$sql, $bindings] = GuardasCertificacion::prepararColumnas(self::compilar(null, 'users'), []);
                break;
        }
        $this->expectException(RuntimeException::class);
        GuardasCertificacion::sql($sql, false, $bindings);
    }
}
