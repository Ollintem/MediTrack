<?php

namespace Database\Seeders\Ventas;

use App\Models\Paciente;
use App\Models\ProductoInventario;
use App\Models\TicketDetalle;
use App\Models\TicketVenta;
use App\Models\User;
use Database\Seeders\Concerns\DatosDePrueba;
use Database\Seeders\Inventario\ProductoInventarioSeeder;
use Database\Seeders\Pacientes\PacienteSeeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TicketVentaSeeder extends Seeder
{
    use DatosDePrueba, WithoutModelEvents;

    /**
     * Ventas ficticias, de la más antigua a la más reciente:
     * [días hábiles atrás, hora (o avance del turno de hoy, de 0 a 1), paciente, método de pago, [código => piezas], estado]
     */
    public const VENTAS = [
        [24, '10:15', 'PAC-00002', 'Tarjeta', ['7500000000009' => 1, '7500000000010' => 1], 'entregado'],
        [23, '12:40', null, 'Efectivo', ['7500000000002' => 1, '7500000000019' => 1], 'entregado'],
        [23, '17:05', 'PAC-00013', 'Tarjeta', ['7500000000011' => 2], 'entregado'],
        [21, '11:20', 'PAC-00010', 'Efectivo', ['7500000000006' => 2], 'entregado'],
        [20, '09:50', null, 'Efectivo', ['7500000000020' => 2, '7500000000017' => 3], 'entregado'],
        [20, '16:30', 'PAC-00014', 'Transferencia', ['7500000000015' => 1], 'entregado'],
        [18, '13:10', 'PAC-00004', 'Tarjeta', ['7500000000012' => 2, '7500000000009' => 1], 'entregado'],
        [17, '10:35', null, 'Efectivo', ['7500000000008' => 6], 'entregado'],
        [16, '18:20', 'PAC-00006', 'Efectivo', ['7500000000013' => 1, '7500000000015' => 1], 'entregado'],
        [14, '11:55', 'PAC-00009', 'Efectivo', ['7500000000001' => 1], 'entregado'],
        [14, '12:25', null, null, ['7500000000018' => 1], 'cancelado'],
        [13, '15:45', null, 'Tarjeta', ['7500000000018' => 2, '7500000000019' => 1], 'entregado'],
        [12, '10:05', 'PAC-00007', 'Efectivo', ['7500000000009' => 1], 'entregado'],
        [11, '17:40', 'PAC-00016', 'Transferencia', ['7500000000009' => 1, '7500000000011' => 1], 'entregado'],
        [10, '12:15', null, 'Efectivo', ['7500000000014' => 2], 'entregado'],
        [9, '09:30', 'PAC-00010', 'Efectivo', ['7500000000006' => 3], 'entregado'],
        [8, '13:35', 'PAC-00020', 'Efectivo', ['7500000000008' => 4, '7500000000007' => 1], 'entregado'],
        [8, '18:10', null, null, ['7500000000004' => 1], 'expirado'],
        [6, '11:45', 'PAC-00005', 'Tarjeta', ['7500000000003' => 1, '7500000000016' => 1], 'entregado'],
        [5, '16:50', null, 'Efectivo', ['7500000000020' => 3], 'entregado'],
        [4, '10:25', 'PAC-00002', 'Tarjeta', ['7500000000009' => 1, '7500000000010' => 1], 'entregado'],
        [3, '12:55', 'PAC-00013', 'Transferencia', ['7500000000011' => 1], 'entregado'],
        [2, '09:40', null, 'Efectivo', ['7500000000005' => 2, '7500000000002' => 1], 'entregado'],
        [2, '17:15', 'PAC-00006', 'Efectivo', ['7500000000013' => 2], 'entregado'],
        [1, '11:05', 'PAC-00019', 'Tarjeta', ['7500000000001' => 1, '7500000000017' => 1], 'entregado'],
        [0, 0.35, 'PAC-00008', 'Efectivo', ['7500000000004' => 1], 'entregado'],
        [0, 0.60, null, 'Tarjeta', ['7500000000016' => 1, '7500000000014' => 1], 'entregado'],
        [0, 0.85, 'PAC-00015', 'Efectivo', ['7500000000007' => 1, '7500000000008' => 3], 'pagado'],
    ];

    /** Folio fijo de cada venta de VENTAS: así volver a correr el seeder no duplica. */
    public static function folio(int $indice): string
    {
        return 'TCK-' . strtoupper(substr(md5("meditrack-venta-{$indice}"), 0, 6));
    }

    /** Requiere: UsuarioPruebaSeeder, PacienteSeeder y ProductoInventarioSeeder. */
    public function run(): void
    {
        DB::transaction(function () {
            $this->historial();
            $this->ticketsBasicos();
        });
    }

    private function historial(): void
    {
        if (TicketVenta::whereNotIn('codigo_ticket', ['TCK-849201', 'TCK-102938'])->exists()) {
            $this->omitir('ya hay tickets registrados.');
            return;
        }

        $productos = ProductoInventario::whereIn('codigo', array_map('strval', array_keys(ProductoInventarioSeeder::ADICIONALES)))->get()->keyBy('codigo');
        if ($productos->count() < count(ProductoInventarioSeeder::ADICIONALES)) {
            $this->omitir('las ventas de prueba necesitan los productos de prueba.');
            return;
        }

        $pacientes = PacienteSeeder::idsDePrueba();
        $vendedor = User::where('email', 'recepcion@meditrack.com')->first() ?? User::where('email', 'admin@meditrack.com')->firstOrFail();

        foreach (self::VENTAS as $i => [$dias, $hora, $paciente, , $piezas, $estado]) {
            $momento = $dias === 0 ? $this->hoyA($hora) : $this->diaHabil(-$dias)->setTimeFromTimeString($hora);

            $ticket = TicketVenta::create([
                'codigo_ticket' => self::folio($i),
                'paciente_id'   => $paciente ? ($pacientes[$paciente] ?? null) : null,
                'user_id'       => $vendedor->id,
                'monto_total'   => collect($piezas)->map(fn ($n, $codigo) => $n * $productos[$codigo]->precio_venta)->sum(),
                'status'        => $estado,
                'expires_at'    => $momento->copy()->addMinutes(25),
                'created_at'    => $momento,
                'updated_at'    => $momento,
            ]);

            foreach ($piezas as $codigo => $cantidad) {
                $this->agregarDetalle($ticket, (string) $codigo, $cantidad, (float) $productos[$codigo]->precio_venta);
            }
        }
    }

    /** Un ticket pendiente de cobro (vence en 25 minutos) y uno pagado, con los productos básicos. */
    private function ticketsBasicos(): void
    {
        $adminUser = User::where('email', 'admin@meditrack.com')->firstOrFail();
        $usuarioDoctor = User::where('email', 'doctor@meditrack.com')->firstOrFail();
        $paciente = Paciente::where('codigo', 'PAC-001')->firstOrFail();

        $ticketPendiente = TicketVenta::firstOrCreate(
            ['codigo_ticket' => 'TCK-849201'],
            [
                'paciente_id' => $paciente->id,
                'user_id'     => $usuarioDoctor->id,
                'monto_total' => 133.00,
                'status'      => 'pendiente',
                'expires_at'  => now()->addMinutes(25),
            ]
        );

        $this->agregarDetalle($ticketPendiente, '7501058618210', 1, 35.00); // Paracetamol
        $this->agregarDetalle($ticketPendiente, '7501234567890', 1, 98.00); // Amoxicilina

        $ticketPagado = TicketVenta::firstOrCreate(
            ['codigo_ticket' => 'TCK-102938'],
            [
                'paciente_id' => null,
                'user_id'     => $adminUser->id,
                'monto_total' => 65.00,
                'status'      => 'pagado',
                'expires_at'  => now()->subMinutes(10),
            ]
        );

        $this->agregarDetalle($ticketPagado, '7509876543210', 1, 65.00); // Omeprazol
    }

    private function agregarDetalle(TicketVenta $ticket, string $codigoProducto, int $cantidad, float $precio): void
    {
        $producto = ProductoInventario::where('codigo', $codigoProducto)->firstOrFail();

        TicketDetalle::firstOrCreate(
            ['ticket_id' => $ticket->id, 'producto_id' => $producto->id],
            [
                'cantidad'        => $cantidad,
                'precio_unitario' => $precio,
                'subtotal'        => $cantidad * $precio,
            ]
        );
    }
}
