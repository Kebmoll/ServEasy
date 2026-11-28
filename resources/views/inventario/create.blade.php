@extends('layouts.app')

@section('contenido')
    <h2 class="fw-bold mb-4">Nuevo artículo</h2>
    <div class="card shadow-sm border-0" style="max-width: 600px;">
        <div class="card-body">
            <form action="{{ route('inventario.store') }}" method="POST">
                @csrf
                @include('inventario._form')
            </form>
        </div>
    </div>
@endsection