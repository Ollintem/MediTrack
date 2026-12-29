<?php

namespace Database\Seeders\Clinica;

use App\Models\Consulta;
use App\Models\Receta;
use Database\Seeders\Concerns\DatosDePrueba;
use Database\Seeders\Pacientes\PacienteSeeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RecetaSeeder extends Seeder
{
    use DatosDePrueba, WithoutModelEvents;

    /** Recetas de las consultas de prueba que llevan tratamiento. Requiere: ConsultaSeeder. */
    public function run(): void
    {
        if (Receta::exists()) {
            $this->omitir('ya hay recetas registradas.');
            return;
        }

        DB::transaction(function () {
            $consultas = Consulta::with('cita')->where('estado', 'Finalizada')->whereNotNull('cita_id')
                ->whereIn('paciente_id', array_values(PacienteSeeder::idsDePrueba()))->orderBy('fecha')->get();

            foreach ($consultas as $consulta) {
                $caso = CitaSeeder::casoDe($consulta->cita);

                // Solo consultas creadas por ConsultaSeeder (mismo diagnóstico del caso)
                if (!$caso || !$caso['receta'] || $consulta->notas_generales !== $caso['diagnostico']) {
                    continue;
                }

                $receta = new Receta([
                    'paciente_id'            => $consulta->paciente_id,
                    'personal_id'            => $consulta->personal_id,
                    'fecha_emision'          => $consulta->fecha->toDateString(),
                    'diagnostico'            => mb_strtoupper($caso['diagnostico'], 'UTF-8'),
                    'indicaciones_generales' => $caso['indicaciones'],
                ]);
                $receta->forceFill([
                    'consulta_id' => $consulta->id,
                    'created_at'  => $consulta->fecha,
                    'updated_at'  => $consulta->fecha,
                ])->save();

                foreach ($caso['receta'] as [$medicamento, $dosis, $frecuencia, $duracion]) {
                    $receta->detalles()->create(compact('medicamento', 'dosis', 'frecuencia', 'duracion'));
                }
            }
        });
    }
}
