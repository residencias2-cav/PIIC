<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Catálogo de vehículos de la empresa (usado en los oficios de comisión).
 * Por ahora no tiene pantallas: los registros se capturan directamente en la
 * base de datos o con VehiculoSeeder.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehiculos', function (Blueprint $table) {
            $table->id();
            $table->string('numero_economico', 20)->nullable()->unique();
            $table->string('marca', 50);
            $table->string('modelo', 50);
            $table->unsignedSmallInteger('anio')->nullable();
            $table->string('placas', 15)->unique();
            $table->string('color', 30)->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehiculos');
    }
};
