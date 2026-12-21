<?php

namespace Database\Seeders;

use App\Models\Catalogos\InfContrato;
use Illuminate\Database\Seeder;

class InfContratoSeeder extends Seeder
{
    /**
     * Tipos de contrato de ejemplo para los proveedores.
     */
    public function run(): void
    {
        $contratos = [
            ['tipo_contrato' => 'Contrato abierto', 'vigencia' => '2027-12-31'],
            ['tipo_contrato' => 'Contrato por servicio', 'vigencia' => '2027-12-31'],
            ['tipo_contrato' => 'Contrato de suministro', 'vigencia' => '2027-12-31'],
        ];

        foreach ($contratos as $contrato) {
            InfContrato::firstOrCreate($contrato);
        }
    }
}
