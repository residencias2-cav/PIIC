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
        //
        Schema::table('trabajadors', function (Blueprint $table) {
            $table->foreignId('gerencia_id')
            ->nullable()
            ->constrained('gerencias')
            ->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('trabajadors', function (Blueprint $table) {
            $table->dropForeign('trabajadors_gerencia_id_foreign');
            $table->dropColumn('gerencia_id');
        });
    }
};
