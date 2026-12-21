<?php

namespace Database\Seeders;

use App\Models\Catalogos\ProductoServicio;
use App\Models\Proveedores\Proveedor;
use Illuminate\Database\Seeder;

class ProveedorServicioSeeder extends Seeder
{
    /**
     * Relaciona cada proveedor de ejemplo con lo que ofrece.
     * Requiere ProveedorSeeder y ProductoServicioSeeder.
     */
    public function run(): void
    {
        $ofertas = [
            'FIC800101AB1' => ['Herramienta y refacciones', 'Equipo de seguridad'],
            'SEZ850215CD2' => ['Material eléctrico'],
            'PCN900320EF3' => ['Papelería y consumibles', 'Equipo de cómputo'],
            'TFR781105GH4' => ['Transporte y fletes'],
        ];

        foreach ($ofertas as $rfc => $nombres) {
            $proveedor = Proveedor::where('rfc', $rfc)->first();

            if ($proveedor === null) {
                continue;
            }

            $ids = ProductoServicio::whereIn('nombre', $nombres)->pluck('id');

            $proveedor->proveedorServicio()->syncWithoutDetaching($ids->all());
        }
    }
}
