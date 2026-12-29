<?php

namespace Database\Seeders\Seguridad;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UsuarioSeeder extends Seeder
{
    use WithoutModelEvents;

    /** Super Administrador. Los usuarios de prueba están en UsuarioPruebaSeeder. */
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@meditrack.com'],
            [
                'name'     => 'Administrador Principal',
                'password' => Hash::make('meditrack'),
                'rol_id'   => null,
            ]
        );
    }
}
