<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('autorizacions', 'tipo_autorizacion')) {
            Schema::table('autorizacions', function (Blueprint $table) {
                $table->string('tipo_autorizacion', 20)
                    ->default('Gerencia')
                    ->after('proceso_autorizado');
            });
        }

        if (!Schema::hasColumn('autorizacions', 'resultado')) {
            Schema::table('autorizacions', function (Blueprint $table) {
                $table->string('resultado', 20)
                    ->default('Pendiente')
                    ->after('tipo_autorizacion');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('autorizacions', 'resultado')) {
            Schema::table('autorizacions', function (Blueprint $table) {
                $table->dropColumn('resultado');
            });
        }

        if (Schema::hasColumn('autorizacions', 'tipo_autorizacion')) {
            Schema::table('autorizacions', function (Blueprint $table) {
                $table->dropColumn('tipo_autorizacion');
            });
        }
    }
};