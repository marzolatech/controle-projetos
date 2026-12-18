(function () {
    'use strict';

    // Filtro de fase: envia o formulario ao mudar.
    document.addEventListener('change', function (e) {
        var campo = e.target.closest ? e.target.closest('[data-enviar-ao-mudar]') : null;
        if (campo && campo.form) { campo.form.submit(); }
    });

    var quadro = document.getElementById('quadro-tarefas');
    if (!quadro || quadro.getAttribute('data-editar') !== '1') { return; }

    var meta = document.querySelector('meta[name=csrf-token]');
    var token = meta ? meta.getAttribute('content') : '';
    var arrastado = null;

    function contar() {
        [].forEach.call(quadro.querySelectorAll('.coluna'), function (coluna) {
            coluna.querySelector('.contagem').textContent = coluna.querySelectorAll('.cartao').length;
        });
    }

    function posicaoDepois(zona, y) {
        var outros = [].filter.call(zona.querySelectorAll('.cartao'), function (c) { return c !== arrastado; });
        for (var i = 0; i < outros.length; i++) {
            var caixa = outros[i].getBoundingClientRect();
            if (y < caixa.top + caixa.height / 2) { return outros[i]; }
        }
        return null;
    }

    quadro.addEventListener('dragstart', function (e) {
        var cartao = e.target.closest('.cartao');
        if (!cartao || cartao.getAttribute('draggable') !== 'true') { return; }
        arrastado = cartao;
        cartao.classList.add('arrastando');
        e.dataTransfer.effectAllowed = 'move';
        try { e.dataTransfer.setData('text/plain', cartao.getAttribute('data-id')); } catch (x) { /* navegadores antigos */ }
    });

    quadro.addEventListener('dragover', function (e) {
        var zona = e.target.closest('[data-zona]');
        if (!arrastado || !zona) { return; }
        e.preventDefault();
        var antes = posicaoDepois(zona, e.clientY);
        if (antes) { zona.insertBefore(arrastado, antes); } else { zona.appendChild(arrastado); }
    });

    quadro.addEventListener('dragend', function () {
        if (!arrastado) { return; }
        var cartao = arrastado;
        arrastado = null;
        cartao.classList.remove('arrastando');
        var coluna = cartao.closest('.coluna');
        if (!coluna) { return; }
        contar();

        var ids = [].map.call(coluna.querySelectorAll('.cartao'), function (c) { return parseInt(c.getAttribute('data-id'), 10); });
        fetch(cartao.getAttribute('data-mover'), {
            method: 'PATCH',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token, 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify({ status: coluna.getAttribute('data-status'), ids: ids })
        }).then(function (r) {
            if (!r.ok) { window.location.reload(); }
        }).catch(function () { window.location.reload(); });
    });
})();
