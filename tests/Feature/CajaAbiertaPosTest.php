<?php

namespace Tests\Feature;

use App\Models\MovimientoCaja;
use App\Models\ProductoInventario;
use App\Models\TicketVenta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\DatosDePrueba;
use Tests\TestCase;

/** Para generar tickets en el POS primero debe haber una caja abierta. */
class CajaAbiertaPosTest extends TestCase
{
    use RefreshDatabase, DatosDePrueba;

    private function generar(ProductoInventario $producto)
    {
        return $this->postJson('/pos/generar-ticket', ['carrito' => [['id' => $producto->id, 'cantidad' => 2]]]);
    }

    public function test_sin_caja_abierta_no_genera_ticket_ni_aparta_piezas(): void
    {
        $p = $this->producto(10);

        $this->actingAs($this->admin());
        $this->generar($p)->assertStatus(409)->assertJson(['status' => 'error', 'codigo' => 'caja_cerrada']);

        $this->assertSame(0, TicketVenta::count());
        $this->assertSame(10, ProductoInventario::conStock()->find($p->id)->stock_disponible);
    }

    public function test_con_caja_abierta_genera_y_despues_del_corte_ya_no(): void
    {
        $p = $this->producto(10);
        $this->actingAs($this->admin());

        $this->post('/caja/aperturar', ['monto_inicial' => 500])->assertSessionHas('success');
        $this->assertTrue(MovimientoCaja::cajaAbierta());
        $this->generar($p)->assertCreated();

        $this->post('/caja/cerrar', ['efectivo_contado' => 500])->assertSessionHas('success');
        $this->assertFalse(MovimientoCaja::cajaAbierta());
        $this->generar($p)->assertStatus(409);
        $this->assertSame(1, TicketVenta::count());

        $this->post('/caja/aperturar', ['monto_inicial' => 500])->assertSessionHas('success');
        $this->generar($p)->assertCreated();
    }

    public function test_un_ticket_pagado_se_entrega_aunque_la_caja_este_cerrada(): void
    {
        $p = $this->producto(10);
        $this->actingAs($this->admin());

        $this->post('/caja/aperturar', ['monto_inicial' => 0]);
        $id = $this->generar($p)->assertCreated()->json('ticket.id');
        $this->postJson("/caja/procesar-pago/{$id}", ['metodo_pago' => 'Efectivo'])->assertOk();
        $this->post('/caja/cerrar', ['efectivo_contado' => 40])->assertSessionHas('success');

        $this->postJson("/pos/marcar-entregado/{$id}")->assertOk();
        $this->assertSame(8, (int) $p->fresh()->stock_actual);
    }

    public function test_el_pos_sabe_si_la_caja_esta_abierta_y_enlaza_a_caja_solo_con_permiso(): void
    {
        $vendedor = $this->usuario($this->rol('Farmacia', ['POS' => ['ver', 'crear']]));
        $datos = function () {
            preg_match('~<script type="application/json" id="ps-datos">(.*?)</script>~s', $this->get('/pos')->assertOk()->getContent(), $m);

            return json_decode($m[1], true);
        };

        $this->actingAs($vendedor);
        $this->assertFalse($datos()['cajaAbierta']);
        $this->assertNull($datos()['url']['caja']);

        $this->actingAs($this->admin());
        $this->post('/caja/aperturar', ['monto_inicial' => 0]);
        $this->assertTrue($datos()['cajaAbierta']);
        $this->assertNotNull($datos()['url']['caja']);
    }
}
