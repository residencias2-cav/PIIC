<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Evita folios de Compras duplicados si dos pedidos se crean a la vez.
     */
    public function up(): void
    {
        Schema::table('folio_compras', function (Blueprint $table) {
            $table->unique('folio');
        });
    }

    public function down(): void
    {
        Schema::table('folio_compras', function (Blueprint $table) {
            $table->dropUnique(['folio']);
        });
    }
};
