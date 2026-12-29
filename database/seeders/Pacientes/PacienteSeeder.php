<?php

namespace Database\Seeders\Pacientes;

use App\Models\Clinica;
use App\Models\Paciente;
use Database\Seeders\Concerns\DatosDePrueba;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class PacienteSeeder extends Seeder
{
    use DatosDePrueba, WithoutModelEvents;

    /** CURP del paciente de prueba original (PAC-001). */
    public const CURP_ORIGINAL = 'COMM950412HDFRRN01';

    /**
     * Datos ficticios (las CURP llevan "TST" para distinguirlas).
     * [código, nombre, apellido paterno, materno, CURP, nacimiento, género, sangre, estado civil, alergias, condiciones, medicamentos [nombre, dosis]]
     */
    public const PACIENTES = [
        ['PAC-00002', 'JORGE', 'LÓPEZ', 'GARCÍA', 'LOGJ780312HDFTST02', '1978-03-12', 'Masculino', 'O+', 'CASADO(A)', [], ['HIPERTENSIÓN ARTERIAL'], [['LOSARTÁN 50MG', '1 CADA 24 HORAS']]],
        ['PAC-00003', 'ANA LUCÍA', 'RAMOS', 'FLORES', 'RAFA900725MDFTST03', '1990-07-25', 'Femenino', 'A+', 'SOLTERO(A)', ['PENICILINA'], [], []],
        ['PAC-00004', 'CARLOS', 'VEGA', 'SOTO', 'VESC651103HDFTST04', '1965-11-03', 'Masculino', 'B+', 'CASADO(A)', [], ['DIABETES TIPO 2', 'HIPERTENSIÓN ARTERIAL'], [['METFORMINA 850MG', '1 CADA 12 HORAS'], ['LOSARTÁN 50MG', '1 CADA 24 HORAS']]],
        ['PAC-00005', 'MATEO', 'DÍAZ', 'NAVARRO', 'DINM190517HDFTST05', '2019-05-17', 'Masculino', 'O+', 'SOLTERO(A)', [], [], []],
        ['PAC-00006', 'VALENTINA', 'ORTIZ', 'REYES', 'OIRV170909MDFTST06', '2017-09-09', 'Femenino', 'A-', 'SOLTERO(A)', ['IBUPROFENO'], ['ASMA INFANTIL'], [['SALBUTAMOL AEROSOL', '2 DISPAROS EN CRISIS']]],
        ['PAC-00007', 'GUADALUPE', 'TORRES', 'AGUILAR', 'TOAG581212MDFTST07', '1958-12-12', 'Femenino', 'O-', 'VIUDO(A)', ['SULFAS'], ['HIPERTENSIÓN ARTERIAL'], [['LOSARTÁN 50MG', '1 CADA 12 HORAS']]],
        ['PAC-00008', 'LUIS FERNANDO', 'CASTILLO', 'MORA', 'CAML950228HDFTST08', '1995-02-28', 'Masculino', 'AB+', 'SOLTERO(A)', [], [], []],
        ['PAC-00009', 'FERNANDA', 'GUZMÁN', 'PEÑA', 'GUPF880819MDFTST09', '1988-08-19', 'Femenino', 'O+', 'UNIÓN LIBRE', [], ['MIGRAÑA'], []],
        ['PAC-00010', 'ROBERTO', 'SÁNCHEZ', 'IBARRA', 'SAIR720406HDFTST10', '1972-04-06', 'Masculino', 'A+', 'DIVORCIADO(A)', [], ['GASTRITIS CRÓNICA'], [['OMEPRAZOL 20MG', '1 CADA 24 HORAS']]],
        ['PAC-00011', 'CAMILA', 'ROJAS', 'MEDINA', 'ROMC210122MDFTST11', '2021-01-22', 'Femenino', 'B-', 'SOLTERO(A)', [], [], []],
        ['PAC-00012', 'MIGUEL ÁNGEL', 'HERRERA', 'CAMPOS', 'HECM831030HDFTST12', '1983-10-30', 'Masculino', 'O+', 'CASADO(A)', ['ASPIRINA'], [], []],
        ['PAC-00013', 'ELENA', 'NÚÑEZ', 'SALAZAR', 'NUSE690615MDFTST13', '1969-06-15', 'Femenino', 'A+', 'CASADO(A)', [], ['HIPERCOLESTEROLEMIA'], [['ATORVASTATINA 20MG', '1 POR LA NOCHE']]],
        ['PAC-00014', 'DIEGO', 'PAREDES', 'LUNA', 'PALD150303HDFTST14', '2015-03-03', 'Masculino', 'O+', 'SOLTERO(A)', ['POLVO Y ÁCAROS'], ['RINITIS ALÉRGICA'], [['LORATADINA JARABE', '5 ML CADA 24 HORAS']]],
        ['PAC-00015', 'PATRICIA', 'MÉNDEZ', 'CORTINA', 'MECP800111MDFTST15', '1980-01-11', 'Femenino', 'B+', 'CASADO(A)', [], [], []],
        ['PAC-00016', 'RAÚL', 'ESPINOZA', 'TREJO', 'EITR550927HDFTST16', '1955-09-27', 'Masculino', 'AB-', 'VIUDO(A)', [], ['INSUFICIENCIA CARDIACA'], [['LOSARTÁN 50MG', '1 CADA 24 HORAS']]],
        ['PAC-00017', 'KAREN', 'SILVA', 'BELTRÁN', 'SIBK001201MDFTST17', '2000-12-01', 'Femenino', 'O+', 'SOLTERO(A)', [], [], []],
        ['PAC-00018', 'ÓSCAR', 'MALDONADO', 'QUIROZ', 'MAQO920505HDFTST18', '1992-05-05', 'Masculino', 'A-', 'UNIÓN LIBRE', ['MARISCOS'], [], []],
        ['PAC-00019', 'BEATRIZ', 'FUENTES', 'ARIAS', 'FUAB760707MDFTST19', '1976-07-07', 'Femenino', 'O+', 'DIVORCIADO(A)', [], ['HIPOTIROIDISMO'], []],
        ['PAC-00020', 'HUGO', 'CERVANTES', 'LARA', 'CELH871118HDFTST20', '1987-11-18', 'Masculino', 'B+', 'CASADO(A)', [], [], []],
    ];

    /** ¿Hay pacientes que no son los de prueba? Entonces no se mezclan. */
    public static function hayPacientesPropios(): bool
    {
        $deprueba = [self::CURP_ORIGINAL, ...array_column(self::PACIENTES, 4)];

        return Paciente::where(fn ($q) => $q->whereNull('rut')->orWhereNotIn('rut', $deprueba))->exists();
    }

    /** Código => id de los pacientes de prueba (reconocidos por su CURP). */
    public static function idsDePrueba(): array
    {
        $codigos = [self::CURP_ORIGINAL => 'PAC-001'] + array_column(self::PACIENTES, 0, 4);

        return Paciente::whereIn('rut', array_keys($codigos))->get()
            ->mapWithKeys(fn ($p) => [$codigos[$p->rut] => $p->id])->all();
    }

    /** Requiere: ClinicaSeeder. */
    public function run(): void
    {
        $clinica = Clinica::findOrFail(1);
        $propios = self::hayPacientesPropios();

        Paciente::firstOrCreate(
            ['codigo' => 'PAC-001'],
            [
                'clinica_id'              => $clinica->id,
                'codigo'                  => 'PAC-001',
                'primer_nombre'           => 'MARIA',
                'apellido_paterno'        => 'CORTES',
                'apellido_materno'        => 'MORENO',
                'rut'                     => self::CURP_ORIGINAL,
                'fecha_nacimiento'        => '1995-04-12',
                'genero'                  => 'Femenino',
                'estado_civil'            => 'Soltero/a',
                'nacionalidad'            => 'Mexicana',
                'grupo_sanguineo'         => 'O+',
                'telefono'                => '5559876543',
                'celular'                 => '5512345678',
                'email'                   => 'maria.cortes@email.com',
                'direccion'               => 'AV. SIEMPRE VIVA 123',
                'contacto_emerg_nombre'   => 'JUAN CORTÉS',
                'contacto_emerg_relacion' => 'Padre',
                'contacto_emerg_telefono' => '5551112233',
                'acepta_aviso_privacidad' => true,
                'estado'                  => 'Activo',
            ]
        );

        if ($propios) {
            $this->omitir('ya hay pacientes registrados; no se agregan más pacientes de prueba.');
            return;
        }

        foreach (self::PACIENTES as $i => [$codigo, $nombre, $paterno, $materno, $curp, $nacimiento, $genero, $sangre, $civil, $alergias, $condiciones, $medicamentos]) {
            $esMenor = Carbon::parse($nacimiento)->age < 18;

            $paciente = Paciente::firstOrCreate(
                ['codigo' => $codigo],
                [
                    'clinica_id'              => $clinica->id,
                    'primer_nombre'           => $nombre,
                    'apellido_paterno'        => $paterno,
                    'apellido_materno'        => $materno,
                    'rut'                     => $curp,
                    'fecha_nacimiento'        => $nacimiento,
                    'genero'                  => $genero,
                    'estado_civil'            => $civil,
                    'nacionalidad'            => 'MEXICANA',
                    'grupo_sanguineo'         => $sangre,
                    'telefono'                => sprintf('55000002%02d', $i + 2),
                    'celular'                 => sprintf('55000003%02d', $i + 2),
                    'email'                   => sprintf('paciente%02d@example.com', $i + 2),
                    'direccion'               => 'CALLE DE PRUEBA ' . ($i + 2) . ', CIUDAD CENTRAL',
                    'contacto_emerg_nombre'   => 'CONTACTO ' . $paterno,
                    'contacto_emerg_relacion' => $esMenor ? 'MADRE' : 'FAMILIAR',
                    'contacto_emerg_telefono' => sprintf('55000004%02d', $i + 2),
                    'acepta_aviso_privacidad' => true,
                    'estado'                  => 'Activo',
                    // Altas repartidas en los últimos meses
                    'created_at'              => now()->subDays(100 - $i * 3),
                ]
            );

            if (!$paciente->wasRecentlyCreated) {
                continue;
            }

            foreach ($alergias as $alergia) {
                $paciente->alergias()->create(['descripcion' => $alergia]);
            }
            foreach ($condiciones as $condicion) {
                $paciente->condiciones()->create(['descripcion' => $condicion]);
            }
            foreach ($medicamentos as [$medicamento, $dosis]) {
                $paciente->medicamentos()->create(['nombre' => $medicamento, 'dosis' => $dosis]);
            }
        }
    }
}
