@if ($usuario->foto_path)
    <img class="avatar" src="{{ route('perfil.foto') }}?v={{ md5($usuario->foto_path) }}" alt="">
@else
    <span class="avatar" aria-hidden="true">{{ $usuario->iniciais() }}</span>
@endif
