<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const ORDER_STATES = [
        'Borrador',
        'Pendiente de gerencia',
        'Rechazado por Gerencia',
        'Autorizado por gerencia',
        'Enviado a Compras',
        'Devuelto por Compras',
        'Rechazado por Compras',
        'Cancelado',
        'En proceso',
        'Atendido',
    ];

    public function up(): void
    {
        Schema::table('detalle_pedidos', function (Blueprint $table) {
            $table->string('estado_surtido', 30)
                ->default('Pendiente');
            $table->unsignedInteger('cantidad_surtida')
                ->default(0);
        });

        Schema::create('pedido_eventos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pedido_id')
                ->constrained('pedidos')
                ->cascadeOnDelete();
            $table->foreignId('detalle_pedido_id')
                ->nullable()
                ->constrained('detalle_pedidos')
                ->nullOnDelete();
            $table->foreignId('usuario_id')
                ->nullable()
                ->constrained('usuarios')
                ->nullOnDelete();
            $table->string('tipo', 40);
            $table->string('estado_anterior', 100)->nullable();
            $table->string('estado_nuevo', 100)->nullable();
            $table->text('observaciones')->nullable();
            $table->json('datos')->nullable();
            $table->timestamps();

            $table->index(['pedido_id', 'created_at']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement(
                'ALTER TABLE pedidos MODIFY estado_solicitud ENUM('
                .collect(self::ORDER_STATES)
                    ->map(fn (string $state) => DB::getPdo()->quote($state))
                    ->implode(', ')
                .') NOT NULL'
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pedido_eventos');

        Schema::table('detalle_pedidos', function (Blueprint $table) {
            $table->dropColumn([
                'estado_surtido',
                'cantidad_surtida',
            ]);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("
                ALTER TABLE pedidos MODIFY estado_solicitud ENUM(
                    'Borrador',
                    'Pendiente de gerencia',
                    'Rechazado por Gerencia',
                    'Autorizado por gerencia',
                    'Enviado a Compras',
                    'Rechazado por Compras',
                    'En proceso',
                    'Atendido'
                ) NOT NULL
            ");
        }
    }
};
