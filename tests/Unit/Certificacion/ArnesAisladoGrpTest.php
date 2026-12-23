<?php

namespace Tests\Unit\Certificacion;

use App\Actions\HistoriaClinica\AbrirHistoriaClinicaAction;
use App\Actions\RolesPermisos\CambiarRolUsuarioAction;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Facade;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Integration\Certificacion\Aislada\Conexion;
use Tests\Integration\Certificacion\Aislada\Entorno;
use Tests\Integration\Certificacion\Aislada\PdoEnsayo;

final class ArnesAisladoGrpTest extends TestCase
{
    public static function consultasFueraDeAlcance(): array
    {
        return [
            ['CREATE TABLE ajena(id int)'],
            ['DELETE FROM kinesiosoft_db.users'],
            ['SELECT * FROM kinesiosoftcert.users'],
            ['SELECT 1; SELECT 2'],
            ['SELECT * FROM users INTO OUTFILE \'/tmp/filas\''],
        ];
    }

    #[DataProvider('consultasFueraDeAlcance')]
    public function test_rechaza_ddl_destinos_permanentes_y_escape_de_sentencias(string $sql): void
    {
        class_exists(Entorno::class);
        $this->expectException(RuntimeException::class);
        Conexion::operacion($sql);
    }

    public function test_clasifica_lectura_y_dml_real_de_laravel(): void
    {
        class_exists(Entorno::class);
        self::assertNull(Conexion::operacion('select * from '.chr(96).'users'.chr(96).' for update'));
        self::assertSame('insert:cache', Conexion::operacion('insert into '.chr(96).'cache'.chr(96).' ('.chr(96).'key'.chr(96).') values (?) on duplicate key update '.chr(96).'key'.chr(96).' = values('.chr(96).'key'.chr(96).')'));
        self::assertSame('delete:model_has_permissions', Conexion::operacion('delete from '.chr(96).'model_has_permissions'.chr(96).' where '.chr(96).'model_id'.chr(96).' = ?'));
        self::assertSame('update:role_module_state', Conexion::operacion('update '.chr(96).'role_module_state'.chr(96).' set '.chr(96).'phase'.chr(96).' = ?'));
    }

    public function test_bloquea_destino_permanente_y_ventana_vencida_sin_pdo_mysql(): void
    {
        self::assertNotContains('mysql', \PDO::getAvailableDrivers());
        $base = ['caso' => Entorno::CASOS[0], 'base' => Entorno::BASE, 'puerto' => Entorno::PUERTO,
            'autoriza' => 'MARIADB_DESCARTABLE_CON_COMMITS', 'server_id' => 99, 'marca' => str_repeat('a', 32),
            'vence_utc' => gmdate('Y-m-d\TH:i:s\Z', time() - 10)];
        foreach (['AUTORIZACION_AISLADA' => ['base' => 'kinesiosoft_db', 'puerto' => 3307], 'VENTANA_AISLADA' => []] as $motivo => $cambio) {
            try {
                Entorno::validar($cambio + $base, Entorno::CASOS[0]);
                self::fail('Se admitió un manifiesto incompatible.');
            } catch (RuntimeException $e) {
                self::assertSame($motivo, $e->getMessage());
            }
        }
    }

    public function test_vencimiento_detiene_el_commit_antes_de_invocar_pdo(): void
    {
        class_exists(Entorno::class);
        $p = (new \ReflectionClass(PdoEnsayo::class))->newInstanceWithoutConstructor();
        $p->venceEn = time() - 1;
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('VENTANA_VENCIDA_ANTES_COMMIT');
        $p->commit();
    }

    public function test_contenedor_aislado_usa_el_pdo_entregado_e_inicializa_dependencias_sin_conexion(): void
    {
        self::assertNotContains('mysql', \PDO::getAvailableDrivers());
        class_exists(Entorno::class);
        $p = (new \ReflectionClass(PdoEnsayo::class))->newInstanceWithoutConstructor();
        $anterior = Container::getInstance();
        $facades = Facade::getFacadeApplication();
        $conexion = Model::getConnectionResolver();
        $eventos = Model::getEventDispatcher();
        try {
            $app = Entorno::laravel($p, str_repeat('f', 32));
            self::assertSame($p, $app['db']->connection()->getReadPdo());
            self::assertSame('array', $app['config']->get('session.driver'));
            self::assertSame('database', $app['config']->get('cache.default'));
            $encrypter = $app->make('encrypter');
            self::assertSame('contexto-sintetico', $encrypter->decryptString($encrypter->encryptString('contexto-sintetico')));
            self::assertInstanceOf(AbrirHistoriaClinicaAction::class, $app->make(AbrirHistoriaClinicaAction::class));
            self::assertInstanceOf(CambiarRolUsuarioAction::class, $app->make(CambiarRolUsuarioAction::class));
        } finally {
            Container::setInstance($anterior);
            Facade::clearResolvedInstances();
            Facade::setFacadeApplication($facades);
            $conexion ? Model::setConnectionResolver($conexion) : Model::unsetConnectionResolver();
            $eventos ? Model::setEventDispatcher($eventos) : Model::unsetEventDispatcher();
        }
    }
}
