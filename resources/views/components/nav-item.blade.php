{{--
    Componente de un solo renglón del menú lateral
    Recibe: icono, texto, url
    No necesita clase PHP porque es un componente anónimo, Laravel detecta sus props solo con @props
--}}
@props(['icono', 'texto', 'url'])

{{--request()->is() compara la URL actual con la ruta del link--}}
<a href="{{ $url }}"
   class="d-flex align-items-center gap-2 p-2 mb-1 {{ request()->is(ltrim($url, '/').'*') ? 'active' : '' }}">
    <i class="bi bi-{{ $icono }}"></i>
    <span>{{ $texto }}</span>
</a>