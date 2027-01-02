<?php

namespace Tests\Integration\Certificacion;

use Tests\Integration\Certificacion\Support\EnsayoFisicoPendiente;

/** Estructura futura; el selector y setUp bloquean toda ejecución. No hay aserciones físicas implementadas. */
final class PermisosEfectivosMariaDbTest extends EnsayoFisicoPendiente
{
    /** MDB-09 / revocacion-primero; T-06/07; AT-09. Contexto clínico antiguo se deniega tras revocación consolidada. */
    public function test_mdb09_revocacion_precede_operacion(): void
    {
        $this->markTestIncomplete('Protocolo físico pendiente de B-M: MDB-09/revocacion-primero.');
    }

    /** MDB-09 / operacion-primero; T-06/07; AT-09. Operación protegida puede terminar; siguiente denegada. */
    public function test_mdb09_operacion_precede_revocacion(): void
    {
        $this->markTestIncomplete('Protocolo físico pendiente de B-M: MDB-09/operacion-primero.');
    }

    /** MDB-09 / fallo-cache; T-06/07; AT-09. Fallo posterior de caché no rehabilita autorización. */
    public function test_mdb09_fallo_invalidacion(): void
    {
        $this->markTestIncomplete('Protocolo físico pendiente de B-M: MDB-09/fallo-cache.');
    }
}
