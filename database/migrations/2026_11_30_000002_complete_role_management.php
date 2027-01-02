<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Un resultado sin cambio necesita comprobante, sin inventar una auditoría.
        Schema::table('role_operation_receipts', function (Blueprint $table): void {
            $table->unsignedBigInteger('auditoria_id')->nullable()->change();
        });
        foreach (['catalogos.consultar', 'catalogos.gestionar'] as $nombre) {
            DB::table('permissions')->insertOrIgnore(['name' => $nombre, 'guard_name' => 'web', 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        throw new LogicException('Los comprobantes y concesiones requieren una reversión administrativa explícita.');
    }
};
