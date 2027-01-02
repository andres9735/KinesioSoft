<?php

declare(strict_types=1);

namespace Tests\Integration\Certificacion\Mdb11;

use Certificacion\Grp02\Nucleo;
use Illuminate\Cache\CacheManager;
use Illuminate\Container\Container;
use Illuminate\Database\Connectors\ConnectionFactory;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Migrations\DatabaseMigrationRepository;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Database\MySqlConnection;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use PDO;
use RuntimeException;

final class Entorno
{
    public function __construct(private readonly array $datos, string $comando)
    {
        Contrato::validar($datos, $comando, time());
        Contrato::exigir(PDO::getAvailableDrivers() === ['mysql'], 'CONTROLADOR_PDO_INESPERADO');
        $temp = realpath((string) getenv('LOCALAPPDATA').'/Temp');
        $raiz = $datos['raiz'] ?? null;
        Contrato::exigir($temp !== false && is_string($raiz) && realpath($raiz) !== false
            && Contrato::ruta(realpath($raiz)) === Contrato::ruta($temp.'/ksgrp-mdb11-'.$datos['marca'])
            && Contrato::ruta(realpath($raiz)) === Contrato::ruta($raiz) && ! is_link($raiz), 'RAIZ_NO_AUTORIZADA');
        foreach (['data', 'evidencia'] as $directorio) {
            $ruta = $raiz.'/'.$directorio;
            Contrato::exigir(is_dir($ruta) && ! is_link($ruta) && Contrato::ruta(realpath($ruta)) === Contrato::ruta($ruta), 'DIRECTORIO_NO_AUTORIZADO');
        }
    }

    public function carpeta(): string
    {
        return $this->datos['raiz'].'/evidencia';
    }

    public function conectar(bool $lector = false): PDO
    {
        Contrato::exigir(time() < $this->datos['vence'], 'VENTANA_VENCIDA');
        $cuenta = $lector ? 'mdb11_lector' : 'mdb11_migrador';
        $clave = $this->datos['claves'][$cuenta] ?? null;
        Contrato::exigir(is_string($clave) && preg_match('/\A[0-9a-f]{64}\z/D', $clave) === 1, 'CUENTA_NO_AUTORIZADA');
        $pdo = new PDO('mysql:host=127.0.0.1;port=3318;dbname='.Contrato::BASE.';charset=utf8mb4', $cuenta, $clave, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false, PDO::ATTR_PERSISTENT => false,
            PDO::ATTR_STRINGIFY_FETCHES => false, PDO::ATTR_TIMEOUT => 5, PDO::MYSQL_ATTR_MULTI_STATEMENTS => false,
            PDO::MYSQL_ATTR_LOCAL_INFILE => false,
        ]);
        $identidad = $pdo->query('SELECT DATABASE() db, CURRENT_USER() cuenta, CURRENT_ROLE() rol, CONNECTION_ID() id,
            @@port puerto, @@server_id servidor, VERSION() version, @@datadir dir, @@pid_file pid, @@bind_address bind_ip,
            @@event_scheduler eventos, @@log_bin binlog, @@tx_isolation aislamiento, @@foreign_key_checks fk,
            @@check_constraint_checks chk, @@default_storage_engine motor, @@autocommit auto_commit,
            @@general_log general_log, @@slow_query_log slow_log')->fetch(PDO::FETCH_ASSOC);
        Contrato::validarIdentidad($identidad, $this->datos, $cuenta, $pdo->getAttribute(PDO::ATTR_CONNECTION_STATUS));
        $perfil = [];
        foreach ($pdo->query('SHOW GRANTS FOR CURRENT_USER()')->fetchAll(PDO::FETCH_COLUMN) as $grant) {
            Contrato::exigir(preg_match('/\AGRANT ([A-Z, ]+) ON (\S+) TO /D', $grant, $m) === 1
                && ! isset($perfil[$m[2]]) && ! str_contains(strtoupper($grant), 'WITH GRANT OPTION'), 'GRANT_INESPERADO');
            $perfil[$m[2]] = explode(', ', $m[1]);
            sort($perfil[$m[2]]);
        }
        $scope = '`kinesiosoft\_mdb11`.*';
        Contrato::exigir(count($perfil) === 2 && ($perfil['*.*'] ?? null) === ($lector ? ['PROCESS'] : ['SHUTDOWN'])
            && ($perfil[$scope] ?? null) === ($lector ? ['SELECT'] : ['ALTER', 'CREATE', 'DELETE', 'DROP', 'INDEX', 'INSERT', 'REFERENCES', 'SELECT', 'TRIGGER', 'UPDATE']), 'AMBITO_SQL_INESPERADO');
        Contrato::exigir($pdo->query('SELECT id, marca FROM ksgrp_mdb11_guard ORDER BY id')->fetchAll(PDO::FETCH_NUM) === [[1, $this->datos['marca']]], 'MARCADOR_INVALIDO');
        $pdo->exec("SET SESSION time_zone='+00:00', lock_wait_timeout=20, innodb_lock_wait_timeout=20");
        Contrato::exigir(file_put_contents($this->carpeta().'/identidad-'.$cuenta.'.json',
            json_encode($identidad, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT), LOCK_EX) !== false, 'IDENTIDAD_NO_REGISTRADA');

        return $pdo;
    }

    public function migrador(PDO $pdo): Migrator
    {
        $config = ['driver' => 'mysql', 'name' => 'mdb11', 'database' => Contrato::BASE, 'prefix' => '',
            'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci'];
        $conexion = new MySqlConnection($pdo, Contrato::BASE, '', $config);
        Nucleo::contexto($conexion);
        $app = Container::getInstance();
        $permission = require dirname(__DIR__, 4).'/config/permission.php';
        $permission['cache']['store'] = 'array';
        $app['config']->set('permission', $permission);
        $app['config']->set('database', ['default' => 'mdb11', 'connections' => ['mdb11' => $config]]);
        $app->instance('cache', new CacheManager($app));
        $manager = new DatabaseManager($app, new ConnectionFactory($app));
        $manager->extend('mdb11', static fn () => $conexion);
        $manager->setReconnector(static fn () => throw new RuntimeException('RECONEXION_NO_AUTORIZADA'));
        DB::swap($manager);
        Contrato::exigir($manager->connection()->getPdo() === $pdo && $manager->connection()->getReadPdo() === $pdo, 'PDO_NO_FIJADO');
        $conexion->beforeExecuting(function (string $sql): void {
            Contrato::exigir(time() < $this->datos['vence'] && ! preg_match('/\b(?:kinesiosoft_db|kinesiosoftcert)\b/i', $sql), 'SENTENCIA_FUERA_DE_AUTORIZACION');
        });
        $repo = new DatabaseMigrationRepository($manager, 'migrations');
        $repo->createRepository();

        return new Migrator($repo, $manager, new Filesystem);
    }
}
