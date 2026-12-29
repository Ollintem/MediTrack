<?php

namespace Database\Seeders\Inventario;

use App\Models\CategoriaInventario;
use App\Models\Clinica;
use App\Models\ProductoInventario;
use Database\Seeders\Concerns\DatosDePrueba;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ProductoInventarioSeeder extends Seeder
{
    use DatosDePrueba, WithoutModelEvents;

    /** Código => datos. Para agregar un producto de prueba basta con sumarlo aquí. */
    public const PRODUCTOS = [
        '7501058618210' => [
            'categoria'     => CategoriaInventarioSeeder::ANALGESICOS,
            'nombre'        => 'PARACETAMOL 500MG (CAJA C/10 TABLETAS)',
            'descripcion'   => 'PARACETAMOL ALIVIO DE FIEBRE Y DOLOR',
            'precio_compra' => 15.00,
            'precio_venta'  => 35.00,
            'stock_actual'  => 45,
            'stock_minimo'  => 10,
            'estado'        => 'Normal',
        ],
        '7501234567890' => [
            'categoria'     => CategoriaInventarioSeeder::ANTIBIOTICOS,
            'nombre'        => 'AMOXICILINA 500MG (CAJA C/12 CÁPSULAS)',
            'descripcion'   => 'AMOXICILINA BACTERICIDA DE AMPLIO ESPECTRO',
            'precio_compra' => 45.00,
            'precio_venta'  => 98.00,
            'stock_actual'  => 20,
            'stock_minimo'  => 5,
            'estado'        => 'Normal',
        ],
        '7509876543210' => [
            'categoria'     => CategoriaInventarioSeeder::GASTRICOS,
            'nombre'        => 'OMEPRAZOL 20MG (CAJA C/14 CÁPSULAS)',
            'descripcion'   => 'OMEPRAZOL INHIBIDOR DE LA BOMBA DE PROTONES',
            'precio_compra' => 28.00,
            'precio_venta'  => 65.00,
            'stock_actual'  => 8,
            'stock_minimo'  => 10,
            'estado'        => 'Bajo Stock',
        ],
        '7501112223334' => [
            'categoria'     => CategoriaInventarioSeeder::ANALGESICOS,
            'nombre'        => 'IBUPROFENO 400MG (CAJA C/10 TABLETAS)',
            'descripcion'   => 'IBUPROFENO ANTIINFLAMATORIO Y ANALGÉSICO',
            'precio_compra' => 20.00,
            'precio_venta'  => 48.00,
            'stock_actual'  => 30,
            'stock_minimo'  => 8,
            'estado'        => 'Normal',
        ],
        '7504445556667' => [
            'categoria'     => CategoriaInventarioSeeder::INSUMOS,
            'nombre'        => 'JERINGA DESECHABLE 5ML C/AGUJA 21G (PIEZA)',
            'descripcion'   => 'JERINGA ESTÉRIL DE UN SOLO USO',
            'precio_compra' => 2.50,
            'precio_venta'  => 7.50,
            'stock_actual'  => 100,
            'stock_minimo'  => 25,
            'estado'        => 'Normal',
        ],
    ];

    /** Más productos ficticios: son los que usan las ventas, compras y ajustes de prueba. */
    public const ADICIONALES = [
        '7500000000001' => [
            'categoria'     => CategoriaInventarioSeeder::ANALGESICOS,
            'nombre'        => 'NAPROXENO 250MG (CAJA C/30 TABLETAS)',
            'descripcion'   => 'NAPROXENO ANTIINFLAMATORIO',
            'precio_compra' => 32.00,
            'precio_venta'  => 74.00,
            'stock_actual'  => 38,
            'stock_minimo'  => 10,
            'estado'        => 'Normal',
        ],
        '7500000000002' => [
            'categoria'     => CategoriaInventarioSeeder::ANALGESICOS,
            'nombre'        => 'KETOROLACO 10MG (CAJA C/10 TABLETAS)',
            'descripcion'   => 'KETOROLACO ANALGÉSICO',
            'precio_compra' => 18.00,
            'precio_venta'  => 46.00,
            'stock_actual'  => 42,
            'stock_minimo'  => 10,
            'estado'        => 'Normal',
        ],
        '7500000000003' => [
            'categoria'     => CategoriaInventarioSeeder::ANALGESICOS,
            'nombre'        => 'PARACETAMOL JARABE INFANTIL 120ML',
            'descripcion'   => 'PARACETAMOL SUSPENSIÓN PEDIÁTRICA',
            'precio_compra' => 24.00,
            'precio_venta'  => 58.00,
            'stock_actual'  => 26,
            'stock_minimo'  => 8,
            'estado'        => 'Normal',
        ],
        '7500000000004' => [
            'categoria'     => CategoriaInventarioSeeder::ANTIBIOTICOS,
            'nombre'        => 'AZITROMICINA 500MG (CAJA C/3 TABLETAS)',
            'descripcion'   => 'AZITROMICINA ANTIBIÓTICO MACRÓLIDO',
            'precio_compra' => 48.00,
            'precio_venta'  => 112.00,
            'stock_actual'  => 17,
            'stock_minimo'  => 6,
            'estado'        => 'Normal',
        ],
        '7500000000005' => [
            'categoria'     => CategoriaInventarioSeeder::ANTIBIOTICOS,
            'nombre'        => 'CIPROFLOXACINO 500MG (CAJA C/14 TABLETAS)',
            'descripcion'   => 'CIPROFLOXACINO ANTIBIÓTICO',
            'precio_compra' => 40.00,
            'precio_venta'  => 95.00,
            'stock_actual'  => 5,
            'stock_minimo'  => 6,
            'estado'        => 'Bajo Stock',
        ],
        '7500000000006' => [
            'categoria'     => CategoriaInventarioSeeder::GASTRICOS,
            'nombre'        => 'RANITIDINA 150MG (CAJA C/20 TABLETAS)',
            'descripcion'   => 'RANITIDINA ANTIÁCIDO',
            'precio_compra' => 22.00,
            'precio_venta'  => 55.00,
            'stock_actual'  => 0,
            'stock_minimo'  => 6,
            'estado'        => 'Agotado',
        ],
        '7500000000007' => [
            'categoria'     => CategoriaInventarioSeeder::GASTRICOS,
            'nombre'        => 'LOPERAMIDA 2MG (CAJA C/12 TABLETAS)',
            'descripcion'   => 'LOPERAMIDA ANTIDIARREICO',
            'precio_compra' => 14.00,
            'precio_venta'  => 36.00,
            'stock_actual'  => 31,
            'stock_minimo'  => 8,
            'estado'        => 'Normal',
        ],
        '7500000000008' => [
            'categoria'     => CategoriaInventarioSeeder::GASTRICOS,
            'nombre'        => 'ELECTROLITOS ORALES (SOBRE)',
            'descripcion'   => 'SUERO ORAL EN POLVO',
            'precio_compra' => 6.00,
            'precio_venta'  => 15.00,
            'stock_actual'  => 90,
            'stock_minimo'  => 25,
            'estado'        => 'Normal',
        ],
        '7500000000009' => [
            'categoria'     => CategoriaInventarioSeeder::CARDIOVASCULAR,
            'nombre'        => 'LOSARTÁN 50MG (CAJA C/30 TABLETAS)',
            'descripcion'   => 'LOSARTÁN ANTIHIPERTENSIVO',
            'precio_compra' => 36.00,
            'precio_venta'  => 89.00,
            'stock_actual'  => 44,
            'stock_minimo'  => 12,
            'estado'        => 'Normal',
        ],
        '7500000000010' => [
            'categoria'     => CategoriaInventarioSeeder::CARDIOVASCULAR,
            'nombre'        => 'AMLODIPINO 5MG (CAJA C/30 TABLETAS)',
            'descripcion'   => 'AMLODIPINO ANTIHIPERTENSIVO',
            'precio_compra' => 28.00,
            'precio_venta'  => 72.00,
            'stock_actual'  => 27,
            'stock_minimo'  => 10,
            'estado'        => 'Normal',
        ],
        '7500000000011' => [
            'categoria'     => CategoriaInventarioSeeder::CARDIOVASCULAR,
            'nombre'        => 'ATORVASTATINA 20MG (CAJA C/30 TABLETAS)',
            'descripcion'   => 'ATORVASTATINA PARA COLESTEROL',
            'precio_compra' => 55.00,
            'precio_venta'  => 130.00,
            'stock_actual'  => 21,
            'stock_minimo'  => 8,
            'estado'        => 'Normal',
        ],
        '7500000000012' => [
            'categoria'     => CategoriaInventarioSeeder::CARDIOVASCULAR,
            'nombre'        => 'METFORMINA 850MG (CAJA C/30 TABLETAS)',
            'descripcion'   => 'METFORMINA PARA DIABETES TIPO 2',
            'precio_compra' => 26.00,
            'precio_venta'  => 68.00,
            'stock_actual'  => 52,
            'stock_minimo'  => 15,
            'estado'        => 'Normal',
        ],
        '7500000000013' => [
            'categoria'     => CategoriaInventarioSeeder::RESPIRATORIO,
            'nombre'        => 'SALBUTAMOL AEROSOL 100MCG (200 DOSIS)',
            'descripcion'   => 'SALBUTAMOL BRONCODILATADOR',
            'precio_compra' => 60.00,
            'precio_venta'  => 145.00,
            'stock_actual'  => 9,
            'stock_minimo'  => 10,
            'estado'        => 'Bajo Stock',
        ],
        '7500000000014' => [
            'categoria'     => CategoriaInventarioSeeder::RESPIRATORIO,
            'nombre'        => 'LORATADINA 10MG (CAJA C/20 TABLETAS)',
            'descripcion'   => 'LORATADINA ANTIHISTAMÍNICO',
            'precio_compra' => 16.00,
            'precio_venta'  => 42.00,
            'stock_actual'  => 48,
            'stock_minimo'  => 12,
            'estado'        => 'Normal',
        ],
        '7500000000015' => [
            'categoria'     => CategoriaInventarioSeeder::RESPIRATORIO,
            'nombre'        => 'LORATADINA JARABE INFANTIL 60ML',
            'descripcion'   => 'LORATADINA PEDIÁTRICA',
            'precio_compra' => 21.00,
            'precio_venta'  => 52.00,
            'stock_actual'  => 18,
            'stock_minimo'  => 6,
            'estado'        => 'Normal',
        ],
        '7500000000016' => [
            'categoria'     => CategoriaInventarioSeeder::RESPIRATORIO,
            'nombre'        => 'AMBROXOL JARABE 120ML',
            'descripcion'   => 'AMBROXOL MUCOLÍTICO',
            'precio_compra' => 19.00,
            'precio_venta'  => 49.00,
            'stock_actual'  => 23,
            'stock_minimo'  => 8,
            'estado'        => 'Normal',
        ],
        '7500000000017' => [
            'categoria'     => CategoriaInventarioSeeder::INSUMOS,
            'nombre'        => 'GASA ESTÉRIL 10X10 CM (PAQUETE C/10)',
            'descripcion'   => 'GASA ESTÉRIL',
            'precio_compra' => 12.00,
            'precio_venta'  => 28.00,
            'stock_actual'  => 60,
            'stock_minimo'  => 20,
            'estado'        => 'Normal',
        ],
        '7500000000018' => [
            'categoria'     => CategoriaInventarioSeeder::INSUMOS,
            'nombre'        => 'GUANTES DE LÁTEX TALLA M (CAJA C/100)',
            'descripcion'   => 'GUANTES DE EXPLORACIÓN',
            'precio_compra' => 85.00,
            'precio_venta'  => 160.00,
            'stock_actual'  => 4,
            'stock_minimo'  => 6,
            'estado'        => 'Bajo Stock',
        ],
        '7500000000019' => [
            'categoria'     => CategoriaInventarioSeeder::INSUMOS,
            'nombre'        => 'CUBREBOCAS TRICAPA (CAJA C/50)',
            'descripcion'   => 'CUBREBOCAS DESECHABLE',
            'precio_compra' => 35.00,
            'precio_venta'  => 80.00,
            'stock_actual'  => 33,
            'stock_minimo'  => 10,
            'estado'        => 'Normal',
        ],
        '7500000000020' => [
            'categoria'     => CategoriaInventarioSeeder::INSUMOS,
            'nombre'        => 'ALCOHOL ETÍLICO 70% 500ML',
            'descripcion'   => 'ANTISÉPTICO DE USO EXTERNO',
            'precio_compra' => 20.00,
            'precio_venta'  => 45.00,
            'stock_actual'  => 0,
            'stock_minimo'  => 8,
            'estado'        => 'Agotado',
        ],
    ];

    /** ¿Hay productos que no son los de prueba? Entonces no se mezclan. */
    public static function hayProductosPropios(): bool
    {
        $codigos = array_map('strval', array_keys(self::PRODUCTOS + self::ADICIONALES));

        return ProductoInventario::whereNotIn('codigo', $codigos)->exists();
    }

    /** Requiere: ClinicaSeeder y CategoriaInventarioSeeder. */
    public function run(): void
    {
        $clinica = Clinica::findOrFail(1);

        $productos = self::PRODUCTOS;

        if (self::hayProductosPropios()) {
            $this->omitir('ya hay productos registrados; solo se revisan los productos de prueba básicos.');
        } else {
            $productos += self::ADICIONALES;
        }

        foreach ($productos as $codigo => $datos) {
            $categoria = CategoriaInventario::where('nombre', $datos['categoria'])->firstOrFail();
            unset($datos['categoria']);

            // PHP convierte a entero las claves numéricas del arreglo; la columna es texto.
            ProductoInventario::firstOrCreate(
                ['codigo' => (string) $codigo],
                ['clinica_id' => $clinica->id, 'categoria_id' => $categoria->id, 'stock_maximo' => $datos['stock_minimo'] * 5] + $datos
            );
        }
    }
}
