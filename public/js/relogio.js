(function () {
    'use strict';
    var alvo = document.getElementById('relogio');
    if (!alvo || !window.Intl) { return; }

    var formato = new Intl.DateTimeFormat('pt-BR', {
        timeZone: 'America/Sao_Paulo', day: '2-digit', month: 'short', year: 'numeric',
        hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false
    });

    function atualizar() {
        var partes = {};
        formato.formatToParts(new Date()).forEach(function (p) { partes[p.type] = p.value; });
        alvo.textContent = partes.day + ' ' + partes.month.replace('.', '') + ' ' + partes.year + ', ' +
            partes.hour + ':' + partes.minute + ':' + partes.second;
    }

    atualizar();
    window.setInterval(atualizar, 1000);
})();
