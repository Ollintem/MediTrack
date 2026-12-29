<?php

namespace Database\Seeders\Ventas;

use App\Models\MovimientoCaja;
use App\Models\TicketVenta;
use App\Models\User;
use Database\Seeders\Concerns\DatosDePrueba;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class MovimientoCajaSeeder extends Seeder
{
    use DatosDePrueba, WithoutModelEvents;

    private const FONDO = 1000.00;

    /** Turno (días hábiles atrás) que se cerró con faltante autorizado, para probar ese caso. */
    private const DIA_CON_FALTANTE = 13;
    private const FALTANTE = 20.00;

    private int $cajero;

    /** Requiere: UsuarioSeeder y TicketVentaSeeder. */
    public function run(): void
    {
        $adminUser = User::where('email', 'admin@meditrack.com')->firstOrFail();
        $ticketPagado = TicketVenta::where('codigo_ticket', 'TCK-102938')->firstOrFail();
        $this->cajero = User::where('email', 'recepcion@meditrack.com')->value('id') ?? $adminUser->id;

        DB::transaction(function () use ($adminUser, $ticketPagado) {
            $this->turnos($ticketPagado);

            MovimientoCaja::firstOrCreate(
                ['ticket_id' => $ticketPagado->id],
                [
                    'user_id'     => $adminUser->id,
                    'tipo'        => 'Ingreso',
                    'concepto'    => 'PAGO DE TICKET DE FARMACIA TCK-102938',
                    'monto'       => 65.00,
                    'metodo_pago' => 'Efectivo',
                ]
            );
        });
    }

    /**
     * Un turno de caja por cada día con ventas: apertura, cobros y corte. El de hoy queda abierto.
     * Se insertan en orden porque el estado de la caja se decide por el id del último movimiento.
     */
    private function turnos(TicketVenta $ticketPagado): void
    {
        $hayOtros = MovimientoCaja::where(fn ($q) => $q->whereNull('ticket_id')->orWhere('ticket_id', '!=', $ticketPagado->id))->exists();
        if ($hayOtros) {
            $this->omitir('ya hay movimientos de caja registrados.');
            return;
        }

        $tickets = TicketVenta::whereIn('codigo_ticket', array_map(TicketVentaSeeder::folio(...), array_keys(TicketVentaSeeder::VENTAS)))
            ->get()->keyBy('codigo_ticket');
        if ($tickets->isEmpty()) {
            return;
        }

        $porDia = collect(TicketVentaSeeder::VENTAS)
            ->map(fn ($venta, $i) => ['dias' => $venta[0], 'metodo' => $venta[3], 'ticket' => $tickets->get(TicketVentaSeeder::folio($i))])
            ->filter(fn ($v) => $v['metodo'] && $v['ticket'])
            ->groupBy('dias');

        foreach ($porDia as $dias => $ventas) {
            $apertura = $dias === 0 ? $this->hoyA(0) : $this->diaHabil(-$dias)->setTime(8, 0);
            $this->mover('Ingreso', MovimientoCaja::CONCEPTO_APERTURA, self::FONDO, $apertura);

            foreach ($ventas as $v) {
                $cobro = $v['ticket']->created_at->copy()->addMinutes(5)->min(now());
                $this->mover('Ingreso', "PAGO DE TICKET DE FARMACIA: {$v['ticket']->codigo_ticket}", (float) $v['ticket']->monto_total, $cobro, $v['metodo'], $v['ticket']->id);
            }

            if ($dias === 0) {
                continue;
            }

            $efectivo = self::FONDO + $ventas->where('metodo', 'Efectivo')->sum(fn ($v) => (float) $v['ticket']->monto_total);
            $concepto = MovimientoCaja::PREFIJO_CIERRE . ' - CORTE DEL DÍA';
            if ($dias === self::DIA_CON_FALTANTE) {
                $efectivo -= self::FALTANTE;
                $concepto .= ' · FALTANTE $' . number_format(self::FALTANTE, 2) . ' · AUTORIZÓ: ADMINISTRADOR PRINCIPAL';
            }
            $this->mover('Egreso', $concepto, $efectivo, $this->diaHabil(-$dias)->setTime(20, 0));
        }
    }

    private function mover(string $tipo, string $concepto, float $monto, Carbon $momento, string $metodo = 'Efectivo', ?int $ticketId = null): void
    {
        MovimientoCaja::create([
            'ticket_id'   => $ticketId,
            'user_id'     => $this->cajero,
            'tipo'        => $tipo,
            'concepto'    => $concepto,
            'monto'       => $monto,
            'metodo_pago' => $metodo,
            'created_at'  => $momento,
            'updated_at'  => $momento,
        ]);
    }
}
