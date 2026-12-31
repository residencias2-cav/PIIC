<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('pedidos', function (Blueprint $table) {
            $table->id();
            $table->date('fecha');
            $table->string('folio', 20)->unique();
            $table->foreignId('tipo_pedido_id')->constrained()->onDelete('cascade');
            $table->foreignId('gerencia_id')->constrained()->onDelete('cascade');
            $table->foreignId('empresa_id')->constrained()->onDelete('cascade');
            $table->foreignId('proyecto_id')->constrained()->onDelete('cascade');
            $table->foreignId('ubicacion_id')->constrained()->onDelete('cascade');
            $table->foreignId('tipo_compra_id')->constrained()->onDelete('cascade');
            $table->foreignId('estado_id')->constrained()->onDelete('cascade');
            $table->enum('estado_solicitud', [
                'Borrador',
                'Pendiente de gerencia',
                'Rechazado por gerencia',
                'Autorizado por gerencia',
                'Enviado a Compras',
                'Rechazado por Compras',
                'En proceso',
                'Atendido',
            ]);
            $table->string('observaciones', 200)->nullable();
            $table->integer('monto_credito')->nullable();
            $table->integer('monto')->nullable();
            $table->integer('created_by');
            $table->softDeletes('deleted_at', $precision = null);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pedidos');
    }
};
