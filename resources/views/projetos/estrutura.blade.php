@extends('layouts.app')
@section('titulo', $projeto->codigo.' · '.$projeto->nome)
@section('classe', 'largo')
@section('trilho')
    @include('projetos._trilho', ['aba' => 'estrutura'])
@endsection
@section('conteudo')
    @include('_mensagens')
    <section class="painel-card">
    <h2 class="secao">Itens e estrutura</h2>
    <table>
        <thead><tr><th>Código</th><th>Descrição</th><th>Tipo</th><th>Vigente</th><th>Entregável</th><th></th></tr></thead>
        <tbody>
        @forelse ($projeto->itens as $item)
            <tr>
                <td><a href="{{ route('itens.show', $item) }}">{{ $item->codigo }}</a></td>
                <td>{{ $item->descricao }}</td>
                <td>{{ $item->nomeDoTipo() }}</td>
                <td>{{ $item->revisoes->firstWhere('status', 'liberada')?->revisao ?? '-' }}</td>
                <td>
                    @can('projetos.editar')
                        <form method="POST" action="{{ route('projetos.itens.entregavel', [$projeto, $item]) }}" class="linha">
                            @csrf @method('PUT')
                            <input type="hidden" name="entregavel" value="{{ $item->pivot->entregavel ? 0 : 1 }}">
                            <button type="submit" class="secundario">{{ $item->pivot->entregavel ? 'Sim · desmarcar' : 'Não · marcar' }}</button>
                        </form>
                    @else
                        {{ $item->pivot->entregavel ? 'Sim' : 'Não' }}
                    @endcan
                </td>
                <td>
                    @can('projetos.editar')
                        <form method="POST" action="{{ route('projetos.itens.desvincular', [$projeto, $item]) }}" class="linha">
                            @csrf @method('DELETE')
                            <button type="submit" class="secundario">Remover</button>
                        </form>
                    @endcan
                </td>
            </tr>
        @empty
            <tr><td colspan="6">Nenhum item vinculado.</td></tr>
        @endforelse
        </tbody>
    </table>
    @can('projetos.editar')
        @if ($disponiveis->isNotEmpty())
            <form method="POST" action="{{ route('projetos.itens.vincular', $projeto) }}">
                @csrf
                <label for="item_id">Vincular item existente</label>
                <select id="item_id" name="item_id">
                    @foreach ($disponiveis as $item)
                        <option value="{{ $item->id }}">{{ $item->codigo }} · {{ $item->descricao }}</option>
                    @endforeach
                </select>
                <label class="opcao"><input type="checkbox" name="entregavel" value="1"> É um entregável do projeto</label>
                <button type="submit">Vincular</button>
            </form>
        @endif
    @endcan
    @can('itens.criar')
        <p><a href="{{ route('itens.create', ['projeto' => $projeto->id]) }}">Criar novo item neste projeto</a></p>
    @endcan
    </section>
@endsection
