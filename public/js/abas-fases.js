(function () {
    'use strict';

    var raiz = document.getElementById('fases-projeto');
    if (!raiz) { return; }

    var abas = [].slice.call(raiz.querySelectorAll('[role=tab]'));
    var paineis = [].slice.call(raiz.querySelectorAll('[role=tabpanel]'));

    function ativar(n, foco) {
        abas.forEach(function (aba) {
            var ligada = aba.getAttribute('data-fase') === String(n);
            aba.setAttribute('aria-selected', ligada ? 'true' : 'false');
            aba.tabIndex = ligada ? 0 : -1;
            if (ligada && foco) { aba.focus(); }
        });
        paineis.forEach(function (painel) {
            painel.hidden = painel.getAttribute('data-fase') !== String(n);
        });
    }

    abas.forEach(function (aba, indice) {
        aba.addEventListener('click', function () {
            var n = aba.getAttribute('data-fase');
            ativar(n, false);
            if (window.history && window.history.replaceState) { window.history.replaceState(null, '', '#fase-' + n); }
        });
        aba.addEventListener('keydown', function (e) {
            var destino = null;
            if (e.key === 'ArrowRight') { destino = abas[(indice + 1) % abas.length]; }
            if (e.key === 'ArrowLeft') { destino = abas[(indice - 1 + abas.length) % abas.length]; }
            if (e.key === 'Home') { destino = abas[0]; }
            if (e.key === 'End') { destino = abas[abas.length - 1]; }
            if (destino) { e.preventDefault(); ativar(destino.getAttribute('data-fase'), true); }
        });
    });

    var guia = /^#fase-(\d+)$/.exec(window.location.hash || '');
    if (guia && raiz.querySelector('#fase-' + guia[1])) { ativar(guia[1], false); }
})();
