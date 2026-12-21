<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Costo unitario de cada movimiento de inventario (precio de compra en ese momento).
     * Lo usan los Reportes: entradas × costo = compras; salidas × costo = costo de lo vendido.
     * Si después cambia el precio de compra del producto, los movimientos anteriores conservan el suyo.
     */
    public function up(): void
    {
        // Si una ejecución anterior falló a la mitad, la columna ya puede existir
        if (!Schema::hasColumn('movimientos_inventario', 'costo_unitario')) {
            Schema::table('movimientos_inventario', function (Blueprint $table) {
                $table->decimal('costo_unitario', 12, 2)->nullable()->after('cantidad');
            });
        }

        // Movimientos anteriores: se toma el precio de compra actual del producto (mejor dato disponible).
        // Con subconsulta funciona igual en MySQL y en SQLite.
        DB::table('movimientos_inventario')
            ->whereNull('costo_unitario')
            ->update([
                'costo_unitario' => DB::raw(
                    '(SELECT precio_compra FROM productos_inventario WHERE productos_inventario.id = movimientos_inventario.producto_id)'
                ),
            ]);
    }

    public function down(): void
    {
        if (Schema::hasColumn('movimientos_inventario', 'costo_unitario')) {
            Schema::table('movimientos_inventario', function (Blueprint $table) {
                $table->dropColumn('costo_unitario');
            });
        }
    }
};