(function () {
    'use strict';
    var CHAVE = 'menu-recolhido';
    var corpo = document.body;
    var botao = document.getElementById('alternar-menu');
    if (!botao) { return; }

    function ler() {
        try { return window.localStorage.getItem(CHAVE); } catch (e) { return null; }
    }
    function gravar(valor) {
        try { window.localStorage.setItem(CHAVE, valor); } catch (e) { /* preferencia opcional */ }
    }
    function aplicar(recolhido) {
        corpo.classList.toggle('menu-recolhido', recolhido);
        botao.setAttribute('aria-expanded', recolhido ? 'false' : 'true');
    }

    var salvo = ler();
    aplicar(salvo === null ? window.innerWidth < 800 : salvo === '1');

    // Em tela estreita o menu e uma camada: fecha ao escolher uma opcao.
    document.getElementById('menu-lateral').addEventListener('click', function (e) {
        if (window.innerWidth < 800 && e.target.closest('a')) { aplicar(true); }
    });

    botao.addEventListener('click', function () {
        var recolhido = !corpo.classList.contains('menu-recolhido');
        aplicar(recolhido);
        gravar(recolhido ? '1' : '0');
    });
})();
