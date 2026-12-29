<?php

namespace Database\Seeders\Seguridad;

use App\Models\Modulo;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ModuloSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Módulos con permisos: el catálogo vive en Modulo::CATALOGO (mismo que la pantalla de Roles).
     * Solo crea los que falten; NO borra, porque borrar un módulo elimina en cascada sus permisos.
     */
    public function run(): void
    {
        Modulo::sincronizar();
    }
}
