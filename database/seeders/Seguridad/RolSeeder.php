<?php

namespace Database\Seeders\Seguridad;

use App\Models\Rol;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class RolSeeder extends Seeder
{
    use WithoutModelEvents;

    /** Roles por defecto. */
    public function run(): void
    {
        foreach (['Doctor', 'Administrador', 'Enfermero', 'Recepcionista'] as $nombre) {
            Rol::firstOrCreate(['nombre' => $nombre]);
        }
    }
}
