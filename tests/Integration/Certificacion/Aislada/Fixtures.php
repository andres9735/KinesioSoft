<?php

namespace Tests\Integration\Certificacion\Aislada;

use App\Actions\Pacientes\CrearPerfilPacienteAction;
use App\Enums\EstadoTurnoEnum;
use App\Enums\RoleEnum;
use App\Enums\TipoTurnoEnum;
use App\Models\Kinesiologa;
use App\Models\Role;
use App\Models\Turno;
use App\Models\User;
use App\Services\RolesPermisos\ConciliarIdentidadRolesService;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Tests\Support\CreaPerfilesUc07;

final class Fixtures
{
    use CreaPerfilesUc07;

    public const CLINICOS = ['historias-clinicas.abrir', 'historias-clinicas.consultar', 'historias-clinicas.revisar'];

    public static function inventarioFilas(PdoEnsayo $pdo, bool $incluirCache = false): array
    {
        $ret = [];
        foreach ($pdo->query('SHOW FULL TABLES')->fetchAll(\PDO::FETCH_NUM) as [$tabla, $tipo]) {
            Entorno::exigir($tipo === 'BASE TABLE' && preg_match('/\A[a-z_]+\z/D', $tabla) === 1, 'OBJETO_INESPERADO');
            if ($tabla === 'cache' && ! $incluirCache) {
                continue;
            }
            $h = [];
            foreach ($pdo->query('SELECT * FROM '.chr(96).$tabla.chr(96))->fetchAll(\PDO::FETCH_NUM) as $fila) {
                $h[] = hash('sha256', serialize($fila));
            }
            sort($h);
            $ret[$tabla] = ['filas' => count($h), 'sha256' => hash('sha256', implode('', $h))];
        }
        ksort($ret);

        return $ret;
    }

    public static function comprobarIntactas(array $antes, array $despues, array $excepto = []): void
    {
        $omitidas = array_flip($excepto);
        Entorno::exigir(array_diff_key($antes, $omitidas) === array_diff_key($despues, $omitidas), 'DATOS_AJENOS');
    }

    public function crear(PdoEnsayo $pdo, string $caso): array
    {
        $base = self::inventarioFilas($pdo, true);
        $migraciones = $pdo->query('SELECT migration FROM migrations ORDER BY migration')->fetchAll(\PDO::FETCH_COLUMN);
        $esperadas = array_map(fn ($archivo) => basename($archivo, '.php'), glob(database_path('migrations/*.php')));
        sort($esperadas, SORT_STRING);
        Entorno::exigir(count($migraciones) === 64 && $migraciones === $esperadas, 'REGISTRO_MIGRACIONES');
        $innodb = $pdo->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND ENGINE='InnoDB'")->fetchColumn();
        Entorno::exigir(count($base) === 68 && (int) $innodb === 68, 'ESTRUCTURA_AISLADA');
        foreach (array_diff_key($base, array_flip(['migrations', 'ksgrp_ensayo', 'permissions'])) as $v) {
            Entorno::exigir($v['filas'] === 0, 'BASE_CONTIENE_DATOS');
        }
        $registros = $pdo->query('SELECT name, guard_name FROM permissions ORDER BY name')->fetchAll(\PDO::FETCH_NUM);
        Entorno::exigir($registros === [['catalogos.consultar', 'web'], ['catalogos.gestionar', 'web']], 'CATALOGO_INICIAL');

        DB::connection()->tablasEscribibles = ['roles', 'permissions', 'role_module_state', 'role_name_reservations', 'users',
            'model_has_roles', 'model_has_permissions', 'role_has_permissions', 'cache', 'titulos_profesionales',
            'especialidades_kinesiologia', 'jurisdicciones', 'colegios_emisores', 'kinesiologas', 'matriculas_profesionales_kinesiologia',
            'kinesiologa_especialidad', 'configuraciones_agenda', 'franjas_horarias_agenda', 'pacientes', 'turnos'];

        return DB::transaction(function () use ($caso): array {
            foreach (RoleEnum::cases() as $role) {
                Role::create(['name' => $role->value, 'guard_name' => 'web']);
            }
            foreach (self::CLINICOS as $permiso) {
                Permission::create(['name' => $permiso, 'guard_name' => 'web']);
            }
            $destino = Role::create(['name' => 'perfil aislado', 'guard_name' => 'web']);
            app(ConciliarIdentidadRolesService::class)->ejecutar([], true);
            $admin = User::factory()->create()->assignRole('superadmin');
            $rol = Role::where('canonical_code', 'kinesiologo')->sole();

            if (str_starts_with($caso, 'MDB-09/')) {
                $prof = $this->profesionalUc07();
                $p1 = app(CrearPerfilPacienteAction::class)->ejecutar($this->usuarioUc07(RoleEnum::PACIENTE));
                $p2 = app(CrearPerfilPacienteAction::class)->ejecutar($this->usuarioUc07(RoleEnum::PACIENTE));
                $turnos = [];
                foreach ([$p1, $p2] as $i => $paciente) {
                    $turnos[] = Turno::factory()->for($prof)->for($paciente)->create([
                        'tipo' => TipoTurnoEnum::PRIMERA_CONSULTA,
                        'estado' => EstadoTurnoEnum::PENDIENTE,
                        'inicio_at' => '2026-11-23 1'.$i.':00:00', 'fin_at' => '2026-11-23 1'.$i.':30:00',
                    ])->id;
                }
                $rol->givePermissionTo(self::CLINICOS);
                DB::table('role_module_state')->where('id', 1)->update(['phase' => 'herencia_activa']);
                Entorno::exigir($prof->user->puedeAtenderComoKinesiologo(), 'PROFESIONAL_NO_ELEGIBLE');

                return ['admin' => $admin->id, 'profesional' => $prof->user_id, 'destino' => $destino->id, 'turnos' => $turnos,
                    'especialidad' => $prof->especialidades()->firstOrFail()->id];
            }

            $ajeno = User::factory()->create()->assignRole($destino);
            $ajeno->givePermissionTo('catalogos.consultar');
            $titulares = $nuevos = $inactivos = [];
            foreach (range(1, 11) as $n) {
                $u = User::factory()->create(['activo' => $n < 8])->assignRole($rol);
                Kinesiologa::create(['user_id' => $u->id]);
                if ($n <= 5) {
                    $u->givePermissionTo(self::CLINICOS);
                    $titulares[] = $u->id;
                } elseif ($n <= 7) {
                    $nuevos[] = $u->id;
                } else {
                    $inactivos[] = $u->id;
                }
            }

            return ['admin' => $admin->id, 'ajeno' => $ajeno->id, 'rol' => $rol->id,
                'titulares' => $titulares, 'nuevos' => $nuevos, 'inactivos' => $inactivos];
        }, 1);
    }
}
