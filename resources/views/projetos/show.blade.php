@extends('layouts.app')
@section('titulo', $projeto->codigo.' · '.$projeto->nome)
@section('titulo_html')<span class="titulo-codigo">{{ $projeto->codigo }} ·</span> @include('projetos._editavel', ['campo' => 'nome', 'tipo' => 'texto', 'valor' => $projeto->nome, 'exibicao' => $projeto->nome])@endsection
@section('classe', 'largo')
@section('trilho')
    @include('projetos._trilho', ['aba' => 'resumo'])
@endsection
@section('miniatura')
    <button type="button" @class(['miniatura-projeto', 'sem-foto' => ! $projeto->fotoUrl()]) data-modal="foto-projeto" title="{{ $projeto->fotoUrl() ? 'Ver a foto do projeto' : 'Este projeto ainda não tem foto' }}" aria-label="Foto do projeto {{ $projeto->codigo }}">
        @if ($projeto->fotoUrl())
            <img src="{{ $projeto->fotoUrl() }}" alt="" width="56" height="56">
        @else
            @include('layouts._icone', ['nome' => 'olho', 'tamanho' => 26])
        @endif
    </button>
@endsection
@section('conteudo')
    @include('_mensagens')
    @include('projetos._foto_modal')
    <section class="painel-card ficha-projeto">
        <dl class="ficha-dados">
            <dt>Descrição</dt>
            <dd>@include('projetos._editavel', ['campo' => 'descricao', 'tipo' => 'texto-longo', 'valor' => $projeto->descricao, 'exibicao' => $projeto->descricao, 'vazio' => 'Clique para descrever o projeto'])</dd>
            <dt>Responsável</dt>
            <dd>@include('projetos._editavel', ['campo' => 'responsavel_id', 'tipo' => 'selecao', 'valor' => $projeto->responsavel_id, 'exibicao' => $projeto->responsavel?->name, 'opcoes' => $usuarios->map(fn ($u) => ['valor' => $u->id, 'texto' => $u->name])->values()])</dd>
            <dt>Início previsto</dt>
            <dd>@include('projetos._editavel', ['campo' => 'inicio_previsto', 'tipo' => 'data', 'valor' => $projeto->inicio_previsto?->format('Y-m-d'), 'exibicao' => $projeto->inicio_previsto?->format('d/m/Y')])</dd>
            <dt>Fim previsto</dt>
            <dd>@include('projetos._editavel', ['campo' => 'fim_previsto', 'tipo' => 'data', 'valor' => $projeto->fim_previsto?->format('Y-m-d'), 'exibicao' => $projeto->fim_previsto?->format('d/m/Y')])</dd>
            @foreach ($camposExtras as $c)
                @php
                    $v = $valoresExtras[$c->id] ?? null;
                    $opcoesCampo = collect($c->escolhas())->map(fn ($texto, $valor) => ['valor' => (string) $valor, 'texto' => $texto])->prepend(['valor' => '', 'texto' => '— nenhum —'])->values();
                @endphp
                <dt>{{ $c->nome }}</dt>
                <dd>@include('projetos._editavel', ['campo' => 'extra-'.$c->id, 'url' => route('projetos.campo-extra', [$projeto, $c]), 'tipo' => match ($c->tipo) { 'data' => 'data', 'lista', 'sim_nao' => 'selecao', default => 'texto' }, 'valor' => $v, 'exibicao' => $c->exibir($v), 'opcoes' => in_array($c->tipo, ['lista', 'sim_nao']) ? $opcoesCampo : null])</dd>
            @endforeach
        </dl>
    </section>

    @include('projetos._fases')
@endsection
@push('scripts')
    <script src="{{ \App\Support\Assets::url('js/edicao-inline.js') }}" defer></script>
    <script src="{{ \App\Support\Assets::url('js/foto-projeto.js') }}" defer></script>
@endpush
