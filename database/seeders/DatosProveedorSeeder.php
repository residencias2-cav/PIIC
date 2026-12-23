<?php

namespace Database\Seeders;

use App\Models\Catalogos\Empresa;
use App\Models\Proveedores\DatosProveedor;
use App\Models\Proveedores\Proveedor;
use Illuminate\Database\Seeder;

class DatosProveedorSeeder extends Seeder
{
    /**
     * Domicilio y contacto de los proveedores de ejemplo (datos ficticios).
     * Los usa el PDF de los contratos. Requiere ProveedorSeeder y EmpresaSeeder.
     */
    public function run(): void
    {
        $empresa = Empresa::orderBy('id')->first();

        if ($empresa === null) {
            return;
        }

        $datos = [
            'FIC800101AB1' => [
                'direccion' => 'Av. Industrial 120, Col. Centro, Fresnillo, Zacatecas, C.P. 99000',
                'telefono' => '4930000001',
                'correo' => 'ventas@ferreteria-ejemplo.mx',
            ],
            'SEZ850215CD2' => [
                'direccion' => 'Calle Hidalgo 45, Col. Centro, Zacatecas, Zacatecas, C.P. 98000',
                'telefono' => '4920000002',
                'correo' => 'contacto@electricos-ejemplo.mx',
            ],
            'PCN900320EF3' => [
                'direccion' => 'Blvd. López Mateos 300, Guadalupe, Zacatecas, C.P. 98600',
                'telefono' => '4920000003',
                'correo' => 'pedidos@papeleria-ejemplo.mx',
            ],
            'TFR781105GH4' => [
                'direccion' => 'Carretera Panamericana km 5, Sombrerete, Zacatecas, C.P. 99100',
                'telefono' => '4330000004',
                'correo' => 'logistica@fletes-ejemplo.mx',
            ],
        ];

        $indice = 1;

        foreach ($datos as $rfc => $contacto) {
            $proveedor = Proveedor::where('rfc', $rfc)->first();

            if ($proveedor === null) {
                continue;
            }

            DatosProveedor::updateOrCreate(
                ['proveedor_id' => $proveedor->id],
                $contacto + [
                    'folio' => sprintf('DP-%03d', $indice++),
                    'fecha' => now()->toDateString(),
                    'observaciones' => 'Registro de ejemplo.',
                    'tiempo_entrega' => '5 días hábiles',
                    'metodo_entrega' => 'Entrega en obra',
                    'empresa_id' => $empresa->id,
                    'tipo_contrato' => 'Contrato abierto',
                ]
            );
        }
    }
}
