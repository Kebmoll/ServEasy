<?php

namespace App\Http\Controllers;

use App\Models\Tecnico;
use App\Models\Usuario;
use Illuminate\Support\Facades\Gate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class TecnicoController extends Controller
{
    public function index(Request $request)
    {
        //trae el usuario de cada técnico en una sola consulta extra
        $query = Tecnico::with('usuario');

        //filtro por especialidad solo si el usuario lo mandó.
        if ($request->filled('especialidad')) {
            $query->where('especialidad', $request->especialidad);
        }

        
        //búsqueda por nombre: whereHas filtra por una columna de la tabla usuarios
        if ($request->filled('buscar')) {
            $query->whereHas('usuario', fn ($q) => $q->where('nombre', 'like', '%' . $request->buscar . '%'));
        }

        //lista blanca: solo se ordena por estas columnas
        $orden = in_array($request->orden, ['nombre', 'especialidad']) ? $request->orden : 'created_at';
        $dir = $request->dir === 'asc' ? 'asc' : 'desc';

        if ($orden === 'nombre') {
            //nombre dentro de usuarios, se hace join
            $query->join('usuarios', 'usuarios.id', '=', 'tecnicos.usuario_id')
                ->select('tecnicos.*')
                ->orderBy('usuarios.nombre', $dir);
        } else {
            //orderBy + paginate porque paginate() ya trae su orden si no se especifica
            //asi siempre se ordene por nombre del técnico (vía el usuario)
            $query->orderBy($orden, $dir);
        }

        $tecnicos = $query->paginate(10);

        return view('tecnicos.index', compact('tecnicos'));
    }

    public function create()
    {
        //abort_if corta la ejecución con un error 403 si el Gate regresa false
        abort_if(Gate::denies('gestionar-tecnicos'), 403);

        return view('tecnicos.create');
    }

    public function store(Request $request)
    {
        abort_if(Gate::denies('gestionar-tecnicos'), 403);    

        //validación
        $datos = $request->validate([
            'nombre' => 'required|string|max:100',
            'usuario' => 'required|string|max:50|unique:usuarios,usuario',
            'password' => 'required|string|min:6',
            'especialidad' => 'required|in:electricista,plomero,mecanico',
            'telefono' => 'nullable|string|max:20',
            'correo' => 'nullable|email|max:100',
            'puede_agendar' => 'nullable|boolean',
        ]);

        //se crea la cuenta de usuario (login), luego el técnico
        $usuario = Usuario::create([
            'nombre' => $datos['nombre'],
            'usuario' => $datos['usuario'],
            'password' => $datos['password'],
            'rol' => 'tecnico',
            'activo' => true,
        ]);

        Tecnico::create([
            'usuario_id' => $usuario->id,
            'especialidad' => $datos['especialidad'],
            'telefono' => $datos['telefono'] ?? null,
            'correo' => $datos['correo'] ?? null,
            //checkbox: si no viene marcado el navegador no lo manda.
            'puede_agendar' => $request->has('puede_agendar'),
        ]);

        return redirect()->route('tecnicos.index')->with('exito', 'Técnico creado correctamente.');
    }

    public function edit(Tecnico $tecnico)
    {
        abort_if(Gate::denies('gestionar-tecnicos'), 403);

        return view('tecnicos.edit', compact('tecnico'));
    }

    public function update(Request $request, Tecnico $tecnico)
    {
        abort_if(Gate::denies('gestionar-tecnicos'), 403);

        $datos = $request->validate([
            'nombre' => 'required|string|max:100',
            'especialidad' => 'required|in:electricista,plomero,mecanico',
            'telefono' => 'nullable|string|max:20',
            'correo' => 'nullable|email|max:100',
            'puede_agendar' => 'nullable|boolean',
            'password' => 'nullable|string|min:6',
        ]);

        $tecnico->usuario->update(['nombre' => $datos['nombre']]);

        //solo se cambia si el admin escribió algo
        if ($request->filled('password')) {
            $tecnico->usuario->update(['password' => $datos['password']]);
        }

        $tecnico->update([
            'especialidad' => $datos['especialidad'],
            'telefono' => $datos['telefono'] ?? null,
            'correo' => $datos['correo'] ?? null,
            'puede_agendar' => $request->has('puede_agendar'),
        ]);

        return redirect()->route('tecnicos.index')->with('exito', 'Técnico actualizado correctamente.');
    }

    public function destroy(Tecnico $tecnico)
    {
        abort_if(Gate::denies('gestionar-tecnicos'), 403);

        //no borra, alterna activo para conservar el historial de citas/órdenes
        $tecnico->usuario->update(['activo' => !$tecnico->usuario->activo]);

        $mensaje = $tecnico->usuario->activo ? 'Técnico reactivado.' : 'Técnico desactivado.';

        return redirect()->route('tecnicos.index')->with('exito', $mensaje);
    }
}