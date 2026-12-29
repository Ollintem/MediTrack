<?php

namespace Database\Seeders\Inventario;

use App\Models\CategoriaInventario;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CategoriaInventarioSeeder extends Seeder
{
    use WithoutModelEvents;

    public const ANALGESICOS    = 'ANALGÉSICOS Y ANTIPIRÉTICOS';
    public const ANTIBIOTICOS   = 'ANTIBIÓTICOS';
    public const GASTRICOS      = 'GASTROENTEROLOGÍA';
    public const INSUMOS        = 'INSUMOS MÉDICOS';
    public const CARDIOVASCULAR = 'CARDIOVASCULAR Y METABÓLICO';
    public const RESPIRATORIO   = 'RESPIRATORIO Y ALERGIAS';

    /** Categorías de inventario. */
    public function run(): void
    {
        foreach ([self::ANALGESICOS, self::ANTIBIOTICOS, self::GASTRICOS, self::INSUMOS, self::CARDIOVASCULAR, self::RESPIRATORIO] as $nombre) {
            CategoriaInventario::firstOrCreate(['nombre' => $nombre]);
        }
    }
}
