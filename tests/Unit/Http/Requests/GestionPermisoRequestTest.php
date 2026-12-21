<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Requests;

use App\Http\Requests\GestionPermisoRequest;
use Illuminate\Routing\Route;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory;
use Illuminate\Validation\Validator;
use PHPUnit\Framework\TestCase;

final class GestionPermisoRequestTest extends TestCase
{
    public function test_crud_u05_valida_los_campos_y_limites_de_la_revision_de_alta(): void
    {
        $ruta = 'permisos.crear.revisar';
        $solicitud = $this->solicitud($ruta);
        self::assertSame('permiso_crear', $solicitud->operacion());

        $limites = ['nombre' => 100, 'descripcion' => 300, 'funcion' => 64];
        $validos = array_map(static fn (int $limite): string => str_repeat('á', $limite), $limites);
        self::assertSame($validos, $this->validador($solicitud, $validos)->validated());

        foreach ($limites as $campo => $limite) {
            $sinCampo = $validos;
            unset($sinCampo[$campo]);
            self::assertSame([$campo], array_keys($this->validador($solicitud, $sinCampo)->errors()->messages()));

            foreach ([123, str_repeat('á', $limite + 1)] as $valorInvalido) {
                $datos = [$campo => $valorInvalido] + $validos;
                self::assertSame([$campo], array_keys($this->validador($solicitud, $datos)->errors()->messages()));
            }
        }
    }

    public function test_crud_u06_limita_la_revision_de_edicion_y_baja_a_los_datos_autorizados(): void
    {
        $edicion = $this->solicitud('permisos.editar.revisar');
        $baja = $this->solicitud('permisos.baja.revisar');
        $textos = ['nombre' => 'Consulta delegada', 'descripcion' => 'Descripción nueva'];
        $propuesta = $textos + ['funcion' => 'colegios.gestionar'];

        self::assertSame('permiso_editar', $edicion->operacion());
        self::assertSame($textos, $this->validador($edicion, $propuesta)->validated());
        self::assertSame('permiso_baja', $baja->operacion());
        self::assertSame([], $this->validador($baja, $propuesta)->validated());
    }

    public function test_crud_u07_exige_solo_el_contexto_en_las_tres_confirmaciones(): void
    {
        $contexto = str_repeat('a', 8192);
        $propuesta = ['nombre' => 'Cambio reenviado', 'descripcion' => 'Descripción reenviada', 'funcion' => 'colegios.gestionar'];

        foreach (['crear', 'editar', 'baja'] as $operacion) {
            $solicitud = $this->solicitud("permisos.$operacion.confirmar");
            self::assertSame("permiso_$operacion", $solicitud->operacion());
            self::assertSame(
                ['contexto' => $contexto],
                $this->validador($solicitud, ['contexto' => $contexto] + $propuesta)->validated(),
            );

            foreach ([$propuesta, ['contexto' => 123], ['contexto' => $contexto.'a']] as $datosInvalidos) {
                self::assertSame(
                    ['contexto'],
                    array_keys($this->validador($solicitud, $datosInvalidos)->errors()->messages()),
                );
            }
        }
    }

    private function solicitud(string $nombreRuta): GestionPermisoRequest
    {
        $solicitud = new GestionPermisoRequest;
        $ruta = new Route('POST', '/', ['as' => $nombreRuta]);
        $solicitud->setRouteResolver(static fn (): Route => $ruta);

        return $solicitud;
    }

    private function validador(GestionPermisoRequest $solicitud, array $datos): Validator
    {
        $fabrica = new Factory(new Translator(new ArrayLoader, 'es'));

        return $fabrica->make($datos, $solicitud->rules());
    }
}
