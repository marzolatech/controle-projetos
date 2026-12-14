(function () {
    'use strict';

    function abrir(dialogo) {
        if (dialogo && typeof dialogo.showModal === 'function' && !dialogo.open) {
            dialogo.showModal();
            var campo = dialogo.querySelector('input:not([type=hidden]):not([disabled]), select, textarea');
            if (campo) { campo.focus(); }
        }
    }

    // Botoes e links com data-modal="id" abrem a janela correspondente.
    document.addEventListener('click', function (evento) {
        var gatilho = evento.target.closest('[data-modal]');
        if (gatilho) {
            var alvo = document.getElementById(gatilho.getAttribute('data-modal'));
            if (alvo) { evento.preventDefault(); abrir(alvo); }
            return;
        }

        var fechar = evento.target.closest('[data-fechar-modal]');
        if (fechar) {
            var aberto = fechar.closest('dialog');
            if (aberto) { aberto.close(); }
            return;
        }

        // Clique no fundo escurecido (fora da caixa) fecha a janela.
        if (evento.target.tagName === 'DIALOG' && evento.target.classList.contains('modal')) {
            evento.target.close();
        }
    });

    // Janelas com erro de validacao voltam abertas (data-abrir).
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('dialog.modal[data-abrir]').forEach(abrir);
    });
})();
