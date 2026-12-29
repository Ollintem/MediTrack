<?php

namespace Database\Seeders\Configuracion;

use App\Models\Clinica;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ClinicaSeeder extends Seeder
{
    use WithoutModelEvents;

    /** Clínica por defecto. */
    public function run(): void
    {
        Clinica::firstOrCreate(
            ['id' => 1],
            [
                'nombre'      => 'Clínica Principal MediTrack',
                'rut_empresa' => 'CLI-76543210-K',
                'direccion'   => 'Av. Principal #123, Ciudad Central',
                'telefono'    => '5550001122',
            ]
        );
    }
}
