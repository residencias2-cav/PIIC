<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Indica si la recolección del concepto se completó.
     * Inicia en "No" y se actualiza al editar el oficio.
     */
    public function up(): void
    {
        Schema::table('oficios_rutas', function (Blueprint $table) {
            $table->boolean('recoleccion_completa')
                ->default(false)
                ->after('no_recoleccion');
        });
    }

    public function down(): void
    {
        Schema::table('oficios_rutas', function (Blueprint $table) {
            $table->dropColumn('recoleccion_completa');
        });
    }
};
