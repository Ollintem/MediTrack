<?php

namespace Database\Seeders\Inventario;

use App\Models\Proveedor;
use Database\Seeders\Concerns\DatosDePrueba;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ProveedorSeeder extends Seeder
{
    use DatosDePrueba, WithoutModelEvents;

    /** [razón social, nombre comercial, categoría, contacto, días de crédito, estado]. Empresas ficticias. */
    public const PROVEEDORES = [
        ['DISTRIBUIDORA FARMACÉUTICA DEMO SA DE CV', 'FARMADEMO', 'Medicamentos', 'MARTÍN SOLÍS', 30, 'activo'],
        ['INSUMOS HOSPITALARIOS EJEMPLO SA DE CV', 'INSUMOS EJEMPLO', 'Insumos Médicos', 'CLAUDIA RENTERÍA', 15, 'activo'],
        ['EQUIPOS MÉDICOS DE PRUEBA SA DE CV', 'EQUIPRUEBA', 'Equipamiento', 'ANDREA VILLALOBOS', 45, 'activo'],
        ['REACTIVOS Y LABORATORIO DEMO SC', 'LABDEMO', 'Laboratorio', 'JULIO BARRERA', 0, 'activo'],
        ['MANTENIMIENTO CLÍNICO EJEMPLO SC', 'MANTECLÍNICO', 'Servicios', 'ERNESTO PADILLA', 0, 'inactivo'],
    ];

    public function run(): void
    {
        if (Proveedor::exists()) {
            $this->omitir('ya hay proveedores registrados.');
            return;
        }

        foreach (self::PROVEEDORES as $i => [$razon, $comercial, $categoria, $contacto, $credito, $estado]) {
            $n = $i + 1;

            Proveedor::create([
                'razon_social'     => $razon,
                'nombre_comercial' => $comercial,
                'rut_rfc'          => sprintf('TST01010100%d', $n),
                'categoria'        => $categoria,
                'contacto_nombre'  => $contacto,
                'telefono'         => sprintf('55000005%02d', $n),
                'email'            => "proveedor{$n}@example.com",
                'direccion'        => "PARQUE INDUSTRIAL DE PRUEBA, BODEGA {$n}",
                'dias_credito'     => $credito,
                'estado'           => $estado,
                'notas'            => 'PROVEEDOR FICTICIO PARA PRUEBAS',
            ]);
        }
    }
}
