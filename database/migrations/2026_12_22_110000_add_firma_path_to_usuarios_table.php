<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Referencia a la imagen de la firma digital del usuario.
     * Guarda la ruta relativa al disco privado "local"
     * (storage/app/private), por ejemplo: firmas/7.png
     */
    public function up(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            $table->string('firma_path', 255)
                ->nullable()
                ->after('correo');
        });
    }

    public function down(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            $table->dropColumn('firma_path');
        });
    }
};
