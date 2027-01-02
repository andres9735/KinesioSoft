<?php

namespace Tests\Unit\Certificacion;

use PHPUnit\Framework\TestCase;
use Tests\Integration\Certificacion\Support\ContextoCertificacion;

final class DiagnosticoCertificacionTest extends TestCase
{
    public function test_diagnostico_sql_no_conserva_mensaje_bindings_ni_material_sensible(): void
    {
        $sql = 'select ? from `roles` where `id` = ?';
        ContextoCertificacion::falloSql($sql, ['23000', 1052, 'MARCADOR_SENSIBLE_SINTETICO']);
        $evidencia = ContextoCertificacion::evidencia();
        $this->assertSame(['sqlstate' => '23000', 'codigo_nativo' => 1052, 'plantilla_sha256' => hash('sha256', $sql)], array_last($evidencia['fallos_sql_sanitizados']));
        $this->assertStringNotContainsString('MARCADOR_SENSIBLE_SINTETICO', json_encode($evidencia, JSON_THROW_ON_ERROR));
        $this->assertStringNotContainsString($sql, json_encode($evidencia, JSON_THROW_ON_ERROR));
        ContextoCertificacion::falloSql($sql, ['dato arbitrario', 'mensaje sensible']);
        $ultimo = array_last(ContextoCertificacion::evidencia()['fallos_sql_sanitizados']);
        $this->assertNull($ultimo['sqlstate']);
        $this->assertNull($ultimo['codigo_nativo']);
    }
}
