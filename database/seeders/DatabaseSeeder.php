<?php

namespace Database\Seeders;

use Database\Seeders\Bitacora\BitacoraSeeder;
use Database\Seeders\Bitacora\NotificacionSeeder;
use Database\Seeders\Clinica\CitaSeeder;
use Database\Seeders\Clinica\ConsultaSeeder;
use Database\Seeders\Clinica\RecetaSeeder;
use Database\Seeders\Configuracion\ClinicaSeeder;
use Database\Seeders\Configuracion\ConsultorioSeeder;
use Database\Seeders\Inventario\CategoriaInventarioSeeder;
use Database\Seeders\Inventario\MovimientoInventarioSeeder;
use Database\Seeders\Inventario\ProductoInventarioSeeder;
use Database\Seeders\Inventario\ProveedorSeeder;
use Database\Seeders\Nomina\NominaSeeder;
use Database\Seeders\Pacientes\PacienteSeeder;
use Database\Seeders\Personal\PersonalSeeder;
use Database\Seeders\Seguridad\ModuloSeeder;
use Database\Seeders\Seguridad\PermisoSeeder;
use Database\Seeders\Seguridad\RolSeeder;
use Database\Seeders\Seguridad\UsuarioPruebaSeeder;
use Database\Seeders\Seguridad\UsuarioSeeder;
use Database\Seeders\Ventas\MovimientoCajaSeeder;
use Database\Seeders\Ventas\TicketVentaSeeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Solo define el orden: cada seeder depende de los registros que crean los anteriores.
     */
    public function run(): void
    {
        // Lo mínimo para que el sistema funcione (cualquier entorno)
        $this->call([
            ClinicaSeeder::class,
            ModuloSeeder::class,
            RolSeeder::class,
            PermisoSeeder::class,
            UsuarioSeeder::class,
        ]);

        // Los datos ficticios nunca se cargan en producción (APP_ENV=production)
        if (app()->isProduction()) {
            return;
        }

        $this->call([
            // Configuración, accesos y personal
            ConsultorioSeeder::class,
            UsuarioPruebaSeeder::class,
            PersonalSeeder::class,

            // Pacientes y atención médica
            PacienteSeeder::class,
            CitaSeeder::class,
            ConsultaSeeder::class,
            RecetaSeeder::class,

            // Farmacia: los movimientos de inventario van después de los tickets porque registran sus entregas
            CategoriaInventarioSeeder::class,
            ProveedorSeeder::class,
            ProductoInventarioSeeder::class,
            TicketVentaSeeder::class,
            MovimientoCajaSeeder::class,
            MovimientoInventarioSeeder::class,

            // Administración
            NominaSeeder::class,
            BitacoraSeeder::class,
            NotificacionSeeder::class,
        ]);
    }
}
