@extends('layouts.app')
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
    @if ($pendenciasDoPortao)
        <div class="painel-card" role="alert">
            <p class="secao">Avanço de fase retido por subprojetos</p>
            <ul>@foreach ($pendenciasDoPortao as $pendencia)<li>{{ $pendencia }}</li>@endforeach</ul>
            <p class="vazio">
                @if ($modo === 'obrigatorio') O segmento está obrigatório: o projeto só avança de fase quando os subprojetos atingirem a fase exigida.
                @elseif ($modo === 'aviso') O segmento está em aviso: avançar exige justificativa no parecer.
                @else O segmento está desligado: as pendências são apenas informativas. @endif
            </p>
        </div>
    @endif
    @can('projetos.aprovar_fase')
        <form method="POST" action="{{ route('projetos.fase', $projeto) }}">
            @csrf
            <label for="parecer">Parecer da aprovação de fase
                @if ($modo === 'obrigatorio') (obrigatório) @elseif ($modo === 'aviso') (recomendado) @else (opcional) @endif
            </label>
            <textarea id="parecer" name="parecer" rows="3" maxlength="2000">{{ old('parecer') }}</textarea>
            <button type="submit" name="decisao" value="aprovar">Aprovar e avançar de fase</button>
            <button type="submit" name="decisao" value="devolver" class="secundario">Devolver (exige parecer)</button>
        </form>
    @endcan

    <h3>Histórico de aprovações de fase</h3>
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
            <tr><td colspan="5">Nenhuma aprovação de fase registrada ainda.</td></tr>
        @endforelse
        </tbody>
    </table>

    <h2>Subprojetos exigidos</h2>
    <table>
        <thead><tr><th>Subprojeto</th><th>Fase atual</th><th>Exigido para avançar</th><th>Situação</th><th></th></tr></thead>
        <tbody>
        @forelse ($projeto->vinculos as $vinculo)
            <tr>
                <td><a href="{{ route('projetos.show', $vinculo->subprojeto) }}">{{ $vinculo->subprojeto->codigo }}</a> · {{ $vinculo->subprojeto->nome }}</td>
                <td>{{ $vinculo->subprojeto->nomeDaFase() }}</td>
                <td>Entrar em "{{ $projeto->nomeDaFase($vinculo->para_fase_pai) }}" exige o subprojeto em "{{ $projeto->nomeDaFase($vinculo->fase_exigida) }}"</td>
                <td>@if ($vinculo->atendido()) <span class="status-ponto ok">Atendido</span> @else <span class="status-ponto">Pendente</span> @endif</td>
                <td>
                    @can('projetos.editar')
                        <form method="POST" action="{{ route('projetos.vinculos.remover', [$projeto, $vinculo->subprojeto]) }}" class="linha">
                            @csrf @method('DELETE')
                            <button type="submit" class="secundario">Remover</button>
                        </form>
                    @endcan
                </td>
            </tr>
        @empty
            <tr><td colspan="5">Este projeto não exige subprojetos.</td></tr>
        @endforelse
        </tbody>
    </table>
    @if ($projeto->vinculadoA->isNotEmpty())
        <p>Também é subprojeto de: @foreach ($projeto->vinculadoA as $v)<a href="{{ route('projetos.show', $v->projeto) }}">{{ $v->projeto->codigo }}</a>@if (! $loop->last), @endif @endforeach</p>
    @endif
    @can('projetos.editar')
        @if ($candidatos->isNotEmpty())
            <form method="POST" action="{{ route('projetos.vinculos.criar', $projeto) }}">
                @csrf
                <label for="subprojeto_id">Vincular subprojeto</label>
                <select id="subprojeto_id" name="subprojeto_id">
                    @foreach ($candidatos as $c)
                        <option value="{{ $c->id }}">{{ $c->codigo }} · {{ $c->nome }}</option>
                    @endforeach
                </select>
                <label for="para_fase_pai">Este projeto só entra na fase</label>
                <select id="para_fase_pai" name="para_fase_pai">
                    @foreach (config('engenharia.fases') as $n => $nome) @if ($n >= 1)<option value="{{ $n }}">{{ $n }} · {{ $nome }}</option>@endif @endforeach
                </select>
                <label for="fase_exigida">quando o subprojeto estiver pelo menos na fase</label>
                <select id="fase_exigida" name="fase_exigida">
                    @foreach (config('engenharia.fases') as $n => $nome)<option value="{{ $n }}">{{ $n }} · {{ $nome }}</option>@endforeach
                </select>
                <button type="submit">Vincular subprojeto</button>
            </form>
        @endif
    @endcan

    <h2>Itens do projeto</h2>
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
@endsection
