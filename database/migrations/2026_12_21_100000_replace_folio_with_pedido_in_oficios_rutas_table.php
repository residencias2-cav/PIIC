<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Reemplaza el folio capturado a mano (folio_ar / folio_ac) por una
     * referencia al pedido adjunto al concepto de la ruta.
     */
    public function up(): void
    {
        Schema::table('oficios_rutas', function (Blueprint $table) {
            foreach (['folio_ar', 'folio_ac'] as $columna) {
                if (Schema::hasColumn('oficios_rutas', $columna)) {
                    $table->dropColumn($columna);
                }
            }
        });

        Schema::table('oficios_rutas', function (Blueprint $table) {
            $table->foreignId('pedido_id')
                ->nullable()
                ->after('oficio_id')
                ->constrained('pedidos')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('oficios_rutas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('pedido_id');
        });

        Schema::table('oficios_rutas', function (Blueprint $table) {
            $table->string('folio_ar', 20)->nullable()->after('oficio_id');
        });
    }
};
