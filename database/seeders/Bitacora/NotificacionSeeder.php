<?php

namespace Database\Seeders\Bitacora;

use App\Models\Cita;
use App\Models\Notificacion;
use App\Models\ProductoInventario;
use App\Models\TicketVenta;
use App\Models\User;
use Database\Seeders\Concerns\DatosDePrueba;
use Database\Seeders\Inventario\ProductoInventarioSeeder;
use Database\Seeders\Pacientes\PacienteSeeder;
use Database\Seeders\Ventas\TicketVentaSeeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class NotificacionSeeder extends Seeder
{
    use DatosDePrueba, WithoutModelEvents;

    /** Avisos para la campana, ligados a registros de prueba. Requiere: CitaSeeder, ProductoInventarioSeeder y TicketVentaSeeder. */
    public function run(): void
    {
        if (Notificacion::exists()) {
            $this->omitir('ya hay notificaciones.');
            return;
        }

        DB::transaction(function () {
            $admin = User::where('email', 'admin@meditrack.com')->firstOrFail();

            // Próximas citas, para el médico que las atiende
            $citas = Cita::with(['paciente', 'personal'])->whereIn('paciente_id', array_values(PacienteSeeder::idsDePrueba()))
                ->whereDate('fecha', '>', today())->where('estado', '!=', 'Cancelada')->orderBy('fecha')->take(6)->get();
            foreach ($citas as $i => $cita) {
                if ($cita->personal?->user_id) {
                    $fecha = Carbon::parse(substr((string) $cita->fecha, 0, 10));
                    $this->avisar($cita->personal->user_id, 'Citas', 'Nueva cita',
                        $cita->paciente->nombre . ' · ' . $fecha->locale('es')->translatedFormat('D j M') . ' ' . substr($cita->hora, 0, 5),
                        route('citas.index', ['fecha' => $fecha->toDateString()], false), 'cita', $cita->id, now()->subHours($i * 5 + 1), leida: $i > 3);
                }
            }

            // Existencias bajas, para quienes surten
            $enfermeria = User::where('email', 'enfermero@meditrack.com')->first();
            $bajos = ProductoInventario::whereIn('codigo', array_map('strval', array_keys(ProductoInventarioSeeder::ADICIONALES)))
                ->whereIn('estado', ['Bajo Stock', 'Agotado'])->orderBy('id')->get();
            foreach ($bajos as $i => $p) {
                foreach (array_filter([$admin, $enfermeria]) as $usuario) {
                    $agotado = $p->estado === 'Agotado';
                    $this->avisar($usuario->id, 'Inventario', $agotado ? 'Producto agotado' : 'Stock bajo',
                        $p->nombre . ($agotado ? ' se quedó sin existencias disponibles' : ": quedan {$p->stock_disponible} (mínimo {$p->stock_minimo})"),
                        route('inventario.index', [], false), 'producto', $p->id, now()->subHours($i * 7 + 2), leida: $i > 2);
                }
            }

            // Ticket cobrado que espera entrega
            $recepcion = User::where('email', 'recepcion@meditrack.com')->first();
            $pagado = TicketVenta::where('codigo_ticket', TicketVentaSeeder::folio(array_key_last(TicketVentaSeeder::VENTAS)))->where('status', 'pagado')->first();
            if ($recepcion && $pagado) {
                $this->avisar($recepcion->id, 'Caja', 'Ticket pagado',
                    $pagado->codigo_ticket . ' ($' . number_format((float) $pagado->monto_total, 2) . ') está listo para entregar',
                    route('pos.index', [], false), 'ticket', $pagado->id, now(), leida: false);
            }
        });
    }

    private function avisar(int $userId, string $tipo, string $titulo, string $mensaje, string $url, string $refTipo, int $refId, Carbon $momento, bool $leida): void
    {
        Notificacion::create([
            'clinica_id'      => 1,
            'user_id'         => $userId,
            'tipo'            => $tipo,
            'titulo'          => $titulo,
            'mensaje'         => $mensaje,
            'leida'           => $leida,
            'fecha'           => $momento,
            'url'             => $url,
            'referencia_tipo' => $refTipo,
            'referencia_id'   => $refId,
            'created_at'      => $momento,
            'updated_at'      => $momento,
        ]);
    }
}
