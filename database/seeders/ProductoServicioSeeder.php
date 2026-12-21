<?php

namespace Database\Seeders;

use App\Models\Catalogos\ProductoServicio;
use Illuminate\Database\Seeder;

class ProductoServicioSeeder extends Seeder
{
    /**
     * Productos y servicios que ofrecen los proveedores.
     */
    public function run(): void
    {
        $productos = [
            'Material eléctrico',
            'Herramienta y refacciones',
            'Papelería y consumibles',
            'Equipo de seguridad',
            'Transporte y fletes',
            'Mantenimiento de maquinaria',
            'Equipo de cómputo',
        ];

        foreach ($productos as $nombre) {
            ProductoServicio::firstOrCreate(['nombre' => $nombre]);
        }
    }
}
