@extends('layouts.app')
@section('titulo', $projeto->codigo.' · '.$projeto->nome)
@section('classe', 'largo')
@section('trilho')
    @include('projetos._trilho', ['aba' => 'gantt'])
@endsection
@section('acoes-topo')
    <nav class="escalas" aria-label="Escala do cronograma">
        @foreach (['dia' => 'Dias', 'semana' => 'Semanas', 'mes' => 'Meses'] as $chave => $rotulo)
            @if (! $loop->first)<span class="escalas-barra" aria-hidden="true">|</span>@endif
            <a href="{{ route('projetos.gantt', ['projeto' => $projeto, 'escala' => $chave, 'abrir' => implode(',', $abertos)]) }}" @class(['ativo' => $escala === $chave]) @if ($escala === $chave) aria-current="true" @endif>{{ $rotulo }}</a>
        @endforeach
    </nav>
    @can('projetos.aprovar_fase')
        <form method="POST" action="{{ route('projetos.linha-de-base', $projeto) }}" class="linha">
            @csrf
            <button type="submit" class="secundario" title="Guarda as datas atuais como plano original">Salvar linha de base</button>
        </form>
    @endcan
@endsection
@section('conteudo')
    @include('_mensagens')
    @if ($errors->has('linha_de_base'))<div class="erro" role="alert">{{ $errors->first('linha_de_base') }}</div>@endif
    @php
        $linhas = $gantt['linhas'];
        $inicioGrafico = $gantt['inicio']?->copy()->subDays(3)->startOfDay();
        $fimGrafico = $gantt['fim']?->copy()->addDays(5)->startOfDay();
        $rotuloLargura = 300; $cabecalho = 48; $altura = 30;
        $dias = $inicioGrafico ? (int) $inicioGrafico->diffInDays($fimGrafico) + 1 : 0;
        $largura = $rotuloLargura + $dias * $pxDia + 20;
        $altTotal = $cabecalho + count($linhas) * $altura + 10;
        $x = fn ($data) => $rotuloLargura + (int) $inicioGrafico->diffInDays($data->copy()->startOfDay()) * $pxDia;
        $indice = [];
        foreach ($linhas as $i => $l) { if ($l['tipo'] === 'tarefa') { $indice[$l['id']] = $i; } }
    @endphp

    @if (! $inicioGrafico)
        <section class="painel-card"><p class="vazio">Nenhuma tarefa com datas ainda. Crie tarefas com início e fim em <a href="{{ route('projetos.tarefas', $projeto) }}">Tarefas (quadro)</a> para ver o cronograma.</p></section>
    @else
        <p class="vazio">
            @if ($projeto->linha_de_base_em) Linha de base salva em {{ $projeto->linha_de_base_em->timezone('America/Sao_Paulo')->format('d/m/Y H:i') }} (barra cinza fina abaixo de cada tarefa). @else Sem linha de base: salve uma para comparar o plano original com o real. @endif
        </p>
        <div class="gantt-rolagem">
            <svg class="gantt" width="{{ $largura }}" height="{{ $altTotal }}" viewBox="0 0 {{ $largura }} {{ $altTotal }}" role="img" aria-label="Cronograma do projeto {{ $projeto->codigo }}">
                <defs>
                    <marker id="seta" markerWidth="6" markerHeight="6" refX="5" refY="3" orient="auto"><path d="M0 0 L6 3 L0 6 z" class="g-seta"/></marker>
                    <marker id="seta-conflito" markerWidth="6" markerHeight="6" refX="5" refY="3" orient="auto"><path d="M0 0 L6 3 L0 6 z" class="g-seta-conflito"/></marker>
                </defs>

                {{-- escala de tempo --}}
                <rect x="0" y="0" width="{{ $largura }}" height="{{ $cabecalho }}" class="g-cabecalho"/>
                @for ($d = 0; $d < $dias; $d++)
                    @php $data = $inicioGrafico->copy()->addDays($d); @endphp
                    @php $px = $rotuloLargura + $d * $pxDia; @endphp
                    @if ($data->isWeekend() && $escala !== 'mes')
                        <rect x="{{ $px }}" y="{{ $cabecalho }}" width="{{ $pxDia }}" height="{{ $altTotal - $cabecalho }}" class="g-fimsemana"/>
                    @endif
                    @if ($data->day === 1)
                        <line x1="{{ $px }}" y1="0" x2="{{ $px }}" y2="{{ $altTotal }}" class="g-mes"/>
                        <text x="{{ $px + 4 }}" y="16" class="g-texto-mes">{{ $data->translatedFormat('M/Y') }}</text>
                    @endif
                    @if ($escala === 'dia')
                        <text x="{{ $px + $pxDia / 2 }}" y="40" class="g-texto-dia" text-anchor="middle">{{ $data->format('d') }}</text>
                    @elseif ($escala === 'semana' && $data->isMonday())
                        <line x1="{{ $px }}" y1="{{ $cabecalho - 12 }}" x2="{{ $px }}" y2="{{ $altTotal }}" class="g-semana"/>
                        <text x="{{ $px + 2 }}" y="40" class="g-texto-dia">{{ $data->format('d/m') }}</text>
                    @endif
                @endfor

                {{-- linhas --}}
                @foreach ($linhas as $i => $l)
                    @php $y = $cabecalho + $i * $altura; @endphp
                    <rect x="0" y="{{ $y }}" width="{{ $largura }}" height="{{ $altura }}" @class(['g-linha', 'g-linha-par' => $i % 2 === 0])/>
                    @php $recuo = 10 + $l['nivel'] * 14 + ($l['tipo'] === 'tarefa' ? 14 : 0); @endphp
                    @if ($l['tipo'] === 'subprojeto')
                        @php $proximos = $l['aberto'] ? array_values(array_diff($abertos, [$l['id']])) : array_values(array_unique([...$abertos, $l['id']])); @endphp
                        <a href="{{ route('projetos.gantt', ['projeto' => $projeto, 'escala' => $escala, 'abrir' => implode(',', $proximos)]) }}">
                            <text x="{{ $recuo }}" y="{{ $y + 20 }}" class="g-rotulo g-rotulo-sub">{{ $l['aberto'] ? '▾' : '▸' }} {{ \Illuminate\Support\Str::limit($l['rotulo'], 30) }}</text>
                        </a>
                    @else
                        <text x="{{ $recuo }}" y="{{ $y + 20 }}" @class(['g-rotulo', 'g-rotulo-fase' => $l['tipo'] === 'fase'])>{{ \Illuminate\Support\Str::limit($l['rotulo'], 34) }}</text>
                    @endif

                    @if ($l['inicio'] && $l['fim'])
                        @php $x1 = $x($l['inicio']); @endphp
                        @php $x2 = max($x1 + 4, $x($l['fim']) + $pxDia); @endphp
                        @if ($l['tipo'] === 'tarefa')
                            <rect x="{{ $x1 }}" y="{{ $y + 6 }}" width="{{ $x2 - $x1 }}" height="14" rx="3" @class(['g-barra', 'g-'.$l['status'], 'g-critica' => $l['critica'], 'g-atrasada' => $l['atrasada']])>
                                <title>{{ $l['rotulo'] }} · {{ $l['inicio']->format('d/m/Y') }} → {{ $l['fim']->format('d/m/Y') }}@if ($l['critica']) · caminho crítico @endif @if ($l['responsavel']) · {{ $l['responsavel'] }} @endif</title>
                            </rect>
                            @if ($l['base_inicio'] && $l['base_fim'])
                                @php $b1 = $x($l['base_inicio']); @endphp
                                <rect x="{{ $b1 }}" y="{{ $y + 22 }}" width="{{ max(4, $x($l['base_fim']) + $pxDia - $b1) }}" height="3" class="g-base"><title>Plano original: {{ $l['base_inicio']->format('d/m/Y') }} → {{ $l['base_fim']->format('d/m/Y') }}</title></rect>
                            @endif
                        @else
                            <rect x="{{ $x1 }}" y="{{ $y + 10 }}" width="{{ $x2 - $x1 }}" height="8" class="g-resumo"/>
                            <path d="M{{ $x1 }} {{ $y + 10 }} v12 l5 -4 z M{{ $x2 }} {{ $y + 10 }} v12 l-5 -4 z" class="g-resumo"/>
                        @endif
                    @elseif ($l['tipo'] === 'tarefa')
                        <text x="{{ $rotuloLargura + 8 }}" y="{{ $y + 20 }}" class="g-vazio">sem datas</text>
                    @endif
                @endforeach

                {{-- dependencias --}}
                @foreach ($gantt['dependencias'] as $dep)
                    @if (isset($indice[$dep['de']], $indice[$dep['para']]) && $linhas[$indice[$dep['de']]]['fim'] && $linhas[$indice[$dep['para']]]['inicio'])
                        @php $xa = $x($linhas[$indice[$dep['de']]]['fim']) + $pxDia; @endphp
                        @php $ya = $cabecalho + $indice[$dep['de']] * $altura + 13; @endphp
                        @php $xb = $x($linhas[$indice[$dep['para']]]['inicio']); @endphp
                        @php $yb = $cabecalho + $indice[$dep['para']] * $altura + 13; @endphp
                        <path d="M{{ $xa }} {{ $ya }} h6 V{{ $yb }} H{{ $xb }}" @class(['g-dep', 'g-dep-conflito' => $dep['conflito']]) marker-end="url(#{{ $dep['conflito'] ? 'seta-conflito' : 'seta' }})"/>
                    @endif
                @endforeach

                {{-- hoje --}}
                @if (today()->between($inicioGrafico, $fimGrafico))
                    <line x1="{{ $x(today()) + $pxDia / 2 }}" y1="{{ $cabecalho }}" x2="{{ $x(today()) + $pxDia / 2 }}" y2="{{ $altTotal }}" class="g-hoje"/>
                @endif
                <line x1="{{ $rotuloLargura }}" y1="0" x2="{{ $rotuloLargura }}" y2="{{ $altTotal }}" class="g-divisor"/>
            </svg>
        </div>
        <ul class="legenda-gantt">
            <li><i class="g-chip g-a_fazer"></i> A fazer</li>
            <li><i class="g-chip g-em_andamento"></i> Em andamento</li>
            <li><i class="g-chip g-concluida"></i> Concluída</li>
            <li><i class="g-chip g-critica-chip"></i> Caminho crítico</li>
            <li><i class="g-chip g-base"></i> Plano original</li>
            <li><i class="g-chip g-conflito-chip"></i> Dependência em conflito</li>
        </ul>
    @endif

    <section class="painel-card">
        <h2 class="secao">Dependências entre tarefas</h2>
        <p class="vazio">A tarefa só pode começar depois que a anterior terminar, mais os dias de espera informados.</p>
        <table>
            <thead><tr><th>Tarefa</th><th>Depende de</th><th>Espera (dias)</th><th>Situação</th><th></th></tr></thead>
            <tbody>
            @forelse ($dependencias as $d)
                <tr>
                    <td>{{ $d->tarefa->titulo }}</td>
                    <td>{{ $d->predecessora->titulo }}</td>
                    <td>{{ $d->atraso_dias }}</td>
                    <td>@if (\App\Services\Gantt::conflita($d)) <span class="status-ponto">Conflito: começa antes do permitido</span> @else <span class="status-ponto ok">Em ordem</span> @endif</td>
                    <td>
                        @can('projetos.editar')
                            <form method="POST" action="{{ route('projetos.dependencias.remover', [$projeto, $d]) }}" class="linha">
                                @csrf @method('DELETE')
                                <button type="submit" class="secundario">Remover</button>
                            </form>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="vazio">Nenhuma dependência cadastrada.</td></tr>
            @endforelse
            </tbody>
        </table>
        @can('projetos.editar')
            @if ($tarefas->count() >= 2)
                @if ($errors->has('tarefa_id') || $errors->has('predecessora_id'))<div class="erro" role="alert">{{ $errors->first('tarefa_id') ?: $errors->first('predecessora_id') }}</div>@endif
                <form method="POST" action="{{ route('projetos.dependencias.criar', $projeto) }}">
                    @csrf
                    <label for="dep-tarefa">Tarefa</label>
                    <select id="dep-tarefa" name="tarefa_id">@foreach ($tarefas as $t)<option value="{{ $t->id }}">{{ $t->titulo }}</option>@endforeach</select>
                    <label for="dep-pred">só começa depois que terminar</label>
                    <select id="dep-pred" name="predecessora_id">@foreach ($tarefas as $t)<option value="{{ $t->id }}">{{ $t->titulo }}</option>@endforeach</select>
                    <label for="dep-atraso">Espera em dias (opcional)</label>
                    <input id="dep-atraso" name="atraso_dias" type="number" min="-365" max="365" value="0">
                    <button type="submit">Criar dependência</button>
                </form>
            @endif
        @endcan
    </section>
@endsection
