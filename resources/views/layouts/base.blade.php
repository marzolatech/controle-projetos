<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('titulo') - Marzola Tech</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <script src="{{ asset('js/relogio.js') }}" defer></script>
    <script src="{{ asset('js/visitante.js') }}" defer></script>
</head>
<body class="visitante">
<header class="barra-topo barra-visitante">
    <span class="marca">
        @include('layouts._icone', ['nome' => 'engrenagem-pulso', 'tamanho' => 28])
        <span class="marca-nome">Marzola Tech</span>
        <span class="marca-sistema">Sistema de Engenharia</span>
    </span>
    <div class="estado">
        <span class="situacao"><i class="ponto"></i>Ambiente: {{ config('seguranca.ambiente') }}</span>
        <time id="relogio" class="relogio" datetime="{{ now()->timezone('America/Sao_Paulo')->toIso8601String() }}">{{ now()->timezone('America/Sao_Paulo')->format('d/m/Y, H:i') }}</time>
    </div>
</header>
<main class="cartao-visitante @yield('classe')">
    <div class="visitante-cabeca">
        <span class="visitante-icone">@include('layouts._icone', ['nome' => 'engrenagem-pulso', 'tamanho' => 44])</span>
        <h1>@yield('titulo')</h1>
        <p class="visitante-sub">Sistema de Engenharia</p>
    </div>
    @yield('conteudo')
    <footer class="visitante-rodape">
        <strong>Marzola Tech · Sistema de Engenharia</strong>
        <span>Acesso restrito a usuários autorizados. Registro de auditoria ativo.</span>
    </footer>
</main>
@stack('scripts')
</body>
</html>
