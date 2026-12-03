<?php

namespace App\Http\Controllers;

use App\Models\Cita;
use App\Models\Cliente;
use App\Models\OrdenServicio;
use Illuminate\Support\Facades\Gate;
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

        //un técnico solo ve sus citas; el ?tecnico= de la URL solo lo usa el admin
        if ($request->user()->rol === 'tecnico') {
            $query->where('tecnico_id', $request->user()->tecnico->id);
        } elseif ($request->filled('tecnico')) {
            $query->where('tecnico_id', $request->tecnico);
        }

        //groupBy: arreglo con una llave por día ('2026-11-25' => citas de ese día), así la vista solo busca por fecha
        $citas = $query->get()->groupBy(fn ($cita) => $cita->inicio->toDateString());

        $tecnicos = Tecnico::with('usuario')->get();

        return view('citas.index', compact('lunes', 'citas', 'tecnicos'));
    }

    //responde en JSON si el técnico ya tiene una cita que se cruza con el horario pedido
    public function empalme(Request $request)
    {
        //dos horarios se cruzan si el existente empieza antes de que termine el nuevo
        //y termina después de que empieza el nuevo
        $choque = Cita::with('cliente')
            ->where('tecnico_id', $request->tecnico_id)
            ->where('inicio', '<', $request->fin)
            ->where('fin', '>', $request->inicio)
            //al editar, la cita no debe chocar consigo misma
            ->when($request->ignorar, fn ($q) => $q->where('id', '!=', $request->ignorar))
            ->first();

        if (!$choque) {
            return response()->json(['empalme' => false]);
        }

        return response()->json([
            'empalme' => true,
            'mensaje' => 'Este técnico ya tiene una cita con ' . $choque->cliente->nombre
                . ' de ' . $choque->inicio->format('H:i') . ' a ' . $choque->fin->format('H:i') . '.',
        ]);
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
            //vienen de los campos ocultos que llena el botón Buscar; null si la dirección se escribió a mano
            'latitud' => 'nullable|numeric|between:-90,90',
            'longitud' => 'nullable|numeric|between:-180,180',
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

        if ($cita) {
            $cita->update($datos);
            //la orden guarda la fecha del servicio; si la cita se reprograma, la orden se actualiza igual
            OrdenServicio::where('cita_id', $cita->id)->update(['fecha' => Carbon::parse($datos['inicio'])->toDateString()]);
        } else {
            Cita::create($datos);
        }
    }

    //si la petición viene del modal (fetch) se responde JSON; el mensaje se guarda en sesión y sale al recargar
    private function respuesta(Request $request, string $mensaje)
    {
        if ($request->wantsJson()) {
            session()->flash('exito', $mensaje);

            return response()->json(['ok' => true]);
        }

        return redirect()->back()->with('exito', $mensaje);
    }

    public function store(Request $request)
    {
        //Gate::authorize lanza 403 si la policy dice que no
        Gate::authorize('create', Cita::class);

        $this->guardar($request);

        return $this->respuesta($request, 'Cita agendada correctamente.');
    }

    public function update(Request $request, Cita $cita)
    {
        Gate::authorize('update', $cita);

        $this->guardar($request, $cita);

        return $this->respuesta($request, 'Cita actualizada correctamente.');
    }
}