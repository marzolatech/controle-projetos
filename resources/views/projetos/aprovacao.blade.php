@extends('layouts.app')
@section('titulo', $projeto->codigo.' · '.$projeto->nome)
@section('classe', 'largo')
@section('trilho')
    @include('projetos._trilho', ['aba' => 'aprovacao'])
@endsection
@section('conteudo')
    @include('_mensagens')
    <section class="painel-card">
        <h2 class="secao">Fluxo de aprovação de fase</h2>
        <p class="vazio">
            Pessoas da mesma <strong>etapa</strong> aprovam em paralelo (todas precisam aprovar). As etapas acontecem em ordem: a 2 só começa quando a 1 termina.
            Qualquer aprovador da etapa atual pode devolver a fase. Sem ninguém no fluxo, vale a regra simples (uma pessoa com a permissão decide).
            Cada mudança de fase começa uma rodada nova de votos.
        </p>
        @if ($aprovadores->isEmpty())
            <p class="vazio">Fluxo não configurado: qualquer pessoa com a permissão "Aprovar fases" decide a fase sozinha.</p>
        @else
            <p>Fase atual: <strong>{{ \App\Models\Projeto::rotuloDaFase($projeto->fase_atual) }}</strong>
                @if ($projeto->fase_atual >= \App\Models\Projeto::FASE_MAXIMA) · última fase, sem aprovação pendente.
                @elseif ($etapaAtual) · aguardando a etapa {{ $etapaAtual }}: {{ $pendentes->map(fn ($p) => $p->usuario->name)->implode(', ') }}.
                @else · todas as etapas aprovaram. @endif
            </p>
            <table>
                <thead><tr><th>Etapa</th><th>Aprovador</th><th>Prazo</th><th>Situação nesta fase</th><th></th></tr></thead>
                <tbody>
                @foreach ($aprovadores as $a)
                    @php
                        $voto = $votos->firstWhere('user_id', $a->user_id);
                        $prazo = ($etapaAtual === $a->etapa && ! $voto) ? \App\Services\AprovacaoEtapas::prazoDe($projeto, $a) : null;
                    @endphp
                    <tr>
                        <td>{{ $a->etapa }}</td>
                        <td>{{ $a->usuario->name }}</td>
                        <td>{{ $a->prazo_dias ? $a->prazo_dias.' dia(s)' : 'sem prazo' }}</td>
                        <td>
                            @if ($voto)
                                <span @class(['status-ponto', 'ok' => $voto->decisao === 'aprovado'])>{{ $voto->decisao === 'aprovado' ? 'Aprovou' : 'Devolveu' }} em {{ $voto->criado_em->timezone('America/Sao_Paulo')->format('d/m H:i') }}</span>
                            @elseif ($etapaAtual === $a->etapa)
                                <span class="status-ponto">Pendente @if ($prazo) · prazo {{ $prazo->timezone('America/Sao_Paulo')->format('d/m/Y') }}@if ($prazo->isPast()) (atrasado)@endif @endif</span>
                            @else
                                <span class="vazio">Aguardando etapa anterior</span>
                            @endif
                        </td>
                        <td>
                            @can('projetos.editar')
                                <form method="POST" action="{{ route('projetos.aprovadores.remover', [$projeto, $a]) }}" class="linha">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="secundario">Remover</button>
                                </form>
                            @endcan
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif
    </section>

    @can('projetos.editar')
        <section class="painel-card">
            <h2 class="secao">Adicionar aprovador</h2>
            @if ($errors->has('user_id') || $errors->has('etapa') || $errors->has('prazo_dias'))
                <div class="erro" role="alert">{{ $errors->first('user_id') ?: ($errors->first('etapa') ?: $errors->first('prazo_dias')) }}</div>
            @endif
            @if ($candidatos->isEmpty())
                <p class="vazio">Ninguém mais da empresa tem a permissão "Aprovar fases". Dê essa permissão a um cargo em Equipe para incluir a pessoa aqui.</p>
            @else
                <form method="POST" action="{{ route('projetos.aprovadores.criar', $projeto) }}" class="filtros-linha formulario-linha">
                    @csrf
                    <div class="filtro"><label for="aprov-user">Pessoa</label><select id="aprov-user" name="user_id">@foreach ($candidatos as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
                    <div class="filtro"><label for="aprov-etapa">Etapa <small>(mesmo número = em paralelo)</small></label><input id="aprov-etapa" name="etapa" type="number" min="1" max="10" value="{{ ($aprovadores->max('etapa') ?? 0) ?: 1 }}" class="campo-curto"></div>
                    <div class="filtro"><label for="aprov-prazo">Prazo <small>(dias, opcional)</small></label><input id="aprov-prazo" name="prazo_dias" type="number" min="1" max="90" class="campo-curto"></div>
                    <div class="filtro filtro-botoes"><button type="submit">Adicionar</button></div>
                </form>
            @endif
        </section>
    @endcan
@endsection
