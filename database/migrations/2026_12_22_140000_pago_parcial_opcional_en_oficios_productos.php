<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * En la compraventa, "el resto se pagará…" solo aplica a un pago parcial
 * (anticipo). Con pago total queda vacío y el porcentaje se guarda en 100.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('oficios_productos', function (Blueprint $table) {
            $table->string('resto_pagara', 150)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('oficios_productos', function (Blueprint $table) {
            $table->string('resto_pagara', 150)->default('')->change();
        });
    }
};
