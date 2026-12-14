@extends('layouts.base')
@section('titulo', 'Confirme sua senha')
@section('conteudo')
    @if ($errors->any())
        <p class="erro" role="alert">{{ $errors->first() }}</p>
    @endif
    <form method="POST" action="{{ route('password.confirm.store') }}">
        @csrf
        <label for="password">Senha</label>
        <input id="password" name="password" type="password" autocomplete="current-password" required autofocus>
        <button type="submit">Confirmar</button>
    </form>
@endsection
