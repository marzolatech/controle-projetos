@extends('layouts.base')
@section('titulo', 'Painel')
@section('conteudo')
    <p>Olá, {{ auth()->user()->name }}.
        @if (auth()->user()->empresa)
            Empresa: <strong>{{ auth()->user()->empresa->nome }}</strong>.
        @endif
        @if (auth()->user()->cargo)
            Cargo: <strong>{{ auth()->user()->cargo->nome }}</strong>.
        @endif
    </p>
    <p>O acesso está protegido por 2FA.</p>
    @if (auth()->user()->is_admin)
        <p><a class="botao" href="{{ route('admin.empresas.index') }}">Empresas e usuários</a></p>
    @endif
    @can('projetos.ver')
        <p><a class="botao" href="{{ route('projetos.index') }}">Projetos</a></p>
    @endcan
    @can('itens.ver')
        <p><a class="botao" href="{{ route('itens.index') }}">Itens e revisões</a></p>
    @endcan
    @can('usuarios.ver')
        <p><a class="botao" href="{{ route('equipe.index') }}">Equipe e cargos</a></p>
    @endcan
    @can('configuracoes.ver')
        <p><a class="botao" href="{{ route('configuracoes.segmentos.index') }}">Segmentos normativos</a></p>
    @endcan
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit">Sair</button>
    </form>
@endsection
