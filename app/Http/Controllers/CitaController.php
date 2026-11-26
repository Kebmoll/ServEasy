<?php

namespace App\Http\Controllers;

use App\Models\Cita;
use App\Models\Cliente;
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

    //las reglas y el guardado son iguales para crear y editar, por eso van juntos
    private function guardar(Request $request, ?Cita $cita = null)
    {
        $datos = $request->validate([
            'modo_cliente' => 'required|in:existente,nuevo',
            //required_if: solo se exige según el modo elegido en el modal
            'cliente_id' => 'required_if:modo_cliente,existente|nullable|exists:clientes,id',
            'cliente_nombre' => 'required_if:modo_cliente,nuevo|nullable|string|max:100',
            'cliente_telefono' => 'required_if:modo_cliente,nuevo|nullable|string|max:20',
            'tecnico_id' => 'required|exists:tecnicos,id',
            'tipo_servicio' => 'required|in:electrico,plomeria,mecanico',
            'inicio' => 'required|date',
            'fin' => 'required|date|after:inicio',
            'direccion' => 'required|string|max:255',
            'estado' => 'nullable|in:pendiente,en_proceso,completada',
        ]);

        //alta de cliente al vuelo: se crea y se usa su id para la cita
        if ($datos['modo_cliente'] === 'nuevo') {
            $datos['cliente_id'] = Cliente::create([
                'nombre' => $datos['cliente_nombre'],
                'telefono' => $datos['cliente_telefono'],
                'direccion' => $datos['direccion'],
            ])->id;
        }

        //se quitan los campos que no son columnas de citas
        $datos = collect($datos)->except(['modo_cliente', 'cliente_nombre', 'cliente_telefono'])->all();
        $datos['estado'] ??= 'pendiente';

        $cita ? $cita->update($datos) : Cita::create($datos);
    }

    public function store(Request $request)
    {
        $this->guardar($request);

        return redirect()->back()->with('exito', 'Cita agendada correctamente.');
    }

    public function update(Request $request, Cita $cita)
    {
        $this->guardar($request, $cita);

        return redirect()->back()->with('exito', 'Cita actualizada correctamente.');
    }
}