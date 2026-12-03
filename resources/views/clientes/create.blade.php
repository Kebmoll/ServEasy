@extends('layouts.app')

@section('contenido')
    <h2 class="fw-bold mb-4">Nuevo cliente</h2>
    <div class="card shadow-sm border-0" style="max-width: 600px;">
        <div class="card-body">
            <form action="{{ route('clientes.store') }}" method="POST" data-titulo="Crear cliente" data-validar data-confirmar="Se registrará el cliente nuevo." data-boton="Crear" data-tipo="normal">
                @csrf
                @include('clientes._form')
            </form>
        </div>
    </div>
@endsection