(function () {
    'use strict';

    var area = document.getElementById('calendario-area');
    var grade = document.getElementById('calendario-grade');
    if (!area || !grade) { return; }

    var LIMITE_INICIO = 8; // px antes de considerar que e um arrasto (e nao um clique numa tarefa)
    var inicioX = null, dx = 0, arrastando = false, ocupado = false, ponteiro = null;

    function largura() { return area.getBoundingClientRect().width || 1; }

    function mover(valor, animar) {
        grade.classList.toggle('animando', !!animar);
        grade.style.transform = valor ? 'translateX(' + valor + 'px)' : '';
        grade.style.opacity = animar && valor ? '0.35' : '';
    }

    area.addEventListener('pointerdown', function (e) {
        if (ocupado || (e.pointerType === 'mouse' && e.button !== 0)) { return; }
        inicioX = e.clientX; dx = 0; arrastando = false; ponteiro = e.pointerId;
    });

    area.addEventListener('pointermove', function (e) {
        if (inicioX === null || e.pointerId !== ponteiro) { return; }
        dx = e.clientX - inicioX;
        if (!arrastando && Math.abs(dx) > LIMITE_INICIO) {
            arrastando = true;
            area.classList.add('arrastando');
            try { area.setPointerCapture(e.pointerId); } catch (erro) { /* sem captura, segue igual */ }
        }
        if (arrastando) { mover(dx, false); }
    });

    function terminar(e) {
        if (inicioX === null || (e && e.pointerId !== ponteiro)) { return; }
        var foiArrasto = arrastando;
        inicioX = null; arrastando = false;
        area.classList.remove('arrastando');
        if (!foiArrasto) { return; }

        if (Math.abs(dx) >= largura() / 2) {
            var destino = dx > 0 ? area.getAttribute('data-anterior') : area.getAttribute('data-proximo');
            ocupado = true;
            mover(dx > 0 ? largura() : -largura(), true);
            window.setTimeout(function () { window.location.href = destino; }, 180);
        } else {
            mover(0, true);
        }
    }
    area.addEventListener('pointerup', terminar);
    area.addEventListener('pointercancel', terminar);

    // Depois de arrastar, o clique que o navegador gera nao deve abrir a tarefa sob o ponteiro.
    area.addEventListener('click', function (e) {
        if (Math.abs(dx) > LIMITE_INICIO) { e.preventDefault(); e.stopPropagation(); dx = 0; }
    }, true);
})();
