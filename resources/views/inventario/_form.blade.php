{{--$material solo existe al editar; con isset el mismo form sirve para crear--}}
@php $m = $material ?? null; @endphp

<div class="mb-3">
    <label class="form-label">Nombre</label>
    <input type="text" name="nombre" value="{{ old('nombre', $m->nombre ?? '') }}" class="form-control @error('nombre') is-invalid @enderror">
    @error('nombre') <div class="invalid-feedback">{{ $message }}</div> @enderror
</div>

<div class="mb-3">
    <label class="form-label">Categoría</label>
    <input type="text" name="categoria" value="{{ old('categoria', $m->categoria ?? '') }}" class="form-control @error('categoria') is-invalid @enderror">
    @error('categoria') <div class="invalid-feedback">{{ $message }}</div> @enderror
</div>

<div class="row g-2 mb-3">
    <div class="col-md-6">
        <label class="form-label">Tipo de artículo</label>
        <select name="tipo" class="form-select">
            <option value="material" @selected(old('tipo', $m->tipo ?? '') === 'material')>Material (descuenta stock)</option>
            <option value="herramienta" @selected(old('tipo', $m->tipo ?? '') === 'herramienta')>Herramienta (solo se registra)</option>
        </select>
    </div>
    <div class="col-md-6">
        <label class="form-label">Unidad</label>
        <select name="unidad" class="form-select">
            @foreach (\App\Models\Material::UNIDADES as $u)
                <option value="{{ $u }}" @selected(old('unidad', $m->unidad ?? '') === $u)>{{ ucfirst($u) }}</option>
            @endforeach
        </select>
    </div>
</div>

<div class="row g-2 mb-4">
    <div class="col-md-4">
        <label class="form-label">Costo unitario ($)</label>
        <input type="number" step="0.01" min="0" name="costo_unitario" value="{{ old('costo_unitario', $m->costo_unitario ?? 0) }}" class="form-control @error('costo_unitario') is-invalid @enderror">
        @error('costo_unitario') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    {{--el stock solo se captura al crear; después cambia con órdenes y entradas--}}
    @if (!$m)
        <div class="col-md-4">
            <label class="form-label">Stock inicial</label>
            <input type="number" step="0.01" min="0" name="stock" value="{{ old('stock', 0) }}" class="form-control @error('stock') is-invalid @enderror">
            @error('stock') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    @endif

    <div class="col-md-4">
        <label class="form-label">Stock mínimo</label>
        <input type="number" step="0.01" min="0" name="stock_minimo" value="{{ old('stock_minimo', $m->stock_minimo ?? 0) }}" class="form-control @error('stock_minimo') is-invalid @enderror">
        @error('stock_minimo') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>

<button type="submit" class="btn btn-sv-verde">Guardar</button>
<a href="{{ route('inventario.index') }}" class="btn btn-outline-secondary">Cancelar</a>