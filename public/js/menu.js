(function () {
    'use strict';
    var CHAVE = 'trilho-expandido';
    var corpo = document.body;

    function ler() {
        try { return window.localStorage.getItem(CHAVE); } catch (e) { return null; }
    }
    function gravar(valor) {
        try { window.localStorage.setItem(CHAVE, valor); } catch (e) { /* preferencia opcional */ }
    }

    // Trilho de icones a esquerda: mostra ou esconde os nomes.
    var botaoTrilho = document.getElementById('alternar-trilho');
    function aplicarTrilho(expandido) {
        corpo.classList.toggle('trilho-expandido', expandido);
        if (botaoTrilho) { botaoTrilho.setAttribute('aria-expanded', expandido ? 'true' : 'false'); }
    }
    aplicarTrilho(ler() === '1');
    if (botaoTrilho) {
        botaoTrilho.addEventListener('click', function () {
            var expandido = !corpo.classList.contains('trilho-expandido');
            aplicarTrilho(expandido);
            gravar(expandido ? '1' : '0');
        });
    }

    // Gaveta (menu hamburguer) para tela estreita ou celular na horizontal.
    var gaveta = document.getElementById('gaveta');
    var fundo = document.getElementById('gaveta-fundo');
    var hamburguer = document.getElementById('alternar-menu');
    if (!gaveta || !fundo || !hamburguer) { return; }

    function abrirGaveta(abrir) {
        gaveta.hidden = !abrir;
        fundo.hidden = !abrir;
        hamburguer.setAttribute('aria-expanded', abrir ? 'true' : 'false');
        if (abrir) {
            var primeiro = gaveta.querySelector('a');
            if (primeiro) { primeiro.focus(); }
        } else {
            hamburguer.focus();
        }
    }

    hamburguer.addEventListener('click', function () { abrirGaveta(gaveta.hidden); });
    fundo.addEventListener('click', function () { abrirGaveta(false); });
    gaveta.addEventListener('click', function (e) {
        if (e.target.closest('[data-fechar-gaveta]')) { abrirGaveta(false); }
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !gaveta.hidden) { abrirGaveta(false); }
    });

    // Ao girar a tela ou redimensionar para o layout largo, a gaveta fecha.
    var compacto = window.matchMedia('(max-width: 959px), (max-height: 480px)');
    function aoMudar(e) { if (!e.matches && !gaveta.hidden) { abrirGaveta(false); } }
    if (compacto.addEventListener) { compacto.addEventListener('change', aoMudar); } else { compacto.addListener(aoMudar); }

    // Menu da conta: fecha ao clicar fora.
    document.addEventListener('click', function (e) {
        document.querySelectorAll('details.conta[open]').forEach(function (d) {
            if (!d.contains(e.target)) { d.removeAttribute('open'); }
        });
    });
})();
