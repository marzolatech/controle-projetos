<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('titulo') - Marzola Tech</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <script src="{{ asset('js/menu.js') }}" defer></script>
    <script src="{{ asset('js/modais.js') }}" defer></script>
</head>
@php($usuario = auth()->user())
<body class="com-painel">
<div class="estrutura">
    <nav class="menu" id="menu-lateral" aria-label="Menu principal">
        <div class="menu-marca">
            <a href="{{ route('painel') }}" title="Ir para o painel">
                @if ($usuario->empresa?->logo_path)
                    <img src="{{ route('empresa.logo') }}?v={{ md5($usuario->empresa->logo_path) }}" alt="Logo de {{ $usuario->empresa->nome }}">
                @else
                    <span>{{ $usuario->empresa?->nome ?? 'Marzola Tech' }}</span>
                @endif
            </a>
        </div>
        <ul>
            <li><a href="{{ route('painel') }}" @class(['ativo' => request()->routeIs('painel')]) title="Painel">@include('layouts._icone', ['nome' => 'painel'])<span>Painel</span></a></li>
            @if ($usuario->is_admin)
                <li><a href="{{ route('admin.empresas.index') }}" @class(['ativo' => request()->routeIs('admin.*')]) title="Empresas e usuários">@include('layouts._icone', ['nome' => 'empresa'])<span>Empresas e usuários</span></a></li>
            @endif
            @can('projetos.ver')
                <li><a href="{{ route('projetos.index') }}" @class(['ativo' => request()->routeIs('projetos.*')]) title="Projetos">@include('layouts._icone', ['nome' => 'projetos'])<span>Projetos</span></a></li>
            @endcan
            @can('itens.ver')
                <li><a href="{{ route('itens.index') }}" @class(['ativo' => request()->routeIs('itens.*')]) title="Itens e revisões">@include('layouts._icone', ['nome' => 'itens'])<span>Itens e revisões</span></a></li>
            @endcan
            @can('usuarios.ver')
                <li><a href="{{ route('equipe.index') }}" @class(['ativo' => request()->routeIs('equipe.*')]) title="Equipe">@include('layouts._icone', ['nome' => 'equipe'])<span>Equipe</span></a></li>
            @endcan
        </ul>

        <details class="conta">
            <summary title="Conta e configurações">
                @include('layouts._avatar', ['usuario' => $usuario])
                <span class="nome-conta">{{ $usuario->name }}</span>
                @include('layouts._icone', ['nome' => 'engrenagem'])
            </summary>
            <ul>
                <li><a href="{{ route('perfil.edit') }}">Meu perfil</a></li>
                <li><a href="{{ route('seguranca.2fa') }}">Segurança (2FA)</a></li>
                @can('usuarios.ver')<li><a href="{{ route('equipe.cargos.index') }}">Cargos e permissões</a></li>@endcan
                @can('configuracoes.ver')
                    <li><a href="{{ route('configuracoes.segmentos.index') }}">Segmentos normativos</a></li>
                    <li><a href="{{ route('configuracoes.empresa.edit') }}">Dados da empresa</a></li>
                @endcan
            </ul>
        </details>
    </nav>

    <div class="principal">
        <header class="topo">
            <button type="button" class="botao-icone" id="alternar-menu" aria-controls="menu-lateral" aria-expanded="true" aria-label="Recolher ou expandir o menu">
                @include('layouts._icone', ['nome' => 'menu'])
            </button>
            <h1>@yield('titulo')</h1>
            @yield('acoes-topo')
            <form method="POST" action="{{ route('logout') }}" class="sair">
                @csrf
                <button type="submit" class="botao-icone" aria-label="Sair" title="Sair">
                    @include('layouts._icone', ['nome' => 'sair'])<span class="rotulo-sair">Sair</span>
                </button>
            </form>
        </header>

        <main class="conteudo">
            @yield('conteudo')
        </main>
    </div>
</div>
@stack('modais')
@stack('scripts')
</body>
</html>
