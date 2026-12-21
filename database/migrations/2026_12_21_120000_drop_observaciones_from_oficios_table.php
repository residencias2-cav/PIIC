<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Las observaciones solo se usan por concepto en oficios_rutas.
     */
    public function up(): void
    {
        Schema::table('oficios', function (Blueprint $table) {
            $table->dropColumn('observaciones');
        });
    }

    public function down(): void
    {
        Schema::table('oficios', function (Blueprint $table) {
            $table->string('observaciones', 200)->default('');
        });
    }
};
