<?php

namespace Tests\Integration\Certificacion\Support\Concurrencia;

use Illuminate\Database\DatabaseManager;
use Illuminate\Database\DatabaseTransactionsManager;
use RuntimeException;

final class GestorConcurrencia extends DatabaseManager
{
    public function __construct($app, ConexionConcurrencia $conexion)
    {
        parent::__construct($app, $app['db.factory']);
        if (! $app->bound('db.transactions') || ! ($app['db.transactions'] instanceof DatabaseTransactionsManager)) {
            throw new RuntimeException('Falta el gestor transaccional nativo de la aplicacion.');
        }
        $this->connections['cert'] = $this->configure($conexion, null);
    }

    public function connection($name = null)
    {
        EntornoConcurrencia::validarAplicacion($this->app);
        if ($name !== null && $name !== 'cert') {
            throw new RuntimeException('Certificación: conexión secundaria prohibida.');
        }

        return parent::connection('cert');
    }

    public function build(array $config)
    {
        throw new RuntimeException('Certificación: conexiones dinámicas prohibidas.');
    }

    public function connectUsing(string $name, array $config, bool $force = false)
    {
        throw new RuntimeException('Certificación: conexiones adicionales prohibidas.');
    }

    protected function makeConnection($name)
    {
        throw new RuntimeException('Certificación: la conexión original no puede reemplazarse.');
    }

    public function reconnect($name = null)
    {
        throw new RuntimeException('Certificación: reconexión prohibida.');
    }
}
