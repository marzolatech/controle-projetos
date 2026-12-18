<ul>
    <li><a href="{{ route('projetos.index') }}" title="Todos os projetos">@include('layouts._icone', ['nome' => 'projetos'])<span>Todos os projetos</span></a></li>
    @foreach ([
        ['chave' => 'resumo', 'rota' => 'projetos.show', 'icone' => 'painel', 'rotulo' => 'Resumo e fases'],
        ['chave' => 'tarefas', 'rota' => 'projetos.tarefas', 'icone' => 'quadro', 'rotulo' => 'Tarefas (quadro)'],
        ['chave' => 'gantt', 'rota' => 'projetos.gantt', 'icone' => 'grafico', 'rotulo' => 'Cronograma (Gantt)'],
        ['chave' => 'estrutura', 'rota' => 'projetos.estrutura', 'icone' => 'itens', 'rotulo' => 'Itens e estrutura'],
        ['chave' => 'subprojetos', 'rota' => 'projetos.subprojetos', 'icone' => 'ramificacao', 'rotulo' => 'Subprojetos'],
        ['chave' => 'aprovacao', 'rota' => 'projetos.aprovacao', 'icone' => 'escudo', 'rotulo' => 'Fluxo de aprovação'],
        ['chave' => 'historico', 'rota' => 'projetos.historico', 'icone' => 'historico', 'rotulo' => 'Histórico de fases'],
        ['chave' => 'conversa', 'rota' => 'projetos.conversa', 'icone' => 'balao', 'rotulo' => 'Conversa'],
        ['chave' => 'horas', 'rota' => 'projetos.horas', 'icone' => 'relogio', 'rotulo' => 'Horas'],
        ['chave' => 'calendario', 'rota' => 'projetos.calendario.projeto', 'icone' => 'calendario', 'rotulo' => 'Calendário'],
        ['chave' => 'atividade', 'rota' => 'projetos.atividade', 'icone' => 'atividade', 'rotulo' => 'Atividade'],
    ] as $componente)
        <li><a href="{{ route($componente['rota'], $projeto) }}" @class(['ativo' => $aba === $componente['chave']]) title="{{ $componente['rotulo'] }}" @if ($aba === $componente['chave']) aria-current="page" @endif>@include('layouts._icone', ['nome' => $componente['icone']])<span>{{ $componente['rotulo'] }}</span></a></li>
    @endforeach
    @foreach ([['clipe', 'Arquivos'], ['roteiro', 'Roteiros'], ['ferramenta', 'Ferramentas e máquinas']] as [$icone, $rotulo])
        <li><span class="em-breve" aria-disabled="true" title="{{ $rotulo }} (em breve)">@include('layouts._icone', ['nome' => $icone])<span>{{ $rotulo }} · em breve</span></span></li>
    @endforeach
</ul>
