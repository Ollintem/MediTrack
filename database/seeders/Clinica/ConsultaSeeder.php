<?php

namespace Database\Seeders\Clinica;

use App\Models\Cita;
use App\Models\Consulta;
use App\Models\SignosVitales;
use Database\Seeders\Concerns\DatosDePrueba;
use Database\Seeders\Pacientes\PacienteSeeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ConsultaSeeder extends Seeder
{
    use DatosDePrueba, WithoutModelEvents;

    /** Consulta y signos vitales de cada cita de prueba finalizada. Requiere: CitaSeeder. */
    public function run(): void
    {
        if (Consulta::exists()) {
            $this->omitir('ya hay consultas registradas.');
            return;
        }

        $codigos = array_flip(PacienteSeeder::idsDePrueba());

        DB::transaction(function () use ($codigos) {
            $citas = Cita::where('estado', 'Finalizada')->whereIn('paciente_id', array_keys($codigos))
                ->orderBy('fecha')->orderBy('hora')->get();

            foreach ($citas as $n => $cita) {
                $caso = CitaSeeder::casoDe($cita);
                if (!$caso) {
                    continue;
                }

                $momento = Carbon::parse(substr((string) $cita->fecha, 0, 10) . ' ' . $cita->hora)->addMinutes(20);

                $consulta = Consulta::create([
                    'cita_id'            => $cita->id,
                    'paciente_id'        => $cita->paciente_id,
                    'personal_id'        => $cita->personal_id,
                    'fecha'              => $momento,
                    'exploracion_fisica' => $caso['exploracion'],
                    'cabeza_cuello'      => '',
                    'torax'              => '',
                    'abdomen'            => '',
                    'extremidades'       => '',
                    'piel_faneras'       => '',
                    'neurologico'        => '',
                    'notas_generales'    => $caso['diagnostico'],
                    'estado'             => 'Finalizada',
                    'created_at'         => $momento,
                    'updated_at'         => $momento,
                ]);

                [, $peso, $talla] = collect($caso['pacientes'])->firstWhere(0, $codigos[$cita->paciente_id]);
                [$sistolica, $diastolica, $fc, $fr, $temperatura, $saturacion] = $caso['signos'];
                $variacion = $n % 5 - 2; // para que no todas las lecturas sean idénticas

                SignosVitales::create([
                    'consulta_id'             => $consulta->id,
                    'paciente_id'             => $cita->paciente_id,
                    'fecha_registro'          => $momento,
                    'pa_sistolica'            => $sistolica + $variacion,
                    'pa_diastolica'           => $diastolica + $variacion,
                    'frecuencia_cardiaca'     => $fc + $variacion,
                    'frecuencia_respiratoria' => $fr,
                    'temperatura'             => $temperatura,
                    'saturacion_oxigeno'      => $saturacion,
                    'peso_kg'                 => $peso,
                    'talla_cm'                => $talla,
                    'imc'                     => SignosVitales::calcularImc($peso, $talla),
                    'created_at'              => $momento,
                    'updated_at'              => $momento,
                ]);
            }
        });
    }
}
