<?php

namespace App\Models;

use App\Enums\RoleEnum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class Role extends \Spatie\Permission\Models\Role
{
    protected function casts(): array
    {
        return ['deleted_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        // GRP-01 y Usuarios siguen funcionando antes de aplicar la migración.
        // No se almacena una decisión de esquema entre conexiones o aplicaciones.
        static::addGlobalScope('vigente', function (Builder $query): void {
            if (in_array('deleted_at', $query->getModel()->getConnection()->getSchemaBuilder()->getColumnListing('roles'), true)) {
                $query->whereNull('roles.deleted_at');
            }
        });
        static::creating(function (self $rol): void {
            if (in_array('canonical_code', $rol->getConnection()->getSchemaBuilder()->getColumnListing('roles'), true)) {
                $canonico = RoleEnum::tryFrom($rol->name)?->value;
                if ($rol->canonical_code !== null && $rol->canonical_code !== $canonico) {
                    throw new LogicException('Identidad canónica incompatible.');
                }
                $rol->canonical_code = $canonico;
            }
        });
        static::updating(function (self $rol): void {
            $canonico = $rol->getOriginal('canonical_code') ?? RoleEnum::tryFrom($rol->getOriginal('name'))?->value;
            if ($canonico !== null && ($rol->isDirty('name') || $rol->isDirty('deleted_at')
                || ($rol->isDirty('canonical_code') && $rol->canonical_code !== $canonico))) {
                throw new LogicException('El rol canónico está protegido.');
            }
        });
        static::deleting(fn () => throw new LogicException('GRP-02 no permite eliminar roles.'));
    }

    public function reservas(): HasMany
    {
        return $this->hasMany(ReservaDenominacionRol::class, 'role_id');
    }
}
