<?php

namespace Tests\Integration\Certificacion;

use Tests\Integration\Certificacion\Support\EnsayoFisicoPendiente;

/** Estructura futura; el selector y setUp bloquean toda ejecución. No hay aserciones físicas implementadas. */
final class ConcurrenciaCreacionMariaDbTest extends EnsayoFisicoPendiente
{
    /** MDB-03 / creacion; CA-02-05/06; T-01/06. Dos creaciones equivalentes con barreras y ambos órdenes. */
    public function test_mdb03_creacion_simultanea(): void
    {
        $this->markTestIncomplete('Protocolo físico pendiente de B-M: MDB-03/creacion.');
    }

    /** MDB-03 / replay; CA-02-06. Un comprobante y auditoría ante replay simultáneo. */
    public function test_mdb03_replay_simultaneo(): void
    {
        $this->markTestIncomplete('Protocolo físico pendiente de B-M: MDB-03/replay.');
    }

    /** MDB-03 / revocacion; CA-02-05; T-01/06. Revocación consolidada primero impide confirmar. */
    public function test_mdb03_revocacion_frente_confirmacion(): void
    {
        $this->markTestIncomplete('Protocolo físico pendiente de B-M: MDB-03/revocacion.');
    }
}
