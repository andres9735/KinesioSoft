<?php

namespace Tests\Integration\Certificacion;

use Tests\Integration\Certificacion\Support\ContratosComposicion;
use Tests\Integration\Certificacion\Support\MariaDbCertificacionTestCase;

/** Contratos transaccionales preparados offline; concurrencia aún bloqueada por el selector. */
final class ConfigurarPermisosMariaDbTest extends MariaDbCertificacionTestCase
{
    use ContratosComposicion;

    /** MDB-04 / permisos; CA-04-07. Dos composiciones, sin sobrescritura silenciosa. */
    public function test_mdb04_configuraciones_concurrentes(): void
    {
        $this->markTestIncomplete('Protocolo físico pendiente de B-M: MDB-04/permisos.');
    }
}
