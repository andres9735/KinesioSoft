<?php

namespace Tests\Integration\Certificacion\Support;

use App\Models\User;
use RuntimeException;

/** Pertenencia del fixture; no es autorización para limpiar historia. */
final class RegistroFixtures
{
    private array $ids = [];

    private ?array $composicionCompartida = null;

    public const CLINICAS = ['titulos_profesionales', 'especialidades_kinesiologia', 'jurisdicciones', 'colegios_emisores',
        'kinesiologas', 'pacientes', 'matriculas_profesionales_kinesiologia', 'kinesiologa_especialidad', 'turnos',
        'historias_clinicas', 'declaraciones_salud_paciente', 'items_declaracion_salud', 'versiones_datos_clinicos_base',
        'items_datos_clinicos_base', 'revisiones_enlace_asistencia_turno'];

    public function __construct(private readonly bool $clinico = false) {}

    public function tablasSql(): array
    {
        return $this->clinico ? self::CLINICAS : [];
    }

    public function tablasId(): array
    {
        return [...self::TABLAS_ID, ...array_diff($this->tablasSql(), ['kinesiologa_especialidad', 'revisiones_enlace_asistencia_turno'])];
    }

    /** Capacidad limitada a pivotes, dentro del exterior que la conexión prohíbe confirmar. */
    public function autorizarComposicionCompartida(string $caso, bool $autorizado, int $rol, array $permisos): void
    {
        if ($caso !== 'MDB-06' || ! $autorizado || $rol < 1 || $permisos === [] || $this->composicionCompartida !== null
            || array_filter($permisos, fn ($id) => ! is_int($id) || $id < 1) !== []) {
            throw new RuntimeException('Certificación: no se concede composición canónica fuera de MDB-06 autorizado.');
        }
        $this->composicionCompartida = ['rol' => $rol, 'permisos' => $permisos];
    }

    public function cerrarComposicionCompartida(): void
    {
        $this->composicionCompartida = null;
    }

    private function compartido(mixed $rol, mixed $permiso = null): bool
    {
        return $this->composicionCompartida !== null && $rol === $this->composicionCompartida['rol']
            && ($permiso === null || in_array($permiso, $this->composicionCompartida['permisos'], true));
    }

    private function insercionClinica(string $tabla, array $d): bool
    {
        if (! $this->clinico) {
            return false;
        }
        $fk = match ($tabla) {
            'titulos_profesionales', 'especialidades_kinesiologia', 'jurisdicciones' => [],
            'colegios_emisores' => ['jurisdiccion_id' => 'jurisdicciones'],
            'kinesiologas' => ['user_id' => 'users', 'titulo_profesional_id' => 'titulos_profesionales'],
            'pacientes' => ['user_id' => 'users'],
            'matriculas_profesionales_kinesiologia' => ['kinesiologa_id' => 'kinesiologas', 'jurisdiccion_id' => 'jurisdicciones', 'colegio_emisor_id' => 'colegios_emisores'],
            'kinesiologa_especialidad' => ['kinesiologa_id' => 'kinesiologas', 'especialidad_id' => 'especialidades_kinesiologia'],
            'turnos' => ['kinesiologa_id' => 'kinesiologas', 'paciente_id' => 'pacientes'],
            'historias_clinicas' => ['paciente_id' => 'pacientes'],
            'declaraciones_salud_paciente' => ['paciente_id' => 'pacientes'],
            'items_declaracion_salud' => ['declaracion_salud_id' => 'declaraciones_salud_paciente'],
            'versiones_datos_clinicos_base' => ['historia_clinica_id' => 'historias_clinicas', 'kinesiologa_id' => 'kinesiologas', 'autor_user_id' => 'users', 'especialidad_id' => 'especialidades_kinesiologia', 'turno_origen_id' => 'turnos'],
            'items_datos_clinicos_base' => ['version_datos_clinicos_base_id' => 'versiones_datos_clinicos_base'],
            default => null,
        };
        if ($fk === null) {
            return false;
        }
        foreach ($fk as $columna => $padre) {
            if (! $this->propio($padre, $d[$columna] ?? null)) {
                return false;
            }
        }

        return true;
    }

    public const TABLAS_ID = ['users', 'roles', 'permissions', 'auditorias', 'role_name_reservations', 'role_operation_receipts'];

    public function registrar(string $tabla, int|string $id): void
    {
        if (! in_array($tabla, $this->tablasId(), true) || (string) $id === '' || (string) $id === '0') {
            throw new RuntimeException('Certificación: identidad de fixture no válida.');
        }
        $this->ids[$tabla][(string) $id] = $id;
    }

    public function ids(): array
    {
        return array_map('array_values', $this->ids);
    }

    public function propio(string $tabla, mixed $id): bool
    {
        return (is_int($id) || is_string($id)) && isset($this->ids[$tabla][(string) $id]);
    }

    public function validar(string $sql, array $bindings): void
    {
        // BelongsToMany::detach califica role_id. Canonizar sólo esta plantilla;
        // las comprobaciones existentes de pertenencia/capacidad siguen gobernando.
        if ($sql === 'delete from `role_has_permissions` where `role_has_permissions`.`role_id` = ?') {
            $sql = 'delete from `role_has_permissions` where `role_id` = ?';
        }
        if (preg_match('/\A\s*select\b/i', $sql) || str_contains($sql, 'role_module_state')) {
            return; // Estado: GuardasCertificacion exige su plantilla exacta.
        }
        // MorphToMany::detach de Spatie califica model_id con la tabla del pivote.
        // Sólo la plantilla real completa y una cuenta sintética registrada.
        if ($sql === 'delete from `model_has_roles` where `model_has_roles`.`model_id` = ? and `model_type` = ?'
            && array_is_list($bindings) && count($bindings) === 2
            && $this->propio('users', $bindings[0]) && $bindings[1] === User::class) {
            return;
        }
        if (preg_match('/\Ainsert into \x60([a-z_]+)\x60 \(([^)]+)\) values (.+)\z/D', $sql, $m)) {
            $cols = array_map(fn ($c) => trim($c, ' '.chr(96)), explode(',', $m[2]));
            if (count($bindings) % count($cols) !== 0 || ! preg_match('/\A[?(), ]+\z/D', $m[3])) {
                throw new RuntimeException('Certificación: INSERT fuera de la plantilla de fixtures.');
            }
            foreach (array_chunk($bindings, count($cols)) as $fila) {
                $d = array_combine($cols, $fila);
                $ok = match ($m[1]) {
                    'model_has_roles', 'model_has_permissions' => ($d['model_type'] ?? null) === User::class && $this->propio('users', $d['model_id'] ?? null),
                    'role_has_permissions' => $this->propio('roles', $d['role_id'] ?? null) || (isset($d['permission_id']) && $this->compartido($d['role_id'] ?? null, $d['permission_id'])),
                    'role_name_reservations' => $this->propio('roles', $d['role_id'] ?? null),
                    'role_operation_receipts', 'auditorias' => $this->propio('users', $d['actor_user_id'] ?? null),
                    'users', 'roles', 'permissions' => true,
                    default => $this->insercionClinica($m[1], $d),
                };
                if (! $ok) {
                    throw new RuntimeException('Certificación: asociación o escritura sobre recursos ajenos.');
                }
            }

            return;
        }
        if (preg_match('/\A(?:update|delete from) \x60([a-z_]+)\x60 .*?\bwhere (.+)\z/D', $sql, $m)
            && ! preg_match('/\b(?:or|select|union)\b/i', $m[2])) {
            if (preg_match('/\A\x60(id|model_id|role_id|permission_id)\x60 = \?(?:\z| and )/D', $m[2], $w)) {
                $tabla = match ($w[1]) {
                    'model_id' => in_array($m[1], ['model_has_roles', 'model_has_permissions'], true) ? 'users' : '',
                    'role_id' => $m[1] === 'role_has_permissions' ? 'roles' : '',
                    'permission_id' => $m[1] === 'role_has_permissions' ? 'permissions' : '',
                    default => in_array($m[1], ['users', 'roles', 'permissions'], true) ? $m[1] : '',
                };
                $pos = substr_count(substr($sql, 0, strpos($sql, 'where ')), '?');
                if ($m[1] === 'role_has_permissions' && $w[1] === 'role_id' && $this->compartido($bindings[$pos] ?? null)) {
                    if (str_starts_with($sql, 'delete from ') && preg_match('/\A\x60role_id\x60 = \?(?: and \x60permission_id\x60 in \([?, ]+\))?\z/D', $m[2])
                        && array_diff(array_slice($bindings, $pos + 1), $this->composicionCompartida['permisos']) === []) {
                        return;
                    }
                    throw new RuntimeException('Certificación: composición compartida fuera de su plantilla acotada.');
                }
                if ($this->propio($tabla, $bindings[$pos] ?? null)) {
                    return;
                }
            }
        }
        throw new RuntimeException('Certificación: UPDATE/DELETE no delimitado por una identidad propia.');
    }

    public function capturar(string $sql, array $bindings, string $ultimoId): void
    {
        if (! preg_match('/\Ainsert into \x60([a-z_]+)\x60 \(([^)]+)\) values /D', $sql, $m) || ! in_array($m[1], $this->tablasId(), true)) {
            return;
        }
        $cols = array_map(fn ($c) => trim($c, ' '.chr(96)), explode(',', $m[2]));
        if (count($cols) !== count($bindings)) {
            throw new RuntimeException('Certificación: registro con ID requiere INSERT individual.');
        }
        $fila = array_combine($cols, $bindings);
        $this->registrar($m[1], $fila['id'] ?? $ultimoId);
    }
}
