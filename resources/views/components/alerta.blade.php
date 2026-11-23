{{--
    Componente para mostrar mensajes de éxito o error
    'tipo' llega como prop, el texto del mensaje llega como contenido
    (slot), entre las etiquetas de apertura y cierre del componente
--}}
@props(['tipo' => 'info'])

<div class="alert alert-{{ $tipo }} alert-dismissible fade show" role="alert">
    {{ $slot }}
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>