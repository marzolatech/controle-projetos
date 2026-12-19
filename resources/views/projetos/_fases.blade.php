@php($fases = config('engenharia.fases'))
<section class="fases-projeto" id="fases-projeto" data-fase-atual="{{ $projeto->fase_atual }}">
    <div class="abas-fase" role="tablist" aria-label="Fases do projeto">
        @foreach ($fases as $n => $nome)
            <button type="button" role="tab" id="aba-fase-{{ $n }}" aria-controls="fase-{{ $n }}" aria-selected="{{ $n === $projeto->fase_atual ? 'true' : 'false' }}" tabindex="{{ $n === $projeto->fase_atual ? 0 : -1 }}" data-fase="{{ $n }}" @class(['aba-fase', 'feita' => $n < $projeto->fase_atual, 'atual' => $n === $projeto->fase_atual, 'futura' => $n > $projeto->fase_atual])>
                <span>{{ \App\Models\Projeto::rotuloDaFase($n) }}</span>
                @if ($n > $projeto->fase_atual)@include('layouts._icone', ['nome' => 'cadeado', 'tamanho' => 14])@endif
            </button>
        @endforeach
    </div>

    <div class="painel-card fases-corpo">
    @foreach ($fases as $n => $nome)
        @php($bloqueada = $n > $projeto->fase_atual)
        <div role="tabpanel" id="fase-{{ $n }}" aria-labelledby="aba-fase-{{ $n }}" data-fase="{{ $n }}" @class(['painel-fase', 'bloqueada' => $bloqueada]) @if ($n !== $projeto->fase_atual) hidden @endif>
            <header class="painel-fase-topo">
                <div>
                    <h2>{{ $n === 0 ? $nome : 'Fase '.$n.' · '.$nome }}</h2>
                    <p class="vazio">
                        @if ($bloqueada) Bloqueada: a fase ainda não começou. Os campos ficam liberados quando o projeto chegar aqui.
                        @elseif ($n === $projeto->fase_atual) Fase vigente.
                        @else Fase aprovada. @endif
                    </p>
                </div>
                <span @class(['cadeado', 'fechado' => $bloqueada, 'aberto' => ! $bloqueada]) title="{{ $bloqueada ? 'Fase bloqueada' : 'Fase liberada' }}" role="img" aria-label="{{ $bloqueada ? 'Fase bloqueada' : 'Fase liberada' }}">@include('layouts._icone', ['nome' => $bloqueada ? 'cadeado' : 'cadeado-aberto', 'tamanho' => 26])</span>
            </header>

            <p><strong>Critério para concluir:</strong> {{ config('engenharia.criterios')[$n] ?? '-' }}</p>

            @if ($n === $projeto->fase_atual && $pendenciasDaFase)
                <div class="atencao" role="alert">
                    <strong>Avanço de fase retido por subprojetos</strong>
                    <ul>@foreach ($pendenciasDaFase as $pendencia)<li>{{ $pendencia }}</li>@endforeach</ul>
                    @if ($modo === 'obrigatorio') O segmento está obrigatório: o projeto só avança de fase quando os subprojetos atingirem a fase exigida.
                    @elseif ($modo === 'aviso') O segmento está em aviso: avançar exige justificativa no parecer.
                    @else O segmento está desligado: as pendências são apenas informativas. @endif
                </div>
            @endif

            @if ($n === $projeto->fase_atual && $n < \App\Models\Projeto::FASE_MAXIMA && \App\Services\AprovacaoEtapas::configurado($projeto))
                @php($faltam = \App\Services\AprovacaoEtapas::pendentes($projeto))
                <p class="atencao">Fluxo em etapas: @if ($faltam->isNotEmpty()) etapa {{ $faltam->min('etapa') }} aguardando {{ $faltam->map(fn ($f) => $f->usuario->name)->implode(', ') }}. @else todas as etapas aprovaram. @endif
                    <a href="{{ route('projetos.aprovacao', $projeto) }}">Ver o fluxo</a></p>
            @endif

            @can('projetos.aprovar_fase')
                @if ($n === \App\Models\Projeto::FASE_MAXIMA)
                    <p class="vazio">Fase final: não há próxima aprovação.</p>
                @elseif ($n >= $projeto->fase_atual)
                    <form method="POST" action="{{ route('projetos.fase', $projeto) }}">
                        @csrf
                        <fieldset @disabled($bloqueada) class="grupo-fase">
                            <label for="parecer-{{ $n }}">Parecer da aprovação de fase
                                @if ($modo === 'obrigatorio') (obrigatório) @elseif ($modo === 'aviso') (recomendado) @else (opcional) @endif
                            </label>
                            <textarea id="parecer-{{ $n }}" name="parecer" rows="3" maxlength="2000">{{ $n === $projeto->fase_atual ? old('parecer') : '' }}</textarea>
                            <button type="submit" name="decisao" value="aprovar">Aprovar e avançar de fase</button>
                            <button type="submit" name="decisao" value="devolver" class="secundario" @disabled($n === 0)>Devolver (exige parecer)</button>
                        </fieldset>
                    </form>
                @endif
            @endcan

            <h3>Registros desta fase</h3>
            <table>
                <thead><tr><th>Quando</th><th>Decisão</th><th>Fases</th><th>Por</th><th>Parecer</th></tr></thead>
                <tbody>
                @forelse ($projeto->portoes->where('de_fase', $n) as $registro)
                    <tr>
                        <td>{{ $registro->criado_em->timezone('America/Sao_Paulo')->format('d/m/Y H:i') }}</td>
                        <td>{{ $registro->decisao === 'aprovado' ? 'Aprovado' : 'Devolvido' }}</td>
                        <td>{{ $registro->de_fase }} → {{ $registro->para_fase }}</td>
                        <td>{{ $registro->decididoPor?->name ?? '-' }}</td>
                        <td>{{ $registro->parecer ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="vazio">Nenhuma decisão registrada nesta fase.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    @endforeach
    </div>
</section>
@push('scripts')
    <script src="{{ \App\Support\Assets::url('js/abas-fases.js') }}" defer></script>
@endpush
