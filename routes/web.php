<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\TecnicoController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\CitaController;
use App\Http\Controllers\OrdenController;
use App\Http\Controllers\MaterialController;
use App\Http\Controllers\PagoController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ReporteController;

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

    Route::get('/dashboard', [DashboardController::class, 'index'])->middleware('rol:admin');
    Route::get('/reportes', [ReporteController::class, 'index'])->middleware('rol:admin');

    //resource genera las 7 index, create, store, edit, update, destroy, show.
    Route::resource('tecnicos', TecnicoController::class);

    //except('show'): no hay vista de detalle de cliente
    Route::resource('clientes', ClienteController::class)->except('show');

    //parameters(): la URL es /inventario pero el modelo se llama Material
    Route::resource('inventario', MaterialController::class)->parameters(['inventario' => 'material'])->except('show')->middleware('rol:admin');
    Route::post('/inventario/{material}/entrada', [MaterialController::class, 'entrada'])->name('inventario.entrada')->middleware('rol:admin');

    Route::get('/calendario', [CitaController::class, 'index'])->name('calendario');

    Route::resource('citas', CitaController::class)->only(['store', 'update']);

    //una orden nace desde una cita (relación 1 a 1), por eso su store lleva el id de la cita
    Route::post('/citas/{cita}/orden', [OrdenController::class, 'store'])->name('ordenes.store');
    //parameters(): por defecto Laravel llamaría 'ordene' al singular de 'ordenes'
    Route::resource('ordenes', OrdenController::class)->parameters(['ordenes' => 'orden'])->only(['index', 'show', 'update']);
    Route::post('/ordenes/{orden}/fotos', [OrdenController::class, 'subirFoto'])->name('ordenes.fotos.store');
    Route::delete('/fotos/{foto}', [OrdenController::class, 'borrarFoto'])->name('ordenes.fotos.destroy');
    Route::post('/ordenes/{orden}/materiales', [OrdenController::class, 'agregarMaterial'])->name('ordenes.materiales.store');
    Route::delete('/materiales-usados/{usado}', [OrdenController::class, 'quitarMaterial'])->name('ordenes.materiales.destroy');
    //cobros: solo admin
    Route::post('/ordenes/{orden}/pagos', [PagoController::class, 'store'])->name('pagos.store')->middleware('rol:admin');
    Route::delete('/pagos/{pago}', [PagoController::class, 'destroy'])->name('pagos.destroy')->middleware('rol:admin');

    Route::get('/citas/empalme', [CitaController::class, 'empalme'])->name('citas.empalme');
});