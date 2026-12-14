@extends('layouts.base')
@section('titulo', $projeto->codigo.' · '.$projeto->nome)
@section('classe', 'largo')
@section('conteudo')
    @include('_mensagens')
    <p><a href="{{ route('projetos.index') }}">Projetos</a>
        @can('projetos.editar') · <a href="{{ route('projetos.edit', $projeto) }}">Editar</a>@endcan</p>
    @if ($projeto->descricao)<p>{{ $projeto->descricao }}</p>@endif
    <p>Responsável: {{ $projeto->responsavel?->name ?? '-' }}
        · Início previsto: {{ $projeto->inicio_previsto?->format('d/m/Y') ?? '-' }}
        · Fim previsto: {{ $projeto->fim_previsto?->format('d/m/Y') ?? '-' }}</p>

    <h2>Fase: {{ $projeto->fase_atual }} · {{ $projeto->nomeDaFase() }}</h2>
    <ol class="fases">
        @foreach (config('engenharia.fases') as $numero => $nome)
            <li @class(['atual' => $numero === $projeto->fase_atual, 'feita' => $numero < $projeto->fase_atual])>{{ $nome }}</li>
        @endforeach
    </ol>
    @can('projetos.aprovar_fase')
        <form method="POST" action="{{ route('projetos.portao', $projeto) }}">
            @csrf
            <label for="parecer">Parecer do portão
                @if ($modo === 'obrigatorio') (obrigatório) @elseif ($modo === 'aviso') (recomendado) @else (opcional) @endif
            </label>
            <textarea id="parecer" name="parecer" rows="3" maxlength="2000">{{ old('parecer') }}</textarea>
            <button type="submit" name="decisao" value="aprovar">Aprovar portão e avançar</button>
            <button type="submit" name="decisao" value="devolver" class="secundario">Devolver (exige parecer)</button>
        </form>
    @endcan

    <h3>Histórico de portões</h3>
    <table>
        <thead><tr><th>Quando</th><th>Decisão</th><th>Fases</th><th>Por</th><th>Parecer</th></tr></thead>
        <tbody>
        @forelse ($projeto->portoes as $portao)
            <tr>
                <td>{{ $portao->criado_em->timezone('America/Sao_Paulo')->format('d/m/Y H:i') }}</td>
                <td>{{ $portao->decisao === 'aprovado' ? 'Aprovado' : 'Devolvido' }}</td>
                <td>{{ $portao->de_fase }} → {{ $portao->para_fase }}</td>
                <td>{{ $portao->decididoPor?->name ?? '-' }}</td>
                <td>{{ $portao->parecer ?? '-' }}</td>
            </tr>
        @empty
            <tr><td colspan="5">Nenhum portão decidido ainda.</td></tr>
        @endforelse
        </tbody>
    </table>

    <h2>Itens do projeto</h2>
    <table>
        <thead><tr><th>Código</th><th>Descrição</th><th>Tipo</th><th>Vigente</th><th></th></tr></thead>
        <tbody>
        @forelse ($projeto->itens as $item)
            <tr>
                <td><a href="{{ route('itens.show', $item) }}">{{ $item->codigo }}</a></td>
                <td>{{ $item->descricao }}</td>
                <td>{{ $item->nomeDoTipo() }}</td>
                <td>{{ $item->revisoes->firstWhere('status', 'liberada')?->revisao ?? '-' }}</td>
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
            <tr><td colspan="5">Nenhum item vinculado.</td></tr>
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
                <button type="submit">Vincular</button>
            </form>
        @endif
    @endcan
    @can('itens.criar')
        <p><a href="{{ route('itens.create', ['projeto' => $projeto->id]) }}">Criar novo item neste projeto</a></p>
    @endcan
@endsection
