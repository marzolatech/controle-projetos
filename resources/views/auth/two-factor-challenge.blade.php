@extends('layouts.base')
@section('titulo', 'Verificação em dois fatores')
@section('conteudo')
    @if ($errors->any())
        <p class="erro" role="alert">{{ $errors->first() }}</p>
    @endif
    <form method="POST" action="{{ route('two-factor.login.store') }}">
        @csrf
        <label for="code">Código do aplicativo autenticador</label>
        <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" autofocus>
        <label for="recovery_code">Ou um código de recuperação</label>
        <input id="recovery_code" name="recovery_code" type="text" autocomplete="off">
        <button type="submit">Verificar</button>
    </form>
@endsection
