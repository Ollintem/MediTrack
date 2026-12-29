<?php

namespace Database\Seeders\Clinica;

use App\Models\Cita;
use App\Models\Clinica;
use App\Models\Consultorio;
use App\Models\Paciente;
use App\Models\Personal;
use Database\Seeders\Concerns\DatosDePrueba;
use Database\Seeders\Pacientes\PacienteSeeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class CitaSeeder extends Seeder
{
    use DatosDePrueba, WithoutModelEvents;

    /** Clave => [nombre del médico, consultorio, horas en que atendió las citas pasadas] */
    private const MEDICOS = [
        'general'  => ['Alejandro Morales', 'Consultorio 101', ['09:00', '10:00', '11:00']],
        'pediatra' => ['LAURA HERNÁNDEZ RUIZ', 'Consultorio 201', ['16:00', '17:00', '18:00']],
        'cardio'   => ['RICARDO SALINAS VEGA', 'Consultorio 202', ['10:30', '12:00', '16:30']],
    ];

    /**
     * Casos ficticios que comparten CitaSeeder, ConsultaSeeder y RecetaSeeder (se reconocen por el motivo).
     * pacientes: [código, peso kg, talla cm] · signos: [sistólica, diastólica, f. cardiaca, f. respiratoria, temperatura, SpO2]
     * receta: [medicamento, dosis, frecuencia, duración]
     */
    public const CASOS = [
        [
            'medico' => 'general', 'motivo' => 'Dolor de garganta y fiebre',
            'pacientes' => [['PAC-00008', 74, 175], ['PAC-00017', 58, 162]],
            'signos' => [118, 76, 88, 18, 38.1, 97],
            'exploracion' => 'Faringe hiperémica con exudado. Ganglios cervicales dolorosos.',
            'diagnostico' => 'Faringoamigdalitis aguda.',
            'receta' => [['AMOXICILINA 500MG', '1 CÁPSULA', 'CADA 8 HORAS', '7 DÍAS'], ['PARACETAMOL 500MG', '1 TABLETA', 'CADA 8 HORAS', '3 DÍAS']],
            'indicaciones' => 'TOMAR LÍQUIDOS Y REPOSO. REGRESAR SI LA FIEBRE CONTINÚA DESPUÉS DE 3 DÍAS.',
        ],
        [
            'medico' => 'general', 'motivo' => 'Dolor de cabeza recurrente',
            'pacientes' => [['PAC-00009', 66, 164], ['PAC-00018', 81, 178]],
            'signos' => [122, 80, 74, 16, 36.5, 98],
            'exploracion' => 'Exploración neurológica sin alteraciones.',
            'diagnostico' => 'Cefalea primaria en estudio.',
            'receta' => [['NAPROXENO 250MG', '1 TABLETA', 'CADA 12 HORAS', '3 DÍAS']],
            'indicaciones' => 'TOMAR CON ALIMENTOS. LLEVAR REGISTRO DE LOS EPISODIOS.',
        ],
        [
            'medico' => 'general', 'motivo' => 'Ardor de estómago',
            'pacientes' => [['PAC-00010', 84, 172], ['PAC-00015', 69, 160]],
            'signos' => [124, 79, 76, 16, 36.4, 98],
            'exploracion' => 'Dolor leve a la palpación en epigastrio, sin datos de irritación.',
            'diagnostico' => 'Gastritis.',
            'receta' => [['OMEPRAZOL 20MG', '1 CÁPSULA', 'CADA 24 HORAS', '14 DÍAS']],
            'indicaciones' => 'TOMAR EN AYUNAS. EVITAR IRRITANTES, CAFÉ Y ALCOHOL.',
        ],
        [
            'medico' => 'general', 'motivo' => 'Diarrea y malestar general', 'tipo' => 'Urgencia',
            'pacientes' => [['PAC-00020', 79, 174], ['PAC-00012', 88, 176]],
            'signos' => [110, 70, 92, 18, 37.6, 97],
            'exploracion' => 'Mucosas ligeramente secas. Abdomen blando, peristalsis aumentada.',
            'diagnostico' => 'Gastroenteritis aguda sin deshidratación grave.',
            'receta' => [['ELECTROLITOS ORALES', '1 SOBRE EN 1 LITRO DE AGUA', 'A LIBRE DEMANDA', '3 DÍAS']],
            'indicaciones' => 'DIETA BLANDA. ACUDIR A URGENCIAS SI HAY SANGRE EN LAS EVACUACIONES.',
        ],
        [
            'medico' => 'general', 'motivo' => 'Dolor en la espalda baja',
            'pacientes' => [['PAC-00019', 71, 161], ['PAC-001', 63, 165]],
            'signos' => [119, 77, 72, 15, 36.5, 99],
            'exploracion' => 'Contractura lumbar, sin datos neurológicos de alarma.',
            'diagnostico' => 'Lumbalgia mecánica.',
            'receta' => [['PARACETAMOL 500MG', '1 TABLETA', 'CADA 8 HORAS', '5 DÍAS']],
            'indicaciones' => 'EVITAR CARGAR OBJETOS PESADOS. APLICAR CALOR LOCAL.',
        ],
        [
            'medico' => 'pediatra', 'motivo' => 'Tos y escurrimiento nasal',
            'pacientes' => [['PAC-00005', 22, 118], ['PAC-00011', 18, 108]],
            'signos' => [98, 62, 98, 22, 37.4, 97],
            'exploracion' => 'Rinorrea hialina. Campos pulmonares bien ventilados.',
            'diagnostico' => 'Infección viral de vías respiratorias altas.',
            'receta' => [['PARACETAMOL JARABE INFANTIL', 'SEGÚN PESO, INDICADA EN CONSULTA', 'SOLO EN CASO DE FIEBRE', '3 DÍAS']],
            'indicaciones' => 'ABUNDANTES LÍQUIDOS. ACUDIR A URGENCIAS SI RESPIRA CON DIFICULTAD.',
        ],
        [
            'medico' => 'pediatra', 'motivo' => 'Estornudos y comezón en la nariz',
            'pacientes' => [['PAC-00014', 38, 145], ['PAC-00006', 29, 132]],
            'signos' => [102, 65, 86, 19, 36.5, 98],
            'exploracion' => 'Mucosa nasal pálida, sin fiebre ni sibilancias.',
            'diagnostico' => 'Rinitis alérgica.',
            'receta' => [['LORATADINA JARABE INFANTIL', 'SEGÚN PESO, INDICADA EN CONSULTA', 'CADA 24 HORAS', '10 DÍAS']],
            'indicaciones' => 'EVITAR POLVO Y PELUCHES EN LA HABITACIÓN.',
        ],
        [
            'medico' => 'pediatra', 'motivo' => 'Revisión de niño sano',
            'pacientes' => [['PAC-00011', 18, 108], ['PAC-00005', 22, 118]],
            'signos' => [96, 60, 92, 20, 36.5, 98],
            'exploracion' => 'Crecimiento y desarrollo adecuados para la edad.',
            'diagnostico' => 'Niño sano. Continuar con esquema de vacunación.',
            'receta' => [], 'indicaciones' => null,
        ],
        [
            'medico' => 'cardio', 'motivo' => 'Control de presión arterial',
            'pacientes' => [['PAC-00002', 86, 171], ['PAC-00007', 70, 155]],
            'signos' => [138, 88, 78, 16, 36.4, 97],
            'exploracion' => 'Ruidos cardiacos rítmicos, sin soplos. Sin edema.',
            'diagnostico' => 'Hipertensión arterial en control.',
            'receta' => [['LOSARTÁN 50MG', '1 TABLETA', 'CADA 24 HORAS', '30 DÍAS']],
            'indicaciones' => 'DIETA BAJA EN SAL. REGISTRAR LA PRESIÓN CADA MAÑANA.',
        ],
        [
            'medico' => 'cardio', 'motivo' => 'Revisión de colesterol',
            'pacientes' => [['PAC-00013', 73, 159], ['PAC-00004', 91, 170]],
            'signos' => [129, 82, 75, 16, 36.5, 97],
            'exploracion' => 'Exploración cardiovascular sin alteraciones.',
            'diagnostico' => 'Hipercolesterolemia.',
            'receta' => [['ATORVASTATINA 20MG', '1 TABLETA', 'CADA 24 HORAS, POR LA NOCHE', '30 DÍAS']],
            'indicaciones' => 'REPETIR PERFIL DE LÍPIDOS EN 3 MESES. CAMINAR 30 MINUTOS AL DÍA.',
        ],
        [
            'medico' => 'cardio', 'motivo' => 'Palpitaciones ocasionales',
            'pacientes' => [['PAC-00003', 60, 163], ['PAC-00012', 88, 176]],
            'signos' => [120, 78, 90, 17, 36.6, 98],
            'exploracion' => 'Ritmo regular durante la exploración, sin soplos.',
            'diagnostico' => 'Palpitaciones en estudio. Se solicita electrocardiograma.',
            'receta' => [], 'indicaciones' => null,
        ],
        [
            'medico' => 'cardio', 'motivo' => 'Valoración cardiológica',
            'pacientes' => [['PAC-00016', 77, 167], ['PAC-00010', 84, 172]],
            'signos' => [132, 84, 80, 18, 36.4, 95],
            'exploracion' => 'Sin edema ni ingurgitación yugular.',
            'diagnostico' => 'Sin cambios respecto a la valoración previa. Continuar tratamiento actual.',
            'receta' => [], 'indicaciones' => null,
        ],
    ];

    /** Agenda de hoy: [caso, paciente, hora]. El estado depende de la hora en que se corre el seeder. */
    private const HOY = [[0, 1, '09:00'], [2, 0, '10:00'], [4, 1, '11:30'], [8, 0, '13:00'], [5, 0, '16:00'], [6, 1, '17:30']];

    /** Próximos días hábiles: [caso, paciente, hora, estado] */
    private const PROXIMAS = [
        [1, 0, '09:00', 'Confirmada'], [9, 0, '10:30', 'Confirmada'], [7, 0, '16:00', 'Confirmada'], [3, 0, '11:00', 'Pendiente'],
        [10, 0, '12:00', 'Pendiente'], [6, 0, '17:00', 'Pendiente'], [8, 1, '16:30', 'Cancelada'], [4, 0, '10:00', 'Pendiente'],
        [11, 0, '12:00', 'Pendiente'], [5, 1, '18:00', 'Pendiente'],
    ];

    /** Citas pasadas que no se atendieron: [caso, paciente, días hábiles atrás, hora] */
    private const CANCELADAS = [[1, 1, 20, '12:30'], [2, 1, 11, '12:30'], [0, 0, 4, '12:30']];

    private array $pacientes = [];
    private array $medicos = [];

    /** Requiere: ConsultorioSeeder, PersonalSeeder y PacienteSeeder. */
    public function run(): void
    {
        if (Cita::exists()) {
            $this->omitir('ya hay citas registradas.');
            return;
        }

        if (!$this->cargarReferencias()) {
            $this->omitir('las citas de prueba necesitan los pacientes, médicos y consultorios de prueba.');
            return;
        }

        DB::transaction(function () {
            // Cada caso se atendió dos veces (un paciente por vuelta), una cita por día hábil
            $total = count(self::CASOS) * 2;
            foreach (range(0, $total - 1) as $n) {
                $caso = $n % count(self::CASOS);
                $horas = self::MEDICOS[self::CASOS[$caso]['medico']][2];
                $this->agendar($caso, intdiv($n, count(self::CASOS)), $this->diaHabil($n - $total), $horas[$n % 3], 'Finalizada', 'Primera Vez');
            }

            foreach (self::CANCELADAS as [$caso, $paciente, $dias, $hora]) {
                $this->agendar($caso, $paciente, $this->diaHabil(-$dias), $hora, 'Cancelada', 'Primera Vez');
            }

            foreach (self::HOY as $i => [$caso, $paciente, $hora]) {
                $inicio = today()->setTimeFromTimeString($hora);
                $estado = match (true) {
                    $inicio->copy()->addMinutes(30)->lte(now()) => 'Finalizada',
                    $inicio->lte(now())                         => 'En curso',
                    default                                     => $i % 2 ? 'Pendiente' : 'Confirmada',
                };
                $cita = $this->agendar($caso, $paciente, today(), $hora, $estado, 'Seguimiento');

                if ($estado === 'En curso') {
                    Consultorio::whereKey($cita->consultorio_id)->update(['estado' => 'Ocupado']);
                }
            }

            foreach (self::PROXIMAS as $i => [$caso, $paciente, $hora, $estado]) {
                $this->agendar($caso, $paciente, $this->diaHabil($i + 1), $hora, $estado, 'Seguimiento');
            }
        });
    }

    private function agendar(int $caso, int $paciente, Carbon $dia, string $hora, string $estado, string $tipo): Cita
    {
        $datos = self::CASOS[$caso];
        [$medicoId, $consultorioId] = $this->medicos[$datos['medico']];
        $registro = $dia->copy()->subDays(3)->setTime(12, 0)->min(now());

        return Cita::create([
            'paciente_id'    => $this->pacientes[$datos['pacientes'][$paciente][0]],
            'personal_id'    => $medicoId,
            'consultorio_id' => $consultorioId,
            'clinica_id'     => 1,
            'fecha'          => $dia->toDateString(),
            'hora'           => $hora . ':00',
            'duracion_min'   => 30,
            'motivo'         => $datos['motivo'],
            'tipo_consulta'  => $tipo === 'Primera Vez' ? ($datos['tipo'] ?? $tipo) : $tipo,
            'estado'         => $estado,
            'created_at'     => $registro,
            'updated_at'     => $registro,
        ]);
    }

    /** Carga los ids de los registros de prueba. Devuelve false si falta alguno. */
    private function cargarReferencias(): bool
    {
        // Solo pacientes de prueba (por CURP): nunca se agregan consultas ficticias a un paciente real
        $this->pacientes = PacienteSeeder::idsDePrueba();
        $codigos = collect(self::CASOS)->pluck('pacientes')->flatten(1)->pluck(0)->unique();

        foreach (self::MEDICOS as $clave => [$nombre, $consultorio]) {
            $ids = [Personal::where('nombre_completo', $nombre)->value('id'), Consultorio::where('nombre', $consultorio)->value('id')];
            if (in_array(null, $ids, true)) {
                return false;
            }
            $this->medicos[$clave] = $ids;
        }

        return Clinica::whereKey(1)->exists() && $codigos->every(fn ($c) => isset($this->pacientes[$c]));
    }

    /** Caso al que corresponde una cita de prueba. */
    public static function casoDe(Cita $cita): ?array
    {
        return collect(self::CASOS)->firstWhere('motivo', $cita->motivo);
    }
}
