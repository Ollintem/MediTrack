<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SignosVitales extends Model
{
    use HasFactory;

    protected $table = 'signos_vitales';

    protected $fillable = [
        'consulta_id',
        'receta_id',
        'paciente_id',
        'fecha_registro',
        'nivel_dolor',
        'notas',
        'pa_sistolica',
        'pa_diastolica',
        'frecuencia_cardiaca',
        'frecuencia_respiratoria',
        'temperatura',
        'saturacion_oxigeno',
        'peso_kg',
        'talla_cm',
        'imc',
        'glucosa_sangre',
    ];

    /** Valores posibles de cada signo [mínimo, máximo]: los usan Consultas y Recetas. */
    public const RANGOS = [
        'pa_sistolica'            => [40, 300],
        'pa_diastolica'           => [20, 200],
        'frecuencia_cardiaca'     => [20, 250],
        'frecuencia_respiratoria' => [4, 80],
        'temperatura'             => [30, 45],
        'saturacion_oxigeno'      => [50, 100],
        'peso_kg'                 => [0.5, 400],
        'talla_cm'                => [30, 250],
        'glucosa_sangre'          => [10, 900],
    ];

    /** Reglas de validación para los campos signos.* */
    public static function reglas(): array
    {
        $reglas = ['signos' => 'nullable|array'];
        foreach (self::RANGOS as $campo => [$min, $max]) {
            $reglas["signos.{$campo}"] = "nullable|numeric|between:{$min},{$max}";
        }

        return $reglas;
    }

    public static function calcularImc($peso, $talla): ?float
    {
        if (!$peso || !$talla) {
            return null;
        }
        $imc = round($peso / pow($talla / 100, 2), 1);

        return $imc <= 999.9 ? $imc : null; // más que eso no cabe en la columna (y no es un dato real)
    }

    /** Signos con valor, listos para mostrar en la receta: [['t' => 'Presión', 'v' => '120/80'], ...] */
    public function paraReceta(): array
    {
        $num = fn ($v) => $v === null ? null : rtrim(rtrim(number_format((float) $v, 1, '.', ''), '0'), '.');
        $lista = [];
        if ($this->pa_sistolica !== null || $this->pa_diastolica !== null) {
            $lista[] = ['t' => 'Presión', 'v' => ($num($this->pa_sistolica) ?? '—') . '/' . ($num($this->pa_diastolica) ?? '—')];
        }
        foreach ([
            'frecuencia_cardiaca'     => ['F. cardiaca', ' lpm'],
            'frecuencia_respiratoria' => ['F. respiratoria', ' rpm'],
            'temperatura'             => ['Temperatura', ' °C'],
            'saturacion_oxigeno'      => ['SpO2', ' %'],
            'peso_kg'                 => ['Peso', ' kg'],
            'talla_cm'                => ['Talla', ' cm'],
            'imc'                     => ['IMC', ''],
        ] as $campo => [$titulo, $unidad]) {
            if ($this->{$campo} !== null) {
                $lista[] = ['t' => $titulo, 'v' => $num($this->{$campo}) . $unidad];
            }
        }

        return $lista;
    }

    public function receta()
    {
        return $this->belongsTo(Receta::class, 'receta_id');
    }

    public function paciente()
    {
        return $this->belongsTo(Paciente::class, 'paciente_id');
    }

    public function consulta()
    {
        return $this->belongsTo(Consulta::class, 'consulta_id');
    }
}