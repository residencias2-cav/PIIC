<?php

namespace Database\Seeders;

use App\Models\Catalogos\TipoOficio;
use Illuminate\Database\Seeder;

class TipoOficioSeeder extends Seeder
{
    /**
     * Tipos de oficio. El orden se conserva para mantener los mismos ids.
     */
    public function run(): void
    {
        // Nombres anteriores de los contratos (bases ya sembradas).
        TipoOficio::where('nombre', 'Oficios producto')
            ->update(['nombre' => TipoOficio::COMPRAVENTA]);
        TipoOficio::where('nombre', 'Oficios RepSe')
            ->update(['nombre' => TipoOficio::REPSE]);

        $tipos = [
            TipoOficio::COMPRAVENTA,
            TipoOficio::REPSE,
            TipoOficio::RUTAS,
            TipoOficio::COMISIONES,
            TipoOficio::GENERAL,
        ];

        foreach ($tipos as $nombre) {
            TipoOficio::firstOrCreate(['nombre' => $nombre]);
        }
    }
}
