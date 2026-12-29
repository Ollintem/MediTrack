<?php

namespace App\Http\Controllers;

use App\Models\ProductoInventario;
use App\Models\TicketVenta;
use App\Models\MovimientoCaja;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class CajaController extends Controller
{
    /**
     * Muestra la pantalla principal de la Caja Central.
     */
    public function index()
    {
        $fechaHoy = today('America/Mexico_City');

        $estadoCaja = $this->obtenerEstadoCaja();
        $cajaAbierta = $estadoCaja['abierta'] ? $estadoCaja['apertura'] : null;

        // Sugerir el monto dejado en el último cierre
        $montoAnterior = $estadoCaja['cierre'] ? (float) $estadoCaja['cierre']->monto : 0.00;

        // Tickets pendientes de cobro
        $ticketsPendientes = TicketVenta::with(['paciente', 'detalles.producto' => ProductoInventario::cargarConStock()])
            ->where('status', 'pendiente')
            ->where('expires_at', '>', now('America/Mexico_City'))
            ->orderBy('created_at', 'desc')
            ->get();

        // Carga los cobros realizados durante la sesión actual (posteriores a la apertura)
        $cobrosHoy = collect();
        if ($cajaAbierta) {
            $cobrosHoy = MovimientoCaja::with(['ticket.paciente', 'ticket.detalles.producto' => ProductoInventario::cargarConStock()])
                ->where('tipo', 'Ingreso')
                ->whereNotNull('ticket_id')
                ->where('id', '>', $cajaAbierta->id)
                ->orderBy('created_at', 'desc')
                ->get();
        }

        // Desglose de totales del turno activo
        $totales = [
            'fondo_inicial' => $cajaAbierta ? (float) $cajaAbierta->monto : 0.00,
            'efectivo'      => (float) $cobrosHoy->where('metodo_pago', 'Efectivo')->sum('monto'),
            'tarjeta'       => (float) $cobrosHoy->where('metodo_pago', 'Tarjeta')->sum('monto'),
            'transferencia' => (float) $cobrosHoy->where('metodo_pago', 'Transferencia')->sum('monto'),
        ];

        $totales['total_ventas'] = $totales['efectivo'] + $totales['tarjeta'] + $totales['transferencia'];
        $totales['total_efectivo_en_caja'] = $totales['fondo_inicial'] + $totales['efectivo'];

        return view('caja.index', compact(
            'ticketsPendientes', 
            'cobrosHoy', 
            'cajaAbierta', 
            'totales', 
            'montoAnterior'
        ));
    }

    /**
     * Apertura la Caja Central del día/turno registrando el fondo inicial.
     */
    public function aperturar(Request $request)
    {
        $request->validate([
            'monto_inicial' => 'required|numeric|min:0',
        ], [
            'monto_inicial.required' => 'EL FONDO INICIAL ES OBLIGATORIO.',
            'monto_inicial.numeric'  => 'EL FONDO INICIAL DEBE SER UN NÚMERO.',
            'monto_inicial.min'      => 'EL FONDO INICIAL NO PUEDE SER NEGATIVO.',
        ]);

        if ($this->obtenerEstadoCaja()['abierta']) {
            return back()->with('error', 'LA CAJA YA SE ENCUENTRA APERTURADA Y ACTIVA.');
        }

        try {
            MovimientoCaja::create([
                'ticket_id'   => null,
                'user_id'     => Auth::id() ?? 1,
                'tipo'        => 'Ingreso',
                'concepto'    => 'APERTURA DE CAJA CENTRAL - FONDO INICIAL',
                'monto'       => $request->monto_inicial,
                'metodo_pago' => 'Efectivo',
            ]);
        } catch (\Exception $e) {
            report($e);
            return back()->withInput()->with('error', 'ERROR AL APERTURAR LA CAJA: ' . $e->getMessage());
        }

        return redirect()->route('caja.index')->with('success', 'CAJA APERTURADA CORRECTAMENTE.');
    }

    /** Intentos fallidos de autorización del corte antes de esperar, y segundos de espera. */
    private const MAX_INTENTOS_CORTE = 5;
    private const SEGUNDOS_BLOQUEO_CORTE = 300;

    /**
     * Cierre / Corte de Caja Central. El cajero captura el efectivo que entrega (fondo + cobros en efectivo):
     *  - si coincide con lo esperado, la caja se cierra sin contraseña;
     *  - si no coincide, solo se cierra con la contraseña de un administrador y la diferencia queda en el concepto.
     */
    public function cerrar(Request $request)
    {
        $request->validate([
            'efectivo_contado' => 'required|numeric|min:0|max:9999999999.99',
            'admin_password'   => 'nullable|string',
        ], [
            'efectivo_contado.required' => 'ESCRIBE EL EFECTIVO TOTAL QUE ENTREGAS.',
            'efectivo_contado.numeric'  => 'EL EFECTIVO ENTREGADO DEBE SER UN NÚMERO.',
            'efectivo_contado.min'      => 'EL EFECTIVO ENTREGADO NO PUEDE SER NEGATIVO.',
            'efectivo_contado.max'      => 'EL EFECTIVO ENTREGADO ES DEMASIADO GRANDE.',
        ]);

        $contado = round((float) $request->efectivo_contado, 2);

        try {
            $resultado = DB::transaction(function () use ($request, $contado) {
                // Bloquea la apertura del turno: dos cortes simultáneos no se registran dos veces
                $apertura = $this->obtenerEstadoCaja()['apertura'];
                if ($apertura) {
                    MovimientoCaja::whereKey($apertura->id)->lockForUpdate()->first();
                }
                if (!$this->obtenerEstadoCaja()['abierta']) {
                    return ['error' => 'LA CAJA NO SE ENCUENTRA APERTURADA.'];
                }

                $ventasEfectivo = MovimientoCaja::where('tipo', 'Ingreso')
                    ->whereNotNull('ticket_id')
                    ->where('metodo_pago', 'Efectivo')
                    ->where('id', '>', $apertura->id)
                    ->sum('monto');

                $esperado   = round((float) $apertura->monto + (float) $ventasEfectivo, 2);
                $diferencia = round($contado - $esperado, 2);
                $concepto   = MovimientoCaja::PREFIJO_CIERRE . ' - CORTE DEL DÍA';
                $detalle    = '';

                if ($diferencia != 0.0) {
                    $autorizacion = $this->autorizarDiferencia((string) $request->admin_password);
                    if (isset($autorizacion['corte'])) {
                        return $autorizacion;
                    }

                    $detalle = ($diferencia < 0 ? 'FALTANTE' : 'SOBRANTE') . ' $' . number_format(abs($diferencia), 2)
                        . ' · AUTORIZÓ: ' . Str::upper(Str::limit($autorizacion['admin']->nombre_completo, 100, ''));
                }

                MovimientoCaja::create([
                    'ticket_id'   => null,
                    'user_id'     => Auth::id() ?? 1,
                    'tipo'        => 'Egreso',
                    'concepto'    => $concepto . ($detalle ? " · {$detalle}" : ''),
                    'monto'       => $contado, // lo que realmente se entregó: es el fondo que se sugiere al abrir
                    'metodo_pago' => 'Efectivo',
                ]);

                return ['detalle' => $detalle];
            });
        } catch (\Exception $e) {
            report($e);
            return back()->withInput($request->only('efectivo_contado'))->with('error', 'ERROR AL CERRAR LA CAJA: ' . $e->getMessage());
        }

        if (isset($resultado['error'])) {
            // 'corte' reabre la ventana del corte con el motivo; la contraseña nunca se devuelve a la pantalla
            return back()->withInput($request->only('efectivo_contado'))
                ->with('error', $resultado['error'])
                ->with('corte', $resultado['corte'] ?? null);
        }

        return $resultado['detalle']
            ? redirect()->route('caja.index')->with('warning', "CAJA CERRADA CON {$resultado['detalle']}.")
            : redirect()->route('caja.index')->with('success', 'CORTE Y CIERRE DE CAJA REALIZADO CORRECTAMENTE. LA CAJA CUADRÓ.');
    }

    /**
     * El efectivo no coincide: busca al administrador activo dueño de la contraseña.
     * No se dice de cuánto es la diferencia, para que el cajero vuelva a contar.
     *
     * @return array{admin: User}|array{corte: string, error: string}
     */
    private function autorizarDiferencia(string $password): array
    {
        if ($password === '') {
            return ['corte' => 'no_cuadra', 'error' => 'EL EFECTIVO NO COINCIDE CON EL ESPERADO. CUENTA DE NUEVO O PIDE AUTORIZACIÓN A UN ADMINISTRADOR.'];
        }

        $llave = 'corte-caja|' . Auth::id();
        if (RateLimiter::tooManyAttempts($llave, self::MAX_INTENTOS_CORTE)) {
            $minutos = (int) ceil(RateLimiter::availableIn($llave) / 60);
            return ['corte' => 'bloqueado', 'error' => "DEMASIADOS INTENTOS DE AUTORIZACIÓN. ESPERA {$minutos} MIN."];
        }

        $admin = User::with(['rol', 'personal'])->get()
            ->first(fn (User $u) => $u->tieneAccesoTotal() && !$u->estaInactivo() && Hash::check($password, $u->password));

        if (!$admin) {
            RateLimiter::hit($llave, self::SEGUNDOS_BLOQUEO_CORTE);
            return ['corte' => 'clave', 'error' => 'LA CONTRASEÑA NO ES DE UN ADMINISTRADOR ACTIVO.'];
        }

        RateLimiter::clear($llave);

        return ['admin' => $admin];
    }

    /**
     * Busca un ticket por su folio desde el lector de código de barras.
     */
    public function buscarPorCodigo(string $codigo)
    {
        $codigo = strtoupper(str_replace("'", '-', trim($codigo)));

        $ticket = TicketVenta::with(['paciente', 'detalles.producto' => ProductoInventario::cargarConStock()])
            ->where('codigo_ticket', $codigo)
            ->first();

        if (!$ticket) {
            return response()->json([
                'status'  => 'error',
                'message' => "NO EXISTE UN TICKET CON EL FOLIO {$codigo}.",
            ], 404);
        }

        $ticket->vencerSiCorresponde();

        $mensajes = [
            'pagado'    => 'ESTE TICKET YA FUE PAGADO (PENDIENTE DE ENTREGA EN FARMACIA).',
            'entregado' => 'ESTE TICKET YA FUE PAGADO Y ENTREGADO.',
            'expirado'  => 'EL TICKET HA EXPIRADO. REVALIDAR EN TERMINAL POS.',
        ];

        if ($ticket->status !== 'pendiente') {
            return response()->json([
                'status'  => 'error',
                'message' => $mensajes[$ticket->status] ?? 'ESTE TICKET YA FUE PROCESADO O CANCELADO.',
                'ticket'  => $ticket,
            ], 409);
        }

        return response()->json(['status' => 'success', 'ticket' => $ticket]);
    }

    /**
     * Registra el pago del ticket en la Caja Central.
     */
    public function procesarPago(Request $request, $id)
    {
        if (!$this->obtenerEstadoCaja()['abierta']) {
            return response()->json([
                'status'  => 'error',
                'message' => 'LA CAJA DEBE ESTAR APERTURADA PARA PROCESAR PAGOS.',
            ], 409);
        }

        $request->validate([
            'metodo_pago' => 'required|in:Efectivo,Tarjeta,Transferencia',
        ]);

        try {
            $resultado = DB::transaction(function () use ($request, $id) {
                $ticket = TicketVenta::with('detalles.producto')->lockForUpdate()->findOrFail($id);

                if ($ticket->vencerSiCorresponde()) {
                    return ['error' => 'EL TICKET HA EXPIRADO. REVALIDAR EN TERMINAL POS.'];
                }

                if ($ticket->status !== 'pendiente') {
                    return ['error' => 'ESTE TICKET YA FUE PROCESADO O CANCELADO.'];
                }

                // 1. Marcar como pagado
                $ticket->update(['status' => 'pagado']);

                // 2. Registrar el movimiento en la bitácora de Caja
                MovimientoCaja::create([
                    'ticket_id'   => $ticket->id,
                    'user_id'     => Auth::id() ?? 1,
                    'tipo'        => 'Ingreso',
                    'concepto'    => "PAGO DE TICKET DE FARMACIA: {$ticket->codigo_ticket}",
                    'monto'       => $ticket->monto_total,
                    'metodo_pago' => $request->metodo_pago,
                ]);

                return ['ticket' => $ticket->fresh(['paciente', 'detalles.producto' => ProductoInventario::cargarConStock()])];
            });

            if (isset($resultado['error'])) {
                return response()->json(['status' => 'error', 'message' => $resultado['error']], 409);
            }

            return response()->json([
                'status'  => 'success',
                'message' => 'PAGO REGISTRADO CORRECTAMENTE. TICKET LISTO PARA SURTIR EN FARMACIA/POS.',
                'ticket'  => $resultado['ticket'],
            ]);

        } catch (\Exception $e) {
            report($e);
            return response()->json([
                'status'  => 'error',
                'message' => 'ERROR AL PROCESAR EL COBRO.' . (config('app.debug') ? ' ' . $e->getMessage() : ''),
            ], 500);
        }
    }

    private function obtenerEstadoCaja(): array
    {
        return MovimientoCaja::estadoCaja();
    }
}