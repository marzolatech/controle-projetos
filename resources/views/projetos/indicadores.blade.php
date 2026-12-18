@extends('layouts.app')
@section('titulo', 'Indicadores dos projetos')
@section('classe', 'largo')
@section('conteudo')
    @include('_mensagens')
    <div class="cartoes-numeros">
        <div class="painel-card"><small>Projetos</small><strong>{{ $totalProjetos }}</strong></div>
        <div class="painel-card"><small>Tarefas atrasadas</small><strong @class(['alerta' => $atrasadas->count() > 0])>{{ $atrasadas->count() }}</strong></div>
        <div class="painel-card"><small>Aprovações pendentes</small><strong>{{ $pendentes->count() }}</strong></div>
        <div class="painel-card"><small>Aprovações atrasadas</small><strong @class(['alerta' => $pendentes->where('atrasada', true)->count() > 0])>{{ $pendentes->where('atrasada', true)->count() }}</strong></div>
        <div class="painel-card"><small>Projetos sem responsável</small><strong>{{ $semResponsavel }}</strong></div>
    </div>

    <div class="grade-duas">
        <section class="painel-card"><h2 class="secao">Projetos por fase</h2>@include('projetos._barras', ['itens' => $fases, 'titulo' => 'Projetos por fase'])</section>
        <section class="painel-card"><h2 class="secao">Tarefas por andamento</h2>@include('projetos._barras', ['itens' => $status, 'titulo' => 'Tarefas por andamento'])</section>
        <section class="painel-card"><h2 class="secao">Horas apontadas nos últimos 30 dias</h2>@include('projetos._barras', ['itens' => $horas, 'titulo' => 'Horas por projeto'])</section>
        <section class="painel-card">
            <h2 class="secao">Aprovações esperando</h2>
            <table>
                <thead><tr><th>Projeto</th><th>Quem</th><th>Situação</th></tr></thead>
                <tbody>
                @forelse ($pendentes as $p)
                    <tr><td><a href="{{ route('projetos.aprovacao', $p['projeto']) }}">{{ $p['projeto']->codigo }}</a></td><td>{{ $p['pessoa'] }}@if ($p['minha']) <strong>(você)</strong>@endif</td><td>{{ $p['atrasada'] ? 'Atrasada' : 'No prazo' }}</td></tr>
                @empty
                    <tr><td colspan="3" class="vazio">Nenhuma aprovação pendente.</td></tr>
                @endforelse
                </tbody>
            </table>
        </section>
    </div>

    <section class="painel-card">
        <h2 class="secao">Tarefas atrasadas</h2>
        <table>
            <thead><tr><th>Projeto</th><th>Tarefa</th><th>Fim previsto</th></tr></thead>
            <tbody>
            @forelse ($atrasadas->take(15) as $t)
                <tr><td><a href="{{ route('projetos.tarefas', $t->projeto_id) }}">{{ $t->projeto->codigo }}</a></td><td>{{ $t->titulo }}</td><td>{{ $t->fim->format('d/m/Y') }}</td></tr>
            @empty
                <tr><td colspan="3" class="vazio">Nenhuma tarefa atrasada.</td></tr>
            @endforelse
            </tbody>
        </table>
    </section>
@endsection
