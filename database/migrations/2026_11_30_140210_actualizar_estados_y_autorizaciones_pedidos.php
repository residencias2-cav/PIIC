<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            ALTER TABLE pedidos
            MODIFY estado_solicitud ENUM(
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

        DB::statement("
            ALTER TABLE autorizacions
            MODIFY fecha_autorizacion VARCHAR(100) NULL,
            MODIFY observaciones VARCHAR(150) NULL,
            ADD tipo_autorizacion VARCHAR(20) NOT NULL DEFAULT 'Gerencia',
            ADD resultado VARCHAR(20) NOT NULL DEFAULT 'Pendiente'
        ");
    }

    public function down(): void
    {
        DB::statement("
            ALTER TABLE pedidos
            MODIFY estado_solicitud ENUM(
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

        DB::statement("
            ALTER TABLE autorizacions
            DROP COLUMN tipo_autorizacion,
            DROP COLUMN resultado,
            MODIFY fecha_autorizacion VARCHAR(100) NOT NULL,
            MODIFY observaciones VARCHAR(150) NOT NULL
        ");
    }
};
