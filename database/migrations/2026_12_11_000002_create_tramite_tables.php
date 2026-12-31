<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Trámite (SPEC §12): documento, correlativo_anual, observacion_ingreso,
 * derivacion, destinatario, respuesta, historial.
 * Ajuste §11.1.3: historial.detalle es TEXT.
 */
return new class extends Migration
{
    public function up(): void
    {
        $pg = DB::getDriverName() === 'pgsql';   // publicación de prueba
        if ($pg) {
            DB::statement('CREATE EXTENSION IF NOT EXISTS unaccent');
        }

        Schema::create('documento', function (Blueprint $table) use ($pg) {
            $table->integer('id_documento', true);
            $table->integer('numero_registro');                // correlativo anual de Mesa de Partes
            $table->year('anio');
            // Columna generada: nunca se escribe desde PHP. Ej.: 0394-2026.
            $table->string('codigo_registro', 12)
                ->storedAs($pg ? "lpad(numero_registro::text, 4, '0') || '-' || anio::text" : "CONCAT(LPAD(numero_registro, 4, '0'), '-', anio)");
            $table->integer('id_tipo');
            $table->string('numero_documento', 60)->nullable();
            $table->string('remitente', 150);
            $table->string('asunto', 255);
            $table->string('dirigido_a', 150)->nullable();
            $table->date('fecha_recepcion');
            $table->string('ruta_pdf', 255)->nullable();
            $table->enum('estado', ['Registrado', 'Derivado', 'Atendido'])->default('Registrado');
            $table->integer('id_usuario_registro');
            $table->integer('id_proyecto')->nullable();
            $table->dateTime('fecha_registro')->useCurrent();
            $table->dateTime('fecha_cierre')->nullable();

            $table->unique(['numero_registro', 'anio'], 'uk_documento_numero');
            $table->unique('codigo_registro', 'uk_documento_codigo');
            $table->foreign('id_tipo', 'fk_documento_tipo')->references('id_tipo')->on('tipo_documento');
            $table->foreign('id_usuario_registro', 'fk_documento_usuario')->references('id_usuario')->on('usuario');
            $table->foreign('id_proyecto', 'fk_documento_proyecto')->references('id_proyecto')->on('proyecto');
            $table->index('remitente', 'idx_documento_remitente');
            $table->index('estado', 'idx_documento_estado');
            $table->fullText('asunto', 'ftx_documento_asunto');
        });

        // Se bloquea con SELECT ... FOR UPDATE al registrar (SPEC §17).
        Schema::create('correlativo_anual', function (Blueprint $table) {
            $table->year('anio')->primary();
            $table->integer('ultimo_numero')->default(0);
        });

        Schema::create('observacion_ingreso', function (Blueprint $table) {
            $table->integer('id_observacion', true);
            $table->integer('id_usuario');
            $table->integer('id_tipo');
            $table->string('remitente', 150);
            $table->string('asunto', 255)->nullable();
            $table->enum('tipo', ['Observado', 'Rechazado']);
            $table->text('motivo');
            $table->dateTime('fecha')->useCurrent();

            $table->foreign('id_usuario', 'fk_obs_usuario')->references('id_usuario')->on('usuario');
            $table->foreign('id_tipo', 'fk_obs_tipo')->references('id_tipo')->on('tipo_documento');
        });

        Schema::create('derivacion', function (Blueprint $table) {
            $table->integer('id_derivacion', true);
            $table->integer('id_documento')->unique();        // una sola derivación por documento
            $table->integer('id_usuario');                    // usuario de Secretaría General
            $table->text('proveido');
            $table->dateTime('fecha_derivacion')->useCurrent();

            $table->foreign('id_documento', 'fk_derivacion_documento')->references('id_documento')->on('documento');
            $table->foreign('id_usuario', 'fk_derivacion_usuario')->references('id_usuario')->on('usuario');
        });

        Schema::create('destinatario', function (Blueprint $table) use ($pg) {
            $table->integer('id_destinatario', true);
            $table->integer('id_derivacion');
            $table->integer('id_trabajador');
            $table->enum('tipo', ['Principal', 'Informativo']);
            $table->dateTime('fecha_visto')->nullable();      // solo para el Responsable Principal
            // Columna técnica: vale id_derivacion solo para el Principal; su UNIQUE impide un segundo Principal.
            $table->integer('principal_de')->nullable()
                ->storedAs($pg ? "CASE WHEN tipo = 'Principal' THEN id_derivacion END" : "IF(tipo = 'Principal', id_derivacion, NULL)");

            $table->unique(['id_derivacion', 'id_trabajador'], 'uk_destinatario');
            $table->unique('principal_de', 'uk_un_principal');
            $table->foreign('id_derivacion', 'fk_dest_derivacion')->references('id_derivacion')->on('derivacion');
            $table->foreign('id_trabajador', 'fk_dest_trabajador')->references('id_trabajador')->on('trabajador');
        });

        Schema::create('respuesta', function (Blueprint $table) {
            $table->integer('id_respuesta', true);
            $table->integer('id_documento');
            $table->integer('id_trabajador');
            $table->string('tipo', 40);                       // Oficio, Informe, Carta u Otro (se valida en PHP)
            $table->string('numero', 60)->nullable();
            $table->date('fecha');
            $table->string('destinatario', 150)->nullable();
            $table->string('descripcion', 255)->nullable();
            $table->string('ruta_pdf', 255)->nullable();

            $table->foreign('id_documento', 'fk_respuesta_documento')->references('id_documento')->on('documento');
            $table->foreign('id_trabajador', 'fk_respuesta_trabajador')->references('id_trabajador')->on('trabajador');
        });

        Schema::create('historial', function (Blueprint $table) {
            $table->bigInteger('id_historial', true);
            $table->integer('id_documento');
            $table->integer('id_usuario');
            $table->string('accion', 40);
            $table->text('detalle')->nullable();
            $table->dateTime('fecha_hora')->useCurrent();

            $table->foreign('id_documento', 'fk_historial_documento')->references('id_documento')->on('documento');
            $table->foreign('id_usuario', 'fk_historial_usuario')->references('id_usuario')->on('usuario');
            $table->index(['id_documento', 'fecha_hora'], 'idx_historial_documento');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('historial');
        Schema::dropIfExists('respuesta');
        Schema::dropIfExists('destinatario');
        Schema::dropIfExists('derivacion');
        Schema::dropIfExists('observacion_ingreso');
        Schema::dropIfExists('correlativo_anual');
        Schema::dropIfExists('documento');
    }
};
