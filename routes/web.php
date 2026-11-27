<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\TecnicoController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\CitaController;
use App\Http\Controllers\OrdenController;

Route::get('/', function () {
    return view('welcome');
});

//guest--> solo para quien NO ha iniciado sesión; si ya entraste te redirige.
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'mostrarLogin'])->name('login');

    //throttle:5,1--> máximo 5 intentos de login por minuto, frena ataques de Fuerza Bruta
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1')
        ->name('login.attempt');
});

//auth--> exige sesión iniciada; si no hay redirige solo a /login.
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', function () {
        return view('dashboard');
    })->middleware('rol:admin');

    //resource genera las 7 index, create, store, edit, update, destroy, show.
    Route::resource('tecnicos', TecnicoController::class);

    //except('show'): no hay vista de detalle de cliente
    Route::resource('clientes', ClienteController::class)->except('show');

    Route::get('/calendario', [CitaController::class, 'index'])->name('calendario');

    Route::resource('citas', CitaController::class)->only(['store', 'update']);

    //una orden nace desde una cita (relación 1 a 1), por eso su store lleva el id de la cita
    Route::post('/citas/{cita}/orden', [OrdenController::class, 'store'])->name('ordenes.store');
    //parameters(): por defecto Laravel llamaría 'ordene' al singular de 'ordenes'
    Route::resource('ordenes', OrdenController::class)->parameters(['ordenes' => 'orden'])->only(['index', 'show', 'update']);
    Route::post('/ordenes/{orden}/fotos', [OrdenController::class, 'subirFoto'])->name('ordenes.fotos.store');
    Route::delete('/fotos/{foto}', [OrdenController::class, 'borrarFoto'])->name('ordenes.fotos.destroy');

    Route::get('/citas/empalme', [CitaController::class, 'empalme'])->name('citas.empalme');
});