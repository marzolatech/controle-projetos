@extends('layouts.app')
@section('titulo', $projeto->codigo.' · '.$projeto->nome)
@section('classe', 'largo')
@section('trilho')
    @include('projetos._trilho', ['aba' => 'resumo'])
@endsection
@section('conteudo')
    @include('_mensagens')
    <section class="painel-card ficha-projeto">
        <div class="ficha-foto">
            @if ($projeto->fotoUrl())
                <img src="{{ $projeto->fotoUrl() }}" alt="Foto do projeto {{ $projeto->codigo }}" width="160" height="160">
            @else
                <span class="foto-vazia" role="img" aria-label="Projeto sem foto">@include('layouts._icone', ['nome' => 'projetos', 'tamanho' => 48])</span>
            @endif
            @can('projetos.editar')
                <form method="POST" action="{{ route('projetos.foto.salvar', $projeto) }}" enctype="multipart/form-data" class="foto-envio">
                    @csrf
                    <label class="botao-arquivo" for="foto-projeto">{{ $projeto->foto_path ? 'Trocar foto' : 'Adicionar foto' }}</label>
                    <input id="foto-projeto" type="file" name="foto" accept="image/jpeg,image/png,image/webp" data-envio-automatico>
                </form>
                @if ($projeto->foto_path)
                    <form method="POST" action="{{ route('projetos.foto.remover', $projeto) }}" class="foto-envio">
                        @csrf @method('DELETE')
                        <button type="submit" class="secundario">Remover foto</button>
                    </form>
                @endif
            @endcan
        </div>
        <dl class="ficha-dados">
            <dt>Nome</dt>
            <dd>@include('projetos._editavel', ['campo' => 'nome', 'tipo' => 'texto', 'valor' => $projeto->nome, 'exibicao' => $projeto->nome])</dd>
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
