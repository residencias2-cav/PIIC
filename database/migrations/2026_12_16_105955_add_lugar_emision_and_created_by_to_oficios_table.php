<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('oficios', function (Blueprint $table) {

            $table->foreignId('lugar_emision_id')
                ->nullable()
                ->constrained('lugares_emision')
                ->restrictOnDelete();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('usuarios')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('oficios', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by');
            $table->dropConstrainedForeignId('lugar_emision_id');
        });
    }
};