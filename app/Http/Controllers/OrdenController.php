<?php

namespace App\Http\Controllers;

use App\Models\Cita;
use App\Models\Material;
use App\Models\MaterialUsado;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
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
        $orden->load('cita.cliente', 'cita.tecnico.usuario', 'fotos', 'materialesUsados.material');

        //lista para el select de "agregar material"
        $materiales = Material::orderBy('nombre')->get();

        //coordenadas de la dirección del servicio (null si la API falla o no la encuentra)
        $ubicacion = $orden->cita->latitud && $orden->cita->longitud
            ? ['lat' => $orden->cita->latitud, 'lon' => $orden->cita->longitud]
            : $this->ubicar($orden->cita->direccion);

        return view('ordenes.show', compact('orden', 'materiales', 'ubicacion'));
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
        //una orden cancelada ya devolvió su stock; reactivarla lo descontaría dos veces, por eso se bloquea
        if ($orden->estado_orden === 'cancelada' && $datos['estado_orden'] !== 'cancelada') {
            return back()->withErrors(['estado_orden' => 'Una orden cancelada no se puede reactivar.']);
        }

        //true solo en el momento en que pasa a cancelada (no si ya lo estaba)
        $cancelando = $datos['estado_orden'] === 'cancelada' && $orden->estado_orden !== 'cancelada';

        //transacción: o se guarda todo (orden, stock y total) o no se guarda nada
        DB::transaction(function () use ($orden, $datos, $cancelando) {
            $orden->update($datos);

            //al cancelar se devuelve el stock de los materiales (las herramientas nunca descontaron)
            if ($cancelando) {
                foreach ($orden->materialesUsados()->with('material')->get() as $usado) {
                    if ($usado->material->tipo === 'material') {
                        $usado->material->increment('stock', $usado->cantidad);
                    }
                }
            }

            $orden->recalcularTotal();
        });

        return redirect()->route('ordenes.show', $orden)->with('exito', 'Orden actualizada correctamente.');
    }

    //consume la API REST de Nominatim (OpenStreetMap): convierte una dirección en latitud y longitud
    private function ubicar(string $direccion): ?array
    {
        try {
            //Cache: la misma dirección se consulta una sola vez en 30 días (Nominatim pide no abusar)
            return Cache::remember('geo:' . md5($direccion), now()->addDays(30), function () use ($direccion) {
                //Nominatim exige un User-Agent que identifique la aplicación
                $respuesta = Http::timeout(5)
                    ->withHeaders(['User-Agent' => 'ServEasy-proyecto-escolar/1.0'])
                    ->get('https://nominatim.openstreetmap.org/search', [
                        'q' => $direccion,
                        'format' => 'json',
                        'limit' => 1,
                        'countrycodes' => 'mx',
                    ]);

                //json(0) toma el primer resultado; si no hay ninguno, queda null
                $lugar = $respuesta->json(0);

                return $lugar ? ['lat' => (float) $lugar['lat'], 'lon' => (float) $lugar['lon']] : null;
            });
        } catch (\Throwable $e) {
            //sin internet o API caída: la orden sigue funcionando, solo sin mapa
            return null;
        }
    }

    public function agregarMaterial(Request $request, OrdenServicio $orden)
    {
        Gate::authorize('update', $orden->cita);
        abort_if($orden->estado_orden === 'cancelada', 403);

        $datos = $request->validate([
            'material_id' => 'required|exists:materiales,id',
            'cantidad' => 'required|numeric|min:0.01',
        ]);

        $error = null;

        DB::transaction(function () use ($datos, $orden, &$error) {
            //lockForUpdate bloquea la fila: si dos técnicos piden lo mismo a la vez, no se descuenta de más
            $material = Material::lockForUpdate()->find($datos['material_id']);

            if ($material->tipo === 'material') {
                if ($material->stock < $datos['cantidad']) {
                    $error = "Stock insuficiente de {$material->nombre}: quedan {$material->stock} {$material->unidad}.";
                    return;
                }
                $material->decrement('stock', $datos['cantidad']);
            }

            $orden->materialesUsados()->create([
                'material_id' => $material->id,
                'cantidad' => $datos['cantidad'],
                //se congela el precio de hoy para que cambios futuros no alteren esta orden
                'costo_unitario_al_momento' => $material->costo_unitario,
            ]);

            $orden->recalcularTotal();
        });

        if ($error) {
            return back()->withErrors(['cantidad' => $error]);
        }

        return redirect()->route('ordenes.show', $orden)->with('exito', 'Material agregado.');
    }

    public function quitarMaterial(MaterialUsado $usado)
    {
        $orden = $usado->orden;
        Gate::authorize('update', $orden->cita);
        abort_if($orden->estado_orden === 'cancelada', 403);

        DB::transaction(function () use ($usado, $orden) {
            //se devuelve el stock solo si era material (las herramientas no descontaron)
            if ($usado->material->tipo === 'material') {
                $usado->material->increment('stock', $usado->cantidad);
            }

            $usado->delete();
            $orden->recalcularTotal();
        });

        return redirect()->route('ordenes.show', $orden)->with('exito', 'Material retirado y stock devuelto.');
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