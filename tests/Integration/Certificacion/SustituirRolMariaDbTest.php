<?php

namespace Tests\Integration\Certificacion;

use Tests\Integration\Certificacion\Support\ContratosSustitucion;
use Tests\Integration\Certificacion\Support\MariaDbCertificacionTestCase;

/** Contratos transaccionales preparados offline; concurrencia aún bloqueada por el selector. */
final class SustituirRolMariaDbTest extends MariaDbCertificacionTestCase
{
    use ContratosSustitucion;

    /** MDB-07 / simultanea; CA-05-01/08. Un rol final sin acumulación, conflicto verificado por conexión nueva. */
    public function test_mdb07_sustituciones_simultaneas(): void
    {
        $this->markTestIncomplete('Protocolo físico pendiente de B-M: MDB-07/simultanea.');
    }

    /** MDB-08 / orden-a; CA-05-05. Dos superadmins propios; nunca cero activos, orden A. */
    public function test_mdb08_inactivacion_orden_a(): void
    {
        $this->markTestIncomplete('Protocolo físico pendiente de B-M: MDB-08/orden-a.');
    }

    /** MDB-08 / orden-b; CA-05-05. Mismos controles con fixtures nuevos y orden B. */
    public function test_mdb08_inactivacion_orden_b(): void
    {
        $this->markTestIncomplete('Protocolo físico pendiente de B-M: MDB-08/orden-b.');
    }
}
