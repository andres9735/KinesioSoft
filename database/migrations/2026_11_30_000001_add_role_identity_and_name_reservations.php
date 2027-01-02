<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('roles', function (Blueprint $table): void {
            $table->string('canonical_code', 32)->nullable()->unique();
            $table->softDeletes();
        });
        if (DB::getDriverName() === 'mysql') {
            Schema::table('roles', function (Blueprint $table): void {
                $table->string('name')->collation('utf8mb4_bin')->change();
            });
        }
        Schema::create('role_name_reservations', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('role_id')->constrained('roles')->restrictOnDelete();
            $table->string('denomination');
            $table->binary('normalized_key', length: 1600)->unique();
            $table->unsignedSmallInteger('normalizer_version');
            $table->timestamp('registered_at');
        });
        // CHECK portable: la fila coordinadora es única y su revisión no puede ser negativa.
        DB::statement('CREATE TABLE role_module_state (id INTEGER PRIMARY KEY CHECK (id = 1), phase VARCHAR(40) NOT NULL, revision BIGINT NOT NULL DEFAULT 0 CHECK (revision >= 0))'
            .(DB::getDriverName() === 'mysql' ? ' ENGINE=InnoDB' : ''));
        Schema::create('role_operation_receipts', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->uuid('id')->primary();
            $table->foreignId('actor_user_id')->constrained('users')->restrictOnDelete();
            $table->string('operation', 40);
            $table->char('request_fingerprint', 64);
            $table->json('result');
            $table->foreignId('auditoria_id')->constrained('auditorias')->restrictOnDelete();
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        throw new LogicException('Las identidades, reservas y comprobantes históricos requieren una reversión administrativa explícita; no se eliminan automáticamente.');
    }
};
