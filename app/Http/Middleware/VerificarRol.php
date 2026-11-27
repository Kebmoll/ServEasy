<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerificarRol
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    //...$roles recibe los roles de la ruta: 'rol:admin' o 'rol:admin,tecnico'
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        //si el rol del usuario no está en la lista, 403 antes de llegar al controlador
        abort_unless(in_array($request->user()->rol, $roles), 403);

        return $next($request);
    }
}
