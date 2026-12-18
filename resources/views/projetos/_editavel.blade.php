@php($vazio = $vazio ?? 'Não informado')
@can('projetos.editar')
    <span class="editavel" data-editavel data-url="{{ $url ?? route('projetos.campo', [$projeto, $campo]) }}" data-tipo="{{ $tipo }}" data-valor="{{ $valor }}" data-vazio="{{ $vazio }}"@isset($opcoes) data-opcoes="{{ json_encode($opcoes) }}"@endisset role="button" tabindex="0" title="Clique para editar">@if ($exibicao !== null && $exibicao !== ''){{ $exibicao }}@else<span class="vazio">{{ $vazio }}</span>@endif</span>
@else
    @if ($exibicao !== null && $exibicao !== ''){{ $exibicao }}@else<span class="vazio">{{ $vazio }}</span>@endif
@endcan
