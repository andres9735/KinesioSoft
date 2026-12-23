<?php

namespace Tests\Integration\Certificacion;

use PHPUnit\Framework\TestCase;
use Tests\Integration\Certificacion\Support\Concurrencia\CampaniaConcurrencia;
use Tests\Integration\Certificacion\Support\Concurrencia\PlanConcurrencia;

/** No descubierto por phpunit.cert.xml. Cada método exige propósito/paquete propios. */
final class ConcurrenciaGrpMariaDbTest extends TestCase
{
    protected function setUp(): void
    {
        $this->assertSame($this->name(), CampaniaConcurrencia::seleccion()['metodo']);
    }

    private function comprobar(): void
    {
        $rows = CampaniaConcurrencia::ejecutar($this->name());
        $this->assertCount(count(CampaniaConcurrencia::seleccion()['ordenes']), $rows);
        foreach ($rows as $r) {
            $this->assertSame('FINALIZADO', $r['estado']);
            $this->assertTrue($r['conexiones_independientes']);
            $this->assertTrue($r['espera_servidor_verificada']);
            $this->assertTrue($r['orden_causal']);
            $this->assertTrue($r['verificacion_nueva_conexion']);
            $this->assertSame([], $r['funcional']['errores']);
            $this->assertSame(1, $r['funcional']['eventos_cambio']);
            $this->assertTrue($r['terminal']['comparacion']['originales_iguales']);
            PlanConcurrencia::retiro($r['terminal']['retiro']);
            $this->addToAssertionCount(1);
            $this->assertSame(3, $r['terminal']['retiro']['revision_despues'] - $r['terminal']['retiro']['revision_antes']);
        }
    }

    public function test_mdb03_creacion_simultanea(): void
    {
        $this->comprobar();
    }

    public function test_mdb03_replay_simultaneo(): void
    {
        $this->comprobar();
    }

    public function test_mdb03_revocacion_frente_confirmacion(): void
    {
        $this->comprobar();
    }

    public function test_mdb04_renombrados_concurrentes(): void
    {
        $this->comprobar();
    }

    public function test_mdb04_configuraciones_concurrentes(): void
    {
        $this->comprobar();
    }

    public function test_mdb05_asignacion_precede_baja(): void
    {
        $this->comprobar();
    }

    public function test_mdb05_baja_precede_asignacion(): void
    {
        $this->comprobar();
    }

    public function test_mdb07_sustituciones_simultaneas(): void
    {
        $this->comprobar();
    }

    public function test_mdb08_inactivacion_orden_a(): void
    {
        $this->comprobar();
    }

    public function test_mdb08_inactivacion_orden_b(): void
    {
        $this->comprobar();
    }
}
