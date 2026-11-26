<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\TecnicoController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\CitaController;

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
    });

    //resource genera las 7 index, create, store, edit, update, destroy, show.
    Route::resource('tecnicos', TecnicoController::class);

    //except('show'): no hay vista de detalle de cliente
    Route::resource('clientes', ClienteController::class)->except('show');

    Route::get('/calendario', [CitaController::class, 'index'])->name('calendario');

    Route::resource('citas', CitaController::class)->only(['store', 'update']);
});