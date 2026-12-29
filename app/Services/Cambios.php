<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Detecta si cambió algo en un módulo para que la pantalla abierta se actualice sola.
 *
 * Por cada tabla del módulo se toma COUNT(*), MAX(id) y MAX(updated_at): si alguien agrega, edita o borra
 * un registro, la "firma" cambia. Son consultas mínimas (no traen los datos).
 */
class Cambios
{
    /**
     * Módulo de pantalla => [permiso que se revisa, tablas que lo afectan].
     * La pantalla se recarga sola cuando cambian; si estás capturando algo, espera a que termines.
     * Cada pantalla puede decir que está ocupada con window.mtOcupado (p. ej. un formulario abierto)
     * o traer los datos nuevos sin recargar con window.mtRefrescar (POS, Caja y Consultas).
     */
    public const MODULOS = [
        'citas'         => ['Citas',         ['citas', 'pacientes', 'paciente_alergias', 'consultorios', 'personals']],
        'consultas'     => ['Consultas',     ['citas', 'consultas', 'signos_vitales', 'recetas', 'pacientes', 'paciente_alergias', 'paciente_condiciones', 'paciente_medicamentos', 'consultorios', 'personals']],
        'pacientes'     => ['Pacientes',     ['pacientes', 'paciente_alergias', 'paciente_condiciones', 'paciente_medicamentos', 'clinicas']],
        'recetas'       => ['Recetas',       ['recetas', 'receta_detalles', 'signos_vitales', 'pacientes', 'paciente_alergias', 'personals', 'productos_inventario', 'clinicas']],
        'pos'           => ['POS',           ['tickets_venta', 'ticket_detalles', 'productos_inventario', 'categorias_inventario', 'movimientos_caja', 'pacientes']],   // movimientos_caja: abrir o cerrar la caja
        'caja'          => ['Caja Central',  ['tickets_venta', 'ticket_detalles', 'movimientos_caja', 'pacientes']],
        'inventario'    => ['Inventario',    ['productos_inventario', 'categorias_inventario', 'movimientos_inventario', 'tickets_venta']],
        'proveedores'   => ['Proveedores',   ['proveedores']],
        'nomina'        => ['Personal',      ['periodos_nomina', 'recibos_nomina', 'recibo_extras', 'personals']],
        'personal'      => ['Personal',      ['personals', 'users', 'roles', 'citas']],
        'roles'         => ['Roles',         ['roles', 'permisos', 'modulos', 'users']],
        'reportes'      => ['Reportes',      ['movimientos_caja', 'movimientos_inventario', 'recibos_nomina', 'tickets_venta', 'ticket_detalles', 'productos_inventario']],
        'configuracion' => ['Configuración', ['clinicas', 'configuracions']],
        'bitacora'      => ['Bitácora',      ['bitacoras']],
    ];

    /**
     * Nombre de ruta => módulo. El orden importa: "personal.nomina.*" va antes que "personal.*".
     * El Dashboard y Consultorios no están: ya se actualizan solos con su propio mecanismo.
     */
    public const RUTAS = [
        'personal.nomina.*' => 'nomina',
        'nomina.*'          => 'nomina',
        'personal.*'        => 'personal',
        'citas.*'           => 'citas',
        'consultas.*'       => 'consultas',
        'pacientes.*'       => 'pacientes',
        'recetas.*'         => 'recetas',
        'pos.*'             => 'pos',
        'caja.*'            => 'caja',
        'inventario.*'      => 'inventario',
        'proveedores.*'     => 'proveedores',
        'roles.*'           => 'roles',
        'reportes.*'        => 'reportes',
        'configuracion.*'   => 'configuracion',
        'bitacora.*'        => 'bitacora',
    ];

    /** Módulo de la página actual (o null si no se vigila). */
    public static function moduloDeRuta(?string $ruta): ?string
    {
        if (!$ruta) {
            return null;
        }
        foreach (self::RUTAS as $patron => $modulo) {
            if (\Illuminate\Support\Str::is($patron, $ruta)) {
                return $modulo;
            }
        }

        return null;
    }

    /** Firma del módulo: cambia cuando cambia cualquier registro de sus tablas. */
    public static function firma(string $modulo): string
    {
        $partes = [];
        foreach (self::MODULOS[$modulo][1] as $tabla) {
            $fila = DB::table($tabla)->selectRaw('COUNT(*) as n, MAX(id) as i, MAX(updated_at) as u')->first();
            $partes[] = $tabla . ':' . $fila->n . ':' . $fila->i . ':' . $fila->u;
        }

        return md5(implode('|', $partes));
    }
}
