<?php

namespace Tests\Feature;

use App\Models\MovimientoCaja;
use App\Models\TicketVenta;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\DatosDePrueba;
use Tests\TestCase;

/** Corte de caja: cuadra = sin contraseña; no cuadra = autoriza un administrador. */
class CorteCajaTest extends TestCase
{
    use RefreshDatabase, DatosDePrueba;

    private function cajero(string $password = 'Cajero123'): User
    {
        return $this->usuario($this->rol('Cajero', ['Caja Central' => ['ver', 'crear']]), $password);
    }

    /** Fondo de 500 + 60.50 en efectivo = 560.50 esperados (los 100 con tarjeta no cuentan). */
    private function turno(): void
    {
        $this->admin(); // el primer usuario puede ser el ID 1 (acceso total): que no sea el cajero
        $this->actingAs($this->cajero());
        $this->post('/caja/aperturar', ['monto_inicial' => 500])->assertSessionHas('success');
        foreach ([['Efectivo', 60.50], ['Tarjeta', 100]] as $i => [$metodo, $monto]) {
            $t = TicketVenta::create(['codigo_ticket' => "TCK-CORTE{$i}", 'monto_total' => $monto, 'status' => 'pagado', 'expires_at' => now()->addMinutes(25)]);
            MovimientoCaja::create(['ticket_id' => $t->id, 'tipo' => 'Ingreso', 'concepto' => 'PAGO', 'monto' => $monto, 'metodo_pago' => $metodo]);
        }
    }

    private function corte(): ?MovimientoCaja
    {
        return MovimientoCaja::estadoCaja()['cierre'];
    }

    public function test_la_cantidad_es_obligatoria_y_valida(): void
    {
        $this->turno();

        foreach ([[], ['efectivo_contado' => ''], ['efectivo_contado' => 'abc'], ['efectivo_contado' => -1], ['admin_password' => 'Clave1234']] as $datos) {
            $this->post('/caja/cerrar', $datos)->assertSessionHasErrors('efectivo_contado');
        }
        $this->assertTrue(MovimientoCaja::cajaAbierta());
    }

    public function test_si_coincide_cierra_sin_contrasena(): void
    {
        $this->turno();

        $this->post('/caja/cerrar', ['efectivo_contado' => '560.50'])->assertSessionHas('success');

        $this->assertFalse(MovimientoCaja::cajaAbierta());
        $this->assertSame('CIERRE DE CAJA CENTRAL - CORTE DEL DÍA', $this->corte()->concepto);
        $this->assertEquals(560.50, $this->corte()->monto);
    }

    public function test_si_no_coincide_no_cierra_ni_dice_la_diferencia(): void
    {
        $this->turno();

        $r = $this->from('/caja')->post('/caja/cerrar', ['efectivo_contado' => 510.50]);
        $r->assertSessionHas('corte', 'no_cuadra');
        $this->assertStringNotContainsString('50', session('error'));
        $this->assertTrue(MovimientoCaja::cajaAbierta());

        $this->get('/caja')->assertOk()->assertSee('"corte":"no_cuadra"', false)->assertSee('"contado":510.5', false);

        // Vuelve a contar, corrige y cierra sin contraseña
        $this->post('/caja/cerrar', ['efectivo_contado' => 560.50])->assertSessionHas('success');
        $this->assertFalse(MovimientoCaja::cajaAbierta());
    }

    public function test_la_contrasena_del_cajero_no_autoriza_y_la_del_administrador_si(): void
    {
        $this->turno();

        $this->post('/caja/cerrar', ['efectivo_contado' => 510.50, 'admin_password' => 'Cajero123'])->assertSessionHas('corte', 'clave');
        $this->assertTrue(MovimientoCaja::cajaAbierta());
        $this->assertNull(session()->getOldInput('admin_password'));

        $this->post('/caja/cerrar', ['efectivo_contado' => 510.50, 'admin_password' => 'Clave1234'])->assertSessionHas('warning');
        $this->assertFalse(MovimientoCaja::cajaAbierta());
        $this->assertEquals(510.50, $this->corte()->monto);
        $this->assertSame('CIERRE DE CAJA CENTRAL - CORTE DEL DÍA · FALTANTE $50.00 · AUTORIZÓ: PERSONAL PRUEBA', $this->corte()->concepto);
    }

    public function test_registra_el_sobrante(): void
    {
        $this->turno();

        $this->post('/caja/cerrar', ['efectivo_contado' => 560.51, 'admin_password' => 'Clave1234'])->assertSessionHas('warning');
        $this->assertStringContainsString('SOBRANTE $0.01', $this->corte()->concepto);
    }

    public function test_un_administrador_inactivo_no_autoriza(): void
    {
        $this->turno();
        $this->usuario(\App\Models\Rol::firstOrCreate(['nombre' => 'Administrador']), 'Inactivo123', 'Inactivo');

        $this->post('/caja/cerrar', ['efectivo_contado' => 1, 'admin_password' => 'Inactivo123'])->assertSessionHas('corte', 'clave');
        $this->assertTrue(MovimientoCaja::cajaAbierta());
    }

    public function test_limita_los_intentos_de_autorizacion_pero_deja_cerrar_si_cuadra(): void
    {
        $this->turno();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/caja/cerrar', ['efectivo_contado' => 1, 'admin_password' => 'mala'])->assertSessionHas('corte', 'clave');
        }
        $this->post('/caja/cerrar', ['efectivo_contado' => 1, 'admin_password' => 'Clave1234'])->assertSessionHas('corte', 'bloqueado');
        $this->assertTrue(MovimientoCaja::cajaAbierta());

        $this->post('/caja/cerrar', ['efectivo_contado' => 560.50])->assertSessionHas('success');
    }

    public function test_no_registra_dos_cortes(): void
    {
        $this->turno();

        $this->post('/caja/cerrar', ['efectivo_contado' => 560.50])->assertSessionHas('success');
        $this->post('/caja/cerrar', ['efectivo_contado' => 560.50])->assertSessionHas('error');
        $this->assertSame(1, MovimientoCaja::where('concepto', 'like', MovimientoCaja::PREFIJO_CIERRE . '%')->count());
    }
}
