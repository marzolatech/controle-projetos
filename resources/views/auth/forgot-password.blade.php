@extends('layouts.base')
@section('titulo', 'Recuperar senha')
@section('conteudo')
    @if (session('status'))
        <p class="aviso" role="status">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <p class="erro" role="alert">{{ $errors->first() }}</p>
    @endif
    <p>Informe o e-mail da sua conta. Se ele estiver cadastrado, enviaremos um link para definir uma nova senha.</p>
    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <label for="email">E-mail</label>
        <div class="campo">
            @include('layouts._icone', ['nome' => 'usuario', 'tamanho' => 18])
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
        </div>
        <button type="submit">Enviar link</button>
    </form>
    <p class="esqueci"><a href="#" data-modal="ajuda-acesso">Não recebi o e-mail ou perdi o autenticador</a> · <a href="{{ route('login') }}">Voltar ao login</a></p>
    @include('auth._ajuda-acesso')
@endsection
