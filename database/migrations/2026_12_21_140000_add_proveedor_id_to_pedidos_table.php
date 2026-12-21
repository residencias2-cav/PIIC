<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Proveedor asociado al pedido. Es obligatorio en el formulario para los
     * pedidos generales; en pedidos internos y de almacén no se captura
     * (pendiente de confirmar), por eso la columna admite nulos.
     */
    public function up(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->foreignId('proveedor_id')
                ->nullable()
                ->after('proyecto_id')
                ->constrained('proveedors')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('proveedor_id');
        });
    }
};
