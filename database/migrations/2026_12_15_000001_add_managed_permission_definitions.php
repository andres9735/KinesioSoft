<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('permissions', function (Blueprint $table): void {
            $table->string('display_name', 100)->nullable();
            $table->string('description', 300)->nullable();
            $table->string('capability_key', 64)->nullable();
            $table->timestamp('retired_at')->nullable();
            $table->index(['guard_name', 'capability_key', 'retired_at'], 'permissions_capability_state_index');
        });
    }

    public function down(): void
    {
        throw new LogicException('Las definiciones de permisos y su historial requieren una reversión administrativa explícita.');
    }
};
