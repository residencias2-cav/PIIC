<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * "tipos_usuario_ch" indica a qué sistema pertenece la cuenta en la unión
     * con Capital Humano: 1 = Compras (este sistema), 0 = Capital Humano.
     * Todas las cuentas existentes son de este sistema.
     */
    public function up(): void
    {
        DB::table('usuarios')->update(['tipos_usuario_ch' => 1]);

        Schema::table('usuarios', function (Blueprint $table) {
            $table->boolean('tipos_usuario_ch')->default(1)->change();
        });
    }

    public function down(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            $table->boolean('tipos_usuario_ch')->default(null)->change();
        });

        DB::table('usuarios')->update(['tipos_usuario_ch' => 0]);
    }
};
