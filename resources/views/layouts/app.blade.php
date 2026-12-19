<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('titulo') - Marzola Tech</title>
    <link rel="stylesheet" href="{{ \App\Support\Assets::url('css/app.css') }}">
    <script src="{{ \App\Support\Assets::url('js/menu.js') }}" defer></script>
    <script src="{{ \App\Support\Assets::url('js/modais.js') }}" defer></script>
    <script src="{{ \App\Support\Assets::url('js/relogio.js') }}" defer></script>
    <script src="{{ \App\Support\Assets::url('js/senha-olho.js') }}" defer></script>
</head>
@php($usuario = auth()->user())
<body class="com-painel">
<header class="barra-topo">
    <button type="button" class="botao-topo so-compacto" id="alternar-menu" aria-controls="gaveta" aria-expanded="false" aria-label="Abrir o menu">
        @include('layouts._icone', ['nome' => 'menu'])
    </button>

    <a class="marca" href="{{ route('painel') }}" title="Ir para a Visão Geral">
        @if ($usuario->empresa?->logo_path)
            <img src="{{ route('empresa.logo') }}?v={{ md5($usuario->empresa->logo_path) }}" alt="Logo de {{ $usuario->empresa->nome }}">
        @else
            <span class="marca-nome">{{ $usuario->empresa?->nome ?? 'Marzola Tech' }}</span>
        @endif
        <span class="marca-sistema">Sistema de Engenharia</span>
    </a>

    @can('itens.ver')
        <form class="busca-topo" method="GET" action="{{ route('itens.index') }}" role="search">
            @include('layouts._icone', ['nome' => 'busca'])
            <input type="search" name="q" placeholder="Buscar item por código ou descrição…" aria-label="Buscar item" maxlength="80">
        </form>
    @else
        <span class="busca-topo-vazia"></span>
    @endcan

    <div class="acoes-barra">
        <a class="botao-topo sino" href="{{ route('painel') }}" title="{{ $pendentesLiberacao ? $pendentesLiberacao.' aguardando liberação' : 'Sem pendências' }}" aria-label="Pendências">
            @include('layouts._icone', ['nome' => 'sino'])
            @if ($pendentesLiberacao)<span class="selo">{{ $pendentesLiberacao }}</span>@endif
        </a>
        <button type="button" class="botao-topo" data-modal="ajuda" title="Ajuda" aria-label="Ajuda">
            @include('layouts._icone', ['nome' => 'ajuda'])
        </button>
        <details class="conta">
            <summary class="botao-topo" title="{{ $usuario->name }}" aria-label="Conta de {{ $usuario->name }}">
                @include('layouts._avatar', ['usuario' => $usuario])
            </summary>
            <div class="conta-menu">
                <p class="conta-nome">{{ $usuario->name }}<small>{{ $usuario->cargo?->nome ?? ($usuario->is_admin ? 'Administrador do sistema' : '') }}</small></p>
                <a href="{{ route('perfil.edit') }}">Meu perfil</a>
                <a href="{{ route('seguranca.2fa') }}">Segurança (2FA)</a>
            </div>
        </details>
        <form method="POST" action="{{ route('logout') }}" class="sair">
            @csrf
            <button type="submit" class="botao-topo" aria-label="Sair" title="Sair">
                @include('layouts._icone', ['nome' => 'sair'])<span class="rotulo-sair">Sair</span>
            </button>
        </form>
    </div>
</header>

@php($dentroDaSecao = ($navegacao['atual']['chave'] ?? 'visao') !== 'visao')
<nav @class(['barra-abas', 'barra-secao' => $dentroDaSecao]) aria-label="Seções do sistema">
    @if ($dentroDaSecao)
        <a href="{{ route('painel') }}" class="voltar" title="Voltar à Visão Geral" aria-label="Voltar à Visão Geral">@include('layouts._icone', ['nome' => 'chevron'])</a>
        <strong class="secao-atual" aria-current="page">{{ $navegacao['atual']['rotulo'] }}</strong>
        <div class="opcoes-secao">@yield('barra-secao')</div>
    @else
        <ul class="abas">
            @foreach ($navegacao['secoes'] as $secao)
                <li><a href="{{ $secao['url'] }}" @class(['ativo' => $secao['ativo']]) @if ($secao['ativo']) aria-current="page" @endif>{{ $secao['rotulo'] }}</a></li>
            @endforeach
        </ul>
    @endif
    <div class="estado">
        <span class="situacao"><i class="ponto"></i>Ambiente: {{ config('seguranca.ambiente') }}</span>
        <time id="relogio" class="relogio" datetime="{{ now()->timezone('America/Sao_Paulo')->toIso8601String() }}">{{ now()->timezone('America/Sao_Paulo')->format('d/m/Y, H:i') }}</time>
    </div>
</nav>

<div class="corpo">
    <nav class="trilho" id="menu-lateral" aria-label="Páginas da seção">
        @hasSection('trilho')
            @yield('trilho')
        @else
            <ul>
                @foreach (($navegacao['atual']['filhos'] ?? []) as $filho)
                    <li><a href="{{ $filho['url'] }}" @class(['ativo' => $filho['ativo']]) title="{{ $filho['rotulo'] }}">@include('layouts._icone', ['nome' => $filho['icone']])<span>{{ $filho['rotulo'] }}</span></a></li>
                @endforeach
            </ul>
        @endif
        <button type="button" class="trilho-alternar" id="alternar-trilho" aria-label="Mostrar ou esconder os nomes do menu" aria-expanded="false">
            @include('layouts._icone', ['nome' => 'chevron'])
        </button>
    </nav>

    <main class="conteudo @yield('classe')">
        <div class="titulo-pagina">
            @yield('miniatura')
            <h1>@hasSection('titulo_html')@yield('titulo_html')@else @yield('titulo')@endif</h1>
            <div class="acoes-pagina">@yield('acoes-topo')</div>
        </div>
        @yield('conteudo')
    </main>
</div>

{{-- Gaveta do menu hamburguer (telas estreitas ou na horizontal em celular) --}}
<div class="gaveta-fundo" id="gaveta-fundo" hidden></div>
<nav class="gaveta" id="gaveta" aria-label="Menu" hidden>
    <div class="gaveta-cabecalho">
        <strong>{{ $usuario->empresa?->nome ?? 'Marzola Tech' }}</strong>
        <button type="button" class="botao-topo" data-fechar-gaveta aria-label="Fechar o menu">@include('layouts._icone', ['nome' => 'fechar'])</button>
    </div>
    <ul>
        @foreach ($navegacao['secoes'] as $secao)
            <li>
                <a href="{{ $secao['url'] }}" @class(['gaveta-secao', 'ativo' => $secao['ativo']])>@include('layouts._icone', ['nome' => $secao['icone']])<span>{{ $secao['rotulo'] }}</span></a>
                @if (count($secao['filhos']) > 1)
                    <ul>
                        @foreach ($secao['filhos'] as $filho)
                            <li><a href="{{ $filho['url'] }}" @class(['ativo' => $filho['ativo']])>{{ $filho['rotulo'] }}</a></li>
                        @endforeach
                    </ul>
                @endif
            </li>
        @endforeach
    </ul>
</nav>

<x-modal id="ajuda" titulo="Ajuda">
    <p>Aqui ficarão os informativos sobre o funcionamento do sistema: como cadastrar projetos e itens, criar e liberar revisões, e como usar os recursos de segurança.</p>
    <p class="vazio">O conteúdo será publicado quando o sistema estiver completo.</p>
</x-modal>
@stack('modais')
@stack('scripts')
</body>
</html>
