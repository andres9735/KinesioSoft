<?php

declare(strict_types=1);

namespace Tests\Unit\Services\RolesPermisos;

use App\Models\Role;
use App\Services\RolesPermisos\CatalogoPermisosFuncionales;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use Spatie\Permission\Models\Permission;

final class CatalogoPermisosFuncionalesTest extends TestCase
{
    private const CODIGO = 'permiso.catalogos.tecnicas.consultar';

    private CatalogoPermisosFuncionales $catalogo;

    protected function setUp(): void
    {
        parent::setUp();

        $this->catalogo = new CatalogoPermisosFuncionales;
    }

    public function test_crud_u01_reconoce_solo_las_funciones_aprobadas_para_alta(): void
    {
        $opciones = [
            'especialidades.consultar' => 'Consultar especialidades de Kinesiología',
            'especialidades.gestionar' => 'Gestionar especialidades de Kinesiología',
            'colegios.consultar' => 'Consultar colegios emisores',
            'colegios.gestionar' => 'Gestionar colegios emisores',
            'tecnicas.consultar' => 'Consultar técnicas terapéuticas',
            'tecnicas.gestionar' => 'Gestionar técnicas terapéuticas',
        ];

        self::assertEquals($opciones, $this->catalogo->opcionesAlta());
        foreach ($opciones as $clave => $etiqueta) {
            [$ambito, $accion] = explode('.', $clave);
            self::assertSame(
                ['ambito' => $ambito, 'accion' => $accion, 'etiqueta' => $etiqueta],
                $this->catalogo->funcion($clave),
            );
        }

        foreach ([null, '', 'tecnicas', 'turnos.consultar', 'tecnicas.eliminar', 'tecnicas.consultar.otra'] as $claveInvalida) {
            self::assertNull($this->catalogo->funcion($claveInvalida));
        }
    }

    public function test_crud_u02_distingue_definiciones_vigentes_retiradas_e_inconsistentes(): void
    {
        foreach ([self::CODIGO, self::CODIGO.'.2'] as $codigo) {
            $datos = $this->catalogo->describir($this->permiso(['name' => $codigo]));
            self::assertSame($codigo, $datos['nombre']);
            self::assertSame('Consultar técnicas terapéuticas', $datos['funcion']);
            self::assertSame('Técnicas terapéuticas', $datos['ambito']);
            self::assertTrue($datos['reconocido']);
            self::assertTrue($datos['activo']);
            self::assertTrue($datos['delegable']);
            self::assertFalse($datos['sistema']);
        }

        $retirado = $this->catalogo->describir($this->permiso(['retired_at' => '2026-12-21 10:00:00']));
        self::assertTrue($retirado['reconocido']);
        self::assertFalse($retirado['activo']);
        self::assertFalse($retirado['delegable']);

        foreach ([
            'guard ajeno' => ['guard_name' => 'api'],
            'código incompatible' => ['name' => 'permiso.catalogos.colegios.consultar'],
            'sufijo inválido' => ['name' => self::CODIGO.'.otra'],
            'función desconocida' => ['capability_key' => 'turnos.consultar'],
            'sin nombre visible' => ['display_name' => null],
            'sin descripción' => ['description' => null],
        ] as $caso => $atributos) {
            $datos = $this->catalogo->describir($this->permiso($atributos));
            self::assertFalse($datos['reconocido'], $caso);
            self::assertFalse($datos['activo'], $caso);
            self::assertFalse($datos['delegable'], $caso);
        }
    }

    public function test_crud_u03_ocultar_el_alta_conserva_la_definicion_existente(): void
    {
        $catalogoSinOpcion = new class extends CatalogoPermisosFuncionales
        {
            public function opcionesAlta(): array
            {
                $opciones = parent::opcionesAlta();
                unset($opciones['tecnicas.consultar']);

                return $opciones;
            }
        };

        $permiso = $this->permiso();
        self::assertArrayNotHasKey('tecnicas.consultar', $catalogoSinOpcion->opcionesAlta());
        $datos = $catalogoSinOpcion->definicion($permiso->name, $permiso);

        self::assertSame($this->catalogo->definicion($permiso->name, $permiso), $datos);
        self::assertTrue($datos['activo']);
        self::assertTrue($datos['delegable']);
        self::assertSame('Técnicas terapéuticas', $datos['ambito']);
    }

    public function test_crud_u04_respeta_la_compatibilidad_y_las_definiciones_del_sistema(): void
    {
        $roles = [];
        foreach (['kinesiologo', 'recepcion', 'administrador', 'superadmin', 'paciente'] as $nombre) {
            $rol = (new ReflectionClass(Role::class))->newInstanceWithoutConstructor();
            $roles[$nombre] = $rol->setRawAttributes(['name' => $nombre, 'guard_name' => 'web']);
        }
        $clinicos = [
            'historias-clinicas.consultar',
            'historias-clinicas.abrir',
            'historias-clinicas.revisar',
        ];
        self::assertEqualsCanonicalizing($clinicos, $this->catalogo->nombresObligatorios());
        foreach ($clinicos as $codigo) {
            $datos = $this->catalogo->definicion($codigo);
            self::assertTrue($datos['sistema']);
            self::assertTrue($datos['obligatorio']);
            self::assertFalse($datos['delegable']);
            foreach ($roles as $nombre => $rol) {
                self::assertSame($nombre === 'kinesiologo', $this->catalogo->compatible($codigo, $rol), "$codigo y $nombre");
            }
        }

        $administrable = $this->permiso();
        foreach (['catalogos.consultar', 'catalogos.gestionar'] as $codigo) {
            $datos = $this->catalogo->definicion($codigo);
            self::assertTrue($datos['sistema']);
            self::assertFalse($datos['obligatorio']);
            self::assertTrue($datos['delegable']);
            foreach ($roles as $nombre => $rol) {
                self::assertSame(in_array($nombre, ['kinesiologo', 'recepcion'], true), $this->catalogo->compatible($codigo, $rol), "$codigo y $nombre");
            }
        }

        $retirado = $this->permiso(['retired_at' => '2026-12-21 10:00:00']);
        foreach ($roles as $nombre => $rol) {
            self::assertSame(in_array($nombre, ['kinesiologo', 'recepcion'], true), $this->catalogo->compatible(self::CODIGO, $rol, $administrable), $nombre);
            self::assertFalse($this->catalogo->compatible(self::CODIGO, $rol, $retirado), $nombre);
            self::assertFalse($this->catalogo->compatible('permiso.desconocido', $rol), $nombre);
        }
    }

    private function permiso(array $atributos = []): Permission
    {
        // El catálogo lee atributos. El constructor de Spatie inicializa guards y eventos ajenos a esta prueba.
        $permiso = (new ReflectionClass(Permission::class))->newInstanceWithoutConstructor();

        return $permiso->setRawAttributes($atributos + [
            'name' => self::CODIGO,
            'guard_name' => 'web',
            'capability_key' => 'tecnicas.consultar',
            'display_name' => 'Consulta delegada',
            'description' => 'Permite consultar el catálogo.',
            'retired_at' => null,
        ]);
    }
}
