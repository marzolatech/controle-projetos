{{-- Variaveis: $anterior, $proximo (urls), $rotulo (ex.: dezembro/2026) --}}
<nav class="navegacao-mes" aria-label="Mês">
    <a class="seta-mes seta-anterior" href="{{ $anterior }}" title="Mês anterior" aria-label="Mês anterior">@include('layouts._icone', ['nome' => 'chevron', 'tamanho' => 22])</a>
    <strong class="mes-atual">{{ $rotulo }}</strong>
    <a class="seta-mes" href="{{ $proximo }}" title="Próximo mês" aria-label="Próximo mês">@include('layouts._icone', ['nome' => 'chevron', 'tamanho' => 22])</a>
</nav>
