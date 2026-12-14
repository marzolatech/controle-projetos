@extends('layouts.base')
@section('titulo', 'Criar sua conta')
@section('conteudo')
    <p>Olá, {{ $convite->nome }}. Defina uma senha para <strong>{{ $convite->email }}</strong>
        ({{ $convite->empresa->nome }}). No primeiro acesso você ativará o 2FA.</p>
    @if ($errors->any())
        <p class="erro" role="alert">{{ $errors->first() }}</p>
    @endif
    <form method="POST" action="{{ route('convite.aceitar', $token) }}">
        @csrf
        <label for="password">Senha (mínimo 14 caracteres, com maiúscula, minúscula, número e símbolo)</label>
        <input id="password" name="password" type="password" autocomplete="new-password" required autofocus>
        <label for="password_confirmation">Repita a senha</label>
        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
        <button type="submit">Criar conta</button>
    </form>
@endsection
