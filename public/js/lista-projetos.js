(function () {
    'use strict';

    var raiz = document.getElementById('lista-projetos');
    var fichas = document.getElementById('ver-fichas');
    var imagens = document.getElementById('ver-imagens');
    if (!raiz || !fichas || !imagens) { return; }

    // Preferencias leves, so deste navegador.
    function ler(chave, padrao) {
        try {
            var valor = window.localStorage.getItem(chave);
            return valor === null ? padrao : valor === '1';
        } catch (e) { return padrao; }
    }
    function gravar(chave, valor) {
        try { window.localStorage.setItem(chave, valor ? '1' : '0'); } catch (e) { /* opcional */ }
    }
    function aplicar() {
        raiz.classList.toggle('visao-fichas', fichas.checked);
        raiz.classList.toggle('visao-lista', !fichas.checked);
        raiz.classList.toggle('sem-imagens', !imagens.checked);
    }

    fichas.checked = ler('projetos.fichas', false);
    imagens.checked = ler('projetos.imagens', true);
    aplicar();

    fichas.addEventListener('change', function () { gravar('projetos.fichas', fichas.checked); aplicar(); });
    imagens.addEventListener('change', function () { gravar('projetos.imagens', imagens.checked); aplicar(); });
})();
