<?php

namespace Database\Seeders\Seguridad;

use App\Models\Modulo;
use App\Models\Permiso;
use App\Models\Rol;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class PermisoSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Rol => [módulo => acciones]. "Administrador" no aparece: tiene acceso total (Rol::ROLES_TOTALES).
     * Los módulos que no se listan quedan sin acceso.
     */
    public const PERMISOS = [
        'Doctor' => [
            'Pacientes'    => ['ver', 'crear', 'editar'],
            'Citas'        => ['ver', 'crear', 'editar'],
            'Consultas'    => ['ver', 'crear', 'editar'],
            'Consultorios' => ['ver'],
            'Recetas'      => ['ver', 'crear'],
            'Inventario'   => ['ver'],
        ],
        'Enfermero' => [
            'Pacientes'    => ['ver', 'editar'],
            'Citas'        => ['ver'],
            'Consultorios' => ['ver', 'editar'],
            'Recetas'      => ['ver'],
            'Inventario'   => ['ver', 'editar'],
        ],
        'Recepcionista' => [
            'Pacientes'    => ['ver', 'crear', 'editar'],
            'Citas'        => ['ver', 'crear', 'editar', 'eliminar'],
            'Consultorios' => ['ver'],
            'POS'          => ['ver', 'crear', 'editar'],
            'Caja Central' => ['ver', 'crear'],
            'Inventario'   => ['ver'],
        ],
    ];

    /** Requiere: ModuloSeeder y RolSeeder. No toca los roles que ya tienen permisos configurados. */
    public function run(): void
    {
        $modulos = Modulo::all()->keyBy(fn ($m) => Rol::normalizar($m->nombre));

        foreach (self::PERMISOS as $nombreRol => $porModulo) {
            $rol = Rol::where('nombre', $nombreRol)->firstOrFail();

            if (Permiso::where('rol_id', $rol->id)->exists()) {
                continue;
            }

            foreach ($porModulo as $modulo => $acciones) {
                Permiso::create([
                    'rol_id'         => $rol->id,
                    'modulo_id'      => $modulos[Rol::normalizar($modulo)]->id,
                    'puede_ver'      => in_array('ver', $acciones, true),
                    'puede_crear'    => in_array('crear', $acciones, true),
                    'puede_editar'   => in_array('editar', $acciones, true),
                    'puede_eliminar' => in_array('eliminar', $acciones, true),
                ]);
            }
        }
    }
}
