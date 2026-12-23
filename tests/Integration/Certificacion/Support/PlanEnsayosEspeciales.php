<?php

namespace Tests\Integration\Certificacion\Support;

use RuntimeException;

/** Plan puro MDB-08; no crea cuentas ni habilita commits. */
final class PlanEnsayosEspeciales
{
    public static function ultimoSuperadmin(array $activosAjenos, array $propios, string $orden): array
    {
        if ($activosAjenos !== [] || ! in_array($orden, ['A', 'B'], true) || count($propios) !== 2
            || ! array_is_list($propios) || ! is_int($propios[0]) || ! is_int($propios[1])
            || min($propios) < 1 || $propios[0] === $propios[1]) {
            throw new RuntimeException('MDB-08 bloqueado: requiere censo efectivo sin superadmins activos ajenos y dos fixtures distintos.');
        }
        $ids = $orden === 'A' ? $propios : array_reverse($propios);

        return ['orden' => $orden, 'primera' => ['objetivo' => $ids[0], 'esperado' => 'confirmada', 'activos' => 1],
            'segunda' => ['objetivo' => $ids[1], 'esperado' => 'rechazada_ultimo_superadmin', 'activos' => 1],
            'limpieza' => 'protocolo_con_commits_pendiente', 'habilita_ejecucion' => false];
    }
}
