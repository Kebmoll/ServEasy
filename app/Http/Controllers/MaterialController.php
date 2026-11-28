<?php

namespace App\Http\Controllers;

use App\Models\Material;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MaterialController extends Controller
{
    //reglas comunes a crear y editar; el stock solo se captura al crear
    private function reglas(): array
    {
        return [
            'nombre' => 'required|string|max:100',
            'categoria' => 'required|string|max:50',
            'tipo' => 'required|in:material,herramienta',
            'unidad' => ['required', Rule::in(Material::UNIDADES)],
            'costo_unitario' => 'required|numeric|min:0',
            'stock_minimo' => 'required|numeric|min:0',
        ];
    }

    public function index(Request $request)
    {
        $query = Material::query();

        if ($request->filled('buscar')) {
            $query->where('nombre', 'like', '%' . $request->buscar . '%');
        }

        if ($request->filled('tipo')) {
            $query->where('tipo', $request->tipo);
        }

        //whereColumn compara dos columnas de la misma fila (stock contra su propio mínimo)
        if ($request->estado === 'bajo') {
            $query->where('tipo', 'material')->whereColumn('stock', '<', 'stock_minimo');
        } elseif ($request->estado === 'ok') {
            $query->where(fn ($q) => $q->where('tipo', 'herramienta')->orWhereColumn('stock', '>=', 'stock_minimo'));
        }

        $materiales = $query->orderBy('nombre')->paginate(10);

        //las tarjetas se calculan sobre todo el inventario, no sobre lo filtrado
        $resumen = [
            'total' => Material::count(),
            'bajo' => Material::where('tipo', 'material')->whereColumn('stock', '<', 'stock_minimo')->count(),
            //COALESCE: si no hay artículos, SUM da null y se convierte en 0
            'valor' => Material::where('tipo', 'material')->selectRaw('COALESCE(SUM(stock * costo_unitario), 0) as valor')->value('valor'),
        ];

        return view('inventario.index', compact('materiales', 'resumen'));
    }

    public function create()
    {
        return view('inventario.create');
    }

    public function store(Request $request)
    {
        //+ operador de arreglos: agrega la regla del stock solo en este método
        Material::create($request->validate($this->reglas() + ['stock' => 'required|numeric|min:0']));

        return redirect()->route('inventario.index')->with('exito', 'Artículo creado correctamente.');
    }

    public function edit(Material $material)
    {
        return view('inventario.edit', compact('material'));
    }

    public function update(Request $request, Material $material)
    {
        $material->update($request->validate($this->reglas()));

        return redirect()->route('inventario.index')->with('exito', 'Artículo actualizado correctamente.');
    }

    //entrada de stock: suma la cantidad que llegó en una compra
    public function entrada(Request $request, Material $material)
    {
        //las herramientas no manejan stock, solo se registran como usadas
        abort_if($material->tipo === 'herramienta', 403);

        $datos = $request->validate(['cantidad' => 'required|numeric|min:0.01']);

        //increment suma directo en la BD, sin leer y reescribir el valor (evita errores si hay dos cambios a la vez)
        $material->increment('stock', $datos['cantidad']);

        return redirect()->route('inventario.index')
            ->with('exito', "Entrada registrada: +{$datos['cantidad']} {$material->unidad} de {$material->nombre}.");
    }

    public function destroy(Material $material)
    {
        //un artículo ya usado en una orden no se borra: se perdería el historial de esa orden
        if ($material->usados()->exists()) {
            return back()->withErrors(['borrar' => 'No se puede eliminar: este artículo ya se usó en órdenes de servicio.']);
        }

        $material->delete();

        return redirect()->route('inventario.index')->with('exito', 'Artículo eliminado.');
    }
}