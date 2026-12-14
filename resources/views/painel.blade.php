@extends('layouts.app')
@section('titulo', 'Visão geral — '.(auth()->user()->empresa?->nome ?? 'Marzola Tech'))
@section('conteudo')
    @include('_mensagens')

    @if ($kpis)
        <div class="grade-kpi">
            @foreach ($kpis as $kpi)
                @include('painel._kpi', ['kpi' => $kpi])
            @endforeach
        </div>
    @else
        <p class="painel-card vazio">Seu cargo ainda não tem acesso a nenhuma área. Peça ao administrador da empresa.</p>
    @endif

    @if ($recentes->isNotEmpty() || $atividades)
        <div class="grade-2">
            <section class="painel-card">
                <h2 class="secao">Andamento dos projetos</h2>
                @if ($recentes->isEmpty())
                    <p class="vazio">Nenhum projeto ainda.</p>
                @else
                    <ul class="cronograma">
                        @foreach ($recentes as $projeto)
                            <li>
                                <a href="{{ route('projetos.show', $projeto) }}" title="{{ $projeto->nome }}">
                                    <strong>{{ $projeto->codigo }}</strong>
                                    <span class="barra" role="img" aria-label="Fase {{ $projeto->fase_atual }} de 7"><i class="pc{{ (int) round($projeto->fase_atual / 7 * 20) * 5 }}"></i></span>
                                    <span class="fase">{{ $projeto->nomeDaFase() }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                    <p><small>O cronograma em Gantt entra numa próxima etapa; por enquanto a barra mostra a fase atual de cada projeto.</small></p>
                @endif
            </section>

            <section class="painel-card">
                <h2 class="secao">Atividade recente</h2>
                @if ($atividades)
                    <ul class="atividades">
                        @foreach ($atividades as $a)
                            <li><span>{{ $a['texto'] }}<small>{{ $a['quem'] }} · {{ $a['quando'] }}</small></span></li>
                        @endforeach
                    </ul>
                @else
                    <p class="vazio">O histórico de atividades aparece para cargos com acesso à auditoria.</p>
                @endif
            </section>
        </div>
    @endif

    @if ($pendentes->isNotEmpty() || $porTipo)
        <div class="grade-meio">
            @if ($pendentes->isNotEmpty())
                <section class="painel-card">
                    <h2 class="secao">Revisões aguardando liberação</h2>
                    <table>
                        <thead><tr><th>Item</th><th>Descrição</th><th>Situação</th></tr></thead>
                        <tbody>
                        @foreach ($pendentes as $revisao)
                            <tr>
                                <td><a href="{{ route('itens.revisoes.show', [$revisao->item, $revisao->revisao]) }}">{{ $revisao->item->codigo }} rev. {{ $revisao->revisao }}</a></td>
                                <td>{{ $revisao->item->descricao }}</td>
                                <td><span class="status-ponto">Em análise</span></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </section>
            @endif
            @if ($porTipo)
                <section class="painel-card">
                    <h2 class="secao">Itens por tipo</h2>
                    @php($maximo = max(1, max(array_column($porTipo, 'total'))))
                    <div class="barras-tipo">
                        @foreach ($porTipo as $linha)
                            <div class="linha-barra">
                                <span>{{ $linha['rotulo'] }}</span>
                                <span class="barra"><i class="pc{{ (int) round($linha['total'] / $maximo * 20) * 5 }}"></i></span>
                                <b>{{ $linha['total'] }}</b>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>
    @endif
@endsection
