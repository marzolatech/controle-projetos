@php($maximo = max(1, (float) collect($itens)->max('valor')))
@if (collect($itens)->isEmpty())
    <p class="vazio">Sem dados ainda.</p>
@else
    <ul class="lista-barras" aria-label="{{ $titulo }}">
        @foreach ($itens as $item)
            <li>
                <span class="rotulo-barra" title="{{ $item['rotulo'] }}">{{ $item['rotulo'] }}</span>
                <progress @class(['progresso', 'estado-'.($item['chave'] ?? 'padrao')]) max="{{ $maximo }}" value="{{ $item['valor'] }}">{{ $item['valor'] }}</progress>
                <b>{{ $item['valor'] }}{{ $unidade ?? '' }}</b>
            </li>
        @endforeach
    </ul>
@endif
