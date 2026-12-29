<?php

namespace Tests\Feature;

use App\Models\Clinica;
use App\Models\Consulta;
use App\Models\Paciente;
use App\Models\Personal;
use App\Models\Receta;
use App\Models\SignosVitales;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\DatosDePrueba;
use Tests\TestCase;

/** Signos vitales y cédula en las recetas creadas desde el módulo de Recetas. */
class RecetaSignosCedulaTest extends TestCase
{
    use RefreshDatabase, DatosDePrueba;

    private function emitir(Paciente $p, Personal $m, array $extra = [])
    {
        return $this->postJson('/recetas', $extra + [
            'paciente_id' => $p->id, 'personal_id' => $m->id, 'diagnostico' => 'GRIPE',
            'medicamentos' => [['nombre' => 'PARACETAMOL']],
        ]);
    }

    /** El HTML del PDF con los datos que manda el controlador. */
    private function html(Receta $r): string
    {
        $html = '';
        \Illuminate\Support\Facades\View::composer('recetas.pdf', function ($v) use (&$html) {
            $html = view()->file(resource_path('views/recetas/pdf.blade.php'), $v->getData())->render();
        });
        $this->get("/recetas/{$r->id}/pdf")->assertOk()->assertHeader('content-type', 'application/pdf');

        return $html;
    }

    public function test_guarda_los_signos_ligados_a_la_receta_y_salen_al_imprimir(): void
    {
        $this->actingAs($this->admin());
        $p = $this->paciente();

        $this->emitir($p, $this->medico(), ['signos' => ['pa_sistolica' => 120, 'pa_diastolica' => 80, 'temperatura' => 36.6, 'peso_kg' => 70, 'talla_cm' => 170, 'frecuencia_cardiaca' => null]])
            ->assertCreated()
            ->assertJsonPath('receta.signos.0', ['t' => 'Presión', 'v' => '120/80']);

        $r = Receta::first();
        $s = SignosVitales::first();
        $this->assertSame([$r->id, $p->id, null], [$s->receta_id, $s->paciente_id, $s->consulta_id]);
        $this->assertEquals(24.2, $s->imc);

        $html = $this->html($r);
        foreach (['120/80', '36.6 °C', '70 kg', '170 cm', '24.2'] as $dato) {
            $this->assertStringContainsString($dato, $html);
        }
    }

    public function test_son_opcionales_y_no_se_imprimen_los_de_otra_fecha(): void
    {
        $this->actingAs($this->admin());
        $p = $this->paciente();
        SignosVitales::create(['paciente_id' => $p->id, 'fecha_registro' => now()->subMonths(3), 'pa_sistolica' => 199, 'pa_diastolica' => 99]);

        $this->emitir($p, $this->medico())->assertCreated()->assertJsonPath('receta.signos', []);

        $this->assertSame(1, SignosVitales::count());
        $this->assertStringNotContainsString('199/99', $this->html(Receta::first()));
    }

    public function test_rechaza_valores_imposibles_y_presion_incompleta(): void
    {
        $this->actingAs($this->admin());
        $p = $this->paciente();
        $m = $this->medico();

        $this->emitir($p, $m, ['signos' => ['temperatura' => 80]])->assertJsonValidationErrors('signos.temperatura');
        $this->emitir($p, $m, ['signos' => ['peso_kg' => 'abc']])->assertJsonValidationErrors('signos.peso_kg');
        $this->emitir($p, $m, ['signos' => ['pa_sistolica' => 120]])->assertJsonValidationErrors('signos.pa_diastolica');
        $this->assertSame(0, Receta::count());
    }

    public function test_la_receta_de_una_consulta_usa_los_signos_de_la_consulta(): void
    {
        $this->actingAs($this->admin());
        $cita = $this->cita();
        $c = Consulta::create(['cita_id' => $cita->id, 'paciente_id' => $cita->paciente_id, 'personal_id' => $cita->personal_id, 'fecha' => now(), 'estado' => 'Finalizada']);
        SignosVitales::create(['consulta_id' => $c->id, 'paciente_id' => $cita->paciente_id, 'fecha_registro' => now(), 'temperatura' => 38.5]);

        $this->get("/recetas?consulta_id={$c->id}")->assertOk()->assertSee('38.5', false);
        $this->emitir($cita->paciente, $cita->personal, ['consulta_id' => $c->id, 'signos' => ['temperatura' => 36]])
            ->assertCreated()->assertJsonPath('receta.signos.0.v', '38.5 °C');
        $this->assertSame(1, SignosVitales::count());
    }

    public function test_imprime_la_cedula_capturada_en_personal(): void
    {
        $this->actingAs($this->admin());
        $m = $this->medico();
        $m->update(['rut' => '12345678', 'numero_registro' => 'CED-ANTIGUA']);

        $this->emitir($this->paciente(), $m)->assertCreated()->assertJsonPath('receta.cedula', '12345678');

        $html = $this->html(Receta::first());
        $this->assertSame(2, substr_count($html, 'Cédula profesional: 12345678'));
        $this->assertStringNotContainsString('CED-ANTIGUA', $html);
    }

    public function test_sin_cedula_lo_dice_y_no_usa_la_de_quien_imprime(): void
    {
        $admin = $this->admin();
        $admin->personal->update(['rut' => '99999999']);
        $this->actingAs($admin);
        $this->emitir($this->paciente(), $this->medico())->assertCreated();
        $r = Receta::first();

        $this->assertStringContainsString('Cédula profesional: no registrada', $this->html($r));
        $r->update(['personal_id' => null]);
        $this->assertStringNotContainsString('99999999', $this->html($r));
    }

    public function test_al_borrar_la_receta_los_signos_quedan_en_el_historial(): void
    {
        $this->actingAs($this->admin());
        $this->emitir($this->paciente(), $this->medico(), ['signos' => ['temperatura' => 37]])->assertCreated();

        $this->deleteJson('/recetas/' . Receta::first()->id)->assertOk();
        $this->assertSame([1, null], [SignosVitales::count(), SignosVitales::first()->receta_id]);
    }
}
