<?php

namespace Tests\Integration\Certificacion\Support;

use Closure;
use Illuminate\Database\MySqlConnection;
use Illuminate\Database\QueryException;
use PDO;
use RuntimeException;

final class ConexionCertificacion extends MySqlConnection
{
    private bool $transaccionIniciada = false;

    public function __construct(private readonly PDO $pdoOriginal, array $config, private readonly Closure $validar, private readonly ?RegistroFixtures $fixtures = null)
    {
        parent::__construct($pdoOriginal, GuardasCertificacion::ESQUEMA, '', $config);
        $this->setReconnector(fn () => throw new RuntimeException('Certificación sin reconexión automática.'));
    }

    protected function run($query, $bindings, Closure $callback)
    {
        ($this->validar)();
        if ($this->getRawPdo() !== $this->pdoOriginal) {
            throw new RuntimeException('Certificación: PDO original no disponible.');
        }
        [$query, $bindings] = GuardasCertificacion::prepararColumnas($query, $bindings);
        GuardasCertificacion::sql($query, $this->transactionLevel() >= 1 && $this->getPdo()->inTransaction(), $bindings, $this->fixtures);

        return parent::run($query, $bindings, $callback);
    }

    protected function runQueryCallback($query, $bindings, Closure $callback)
    {
        // beforeExecuting puede recibir referencias: validar también los valores
        // efectivos inmediatamente antes de preparar la consulta en PDO.
        GuardasCertificacion::sql($query, $this->transactionLevel() >= 1 && $this->getPdo()->inTransaction(), $bindings, $this->fixtures);

        $this->fixtures?->validar($query, $bindings);
        try {
            $resultado = parent::runQueryCallback($query, $bindings, $callback);
        } catch (QueryException $error) {
            ContextoCertificacion::falloSql($query, $error->errorInfo ?? []);
            throw $error;
        }
        if ($resultado !== false && preg_match('/\Ainsert into /D', $query)) {
            $this->fixtures?->capturar($query, $bindings, $this->pdoOriginal->lastInsertId());
        }

        return $resultado;
    }

    public function beginTransaction()
    {
        ($this->validar)();
        if ($this->transaccionIniciada && $this->transactionLevel() === 0) {
            throw new RuntimeException('Certificación: no se permite reemplazar la transacción del test.');
        }
        parent::beginTransaction();
        $this->transaccionIniciada = true;
    }

    public function commit()
    {
        if ($this->transactionLevel() <= 1) {
            throw new RuntimeException('Certificación: el commit exterior está prohibido.');
        }
        parent::commit();
    }

    public function transaction(Closure $callback, $attempts = 1)
    {
        if ($this->transactionLevel() < 1) {
            throw new RuntimeException('Certificación: falta la transacción exterior del test.');
        }

        $nivelExterior = $this->transactionLevel();

        return parent::transaction(function ($conexion) use ($callback, $nivelExterior) {
            $resultado = $callback($conexion);
            if ($this->transactionLevel() !== $nivelExterior + 1 || ! $this->pdoOriginal->inTransaction()) {
                throw new RuntimeException('Certificación: la Action alteró la transacción exterior.');
            }

            return $resultado;
        }, 1);
    }

    public function getReadPdo()
    {
        return $this->getPdo();
    }

    public function setPdo($pdo)
    {
        if ($pdo !== null && $pdo !== $this->pdoOriginal) {
            throw new RuntimeException('Certificación: sustitución de PDO prohibida.');
        }

        return parent::setPdo($pdo);
    }

    public function setReadPdo($pdo)
    {
        if ($pdo !== null && $pdo !== $this->pdoOriginal) {
            throw new RuntimeException('Certificación: réplica de lectura prohibida.');
        }

        return parent::setReadPdo($pdo);
    }

    public function disconnect()
    {
        if ($this->pdoOriginal->inTransaction()) {
            throw new RuntimeException('Certificación: no desconectar una transacción pendiente.');
        }
        parent::disconnect();
    }
}
