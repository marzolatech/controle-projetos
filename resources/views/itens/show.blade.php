@extends('layouts.app')
@section('titulo', $item->codigo.' · '.$item->descricao)
@section('classe', 'largo')
@section('conteudo')
    @include('_mensagens')
    <p><a href="{{ route('itens.index') }}">Itens</a>
        @can('itens.editar') · <a href="{{ route('itens.edit', $item) }}">Editar cadastro</a>@endcan</p>
    <p>Tipo: {{ $item->nomeDoTipo() }} · Unidade: {{ $item->unidade }} · Controle: {{ config('engenharia.controles')[$item->controle] ?? $item->controle }}
        @if ($item->fabricante) · Fabricante: {{ $item->fabricante }} {{ $item->codigo_fabricante }}@endif</p>
    @if ($item->perfisValidos())
        <p>Perfis: {{ collect($item->perfisValidos())->map(fn ($p) => config("perfis.$p.nome"))->implode(', ') }}</p>
    @endif
    @if ($item->projetos->isNotEmpty())
        <p>Projetos: @foreach ($item->projetos as $projeto)<a href="{{ route('projetos.show', $projeto) }}">{{ $projeto->codigo }}</a>@if ($projeto->pivot->entregavel) (entregável)@endif @if (! $loop->last), @endif @endforeach</p>
    @endif
    @if ($item->observacoes)<p>{{ $item->observacoes }}</p>@endif

    <h2>Revisões</h2>
    <table>
        <thead><tr><th>Rev.</th><th>Situação</th><th>Mudança</th><th>Liberada por</th><th>Quando</th><th></th></tr></thead>
        <tbody>
        @foreach ($item->revisoes->sortByDesc('id') as $revisao)
            <tr>
                <td><a href="{{ route('itens.revisoes.show', [$item, $revisao->revisao]) }}">{{ $revisao->revisao }}</a></td>
                <td>{{ $revisao->nomeDoStatus() }}</td>
                <td>{{ \Illuminate\Support\Str::limit($revisao->descricao_mudanca, 60) }}</td>
                <td>{{ $revisao->liberadoPor?->name ?? '-' }}</td>
                <td>{{ $revisao->liberado_em?->timezone('America/Sao_Paulo')->format('d/m/Y H:i') ?? '-' }}</td>
                <td><a href="{{ route('itens.revisoes.show', [$item, $revisao->revisao]) }}">Abrir</a></td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <h2>Onde é usado</h2>
    @if ($ondeUsado->isEmpty())
        <p>Este item não está em nenhuma estrutura.</p>
    @else
        <table>
            <thead><tr><th>Montagem</th><th>Rev. da montagem</th><th>Situação</th><th>Rev. usada</th><th>Qtd.</th></tr></thead>
            <tbody>
            @foreach ($ondeUsado as $uso)
                <tr>
                    <td><a href="{{ route('itens.show', $uso->revisao->item) }}">{{ $uso->revisao->item->codigo }}</a> · {{ $uso->revisao->item->descricao }}</td>
                    <td><a href="{{ route('itens.revisoes.show', [$uso->revisao->item, $uso->revisao->revisao]) }}">{{ $uso->revisao->revisao }}</a></td>
                    <td>{{ $uso->revisao->nomeDoStatus() }}</td>
                    <td>{{ $uso->revisao_filha ?? 'vigente' }}</td>
                    <td>{{ $uso->quantidade === null ? 'conforme necessário' : rtrim(rtrim(number_format((float) $uso->quantidade, 4, ',', '.'), '0'), ',') }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif

    @can('itens.editar')
        @if (! $emAberto)
            <form method="POST" action="{{ route('itens.revisoes.nova', $item) }}">
                @csrf
                <label for="descricao_mudanca">Criar próxima revisão: o que vai mudar?</label>
                <input id="descricao_mudanca" name="descricao_mudanca" type="text" maxlength="2000">
                <button type="submit">Criar revisão em rascunho</button>
            </form>
        @else
            <p>Há uma revisão em aberto ({{ $emAberto->revisao }}: {{ $emAberto->nomeDoStatus() }}). Conclua-a antes de criar outra.</p>
        @endif
    @endcan
@endsection
