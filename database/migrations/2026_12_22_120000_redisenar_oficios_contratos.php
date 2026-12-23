<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Ajusta los oficios de contratos (compraventa y REPSE) a los datos que usa
 * el contrato del sistema original.
 *
 * - Se quita contrato_id: el tipo de contrato ya es el tipo de oficio.
 * - Se quita testigo (REPSE): el PDF solo imprime la palabra "TESTIGO".
 * - Se agregan los campos que faltaban y se corrigen tipos de dato
 *   (textos largos y condiciones que antes eran números).
 * - Se renombran los tipos de oficio "Oficios producto" y "Oficios RepSe".
 */
return new class extends Migration
{
    public function up(): void
    {
        /*
        | Contrato de compraventa (oficios_productos)
        */
        Schema::table('oficios_productos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('contrato_id');
        });

        Schema::table('oficios_productos', function (Blueprint $table) {
            $table->renameColumn('nombre_producto', 'productos');
            $table->renameColumn('saldo_pendiente', 'resto_pagara');
        });

        Schema::table('oficios_productos', function (Blueprint $table) {
            $table->foreignId('empresa_id')
                ->nullable()
                ->after('oficios_id')
                ->constrained('empresas')
                ->restrictOnDelete();

            $table->date('fecha_firma')->change();
            $table->text('productos')->change();
            $table->string('resto_pagara', 150)->change();
            $table->date('fecha_entrega')->nullable()->after('resto_pagara');

            // Solo aplican cuando el pago es un anticipo.
            $table->string('notificacion', 50)->nullable()->change();
            $table->decimal('descuento', 10, 2)->nullable()->change();
        });

        /*
        | Contrato REPSE (oficios_repses)
        */
        Schema::table('oficios_repses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('contrato_id');
            $table->dropColumn('testigo');
        });

        Schema::table('oficios_repses', function (Blueprint $table) {
            $table->renameColumn('identificacion_contrato', 'identificacion');
            $table->renameColumn('correo_contacto', 'correos_contacto');
            $table->renameColumn('productos', 'actividad_realizar');
        });

        Schema::table('oficios_repses', function (Blueprint $table) {
            $table->date('fecha_firma')->change();
            $table->date('fecha_inicio')->change();
            $table->date('fecha_fin')->change();

            $table->text('ob_social_ctt')->change();
            $table->text('ob_social_cts')->change();
            $table->string('actividad', 150)->change();
            $table->text('actividad_realizar')->change();
            $table->string('vigencia', 50)->change();
            $table->text('servicio_prestado')->change();

            // Condiciones redactadas (por ejemplo "30 días naturales").
            $table->string('pago_servicio', 100)->change();
            $table->string('correos_contacto', 255)->change();
            $table->string('terminacion', 100)->change();
            $table->string('contacto_contratante', 100)->change();

            $table->text('observaciones')->nullable()->after('total');
        });

        /*
        | Nombres de los tipos de oficio
        */
        DB::table('tipo_oficios')
            ->where('nombre', 'Oficios producto')
            ->update(['nombre' => 'Contrato compraventa']);

        DB::table('tipo_oficios')
            ->where('nombre', 'Oficios RepSe')
            ->update(['nombre' => 'Contrato REPSE']);
    }

    public function down(): void
    {
        DB::table('tipo_oficios')
            ->where('nombre', 'Contrato compraventa')
            ->update(['nombre' => 'Oficios producto']);

        DB::table('tipo_oficios')
            ->where('nombre', 'Contrato REPSE')
            ->update(['nombre' => 'Oficios RepSe']);

        Schema::table('oficios_repses', function (Blueprint $table) {
            $table->dropColumn('observaciones');
            $table->renameColumn('identificacion', 'identificacion_contrato');
            $table->renameColumn('correos_contacto', 'correo_contacto');
            $table->renameColumn('actividad_realizar', 'productos');
        });

        Schema::table('oficios_repses', function (Blueprint $table) {
            $table->string('testigo', 50)->default('');
            $table->foreignId('contrato_id')->nullable()->constrained();
        });

        Schema::table('oficios_productos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('empresa_id');
            $table->dropColumn('fecha_entrega');
            $table->renameColumn('productos', 'nombre_producto');
            $table->renameColumn('resto_pagara', 'saldo_pendiente');
        });

        Schema::table('oficios_productos', function (Blueprint $table) {
            $table->foreignId('contrato_id')->nullable()->constrained();
        });
    }
};
