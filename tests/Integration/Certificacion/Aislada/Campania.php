<?php

namespace Tests\Integration\Certificacion\Aislada;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use PDO;
use Tests\Integration\Certificacion\Support\Concurrencia\CanalBarreras;
use Throwable;

final class Campania
{
    private array $hijos = [];

    private array $resultados = [];

    private readonly PdoEnsayo $pdo;

    private readonly string $evidencia;

    private readonly CanalBarreras $canal;

    public function __construct(private readonly array $autorizacion, private readonly string $clave)
    {
        $this->pdo = Entorno::conectar($autorizacion, $clave);
        $this->evidencia = $autorizacion['directorio'].'/evidencia';
        // Punto de un solo uso. Un resultado parcial exige una instancia nueva.
        Entorno::exigir(@mkdir($this->evidencia, 0700), 'ENSAYO_YA_INICIADO');
        $this->canal = new CanalBarreras($this->evidencia);
        Entorno::laravel($this->pdo, $autorizacion['marca']);
    }

    public function ejecutar(): array
    {
        try {
            $caso = $this->autorizacion['caso'];
            Entorno::exigir((int) $this->pdo->query('SELECT COUNT(*) FROM information_schema.PROCESSLIST WHERE DB=DATABASE() AND ID<>CONNECTION_ID()')->fetchColumn() === 0, 'SESIONES_PREVIAS');
            $this->pdo->notificar = fn ($evento) => Operaciones::diario($this->evidencia.'/fixtures.ndjson', $evento, $this->pdo->id);
            $fixtures = (new Fixtures)->crear($this->pdo, $caso);
            Entorno::exigir($this->pdo->commits === 1 && ! $this->pdo->inTransaction(), 'FIXTURES_NO_CONFIRMADOS');
            DB::connection()->tablasEscribibles = [];
            $base = Fixtures::inventarioFilas($this->pdo);
            $this->guardar('huellas_antes', $base);
            if (str_starts_with($caso, 'MDB-10/')) {
                $this->at10($caso, $fixtures, $base);
            } else {
                $this->at09($caso, $fixtures, $base);
            }
            $this->ausentes();
            $this->comprobarCache();
            $this->guardar('huellas_despues', Fixtures::inventarioFilas($this->pdo));
            $resultado = ['estado' => 'PASS', 'caso' => $caso, 'evidencia' => $this->resultados];
            $this->guardar('resultado', $resultado);

            return $resultado;
        } catch (Throwable $error) {
            foreach ($this->hijos as $p) {
                self::terminar($p);
            }
            $this->guardar('resultado', ['estado' => 'ERROR_O_INCONCLUSO', 'caso' => $this->autorizacion['caso'],
                'diagnostico' => self::diagnostico($error), 'sin_reintento' => true, 'evidencia_parcial' => $this->resultados]);
            throw $error;
        }
    }

    private function at10(string $caso, array $f, array $base): void
    {
        $inventoryResult = $this->paso('inventario', 'inventariar', $f);
        $inv = $inventoryResult['resultado'];
        Fixtures::comprobarIntactas($base, Fixtures::inventarioFilas($this->pdo));
        Entorno::exigir($inventoryResult['dml'] === [] && $inventoryResult['commits'] === 0, 'INVENTARIO_CON_ESCRITURA');
        $this->guardar('inventario', $inv);
        Operaciones::efectivos($f, false);

        if ($caso === 'MDB-10/aplicar') {
            foreach (['previo' => 'DESPUES_DE_HEREDAR', 'parcial' => 'DURANTE_RETIRO', 'commit' => 'ANTES_COMMIT'] as $falla => $esperado) {
                $antesFallo = Fixtures::inventarioFilas($this->pdo, true);
                $r = $this->paso('rollback-'.$falla, 'aplicar', $f, ['inventario' => $inv, 'fallo' => $falla]);
                Entorno::exigir($r['commits'] === 0 && $r['rollbacks'] === 1 && ($r['resultado']['fallo_controlado'] ?? null) === $esperado, 'ROLLBACK_NATIVO');
                Fixtures::comprobarIntactas($antesFallo, Fixtures::inventarioFilas($this->pdo, true));
            }
        }

        if ($caso === 'MDB-10/replay') {
            $otro = $inv;
            $otro['inventario']['revision']++;
            $vencido = $this->paso('inventario-obsoleto', 'aplicar', $f, ['inventario' => $otro, 'conflicto_esperado' => true]);
            Entorno::exigir($vencido['resultado'] === ['conflicto' => 409] && $vencido['dml'] === [] && $vencido['commits'] === 0, 'INVENTARIO_OBSOLETO');
            $this->abrir('A', 'aplicar', $f, ['inventario' => $inv, 'coordinar' => true, 'retener' => true, 'perder_respuesta' => true]);
            $this->abrir('B', 'aplicar', $f, ['inventario' => $inv, 'coordinar' => true]);
            $this->ordenar('A', 'B');
            $a = $this->cerrar('A');
            $b = $this->cerrar('B');
            $this->efectoAplicar($a);
            Entorno::exigir($a['resultado'] === ['respuesta_retenida_tras_commit' => true,
                'observaciones' => ['herencia_antes_primer_delete' => 33, 'directos_antes_commit' => 0]]
                && $b['dml'] === [] && $b['commits'] === 1 && ($b['resultado']['phase'] ?? null) === 'herencia_pendiente_verificacion'
                && ($b['resultado']['role_id'] ?? null) === $f['rol'] && ($b['resultado']['directos_retirados'] ?? null) === 15, 'REPLAY_CONCURRENTE');
            $otro = $inv;
            $otro['inventario']['revision']++;
            $r = $this->paso('huella-incompatible', 'aplicar', $f, ['inventario' => $otro, 'conflicto_esperado' => true]);
            Entorno::exigir($r['resultado'] === ['conflicto' => 409] && $r['dml'] === [] && $r['commits'] === 0, 'REPLAY_INCOMPATIBLE');
        } else {
            $extra = $caso === 'MDB-10/fallo-posterior' ? ['fallo' => 'cache'] : [];
            if ($extra !== []) {
                $this->abrir('C', 'sondear', $f, []);
                $observador = CanalBarreras::esperar(fn () => $this->canal->leer('C', 'preparado'));
            }
            $r = $this->paso('aplicar', 'aplicar', $f, ['inventario' => $inv] + $extra);
            $this->efectoAplicar($r);
            Entorno::exigir(($r['resultado']['observaciones'] ?? null) === ['herencia_antes_primer_delete' => 33, 'directos_antes_commit' => 0]
                && ($r['resultado']['fallo_cache'] ?? null) === ($extra !== []), 'EVIDENCIA_TRANSACCIONAL');
            if ($extra !== []) {
                Entorno::exigir($observador['conexion'] !== $r['conexion'], 'PDO_NO_INDEPENDIENTES');
                $this->canal->publicar('C', 'liberar', $observador['conexion']);
                $this->cerrar('C');
            }
        }
        $this->contrastarAt10($inv, $f, false, $base);
        $pendiente = $this->paso('fase-pendiente', 'control-pendiente', $f);
        Entorno::exigir($pendiente['dml'] === [] && $pendiente['resultado'] === ['bloqueo_admin' => 503], 'CONTROL_FASE_PENDIENTE');
        $ver = $this->paso('verificar', 'verificar', $f, ['inventario' => $inv]);
        Entorno::exigir($ver['commits'] === 1 && $ver['dml'] === ['insert:auditorias' => 1, 'insert:role_operation_receipts' => 1,
            'update:role_module_state' => 1], 'CIERRE_VERIFICACION');
        $this->contrastarAt10($inv, $f, true, $base);
        if ($caso === 'MDB-10/replay') {
            $replay = $this->paso('replay-verificar', 'verificar', $f, ['inventario' => $inv]);
            Entorno::exigir($replay['resultado'] === $ver['resultado'] && $replay['dml'] === [] && $replay['commits'] === 1, 'REPLAY_VERIFICACION');
            $this->contrastarAt10($inv, $f, true, $base);
        }
    }

    private function efectoAplicar(array $r): void
    {
        $d = $r['dml'];
        $cache = ($d['delete:cache'] ?? 0) + ($d['insert:cache'] ?? 0);
        unset($d['delete:cache'], $d['insert:cache']);
        Entorno::exigir($r['commits'] === 1 && $r['rollbacks'] === 0 && $cache <= 4 && $d === [
            'delete:model_has_permissions' => 15, 'insert:auditorias' => 1, 'insert:role_has_permissions' => 1,
            'insert:role_operation_receipts' => 1, 'update:role_module_state' => 1,
        ], 'PRESUPUESTO_APLICAR');
    }

    private function contrastarAt10(array $inv, array $f, bool $final, array $base): void
    {
        $fase = $final ? 'herencia_activa' : 'herencia_pendiente_verificacion';
        $s = DB::table('role_module_state')->sole();
        Entorno::exigir($s->phase === $fase && (int) $s->revision === ($final ? 3 : 2), 'FASE_AT10');
        $a = DB::table('auditorias')->orderBy('id')->pluck('evento')->all();
        Entorno::exigir($a === ($final ? ['permisos_clinicos_transicionados', 'transicion_clinica_verificada'] : ['permisos_clinicos_transicionados']), 'AUDITORIA_AT10');
        $rec = DB::table('role_operation_receipts')->where('id', $inv['comprobante'])->sole();
        Entorno::exigir($rec->operation === 'transicion_clinica' && (int) $rec->actor_user_id === $f['admin']
            && (int) $rec->auditoria_id === (int) DB::table('auditorias')->where('evento', 'permisos_clinicos_transicionados')->value('id')
            && hash_equals(hash('sha256', json_encode($inv, JSON_THROW_ON_ERROR)), $rec->request_fingerprint), 'COMPROBANTE');
        Entorno::exigir(DB::table('role_has_permissions')->count() === 3 && DB::table('model_has_permissions')->count() === 1
            && (int) DB::table('model_has_permissions')->value('model_id') === $f['ajeno']
            && (int) DB::table('model_has_permissions')->value('permission_id') === (int) DB::table('permissions')->where('name', 'catalogos.consultar')->value('id')
            && DB::table('role_operation_receipts')->count() === ($final ? 2 : 1), 'PIVOTES_O_DUPLICADOS');
        if ($final) {
            $v = DB::table('role_operation_receipts')->where('operation', 'verificar_transicion')->sole();
            Entorno::exigir($v->request_fingerprint === $rec->request_fingerprint && (int) $v->actor_user_id === $f['admin']
                && (int) $v->auditoria_id === (int) DB::table('auditorias')->where('evento', 'transicion_clinica_verificada')->value('id'), 'COMPROBANTE_VERIFICACION');
        }
        Operaciones::efectivos($f, true);
        Fixtures::comprobarIntactas($base, Fixtures::inventarioFilas($this->pdo),
            ['role_has_permissions', 'model_has_permissions', 'auditorias', 'role_operation_receipts', 'role_module_state']);
    }

    private function at09(string $caso, array $f, array $base): void
    {
        $clinicaPrimero = $caso === 'MDB-09/operacion-primero';
        $cache = $caso === 'MDB-09/fallo-cache';
        $ajenas = DB::table('model_has_roles')->where('model_id', '<>', $f['profesional'])
            ->orderBy('model_type')->orderBy('model_id')->orderBy('role_id');
        $huellaAjena = hash('sha256', json_encode($ajenas->get(), JSON_THROW_ON_ERROR));
        $this->abrir('B', 'clinica', $f, ['retener' => $clinicaPrimero]);
        $this->abrir('A', 'revocar', $f, ['retener' => ! $clinicaPrimero, 'fallo' => $cache ? 'cache' : null]);
        $this->ordenar($clinicaPrimero ? 'B' : 'A', $clinicaPrimero ? 'A' : 'B');
        $a = $this->cerrar('A');
        $b = $this->cerrar('B');
        Entorno::exigir($a['commits'] === 1 && ($a['resultado']['rol'] ?? null) === $f['destino']
            && ($a['resultado']['fallo_cache'] ?? null) === $cache && $b['commits'] === ($clinicaPrimero ? 1 : 0)
            && ($b['resultado']['primera'] ?? null) === $clinicaPrimero && ($b['resultado']['siguiente_denegada'] ?? null) === true, 'ORDEN_CLINICO');
        self::tablasDml($a, ['model_has_roles', 'auditorias', 'role_operation_receipts', 'role_module_state', 'cache']);
        self::tablasDml($b, $clinicaPrimero ? ['historias_clinicas', 'versiones_datos_clinicos_base', 'auditorias', 'cache'] : ['cache']);
        Entorno::exigir(DB::table('historias_clinicas')->count() === (int) $clinicaPrimero
            && DB::table('versiones_datos_clinicos_base')->count() === (int) $clinicaPrimero
            && DB::table('auditorias')->orderBy('id')->pluck('evento')->all() === ($clinicaPrimero ? ['historia_clinica_abierta', 'rol_cambiado'] : ['rol_cambiado'])
            && DB::table('role_module_state')->where('id', 1)->where('phase', 'herencia_activa')->where('revision', 2)->exists()
            && DB::table('role_operation_receipts')->where('operation', 'asignar')->count() === 1, 'HUELLA_CLINICA');
        $scope = DB::table('model_has_roles')->where('model_id', $f['profesional'])->where('model_type', User::class);
        Entorno::exigir($scope->count() === 1 && (int) $scope->value('role_id') === $f['destino']
            && hash_equals($huellaAjena, hash('sha256', json_encode($ajenas->get(), JSON_THROW_ON_ERROR))), 'REVOCACION_PERSISTIDA');
        Fixtures::comprobarIntactas($base, Fixtures::inventarioFilas($this->pdo), ['model_has_roles', 'role_module_state',
            'auditorias', 'role_operation_receipts', 'historias_clinicas', 'versiones_datos_clinicos_base']);
        if ($clinicaPrimero) {
            $v = DB::table('versiones_datos_clinicos_base')->sole();
            Entorno::exigir((int) $v->autor_user_id === $f['profesional'] && (int) $v->turno_origen_id === $f['turnos'][0], 'AUTORIA_CLINICA');
        }
    }

    private static function tablasDml(array $r, array $tablas): void
    {
        foreach (array_keys($r['dml']) as $sentencia) {
            Entorno::exigir(in_array(explode(':', $sentencia)[1], $tablas, true), 'DML_FUERA_DEL_CASO');
        }
    }

    private function comprobarCache(): void
    {
        $prefix = 'ksgrp-'.$this->autorizacion['marca'].'-';
        $key = config('permission.cache.key');
        foreach ($this->pdo->query('SELECT `key` FROM cache')->fetchAll(PDO::FETCH_COLUMN) as $stored) {
            Entorno::exigir(in_array($stored, [$prefix.$key, $prefix.'illuminate:cache:flexible:created:'.$key], true), 'CLAVE_CACHE_AJENA');
        }
    }

    private function ordenar(string $primero, string $despues): void
    {
        $a = CanalBarreras::esperar(fn () => $this->canal->leer($primero, 'preparado'));
        $b = CanalBarreras::esperar(fn () => $this->canal->leer($despues, 'preparado'));
        Entorno::exigir($a['conexion'] !== $b['conexion'] && ! in_array($this->pdo->id, [$a['conexion'], $b['conexion']], true), 'PDO_NO_INDEPENDIENTES');
        $this->canal->publicar($primero, 'liberar', $a['conexion']);
        $lock = CanalBarreras::esperar(fn () => $this->canal->leer($primero, 'lock_adquirido'));
        Entorno::exigir($lock['conexion'] === $a['conexion'], 'LOCK_NO_CORRESPONDE');
        $this->canal->publicar($despues, 'liberar', $b['conexion']);
        $tabla = str_starts_with($this->autorizacion['caso'], 'MDB-10/') ? 'role_module_state' : 'users';
        $muestras = [];
        try {
            $wait = (new ObservadorInnoDb($this->pdo))->esperar($b['conexion'], $a['conexion'], $tabla, static function (array $muestra) use (&$muestras): void {
                $muestras[] = $muestra;
            });
        } finally {
            $this->guardar('observacion_espera', [
                'conexion_observadora' => $this->pdo->id,
                'conexion_espera' => $b['conexion'],
                'conexion_bloqueante' => $a['conexion'],
                'tabla_objetivo' => $tabla,
                'muestras' => $muestras,
            ]);
        }
        $this->guardar('espera_innodb', $wait);
        $this->canal->publicar($primero, 'sql_en_servidor', $a['conexion']);
    }

    private function paso(string $tag, string $op, array $f, array $extra = []): array
    {
        $this->abrir($tag, $op, $f, $extra);

        return $this->cerrar($tag);
    }

    private function abrir(string $tag, string $op, array $f, array $extra): void
    {
        $root = dirname(__DIR__, 4);
        $args = [PHP_BINARY, '-n', '-d', 'extension_dir='.ini_get('extension_dir'), '-d', 'extension=php_pdo_mysql.dll',
            '-d', 'extension=php_intl.dll', '-d', 'extension=php_mbstring.dll', '-d', 'extension=php_openssl.dll',
            __DIR__.'/ejecutar.php', 'trabajador'];
        // Archivos por hijo en el directorio privado. Evitan pipes de salida bloqueantes en Windows.
        $out = $this->evidencia.'/'.$tag.'.stdout.json';
        $err = $this->evidencia.'/'.$tag.'.stderr.log';
        $p = proc_open($args, [['pipe', 'r'], ['file', $out, 'x'], ['file', $err, 'x']], $pipes, $root, null, ['bypass_shell' => true]);
        Entorno::exigir(is_resource($p), 'HIJO_NO_INICIADO');
        $this->hijos[$tag] = ['p' => $p, 'out' => $out, 'err' => $err];
        try {
            $bytes = json_encode(['autorizacion' => $this->autorizacion, 'clave' => $this->clave,
                'evidencia' => $this->evidencia, 'fixture' => $f, 'tag' => $tag, 'op' => $op] + $extra, JSON_THROW_ON_ERROR);
            Entorno::exigir(fwrite($pipes[0], $bytes) === strlen($bytes), 'ENTRADA_HIJA');
            unset($bytes);
        } finally {
            fclose($pipes[0]);
        }
    }

    private function cerrar(string $tag): array
    {
        $hijo = $this->hijos[$tag];
        $status = CanalBarreras::esperar(function () use ($hijo) {
            $s = proc_get_status($hijo['p']);

            return $s['running'] ? null : $s;
        });
        proc_close($hijo['p']);
        unset($this->hijos[$tag]);
        Entorno::exigir($status['exitcode'] === 0 && filesize($hijo['err']) === 0 && filesize($hijo['out']) <= 65536, 'HIJO_FALLIDO');
        $r = json_decode(file_get_contents($hijo['out']), true, 32, JSON_THROW_ON_ERROR);
        Entorno::exigir(isset($r['conexion'], $r['commits'], $r['dml'], $r['resultado']), 'INFORME_HIJO');
        // El inventario exacto queda sólo en su evidencia específica.
        $this->resultados[$tag] = $tag === 'inventario' ? array_diff_key($r, ['resultado' => true]) : $r;

        return $r;
    }

    private function ausentes(): void
    {
        $pendientes = $this->pdo->query(
            "SELECT COUNT(*) FROM information_schema.PROCESSLIST WHERE ID<>CONNECTION_ID() AND (DB=DATABASE() OR USER='grpaislada')"
        )->fetchColumn();
        Entorno::exigir((int) $pendientes === 0, 'SESION_PENDIENTE');
    }

    private static function terminar(array $h): void
    {
        if (is_resource($h['p'])) {
            proc_terminate($h['p']);
            proc_close($h['p']);
        }
    }

    private function guardar(string $archivo, array $r): void
    {
        $f = fopen($this->evidencia.'/'.$archivo.'.json', 'xb');
        Entorno::exigir($f !== false, 'EVIDENCIA_NO_PUBLICADA');
        try {
            $str = json_encode($r, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT);
            Entorno::exigir(fwrite($f, $str) === strlen($str) && fflush($f), 'EVIDENCIA_NO_PUBLICADA');
        } finally {
            fclose($f);
        }
    }

    public static function diagnostico(Throwable $error): array
    {
        $m = $error->getMessage();

        return ['tipo' => $error::class, 'codigo' => preg_match('/\A[A-Z0-9_]{2,90}\z/D', $m) ? $m : 'DETALLE_RETENIDO',
            'archivo' => basename($error->getFile()), 'linea' => $error->getLine()];
    }
}
