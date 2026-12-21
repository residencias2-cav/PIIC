<?php

namespace Database\Seeders;

use App\Models\Catalogos\Contrato;
use Illuminate\Database\Seeder;

class ContratoSeeder extends Seeder
{
    /**
     * Contratos disponibles en los formularios de oficios.
     */
    public function run(): void
    {
        $contratos = [
            'Contrato de suministro',
            'Contrato de servicios',
            'Contrato de arrendamiento',
            'Contrato de obra',
        ];

        foreach ($contratos as $nombre) {
            Contrato::firstOrCreate(['nombre' => $nombre]);
        }
    }
}
