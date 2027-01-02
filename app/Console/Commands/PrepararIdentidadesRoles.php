<?php

namespace App\Console\Commands;

use App\Services\RolesPermisos\ConciliarIdentidadRolesService;
use Illuminate\Console\Command;
use Throwable;

class PrepararIdentidadesRoles extends Command
{
    protected $signature = 'roles:preparar-identidades {--historial= : JSON aprobado con nombres históricos por ID de rol} {--historial-conciliado : Confirma revisión administrativa del inventario e historial}';

    protected $description = 'Prepara identidades y reservas después de una migración e inventario autorizados; no ejecuta AT-10.';

    public function handle(ConciliarIdentidadRolesService $servicio): int
    {
        if (! $this->option('historial-conciliado')) {
            $this->error('Requiere confirmar la conciliación administrativa previa del historial.');

            return self::FAILURE;
        }
        try {
            $historial = $this->option('historial') ? json_decode(file_get_contents($this->option('historial')), true, 32, JSON_THROW_ON_ERROR) : [];
            $servicio->ejecutar($historial, true);
        } catch (Throwable) {
            $this->error('No se prepararon las identidades. Revisá el inventario, las colisiones y el esquema; no se reparan automáticamente.');

            return self::FAILURE;
        }
        $this->info('Identidades y reservas preparadas. No se modificaron concesiones ni se ejecutó AT-10.');

        return self::SUCCESS;
    }
}
