<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\RolesPermisos\TransicionarPermisosClinicosService;
use Illuminate\Console\Command;

final class TransicionarPermisosClinicos extends Command
{
    protected $signature = 'roles:transicionar-clinicos {actor : ID del superadmin responsable} {--aplicar : Confirmar el inventario revisado} {--verificar : Verificar en otro proceso y habilitar las escrituras} {--inventario= : Archivo JSON generado por el preflight y revisado}';

    protected $description = 'Inventaría o ejecuta la transición supervisada AT-10; sin --aplicar es de solo lectura';

    public function handle(TransicionarPermisosClinicosService $servicio): int
    {
        $actor = User::findOrFail($this->argument('actor'));
        if ($this->option('aplicar') && $this->option('verificar')) {
            $this->error('Aplicar y verificar requieren invocaciones separadas.');

            return self::FAILURE;
        }
        if (! $this->option('aplicar') && ! $this->option('verificar')) {
            $this->line(json_encode($servicio->inventariar($actor), JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

            return self::SUCCESS;
        }
        $ruta = $this->option('inventario');
        if (! is_string($ruta) || ! is_file($ruta)) {
            $this->error('Aplicar requiere un archivo de inventario revisado.');

            return self::FAILURE;
        }
        $inventario = json_decode(file_get_contents($ruta), true, 32, JSON_THROW_ON_ERROR);
        $resultado = $this->option('verificar') ? $servicio->verificar($actor, $inventario) : $servicio->aplicar($actor, $inventario);
        $this->line(json_encode($resultado, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));

        return self::SUCCESS;
    }
}
