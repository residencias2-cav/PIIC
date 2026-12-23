<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Completa el oficio de comisión con los datos del sistema original:
 * comisionado (trabajador), vehículo y el oficio que solicita la comisión.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('oficios_comisiones', function (Blueprint $table) {
            $table->foreignId('trabajador_id')
                ->nullable()
                ->after('oficio_id')
                ->constrained('trabajadors')
                ->restrictOnDelete();

            $table->foreignId('vehiculo_id')
                ->nullable()
                ->after('trabajador_id')
                ->constrained('vehiculos')
                ->restrictOnDelete();

            $table->string('oficio_solicitante', 100)->nullable()->after('ciudad_destino');
            $table->string('emite_oficio', 150)->nullable()->after('oficio_solicitante');
            $table->date('fecha_oficio')->nullable()->after('emite_oficio');
        });
    }

    public function down(): void
    {
        Schema::table('oficios_comisiones', function (Blueprint $table) {
            $table->dropConstrainedForeignId('vehiculo_id');
            $table->dropConstrainedForeignId('trabajador_id');
            $table->dropColumn(['oficio_solicitante', 'emite_oficio', 'fecha_oficio']);
        });
    }
};
