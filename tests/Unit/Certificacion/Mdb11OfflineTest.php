<?php

declare(strict_types=1);

namespace Tests\Unit\Certificacion;

use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Facade;
use PDO;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Integration\Certificacion\Mdb11\Contrato;
use Tests\Integration\Certificacion\Mdb11\Entorno;

final class Mdb11OfflineTest extends TestCase
{
    private const AHORA = 1_800_000_000;

    private static function entrada(): array
    {
        return ['base' => Contrato::BASE, 'puerto' => 3318, 'casos' => ['000001'], 'autoriza_ddl' => true,
            'etapa' => 'campania', 'huella_previa' => '', 'vence' => self::AHORA + 600, 'server_id' => 99, 'marca' => str_repeat('a', 32)];
    }

    public static function destinosYSelectoresInvalidos(): array
    {
        return [
            'desarrollo' => [['base' => 'kinesiosoft_db'], 'DESTINO_O_SELECTOR_NO_AUTORIZADO'],
            'certificacion permanente' => [['base' => 'kinesiosoftcert'], 'DESTINO_O_SELECTOR_NO_AUTORIZADO'],
            'puerto permanente' => [['puerto' => 3307], 'DESTINO_O_SELECTOR_NO_AUTORIZADO'],
            'variante de otra campania' => [['casos' => ['MDB-10']], 'DESTINO_O_SELECTOR_NO_AUTORIZADO'],
            'dos variantes' => [['casos' => ['000001', '000002']], 'DESTINO_O_SELECTOR_NO_AUTORIZADO'],
            'sin DDL autorizado' => [['autoriza_ddl' => false], 'DESTINO_O_SELECTOR_NO_AUTORIZADO'],
            'recuperacion sin huella' => [['casos' => ['parcial'], 'etapa' => 'recuperar'], 'DESTINO_O_SELECTOR_NO_AUTORIZADO'],
            'ventana vencida' => [['vence' => self::AHORA], 'AUTORIZACION_INVALIDA'],
        ];
    }

    #[DataProvider('destinosYSelectoresInvalidos')]
    public function test_rechaza_destino_o_autorizacion_invalida(array $cambio, string $error): void
    {
        $this->expectExceptionMessage($error);
        $this->expectException(RuntimeException::class);
        Contrato::validar($cambio + self::entrada(), $cambio['etapa'] ?? 'campania', self::AHORA);
    }

    public function test_tres_variantes_validas_y_recuperacion_vinculada(): void
    {
        foreach (Contrato::CASOS as $caso) {
            Contrato::validar(['casos' => [$caso]] + self::entrada(), 'campania', self::AHORA);
        }
        Contrato::validar(['casos' => ['parcial'], 'etapa' => 'recuperar', 'huella_previa' => str_repeat('f', 64)] + self::entrada(), 'recuperar', self::AHORA);
        self::assertCount(64, Contrato::archivos());
        self::assertSame([Contrato::PRIMERA, Contrato::SEGUNDA], array_slice(array_keys(Contrato::archivos()), -2));
    }

    public function test_entrada_fisica_se_bloquea_sin_driver(): void
    {
        self::assertNotContains('mysql', PDO::getAvailableDrivers());
        $this->expectExceptionMessage('CONTROLADOR_PDO_INESPERADO');
        new Entorno(['vence' => time() + 600] + self::entrada(), 'campania');
    }

    public function test_compila_ambas_migraciones_reales_con_pdo_prohibido(): void
    {
        $app = Container::getInstance();
        $fachada = Facade::getFacadeApplication();
        $eventos = Model::getEventDispatcher();
        $resolver = Model::getConnectionResolver();
        $zona = date_default_timezone_get();
        try {
            $plan = Contrato::compilacion();
            $primera = array_column($plan['000001'], 'query');
            $segunda = array_column($plan['000002'], 'query');
            self::assertCount(11, $primera);
            self::assertStringContainsString('varbinary(1600)', strtolower(implode(' ', $primera)));
            self::assertStringContainsString('utf8mb4_bin', implode(' ', $primera));
            self::assertSame(7, $plan['colision']);
            self::assertCount(3, $segunda);
            self::assertStringContainsString('`auditoria_id` bigint unsigned null', strtolower($segunda[0]));
            self::assertSame('catalogos.consultar', $plan['000002'][1]['bindings'][0]);
            self::assertSame('catalogos.gestionar', $plan['000002'][2]['bindings'][0]);
            self::assertSame('web', $plan['000002'][2]['bindings'][1]);
        } finally {
            Container::setInstance($app);
            Facade::clearResolvedInstances();
            Facade::setFacadeApplication($fachada);
            $resolver ? Model::setConnectionResolver($resolver) : Model::unsetConnectionResolver();
            $eventos ? Model::setEventDispatcher($eventos) : Model::unsetEventDispatcher();
            date_default_timezone_set($zona);
        }
    }

    public function test_preflight_rechaza_deriva_del_servidor_aunque_coincida_el_puerto(): void
    {
        $datos = ['raiz' => 'C:/fixture/ksgrp-mdb11'] + self::entrada();
        $identidad = ['db' => Contrato::BASE, 'cuenta' => 'mdb11_migrador@127.0.0.1', 'rol' => null,
            'puerto' => 3318, 'servidor' => 99, 'version' => '10.11.19-MariaDB', 'dir' => 'C:\\fixture\\ksgrp-mdb11\\data\\',
            'pid' => 'C:/fixture/ksgrp-mdb11/mariadb.pid', 'bind_ip' => '127.0.0.1', 'eventos' => 'OFF', 'binlog' => 0,
            'aislamiento' => 'REPEATABLE-READ', 'motor' => 'InnoDB', 'fk' => 1, 'chk' => 1, 'auto_commit' => 1,
            'general_log' => 0, 'slow_log' => 0];
        Contrato::validarIdentidad($identidad, $datos, 'mdb11_migrador', '127.0.0.1 via TCP/IP');
        $identidad['dir'] = 'C:/MariaDB/data';
        $this->expectExceptionMessage('IDENTIDAD_FISICA');
        Contrato::validarIdentidad($identidad, $datos, 'mdb11_migrador', '127.0.0.1 via TCP/IP');
    }

    public function test_colision_especifica_y_delta_del_fallo_parcial(): void
    {
        self::assertTrue(Contrato::esColision('42S01', 1050, 'CREATE TABLE role_module_state (id INTEGER)'));
        self::assertFalse(Contrato::esColision('42S01', 1050, 'CREATE TABLE role_operation_receipts (id INTEGER)'));
        self::assertFalse(Contrato::esColision('HY000', 1205, 'CREATE TABLE role_module_state (id INTEGER)'));
        $antes = ['ddl' => ['roles' => 'legado', 'role_module_state' => 'centinela'], 'filas' => ['roles' => 'original'], 'triggers' => []];
        $despues = ['ddl' => ['roles' => 'extendido', 'role_module_state' => 'centinela', 'role_name_reservations' => 'nueva'],
            'filas' => ['roles' => 'ampliado', 'role_name_reservations' => 'vacia'], 'triggers' => []];
        Contrato::validarCambios($antes, $despues, 'parcial');
        $despues['filas']['migrations'] = 'registro inesperado';
        $this->expectExceptionMessage('EFECTOS_FUERA_DEL_CONTRATO');
        Contrato::validarCambios($antes, $despues, 'parcial');
    }
}
