@extends('layouts.base')
@section('titulo', 'Itens')
@section('classe', 'largo')
@section('conteudo')
    @include('_mensagens')
    <p>
        @can('itens.criar')<a class="botao" href="{{ route('itens.create') }}">Novo item</a>@endcan
        <a href="{{ route('painel') }}">Painel</a> · <a href="{{ route('projetos.index') }}">Projetos</a>
    </p>
    <form method="GET" action="{{ route('itens.index') }}" class="busca">
        <input type="search" name="q" value="{{ $busca }}" placeholder="Buscar por código ou descrição" aria-label="Buscar">
        <select name="tipo" aria-label="Tipo">
            <option value="">Todos os tipos</option>
            @foreach (config('engenharia.tipos_item') as $valor => $rotulo)
                <option value="{{ $valor }}" @selected(request('tipo') === $valor)>{{ $rotulo }}</option>
            @endforeach
        </select>
        <button type="submit" class="secundario">Filtrar</button>
    </form>
    <table>
        <thead><tr><th>Código</th><th>Descrição</th><th>Tipo</th><th>Vigente</th><th>Em aberto</th></tr></thead>
        <tbody>
        @forelse ($itens as $item)
            @php($aberta = $item->revisoes->whereIn('status', ['rascunho', 'em_revisao'])->first())
            <tr>
                <td><a href="{{ route('itens.show', $item) }}">{{ $item->codigo }}</a></td>
                <td>{{ $item->descricao }}</td>
                <td>{{ $item->nomeDoTipo() }}</td>
                <td>{{ $item->revisoes->firstWhere('status', 'liberada')?->revisao ?? '-' }}</td>
                <td>{{ $aberta ? $aberta->revisao.' ('.$aberta->nomeDoStatus().')' : '-' }}</td>
            </tr>
        @empty
            <tr><td colspan="5">Nenhum item encontrado.</td></tr>
        @endforelse
        </tbody>
    </table>
@endsection
