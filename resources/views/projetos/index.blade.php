@extends('layouts.base')
@section('titulo', 'Projetos')
@section('classe', 'largo')
@section('conteudo')
    @include('_mensagens')
    <p>
        @can('projetos.criar')<a class="botao" href="{{ route('projetos.create') }}">Novo projeto</a>@endcan
        <a href="{{ route('painel') }}">Painel</a> · <a href="{{ route('itens.index') }}">Itens</a>
    </p>
    <table>
        <thead><tr><th>Código</th><th>Projeto</th><th>Fase</th><th>Responsável</th></tr></thead>
        <tbody>
        @forelse ($projetos as $projeto)
            <tr>
                <td><a href="{{ route('projetos.show', $projeto) }}">{{ $projeto->codigo }}</a></td>
                <td>{{ $projeto->nome }}</td>
                <td>{{ $projeto->fase_atual }} · {{ $projeto->nomeDaFase() }}</td>
                <td>{{ $projeto->responsavel?->name ?? '-' }}</td>
            </tr>
        @empty
            <tr><td colspan="4">Nenhum projeto cadastrado.</td></tr>
        @endforelse
        </tbody>
    </table>
@endsection
