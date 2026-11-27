<?php

namespace App\Policies;

use App\Models\Cita;
use App\Models\Usuario;
use Illuminate\Auth\Access\Response;

class CitaPolicy
{
    //crear: admin siempre; técnico solo si tiene el permiso puede_agendar
    public function create(Usuario $usuario): bool
    {
        return $usuario->rol === 'admin' || (bool) $usuario->tecnico?->puede_agendar;
    }

    //editar: admin siempre; técnico solo sus propias citas
    public function update(Usuario $usuario, Cita $cita): bool
    {
        return $usuario->rol === 'admin' || $usuario->tecnico?->id === $cita->tecnico_id;
    }
}
