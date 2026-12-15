@extends('layouts.base')
@section('titulo', 'Nova senha')
@section('conteudo')
    @if ($errors->any())
        <p class="erro" role="alert">{{ $errors->first() }}</p>
    @endif
    <form method="POST" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <input type="hidden" name="email" value="{{ old('email', $email) }}">
        <p>Conta: <strong>{{ old('email', $email) }}</strong></p>
        <label for="password">Nova senha</label>
        <div class="campo">
            @include('layouts._icone', ['nome' => 'cadeado', 'tamanho' => 18])
            <input id="password" name="password" type="password" autocomplete="new-password" required autofocus>
            <button type="button" class="olho" data-alternar-senha="password" aria-pressed="false" aria-label="Mostrar a senha">
                @include('layouts._icone', ['nome' => 'olho', 'tamanho' => 18])
            </button>
        </div>
        <label for="password_confirmation">Repita a nova senha</label>
        <div class="campo">
            @include('layouts._icone', ['nome' => 'cadeado', 'tamanho' => 18])
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
        </div>
        <p><small>Mínimo de 14 caracteres, com maiúscula, minúscula, número e símbolo.</small></p>
        <button type="submit">Salvar nova senha</button>
    </form>
@endsection
