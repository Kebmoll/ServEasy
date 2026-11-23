<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;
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
        // Un Gate es una pregunta general de sí/no de ningun modelo específico
        //"¿este usuario puede administrar técnicos?" y solo el rol
        //admin puede, nunca un técnico, sin importar sus permisos.
        Gate::define('gestionar-tecnicos', function ($usuario) {
            return $usuario->rol === 'admin';
        });
    }
}
