<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * La cuenta de un proveedor vive en su propia tabla, separada de
     * "usuarios". Se amplía la contraseña para guardarla cifrada, se agrega
     * el correo y los campos de la verificación en dos pasos por correo
     * (los mismos que tiene "usuarios").
     */
    public function up(): void
    {
        // Se renombra con SQL directo porque el nombre original lleva "ñ".
        DB::statement('ALTER TABLE `usuarios_proveedores` CHANGE `contraseña` `contrasena` VARCHAR(255) NOT NULL');

        Schema::table('usuarios_proveedores', function (Blueprint $table) {
            $table->string('correo', 50)->after('contrasena');

            $table->unique('usuario');
            $table->unique('proveedor_id');

            $table->string('email_2fa_code_hash')->nullable();
            $table->timestamp('email_2fa_expires_at')->nullable();
            $table->unsignedTinyInteger('email_2fa_attempts')->default(0);
            $table->timestamp('email_2fa_last_sent_at')->nullable();
            $table->boolean('email_2fa_enabled')->default(true);
            $table->timestamp('email_2fa_verified_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('usuarios_proveedores', function (Blueprint $table) {
            $table->dropUnique(['usuario']);
            $table->dropUnique(['proveedor_id']);

            $table->dropColumn([
                'correo',
                'email_2fa_code_hash',
                'email_2fa_expires_at',
                'email_2fa_attempts',
                'email_2fa_last_sent_at',
                'email_2fa_enabled',
                'email_2fa_verified_at',
            ]);
        });

        DB::statement('ALTER TABLE `usuarios_proveedores` CHANGE `contrasena` `contraseña` VARCHAR(20) NOT NULL');
    }
};
