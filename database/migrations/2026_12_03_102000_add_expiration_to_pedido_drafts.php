<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->timestamp('borrador_expira_at')->nullable();
            $table->index(
                ['estado_solicitud', 'borrador_expira_at'],
                'pedidos_estado_borrador_expira_index'
            );
        });

        DB::table('pedidos')
            ->where('estado_solicitud', 'Borrador')
            ->whereNull('borrador_expira_at')
            ->orderBy('id')
            ->chunkById(500, function ($pedidos) {
                foreach ($pedidos as $pedido) {
                    DB::table('pedidos')
                        ->where('id', $pedido->id)
                        ->update([
                            'borrador_expira_at' => Carbon::parse(
                                $pedido->created_at
                            )
                                ->addDays(7)
                                ->toDateTimeString(),
                        ]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->dropIndex('pedidos_estado_borrador_expira_index');
            $table->dropColumn('borrador_expira_at');
        });
    }
};
