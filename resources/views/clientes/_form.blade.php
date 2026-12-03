{{--el guion bajo significa que es parcial--}}
{{--$cliente solo existe al editar; con ?? null el mismo form sirve para crear--}}
@foreach (['nombre' => 'Nombre completo', 'telefono' => 'Teléfono', 'direccion' => 'Dirección del cliente (domicilio)'] as $campo => $etiqueta)
    <div class="mb-3">
        <label class="form-label">{{ $etiqueta }}</label>
        <input type="text" name="{{ $campo }}" value="{{ old($campo, $cliente->$campo ?? '') }}"
               class="form-control @error($campo) is-invalid @enderror">
        @error($campo) <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
@endforeach

<div class="mb-4">
    <label class="form-label">Notas</label>
    <textarea name="notas" rows="3" class="form-control @error('notas') is-invalid @enderror">{{ old('notas', $cliente->notas ?? '') }}</textarea>
    @error('notas') <div class="invalid-feedback">{{ $message }}</div> @enderror
</div>

<button type="submit" class="btn btn-sv-verde">Guardar</button>
<a href="{{ route('clientes.index') }}" class="btn btn-outline-secondary">Cancelar</a>