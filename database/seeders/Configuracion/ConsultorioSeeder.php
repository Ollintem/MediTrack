<?php

namespace Database\Seeders\Configuracion;

use App\Models\Clinica;
use App\Models\Consultorio;
use Database\Seeders\Concerns\DatosDePrueba;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ConsultorioSeeder extends Seeder
{
    use DatosDePrueba, WithoutModelEvents;

    /** [nombre, piso, estado] */
    public const CONSULTORIOS = [
        ['Consultorio 101', '1', 'Disponible'],
        ['Consultorio 102', '1', 'Disponible'],
        ['Urgencias', '1', 'Disponible'],
        ['Consultorio 201', '2', 'Disponible'],
        ['Consultorio 202', '2', 'Disponible'],
        ['Consultorio 203', '2', 'Mantenimiento'],
    ];

    /** Requiere: ClinicaSeeder. */
    public function run(): void
    {
        if (Consultorio::exists()) {
            $this->omitir('ya hay consultorios registrados.');
            return;
        }

        $clinica = Clinica::findOrFail(1);

        foreach (self::CONSULTORIOS as [$nombre, $piso, $estado]) {
            Consultorio::create(['clinica_id' => $clinica->id, 'nombre' => $nombre, 'piso' => $piso, 'estado' => $estado]);
        }
    }
}
