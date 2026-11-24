@extends('layouts.app')

@section('contenido')
    <h2 class="fw-bold mb-4">Editar cliente</h2>
    <div class="card shadow-sm border-0" style="max-width: 600px;">
        <div class="card-body">
            <form action="{{ route('clientes.update', $cliente) }}" method="POST">
                @csrf
                @method('PUT')
                @include('clientes._form')
            </form>
        </div>
    </div>
@endsection