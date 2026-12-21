<?php

namespace Database\Seeders;

use App\Models\Catalogos\InfContrato;
use App\Models\Catalogos\InfCredito;
use App\Models\Proveedores\Proveedor;
use Illuminate\Database\Seeder;

class ProveedorSeeder extends Seeder
{
    /**
     * Proveedores de ejemplo (datos ficticios) para poder capturar pedidos.
     * Requiere InfCreditoSeeder e InfContratoSeeder.
     */
    public function run(): void
    {
        $creditos = InfCredito::orderBy('id')->get();
        $contratos = InfContrato::orderBy('id')->get();

        $proveedores = [
            [
                'nombre' => 'Ferretería Industrial del Centro',
                'razon_social' => 'Ferretería Industrial del Centro S.A. de C.V.',
                'curp' => 'FICE800101HZSRRN01',
                'rfc' => 'FIC800101AB1',
                'area' => 'Ferretería',
                'desc_bs' => 'Herramienta, tornillería y refacciones industriales',
            ],
            [
                'nombre' => 'Suministros Eléctricos de Zacatecas',
                'razon_social' => 'Suministros Eléctricos de Zacatecas S.A. de C.V.',
                'curp' => 'SEZA850215HZSLNR02',
                'rfc' => 'SEZ850215CD2',
                'area' => 'Material eléctrico',
                'desc_bs' => 'Cable, tableros y material eléctrico en general',
            ],
            [
                'nombre' => 'Papelería y Consumibles del Norte',
                'razon_social' => 'Papelería y Consumibles del Norte S.A. de C.V.',
                'curp' => 'PCNO900320MZSRRL03',
                'rfc' => 'PCN900320EF3',
                'area' => 'Papelería',
                'desc_bs' => 'Papelería, consumibles de oficina y cómputo',
            ],
            [
                'nombre' => 'Transportes y Fletes Rápidos',
                'razon_social' => 'Transportes y Fletes Rápidos S.A. de C.V.',
                'curp' => 'TFRA781105HZSMRN04',
                'rfc' => 'TFR781105GH4',
                'area' => 'Transporte',
                'desc_bs' => 'Fletes y transporte especial de carga',
            ],
        ];

        foreach ($proveedores as $indice => $datos) {
            Proveedor::updateOrCreate(
                ['rfc' => $datos['rfc']],
                $datos + [
                    'vigencia_sat' => '2027-12-31',
                    'inf_credito_id' => $creditos[$indice % $creditos->count()]->id,
                    'inf_contrato_id' => $contratos[$indice % $contratos->count()]->id,
                    'inf_impuestos' => 'Contribuyente al corriente de sus obligaciones fiscales.',
                    'registrado' => true,
                ]
            );
        }
    }
}
