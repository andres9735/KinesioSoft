<?php

namespace Tests\Integration\Certificacion\Support;

use RuntimeException;

/** Evidencia de metadatos, no credencial ni autorización de escritura. */
final class InspeccionAdministrativa
{
    public static function validar(array $e, string $estado, ?int $ahora = null): array
    {
        $ahora ??= time();
        $creada = strtotime($e['creada_utc'] ?? '');
        $vence = strtotime($e['vence_utc'] ?? '');
        $id = $e['identidad'] ?? [];
        $esperado = BaselineEsquema::esperado($estado);
        if (($e['formato'] ?? null) !== 1 || ($e['estado_esquema'] ?? null) !== $estado
            || ! $creada || ! $vence || $creada > $ahora + 30 || $vence <= $ahora || $vence <= $creada || $vence - $creada > 900
            || ($e['ventana_sin_ddl'] ?? null) !== true
            || ($id['host'] ?? null) !== '127.0.0.1' || ($id['port'] ?? null) !== 3307
            || ($id['database'] ?? null) !== GuardasCertificacion::ESQUEMA || ($id['version'] ?? null) !== '10.11.19-MariaDB'
            || ($id['cuenta'] ?? null) !== 'kscertmig@127.0.0.1'
            || ($id['marcador'] ?? null) !== GuardasCertificacion::ENTORNO_ID
            || ($e['tablas'] ?? null) !== $esperado['tablas'] || ($e['migraciones'] ?? null) !== $esperado['migraciones']) {
            throw new RuntimeException('Certificación: falta inspección administrativa vigente, del destino y etapa autorizados.');
        }
        foreach (['vistas', 'rutinas', 'eventos'] as $tipo) {
            if (($e['cobertura'][$tipo] ?? null) !== true || ! array_key_exists($tipo, $e) || $e[$tipo] !== []) {
                throw new RuntimeException('Certificación: cobertura administrativa de objetos incompleta; no inferir ausencia de objetos invisibles.');
            }
        }
        if (! in_array($e['origen_cobertura'] ?? null, ['constatacion-administrativa', 'privilegios-completos'], true)
            || ! preg_match('/\A[0-9a-f]{64}\z/D', $e['origen_sha256'] ?? '')) {
            throw new RuntimeException('Certificación: falta procedencia verificable de cobertura.');
        }
        BaselineEsquema::objetos($e['triggers'] ?? [], $e['vistas'], ['Dynamic']);

        return $e;
    }

    public static function leer(string $bytes, string $sha256, string $estado, ?int $ahora = null): array
    {
        if (strlen($bytes) > 131072 || ! preg_match('/\A[0-9a-f]{64}\z/iD', $sha256) || ! hash_equals(strtolower($sha256), hash('sha256', $bytes))) {
            throw new RuntimeException('Certificación: inspección alterada o sin hash aprobado.');
        }
        $e = json_decode($bytes, true, 32, JSON_THROW_ON_ERROR);
        if (! is_array($e)) {
            throw new RuntimeException('Certificación: inspección no válida.');
        }

        return self::validar($e, $estado, $ahora);
    }

    /** Se llama sólo tras el preflight autorizado del inspector; bloquea inventario parcial. */
    public static function desdeInventario(array $i, string $estado, bool $ventana, ?int $ahora = null): array
    {
        $ahora ??= time();
        if (($i['ok'] ?? null) !== true || ! $ventana || ($i['expected_state'] ?? null) !== $estado
            || ($i['identity']['db'] ?? null) !== GuardasCertificacion::ESQUEMA || ($i['identity']['port'] ?? null) !== 3307
            || ! array_key_exists('active_role', $i['identity'] ?? []) || $i['identity']['active_role'] !== null
            || ($i['identity']['account'] ?? null) !== 'kscertmig@127.0.0.1') {
            throw new RuntimeException('Certificación: inventario administrativo incompleto; no emitir evidencia habilitante.');
        }
        $administrativa = $i['administrative_evidence'] ?? null;
        $origen = is_array($administrativa) ? 'constatacion-administrativa' : 'privilegios-completos';
        $hash = is_array($administrativa) ? ($i['evidence_sha256'] ?? '') : hash('sha256', json_encode($i['grants'], JSON_THROW_ON_ERROR));
        $vencimiento = is_array($administrativa) ? min($ahora + 900, strtotime($administrativa['valid_until_utc'] ?? '') ?: 0) : $ahora + 900;
        $tablas = array_column($i['tables'], 'name');
        $migraciones = array_column($i['migrations'], 'migration');
        sort($tablas);
        sort($migraciones);
        $e = ['formato' => 1, 'creada_utc' => gmdate('Y-m-d\TH:i:s\Z', $ahora), 'vence_utc' => gmdate('Y-m-d\TH:i:s\Z', $vencimiento),
            'estado_esquema' => $estado, 'ventana_sin_ddl' => $ventana,
            'identidad' => ['host' => '127.0.0.1', 'port' => 3307, 'database' => GuardasCertificacion::ESQUEMA,
                'version' => $i['identity']['version'], 'cuenta' => $i['identity']['account'], 'marcador' => $i['marker'][0]['entorno_id']],
            'tablas' => $tablas, 'migraciones' => $migraciones, 'triggers' => $i['triggers'], 'vistas' => $i['views'],
            'rutinas' => $i['visible_routines'] === 0 ? [] : ['OBJETOS_PRESENTES'], 'eventos' => $i['visible_events'] === 0 ? [] : ['OBJETOS_PRESENTES'],
            'cobertura' => ['vistas' => true, 'rutinas' => true, 'eventos' => true], 'origen_cobertura' => $origen, 'origen_sha256' => $hash];

        return self::validar($e, $estado, $ahora);
    }

    public static function contrastarVisibles(array $visibles, array $e, string $estado, ?int $ahora = null): void
    {
        self::validar($e, $estado, $ahora);
        $reducir = static function (array $filas): array {
            $r = array_map(fn ($f) => ['name' => $f['name'], 'table_name' => $f['table_name']], $filas);
            usort($r, fn ($a, $b) => $a['name'] <=> $b['name']);

            return $r;
        };
        if ($reducir($visibles) !== $reducir($e['triggers'])) {
            throw new RuntimeException('Certificación: cambió el inventario visible de triggers; repetir inspección administrativa autorizada.');
        }
        foreach ($visibles as $v) {
            $f = array_values(array_filter($e['triggers'], fn ($f) => $f['name'] === $v['name']))[0];
            foreach (['definer', 'body_sha256'] as $campo) {
                if ($v[$campo] !== null && $v[$campo] !== $f[$campo]) {
                    throw new RuntimeException('Certificación: trigger visible distinto de la inspección administrativa.');
                }
            }
        }
    }
}
