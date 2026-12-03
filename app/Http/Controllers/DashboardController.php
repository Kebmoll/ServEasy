<?php

namespace App\Http\Controllers;

use App\Models\Cita;
use App\Models\Material;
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

        //agenda de hoy ordenada por hora; with() carga las relaciones de una vez
        $agendaHoy = Cita::with('cliente', 'tecnico.usuario')->whereDate('inicio', today())->orderBy('inicio')->get();

        //las 5 órdenes abiertas más antiguas, que son las que más urgen
        $ordenesLista = OrdenServicio::with('cita.cliente')
            ->whereIn('estado_orden', ['cotizacion', 'confirmada', 'en_proceso'])
            ->orderBy('fecha')->take(5)->get();

        //materiales por debajo de su mínimo (las herramientas no cuentan)
        $stockBajo = Material::where('tipo', 'material')->whereColumn('stock', '<', 'stock_minimo')->orderBy('nombre')->take(5)->get();

        $ultimosPagos = Pago::with('orden.cita.cliente')->orderByDesc('fecha')->orderByDesc('id')->take(5)->get();

        //clientes distintos con saldo: mismo método que usa la tarjeta Por cobrar y el reporte
        $clientesConSaldo = OrdenServicio::conSaldoPendiente()->groupBy(fn ($o) => $o->cita->cliente_id)->count();

        return view('dashboard', compact(
            'citasHoyTotal', 'citasHoyCompletadas', 'ingresosMes', 'porCobrar', 'ordenesPendientes',
            'agendaHoy', 'ordenesLista', 'stockBajo', 'ultimosPagos', 'clientesConSaldo'
        ));
    }
}