<?php

namespace Database\Seeders;

use App\Models\Catalogos\Vehiculo;
use Illuminate\Database\Seeder;

class VehiculoSeeder extends Seeder
{
    /**
     * Vehículos de ejemplo (datos ficticios). Los reales se capturan
     * directamente en la tabla vehiculos.
     */
    public function run(): void
    {
        $vehiculos = [
            ['numero_economico' => 'U-01', 'marca' => 'Nissan', 'modelo' => 'NP300', 'anio' => 2020, 'placas' => 'ZAC-101-A', 'color' => 'Blanco'],
            ['numero_economico' => 'U-02', 'marca' => 'Toyota', 'modelo' => 'Hilux', 'anio' => 2021, 'placas' => 'ZAC-102-B', 'color' => 'Gris'],
            ['numero_economico' => 'U-03', 'marca' => 'Chevrolet', 'modelo' => 'Silverado', 'anio' => 2019, 'placas' => 'ZAC-103-C', 'color' => 'Blanco'],
            ['numero_economico' => 'U-04', 'marca' => 'Ford', 'modelo' => 'Transit', 'anio' => 2022, 'placas' => 'ZAC-104-D', 'color' => 'Blanco'],
        ];

        foreach ($vehiculos as $vehiculo) {
            Vehiculo::updateOrCreate(
                ['placas' => $vehiculo['placas']],
                $vehiculo + ['activo' => true]
            );
        }
    }
}
