@php $tag = isset($kpi['link']) ? 'a' : 'div'; @endphp
<{{ $tag }} class="kpi" @if (isset($kpi['link'])) href="{{ $kpi['link'] }}" @endif>
    <h3>{{ $kpi['titulo'] }}</h3>
    <span class="valor">{{ $kpi['valor'] }}</span>
    @isset($kpi['etiqueta'])<span class="etiqueta {{ $kpi['etiqueta']['ok'] ? 'ok' : '' }}">{{ $kpi['etiqueta']['texto'] }}</span>@endisset
    <span class="detalhe">{{ $kpi['detalhe'] ?? '' }}</span>

    @isset($kpi['grafico'])
        @php $g = $kpi['grafico']; @endphp
        @if ($g['tipo'] === 'linha')
            @php
                $v = $g['valores']; $n = count($v); $max = max(1, max($v));
                $pts = [];
                foreach ($v as $i => $x) { $pts[] = round($i * 100 / max(1, $n - 1), 1).','.round(38 - ($x / $max) * 32, 1); }
                $linha = implode(' ', $pts);
                $id = 'g'.substr(md5($kpi['titulo']), 0, 6);
            @endphp
            <svg class="grafico" viewBox="0 0 100 40" preserveAspectRatio="none" role="img" aria-label="Liberações por semana">
                <defs><linearGradient id="{{ $id }}" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#f26a0f" stop-opacity=".35"/><stop offset="1" stop-color="#f26a0f" stop-opacity="0"/></linearGradient></defs>
                <polygon points="0,40 {{ $linha }} 100,40" fill="url(#{{ $id }})"/>
                <polyline points="{{ $linha }}" fill="none" stroke="#f26a0f" stroke-width="2" stroke-linejoin="round" vector-effect="non-scaling-stroke"/>
            </svg>
        @elseif ($g['tipo'] === 'barras')
            @php $v = $g['valores']; @endphp
            @php $max = max(1, max($v)); @endphp
            <svg class="grafico" viewBox="0 0 80 40" preserveAspectRatio="none" role="img" aria-label="Projetos por fase">
                @foreach ($v as $i => $x)
                    @php $h = $x ? max(3, round($x / $max * 36)) : 1.5; @endphp
                    <rect x="{{ $i * 10 + 1 }}" y="{{ 40 - $h }}" width="8" height="{{ $h }}" rx="1" fill="#f26a0f" fill-opacity="{{ $x ? 1 : .3 }}"/>
                @endforeach
            </svg>
        @elseif ($g['tipo'] === 'medidor')
            <svg class="grafico" viewBox="0 0 100 56" role="img" aria-label="{{ $g['percentual'] }}%">
                <path d="M 10 50 A 40 40 0 0 1 90 50" fill="none" stroke="#e1e5ea" stroke-width="10" stroke-linecap="round" pathLength="100"/>
                <path d="M 10 50 A 40 40 0 0 1 90 50" fill="none" stroke="#f26a0f" stroke-width="10" stroke-linecap="round" pathLength="100" stroke-dasharray="{{ max(0.1, $g['percentual']) }} 100"/>
                <text x="50" y="48" text-anchor="middle" font-size="16" font-weight="700" fill="#1b2430">{{ $g['percentual'] }}%</text>
            </svg>
        @endif
    @endisset
</{{ $tag }}>
