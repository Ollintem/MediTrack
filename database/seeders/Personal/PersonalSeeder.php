<?php

namespace Database\Seeders\Personal;

use App\Models\Clinica;
use App\Models\Especialidad;
use App\Models\Personal;
use App\Models\User;
use Database\Seeders\Concerns\DatosDePrueba;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class PersonalSeeder extends Seeder
{
    use DatosDePrueba, WithoutModelEvents;

    public const DOCTOR = 'Alejandro Morales';

    /** Empleados además del doctor principal. Sin correo = sin acceso al sistema. */
    public const EMPLEADOS = [
        ['nombre' => 'LAURA HERNÁNDEZ RUIZ', 'email' => 'laura.hernandez@meditrack.com', 'rol' => 'Doctor', 'puesto' => 'Pediatría', 'cedula' => 'CED-000002', 'genero' => 'Femenino', 'nacimiento' => '1986-05-14', 'ingreso' => '2023-02-01', 'turno' => 'Tarde', 'salario' => 850, 'hora_extra' => 0],
        ['nombre' => 'RICARDO SALINAS VEGA', 'email' => 'ricardo.salinas@meditrack.com', 'rol' => 'Doctor', 'puesto' => 'Cardiología', 'cedula' => 'CED-000003', 'genero' => 'Masculino', 'nacimiento' => '1979-11-02', 'ingreso' => '2022-08-16', 'turno' => 'Completo', 'salario' => 950, 'hora_extra' => 0],
        ['nombre' => 'PATRICIA GÓMEZ LUNA', 'email' => 'administrador@meditrack.com', 'rol' => 'Administrador', 'puesto' => 'Administración', 'cedula' => null, 'genero' => 'Femenino', 'nacimiento' => '1984-03-21', 'ingreso' => '2022-01-10', 'turno' => 'Completo', 'salario' => 600, 'hora_extra' => 0],
        ['nombre' => 'SOFÍA RAMÍREZ TORRES', 'email' => 'enfermero@meditrack.com', 'rol' => 'Enfermero', 'puesto' => 'Enfermería', 'cedula' => 'CED-000004', 'genero' => 'Femenino', 'nacimiento' => '1995-09-08', 'ingreso' => '2024-03-01', 'turno' => 'Mañana', 'salario' => 420, 'hora_extra' => 80],
        ['nombre' => 'DANIELA CRUZ ORTEGA', 'email' => 'recepcion@meditrack.com', 'rol' => 'Recepcionista', 'puesto' => 'Recepcionista', 'cedula' => null, 'genero' => 'Femenino', 'nacimiento' => '1999-01-30', 'ingreso' => '2024-06-17', 'turno' => 'Completo', 'salario' => 350, 'hora_extra' => 65],
        ['nombre' => 'JAVIER MENDOZA RÍOS', 'email' => null, 'rol' => null, 'puesto' => 'Auxiliar de farmacia', 'cedula' => null, 'genero' => 'Masculino', 'nacimiento' => '1997-07-19', 'ingreso' => '2025-01-06', 'turno' => 'Mañana', 'salario' => 340, 'hora_extra' => 60],
        ['nombre' => 'ROSA ELENA CASTRO MEJÍA', 'email' => null, 'rol' => null, 'puesto' => 'Intendencia', 'cedula' => null, 'genero' => 'Femenino', 'nacimiento' => '1975-12-12', 'ingreso' => '2023-09-04', 'turno' => 'Tarde', 'salario' => 320, 'hora_extra' => 0],
    ];

    /** ¿Hay empleados que no son los de prueba? Entonces no se mezclan. */
    public static function hayPersonalPropio(): bool
    {
        return Personal::whereNotIn('nombre_completo', [self::DOCTOR, ...array_column(self::EMPLEADOS, 'nombre')])->exists();
    }

    /** Requiere: ClinicaSeeder y UsuarioPruebaSeeder. */
    public function run(): void
    {
        $clinica = Clinica::findOrFail(1);
        $usuarioDoctor = User::where('email', 'doctor@meditrack.com')->firstOrFail();
        $propio = self::hayPersonalPropio();

        $doctor = Personal::firstOrCreate(
            ['user_id' => $usuarioDoctor->id],
            [
                'clinica_id'             => $clinica->id,
                'nombre_completo'        => self::DOCTOR,
                'rut'                    => 'MED-994821',
                'telefono'               => '5551234567',
                'numero_registro'        => 'CED-849201',
                'especialidad_principal' => 'Medicina General',
                'genero'                 => 'Masculino',
                'fecha_nacimiento'       => '1982-06-10',
                'fecha_ingreso'          => '2021-09-01',
                'turno'                  => 'Mañana',
                'estado'                 => 'Activo',
                'salario_diario'         => 800,
                'tipo_pago'              => 'QUINCENAL',
            ]
        );
        $this->asignarEspecialidad($doctor);

        if ($propio) {
            $this->omitir('ya hay personal registrado; no se agregan empleados de prueba.');
            return;
        }

        foreach (self::EMPLEADOS as $i => $e) {
            $usuario = $e['email'] ? User::where('email', $e['email'])->firstOrFail() : null;

            $personal = Personal::firstOrCreate(
                ['nombre_completo' => $e['nombre']],
                [
                    'user_id'                => $usuario?->id,
                    'clinica_id'             => $clinica->id,
                    'rut'                    => $e['cedula'],
                    'telefono'               => sprintf('55000001%02d', $i + 1),
                    'direccion'              => 'DOMICILIO DE PRUEBA ' . ($i + 1),
                    'especialidad_principal' => $e['puesto'],
                    'genero'                 => $e['genero'],
                    'fecha_nacimiento'       => $e['nacimiento'],
                    'fecha_ingreso'          => $e['ingreso'],
                    'turno'                  => $e['turno'],
                    'estado'                 => 'Activo',
                    'salario_diario'         => $e['salario'],
                    'cuota_hora_extra'       => $e['hora_extra'],
                    'tipo_pago'              => 'QUINCENAL',
                ]
            );

            if ($e['rol'] === 'Doctor') {
                $this->asignarEspecialidad($personal);
            }
        }
    }

    private function asignarEspecialidad(Personal $medico): void
    {
        if ($medico->wasRecentlyCreated) {
            $especialidad = Especialidad::firstOrCreate(['nombre' => $medico->especialidad_principal]);
            $medico->especialidades()->syncWithoutDetaching([$especialidad->id]);
        }
    }
}
