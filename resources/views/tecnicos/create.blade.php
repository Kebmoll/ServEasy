@extends('layouts.app')

@section('contenido')

    <h2 class="fw-bold mb-4">Nuevo técnico</h2>

    <div class="card shadow-sm border-0" style="max-width: 600px;">
        <div class="card-body">
            <form action="{{ route('tecnicos.store') }}" method="POST" data-titulo="Crear técnico" data-validar data-confirmar="Se creará el técnico con acceso al sistema." data-boton="Crear" data-tipo="normal">
                @csrf

                <div class="mb-3">
                    <label class="form-label">Nombre completo</label>
                    {{--old('nombre') recupera lo que el usuario había escrito si la validación falló--}}
                    <input type="text" name="nombre" value="{{ old('nombre') }}"
                           class="form-control @error('nombre') is-invalid @enderror">
                    {{--@error muestra el mensaje de validación específico de este campo--}}
                    @error('nombre') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label">Usuario (para iniciar sesión)</label>
                    <input type="text" name="usuario" value="{{ old('usuario') }}"
                           class="form-control @error('usuario') is-invalid @enderror">
                    @error('usuario') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label">Contraseña</label>
                    <input type="password" name="password"
                           class="form-control @error('password') is-invalid @enderror">
                    @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label">Especialidad</label>
                    <select name="especialidad" class="form-select @error('especialidad') is-invalid @enderror">
                        <option value="">Selecciona una opción</option>
                        <option value="electricista" @selected(old('especialidad') == 'electricista')>Electricista</option>
                        <option value="plomero" @selected(old('especialidad') == 'plomero')>Plomero</option>
                        <option value="mecanico" @selected(old('especialidad') == 'mecanico')>Mecánico</option>
                    </select>
                    @error('especialidad') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label">Teléfono</label>
                    <input type="text" name="telefono" value="{{ old('telefono') }}" class="form-control">
                </div>

                <div class="mb-3">
                    <label class="form-label">Correo</label>
                    <input type="email" name="correo" value="{{ old('correo') }}" class="form-control">
                </div>

                <div class="form-check mb-4">
                    <input type="checkbox" name="puede_agendar" value="1" class="form-check-input" id="agendar">
                    <label class="form-check-label" for="agendar">Puede agendar citas</label>
                </div>

                <button type="submit" class="btn btn-sv-verde">Guardar</button>
                <a href="{{ route('tecnicos.index') }}" class="btn btn-outline-secondary">Cancelar</a>
            </form>
        </div>
    </div>

@endsection