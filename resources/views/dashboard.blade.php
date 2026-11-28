@extends('layouts.app')

@section('contenido')

    <x-alerta tipo="success">¡Bienvenido al sistema, {{ auth()->user()->nombre }}!</x-alerta>
    <h2 class="fw-bold">Buenos días, {{ auth()->user()->nombre }}</h2>
    <p class="text-muted">{{ now()->translatedFormat('l d \d\e F \d\e Y') }}</p>

    <div class="row g-3 mt-2">
        <div class="col-md-3">
            <x-stat-card titulo="Citas de hoy" :valor="$citasHoyTotal" color="azul"
                :detalle="$citasHoyCompletadas . ' completadas, ' . ($citasHoyTotal - $citasHoyCompletadas) . ' pendientes'" />
        </div>
        <div class="col-md-3">
            <x-stat-card titulo="Ingresos del mes" :valor="'$' . number_format($ingresosMes, 2)" color="verde" />
        </div>
        <div class="col-md-3">
            <x-stat-card titulo="Por cobrar" :valor="'$' . number_format($porCobrar, 2)" color="rojo" detalle="Órdenes completadas con saldo" />
        </div>
        <div class="col-md-3">
            <x-stat-card titulo="Órdenes pendientes" :valor="$ordenesPendientes" color="azul" detalle="Cotización, confirmada o en proceso" />
        </div>
    </div>

@endsection