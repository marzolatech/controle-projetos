<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('titulo') - Marzola Tech</title>
    <link rel="stylesheet" href="{{ \App\Support\Assets::url('css/app.css') }}">
    <script src="{{ \App\Support\Assets::url('js/relogio.js') }}" defer></script>
    <script src="{{ \App\Support\Assets::url('js/senha-olho.js') }}" defer></script>
    <script src="{{ \App\Support\Assets::url('js/modais.js') }}" defer></script>
</head>
<body class="visitante">
<header class="barra-topo barra-visitante">
    <a class="marca" href="{{ route('login') }}" title="Ir para o início">
        <img class="marca-logo" src="{{ asset('img/logo-claro.png') }}" alt="" width="32" height="32">
        <span class="marca-nome">Marzola Tech</span>
        <span class="marca-sistema">Sistema de Engenharia</span>
    </a>
    <div class="estado">
        <span class="situacao"><i class="ponto"></i>Ambiente: {{ config('seguranca.ambiente') }}</span>
        <time id="relogio" class="relogio" datetime="{{ now()->timezone('America/Sao_Paulo')->toIso8601String() }}">{{ now()->timezone('America/Sao_Paulo')->format('d/m/Y, H:i') }}</time>
    </div>
</header>
<main class="cartao-visitante @yield('classe')">
    <div class="visitante-cabeca">
        <img class="visitante-icone" src="{{ asset('img/logo-laranja.png') }}" alt="" width="64" height="65">
        <h1>@yield('titulo')</h1>
        <p class="visitante-sub">Gestão de Engenharia</p>
    </div>
    @yield('conteudo')
    <footer class="visitante-rodape">
        <strong>Marzola Tech · Sistema de Engenharia</strong>
        <span>Acesso restrito a usuários autorizados. Registro de auditoria ativo.</span>
    </footer>
</main>
@stack('modais')
@stack('scripts')
</body>
</html>
