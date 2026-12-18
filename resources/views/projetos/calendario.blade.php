@extends('layouts.app')
@section('titulo', $projeto ? $projeto->codigo.' · '.$projeto->nome : 'Calendário de tarefas')
@section('classe', 'tela-cheia')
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
    @include('projetos._navegacao_mes', [
        'anterior' => $rota(['mes' => $mes->copy()->subMonth()->format('Y-m')] + ($minhas ? ['minhas' => 1] : [])),
        'proximo' => $rota(['mes' => $mes->copy()->addMonth()->format('Y-m')] + ($minhas ? ['minhas' => 1] : [])),
        'rotulo' => $mes->translatedFormat('F/Y'),
    ])
    <a href="{{ $rota(['mes' => $mes->format('Y-m')] + ($minhas ? [] : ['minhas' => 1])) }}" class="botao-icone">{{ $minhas ? 'Ver todas' : 'Só as minhas' }}</a>
@endsection
@section('conteudo')
    @include('_mensagens')
    <div class="calendario-area" id="calendario-area"
         data-anterior="{{ $rota(['mes' => $mes->copy()->subMonth()->format('Y-m')] + ($minhas ? ['minhas' => 1] : [])) }}"
         data-proximo="{{ $rota(['mes' => $mes->copy()->addMonth()->format('Y-m')] + ($minhas ? ['minhas' => 1] : [])) }}">
        <div class="cal-dias" aria-hidden="true">@foreach (['Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb', 'Dom'] as $d)<span>{{ $d }}</span>@endforeach</div>
        <div class="cal-grade" id="calendario-grade" role="grid" aria-label="{{ $mes->translatedFormat('F/Y') }}">
            @foreach ($semanas as $semana)
                @foreach ($semana as $celula)
                    <div @class(['cal-celula', 'fora-do-mes' => $celula['fora'], 'hoje' => $celula['data']->isToday()]) role="gridcell">
                        <span class="dia-numero">{{ $celula['data']->format('j') }}</span>
                        @foreach ($celula['tarefas']->take(3) as $t)
                            <a class="evento g-{{ $t->status }}-fundo @if ($t->atrasada()) atrasada @endif" href="{{ route('projetos.tarefas', $t->projeto_id) }}" draggable="false" title="{{ $t->projeto->codigo }} · {{ $t->titulo }}">{{ $projeto ? '' : $t->projeto->codigo.' · ' }}{{ \Illuminate\Support\Str::limit($t->titulo, 24) }}</a>
                        @endforeach
                        @if ($celula['tarefas']->count() > 3)<small class="vazio">+{{ $celula['tarefas']->count() - 3 }} mais</small>@endif
                    </div>
                @endforeach
            @endforeach
        </div>
    </div>
    <p class="vazio">Cada tarefa aparece em todos os dias entre o início e o fim. Cor: cinza a fazer, laranja em andamento, verde concluída; vermelho = atrasada.</p>
@endsection
@push('scripts')
    <script src="{{ \App\Support\Assets::url('js/calendario-arrastar.js') }}" defer></script>
@endpush
