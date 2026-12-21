<?php

namespace App\Services\Auditorias;

use App\Models\Auditoria;
use App\Models\User;
use App\Services\RolesPermisos\AccesoConsultaRoles;
use Illuminate\Database\Eloquent\Builder;

final class AuditoriaQueryService
{
    /**
     * @param  array{
     *     fecha_desde?: string|null,
     *     fecha_hasta?: string|null,
     *     modulo?: string|null,
     *     evento?: string|null,
     *     actor?: string|null
     * }  $filtros
     */
    public function consultaFiltrada(
        array $filtros = [],
        ?User $actor = null
    ): Builder {
        $filtros = $this->normalizarFiltros(
            $filtros
        );

        $query = Auditoria::query();
        $this->limitarAmbito($query, $actor);

        if ($filtros['fecha_desde'] !== null) {
            $query->whereDate(
                'created_at',
                '>=',
                $filtros['fecha_desde']
            );
        }

        if ($filtros['fecha_hasta'] !== null) {
            $query->whereDate(
                'created_at',
                '<=',
                $filtros['fecha_hasta']
            );
        }

        if ($filtros['modulo'] !== null) {
            $query->where(
                'modulo',
                $filtros['modulo']
            );
        }

        if ($filtros['evento'] !== null) {
            $query->where(
                'evento',
                $filtros['evento']
            );
        }

        if ($filtros['actor'] !== null) {
            $actor = $filtros['actor'];

            $query->where(
                function (Builder $query) use ($actor): void {
                    $query
                        ->whereLike(
                            'actor_nombre_snapshot',
                            '%'.$actor.'%',
                            caseSensitive: false
                        )
                        ->orWhereLike(
                            'actor_email_snapshot',
                            '%'.$actor.'%',
                            caseSensitive: false
                        );
                }
            );
        }

        return $query;
    }

    public function limitarAmbito(Builder $query, ?User $actor = null): Builder
    {
        $actor ??= auth()->user();
        if (! $actor instanceof User || $actor->esSuperadmin()) {
            return $query;
        }
        $permitidos = app(AccesoConsultaRoles::class)
            ->limitarUsuarios(User::query(), $actor)->select('users.id');
        $tipoUsuario = (new User)->getMorphClass();
        $query->where(function (Builder $q) use ($permitidos): void {
            $q->whereNull('actor_user_id')->orWhereIn('actor_user_id', clone $permitidos);
        })->where(function (Builder $q) use ($permitidos, $tipoUsuario): void {
            $q->where('auditable_type', '<>', $tipoUsuario)->orWhereIn('auditable_id', clone $permitidos);
        });
        $restringidos = User::query()->whereNotIn('id', clone $permitidos)->pluck('id');
        foreach ($restringidos as $id) {
            $query->where(function (Builder $q) use ($id): void {
                $q->whereNull('valores_nuevos')->orWhereJsonDoesntContain('valores_nuevos->beneficiarios', (int) $id);
            });
        }

        return $query;
    }

    /**
     * @param  array{
     *     fecha_desde?: string|null,
     *     fecha_hasta?: string|null,
     *     modulo?: string|null,
     *     evento?: string|null,
     *     actor?: string|null
     * }  $filtros
     * @return array<string, string>
     */
    public function filtrosActivos(
        array $filtros = []
    ): array {
        return array_filter(
            $this->normalizarFiltros(
                $filtros
            ),
            static fn (?string $valor): bool => $valor !== null
        );
    }

    /**
     * @param  array<string, mixed>  $filtros
     * @return array{
     *     fecha_desde: string|null,
     *     fecha_hasta: string|null,
     *     modulo: string|null,
     *     evento: string|null,
     *     actor: string|null
     * }
     */
    private function normalizarFiltros(
        array $filtros
    ): array {
        return [
            'fecha_desde' => $this->normalizarFiltro(
                $filtros['fecha_desde'] ?? null
            ),

            'fecha_hasta' => $this->normalizarFiltro(
                $filtros['fecha_hasta'] ?? null
            ),

            'modulo' => $this->normalizarFiltro(
                $filtros['modulo'] ?? null
            ),

            'evento' => $this->normalizarFiltro(
                $filtros['evento'] ?? null
            ),

            'actor' => $this->normalizarFiltro(
                $filtros['actor'] ?? null
            ),
        ];
    }

    private function normalizarFiltro(
        mixed $valor
    ): ?string {
        if (! is_string($valor)) {
            return null;
        }

        $valor = trim($valor);

        return $valor !== ''
            ? $valor
            : null;
    }
}
