<?php

namespace Database\Seeders\Concerns;

use Illuminate\Support\Carbon;

/** Ayudas para los seeders de datos ficticios: fechas relativas a hoy y avisos en consola. */
trait DatosDePrueba
{
    /** Día laborable (lunes a sábado) número $n contando desde hoy: -1 = el anterior, 1 = el siguiente. */
    protected function diaHabil(int $n): Carbon
    {
        $dia = today();
        $paso = $n < 0 ? -1 : 1;

        for ($faltan = abs($n); $faltan > 0;) {
            $dia = $dia->copy()->addDays($paso);
            if (!$dia->isSunday()) {
                $faltan--;
            }
        }

        return $dia;
    }

    /** Momento de hoy que ya pasó, sin importar la hora en que se corra el seeder. $avance: 0 = inicio del turno, 1 = ahora. */
    protected function hoyA(float $avance): Carbon
    {
        $inicio = now()->subHours(4)->max(today());

        return $inicio->copy()->addSeconds((int) ($inicio->diffInSeconds(now()) * $avance));
    }

    protected function omitir(string $motivo): void
    {
        $this->command?->warn('  Omitido: ' . $motivo);
    }
}
