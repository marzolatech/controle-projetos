(function () {
    'use strict';

    // Botao de olho: mostra ou esconde o texto do campo de senha.
    document.querySelectorAll('[data-alternar-senha]').forEach(function (botao) {
        var campo = document.getElementById(botao.getAttribute('data-alternar-senha'));
        if (!campo) { return; }

        botao.addEventListener('click', function () {
            var mostrar = campo.type === 'password';
            campo.type = mostrar ? 'text' : 'password';
            botao.setAttribute('aria-pressed', mostrar ? 'true' : 'false');
            botao.setAttribute('aria-label', mostrar ? 'Esconder a senha' : 'Mostrar a senha');
        });
    });
})();
