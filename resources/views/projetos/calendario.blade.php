@extends('layouts.app')
@section('titulo', $projeto ? $projeto->codigo.' · '.$projeto->nome : 'Calendário de tarefas')
@section('classe', 'largo')
@if ($projeto)
    @section('trilho')
        @include('projetos._trilho', ['aba' => 'calendario'])
    @endsection
@endif
@php
    $rota = fn (array $extra) => $projeto
        ? route('projetos.calendario.projeto', ['projeto' => $projeto] + $extra)
        : route('projetos.calendario', $extra);
    $base = ['mes' => $mes->format('Y-m')] + ($minhas ? ['minhas' => 1] : []);
@endphp
@section('acoes-topo')
    <nav class="escalas" aria-label="Mês">
        <a href="{{ $rota(['mes' => $mes->copy()->subMonth()->format('Y-m')] + ($minhas ? ['minhas' => 1] : [])) }}">← Anterior</a>
        <a href="{{ $rota($base) }}" class="ativo">{{ $mes->translatedFormat('F/Y') }}</a>
        <a href="{{ $rota(['mes' => $mes->copy()->addMonth()->format('Y-m')] + ($minhas ? ['minhas' => 1] : [])) }}">Próximo →</a>
    </nav>
    <a href="{{ $rota(['mes' => $mes->format('Y-m')] + ($minhas ? [] : ['minhas' => 1])) }}" class="botao-icone">{{ $minhas ? 'Ver todas' : 'Só as minhas' }}</a>
@endsection
@section('conteudo')
    @include('_mensagens')
    <div class="gantt-rolagem">
        <table class="calendario">
            <thead><tr>@foreach (['Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb', 'Dom'] as $d)<th scope="col">{{ $d }}</th>@endforeach</tr></thead>
            <tbody>
            @foreach ($semanas as $semana)
                <tr>
                    @foreach ($semana as $celula)
                        <td @class(['fora-do-mes' => $celula['fora'], 'hoje' => $celula['data']->isToday()])>
                            <span class="dia-numero">{{ $celula['data']->format('j') }}</span>
                            @foreach ($celula['tarefas']->take(3) as $t)
                                <a class="evento g-{{ $t->status }}-fundo @if ($t->atrasada()) atrasada @endif" href="{{ route('projetos.tarefas', $t->projeto_id) }}" title="{{ $t->projeto->codigo }} · {{ $t->titulo }}">{{ $projeto ? '' : $t->projeto->codigo.' · ' }}{{ \Illuminate\Support\Str::limit($t->titulo, 24) }}</a>
                            @endforeach
                            @if ($celula['tarefas']->count() > 3)<small class="vazio">+{{ $celula['tarefas']->count() - 3 }} mais</small>@endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <p class="vazio">Cada tarefa aparece em todos os dias entre o início e o fim. Cor: cinza a fazer, laranja em andamento, verde concluída; vermelho = atrasada.</p>
@endsection
