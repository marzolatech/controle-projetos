(function () {
    'use strict';

    // Escolheu a foto: envia na hora, sem precisar de outro botao.
    document.addEventListener('change', function (e) {
        var campo = e.target.closest ? e.target.closest('input[data-envio-automatico]') : null;
        if (campo && campo.files && campo.files.length && campo.form) { campo.form.submit(); }
    });
})();
