@extends('layouts.app')

@section('contenido')
    <h2 class="fw-bold mb-4">Editar artículo</h2>
    <div class="card shadow-sm border-0" style="max-width: 600px;">
        <div class="card-body">
            <form action="{{ route('inventario.update', $material) }}" method="POST" data-titulo="Guardar cambios" data-validar data-confirmar="Se actualizarán los datos del artículo." data-boton="Guardar" data-tipo="normal">
                @csrf
                @method('PUT')
                @include('inventario._form')
            </form>
        </div>
    </div>
@endsection