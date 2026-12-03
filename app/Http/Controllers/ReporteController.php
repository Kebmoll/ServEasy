<?php

namespace App\Http\Controllers;

use Barryvdh\DomPDF\Facade\Pdf;
use App\Exports\ReporteExport;
use Maatwebsite\Excel\Facades\Excel;

use App\Models\Cita;
use App\Models\Pago;
use App\Models\OrdenServicio;
use App\Models\Tecnico;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ReporteController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'desde' => 'nullable|date',
            'hasta' => 'nullable|date|after_or_equal:desde',
        ]);

        //sin filtro, el mes actual (mismo criterio que el dashboard)
        $desde = $request->filled('desde') ? Carbon::parse($request->desde)->startOfDay() : now()->startOfMonth();
        $hasta = $request->filled('hasta') ? Carbon::parse($request->hasta)->endOfDay() : now()->endOfMonth();

        //'pagos.fecha' con el nombre de la tabla: las órdenes también tienen una columna 'fecha' y chocarían al hacer join
        $pagos = Pago::whereBetween('pagos.fecha', [$desde->toDateString(), $hasta->toDateString()]);
        $citas = Cita::whereBetween('inicio', [$desde, $hasta]);

        //1) ingresos del periodo, total y por método de pago
        $ingresosTotal = (clone $pagos)->sum('monto');
        $porMetodo = (clone $pagos)->selectRaw('metodo, SUM(monto) as total')->groupBy('metodo')->pluck('total', 'metodo');

        //2) servicios más pedidos: citas agrupadas por tipo, de mayor a menor
        $servicios = (clone $citas)->selectRaw('tipo_servicio, COUNT(*) as total')
            ->groupBy('tipo_servicio')->orderByDesc('total')->pluck('total', 'tipo_servicio');

        //3) por técnico: citas atendidas e ingresos (pagos -> orden -> cita -> técnico)
        $citasPorTecnico = (clone $citas)->selectRaw('tecnico_id, COUNT(*) as total')
            ->groupBy('tecnico_id')->pluck('total', 'tecnico_id');

        $ingresosPorTecnico = (clone $pagos)
            ->join('ordenes_servicio', 'ordenes_servicio.id', '=', 'pagos.orden_id')
            ->join('citas', 'citas.id', '=', 'ordenes_servicio.cita_id')
            ->selectRaw('citas.tecnico_id, SUM(pagos.monto) as total')
            ->groupBy('citas.tecnico_id')->pluck('total', 'tecnico_id');

        //?? 0: un técnico sin citas ni pagos en el periodo aparece con ceros
        $tecnicos = Tecnico::with('usuario')->get()->map(fn ($t) => [
            'nombre' => $t->usuario->nombre,
            'servicios' => $citasPorTecnico[$t->id] ?? 0,
            'ingresos' => $ingresosPorTecnico[$t->id] ?? 0,
        ])->sortByDesc('ingresos');

        //4) clientes con saldo pendiente: las órdenes con saldo se agrupan por cliente
        $deudores = OrdenServicio::conSaldoPendiente()
            ->groupBy(fn ($o) => $o->cita->cliente_id)
            ->map(fn ($ordenes) => [
                'cliente' => $ordenes->first()->cita->cliente,
                'ordenes' => $ordenes->count(),
                'saldo' => $ordenes->sum('saldo_calculado'),
            ])
            ->sortByDesc('saldo');

        $datos = compact('desde', 'hasta', 'ingresosTotal', 'porMetodo', 'servicios', 'tecnicos', 'deudores');

        //?formato=pdf descarga este mismo reporte (mismos datos y filtros) como PDF
        if ($request->formato === 'pdf') {
            return Pdf::loadView('reportes.pdf', $datos)->download('reporte-serveasy-' . now()->format('Y-m-d') . '.pdf');
        }

        //?formato=excel descarga los mismos datos como libro .xlsx, una hoja por reporte
        if ($request->formato === 'excel') {
            return Excel::download(new ReporteExport($datos), 'reporte-serveasy-' . now()->format('Y-m-d') . '.xlsx');
        }

        return view('reportes.index', $datos);
    }
}