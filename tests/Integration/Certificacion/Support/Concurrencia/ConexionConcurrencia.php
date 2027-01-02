<?php

namespace Tests\Integration\Certificacion\Support\Concurrencia;

use Closure;
use Illuminate\Database\MySqlConnection;
use PDO;
use RuntimeException;
use Tests\Integration\Certificacion\Support\GuardasCertificacion;
use Tests\Integration\Certificacion\Support\RegistroFixtures;
use Throwable;

final class ConexionConcurrencia extends MySqlConnection
{
    private const SQL_MUTEX = 'select * from `role_module_state` where `id` = ? limit 1 for update';

    private ?int $revisionBloqueada = null;

    private GuardasConcurrencia $guardas;

    private int $commits = 0;

    private bool $escrituras = false;

    private ?string $operacion = null;

    private bool $pendiente = false;

    private bool $bloqueada = false;

    private bool $guardaFallida = false;

    private ?array $antesMutacion = null;

    public function __construct(private readonly PDO $original, array $config, private readonly Closure $validar,
        private readonly RegistroFixtures $registro, string $namespace, private readonly Closure $guardar, private readonly bool $permitirEscrituras = true, private readonly int $limiteCommits = 2)
    {
        parent::__construct($original, GuardasCertificacion::ESQUEMA, '', $config);
        $this->guardas = new GuardasConcurrencia($registro, $namespace);
        $this->setReconnector(fn () => throw new RuntimeException('Sin reconexión concurrente.'));
    }

    private function enTransaccionVerificada(): bool
    {
        if ($this->guardaFallida && $this->operacion !== null) {
            throw new RuntimeException('Operación detenida por una guarda anterior.');
        }
        if ($this->getRawPdo() !== $this->original) {
            throw new RuntimeException('PDO reemplazado.');
        }
        $enTransaccion = $this->original->inTransaction();
        if ($enTransaccion !== ($this->transactionLevel() > 0)) {
            throw new RuntimeException('El nivel transaccional de Laravel no concuerda con el PDO.');
        }

        return $enTransaccion;
    }

    private function esMutex(string $sql, array $bindings): bool
    {
        return $sql === self::SQL_MUTEX && $bindings === [1];
    }

    private function validarConsulta(string $query, array $bindings, bool $enTransaccion): void
    {
        if (! str_starts_with(strtolower(ltrim($query)), 'select ')
            && (! $this->escrituras || $this->operacion === null || $this->bloqueada)) {
            throw new RuntimeException('DML bloqueado antes del registro de conexión o en preflight.');
        }
        $this->guardas->sql($query, $bindings, $enTransaccion, $this->revisionBloqueada);
        if ($this->esMutex($query, $bindings)) {
            if (! $enTransaccion) {
                throw new RuntimeException('El mutex funcional requiere una transacción física.');
            }

            return;
        }
        // GuardasCertificacion ya validó la plantilla completa y los bindings de introspección.
        if ($enTransaccion && $this->revisionBloqueada === null
            && ! (str_contains($query, 'from information_schema.') && in_array($bindings[1] ?? null, ['roles', 'role_module_state'], true))) {
            throw new RuntimeException('Consulta anterior al mutex funcional.');
        }
    }

    protected function run($query, $bindings, Closure $callback)
    {
        [$query, $bindings] = GuardasCertificacion::prepararColumnas($query, $bindings);
        try {
            $enTransaccion = $this->enTransaccionVerificada();
            ($this->validar)();
            $this->validarConsulta($query, $bindings, $enTransaccion);
        } catch (Throwable $e) {
            $this->guardaFallida = $this->operacion !== null;
            throw $e;
        }

        return parent::run($query, $bindings, $callback);
    }

    protected function runQueryCallback($query, $bindings, Closure $callback)
    {
        $this->validarConsulta($query, $bindings, $this->enTransaccionVerificada());
        $result = parent::runQueryCallback($query, $bindings, $callback);
        if ($this->esMutex($query, $bindings)) {
            if (! $this->original->inTransaction() || $this->transactionLevel() < 1) {
                throw new RuntimeException('No acreditar un lock liberado por autocommit.');
            }
            $row = (array) ($result[0] ?? []);
            if (($row['id'] ?? null) !== 1 || ($row['phase'] ?? '') !== 'identidades_preparadas' || ! is_int($row['revision'] ?? null)) {
                $this->guardaFallida = true;
                throw new RuntimeException('Fila coordinadora no válida.');
            }
            try {
                $this->antesMutacion ??= DiarioTransaccion::huellas($this->original, $row['revision']);
            } catch (Throwable $e) {
                $this->guardaFallida = true;
                throw $e;
            }
            $this->revisionBloqueada = $row['revision'];
        }
        if ($result !== false && str_starts_with($query, 'insert into ')) {
            $this->registro->capturar($query, $bindings, $this->original->lastInsertId());
            foreach ($this->registro->ids() as $table => $ids) {
                foreach ($ids as $id) {
                    $this->registro->registrar($table, $table === 'role_operation_receipts' ? (string) $id : (int) $id);
                }
            }
            GuardasConcurrencia::presupuesto($this->registro->ids());
        }

        return $result;
    }

    public function beginTransaction()
    {
        $this->enTransaccionVerificada();
        if ($this->transactionLevel() === 0) {
            if (! $this->escrituras || $this->bloqueada || $this->operacion !== null || $this->commits >= $this->limiteCommits) {
                throw new RuntimeException('Operacion bloqueada o presupuesto agotado.');
            }
            $this->operacion = bin2hex(random_bytes(16));
            $this->guardaFallida = false;
            $this->registrar('OPERACION_PREPARADA');
        }
        parent::beginTransaction();
    }

    /** Ambos recorridos de Laravel emiten committing inmediatamente antes de PDO::commit(). */
    protected function fireConnectionEvent($event)
    {
        if ($event === 'committing' && $this->transactionLevel() === 1) {
            if (! $this->escrituras || $this->bloqueada || $this->operacion === null || $this->pendiente
                || $this->commits >= $this->limiteCommits || $this->revisionBloqueada === null || $this->antesMutacion === null
                || ($this->registro->ids()['users'] ?? []) === []) {
                throw new RuntimeException('Commit sin operacion, fixtures o coordinacion registrados.');
            }
            $this->enTransaccionVerificada();
            ($this->validar)();
            $this->registrar('COMMIT_SOLICITADO', ['antes' => $this->antesMutacion, 'previsto' => DiarioTransaccion::huellas($this->original)]);
            $this->pendiente = true;
        }
        if ($event === 'committed' && $this->transactionLevel() === 0) {
            $this->confirmarCommitNativo();
        }
        parent::fireConnectionEvent($event);
    }

    /** El manager nativo invoca estos callbacks despues de PDO::commit, antes de committed. */
    public function afterCommit($callback)
    {
        return parent::afterCommit(function () use ($callback) {
            $this->confirmarCommitNativo();

            return $callback();
        });
    }

    private function confirmarCommitNativo(): void
    {
        if (! $this->pendiente) {
            return;
        }
        if ($this->transactionLevel() !== 0 || $this->original->inTransaction()) {
            throw new RuntimeException('No ejecutar callbacks antes de confirmar el exterior.');
        }
        $this->commits++;
        $this->registrar('COMMIT_CONFIRMADO');
        $this->pendiente = false;
        $this->operacion = null;
        $this->revisionBloqueada = null;
        $this->antesMutacion = null;
    }

    private function registrar(string $estado, array $detalle = []): void
    {
        GuardasConcurrencia::presupuesto($this->registro->ids());
        $ticket = ($this->guardar)($this->registro->ids(), $estado, $this->operacion, $detalle);
        DiarioTransaccion::ticket($ticket, $this->operacion, $estado, $this->registro->ids());
    }

    private function falloCommit(): void
    {
        if ($this->operacion === null) {
            return;
        }
        $this->bloqueada = true;
        if ($this->pendiente) {
            try {
                $this->registrar('COMMIT_INCIERTO');
            } catch (Throwable) {
                // COMMIT_SOLICITADO durable basta para bloquear y contrastar desde otro PDO.
            }
        } else {
            // Falló una precondición o el diario antes de llegar al COMMIT nativo.
            if ($this->original->inTransaction()) {
                $this->original->rollBack();
            }
            $this->transactions = 0;
            try {
                $this->registrar('COMMIT_FALLIDO', ['commit_nativo_solicitado' => false]);
            } catch (Throwable) {
            }
        }
    }

    public function commit()
    {
        if ($this->transactionLevel() < 1) {
            throw new RuntimeException('No hay operacion transaccional preparada.');
        }
        try {
            parent::commit();
        } catch (Throwable $e) {
            $this->falloCommit();
            throw $e;
        }
    }

    public function transaction(Closure $callback, $attempts = 1)
    {
        $root = $this->transactionLevel() === 0;
        try {
            return parent::transaction($callback, 1);
        } catch (Throwable $e) {
            if ($root || $this->pendiente) {
                $this->falloCommit();
            }
            throw $e;
        }
    }

    public function habilitarEscrituras(): void
    {
        if (! $this->permitirEscrituras) {
            throw new RuntimeException('Preflight exclusivamente de lectura.');
        }
        $this->escrituras = true;
    }

    public function rollBack($toLevel = null)
    {
        parent::rollBack($toLevel);
        if ($this->transactionLevel() === 0) {
            $this->revisionBloqueada = null;
            $this->antesMutacion = null;
            if ($this->operacion !== null && ! $this->pendiente && ! $this->bloqueada) {
                $this->registrar('TRANSACCION_REVERTIDA');
                $this->operacion = null;
            }
        }
    }

    public function getReadPdo()
    {
        return $this->getPdo();
    }

    public function setPdo($pdo)
    {
        if ($pdo !== null && $pdo !== $this->original) {
            throw new RuntimeException('PDO alternativo prohibido.');
        }

        return parent::setPdo($pdo);
    }

    public function setReadPdo($pdo)
    {
        if ($pdo !== null && $pdo !== $this->original) {
            throw new RuntimeException('Réplica prohibida.');
        }

        return parent::setReadPdo($pdo);
    }

    public function disconnect()
    {
        if ($this->original->inTransaction()) {
            throw new RuntimeException('No desconectar transacción pendiente.');
        }
        parent::disconnect();
    }
}
