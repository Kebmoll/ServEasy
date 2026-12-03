@extends('layouts.app')

@section('contenido')
    <h2 class="fw-bold mb-4">Editar cliente</h2>
    <div class="card shadow-sm border-0" style="max-width: 600px;">
        <div class="card-body">
            <form action="{{ route('clientes.update', $cliente) }}" method="POST" data-titulo="Guardar cambios" data-validar data-confirmar="Se actualizarán los datos del cliente." data-boton="Guardar" data-tipo="normal">
                @csrf
                @method('PUT')
                @include('clientes._form')
            </form>
        </div>
    </div>
@endsection