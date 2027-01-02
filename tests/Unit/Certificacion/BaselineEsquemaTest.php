<?php

namespace Tests\Unit\Certificacion;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Integration\Certificacion\Support\BaselineEsquema as B;

final class BaselineEsquemaTest extends TestCase
{
    public static function estados(): array
    {
        return [['A', 65, 62], ['B', 68, 63], ['C', 68, 64]];
    }

    #[DataProvider('estados')]
    public function test_estado_explicito_con_nombres_y_restricciones(string $estado, int $tablas, int $migraciones): void
    {
        $e = B::esperado($estado);
        $this->assertCount($tablas, $e['tablas']);
        $this->assertCount($migraciones, $e['migraciones']);
        B::validar($estado, ...self::metadata($estado));
        $this->addToAssertionCount(1);
    }

    public function test_archivos_locales_exactos_y_no_adopcion_del_estado_c(): void
    {
        B::locales(dirname(__DIR__, 3));
        $this->assertNotContains(B::GRP1, B::esperado('A')['migraciones']);
        $this->assertNotContains(B::GRP2, B::esperado('B')['migraciones']);
        $this->assertContains(B::GRP2, B::esperado('C')['migraciones']);
        $this->expectException(RuntimeException::class);
        B::locales(__DIR__.'/no-es-un-repositorio');
    }

    public static function desviaciones(): array
    {
        return [['fk-otro-esquema'], ['tabla-ajena'], ['motor'], ['migracion-ajena'], ['columna-ausente'], ['nulabilidad'], ['cotejamiento'], ['prefijo'], ['indice-compuesto'], ['cascade'], ['check'], ['parcial-a'], ['c-no-es-b']];
    }

    #[DataProvider('desviaciones')]
    public function test_no_basta_el_recuento_y_rechaza_ddl_parcial(string $cambio): void
    {
        $estado = $cambio === 'parcial-a' ? 'A' : 'C';
        [$t, $m, $c, $i, $f, $k] = self::metadata($estado);
        switch ($cambio) {
            case 'fk-otro-esquema': $f[0]['esquema_referencia'] = 'otro';
                break;
            case 'tabla-ajena': unset($t['users']);
                $t['ajena'] = 'InnoDB';
                break;
            case 'motor': $t['roles'] = 'MyISAM';
                break;
            case 'migracion-ajena': $m[0] = 'no_aprobada';
                break;
            case 'columna-ausente': array_shift($c);
                break;
            case 'nulabilidad': $c[3]['nullable'] = 'NO';
                break;
            case 'cotejamiento': $c[4]['cotejamiento'] = 'utf8mb4_unicode_ci';
                break;
            case 'prefijo': $i[1]['prefijo'] = 100;
                break;
            case 'indice-compuesto': $i[] = [...$i[1], 'columna' => 'role_id'];
                break;
            case 'cascade': $f[0]['borrado'] = 'CASCADE';
                break;
            case 'check': $k = ['id=1'];
                break;
            case 'parcial-a': $c[] = ['tabla' => 'roles', 'columna' => 'canonical_code'];
                break;
            case 'c-no-es-b': $estado = 'B';
                break;
        }
        $this->expectException(RuntimeException::class);
        B::validar($estado, $t, $m, $c, $i, $f, $k);
    }

    public function test_objetos_historicos_y_formato_sin_adoptar_cambios(): void
    {
        $t = B::manifiesto()['evidenciaHistorica']['triggers'];
        B::objetos($t, [], ['Dynamic', 'Dynamic']);
        $this->addToAssertionCount(1);
        $t[0]['body_sha256'] = str_repeat('0', 64);
        $this->expectException(RuntimeException::class);
        B::objetos($t, [], ['Dynamic']);
    }

    public function test_vista_no_es_un_estado_autorizado(): void
    {
        $this->expectException(RuntimeException::class);
        B::objetos(B::manifiesto()['evidenciaHistorica']['triggers'], [['TABLE_NAME' => 'vista_ajena']], ['Dynamic']);
    }

    public function test_estado_desconocido_no_se_deduce(): void
    {
        $this->expectException(RuntimeException::class);
        B::esperado('automatico');
    }

    /** Metadatos sintéticos; no se ejecuta CREATE ni se conecta a ningún motor. */
    private static function metadata(string $estado): array
    {
        $e = B::esperado($estado);
        $c = [];
        $i = [];
        $f = [];
        if ($estado !== 'A') {
            foreach ([['roles', 'canonical_code', 'varchar', 32, 'YES'], ['roles', 'deleted_at', 'timestamp', null, 'YES'],
                ['role_name_reservations', 'normalized_key', 'varbinary', 1600, 'NO'],
                ['role_operation_receipts', 'auditoria_id', 'bigint', null, $estado === 'C' ? 'YES' : 'NO'],
                ['roles', 'name', 'varchar', 255, 'NO']] as [$tabla, $columna, $tipo, $longitud, $nullable]) {
                $c[] = compact('tabla', 'columna', 'tipo', 'longitud', 'nullable') + ['cotejamiento' => 'utf8mb4_bin'];
            }
            foreach ([['roles', 'canonical_code'], ['role_name_reservations', 'normalized_key'], ['role_operation_receipts', 'id']] as [$tabla, $columna]) {
                $i[] = compact('tabla', 'columna') + ['indice' => $columna.'_unique', 'no_unico' => 0, 'prefijo' => null];
            }
            foreach ([['role_name_reservations', 'role_id', 'roles'], ['role_operation_receipts', 'actor_user_id', 'users'], ['role_operation_receipts', 'auditoria_id', 'auditorias']] as [$tabla, $columna, $referencia]) {
                $f[] = compact('tabla', 'columna', 'referencia') + ['columna_referencia' => 'id', 'esquema_referencia' => 'kinesiosoftcert', 'borrado' => 'RESTRICT'];
            }
        }

        return [array_fill_keys($e['tablas'], 'InnoDB'), $e['migraciones'], $c, $i, $f, ['('.chr(96).'id'.chr(96).' = 1)', 'revision >= 0']];
    }
}
