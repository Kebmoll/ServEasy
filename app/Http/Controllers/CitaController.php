<?php

namespace App\Http\Controllers;

use App\Models\Cita;
use App\Models\Tecnico;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class CitaController extends Controller
{
    public function index(Request $request)
    {
        //?semana=2026-11-30 muestra esa semana; sin parámetro, la actual. startOfWeek() => lunes
        $lunes = $request->filled('semana')
            ? Carbon::parse($request->semana)->startOfWeek()
            : Carbon::now()->startOfWeek();

        //with() carga las relaciones de una vez y evita una consulta por cada cita
        $query = Cita::with(['cliente', 'tecnico.usuario'])
            ->whereBetween('inicio', [$lunes, $lunes->copy()->endOfWeek()])
            ->orderBy('inicio');

        if ($request->filled('tecnico')) {
            $query->where('tecnico_id', $request->tecnico);
        }

        //groupBy: arreglo con una llave por día ('2026-11-25' => citas de ese día), así la vista solo busca por fecha
        $citas = $query->get()->groupBy(fn ($cita) => $cita->inicio->toDateString());

        $tecnicos = Tecnico::with('usuario')->get();

        return view('citas.index', compact('lunes', 'citas', 'tecnicos'));
    }
}