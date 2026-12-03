<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //validación de prueba: el modal de confirmación manda el formulario con este encabezado antes de abrirse.
        //Si los datos son válidos se responde "ok" y se corta aquí, sin que el controlador guarde nada;
        //si no lo son, validate() lanza el error 422 como siempre
        Request::macro('validate', function (array $rules, ...$params) {
            $datos = validator($this->all(), $rules, ...$params)->validate();

            if ($this->header('X-Solo-Validar')) {
                throw new HttpResponseException(response()->json(['ok' => true]));
            }

            return $datos;
        });
        // Un Gate es una pregunta general de sí/no de ningun modelo específico
        //"¿este usuario puede administrar técnicos?" y solo el rol
        //admin puede, nunca un técnico, sin importar sus permisos.
        Gate::define('gestionar-tecnicos', function ($usuario) {
            return $usuario->rol === 'admin';
        });
    }
}
