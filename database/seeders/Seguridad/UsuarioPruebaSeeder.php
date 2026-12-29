<?php

namespace Database\Seeders\Seguridad;

use App\Models\Rol;
use App\Models\User;
use Database\Seeders\Personal\PersonalSeeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UsuarioPruebaSeeder extends Seeder
{
    use WithoutModelEvents;

    /** Accesos del personal de prueba, todos con la contraseña "meditrack". Requiere: RolSeeder. */
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'doctor@meditrack.com'],
            [
                'name'     => 'Dr. Alejandro Morales',
                'password' => Hash::make('meditrack'),
                'rol_id'   => Rol::where('nombre', 'Doctor')->firstOrFail()->id,
            ]
        );

        // Si la plantilla ya es la tuya, no se agregan más accesos (PersonalSeeder tampoco agrega empleados)
        if (PersonalSeeder::hayPersonalPropio()) {
            return;
        }

        foreach (PersonalSeeder::EMPLEADOS as $empleado) {
            if ($empleado['email'] === null) {
                continue;
            }

            User::firstOrCreate(
                ['email' => $empleado['email']],
                [
                    'name'     => $empleado['nombre'],
                    'password' => Hash::make('meditrack'),
                    'rol_id'   => Rol::where('nombre', $empleado['rol'])->firstOrFail()->id,
                ]
            );
        }
    }
}
