<?php

namespace Tests\Integration\Certificacion\Support;

use PHPUnit\Framework\TestCase;
use RuntimeException;

/** Contratos de suites futuras: no sustituyen una implementación ni abren PDO. */
abstract class EnsayoFisicoPendiente extends TestCase
{
    final protected function setUp(): void
    {
        throw new RuntimeException('PENDIENTE B-M: implementar y autorizar protocolo físico/destino antes de habilitar este contrato.');
    }
}
