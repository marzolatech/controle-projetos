(function () {
    'use strict';

    var modal = document.getElementById('foto-modal');
    var abrirEditor = document.getElementById('foto-abrir-editor');
    if (!modal || !abrirEditor) { return; }

    var LIMITE = 1200; // lado maior da imagem de trabalho; o servidor ainda regrava em 800 px
    var tela = document.getElementById('foto-canvas');
    var ctx = tela.getContext('2d');
    var visor = document.getElementById('foto-visor');
    var acoesVisor = document.getElementById('foto-acoes-visor');
    var editor = document.getElementById('foto-editor');
    var btCortar = document.getElementById('foto-cortar');
    var btSalvar = document.getElementById('foto-salvar');
    var brilho = document.getElementById('foto-brilho');
    var contraste = document.getElementById('foto-contraste');
    var original = null;   // canvas com a imagem como foi carregada
    var trabalho = null;   // canvas com a imagem depois de cortes/giros
    var selecao = null;    // {x, y, l, a} em pixels da tela de exibicao
    var escala = 1, deslocX = 0, deslocY = 0;
    var arrastando = null;

    function novoCanvas(l, a) {
        var c = document.createElement('canvas');
        c.width = Math.max(1, Math.round(l));
        c.height = Math.max(1, Math.round(a));
        return c;
    }

    function daImagem(img) {
        var f = Math.min(1, LIMITE / Math.max(img.naturalWidth, img.naturalHeight));
        var c = novoCanvas(img.naturalWidth * f, img.naturalHeight * f);
        c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
        return c;
    }

    function copiar(origem) {
        var c = novoCanvas(origem.width, origem.height);
        c.getContext('2d').drawImage(origem, 0, 0);
        return c;
    }

    function carregar(fonte, aoTerminar) {
        var img = new Image();
        img.onload = function () {
            original = daImagem(img);
            trabalho = copiar(original);
            selecao = null;
            brilho.value = 0; contraste.value = 0;
            desenhar();
            btSalvar.disabled = false;
            if (aoTerminar) { aoTerminar(); }
        };
        img.onerror = function () { window.alert('Não foi possível abrir essa imagem.'); };
        img.src = fonte;
    }

    // Aplica brilho e contraste (-100 a 100) por tabela de consulta.
    function ajustar(origem, b, k) {
        var saida = copiar(origem);
        if (b === 0 && k === 0) { return saida; }
        var c = saida.getContext('2d');
        var dados = c.getImageData(0, 0, saida.width, saida.height);
        var fator = 1 + k / 100;
        var soma = b * 1.28;
        var tabela = new Uint8ClampedArray(256);
        for (var i = 0; i < 256; i++) { tabela[i] = (i - 128) * fator + 128 + soma; }
        var px = dados.data;
        for (var j = 0; j < px.length; j += 4) {
            px[j] = tabela[px[j]]; px[j + 1] = tabela[px[j + 1]]; px[j + 2] = tabela[px[j + 2]];
        }
        c.putImageData(dados, 0, 0);
        return saida;
    }

    function desenhar() {
        if (!trabalho) { return; }
        var maxL = 640, maxA = 330;
        escala = Math.min(maxL / trabalho.width, maxA / trabalho.height, 1.6);
        tela.width = Math.round(trabalho.width * escala);
        tela.height = Math.round(trabalho.height * escala);
        deslocX = 0; deslocY = 0;
        ctx.clearRect(0, 0, tela.width, tela.height);
        ctx.drawImage(ajustar(trabalho, +brilho.value, +contraste.value), 0, 0, tela.width, tela.height);
        if (selecao) {
            ctx.fillStyle = 'rgba(0,0,0,.45)';
            ctx.fillRect(0, 0, tela.width, selecao.y);
            ctx.fillRect(0, selecao.y + selecao.a, tela.width, tela.height - selecao.y - selecao.a);
            ctx.fillRect(0, selecao.y, selecao.x, selecao.a);
            ctx.fillRect(selecao.x + selecao.l, selecao.y, tela.width - selecao.x - selecao.l, selecao.a);
            ctx.strokeStyle = '#f26a0f'; ctx.lineWidth = 2;
            ctx.strokeRect(selecao.x + 1, selecao.y + 1, selecao.l - 2, selecao.a - 2);
        }
        btCortar.disabled = !(selecao && selecao.l > 8 && selecao.a > 8);
    }

    function ponto(e) {
        var r = tela.getBoundingClientRect();
        var x = (e.clientX - r.left) * (tela.width / r.width);
        var y = (e.clientY - r.top) * (tela.height / r.height);
        return { x: Math.max(0, Math.min(tela.width, x)), y: Math.max(0, Math.min(tela.height, y)) };
    }

    tela.addEventListener('pointerdown', function (e) {
        if (!trabalho) { return; }
        tela.setPointerCapture(e.pointerId);
        arrastando = ponto(e);
        selecao = { x: arrastando.x, y: arrastando.y, l: 0, a: 0 };
    });
    tela.addEventListener('pointermove', function (e) {
        if (!arrastando) { return; }
        var p = ponto(e);
        selecao = { x: Math.min(arrastando.x, p.x), y: Math.min(arrastando.y, p.y), l: Math.abs(p.x - arrastando.x), a: Math.abs(p.y - arrastando.y) };
        desenhar();
    });
    function soltar() { arrastando = null; desenhar(); }
    tela.addEventListener('pointerup', soltar);
    tela.addEventListener('pointercancel', soltar);

    function girar(sentido) {
        if (!trabalho) { return; }
        var c = novoCanvas(trabalho.height, trabalho.width);
        var x = c.getContext('2d');
        x.translate(c.width / 2, c.height / 2);
        x.rotate(sentido * Math.PI / 2);
        x.drawImage(trabalho, -trabalho.width / 2, -trabalho.height / 2);
        trabalho = c; selecao = null; desenhar();
    }

    document.getElementById('foto-girar-esq').addEventListener('click', function () { girar(-1); });
    document.getElementById('foto-girar-dir').addEventListener('click', function () { girar(1); });
    document.getElementById('foto-espelhar').addEventListener('click', function () {
        if (!trabalho) { return; }
        var c = novoCanvas(trabalho.width, trabalho.height);
        var x = c.getContext('2d');
        x.translate(c.width, 0); x.scale(-1, 1); x.drawImage(trabalho, 0, 0);
        trabalho = c; selecao = null; desenhar();
    });
    document.getElementById('foto-quadrado').addEventListener('click', function () {
        if (!trabalho) { return; }
        var lado = Math.min(tela.width, tela.height);
        selecao = { x: (tela.width - lado) / 2, y: (tela.height - lado) / 2, l: lado, a: lado };
        desenhar();
    });
    btCortar.addEventListener('click', function () {
        if (!trabalho || !selecao) { return; }
        var x = selecao.x / escala, y = selecao.y / escala, l = selecao.l / escala, a = selecao.a / escala;
        var c = novoCanvas(l, a);
        c.getContext('2d').drawImage(trabalho, x, y, l, a, 0, 0, c.width, c.height);
        trabalho = c; selecao = null; desenhar();
    });
    document.getElementById('foto-restaurar').addEventListener('click', function () {
        if (!original) { return; }
        trabalho = copiar(original); selecao = null; brilho.value = 0; contraste.value = 0;
        document.getElementById('foto-brilho-valor').textContent = '0';
        document.getElementById('foto-contraste-valor').textContent = '0';
        desenhar();
    });
    brilho.addEventListener('input', function () { document.getElementById('foto-brilho-valor').textContent = brilho.value; desenhar(); });
    contraste.addEventListener('input', function () { document.getElementById('foto-contraste-valor').textContent = contraste.value; desenhar(); });

    function mostrarEditor(sim) {
        editor.hidden = !sim;
        visor.hidden = sim;
        acoesVisor.hidden = sim;
    }

    abrirEditor.addEventListener('click', function () {
        mostrarEditor(true);
        var atual = modal.getAttribute('data-url-foto');
        if (atual) { carregar(atual); } else { document.getElementById('foto-arquivo').click(); }
    });
    document.getElementById('foto-cancelar').addEventListener('click', function () {
        mostrarEditor(false); original = null; trabalho = null; selecao = null; btSalvar.disabled = true;
    });
    document.getElementById('foto-arquivo').addEventListener('change', function (e) {
        var arquivo = e.target.files && e.target.files[0];
        if (!arquivo) { return; }
        var leitor = new FileReader();
        leitor.onload = function () { carregar(leitor.result); };
        leitor.readAsDataURL(arquivo);
    });

    btSalvar.addEventListener('click', function () {
        if (!trabalho) { return; }
        btSalvar.disabled = true;
        ajustar(trabalho, +brilho.value, +contraste.value).toBlob(function (blob) {
            if (!blob) { btSalvar.disabled = false; window.alert('Não foi possível gerar a imagem.'); return; }
            var saida = document.getElementById('foto-saida');
            var transferencia = new DataTransfer();
            transferencia.items.add(new File([blob], 'foto-projeto.jpg', { type: 'image/jpeg' }));
            saida.files = transferencia.files;
            document.getElementById('foto-form').submit();
        }, 'image/jpeg', 0.92);
    });
})();
