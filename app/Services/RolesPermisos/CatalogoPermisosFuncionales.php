<?php

namespace App\Services\RolesPermisos;

use App\Enums\RoleEnum;
use App\Models\Role;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;

class CatalogoPermisosFuncionales
{
    private const AMBITOS = [
        'especialidades' => 'Especialidades de Kinesiología',
        'colegios' => 'Colegios emisores',
        'tecnicas' => 'Técnicas terapéuticas',
    ];

    private const FUNCIONES_ALTA = [
        'especialidades.consultar', 'especialidades.gestionar',
        'colegios.consultar', 'colegios.gestionar',
        'tecnicas.consultar', 'tecnicas.gestionar',
    ];

    private const CLINICOS = [
        'historias-clinicas.consultar' => ['Consultar historia clínica', 'Consultar el expediente desde un turno autorizado.'],
        'historias-clinicas.abrir' => ['Abrir historia clínica', 'Abrir el expediente mediante UC-14 A; también requiere consultar.'],
        'historias-clinicas.revisar' => ['Revisar declaración de salud', 'Revisar e incorporar una declaración mediante UC-14 C; también requiere consultar.'],
    ];

    public function delegablesRegistrados(): array
    {
        return Permission::query()->useWritePdo()->where('guard_name', 'web')->orderBy('name')->get()
            ->map($this->describir(...))->where('delegable', true)->pluck('etiqueta')->all();
    }

    public function nombresObligatorios(): array
    {
        return array_keys(self::CLINICOS);
    }

    public function describir(Permission $permiso): array
    {
        return ['id' => $permiso->getKey(), ...$this->definicion($permiso->name, $permiso)];
    }

    public function definicionesPara(array $nombres): array
    {
        $registros = Permission::query()->useWritePdo()->where('guard_name', 'web')->whereIn('name', $nombres)->get()->keyBy('name');

        return collect($nombres)->mapWithKeys(fn (string $nombre) => [$nombre => $this->definicion($nombre, $registros->get($nombre))])->all();
    }

    public function administracionDisponible(): bool
    {
        return Schema::hasColumns('permissions', ['display_name', 'description', 'capability_key', 'retired_at']);
    }

    public function opcionesAlta(): array
    {
        $opciones = [];
        foreach (self::FUNCIONES_ALTA as $clave) {
            $opciones[$clave] = $this->funcion($clave)['etiqueta'];
        }

        return $opciones;
    }

    public function funcion(?string $clave): ?array
    {
        [$ambito, $accion] = array_pad(explode('.', $clave ?? '', 2), 2, '');
        if (! isset(self::AMBITOS[$ambito]) || ! in_array($accion, ['consultar', 'gestionar'], true)) {
            return null;
        }

        return ['ambito' => $ambito, 'accion' => $accion, 'etiqueta' => ucfirst($accion).' '.lcfirst(self::AMBITOS[$ambito])];
    }

    public function definicion(string $nombre, ?Permission $permiso = null): array
    {
        if (in_array($nombre, ['catalogos.consultar', 'catalogos.gestionar'], true)) {
            $gestiona = $nombre === 'catalogos.gestionar';

            return ['nombre' => $nombre, 'etiqueta' => $gestiona ? 'Gestionar catálogos' : 'Consultar catálogos',
                'descripcion' => $gestiona ? 'Crear, modificar, inactivar y reactivar registros de los catálogos. Requiere consultar.' : 'Ver listados y detalles de los catálogos, sin datos asistenciales de pacientes.',
                'reconocido' => true, 'clasificacion' => 'Ordinario', 'obligatorio' => false, 'delegable' => true,
                'sistema' => true, 'activo' => true, 'funcion' => $gestiona ? 'Gestionar catálogos' : 'Consultar catálogos',
                'ambito' => 'Catálogos habilitados',
                'restriccion' => 'Compatible con roles personalizados y kinesiologo; no concede administración de usuarios ni acceso clínico.'];
        }
        if (str_starts_with($nombre, 'permiso.catalogos.')) {
            $permiso ??= Permission::query()->useWritePdo()->where('guard_name', 'web')->where('name', $nombre)->first();
            $clave = $permiso?->capability_key;
            $funcion = $this->funcion($clave);
            if ($funcion && $permiso->guard_name === 'web' && $permiso->display_name !== null && $permiso->description !== null
                && preg_match('/^'.preg_quote('permiso.catalogos.'.$clave, '/').'(?:\.[0-9]+)?$/D', $nombre)) {
                $activo = $permiso->retired_at === null;

                return ['nombre' => $nombre, 'etiqueta' => $permiso->display_name, 'descripcion' => $permiso->description,
                    'reconocido' => true, 'clasificacion' => 'Ordinario', 'obligatorio' => false, 'delegable' => $activo,
                    'sistema' => false, 'activo' => $activo, 'funcion' => $funcion['etiqueta'],
                    'ambito' => self::AMBITOS[$funcion['ambito']],
                    'restriccion' => $funcion['accion'] === 'gestionar'
                        ? 'Requiere consulta en el mismo catálogo o en un ámbito más amplio.'
                        : 'Consulta de este catálogo, sin acceso asistencial ni facultades administrativas.'];
            }
        }
        $datos = self::CLINICOS[$nombre] ?? null;

        return [
            'nombre' => $nombre,
            'etiqueta' => $datos[0] ?? $nombre,
            'descripcion' => $datos[1] ?? 'Definición persistida sin clasificación o consumidor verificado.',
            'reconocido' => $datos !== null,
            'clasificacion' => $datos ? 'Sensible' : 'Sin clasificación verificada',
            'obligatorio' => $datos !== null,
            'delegable' => false,
            'sistema' => $datos !== null,
            'activo' => $datos !== null,
            'funcion' => $datos[0] ?? null,
            'ambito' => $datos ? 'Contexto clínico autorizado' : null,
            'restriccion' => $datos
                ? 'Obligatorio y exclusivo de kinesiologo. No revocable desde la administración ordinaria.'
                : 'Incidencia de integridad: no disponible para delegación.',
        ];
    }

    public function composicionCompatible(array $permisos, Role $rol): bool
    {
        return ! collect($permisos)->contains(fn ($permiso) => ! $this->compatible($permiso, $rol))
            && $this->dependenciasSatisfechas($permisos);
    }

    public function dependenciasSatisfechas(array $permisos): bool
    {
        if (in_array('catalogos.consultar', $permisos, true)) {
            return true;
        }
        if (in_array('catalogos.gestionar', $permisos, true)) {
            return false;
        }
        $funciones = Permission::query()->useWritePdo()->where('guard_name', 'web')->whereIn('name', $permisos)->get()
            ->filter(fn (Permission $permiso) => $permiso->capability_key !== null && $this->describir($permiso)['delegable'])
            ->pluck('capability_key')->all();

        foreach ($funciones as $clave) {
            $funcion = $this->funcion($clave);
            if ($funcion['accion'] === 'gestionar' && ! in_array($funcion['ambito'].'.consultar', $funciones, true)) {
                return false;
            }
        }

        return true;
    }

    public function compatible(string $nombre, Role $rol, ?Permission $permiso = null): bool
    {
        if (in_array($nombre, $this->nombresObligatorios(), true)) {
            return $rol->name === 'kinesiologo';
        }

        return ($rol->name === 'kinesiologo' || RoleEnum::tryFrom($rol->name) === null)
            && $this->definicion($nombre, $permiso)['delegable'];
    }
}
