@extends('layouts.app')
@section('titulo', 'Indicadores dos projetos')
@section('conteudo')
    @include('_mensagens')
    @php
        $pendentesAtrasadas = $pendentes->where('atrasada', true)->count();
        $numeros = [
            ['rotulo' => 'Projetos', 'valor' => $totalProjetos, 'tom' => ''],
            ['rotulo' => 'Tarefas atrasadas', 'valor' => $atrasadas->count(), 'tom' => $atrasadas->count() > 0 ? 'alerta' : 'ok'],
            ['rotulo' => 'Aprovações pendentes', 'valor' => $pendentes->count(), 'tom' => ''],
            ['rotulo' => 'Aprovações atrasadas', 'valor' => $pendentesAtrasadas, 'tom' => $pendentesAtrasadas > 0 ? 'alerta' : 'ok'],
            ['rotulo' => 'Projetos sem responsável', 'valor' => $semResponsavel, 'tom' => $semResponsavel > 0 ? 'alerta' : 'ok'],
        ];
    @endphp
    <div class="kpis">
        @foreach ($numeros as $n)
            <div class="kpi {{ $n['tom'] }}"><strong>{{ $n['valor'] }}</strong><small>{{ $n['rotulo'] }}</small></div>
        @endforeach
    </div>

    <div class="grade-tres">
        <section class="painel-card"><h2 class="secao">Projetos por fase</h2>@include('projetos._barras', ['itens' => $fases, 'titulo' => 'Projetos por fase'])</section>
        <section class="painel-card"><h2 class="secao">Tarefas por andamento</h2>@include('projetos._barras', ['itens' => $status, 'titulo' => 'Tarefas por andamento'])</section>
        <section class="painel-card"><h2 class="secao">Horas nos últimos 30 dias</h2>@include('projetos._barras', ['itens' => $horas, 'titulo' => 'Horas por projeto', 'unidade' => 'h'])</section>
    </div>

    <div class="grade-duas">
        <section class="painel-card">
            <h2 class="secao">Aprovações esperando</h2>
            <table>
                <thead><tr><th>Projeto</th><th>Quem</th><th>Situação</th></tr></thead>
                <tbody>
                @forelse ($pendentes as $p)
                    <tr><td><a href="{{ route('projetos.aprovacao', $p['projeto']) }}">{{ $p['projeto']->codigo }}</a></td><td>{{ $p['pessoa'] }}@if ($p['minha']) <strong>(você)</strong>@endif</td><td><span @class(['selo-situacao', 'atrasada' => $p['atrasada']])>{{ $p['atrasada'] ? 'Atrasada' : 'No prazo' }}</span></td></tr>
                @empty
                    <tr><td colspan="3" class="vazio">Nenhuma aprovação pendente.</td></tr>
                @endforelse
                </tbody>
            </table>
        </section>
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
    </div>
@endsection
