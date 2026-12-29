<?php

namespace Database\Seeders\Inventario;

use App\Models\MovimientoInventario;
use App\Models\Personal;
use App\Models\ProductoInventario;
use App\Models\TicketDetalle;
use App\Models\User;
use Database\Seeders\Concerns\DatosDePrueba;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MovimientoInventarioSeeder extends Seeder
{
    use DatosDePrueba, WithoutModelEvents;

    /** Compras a proveedores: [código, piezas, días hábiles atrás, factura, lote] */
    private const COMPRAS = [
        ['7500000000009', 20, 22, 'FARMADEMO · FACTURA A-1041', 'L-LOS-01'],
        ['7500000000012', 24, 22, 'FARMADEMO · FACTURA A-1041', 'L-MET-01'],
        ['7500000000008', 60, 19, 'FARMADEMO · FACTURA A-1058', 'L-ELE-01'],
        ['7500000000017', 30, 15, 'INSUMOS EJEMPLO · FACTURA B-210', 'L-GAS-01'],
        ['7500000000019', 12, 15, 'INSUMOS EJEMPLO · FACTURA B-210', 'L-CUB-01'],
        ['7500000000014', 24, 7, 'FARMADEMO · FACTURA A-1093', 'L-LOR-01'],
        ['7500000000001', 15, 7, 'FARMADEMO · FACTURA A-1093', 'L-NAP-01'],
    ];

    /** Piezas dadas de baja: [código, piezas, días hábiles atrás, motivo] */
    private const BAJAS = [
        ['7500000000003', 2, 10, 'AJUSTE POR CADUCIDAD'],
        ['7500000000016', 1, 6, 'AJUSTE POR PRODUCTO DAÑADO'],
    ];

    /** Requiere: PersonalSeeder, ProductoInventarioSeeder y TicketVentaSeeder (las entregas salen de los tickets). */
    public function run(): void
    {
        $usuarioDoctor = User::where('email', 'doctor@meditrack.com')->firstOrFail();
        $personal = Personal::where('user_id', $usuarioDoctor->id)->firstOrFail();

        DB::transaction(function () use ($personal) {
            // Los productos básicos solo llevan su entrada inicial
            foreach (array_keys(ProductoInventarioSeeder::PRODUCTOS) as $codigo) {
                $producto = ProductoInventario::where('codigo', (string) $codigo)->firstOrFail();

                MovimientoInventario::firstOrCreate(
                    ['producto_id' => $producto->id, 'tipo' => 'Entrada', 'motivo' => 'Inventario Inicial'],
                    [
                        'personal_id' => $personal->id,
                        'cantidad'    => $producto->stock_actual,
                    ]
                );
            }

            $this->historial($personal);
        });
    }

    /**
     * Compras, bajas y entregas de los productos adicionales. La existencia inicial se calcula hacia atrás
     * para que la suma de movimientos sea exactamente el stock_actual de cada producto.
     */
    private function historial(Personal $personal): void
    {
        $admin = User::where('email', 'admin@meditrack.com')->firstOrFail();
        $eventos = collect();

        foreach (array_keys(ProductoInventarioSeeder::ADICIONALES) as $codigo) {
            $producto = ProductoInventario::where('codigo', (string) $codigo)->first();
            if (!$producto || MovimientoInventario::where('producto_id', $producto->id)->exists()) {
                continue;
            }

            $propios = collect();
            foreach (self::COMPRAS as [$cod, $cantidad, $dias, $referencia, $lote]) {
                if ($cod === (string) $codigo) {
                    $propios->push(['tipo' => 'Entrada', 'cantidad' => $cantidad, 'motivo' => 'SURTIDO DE LOTE', 'referencia' => $referencia, 'lote' => $lote, 'created_at' => $this->diaHabil(-$dias)->setTime(9, 0)]);
                }
            }
            foreach (self::BAJAS as [$cod, $cantidad, $dias, $motivo]) {
                if ($cod === (string) $codigo) {
                    $propios->push(['tipo' => 'Salida', 'cantidad' => $cantidad, 'motivo' => $motivo, 'created_at' => $this->diaHabil(-$dias)->setTime(19, 0)]);
                }
            }

            $entregas = TicketDetalle::with('ticket')->where('producto_id', $producto->id)
                ->whereHas('ticket', fn ($q) => $q->where('status', 'entregado'))->get();
            foreach ($entregas as $detalle) {
                $propios->push([
                    'tipo'       => 'Salida',
                    'cantidad'   => $detalle->cantidad,
                    'motivo'     => "ENTREGA DE TICKET {$detalle->ticket->codigo_ticket}",
                    'ticket_id'  => $detalle->ticket_id,
                    'user_id'    => $detalle->ticket->user_id,
                    'created_at' => $detalle->ticket->created_at->copy()->addMinutes(10)->min(now()),
                ]);
            }

            $inicial = $producto->stock_actual
                + $propios->where('tipo', 'Salida')->sum('cantidad')
                - $propios->where('tipo', 'Entrada')->sum('cantidad');

            if ($inicial > 0) {
                $propios->push(['tipo' => 'Entrada', 'cantidad' => $inicial, 'motivo' => 'Inventario Inicial', 'created_at' => $this->diaHabil(-26)->setTime(9, 0)]);
            }

            $eventos = $eventos->concat($propios->map(fn ($e) => $e + [
                'producto_id'    => $producto->id,
                'costo_unitario' => $producto->precio_compra,
                'user_id'        => $admin->id,
                'personal_id'    => isset($e['ticket_id']) ? null : $personal->id,
            ]));
        }

        foreach ($eventos->sortBy('created_at')->values() as $evento) {
            MovimientoInventario::create($evento + ['updated_at' => $evento['created_at']]);
        }
    }
}
