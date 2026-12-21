<?php

namespace Database\Seeders;

use App\Models\Catalogos\LugarEmision;
use Illuminate\Database\Seeder;

class LugarEmisionSeeder extends Seeder
{
    /**
     * Lugares de emisión de ejemplo para los oficios.
     * En el formulario también se puede registrar uno nuevo.
     */
    public function run(): void
    {
        $lugares = [
            ['municipio' => 'Zacatecas', 'estado' => 'Zacatecas'],
            ['municipio' => 'Guadalupe', 'estado' => 'Zacatecas'],
        ];

        foreach ($lugares as $lugar) {
            LugarEmision::firstOrCreate($lugar);
        }
    }
}
