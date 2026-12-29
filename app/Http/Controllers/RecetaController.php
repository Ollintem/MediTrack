<?php

namespace App\Http\Controllers;

use App\Models\Receta;
use App\Models\RecetaDetalle;
use App\Models\Paciente;
use App\Models\Personal;
use App\Models\Modulo;
use App\Models\Consulta;
use App\Models\Clinica;       // Modelo de Clinica importado
use App\Models\Configuracion;  // Modelo de Configuracion importado
use App\Models\ProductoInventario;
use App\Models\SignosVitales;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Barryvdh\DomPDF\Facade\Pdf;

class RecetaController extends Controller
{
    public function index(Request $request)
    {
        // Si se llega desde una consulta finalizada (/recetas?consulta_id=ID), se prepara la receta con sus datos
        $prefill = $this->prefillDesdeConsulta($request);

        // Si esa consulta ya tiene receta, no se abre otra vez el formulario (evita duplicados al recargar)
        if ($prefill && Schema::hasColumn('recetas', 'consulta_id')) {
            $existente = Receta::where('consulta_id', $prefill['consulta_id'])->first();
            if ($existente) {
                return redirect()->route('recetas.index')
                    ->with('success', 'Esta consulta ya tiene la receta #' . str_pad($existente->id, 5, '0', STR_PAD_LEFT) . '.');
            }
        }

        $recetas = Receta::with(['detalles', 'paciente.alergias', 'personal'])
            ->orderBy('created_at', 'desc')
            ->get();

        $pacientes = Paciente::with('alergias')->get();
        $modulos = Modulo::all();

        // Carga de datos de la clínica y configuraciones globales
        $clinica = Clinica::first();
        $config = Configuracion::pluck('valor', 'clave')->toArray();

        $doctores = Personal::whereHas('usuario.rol', function ($query) {
            $query->whereIn(DB::raw('LOWER(nombre)'), ['doctor', 'médico', 'medico', 'doc']);
        })->get();

        if ($doctores->isEmpty()) {
            $doctores = Personal::all();
        }

        $signos = $this->signosDe($recetas);

        // Datos que consume la vista (lista, hoja de receta y formulario)
        $datosRecetas = [
            'recetas'   => $recetas->map(fn ($r) => $this->presentar($r, $signos[$r->id] ?? null))->values(),
            'pacientes' => $pacientes->map(fn ($p) => [
                'id'       => $p->id,
                'nombre'   => $p->nombre ?: 'Paciente',
                'curp'     => $p->rut,
                'edad'     => $this->edad($p),
                'alergias' => $p->alergias->pluck('descripcion')->filter()->values(),
            ])->sortBy('nombre', SORT_NATURAL | SORT_FLAG_CASE)->values(),
            'medicos'   => $doctores->map(fn ($m) => [
                'id' => $m->id, 'nombre' => $m->nombre_completo, 'especialidad' => $m->especialidad_principal, 'cedula' => $m->cedula,
            ])->sortBy('nombre', SORT_NATURAL | SORT_FLAG_CASE)->values(),
            // Sugerencias de medicamentos tomadas del inventario
            'productos' => class_exists(ProductoInventario::class)
                ? ProductoInventario::query()->orderBy('nombre')->get(['id', 'nombre', 'stock_actual', 'estado'])
                    ->map(fn ($p) => ['nombre' => $p->nombre, 'stock' => (int) $p->stock_actual])->values()
                : [],
            'medicoActual' => auth()->user()->personal->id ?? null,
            'prefill'   => $prefill,
            'rangos'    => SignosVitales::RANGOS,
            'clinica'   => [
                'nombre'    => $clinica->nombre ?? ($config['nombre_clinica'] ?? 'MediTrack'),
                'direccion' => $clinica->direccion ?? null,
                'telefono'  => $clinica->telefono ?? null,
            ],
        ];

        return view('recetas.index', compact('recetas', 'pacientes', 'modulos', 'doctores', 'clinica', 'config', 'prefill', 'datosRecetas'));
    }

    /**
     * Las recetas se crean desde un modal en la pantalla principal; no existe una página "create".
     * Por compatibilidad, cualquier enlace viejo o guardado a /recetas/create lleva a esa pantalla
     * conservando los parámetros (por ejemplo ?consulta_id=5).
     */
    public function create(Request $request)
    {
        return redirect()->route('recetas.index', $request->query());
    }

    /**
     * Datos de una consulta para prellenar la receta: paciente, médico, diagnóstico (notas generales)
     * y un resumen de la exploración para tenerlo a la vista mientras se prescribe.
     */
    private function prefillDesdeConsulta(Request $request): ?array
    {
        if (!$request->filled('consulta_id')) {
            return null;
        }

        $consulta = Consulta::find($request->consulta_id);
        if (!$consulta) {
            return null;
        }

        // Un médico solo puede preparar recetas de sus propias consultas (el administrador, de todas)
        $user = auth()->user();
        $personalUsuario = $user->personal->id ?? null;
        $esAdmin = $user->tieneAccesoTotal();

        // Quien no es administrador solo ve SUS consultas; sin registro de personal no tiene consultas propias
        if (!$esAdmin && (!$personalUsuario || (int) $consulta->personal_id !== (int) $personalUsuario)) {
            return null;
        }

        $paciente = Paciente::find($consulta->paciente_id);
        $doctor = Personal::find($consulta->personal_id);

        $nombre = fn ($m) => $m
            ? ($m->nombre_completo ?? trim(($m->nombre ?? '') . ' ' . ($m->apellido ?? '')))
            : null;

        $etiquetas = [
            'exploracion_fisica' => 'Exploración física',
            'cabeza_cuello'      => 'Cabeza y cuello',
            'torax'              => 'Tórax',
            'abdomen'            => 'Abdomen',
            'extremidades'       => 'Extremidades',
            'piel_faneras'       => 'Piel y faneras',
            'neurologico'        => 'Neurológico',
        ];

        $resumen = [];
        foreach ($etiquetas as $campo => $etiqueta) {
            $texto = trim((string) ($consulta->{$campo} ?? ''));
            if ($texto !== '') {
                $resumen[] = ['etiqueta' => $etiqueta, 'texto' => $texto];
            }
        }

        // Si la consulta ya tiene signos vitales, la receta usa esos (no se vuelven a pedir)
        $signos = SignosVitales::where('consulta_id', $consulta->id)->latest('id')->first();
        $lista = $signos ? $signos->paraReceta() : [];

        return [
            'signos'          => $lista ?: null,
            'consulta_id'     => $consulta->id,
            'paciente_id'     => $consulta->paciente_id,
            'paciente_nombre' => $nombre($paciente) ?: 'Paciente',
            'personal_id'     => $consulta->personal_id,
            'personal_nombre' => $doctor ? 'Dr. ' . $nombre($doctor) : null,
            'diagnostico'     => trim((string) ($consulta->notas_generales ?? '')),
            'fecha'           => $consulta->fecha ? Carbon::parse($consulta->fecha)->format('d/m/Y') : null,
            'resumen'         => $resumen,
        ];
    }

    public function store(Request $request)
    {
        $request->validate([
            'paciente_id' => 'required|exists:pacientes,id',
            'personal_id' => 'nullable|exists:personals,id',
            'diagnostico' => 'required|string|max:2000',
            'indicaciones_generales' => 'nullable|string|max:3000',
            'medicamentos' => 'required|array|min:1',
            'consulta_id' => 'nullable|integer|exists:consultas,id',
            // La presión lleva sus dos valores
            'signos.pa_sistolica'  => ['nullable', 'required_with:signos.pa_diastolica', 'numeric', 'between:' . implode(',', SignosVitales::RANGOS['pa_sistolica'])],
            'signos.pa_diastolica' => ['nullable', 'required_with:signos.pa_sistolica', 'numeric', 'between:' . implode(',', SignosVitales::RANGOS['pa_diastolica'])],
        ] + SignosVitales::reglas(), [
            'signos.*.between'       => 'Un signo vital está fuera del rango posible. Revísalo.',
            'signos.*.numeric'       => 'Los signos vitales deben ser números.',
            'signos.*.required_with' => 'Escribe los dos valores de la presión.',
            'paciente_id.required'  => 'Elige al paciente.',
            'diagnostico.required'  => 'Escribe el diagnóstico.',
            'medicamentos.required' => 'Agrega al menos un medicamento.',
            'medicamentos.min'      => 'Agrega al menos un medicamento.',
        ]);

        // Enlazar con una consulta: debe ser del mismo paciente y, si no es administrador, una consulta propia
        if ($request->filled('consulta_id')) {
            $consulta = Consulta::find($request->consulta_id);
            $user = auth()->user();
            $propia = $consulta && ($user->tieneAccesoTotal()
                || (int) $consulta->personal_id === (int) ($user->personal->id ?? 0));

            if (!$consulta || !$propia || (int) $consulta->paciente_id !== (int) $request->paciente_id) {
                $mensaje = 'Esa consulta no corresponde al paciente o no te pertenece.';
                return $request->wantsJson()
                    ? response()->json(['message' => $mensaje, 'errors' => ['consulta_id' => [$mensaje]]], 422)
                    : redirect()->route('recetas.index')->with('error', $mensaje);
            }
        }

        // Una consulta solo puede tener una receta
        if ($request->filled('consulta_id') && Schema::hasColumn('recetas', 'consulta_id')
            && Receta::where('consulta_id', $request->consulta_id)->exists()) {
            $mensaje = 'Esta consulta ya tiene una receta.';
            return $request->wantsJson()
                ? response()->json(['message' => $mensaje, 'errors' => ['consulta_id' => [$mensaje]]], 422)
                : redirect()->route('recetas.index')->with('error', $mensaje);
        }

        $personalId = $request->personal_id ?? (auth()->user()->personal->id ?? null);

        // Medicamentos normalizados (acepta renglones {nombre, dosis, ...} o arreglos paralelos)
        $renglones = $this->medicamentosDelRequest($request);

        $signos = collect((array) $request->input('signos', []))
            ->only(array_keys(SignosVitales::RANGOS))
            ->filter(fn ($v) => $v !== null && $v !== '');

        // Si la consulta ya tiene signos vitales, valen esos
        if ($signos->isNotEmpty() && $request->filled('consulta_id')
            && SignosVitales::where('consulta_id', $request->consulta_id)->exists()) {
            $signos = collect();
        }
        if ($signos->isNotEmpty() && !$this->signosPorReceta()) {
            throw ValidationException::withMessages(['signos' => 'Falta actualizar la base de datos para guardar signos vitales. Avisa al administrador (php artisan migrate).']);
        }

        // CONVERTIR A MAYÚSCULAS LOS CAMPOS INGRESADOS POR EL USUARIO
        // Receta y medicamentos se guardan juntos: si algo falla no queda una receta vacía
        $receta = DB::transaction(function () use ($request, $personalId, $renglones, $signos) {
            $receta = Receta::create([
                'paciente_id'            => $request->paciente_id,
                'personal_id'            => $personalId,
                'fecha_emision'          => now(),
                'diagnostico'            => mb_strtoupper($request->diagnostico, 'UTF-8'),
                'indicaciones_generales' => $request->indicaciones_generales ? mb_strtoupper($request->indicaciones_generales, 'UTF-8') : null,
            ]);

            // Enlaza la receta con la consulta de la que viene (requiere la columna consulta_id en recetas)
            if ($request->filled('consulta_id') && Schema::hasColumn('recetas', 'consulta_id')) {
                $receta->forceFill(['consulta_id' => $request->consulta_id])->save();
            }

            foreach ($renglones as $renglon) {
                $receta->detalles()->create($renglon);
            }

            if ($signos->isNotEmpty()) {
                SignosVitales::create($signos->all() + [
                    'receta_id'      => $receta->id,
                    'paciente_id'    => $receta->paciente_id,
                    'fecha_registro' => now(),
                    'imc'            => SignosVitales::calcularImc($signos['peso_kg'] ?? null, $signos['talla_cm'] ?? null),
                ]);
            }

            return $receta;
        });

        if ($request->wantsJson()) {
            $receta = $receta->fresh(['detalles', 'paciente.alergias', 'personal']);

            return response()->json([
                'message' => 'Receta emitida correctamente.',
                'receta'  => $this->presentar($receta, $this->signosDe(collect([$receta]))[$receta->id] ?? null),
            ], 201);
        }

        return redirect()->route('recetas.index')->with('success', 'Receta médica registrada correctamente.');
    }

    /**
     * Convierte los medicamentos del formulario en renglones listos para guardar (en MAYÚSCULAS).
     * Acepta dos formatos: medicamentos[i][nombre|dosis|frecuencia|duracion]
     * o arreglos paralelos medicamentos[i], dosis[i], frecuencias[i], duraciones[i].
     * Cualquier valor que no sea texto se rechaza con un error de validación (antes causaba un 500).
     */
    private function medicamentosDelRequest(Request $request): array
    {
        $texto = function ($valor, string $campo) {
            if ($valor === null || $valor === '') {
                return null;
            }
            if (!is_string($valor) && !is_numeric($valor)) {
                throw ValidationException::withMessages([$campo => 'Los datos del medicamento no son válidos.']);
            }
            $valor = trim((string) $valor);
            if (mb_strlen($valor) > 255) {
                throw ValidationException::withMessages([$campo => 'Cada dato del medicamento admite hasta 255 caracteres.']);
            }

            return $valor !== '' ? mb_strtoupper($valor, 'UTF-8') : null;
        };

        $renglones = [];
        foreach ((array) $request->input('medicamentos', []) as $i => $med) {
            if (is_array($med)) {
                $nombre     = $texto($med['nombre'] ?? null, "medicamentos.$i.nombre");
                $dosis      = $texto($med['dosis'] ?? null, "medicamentos.$i.dosis");
                $frecuencia = $texto($med['frecuencia'] ?? null, "medicamentos.$i.frecuencia");
                $duracion   = $texto($med['duracion'] ?? null, "medicamentos.$i.duracion");
            } else {
                $nombre     = $texto($med, "medicamentos.$i");
                $dosis      = $texto($request->input("dosis.$i"), "dosis.$i");
                $frecuencia = $texto($request->input("frecuencias.$i"), "frecuencias.$i");
                $duracion   = $texto($request->input("duraciones.$i"), "duraciones.$i");
            }

            if ($nombre) {
                $renglones[] = ['medicamento' => $nombre, 'dosis' => $dosis, 'frecuencia' => $frecuencia, 'duracion' => $duracion];
            }
        }

        if (!$renglones) {
            throw ValidationException::withMessages(['medicamentos' => 'Agrega al menos un medicamento.']);
        }

        return $renglones;
    }

    /** ¿Ya existe la columna que liga los signos vitales con la receta? (migración 2026_12_29) */
    private function signosPorReceta(): bool
    {
        return Schema::hasColumn('signos_vitales', 'receta_id');
    }

    /**
     * Signos vitales de cada receta: los capturados al emitirla o, si no hay, los de su consulta.
     * Nunca los de otra fecha del paciente: la receta debe decir lo que se midió para ella.
     *
     * @return array<int, SignosVitales> por id de receta
     */
    private function signosDe($recetas): array
    {
        $propios = $this->signosPorReceta()
            ? SignosVitales::whereIn('receta_id', $recetas->pluck('id'))->orderBy('id')->get()->keyBy('receta_id')
            : collect();
        $deConsulta = SignosVitales::whereIn('consulta_id', $recetas->pluck('consulta_id')->filter())->orderBy('id')->get()->keyBy('consulta_id');

        $mapa = [];
        foreach ($recetas as $r) {
            $s = $propios->get($r->id) ?: ($r->consulta_id ? $deConsulta->get($r->consulta_id) : null);
            if ($s) {
                $mapa[$r->id] = $s;
            }
        }

        return $mapa;
    }

    /** Datos de una receta para la vista. */
    private function presentar(Receta $r, ?SignosVitales $signos = null): array
    {
        $p = $r->paciente;
        $m = $r->personal;

        return [
            'id'           => $r->id,
            'folio'        => str_pad($r->id, 5, '0', STR_PAD_LEFT),
            'fecha'        => Carbon::parse($r->fecha_emision ?? $r->created_at)->format('Y-m-d'),
            'hora'         => $r->created_at ? $r->created_at->format('H:i') : null,
            'paciente_id'  => $r->paciente_id,
            'paciente'     => $p?->nombre ?: 'Paciente',
            'edad'         => $p ? $this->edad($p) : null,
            'alergias'     => $p ? $p->alergias->pluck('descripcion')->filter()->values() : [],
            'personal_id'  => $r->personal_id,
            'medico'       => $m?->nombre_completo,
            'cedula'       => $m?->cedula,
            'signos'       => $signos ? $signos->paraReceta() : [],
            'diagnostico'  => $r->diagnostico,
            'indicaciones' => $r->indicaciones_generales,
            'consulta_id'  => $r->consulta_id ?? null,
            'detalles'     => $r->detalles->map(fn ($d) => [
                'medicamento' => $d->medicamento, 'dosis' => $d->dosis, 'frecuencia' => $d->frecuencia, 'duracion' => $d->duracion,
            ])->values(),
            'pdf'          => route('recetas.pdf', $r->id),
        ];
    }

    private function edad($p): ?int
    {
        try {
            return $p && $p->fecha_nacimiento ? Carbon::parse($p->fecha_nacimiento)->age : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function pdf($id)
    {
        $receta = Receta::with(['detalles', 'paciente.alergias', 'personal'])->findOrFail($id);

        $signos = $this->signosDe(collect([$receta]))[$receta->id] ?? null;

        // Obtener la información de la clínica y configuraciones globales
        $clinica = Clinica::first();
        $config = Configuracion::pluck('valor', 'clave')->toArray();

        // Enviar $clinica y $config a la vista de PDF
        $pdf = Pdf::loadView('recetas.pdf', compact('receta', 'clinica', 'config', 'signos'));
        return $pdf->stream('Receta-N' . str_pad($receta->id, 5, '0', STR_PAD_LEFT) . '.pdf');
    }

    public function destroy($id)
    {
        $receta = Receta::findOrFail($id);

        // Se borran juntos: si falla la receta no se pierden sus medicamentos
        DB::transaction(function () use ($receta) {
            $receta->detalles()->delete();
            $receta->delete();
        });

        return response()->json([
            'success' => true,
            'message' => 'La receta ha sido eliminada del sistema.'
        ]);
    }
}