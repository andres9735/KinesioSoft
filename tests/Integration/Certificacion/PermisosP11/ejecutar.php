<?php

declare(strict_types=1);

use App\Enums\RoleEnum;
use App\Models\Role;
use App\Models\User;
use App\Services\RolesPermisos\CatalogoPermisosFuncionales;
use App\Services\RolesPermisos\ConciliarIdentidadRolesService;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\MySqlConnection;
use Illuminate\Foundation\Vite;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use Spatie\Permission\Models\Permission;
use Symfony\Component\HttpFoundation\Response;
use Tests\Integration\Certificacion\Aislada\Conexion as GuardaSql;
use Tests\Integration\Certificacion\Aislada\Entorno as GuardaAislada;
use Tests\Integration\Certificacion\Aislada\Operaciones;
use Tests\Integration\Certificacion\Support\Concurrencia\CanalBarreras;

require dirname(__DIR__, 4).'/vendor/autoload.php';

ini_set('display_errors', '0');
ini_set('log_errors', '0');
ini_set('zend.exception_ignore_args', '1');

final class PdoP11 extends PDO
{
    public int $id;

    public int $vence;

    public int $commits = 0;

    public int $rollbacks = 0;

    public ?Closure $notificar = null;

    public function commit(): bool
    {
        EjecucionP11::exigir(time() < $this->vence, 'VENTANA_VENCIDA');
        ($this->notificar ?? static fn () => null)('intento_commit');
        $ok = parent::commit();
        if ($ok) {
            $this->commits++;
            ($this->notificar ?? static fn () => null)('commit_confirmado');
        }

        return $ok;
    }

    public function rollBack(): bool
    {
        $ok = parent::rollBack();
        if ($ok) {
            $this->rollbacks++;
            ($this->notificar ?? static fn () => null)('rollback_confirmado');
        }

        return $ok;
    }
}

final class EjecucionP11
{
    private const BASE = 'kinesiosoft_crud_p11';

    private const CASOS = [
        'altas-duplicadas' => ['crear', 'crear', 'especialidades.consultar', 'permiso_crear'],
        'asignacion-primero' => ['asignar', 'baja', 'colegios.consultar', 'permisos'],
        'baja-primero' => ['baja', 'asignar', 'tecnicas.consultar', 'permiso_baja'],
    ];

    private const TABLAS_BASE = ['permissions', 'role_has_permissions', 'role_module_state', 'role_operation_receipts', 'auditorias'];

    private const PDO_PHP = ['-n', '-d', 'extension_dir=C:/xampp/php/ext', '-d', 'extension=pdo_mysql', '-d', 'extension=mbstring',
        '-d', 'extension=openssl', '-d', 'extension=intl', '-d', 'extension=fileinfo'];

    private int $aserciones = 0;

    public function __construct(private readonly array $datos)
    {
        $marca = $datos['marca'] ?? '';
        $raiz = $datos['raiz'] ?? '';
        $local = realpath(getenv('LOCALAPPDATA').'/Temp');
        self::exigir($local !== false && preg_match('/\A[0-9a-f]{32}\z/D', $marca) === 1
            && is_string($raiz) && realpath($raiz) !== false && ! is_link($raiz)
            && self::ruta(realpath($raiz)) === self::ruta($local.'/ksgrp-p11-'.$marca)
            && is_dir($raiz.'/evidencia') && ! is_link($raiz.'/evidencia') && ! is_link($raiz.'/data'), 'RAIZ_NO_AUTORIZADA');
        self::exigir(is_int($datos['server_id'] ?? null) && $datos['server_id'] > 1
            && is_int($datos['vence'] ?? null) && $datos['vence'] > time() && $datos['vence'] <= time() + 3600, 'AUTORIZACION_VENCIDA');
        $casos = $datos['casos'] ?? null;
        self::exigir(is_array($casos) && $casos !== []
            && array_values(array_intersect(array_keys(self::CASOS), $casos)) === $casos, 'CASOS_FUERA_DE_AUTORIZACION');
        self::exigir(PDO::getAvailableDrivers() === ['mysql'], 'CONTROLADOR_INESPERADO');
    }

    public static function exigir(bool $condicion, string $diagnostico): void
    {
        if (! $condicion) {
            throw new RuntimeException($diagnostico);
        }
    }

    private static function ruta(string $ruta): string
    {
        return strtolower(rtrim(str_replace('\\', '/', $ruta), '/'));
    }

    private function conectar(string $cuenta): PdoP11
    {
        self::exigir(time() < $this->datos['vence'], 'VENTANA_VENCIDA');
        $clave = $this->datos['claves'][$cuenta] ?? '';
        self::exigir(in_array($cuenta, ['p11_setup', 'p11_worker', 'p11_observer'], true)
            && preg_match('/\A[0-9a-f]{64}\z/D', $clave) === 1, 'CUENTA_NO_AUTORIZADA');
        $pdo = new PdoP11('mysql:host=127.0.0.1;port=3318;dbname='.self::BASE.';charset=utf8mb4', $cuenta, $clave, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false, PDO::ATTR_PERSISTENT => false,
            PDO::ATTR_STRINGIFY_FETCHES => false, PDO::ATTR_TIMEOUT => 5, PDO::MYSQL_ATTR_MULTI_STATEMENTS => false, PDO::MYSQL_ATTR_LOCAL_INFILE => false,
        ]);
        $r = $pdo->query('SELECT DATABASE() db, CURRENT_USER() cuenta, CURRENT_ROLE() rol, CONNECTION_ID() id, @@port puerto, @@server_id servidor,
            VERSION() version, @@datadir dir, @@pid_file pid, @@bind_address bind_ip, @@event_scheduler eventos, @@log_bin binlog,
            @@tx_isolation aislamiento, @@foreign_key_checks fk, @@check_constraint_checks chk, @@default_storage_engine motor, @@autocommit auto_commit,
            @@general_log general_log, @@slow_query_log slow_log')->fetch(PDO::FETCH_ASSOC);
        self::exigir($r['db'] === self::BASE && $r['cuenta'] === $cuenta.'@127.0.0.1' && $r['rol'] === null
            && (int) $r['puerto'] === 3318 && (int) $r['servidor'] === $this->datos['server_id']
            && $r['version'] === '10.11.19-MariaDB' && self::ruta($r['dir']) === self::ruta($this->datos['raiz'].'/data')
            && self::ruta($r['pid']) === self::ruta($this->datos['raiz'].'/mariadb.pid') && $r['bind_ip'] === '127.0.0.1'
            && in_array($r['eventos'], ['OFF', 'DISABLED'], true) && (int) $r['binlog'] === 0
            && $r['aislamiento'] === 'REPEATABLE-READ' && $r['motor'] === 'InnoDB' && (int) $r['fk'] === 1
            && (int) $r['chk'] === 1 && (int) $r['auto_commit'] === 1 && (int) $r['general_log'] === 0 && (int) $r['slow_log'] === 0
            && $pdo->getAttribute(PDO::ATTR_CONNECTION_STATUS) === '127.0.0.1 via TCP/IP', 'IDENTIDAD_FISICA');
        self::exigir($pdo->query('SELECT id, marca FROM ksgrp_p11_guard')->fetchAll(PDO::FETCH_NUM) === [[1, $this->datos['marca']]], 'MARCADOR');
        $esperados = match ($cuenta) {
            'p11_setup' => ['*.*' => ['SHUTDOWN'], 'esquema' => ['ALL PRIVILEGES']],
            'p11_observer' => ['*.*' => ['PROCESS'], 'esquema' => ['SELECT']],
            default => ['*.*' => ['USAGE'], 'esquema' => ['SELECT'], 'permissions' => ['INSERT', 'UPDATE'],
                'role_module_state' => ['UPDATE'], 'role_has_permissions' => ['DELETE', 'INSERT'],
                'auditorias' => ['INSERT'], 'role_operation_receipts' => ['INSERT']],
        };
        $perfil = [];
        $scope = chr(96).str_replace('_', '\\_', self::BASE).chr(96).'.*';
        foreach ($pdo->query('SHOW GRANTS FOR CURRENT_USER()')->fetchAll(PDO::FETCH_COLUMN) as $grant) {
            self::exigir(preg_match('/\AGRANT ([A-Z, ]+) ON (\S+) TO /D', $grant, $m) === 1, 'GRANT_INESPERADO');
            $objeto = $m[2];
            $tabla = $objeto === $scope ? 'esquema' : (str_starts_with($objeto, chr(96).self::BASE.chr(96).'.') ? trim(explode('.', $objeto)[1], chr(96)) : $objeto);
            self::exigir($cuenta === 'p11_setup' || ! str_contains(strtoupper($grant), 'WITH GRANT OPTION'), 'GRANT_OPTION_INESPERADO');
            self::exigir(! isset($perfil[$tabla]), 'GRANT_DUPLICADO');
            $perfil[$tabla] = explode(', ', $m[1]);
            sort($perfil[$tabla]);
        }
        ksort($perfil);
        ksort($esperados);
        self::exigir($perfil === $esperados, 'AMBITO_SQL_INESPERADO');
        $pdo->id = (int) $r['id'];
        $pdo->vence = $this->datos['vence'];
        $pdo->exec("SET SESSION time_zone='+00:00', lock_wait_timeout=20, innodb_lock_wait_timeout=20");

        return $pdo;
    }

    private function laravel(PdoP11 $pdo, ?Closure $diagnosticarHttp = null): void
    {
        $raiz = $this->datos['raiz'];
        $vistas = 'vistas';
        if (isset($this->datos['trabajo'])) {
            $trabajo = $this->datos['trabajo'];
            $vistas .= '/'.$trabajo['caso'].'-'.$trabajo['tag'];
            self::exigir(mkdir($raiz.'/'.$vistas), 'DIRECTORIO_DE_VISTAS_NO_DISPONIBLE');
        }
        foreach (['APP_CONFIG_CACHE' => 'config', 'APP_ROUTES_CACHE' => 'rutas', 'APP_EVENTS_CACHE' => 'eventos',
            'APP_PACKAGES_CACHE' => 'paquetes', 'APP_SERVICES_CACHE' => 'servicios', 'VIEW_COMPILED_PATH' => $vistas] as $variable => $archivo) {
            putenv($variable.'='.$raiz.'/'.$archivo);
        }
        foreach (['APP_ENV=p11', 'APP_DEBUG=false', 'APP_URL=http://127.0.0.1', 'DB_CONNECTION=p11', 'DB_URL=',
            'DB_HOST=127.0.0.1', 'DB_PORT=3318', 'DB_DATABASE='.self::BASE, 'LOG_CHANNEL=null', 'CACHE_STORE=array',
            'SESSION_DRIVER=array', 'QUEUE_CONNECTION=sync', 'MAIL_MAILER=array'] as $variable) {
            putenv($variable);
        }
        $app = require dirname(__DIR__, 4).'/bootstrap/app.php';
        if ($diagnosticarHttp !== null) {
            $app->make(ExceptionHandler::class)->respondUsing($diagnosticarHttp);
        }
        $app->addAbsoluteCachePathPrefix($raiz.'/');
        $app->loadEnvironmentFrom('.env.p11-sin-archivo-'.$this->datos['marca']);
        self::exigir(! is_file($app->environmentFilePath()) && ! $app->configurationIsCached(), 'CONFIGURACION_EXTERNA');
        foreach ([$app->getCachedConfigPath(), $app->getCachedRoutesPath(), $app->getCachedEventsPath(),
            $app->getCachedPackagesPath(), $app->getCachedServicesPath()] as $ruta) {
            self::exigir(str_starts_with($ruta, $raiz.'/'), 'CACHE_FUERA_DE_INSTANCIA');
        }
        $app->make(ConsoleKernel::class)->bootstrap();
        $cfg = ['driver' => 'mysql', 'name' => 'p11', 'host' => '127.0.0.1', 'database' => self::BASE,
            'port' => 3318, 'prefix' => '', 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci'];
        config([
            'app.url' => 'http://127.0.0.1', 'app.debug' => false, 'app.timezone' => 'UTC', 'app.key' => $this->datos['app_key'],
            'database.default' => 'p11', 'database.connections' => ['p11' => $cfg],
            'logging.default' => 'null', 'session.driver' => 'array', 'session.cookie' => 'ksgrp_p11',
            'session.domain' => null, 'session.secure' => false,
            'mail.default' => 'array', 'queue.default' => 'sync', 'cache.default' => 'array', 'permission.cache.store' => 'array',
            'hashing.bcrypt.rounds' => 4, 'view.compiled' => $raiz.'/'.$vistas,
        ]);
        DB::extend('p11', static fn () => new MySqlConnection($pdo, self::BASE, '', $cfg));
        DB::connection()->setReconnector(static fn () => throw new RuntimeException('RECONEXION_NO_AUTORIZADA'));
        self::exigir(DB::connection()->getPdo() === $pdo && DB::connection()->getReadPdo() === $pdo, 'PDO_NO_FIJADO');
        // El kernel renderiza las vistas reales. La carga de activos pertenece a P12.
        $app->instance(Vite::class, new class extends Vite
        {
            public function __invoke($entrypoints, $buildDirectory = null)
            {
                return new HtmlString('');
            }
        });
    }

    private function evidencia(string $archivo, array $contenido): void
    {
        self::exigir(file_put_contents($this->datos['raiz'].'/evidencia/'.$archivo, json_encode($contenido, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT).PHP_EOL, LOCK_EX) !== false,
            'ESCRITURA_DE_EVIDENCIA');
    }

    public function campania(): void
    {
        $casos = array_intersect_key(self::CASOS, array_flip($this->datos['casos']));
        $resultados = array_fill_keys(array_keys($casos), ['estado' => 'PENDIENTE']);
        $fase = 'preflight';
        try {
            $setup = $this->conectar('p11_setup');
            $observador = $this->conectar('p11_observer');
            $this->laravel($setup);
            self::exigir($setup->query('SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE()')->fetchAll(PDO::FETCH_COLUMN) === ['ksgrp_p11_guard'], 'ESQUEMA_NO_VACIO');
            $fase = 'migraciones';
            self::exigir(Artisan::call('migrate', ['--force' => true, '--no-interaction' => true]) === 0, 'MIGRACION_FALLIDA');
            $esperadas = array_map(static fn (string $path) => basename($path, '.php'), glob(database_path('migrations/*.php')));
            sort($esperadas);
            $instaladas = DB::table('migrations')->orderBy('migration')->pluck('migration')->all();
            $tablas = DB::select("SELECT TABLE_NAME nombre, ENGINE motor FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_TYPE='BASE TABLE' ORDER BY TABLE_NAME");
            $triggers = DB::select('SELECT TRIGGER_NAME nombre FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE() ORDER BY TRIGGER_NAME');
            self::exigir($instaladas === $esperadas && in_array('2026_12_15_000001_add_managed_permission_definitions', $instaladas, true)
                && count($tablas) === 68 && count($triggers) === 4 && collect($tablas)->every(fn ($tabla) => $tabla->motor === 'InnoDB')
                && app(CatalogoPermisosFuncionales::class)->administracionDisponible(), 'ESQUEMA_INCOMPLETO');
            $indice = DB::select("SELECT COLUMN_NAME col FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE()
                AND TABLE_NAME='permissions' AND INDEX_NAME='permissions_capability_state_index' ORDER BY SEQ_IN_INDEX");
            self::exigir(array_column($indice, 'col') === ['guard_name', 'capability_key', 'retired_at'], 'INDICE_NO_CONFORME');
            foreach ([
                'permissions' => 'INSERT, UPDATE', 'role_module_state' => 'UPDATE', 'role_has_permissions' => 'INSERT, DELETE',
                'auditorias' => 'INSERT', 'role_operation_receipts' => 'INSERT',
            ] as $tabla => $alcance) {
                $setup->exec("GRANT $alcance ON ".self::BASE.".$tabla TO 'p11_worker'@'127.0.0.1'");
            }
            $fase = 'fixtures';
            $fixture = $this->fixtures();
            $rev = (int) $observador->query('SELECT revision FROM role_module_state WHERE id=1')->fetchColumn();
            $this->evidencia('preflight.json', ['base' => self::BASE, 'puerto' => 3318, 'version' => '10.11.19-MariaDB', 'motor' => 'InnoDB',
                'aislamiento' => 'REPEATABLE-READ', 'server_id' => $this->datos['server_id'], 'tablas' => count($tablas), 'migraciones' => count($instaladas),
                'triggers' => array_column($triggers, 'nombre'), 'revision' => $rev, 'fase' => 'identidades_preparadas',
                'observador' => $observador->id, 'fixture' => $fixture]);
            $nombres = array_column($tablas, 'nombre');
            foreach ($casos as $fase => [$opA, $opB, $clave, $operacion]) {
                $indice = $fixture['casos'][$fase];
                $antes = $this->inventario($observador, $nombres);
                $inicio = $this->aserciones;
                try {
                    $fisico = $this->ordenar($fase, $observador, [
                        'A' => ['op' => $opA, 'actor' => $fixture['actores']['A']],
                        'B' => ['op' => $opB, 'actor' => $fixture['actores']['B']],
                    ], $indice + ['clave' => $clave], $antes);
                    $despues = $this->inventario($observador, $nombres);
                    $persistido = $this->contrastar($observador, $fase, $indice, $clave, $operacion, $fixture['actores']['A'], $rev, $antes, $despues);
                    $resultados[$fase] = ['estado' => 'PASS', 'aserciones' => $this->aserciones - $inicio, ...$fisico, ...$persistido];
                    $this->evidencia($fase.'/resultado.json', $resultados[$fase]);
                    $rev++;
                } catch (Throwable $error) {
                    $resultados[$fase] = ['estado' => 'ERROR', 'aserciones' => $this->aserciones - $inicio, 'diagnostico' => self::diagnostico($error)];
                    $this->evidencia($fase.'/huellas-al-detener.json', $this->inventario($observador, $nombres));
                    throw $error;
                }
            }
            $this->evidencia('cierre.json', ['revision' => $rev, 'resultados' => $resultados]);
        } catch (Throwable $error) {
            $this->evidencia('detencion.json', ['etapa' => $fase, 'diagnostico' => self::diagnostico($error), 'resultados' => $resultados]);
            throw $error;
        } finally {
            $this->junit($resultados);
        }
    }

    private function fixtures(): array
    {
        return DB::transaction(function (): array {
            foreach (RoleEnum::cases() as $rol) {
                Role::create(['name' => $rol->value, 'guard_name' => 'web']);
            }
            $casos = ['altas-duplicadas' => ['rol' => null, 'permiso' => null]];
            foreach (['asignacion-primero' => 'colegios.consultar', 'baja-primero' => 'tecnicas.consultar'] as $id => $clave) {
                $rol = Role::create(['name' => 'Recepcion P11 '.$id, 'guard_name' => 'web']);
                $permiso = new Permission;
                $permiso->forceFill(['name' => 'permiso.catalogos.'.$clave, 'guard_name' => 'web', 'capability_key' => $clave,
                    'display_name' => 'Fixture P11 '.$id, 'description' => 'Definicion sintetica'])->save();
                $casos[$id] = ['rol' => $rol->id, 'permiso' => $permiso->id];
            }
            foreach (app(CatalogoPermisosFuncionales::class)->nombresObligatorios() as $nombre) {
                Permission::findOrCreate($nombre, 'web');
            }
            app(ConciliarIdentidadRolesService::class)->ejecutar([], true);
            $actores = [];
            foreach (['A' => 'administrador', 'B' => 'superadmin'] as $tag => $rol) {
                $actor = User::factory()->create(['name' => 'Actor '.$tag, 'email' => 'p11-'.$tag.'@example.test', 'remember_token' => null]);
                $actor->assignRole($rol);
                $actores[$tag] = $actor->id;
            }

            return compact('actores', 'casos');
        });
    }

    private function afirmar(bool $condicion, string $clave): void
    {
        $this->aserciones++;
        self::exigir($condicion, $clave);
    }

    private function inventario(PDO $pdo, array $tablas): array
    {
        $huellas = [];
        foreach ($tablas as $tabla) {
            self::exigir(preg_match('/\A[a-z][a-z0-9_]*\z/D', $tabla) === 1, 'NOMBRE_DE_TABLA');
            $filas = $pdo->query('SELECT * FROM '.chr(96).$tabla.chr(96))->fetchAll(PDO::FETCH_ASSOC);
            $datos = array_map(static fn (array $fila) => serialize($fila), $filas);
            sort($datos, SORT_STRING);
            $huellas[$tabla] = ['filas' => count($filas), 'sha256' => hash('sha256', serialize($datos))];
        }

        return $huellas;
    }

    private function ordenar(string $caso, PdoP11 $observador, array $tareas, array $objetivo, array $antes): array
    {
        $dir = $this->datos['raiz'].'/evidencia/'.$caso;
        self::exigir(mkdir($dir), 'EVIDENCIA_YA_EXISTE');
        $this->evidencia($caso.'/huellas-antes.json', $antes);
        $canal = new CanalBarreras($dir);
        $hijos = [];
        try {
            foreach ($tareas as $tag => $tarea) {
                $entrada = $this->datos;
                $entrada['claves'] = ['p11_worker' => $entrada['claves']['p11_worker']];
                $entrada['trabajo'] = ['caso' => $caso, 'tag' => $tag, ...$tarea, ...$objetivo];
                $proceso = proc_open([PHP_BINARY, ...self::PDO_PHP, __FILE__, 'trabajador'], [
                    0 => ['pipe', 'r'], 1 => ['file', $dir.'/'.$tag.'-resultado.json', 'w'],
                    2 => ['file', $dir.'/'.$tag.'-stderr.txt', 'w'],
                ], $tubos, dirname(__DIR__, 4), null, ['bypass_shell' => true]);
                self::exigir(is_resource($proceso), 'TRABAJADOR_NO_INICIADO');
                $hijos[$tag] = $proceso;
                $bytes = json_encode($entrada, JSON_THROW_ON_ERROR);
                self::exigir(fwrite($tubos[0], $bytes) === strlen($bytes), 'TRABAJADOR_ENTRADA_INCOMPLETA');
                fclose($tubos[0]);
            }
            $preparados = [];
            foreach ($hijos as $tag => $proceso) {
                $preparados[$tag] = $this->esperarSenal($canal, $tag, 'preparado', $proceso);
            }
            $a = $preparados['A']['conexion'];
            $b = $preparados['B']['conexion'];
            $this->afirmar(count(array_unique([$a, $b, $observador->id])) === 3, 'CONEXIONES_NO_INDEPENDIENTES');
            $canal->publicar('A', 'liberar', $a);
            $adquirido = $this->esperarSenal($canal, 'A', 'lock_adquirido', $hijos['A']);
            $this->afirmar($adquirido['conexion'] === $a, 'MUTEX_ADQUIRIDO_POR_OTRA_CONEXION');
            $canal->publicar('B', 'liberar', $b);
            $espera = $this->observar($observador, $dir, $b, $a);
            $this->evidencia($caso.'/espera.json', $espera);
            $this->afirmar(str_replace(chr(96), '', $espera['tabla']) === self::BASE.'.role_module_state'
                && $espera['indice'] === 'PRIMARY' && (string) $espera['fila'] === '1', 'ESPERA_FUERA_DEL_MUTEX');
            $canal->publicar('A', 'sql_en_servidor', $a);
            $respuestas = [];
            foreach ($hijos as $tag => $proceso) {
                $salida = CanalBarreras::esperar(static function () use ($proceso): ?int {
                    $estado = proc_get_status($proceso);

                    return $estado['running'] ? null : $estado['exitcode'];
                }, 15);
                proc_close($proceso);
                unset($hijos[$tag]);
                $respuestas[$tag] = json_decode((string) file_get_contents($dir.'/'.$tag.'-resultado.json'), true);
                self::exigir($salida === 0 && ($respuestas[$tag]['estado'] ?? null) === 'OK', 'FALLO_TRABAJADOR_'.$tag);
            }
            foreach ($respuestas as $tag => $respuesta) {
                $this->afirmar($respuesta['preparacion'] === ['commits' => (int) ($tareas[$tag]['op'] === 'asignar'), 'rollbacks' => 0],
                    'TRANSACCIONES_DE_PREPARACION_INESPERADAS');
            }
            $this->afirmar($respuestas['A']['http'] === 302 && $respuestas['A']['commits'] === 1 && $respuestas['A']['rollbacks'] === 0, 'CONFIRMACION_A_SIN_COMMIT_UNICO');
            $this->afirmar($respuestas['B']['http'] === 409 && $respuestas['B']['dml'] === [], 'B_DEBIO_RECHAZAR_SIN_DML');
            // En baja-primero, el middleware de roles recibe el 409 y cierra su transacción exterior.
            $commitExterior = $caso === 'baja-primero';
            $this->afirmar($respuestas['B']['commits'] === (int) $commitExterior && $respuestas['B']['rollbacks'] === (int) ! $commitExterior,
                'DESENLACE_NATIVO_DE_B_INESPERADO');
            $sesiones = $observador->prepare('SELECT COUNT(*) FROM information_schema.PROCESSLIST WHERE ID IN (?,?)');
            CanalBarreras::esperar(static function () use ($sesiones, $a, $b): ?bool {
                $sesiones->execute([$a, $b]);

                return (int) $sesiones->fetchColumn() === 0 ? true : null;
            }, 5);
            $this->afirmar(true, 'SIN_SESIONES_PENDIENTES');

            return ['espera' => $espera, 'trabajadores' => $respuestas];
        } finally {
            foreach ($hijos as $proceso) {
                if (proc_get_status($proceso)['running']) {
                    proc_terminate($proceso);
                }
                proc_close($proceso);
            }
        }
    }

    private function esperarSenal(CanalBarreras $canal, string $tag, string $senal, $proceso): array
    {
        return CanalBarreras::esperar(static function () use ($canal, $tag, $senal, $proceso): ?array {
            self::exigir(proc_get_status($proceso)['running'], 'TRABAJADOR_TERMINO_ANTES_DE_'.$senal.'_'.$tag);

            return $canal->leer($tag, $senal);
        }, 15);
    }

    private function observar(PDO $pdo, string $dir, int $espera, int $bloqueante): array
    {
        $sql = $pdo->prepare('SELECT rx.trx_mysql_thread_id conexion_espera, bx.trx_mysql_thread_id conexion_bloqueante,
            l.lock_table tabla, l.lock_index indice, l.lock_data fila, l.lock_mode modo
            FROM information_schema.INNODB_LOCK_WAITS w
            JOIN information_schema.INNODB_TRX rx ON rx.trx_id=w.requesting_trx_id
            JOIN information_schema.INNODB_TRX bx ON bx.trx_id=w.blocking_trx_id
            JOIN information_schema.INNODB_LOCKS l ON l.lock_id=w.requested_lock_id
            WHERE rx.trx_mysql_thread_id=? AND bx.trx_mysql_thread_id=?');

        return CanalBarreras::esperar(static function () use ($sql, $dir, $espera, $bloqueante): ?array {
            $inicio = hrtime(true);
            $sql->execute([$espera, $bloqueante]);
            $fila = $sql->fetch(PDO::FETCH_ASSOC);
            $sql->closeCursor();
            file_put_contents($dir.'/observacion.ndjson', json_encode(['inicio_ns' => $inicio, 'fin_ns' => hrtime(true),
                'utc' => gmdate('c'), 'espera' => $fila ?: null], JSON_THROW_ON_ERROR).PHP_EOL, FILE_APPEND | LOCK_EX);

            return $fila ?: null;
        }, 10, null, static fn () => usleep(150000));
    }

    private function contrastar(PDO $pdo, string $caso, array $objetivo, string $clave, string $operacion, int $actor, int $rev, array $antes, array $despues): array
    {
        $permitidas = self::TABLAS_BASE;
        $cambiadas = array_keys(array_filter($despues, fn ($huella, $tabla) => $huella !== $antes[$tabla], ARRAY_FILTER_USE_BOTH));
        $mutada = $caso === 'asignacion-primero' ? 'role_has_permissions' : 'permissions';
        $esperadas = [$mutada, ...array_slice($permitidas, 2)];
        sort($esperadas);
        sort($cambiadas);
        $this->afirmar($cambiadas === $esperadas, 'TABLAS_ALTERADAS_INESPERADAS');
        $this->afirmar($despues['auditorias']['filas'] === $antes['auditorias']['filas'] + 1
            && $despues['role_operation_receipts']['filas'] === $antes['role_operation_receipts']['filas'] + 1, 'TRAZABILIDAD_DUPLICADA');
        $estado = $pdo->query('SELECT phase, revision FROM role_module_state WHERE id=1')->fetch(PDO::FETCH_ASSOC);
        $this->afirmar($estado['phase'] === 'identidades_preparadas' && $estado['revision'] === $rev + 1, 'REVISION_INESPERADA');
        $q = $pdo->prepare('SELECT id, name, retired_at FROM permissions WHERE guard_name=? AND capability_key=? ORDER BY id');
        $q->execute(['web', $clave]);
        $filas = $q->fetchAll(PDO::FETCH_ASSOC);
        $this->afirmar(count($filas) === 1 && ($objetivo['permiso'] === null || $filas[0]['id'] === $objetivo['permiso'])
            && ($filas[0]['retired_at'] !== null) === ($caso === 'baja-primero'), 'DEFINICION_DIVERGENTE');
        $permiso = $filas[0];
        $q = $pdo->prepare('SELECT role_id FROM role_has_permissions WHERE permission_id=? ORDER BY role_id');
        $q->execute([$permiso['id']]);
        $this->afirmar($q->fetchAll(PDO::FETCH_COLUMN) === ($caso === 'asignacion-primero' ? [$objetivo['rol']] : []), 'PIVOTE_DIVERGENTE');
        $r = $pdo->query('SELECT r.id comprobante, r.operation, r.actor_user_id, r.result, a.id auditoria, a.evento, a.auditable_id, a.valores_nuevos
            FROM role_operation_receipts r JOIN auditorias a ON a.id=r.auditoria_id ORDER BY a.id DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
        $auditado = $operacion === 'permisos' ? $objetivo['rol'] : $permiso['id'];
        $evento = match ($operacion) {
            'permisos' => 'permisos_rol_modificados', 'permiso_crear' => 'permiso_creado', default => 'permiso_dado_baja',
        };
        $this->afirmar($r['operation'] === $operacion && $r['actor_user_id'] === $actor && $r['evento'] === $evento
            && $r['auditable_id'] === $auditado && json_decode($r['valores_nuevos'], true, flags: JSON_THROW_ON_ERROR)['operacion_id'] === $r['comprobante']
            && json_decode($r['result'], true, flags: JSON_THROW_ON_ERROR)['modificado'] === true, 'COMPROBANTE_NO_CORRELACIONADO');
        $this->evidencia($caso.'/huellas.json', compact('antes', 'despues'));

        return ['permiso' => $permiso, 'comprobante' => $r['comprobante'], 'auditoria' => $r['auditoria'], 'revision' => $estado['revision'], 'tablas_cambiadas' => $cambiadas];
    }

    public function trabajador(): array
    {
        $t = $this->datos['trabajo'] ?? [];
        self::exigir(in_array($t['caso'] ?? '', $this->datos['casos'], true) && in_array($t['tag'] ?? '', ['A', 'B'], true)
            && in_array($t['op'] ?? '', ['crear', 'baja', 'asignar'], true), 'TRABAJADOR_NO_AUTORIZADO');
        $dir = $this->datos['raiz'].'/evidencia/'.$t['caso'];
        $canal = new CanalBarreras($dir);
        $pdo = $this->conectar('p11_worker');
        self::exigir(class_exists(GuardaAislada::class) && class_exists(GuardaSql::class, false), 'GUARDA_SQL_NO_DISPONIBLE');
        $this->laravel($pdo, static function (Response $respuesta, Throwable $error) use ($dir, $t): Response {
            if ($respuesta->getStatusCode() >= 500) {
                $detalle = [];
                for ($e = $error; $e && count($detalle) < 4; $e = $e->getPrevious()) {
                    $detalle[] = self::diagnostico($e);
                }
                file_put_contents($dir.'/'.$t['tag'].'-http-error.json', json_encode($detalle, JSON_THROW_ON_ERROR), LOCK_EX);
            }

            return $respuesta;
        });
        $dml = [];
        $fase = 'preparacion';
        $permitidas = match ($t['op']) {
            'crear', 'baja' => ['permissions', 'role_module_state', 'role_operation_receipts', 'auditorias'],
            default => ['role_has_permissions', 'role_module_state', 'role_operation_receipts', 'auditorias'],
        };
        DB::connection()->beforeExecuting(static function (string $sql) use ($pdo, $permitidas, &$dml, &$fase): void {
            self::exigir(DB::connection()->getPdo() === $pdo, 'PDO_SUSTITUIDO');
            $op = GuardaSql::operacion($sql);
            if ($op !== null) {
                self::exigir($fase === 'confirmacion' && $pdo->inTransaction()
                    && in_array(explode(':', $op, 2)[1], $permitidas, true), 'DML_NO_AUTORIZADO');
                $dml[] = $op;
            }
        });

        $pdo->notificar = static function (string $evento) use ($dir, $t, $pdo, &$fase): void {
            Operaciones::diario($dir.'/'.$t['tag'].'-'.$fase.'-transacciones.ndjson', $evento, $pdo->id);
        };
        $actor = User::findOrFail($t['actor']);
        app('auth')->guard('web')->setUser($actor);
        [$form, $revisar, $confirmar, $metodo, $datos] = match ($t['op']) {
            'crear' => ['/permisos/crear', '/permisos/crear/revisar', '/permisos', 'POST',
                ['nombre' => 'Permiso P11 '.$t['tag'], 'descripcion' => 'Concurrencia sintetica', 'funcion' => $t['clave']]],
            'baja' => ['/permisos/'.$t['permiso'].'/baja', '/permisos/'.$t['permiso'].'/baja/revisar', '/permisos/'.$t['permiso'], 'DELETE', []],
            'asignar' => ['/roles/'.$t['rol'].'/permisos', '/roles/'.$t['rol'].'/permisos/revisar', '/roles/'.$t['rol'].'/permisos', 'PUT',
                ['permisos_presentes' => 1, 'permisos' => [$t['permiso']]]],
        };
        $cookie = [];
        $respuesta = $this->peticion($form, 'GET', [], $cookie);
        self::exigir($respuesta->getStatusCode() === 200, 'FORMULARIO_HTTP_'.$respuesta->getStatusCode());
        $csrf = app('session')->token();
        $respuesta = $this->peticion($revisar, 'POST', [...$datos, '_token' => $csrf], $cookie);
        self::exigir($respuesta->getStatusCode() === 200, 'REVISION_HTTP_'.$respuesta->getStatusCode());
        $ctx = $respuesta->original->getData()['contexto'] ?? null;
        self::exigir(is_string($ctx) && $ctx !== '', 'CONTEXTO_NO_EMITIDO');
        self::exigir(! $pdo->inTransaction() && DB::transactionLevel() === 0 && $dml === [], 'PREPARACION_CON_EFECTOS');
        $preparacion = ['commits' => $pdo->commits, 'rollbacks' => $pdo->rollbacks];
        self::exigir($preparacion === ['commits' => (int) ($t['op'] === 'asignar'), 'rollbacks' => 0], 'TRANSACCIONES_DE_PREPARACION_INESPERADAS');

        if ($t['tag'] === 'A') {
            $retenido = false;
            DB::listen(static function (QueryExecuted $evento) use ($canal, $pdo, &$retenido): void {
                if (! $retenido && str_contains(strtolower($evento->sql), 'from '.chr(96).'role_module_state'.chr(96))
                    && str_ends_with(strtolower($evento->sql), 'for update') && $evento->bindings === [1]) {
                    self::exigir($pdo->inTransaction(), 'MUTEX_SIN_TRANSACCION');
                    $retenido = true;
                    $canal->publicar('A', 'lock_adquirido', $pdo->id);
                    CanalBarreras::esperar(static fn () => $canal->leer('A', 'sql_en_servidor'));
                }
            });
        }
        $canal->publicar($t['tag'], 'preparado', $pdo->id);
        CanalBarreras::esperar(static fn () => $canal->leer($t['tag'], 'liberar'));
        $fase = 'confirmacion';
        $respuesta = $this->peticion($confirmar, $metodo, ['_token' => $csrf, 'contexto' => $ctx], $cookie);
        self::exigir(! $pdo->inTransaction() && DB::transactionLevel() === 0, 'TRANSACCION_ABIERTA');

        return ['estado' => 'OK', 'conexion' => $pdo->id, 'http' => $respuesta->getStatusCode(), 'preparacion' => $preparacion,
            'commits' => $pdo->commits - $preparacion['commits'], 'rollbacks' => $pdo->rollbacks - $preparacion['rollbacks'], 'dml' => $dml];
    }

    private function peticion(string $ruta, string $metodo, array $datos, array &$cookie): Response
    {
        $req = Request::create('http://127.0.0.1'.$ruta, $metodo, $datos, $cookie);
        $kernel = app(HttpKernel::class);
        $respuesta = $kernel->handle($req);
        foreach ($respuesta->headers->getCookies() as $c) {
            if ($c->getName() === 'ksgrp_p11') {
                $cookie[$c->getName()] = $c->getValue();
            }
        }
        $kernel->terminate($req, $respuesta);

        return $respuesta;
    }

    private function junit(array $resultados): void
    {
        $xml = new DOMDocument('1.0', 'UTF-8');
        $serie = $xml->appendChild($xml->createElement('testsuite'));
        $serie->setAttribute('name', 'CRUD-P11 MariaDB');
        $serie->setAttribute('tests', (string) count($resultados));
        $serie->setAttribute('errors', (string) count(array_filter($resultados, fn ($r) => $r['estado'] === 'ERROR')));
        $serie->setAttribute('skipped', (string) count(array_filter($resultados, fn ($r) => $r['estado'] === 'PENDIENTE')));
        $serie->setAttribute('assertions', (string) $this->aserciones);
        foreach ($resultados as $nombre => $resultado) {
            $nodo = $serie->appendChild($xml->createElement('testcase'));
            $nodo->setAttribute('name', $nombre);
            $nodo->setAttribute('assertions', (string) ($resultado['aserciones'] ?? 0));
            if ($resultado['estado'] !== 'PASS') {
                $nodo->appendChild($xml->createElement($resultado['estado'] === 'ERROR' ? 'error' : 'skipped'));
            }
        }
        $xml->formatOutput = true;
        self::exigir($xml->save($this->datos['raiz'].'/evidencia/junit.xml') !== false, 'JUNIT_NO_ESCRITO');
    }

    public function apagar(): void
    {
        $this->conectar('p11_setup')->exec('SHUTDOWN');
    }

    public static function diagnostico(Throwable $error): array
    {
        return ['tipo' => get_class($error), 'codigo' => $error->getCode(), 'archivo' => basename($error->getFile()), 'linea' => $error->getLine(),
            'control' => preg_match('/\A[A-Z0-9_]+(?:_[A-Za-z0-9]+)*\z/D', $error->getMessage()) && strlen($error->getMessage()) <= 90 ? $error->getMessage() : null,
            'traza' => array_map(static fn (array $marco) => [basename($marco['file'] ?? ''), $marco['line'] ?? null,
                $marco['class'] ?? null, $marco['function'] ?? null], array_slice($error->getTrace(), 0, 6))];
    }
}

try {
    EjecucionP11::exigir($argc === 2 && in_array($argv[1], ['campania', 'trabajador', 'apagar'], true), 'COMANDO_NO_AUTORIZADO');
    $datos = json_decode(stream_get_contents(STDIN, 32769), true, 32, JSON_THROW_ON_ERROR);
    $ejecucion = new EjecucionP11($datos);
    $resultado = match ($argv[1]) {
        'campania' => $ejecucion->campania(),
        'trabajador' => $ejecucion->trabajador(),
        'apagar' => $ejecucion->apagar(),
    };
    echo json_encode($resultado ?? ['estado' => 'PASS'], JSON_THROW_ON_ERROR).PHP_EOL;
} catch (Throwable $error) {
    echo json_encode(['estado' => 'ERROR', 'diagnostico' => EjecucionP11::diagnostico($error)], JSON_THROW_ON_ERROR).PHP_EOL;
    exit(1);
}
