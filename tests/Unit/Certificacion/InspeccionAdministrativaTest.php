<?php

namespace Tests\Unit\Certificacion;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Integration\Certificacion\Support\BaselineEsquema as B;
use Tests\Integration\Certificacion\Support\GuardasCertificacion as G;
use Tests\Integration\Certificacion\Support\InspeccionAdministrativa as I;

final class InspeccionAdministrativaTest extends TestCase
{
    private const AHORA = 1796472000;

    public static function estados(): array
    {
        return [['A'], ['B'], ['C']];
    }

    #[DataProvider('estados')]
    public function test_evidencia_completa_contrasta_visibilidad_limitada(string $estado): void
    {
        $e = self::evidencia($estado);
        $bytes = json_encode($e, JSON_THROW_ON_ERROR);
        $this->assertSame($e, I::leer($bytes, hash('sha256', $bytes), $estado, self::AHORA));
        $visibles = array_map(fn ($t) => [...$t, 'definer' => null, 'body_sha256' => null], $e['triggers']);
        I::contrastarVisibles($visibles, $e, $estado, self::AHORA);
        $this->addToAssertionCount(1);
        $this->assertSame(['sqlite'], \PDO::getAvailableDrivers());
    }

    public static function desviaciones(): array
    {
        return array_map(fn ($v) => [$v], ['vencida', 'futura', 'ttl', 'destino', 'cuenta', 'marcador', 'estado', 'tablas',
            'migraciones', 'evento-invisible', 'rutina-invisible', 'evento-presente', 'trigger', 'ventana', 'procedencia', 'hash']);
    }

    #[DataProvider('desviaciones')]
    public function test_no_habilita_con_evidencia_incompleta_o_alterada(string $cambio): void
    {
        $e = self::evidencia('C');
        switch ($cambio) {
            case 'vencida': $e['vence_utc'] = gmdate('c', self::AHORA);
                break;
            case 'futura': $e['creada_utc'] = gmdate('c', self::AHORA + 60);
                break;
            case 'ttl': $e['vence_utc'] = gmdate('c', self::AHORA + 901);
                break;
            case 'destino': $e['identidad']['database'] = 'kinesiosoft_db';
                break;
            case 'cuenta': $e['identidad']['cuenta'] = 'kscertrun@127.0.0.1';
                break;
            case 'marcador': $e['identidad']['marcador'] = 'otro';
                break;
            case 'estado': $e['estado_esquema'] = 'B';
                break;
            case 'tablas': array_pop($e['tablas']);
                break;
            case 'migraciones': array_pop($e['migraciones']);
                break;
            case 'evento-invisible': $e['cobertura']['eventos'] = false;
                break;
            case 'rutina-invisible': $e['cobertura']['rutinas'] = false;
                break;
            case 'evento-presente': $e['eventos'] = ['no_aprobado'];
                break;
            case 'trigger': $e['triggers'][0]['body_sha256'] = str_repeat('0', 64);
                break;
            case 'ventana': $e['ventana_sin_ddl'] = false;
                break;
            case 'procedencia': unset($e['origen_sha256']);
                break;
        }
        $bytes = json_encode($e, JSON_THROW_ON_ERROR);
        $this->expectException(RuntimeException::class);
        I::leer($bytes, $cambio === 'hash' ? str_repeat('0', 64) : hash('sha256', $bytes), 'C', self::AHORA);
    }

    public function test_cambio_visible_y_colector_parcial_bloquean(): void
    {
        $e = self::evidencia('A');
        $v = $e['triggers'];
        array_pop($v);
        try {
            I::contrastarVisibles($v, $e, 'A', self::AHORA);
            $this->fail('Inventario visible alterado.');
        } catch (RuntimeException) {
            $this->addToAssertionCount(1);
        }
        $this->expectException(RuntimeException::class);
        I::desdeInventario(['ok' => false], 'A', true, self::AHORA);
    }

    public function test_colector_vincula_etapa_identidad_y_vigencia_administrativa(): void
    {
        $e = self::evidencia('C');
        $i = ['ok' => true, 'expected_state' => 'C',
            'identity' => ['db' => G::ESQUEMA, 'port' => 3307, 'version' => '10.11.19-MariaDB', 'active_role' => null, 'account' => 'kscertmig@127.0.0.1'],
            'marker' => [['entorno_id' => G::ENTORNO_ID]],
            'administrative_evidence' => ['valid_until_utc' => gmdate('c', self::AHORA + 60)],
            'evidence_sha256' => str_repeat('a', 64),
            'tables' => array_map(fn ($n) => ['name' => $n], $e['tablas']),
            'migrations' => array_map(fn ($n) => ['migration' => $n], $e['migraciones']),
            'triggers' => $e['triggers'], 'views' => [], 'visible_routines' => 0, 'visible_events' => 0];
        $generada = I::desdeInventario($i, 'C', true, self::AHORA);
        $this->assertSame(self::AHORA + 60, strtotime($generada['vence_utc']));
        $this->assertSame('constatacion-administrativa', $generada['origen_cobertura']);
        $this->assertSame($e['triggers'], $generada['triggers']);
        $i['identity']['db'] = 'kinesiosoft_db';
        $this->expectException(RuntimeException::class);
        I::desdeInventario($i, 'C', true, self::AHORA);
    }

    private static function evidencia(string $estado): array
    {
        $b = json_decode(file_get_contents(dirname(__DIR__, 2).'/Integration/Certificacion/Support/baseline-grp.json'), true, 512, JSON_THROW_ON_ERROR);

        return ['formato' => 1, 'creada_utc' => gmdate('c', self::AHORA), 'vence_utc' => gmdate('c', self::AHORA + 600),
            'estado_esquema' => $estado, 'ventana_sin_ddl' => true,
            'identidad' => ['host' => '127.0.0.1', 'port' => 3307, 'database' => G::ESQUEMA, 'version' => '10.11.19-MariaDB',
                'cuenta' => 'kscertmig@127.0.0.1', 'marcador' => G::ENTORNO_ID],
            'tablas' => B::esperado($estado)['tablas'], 'migraciones' => B::esperado($estado)['migraciones'],
            'triggers' => $b['evidenciaHistorica']['triggers'], 'vistas' => [], 'rutinas' => [], 'eventos' => [],
            'cobertura' => ['vistas' => true, 'rutinas' => true, 'eventos' => true],
            'origen_cobertura' => 'constatacion-administrativa', 'origen_sha256' => str_repeat('a', 64)];
    }
}
