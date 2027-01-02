<?php

namespace Tests\Integration\Certificacion\Support;

use Illuminate\Database\DatabaseManager;
use RuntimeException;

final class GestorConexionCertificacion extends DatabaseManager
{
    public function __construct($app, ConexionCertificacion $conexion)
    {
        parent::__construct($app, $app['db.factory']);
        $conexion->setEventDispatcher($app['events']);
        $this->connections['cert'] = $conexion;
    }

    public function connection($name = null)
    {
        ContextoCertificacion::validarAplicacion($this->app);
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
