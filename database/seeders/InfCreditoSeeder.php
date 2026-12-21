<?php

namespace Database\Seeders;

use App\Models\Catalogos\InfCredito;
use Illuminate\Database\Seeder;

class InfCreditoSeeder extends Seeder
{
    /**
     * Líneas de crédito de ejemplo para los proveedores.
     */
    public function run(): void
    {
        $creditos = [
            ['monto' => 50000.00, 'vigencia' => '2027-12-31'],
            ['monto' => 150000.00, 'vigencia' => '2027-12-31'],
            ['monto' => 500000.00, 'vigencia' => '2027-12-31'],
        ];

        foreach ($creditos as $credito) {
            InfCredito::firstOrCreate($credito);
        }
    }
}
