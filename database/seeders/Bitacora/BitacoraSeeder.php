<?php

namespace Database\Seeders\Bitacora;

use App\Models\Bitacora;
use App\Models\Personal;
use App\Models\Rol;
use App\Models\User;
use Database\Seeders\Concerns\DatosDePrueba;
use Database\Seeders\Personal\PersonalSeeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class BitacoraSeeder extends Seeder
{
    use DatosDePrueba, WithoutModelEvents;

    /** Movimientos con el mismo texto que registran PersonalController y RolController. Requiere: PersonalSeeder y PermisoSeeder. */
    public function run(): void
    {
        if (Bitacora::exists()) {
            $this->omitir('la bitácora ya tiene movimientos.');
            return;
        }

        $admin = User::where('email', 'admin@meditrack.com')->firstOrFail();

        DB::transaction(function () use ($admin) {
            foreach (['Doctor', 'Enfermero', 'Recepcionista'] as $i => $nombre) {
                $rol = Rol::withCount('permisos')->where('nombre', $nombre)->firstOrFail();
                $this->registrar($admin, 'Roles', 'Editar', "Se actualizaron los permisos del rol {$nombre}",
                    ['rol_id' => $rol->id, 'modulos' => $rol->permisos_count], $this->diaHabil(-24)->setTime(9, 10 * $i));
            }

            $empleados = Personal::with('usuario.rol')->whereIn('nombre_completo', array_column(PersonalSeeder::EMPLEADOS, 'nombre'))->orderBy('id')->get();
            foreach ($empleados as $i => $p) {
                $this->registrar($admin, 'Personal', 'Crear',
                    "Se dio de alta al personal: {$p->nombre_completo}" . ($p->user_id ? ' (Con acceso a sistema)' : ' (Sin acceso a sistema)'),
                    ['personal_id' => $p->id, 'user_id' => $p->user_id, 'correo' => $p->usuario?->email, 'rol' => $p->usuario?->rol?->nombre, 'requiere_acceso' => (bool) $p->user_id],
                    $this->diaHabil(-20 + $i * 2)->setTime(10, 15));
            }

            foreach ($empleados->take(4) as $i => $p) {
                $this->registrar($admin, 'Personal', 'Editar', "Se actualizó la información del personal: {$p->nombre_completo}",
                    ['personal_id' => $p->id], $this->diaHabil(-4 + $i)->setTime(12, 30));
            }
        });
    }

    private function registrar(User $usuario, string $modulo, string $accion, string $descripcion, array $detalles, Carbon $momento): void
    {
        Bitacora::create([
            'user_id'        => $usuario->id,
            'usuario_nombre' => $usuario->nombre_completo,
            'modulo'         => $modulo,
            'accion'         => $accion,
            'descripcion'    => $descripcion,
            'detalles'       => $detalles,
            'ip_address'     => '127.0.0.1',
            'created_at'     => $momento,
            'updated_at'     => $momento,
        ]);
    }
}
