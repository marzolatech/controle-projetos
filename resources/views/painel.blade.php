@extends('layouts.base')
@section('titulo', 'Painel')
@section('conteudo')
    <p>Olá, {{ auth()->user()->name }}. O acesso está protegido por 2FA.</p>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit">Sair</button>
    </form>
@endsection
