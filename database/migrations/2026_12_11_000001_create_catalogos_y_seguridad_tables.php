<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Catálogos y seguridad (SPEC §12): rol, area, trabajador, usuario,
 * proyecto, trabajador_proyecto, tipo_documento.
 * Ajuste §11.1.1: usuario.debe_cambiar_contrasena. §11.1.5: sin remember_token.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rol', function (Blueprint $table) {
            $table->integer('id_rol', true);
            $table->string('nombre', 40)->unique();
            $table->string('descripcion', 150)->nullable();
        });

        Schema::create('area', function (Blueprint $table) {
            $table->integer('id_area', true);
            $table->string('nombre', 80)->unique();
            $table->string('ubicacion', 60);
            $table->enum('estado', ['Activo', 'Inactivo'])->default('Activo');
        });

        Schema::create('trabajador', function (Blueprint $table) {
            $table->integer('id_trabajador', true);
            $table->integer('id_area');
            $table->string('nombres', 80);
            $table->string('apellidos', 80);
            $table->string('cargo', 80)->nullable();
            $table->string('correo', 120)->nullable();
            $table->enum('estado', ['Activo', 'Inactivo'])->default('Activo');

            $table->foreign('id_area', 'fk_trabajador_area')->references('id_area')->on('area');
        });

        Schema::create('usuario', function (Blueprint $table) {
            $table->integer('id_usuario', true);
            $table->integer('id_trabajador')->unique();
            $table->integer('id_rol');
            $table->string('nombre_usuario', 40)->unique();
            $table->string('contrasena_hash', 255);
            $table->enum('estado', ['Activo', 'Inactivo'])->default('Activo');
            $table->dateTime('ultimo_acceso')->nullable();
            $table->boolean('debe_cambiar_contrasena')->default(true);

            $table->foreign('id_trabajador', 'fk_usuario_trabajador')->references('id_trabajador')->on('trabajador');
            $table->foreign('id_rol', 'fk_usuario_rol')->references('id_rol')->on('rol');
        });

        Schema::create('proyecto', function (Blueprint $table) {
            $table->integer('id_proyecto', true);
            $table->string('nombre', 150);
            $table->text('descripcion')->nullable();
            $table->date('fecha_aprobacion')->nullable();
            $table->enum('estado', ['En ejecución', 'Concluido'])->default('En ejecución');
        });

        Schema::create('trabajador_proyecto', function (Blueprint $table) {
            $table->integer('id_trabajador');
            $table->integer('id_proyecto');
            $table->date('fecha_asignacion');

            $table->primary(['id_trabajador', 'id_proyecto']);
            $table->foreign('id_trabajador', 'fk_tp_trabajador')->references('id_trabajador')->on('trabajador');
            $table->foreign('id_proyecto', 'fk_tp_proyecto')->references('id_proyecto')->on('proyecto');
        });

        Schema::create('tipo_documento', function (Blueprint $table) {
            $table->integer('id_tipo', true);
            $table->string('nombre', 50)->unique();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tipo_documento');
        Schema::dropIfExists('trabajador_proyecto');
        Schema::dropIfExists('proyecto');
        Schema::dropIfExists('usuario');
        Schema::dropIfExists('trabajador');
        Schema::dropIfExists('area');
        Schema::dropIfExists('rol');
    }
};
