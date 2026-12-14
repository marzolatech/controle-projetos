@extends('layouts.app')
@section('titulo', 'Painel')
@section('conteudo')
    @include('_mensagens')
    <p>Olá, {{ auth()->user()->name }}.
        @if (auth()->user()->cargo) Cargo no sistema: <strong>{{ auth()->user()->cargo->nome }}</strong>.@endif
    </p>

    @if ($cartoes)
        <div class="cartoes">
            @foreach ($cartoes as $cartao)
                <a class="cartao-resumo" href="{{ $cartao['link'] }}">
                    <span class="valor">{{ $cartao['valor'] }}</span>
                    <span class="rotulo">{{ $cartao['rotulo'] }}</span>
                </a>
            @endforeach
        </div>
    @else
        <p>Seu cargo ainda não tem acesso a nenhuma área. Peça ao administrador da empresa.</p>
    @endif

    <div class="colunas">
        @if ($pendentes->isNotEmpty())
            <section>
                <h2>Aguardando liberação</h2>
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
        @if ($recentes->isNotEmpty())
            <section>
                <h2>Projetos recentes</h2>
                <table>
                    <tbody>
                    @foreach ($recentes as $projeto)
                        <tr>
                            <td><a href="{{ route('projetos.show', $projeto) }}">{{ $projeto->codigo }}</a></td>
                            <td>{{ $projeto->nome }}</td>
                            <td>{{ $projeto->nomeDaFase() }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </section>
        @endif
    </div>
@endsection
