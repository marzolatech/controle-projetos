(function () {
    'use strict';

    var NS = 'http://www.w3.org/2000/svg';

    function icone(aberto) {
        var svg = document.createElementNS(NS, 'svg');
        svg.setAttribute('viewBox', '0 0 24 24');
        svg.setAttribute('width', '18');
        svg.setAttribute('height', '18');
        svg.setAttribute('fill', 'none');
        svg.setAttribute('stroke', 'currentColor');
        svg.setAttribute('stroke-width', '1.8');
        svg.setAttribute('stroke-linecap', 'round');
        svg.setAttribute('stroke-linejoin', 'round');
        svg.setAttribute('aria-hidden', 'true');

        var olho = document.createElementNS(NS, 'path');
        olho.setAttribute('d', 'M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z');
        var pupila = document.createElementNS(NS, 'circle');
        pupila.setAttribute('cx', '12');
        pupila.setAttribute('cy', '12');
        pupila.setAttribute('r', '3');
        svg.appendChild(olho);
        svg.appendChild(pupila);

        if (aberto) {
            var risco = document.createElementNS(NS, 'path');
            risco.setAttribute('d', 'M4 4l16 16');
            svg.appendChild(risco);
        }

        return svg;
    }

    // Todo campo de senha ganha o botao de olho (mostrar ou esconder o que foi digitado).
    document.querySelectorAll('input[type="password"]').forEach(function (campo) {
        var caixa = campo.closest('.campo');

        if (!caixa) {
            caixa = document.createElement('div');
            caixa.className = 'campo-senha';
            campo.parentNode.insertBefore(caixa, campo);
            caixa.appendChild(campo);
        }

        if (caixa.querySelector('.olho')) { return; }

        var botao = document.createElement('button');
        botao.type = 'button';
        botao.className = 'olho';
        botao.setAttribute('aria-pressed', 'false');
        botao.setAttribute('aria-label', 'Mostrar a senha');
        botao.appendChild(icone(false));
        caixa.appendChild(botao);

        botao.addEventListener('click', function () {
            var mostrar = campo.type === 'password';
            campo.type = mostrar ? 'text' : 'password';
            botao.setAttribute('aria-pressed', mostrar ? 'true' : 'false');
            botao.setAttribute('aria-label', mostrar ? 'Esconder a senha' : 'Mostrar a senha');
            botao.replaceChild(icone(mostrar), botao.firstChild);
        });
    });
})();
