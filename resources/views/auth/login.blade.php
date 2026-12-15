@extends('layouts.base')
@section('titulo', 'Acesso ao sistema')
@section('conteudo')
    @if (session('status'))
        <p class="aviso" role="status">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <p class="erro" role="alert">{{ $errors->first() }}</p>
    @endif
    <form method="POST" action="{{ route('login.store') }}">
        @csrf
        <label for="email">E-mail</label>
        <div class="campo">
            @include('layouts._icone', ['nome' => 'usuario', 'tamanho' => 18])
            <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="Digite seu e-mail corporativo" autocomplete="username" required autofocus>
        </div>
        <label for="password">Senha</label>
        <div class="campo">
            @include('layouts._icone', ['nome' => 'cadeado', 'tamanho' => 18])
            <input id="password" name="password" type="password" placeholder="Digite sua senha" autocomplete="current-password" required>
            <button type="button" class="olho" data-alternar-senha="password" aria-pressed="false" aria-label="Mostrar a senha">
                @include('layouts._icone', ['nome' => 'olho', 'tamanho' => 18])
            </button>
        </div>
        @if (config('seguranca.email_ativo'))
            <p class="esqueci"><a href="{{ route('password.request') }}">Esqueceu a senha?</a></p>
        @else
            <p class="esqueci"><a href="#" data-modal="ajuda-acesso">Esqueceu a senha?</a></p>
        @endif
        <button type="submit" class="entrar"><span>Entrar no sistema</span>@include('layouts._icone', ['nome' => 'chevron', 'tamanho' => 18])</button>
    </form>
    @include('auth._ajuda-acesso')
@endsection
