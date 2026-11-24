<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use Illuminate\Http\Request;

class ClienteController extends Controller
{
    //las mismas reglas para crear y editar en un solo lugar
    private function reglas(): array
    {
        return [
            'nombre' => 'required|string|max:100',
            'telefono' => 'required|string|max:20',
            'direccion' => 'nullable|string|max:255',
            'notas' => 'nullable|string|max:500',
        ];
    }

    public function index(Request $request)
    {
        $query = Cliente::query();

        //búsqueda por nombre o teléfono; el where agrupado evita romper otros filtros futuros
        if ($request->filled('buscar')) {
            $query->where(fn ($q) => $q
                ->where('nombre', 'like', '%' . $request->buscar . '%')
                ->orWhere('telefono', 'like', '%' . $request->buscar . '%'));
        }

        $clientes = $query->orderBy('nombre')->paginate(10);

        return view('clientes.index', compact('clientes'));
    }

    public function create()
    {
        return view('clientes.create');
    }

    public function store(Request $request)
    {
        Cliente::create($request->validate($this->reglas()));

        return redirect()->route('clientes.index')->with('exito', 'Cliente creado correctamente.');
    }

    //route model binding: busca el Cliente por el id de la URL
    public function edit(Cliente $cliente)
    {
        return view('clientes.edit', compact('cliente'));
    }

    public function update(Request $request, Cliente $cliente)
    {
        $cliente->update($request->validate($this->reglas()));

        return redirect()->route('clientes.index')->with('exito', 'Cliente actualizado correctamente.');
    }

    //no hay destroy: borrar un cliente arrastraría sus citas y órdenes
    //luego decido en el bloque ordenes
}