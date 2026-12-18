@php
    $maximo = max(1, collect($itens)->max('valor'));
    $linhaAltura = 26;
    $altura = max(1, count($itens)) * $linhaAltura + 4;
@endphp
@if (collect($itens)->isEmpty())
    <p class="vazio">Sem dados ainda.</p>
@else
    <svg class="barras" width="400" height="{{ $altura }}" viewBox="0 0 400 {{ $altura }}" role="img" aria-label="{{ $titulo }}">
        @foreach ($itens as $i => $item)
            @php $y = $i * $linhaAltura + 2; $largura = $item['valor'] / $maximo * 170; @endphp
            <text x="0" y="{{ $y + 16 }}" class="g-rotulo">{{ \Illuminate\Support\Str::limit($item['rotulo'], 26) }}</text>
            <rect x="170" y="{{ $y + 3 }}" width="{{ max(2, $largura) }}" height="16" rx="3" class="barra-valor"/>
            <text x="{{ 176 + max(2, $largura) }}" y="{{ $y + 16 }}" class="g-rotulo">{{ $item['valor'] }}</text>
        @endforeach
    </svg>
@endif
