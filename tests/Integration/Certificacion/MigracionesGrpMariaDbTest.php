<?php

namespace Tests\Integration\Certificacion;

use Tests\Integration\Certificacion\Support\EnsayoFisicoPendiente;

/** Estructura futura; el selector y setUp bloquean toda ejecución. No hay aserciones físicas implementadas. */
final class MigracionesGrpMariaDbTest extends EnsayoFisicoPendiente
{
    /** MDB-11 / 000001; AT-02; 000001. IDs y pivotes preexistentes conservados; índices/collation/FK/CHECK físicos. */
    public function test_mdb11_estructura_000001(): void
    {
        $this->markTestIncomplete('Protocolo físico pendiente de B-M: MDB-11/000001.');
    }

    /** MDB-11 / 000002; AT-02; 000002. Comprobante nullable y dos definiciones reales, sin conciliación implícita. */
    public function test_mdb11_estructura_000002(): void
    {
        $this->markTestIncomplete('Protocolo físico pendiente de B-M: MDB-11/000002.');
    }

    /** MDB-11 / parcial; AT-02; 000001/000002. Detección del DDL parcial, sin reintento ni reparación automática. */
    public function test_mdb11_ddl_parcial(): void
    {
        $this->markTestIncomplete('Protocolo físico pendiente de B-M: MDB-11/parcial.');
    }
}
