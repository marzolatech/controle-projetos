@foreach ($nos as $no)
    <li class="nivel-{{ min($no['nivel'], 6) }}">
        @if ($no['linha']->balao)<span class="balao">{{ $no['linha']->balao }}</span>@endif
        <a href="{{ route('itens.show', $no['item']) }}">{{ $no['item']->codigo }}</a> · {{ $no['item']->descricao }}
        <small>({{ $no['item']->nomeDoTipo() }}, rev. {{ $no['revisao']?->revisao ?? '-' }}{{ $no['fixada'] ? '' : ' vigente' }}) · {{ $fmt($no['quantidade']) }} {{ $no['item']->unidade }}</small>
        @if ($no['filhos'])
            <ul>@include('itens._no_arvore', ['nos' => $no['filhos'], 'fmt' => $fmt])</ul>
        @endif
    </li>
@endforeach
