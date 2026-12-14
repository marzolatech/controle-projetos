@extends('layouts.base')
@section('titulo', 'Painel')
@section('conteudo')
    <p>Olá, {{ auth()->user()->name }}.
        @if (auth()->user()->empresa)
            Empresa: <strong>{{ auth()->user()->empresa->nome }}</strong>.
        @endif
    </p>
    <p>O acesso está protegido por 2FA.</p>
    @if (auth()->user()->is_admin)
        <p><a class="botao" href="{{ route('admin.empresas.index') }}">Empresas e usuários</a></p>
    @endif
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit">Sair</button>
    </form>
@endsection
