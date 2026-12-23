<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * El contacto del contratante (coordinador de Compras, que firma como
 * testigo en el contrato REPSE) pasa de texto libre a un usuario del
 * sistema, para usar su firma digital registrada o su nombre.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('oficios_repses', function (Blueprint $table) {
            $table->foreignId('contacto_usuario_id')
                ->nullable()
                ->after('terminacion')
                ->constrained('usuarios')
                ->restrictOnDelete();
        });

        Schema::table('oficios_repses', function (Blueprint $table) {
            $table->dropColumn('contacto_contratante');
        });
    }

    public function down(): void
    {
        Schema::table('oficios_repses', function (Blueprint $table) {
            $table->string('contacto_contratante', 100)->default('');
        });

        Schema::table('oficios_repses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('contacto_usuario_id');
        });
    }
};
