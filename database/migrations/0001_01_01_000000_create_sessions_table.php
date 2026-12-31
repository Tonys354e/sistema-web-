<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabla técnica de sesiones (SPEC §11.1, punto 4).
 * Reemplaza la migración por defecto de Laravel: no se usan `users`
 * ni `password_reset_tokens`; las cuentas viven en la tabla `usuario`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            // Laravel guarda aquí el identificador del usuario autenticado (usuario.id_usuario).
            $table->unsignedInteger('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
    }
};
