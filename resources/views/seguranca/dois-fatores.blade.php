@extends('layouts.app')
@section('titulo', 'Segurança (2FA)')
@section('conteudo')
    <section class="painel-card formulario">
        <h2 class="secao">Autenticação em dois fatores</h2>
        <p>Para usar o sistema é obrigatório proteger a conta com um aplicativo autenticador
            (Google Authenticator, Microsoft Authenticator, Authy, 1Password etc.).</p>
        <p id="msg" class="erro" role="alert" hidden></p>

        <section id="passo-senha" hidden>
            <p>Confirme sua senha para continuar.</p>
            <label for="senha">Senha</label>
            <input id="senha" type="password" autocomplete="current-password">
            <button type="button" id="btn-senha">Confirmar senha</button>
        </section>

        <section id="passo-inicio">
            <button type="button" id="btn-iniciar">Começar</button>
        </section>

        <section id="passo-qr" hidden>
            <p>1. Leia o QR code no aplicativo autenticador.</p>
            <div id="qr"></div>
            <p>Ou digite a chave manualmente: <code id="chave"></code></p>
            <p>2. Digite o código de 6 dígitos que o aplicativo mostrar.</p>
            <label for="codigo">Código</label>
            <input id="codigo" type="text" inputmode="numeric" autocomplete="one-time-code">
            <button type="button" id="btn-confirmar">Confirmar</button>
        </section>

        <section id="passo-codigos" hidden>
            <p><strong>Guarde estes códigos de recuperação em local seguro</strong> (gerenciador de senhas).
                Cada um vale uma vez e só aparece agora.</p>
            <pre id="codigos"></pre>
            <a class="botao" href="{{ route('painel') }}">Já guardei, continuar</a>
        </section>
    </section>
@endsection
@push('scripts')
    <script src="{{ \App\Support\Assets::url('js/dois-fatores.js') }}"></script>
@endpush
