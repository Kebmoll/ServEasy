<?php

namespace App\Http\Controllers;

use App\Models\Cita;
use App\Models\OrdenFoto;
use App\Models\OrdenServicio;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class OrdenController extends Controller
{
    public function index(Request $request)
    {
        $query = OrdenServicio::with('cita.cliente', 'cita.tecnico.usuario')->orderByDesc('fecha');

        //un técnico solo ve las órdenes de sus citas
        if ($request->user()->rol === 'tecnico') {
            $query->whereHas('cita', fn ($q) => $q->where('tecnico_id', $request->user()->tecnico->id));
        }

        $ordenes = $query->paginate(10);

        return view('ordenes.index', compact('ordenes'));
    }

    //crea la orden de una cita, o abre la que ya existe (firstOrCreate evita duplicarla)
    public function store(Cita $cita)
    {
        //se reutiliza la regla de la cita: admin o el técnico dueño
        Gate::authorize('update', $cita);

        $orden = OrdenServicio::firstOrCreate(
            ['cita_id' => $cita->id],
            ['fecha' => $cita->inicio->toDateString()]
        );

        return redirect()->route('ordenes.show', $orden);
    }

    public function show(OrdenServicio $orden)
    {
        Gate::authorize('update', $orden->cita);

        //fotos se carga de una vez para la galería
        $orden->load('cita.cliente', 'cita.tecnico.usuario', 'fotos');

        return view('ordenes.show', compact('orden'));
    }

    public function update(Request $request, OrdenServicio $orden)
    {
        Gate::authorize('update', $orden->cita);

        $reglas = [
            'descripcion_trabajo' => 'nullable|string|max:2000',
            'mano_obra' => 'required|numeric|min:0',
            'estado_orden' => ['required', Rule::in(array_keys(OrdenServicio::ESTADOS))],
        ];

        //el vehículo solo se pide (y se valida) si el servicio de la cita es mecánico
        if ($orden->cita->tipo_servicio === 'mecanico') {
            $reglas += [
                'vehiculo_marca' => 'required|string|max:50',
                'vehiculo_modelo' => 'required|string|max:50',
                'vehiculo_anio' => 'required|digits:4',
                'vehiculo_placas' => 'required|string|max:15',
            ];
        }

        //validate solo devuelve los campos con regla, así que en otros servicios el vehículo se ignora
        $datos = $request->validate($reglas);

        //por ahora el total es solo la mano de obra; cuando existan los materiales usados se les suma aquí
        $datos['total'] = $datos['mano_obra'];

        $orden->update($datos);

        return redirect()->route('ordenes.show', $orden)->with('exito', 'Orden actualizada correctamente.');
    }

    public function subirFoto(Request $request, OrdenServicio $orden)
    {
        Gate::authorize('update', $orden->cita);

        //image: solo jpg, png, gif, bmp, svg o webp. max:2048 son 2 MB, igual al límite por defecto de PHP en XAMPP
        $request->validate([
            'tipo' => 'required|in:antes,despues',
            'foto' => 'required|image|max:2048',
        ]);

        //store() guarda en storage/app/public/ordenes con un nombre aleatorio y devuelve la ruta
        $ruta = $request->file('foto')->store('ordenes', 'public');

        $orden->fotos()->create(['tipo' => $request->tipo, 'ruta' => $ruta]);

        return redirect()->route('ordenes.show', $orden)->with('exito', 'Foto agregada correctamente.');
    }

    public function borrarFoto(OrdenFoto $foto)
    {
        Gate::authorize('update', $foto->orden->cita);

        //primero se borra el archivo del disco y luego el registro, para no dejar archivos huérfanos
        Storage::disk('public')->delete($foto->ruta);
        $foto->delete();

        return redirect()->route('ordenes.show', $foto->orden)->with('exito', 'Foto eliminada.');
    }
}