@extends('layouts.app')

@section('contenido')

    <h2 class="fw-bold mb-4">Editar técnico</h2>

    <div class="card shadow-sm border-0" style="max-width: 600px;">
        <div class="card-body">
            <form action="{{ route('tecnicos.update', $tecnico) }}" method="POST" data-titulo="Guardar cambios" data-validar data-confirmar="Se actualizarán los datos del técnico." data-boton="Guardar" data-tipo="normal">
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label class="form-label">Nombre completo</label>
                    <input type="text" name="nombre" value="{{ old('nombre', $tecnico->usuario->nombre) }}"
                           class="form-control @error('nombre') is-invalid @enderror">
                    @error('nombre') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label">Especialidad</label>
                    <select name="especialidad" class="form-select @error('especialidad') is-invalid @enderror">
                        <option value="electricista" @selected(old('especialidad', $tecnico->especialidad) == 'electricista')>Electricista</option>
                        <option value="plomero" @selected(old('especialidad', $tecnico->especialidad) == 'plomero')>Plomero</option>
                        <option value="mecanico" @selected(old('especialidad', $tecnico->especialidad) == 'mecanico')>Mecánico</option>
                    </select>
                    @error('especialidad') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label">Teléfono</label>
                    <input type="text" name="telefono" value="{{ old('telefono', $tecnico->telefono) }}" class="form-control">
                </div>

                <div class="mb-3">
                    <label class="form-label">Correo</label>
                    <input type="email" name="correo" value="{{ old('correo', $tecnico->correo) }}" class="form-control">
                </div>

                <div class="mb-3">
                    <label class="form-label">Nueva contraseña <small class="text-muted">(dejar vacío para no cambiarla)</small></label>
                    <input type="password" name="password" autocomplete="new-password"
                        class="form-control @error('password') is-invalid @enderror">
                    @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="form-check mb-4">
                    <input type="checkbox" name="puede_agendar" value="1" class="form-check-input" id="agendar"
                           @checked(old('puede_agendar', $tecnico->puede_agendar))>
                    <label class="form-check-label" for="agendar">Puede agendar citas</label>
                </div>

                <button type="submit" class="btn btn-sv-verde">Actualizar</button>
                <a href="{{ route('tecnicos.index') }}" class="btn btn-outline-secondary">Cancelar</a>
            </form>
        </div>
    </div>

@endsection