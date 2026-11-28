<?php

namespace App\Http\Controllers;

use App\Models\Cita;
use App\Models\OrdenServicio;
use App\Models\Pago;

class DashboardController extends Controller
{
    public function index()
    {
        //whereDate compara solo la fecha, sin importar la hora de la cita
        $citasHoy = Cita::whereDate('inicio', today());
        $citasHoyTotal = (clone $citasHoy)->count();
        $citasHoyCompletadas = (clone $citasHoy)->where('estado', 'completada')->count();

        $ingresosMes = Pago::whereBetween('fecha', [now()->startOfMonth(), now()->endOfMonth()])->sum('monto');

        $porCobrar = OrdenServicio::totalPorCobrar();

        $ordenesPendientes = OrdenServicio::whereIn('estado_orden', ['cotizacion', 'confirmada', 'en_proceso'])->count();

        return view('dashboard', compact(
            'citasHoyTotal', 'citasHoyCompletadas', 'ingresosMes', 'porCobrar', 'ordenesPendientes'
        ));
    }
}