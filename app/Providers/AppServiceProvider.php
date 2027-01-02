<?php

namespace App\Providers;

use App\Models\Role as RolProyecto;
use App\Policies\RolPolicy;
use App\Services\Turnos\Documentos\CoordinadorBloqueoDocumental;
use App\Services\Turnos\Documentos\CoordinadorBloqueoDocumentalMariaDb;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(CoordinadorBloqueoDocumental::class, fn ($app) => new CoordinadorBloqueoDocumentalMariaDb(
            $app['db']->connection()
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Role::class, RolPolicy::class);
        Gate::policy(RolProyecto::class, RolPolicy::class);
    }
}
