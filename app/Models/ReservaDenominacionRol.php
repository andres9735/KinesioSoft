<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReservaDenominacionRol extends Model
{
    protected $table = 'role_name_reservations';

    public $timestamps = false;

    protected $guarded = ['id'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('Una reserva histórica no se modifica.'));
        static::deleting(fn () => throw new \LogicException('Una reserva histórica no se elimina.'));
    }
}
