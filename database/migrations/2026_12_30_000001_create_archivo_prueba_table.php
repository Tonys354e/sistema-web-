<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Solo publicación de prueba: copia de los PDF, porque el disco del alojamiento gratuito se borra al dormir. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('archivo_prueba', function (Blueprint $table) {
            $table->string('ruta', 255)->primary();
            $table->longText('contenido');   // base64
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('archivo_prueba');
    }
};
