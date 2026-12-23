<?php

namespace Tests\Integration\Certificacion\Support;

use App\Actions\RolesPermisos\RenombrarRolAction;
use App\Services\RolesPermisos\NormalizarDenominacionRol;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

trait ContratosIdentidades
{
    /** MDB-02/unicode; DT-02 y CA-GRP-02-03/04, CA-GRP-03-02/07. */
    public function test_mdb02_equivalencia_unicode(): void
    {
        $actor = $this->usuarioPropio('administrador');
        $a = $this->rolPropio('A');
        $b = $this->rolPropio('B');
        $nombre = $this->namespaceFixture.' Coordinación';
        $ctx = $this->revisionCert($actor, 'renombrar', $a->id, ['denominacion' => $nombre]);
        app(RenombrarRolAction::class)->ejecutar($actor, $a->id, $ctx, 'certificacion-individual');
        foreach ([mb_strtoupper($nombre), ' '.$this->namespaceFixture." Coordinacio\u{0301}n "] as $variante) {
            try {
                $this->revisionCert($actor, 'renombrar', $b->id, ['denominacion' => $variante]);
                $this->fail('Una identidad no puede apropiarse de una reserva equivalente.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('denominacion', $e->errors());
            }
        }
        $distinto = $this->namespaceFixture.'  Coordinación';
        $ctx = $this->revisionCert($actor, 'renombrar', $b->id, ['denominacion' => $distinto]);
        app(RenombrarRolAction::class)->ejecutar($actor, $b->id, $ctx, 'certificacion-individual');
        $this->assertSame($nombre, $a->fresh()->name);
        $this->assertSame($distinto, $b->fresh()->name);
        $this->assertSame(2, DB::table('role_name_reservations')->where('role_id', $a->id)->count());
        $this->assertSame(2, DB::table('role_name_reservations')->where('role_id', $b->id)->count());
        $this->get(route('roles.show', $a->id))->assertOk()->assertSeeText($nombre);
    }

    /** MDB-02/clave-larga; índice completo y unicidad de sufijos posteriores al byte 191. */
    public function test_mdb02_indice_completo(): void
    {
        $actor = $this->usuarioPropio('administrador');
        $prefijo = $this->namespaceFixture.' '.str_repeat('界', 75);
        $claves = [];
        foreach (['甲', '乙'] as $i => $final) {
            $r = $this->rolPropio('Largo'.$i);
            $nombre = $prefijo.$final;
            $n = app(NormalizarDenominacionRol::class)->normalizar($nombre);
            $this->assertGreaterThan(191, strlen($n['clave']));
            $ctx = $this->revisionCert($actor, 'renombrar', $r->id, ['denominacion' => $nombre]);
            app(RenombrarRolAction::class)->ejecutar($actor, $r->id, $ctx, 'certificacion-individual');
            $this->assertSame($n['clave'], DB::table('role_name_reservations')->where('role_id', $r->id)->where('denomination', $nombre)->value('normalized_key'));
            $claves[] = $n['clave'];
        }
        $this->assertSame(substr($claves[0], 0, 191), substr($claves[1], 0, 191));
        $this->assertNotSame($claves[0], $claves[1]);
        $this->comprobarIndiceReserva();
    }

    /** MDB-02/fk-restrict; la restricción real impide borrar el rol propio con reserva. */
    public function test_mdb02_fk_restrict(): void
    {
        $r = $this->rolPropio('Restrict');
        $reserva = DB::table('role_name_reservations')->where('role_id', $r->id)->value('id');
        try {
            DB::table('roles')->where('id', $r->id)->delete();
            $this->fail('La FK RESTRICT debe rechazar el DELETE técnico del fixture.');
        } catch (QueryException $e) {
            $this->assertSame('23000', $e->errorInfo[0]);
            if (DB::getDriverName() === 'mysql') {
                $this->assertSame(1451, $e->errorInfo[1]);
            }
        }
        $this->assertTrue(DB::table('roles')->where('id', $r->id)->exists());
        $this->assertTrue(DB::table('role_name_reservations')->where('id', $reserva)->where('role_id', $r->id)->exists());
    }
}
