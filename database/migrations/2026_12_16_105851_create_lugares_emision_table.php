<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lugares_emision', function (Blueprint $table) {
            $table->id();

            $table->string('municipio', 100);
            $table->string('estado', 100);
            $table->timestamps();
            $table->unique(
                ['municipio', 'estado'],
                'lugares_emision_municipio_estado_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lugares_emision');
    }
};