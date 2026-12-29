<?php

namespace Database\Seeders\Nomina;

use App\Models\PeriodoNomina;
use App\Models\Personal;
use App\Models\ReciboNomina;
use App\Models\User;
use Database\Seeders\Concerns\DatosDePrueba;
use Database\Seeders\Personal\PersonalSeeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class NominaSeeder extends Seeder
{
    use DatosDePrueba, WithoutModelEvents;

    /** Porcentajes de ejemplo sobre el sueldo base; no son un cálculo fiscal real. */
    private const ISR  = 0.08;
    private const IMSS = 0.025;

    /** Dos quincenas pagadas y la actual abierta. Requiere: PersonalSeeder. */
    public function run(): void
    {
        if (PeriodoNomina::exists()) {
            $this->omitir('ya hay periodos de nómina registrados.');
            return;
        }

        $empleados = Personal::whereIn('nombre_completo', [PersonalSeeder::DOCTOR, ...array_column(PersonalSeeder::EMPLEADOS, 'nombre')])
            ->where('estado', 'Activo')->where('salario_diario', '>', 0)->orderBy('id')->get();
        if ($empleados->isEmpty()) {
            $this->omitir('la nómina de prueba necesita empleados de prueba con salario.');
            return;
        }

        $admin = User::where('email', 'admin@meditrack.com')->firstOrFail();

        DB::transaction(function () use ($empleados, $admin) {
            [$inicio, $fin] = $this->quincenaDe(today());
            $quincenas = [[$inicio, $fin]];
            for ($i = 0; $i < 2; $i++) {
                array_unshift($quincenas, $this->quincenaDe($quincenas[0][0]->copy()->subDay()));
            }

            foreach ($quincenas as $n => [$inicio, $fin]) {
                $this->crearPeriodo($inicio, $fin, $empleados, $admin->id, pagado: $n < 2);
            }
        });
    }

    /** @return array{Carbon, Carbon} Del 1 al 15, o del 16 al último día del mes. */
    private function quincenaDe(Carbon $dia): array
    {
        return $dia->day <= 15
            ? [$dia->copy()->startOfMonth(), $dia->copy()->startOfMonth()->addDays(14)]
            : [$dia->copy()->startOfMonth()->addDays(15), $dia->copy()->endOfMonth()->startOfDay()];
    }

    private function crearPeriodo(Carbon $inicio, Carbon $fin, $empleados, int $adminId, bool $pagado): void
    {
        $periodo = PeriodoNomina::create([
            'tipo'         => 'QUINCENAL',
            'fecha_inicio' => $inicio->toDateString(),
            'fecha_fin'    => $fin->toDateString(),
            'fecha_pago'   => $fin->toDateString(),
            'estado'       => 'Abierto',
            'creado_por'   => $adminId,
        ]);

        foreach ($empleados as $i => $empleado) {
            $recibo = new ReciboNomina([
                'periodo_id'      => $periodo->id,
                'personal_id'     => $empleado->id,
                'salario_diario'  => (float) $empleado->salario_diario,
                'dias_trabajados' => $periodo->diasPagables(),
                'estado'          => 'Pendiente',
            ]);
            $recibo->recalcular()->save();

            // Las deducciones, bonos y horas extra ya están capturados solo en las quincenas pagadas
            if (!$pagado) {
                continue;
            }

            if ((float) $empleado->cuota_hora_extra > 0) {
                $extra = $recibo->extras()->create([
                    'concepto' => 'COBERTURA DE TURNO',
                    'horas'    => 4,
                    'cuota'    => $empleado->cuota_hora_extra,
                    'monto'    => round(4 * $empleado->cuota_hora_extra, 2),
                ]);
                $recibo->horas_extra = $extra->monto;
            }

            $recibo->fill([
                'bonos'       => $i % 3 === 0 ? 500 : 0,
                'isr'         => round($recibo->sueldo_base * self::ISR, 2),
                'imss'        => round($recibo->sueldo_base * self::IMSS, 2),
                'estado'      => 'Pagado',
                'fecha_pago'  => $fin->toDateString(),
                'metodo_pago' => $empleado->user_id ? 'TRANSFERENCIA' : 'EFECTIVO',
                'referencia'  => $empleado->user_id ? sprintf('PRUEBA-%s-%02d', $fin->format('Ymd'), $i + 1) : null,
                'pagado_por'  => $adminId,
            ]);
            $recibo->recalcular()->save();
        }

        $periodo->sincronizarEstado();
    }
}
