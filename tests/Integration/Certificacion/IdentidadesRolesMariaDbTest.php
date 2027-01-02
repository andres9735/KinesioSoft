<?php

namespace Tests\Integration\Certificacion;

use Tests\Integration\Certificacion\Support\ContratosIdentidades;
use Tests\Integration\Certificacion\Support\MariaDbCertificacionTestCase;

/** Contratos transaccionales preparados offline; concurrencia aún bloqueada por el selector. */
final class IdentidadesRolesMariaDbTest extends MariaDbCertificacionTestCase
{
    use ContratosIdentidades;

    /** MDB-04 / renombrar; CA-03-06. Dos revisiones y reservas equivalentes, ambos órdenes. */
    public function test_mdb04_renombrados_concurrentes(): void
    {
        $this->markTestIncomplete('Protocolo físico pendiente de B-M: MDB-04/renombrar.');
    }

    /** MDB-05 / asignacion-primero; CA-03-05/07; D-09.10. Asignación gana y baja pierde. */
    public function test_mdb05_asignacion_precede_baja(): void
    {
        $this->markTestIncomplete('Protocolo físico pendiente de B-M: MDB-05/asignacion-primero.');
    }

    /** MDB-05 / baja-primero; CA-03-05/07; D-09.10. Baja gana y asignación pierde. */
    public function test_mdb05_baja_precede_asignacion(): void
    {
        $this->markTestIncomplete('Protocolo físico pendiente de B-M: MDB-05/baja-primero.');
    }
}
