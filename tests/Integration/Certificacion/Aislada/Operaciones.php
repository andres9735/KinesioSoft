<?php

namespace Tests\Integration\Certificacion\Aislada;

use App\Actions\HistoriaClinica\AbrirHistoriaClinicaAction;
use App\Actions\RolesPermisos\CambiarRolUsuarioAction;
use App\Models\Turno;
use App\Models\User;
use App\Services\HistoriaClinica\ContextoAperturaHistoriaClinica;
use App\Services\HistoriaClinica\ValidarDatosAperturaHistoriaClinica;
use App\Services\RolesPermisos\ContextoGestionRoles;
use App\Services\RolesPermisos\EstadoGestionRoles;
use App\Services\RolesPermisos\ResolverPermisosEfectivos;
use App\Services\RolesPermisos\RevisarGestionRolesService;
use App\Services\RolesPermisos\TransicionarPermisosClinicosService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use PDO;
use RuntimeException;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Integration\Certificacion\Support\Concurrencia\CanalBarreras;

final class FalloControlado extends RuntimeException {}

final class Operaciones
{
    public static function trabajador(PdoEnsayo $p, array $in): array
    {
        $op = $in['op'];
        $f = $in['fixture'];
        $canal = new CanalBarreras($in['evidencia']);
        $tag = $in['tag'];
        $c = DB::connection();
        $c->tablasEscribibles = match ($op) {
            'aplicar' => ['role_has_permissions', 'model_has_permissions', 'auditorias', 'role_operation_receipts', 'role_module_state', 'cache'],
            'verificar' => ['auditorias', 'role_operation_receipts', 'role_module_state'],
            'revocar' => ['model_has_roles', 'auditorias', 'role_operation_receipts', 'role_module_state', 'cache'],
            'clinica' => ['historias_clinicas', 'versiones_datos_clinicos_base', 'auditorias', 'cache'],
            'sondear' => ['cache'],
            default => [],
        };
        $p->notificar = fn ($evento) => self::diario($in['evidencia'].'/'.$tag.'.ndjson', $evento, $p->id);

        try {
            $respuesta = match ($op) {
                'inventariar' => app(TransicionarPermisosClinicosService::class)->inventariar(User::findOrFail($f['admin'])),
                'aplicar' => self::aplicar($p, $c, $in, $canal),
                'verificar' => app(TransicionarPermisosClinicosService::class)->verificar(User::findOrFail($f['admin']), $in['inventario']),
                'sondear' => self::sondear($p, $in, $canal),
                'control-pendiente' => self::controlPendiente($f),
                'revocar' => self::revocar($p, $c, $in, $canal),
                'clinica' => self::clinica($p, $c, $in, $canal),
                default => throw new RuntimeException('OPERACION_HIJA'),
            };
        } catch (FalloControlado $e) {
            if ($p->inTransaction()) {
                $p->rollBack();
            }
            $respuesta = ['fallo_controlado' => $e->getMessage()];
        } catch (HttpException $e) {
            if ($e->getStatusCode() !== 409 || ! ($in['conflicto_esperado'] ?? false)) {
                throw $e;
            }
            $respuesta = ['conflicto' => 409];
        }

        Entorno::exigir(! $p->inTransaction(), 'TRANSACCION_ABIERTA');
        if ($in['perder_respuesta'] ?? false) {
            Entorno::exigir($p->commits === 1, 'PERDIDA_PREMATURA');
            $respuesta = ['respuesta_retenida_tras_commit' => true, 'observaciones' => $respuesta['observaciones']];
        }
        $dml = array_count_values($c->escrituras);
        ksort($dml);

        return ['conexion' => $p->id, 'commits' => $p->commits, 'rollbacks' => $p->rollbacks, 'dml' => $dml, 'resultado' => $respuesta];
    }

    public static function diario(string $ruta, string $evento, int $conexion): void
    {
        $bytes = json_encode(['evento' => $evento, 'conexion' => $conexion, 'utc' => gmdate('c')], JSON_THROW_ON_ERROR).PHP_EOL;
        $archivo = fopen($ruta, 'ab');
        Entorno::exigir($archivo !== false, 'DIARIO_COMMIT');
        try {
            Entorno::exigir(fwrite($archivo, $bytes) === strlen($bytes) && fflush($archivo) && fsync($archivo), 'DIARIO_COMMIT');
        } finally {
            fclose($archivo);
        }
    }

    private static function detenerEn(PdoEnsayo $p, CanalBarreras $canal, string $tag): void
    {
        Entorno::exigir($p->inTransaction(), 'BARRERA_SIN_TRANSACCION');
        $canal->publicar($tag, 'lock_adquirido', $p->id);
        CanalBarreras::esperar(fn () => $canal->leer($tag, 'sql_en_servidor'));
    }

    private static function esperarInicio(PdoEnsayo $p, CanalBarreras $canal, string $tag): void
    {
        $canal->publicar($tag, 'preparado', $p->id);
        CanalBarreras::esperar(fn () => $canal->leer($tag, 'liberar'));
    }

    private static function falloPosterior(PdoEnsayo $p): object
    {
        $registrador = new class(app('cache'), $p) extends PermissionRegistrar
        {
            public bool $inyectado = false;

            public function __construct($cache, private readonly PdoEnsayo $pdo)
            {
                parent::__construct($cache);
            }

            public function forgetCachedPermissions()
            {
                if ($this->pdo->commits === 1 && ! $this->pdo->inTransaction()) {
                    $this->inyectado = true;
                    throw new FalloControlado('CACHE_POST_COMMIT');
                }

                return parent::forgetCachedPermissions();
            }
        };
        app()->instance(PermissionRegistrar::class, $registrador);

        return $registrador;
    }

    private static function aplicar(PdoEnsayo $p, Conexion $c, array $in, CanalBarreras $canal): array
    {
        $m = $in['inventario'];
        $f = $in['fixture'];
        $tag = $in['tag'];
        $fault = $in['fallo'] ?? null;
        $directos = 0;
        $prueba = [];
        $cache = $fault === 'cache' ? self::falloPosterior($p) : null;
        if ($in['coordinar'] ?? false) {
            self::esperarInicio($p, $canal, $tag);
        }

        $c->despues = function ($dml, string $sql) use ($p, $canal, $in, $tag, &$directos): void {
            if ($dml === 'delete:model_has_permissions') {
                $directos++;
            }
            if (($in['retener'] ?? false) && self::bloqueoDe($sql, 'role_module_state')) {
                self::detenerEn($p, $canal, $tag);
            }
        };
        $c->antes = function ($dml) use ($p, $f, $fault, &$directos, &$prueba): void {
            if ($dml === 'delete:model_has_permissions' && $directos === 0) {
                Entorno::exigir($p->inTransaction(), 'HERENCIA_FUERA_TX');
                $q = $p->prepare("SELECT m.model_id FROM model_has_roles m JOIN roles r ON r.id=m.role_id
                    JOIN role_has_permissions rp ON rp.role_id=r.id JOIN permissions p ON p.id=rp.permission_id
                    WHERE r.id=? AND r.canonical_code='kinesiologo' AND r.guard_name='web' AND r.deleted_at IS NULL AND m.model_type=?
                    AND p.guard_name='web' AND p.name IN (?,?,?) ORDER BY m.model_id,p.id FOR UPDATE");
                $q->execute([$f['rol'], (new User)->getMorphClass(), ...Fixtures::CLINICOS]);
                $porUsuario = array_count_values($q->fetchAll(PDO::FETCH_COLUMN));
                $ids = [...$f['titulares'], ...$f['nuevos'], ...$f['inactivos']];
                Entorno::exigir(count($porUsuario) === 11 && array_diff($ids, array_keys($porUsuario)) === []
                    && min($porUsuario) === 3 && max($porUsuario) === 3, 'HERENCIA_POR_MIEMBRO');
                Entorno::exigir(self::directosClinicos($p) === 15, 'RETIRO_ANTES_DE_HERENCIA');
                $prueba['herencia_antes_primer_delete'] = 33;
                if ($fault === 'previo') {
                    throw new FalloControlado('DESPUES_DE_HEREDAR');
                }
            }
            if ($dml === 'delete:model_has_permissions' && $directos === 7 && $fault === 'parcial') {
                throw new FalloControlado('DURANTE_RETIRO');
            }
            if ($dml === 'insert:auditorias') {
                Entorno::exigir($p->inTransaction() && $directos === 15 && self::directosClinicos($p) === 0, 'RESIDUALES_ANTES_COMMIT');
                self::efectivos($f, true, bloquear: true);
                $prueba['directos_antes_commit'] = 0;
            }
        };
        if ($fault === 'commit') {
            $p->antesCommit = static fn () => throw new FalloControlado('ANTES_COMMIT');
        }
        $res = app(TransicionarPermisosClinicosService::class)->aplicar(User::findOrFail($f['admin']), $m);

        return $res + ['observaciones' => $prueba, 'fallo_cache' => $cache?->inyectado ?? false];
    }

    public static function directosClinicos(PdoEnsayo $p): int
    {
        $rows = $p->query("SELECT m.permission_id FROM model_has_permissions m JOIN permissions p ON p.id=m.permission_id
            WHERE p.guard_name='web' AND p.name IN ('historias-clinicas.abrir','historias-clinicas.consultar','historias-clinicas.revisar') FOR UPDATE")->fetchAll(PDO::FETCH_COLUMN);

        return count($rows);
    }

    public static function efectivos(array $f, bool $herencia, bool $bloquear = false): void
    {
        $r = app(ResolverPermisosEfectivos::class);
        $permitidos = $herencia ? [...$f['titulares'], ...$f['nuevos']] : $f['titulares'];
        foreach ($permitidos as $id) {
            foreach (Fixtures::CLINICOS as $permiso) {
                Entorno::exigir($r->permite(User::findOrFail($id), $permiso, $bloquear), 'EFECTIVO_POSITIVO');
            }
        }
        foreach ([...$f['inactivos'], $f['ajeno'], ...($herencia ? [] : $f['nuevos'])] as $id) {
            foreach (Fixtures::CLINICOS as $permiso) {
                Entorno::exigir(! $r->permite(User::findOrFail($id), $permiso, $bloquear), 'EFECTIVO_NEGATIVO');
            }
        }
    }

    private static function sondear(PdoEnsayo $p, array $in, CanalBarreras $canal): array
    {
        $u = User::with('roles.permissions')->findOrFail($in['fixture']['nuevos'][0]);
        $permiso = Fixtures::CLINICOS[0];
        Entorno::exigir(! $u->checkPermissionTo($permiso) && $u->getPermissionsViaRoles()->isEmpty(), 'PRECALENTAMIENTO_AT10');
        self::esperarInicio($p, $canal, $in['tag']);
        Entorno::exigir($u->getPermissionsViaRoles()->isEmpty() && app(ResolverPermisosEfectivos::class)->permite($u, $permiso), 'VIGENCIA_TRAS_FALLO_CACHE');

        return ['relacion_previa_conservada' => true, 'resolvedor_observa_herencia' => true];
    }

    private static function controlPendiente(array $f): array
    {
        self::efectivos($f, true);
        try {
            app(EstadoGestionRoles::class)->exigir();
        } catch (HttpException $e) {
            Entorno::exigir($e->getStatusCode() === 503, 'BLOQUEO_ADMIN_INESPERADO');

            return ['bloqueo_admin' => 503];
        }

        throw new RuntimeException('ESCRITURAS_ADMIN_HABILITADAS');
    }

    private static function bloqueoDe(string $sql, string $tabla): bool
    {
        return preg_match('/\Aselect .* from \x60'.preg_quote($tabla, '/').'\x60 .*for update\z/isD', $sql) === 1;
    }

    private static function revocar(PdoEnsayo $p, Conexion $c, array $in, CanalBarreras $canal): array
    {
        $f = $in['fixture'];
        $tag = $in['tag'];
        $admin = User::findOrFail($f['admin']);
        // Igual que el flujo administrativo de revisión: contexto real, actor y destino del fixture.
        $revision = app(RevisarGestionRolesService::class)->preparar($admin, 'asignar', $f['profesional'], ['rol_id' => $f['destino']]);
        Entorno::exigir($revision['cambia'], 'SUSTITUCION_NO_EFECTIVA');
        $sesion = 'aislada-'.$in['autorizacion']['marca'];
        $ctx = app(ContextoGestionRoles::class)->emitir($admin, $sesion, 'asignar', $f['profesional'],
            $revision['propuesta'], $revision['snapshot'], (int) DB::table('role_module_state')->value('revision'));
        $cache = ($in['fallo'] ?? null) === 'cache' ? self::falloPosterior($p) : null;
        if ($in['retener'] ?? false) {
            $c->despues = function ($dml) use ($p, $canal, $tag): void {
                if ($dml === 'update:role_module_state') {
                    self::detenerEn($p, $canal, $tag);
                }
            };
        }
        self::esperarInicio($p, $canal, $tag);
        $r = app(CambiarRolUsuarioAction::class)->ejecutar($admin, $f['profesional'], $ctx, $sesion);
        Entorno::exigir(($r['modificado'] ?? null) === true && $p->commits === 1 && ! $p->inTransaction(), 'REVOCACION_NO_CONFIRMADA');
        $canal->publicar($tag, 'confirmado', $p->id);

        return ['rol' => $r['role_id'], 'fallo_cache' => $cache?->inyectado ?? false];
    }

    private static function clinica(PdoEnsayo $p, Conexion $c, array $in, CanalBarreras $canal): array
    {
        $f = $in['fixture'];
        $tag = $in['tag'];
        $actor = User::with(['roles.permissions', 'kinesiologa'])->findOrFail($f['profesional']);
        app('auth')->guard('web')->setUser($actor);
        Entorno::exigir($actor->checkPermissionTo('historias-clinicas.abrir'), 'CACHE_PREVIA');
        $ctx = [];
        foreach ($f['turnos'] as $id) {
            Gate::forUser($actor)->authorize('abrirHistoriaClinica', [Turno::class, $id]);
            $ctx[] = app(ContextoAperturaHistoriaClinica::class)->emitir($actor, Turno::findOrFail($id));
        }
        $entrada = ['especialidad_id' => $f['especialidad'], 'procedencia_relevamiento' => 'REFERIDO_PACIENTE', 'confirmar' => '1',
            'bloques' => array_fill_keys(array_keys(ValidarDatosAperturaHistoriaClinica::TIPOS), ['resultado' => 'NO_PRESENTA', 'items' => []]),
            'familia' => ['resultado' => 'SIN_INTEGRANTES', 'integrantes' => []]];
        $retenido = false;
        $c->despues = function ($dml, string $sql, array $bindings) use ($in, $p, $f, $canal, $tag, &$retenido): void {
            if (! $retenido && ($in['retener'] ?? false) && self::bloqueoDe($sql, 'users')
                && in_array($f['profesional'], $bindings, true)) {
                $retenido = true;
                self::detenerEn($p, $canal, $tag);
            }
        };
        self::esperarInicio($p, $canal, $tag);
        $action = app(AbrirHistoriaClinicaAction::class);
        $primera = self::abrir($action, $actor, $f['turnos'][0], $ctx[0], $entrada);
        CanalBarreras::esperar(fn () => $canal->leer('A', 'confirmado'));
        Entorno::exigir($actor->relationLoaded('roles') && $actor->hasRole('kinesiologo'), 'RELACION_ANTIGUA_NO_CONSERVADA');
        $segunda = self::abrir($action, $actor, $f['turnos'][1], $ctx[1], $entrada);
        Entorno::exigir(! $segunda, 'REVOCACION_NO_OBSERVADA');

        return ['primera' => $primera, 'siguiente_denegada' => ! $segunda, 'contexto_precargado' => true];
    }

    private static function abrir(AbrirHistoriaClinicaAction $action, User $actor, int $turno, string $ctx, array $entrada): bool
    {
        try {
            $action->ejecutar($actor, $turno, $ctx, $entrada);

            return true;
        } catch (AuthorizationException) {
            return false;
        }
    }
}
