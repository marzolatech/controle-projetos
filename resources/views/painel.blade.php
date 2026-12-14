@extends('layouts.app')
@section('titulo', 'Painel')
@section('conteudo')
    @include('_mensagens')
    <h2 class="secao">Olá, {{ auth()->user()->name }}
        @if (auth()->user()->cargo)<small>· {{ auth()->user()->cargo->nome }}</small>@endif
    </h2>

    @if ($cartoes)
        <div class="cartoes">
            @foreach ($cartoes as $cartao)
                <a class="cartao-resumo" href="{{ $cartao['link'] }}">
                    <span class="rotulo">{{ $cartao['rotulo'] }}</span>
                    <span class="valor">{{ $cartao['valor'] }}</span>
                </a>
            @endforeach
        </div>
    @else
        <p class="painel-card vazio">Seu cargo ainda não tem acesso a nenhuma área. Peça ao administrador da empresa.</p>
    @endif

    @if ($recentes->isNotEmpty())
        <section class="painel-card">
            <h2 class="secao">Andamento dos projetos</h2>
            <ul class="cronograma">
                @foreach ($recentes as $projeto)
                    <li>
                        <a href="{{ route('projetos.show', $projeto) }}" title="{{ $projeto->nome }}">
                            <strong>{{ $projeto->codigo }}</strong>
                            <span class="barra" role="img" aria-label="Fase {{ $projeto->fase_atual }} de 7"><i class="p{{ $projeto->fase_atual }}"></i></span>
                            <span class="fase">{{ $projeto->nomeDaFase() }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
            <p><small>O cronograma em Gantt vem em uma próxima etapa; por enquanto, a barra mostra a fase atual.</small></p>
        </section>
    @endif

    @if ($pendentes->isNotEmpty())
        <section class="painel-card">
            <h2 class="secao">Aguardando liberação</h2>
            <table>
                <tbody>
                @foreach ($pendentes as $revisao)
                    <tr>
                        <td><a href="{{ route('itens.revisoes.show', [$revisao->item, $revisao->revisao]) }}">{{ $revisao->item->codigo }} rev. {{ $revisao->revisao }}</a></td>
                        <td>{{ $revisao->item->descricao }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </section>
    @endif
@endsection
