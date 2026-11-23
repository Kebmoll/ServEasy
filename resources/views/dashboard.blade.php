@extends('layouts.app')

@section('contenido')

    <x-alerta tipo="success">¡Bienvenido al sistema, {{ auth()->user()->nombre }}!</x-alerta>
    <h2 class="fw-bold">Buenos días, {{ auth()->user()->nombre }}</h2>
    <p class="text-muted">{{ now()->translatedFormat('l d \d\e F \d\e Y') }}</p>

    <div class="row g-3 mt-2">
        <div class="col-md-4">
            <x-stat-card titulo="Citas de hoy" valor="5" color="azul" />
        </div>
        <div class="col-md-4">
            <x-stat-card titulo="Ingresos del mes" valor="$1,500" color="verde" />
        </div>
        <div class="col-md-4">
            <x-stat-card titulo="Por cobrar" valor="$1,700" color="rojo" />
        </div>
    </div>

@endsection