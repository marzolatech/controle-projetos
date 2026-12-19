(function () {
    'use strict';

    // Campos marcados com data-editavel viram input ao clicar. Um botao "Salvar" flutuante aparece ao lado;
    // clicar fora ou apertar Esc cancela. O envio e por fetch (PATCH) e a tela atualiza sem recarregar.
    var meta = document.querySelector('meta[name=csrf-token]');
    var token = meta ? meta.getAttribute('content') : '';
    var ativo = null;

    function mostrar(alvo, texto) {
        alvo.textContent = '';
        if (texto) {
            alvo.textContent = texto;
        } else {
            var vazio = document.createElement('span');
            vazio.className = 'vazio';
            vazio.textContent = alvo.getAttribute('data-vazio') || 'Não informado';
            alvo.appendChild(vazio);
        }
    }

    function criarCampo(alvo) {
        var tipo = alvo.getAttribute('data-tipo');
        var valor = alvo.getAttribute('data-valor') || '';
        var campo;

        if (tipo === 'texto-longo') {
            campo = document.createElement('textarea');
            campo.rows = 4;
            campo.maxLength = 5000;
        } else if (tipo === 'selecao') {
            campo = document.createElement('select');
            JSON.parse(alvo.getAttribute('data-opcoes') || '[]').forEach(function (o) {
                var opcao = document.createElement('option');
                opcao.value = o.valor;
                opcao.textContent = o.texto;
                if (String(o.valor) === String(valor)) { opcao.selected = true; }
                campo.appendChild(opcao);
            });
        } else {
            campo = document.createElement('input');
            campo.type = tipo === 'data' ? 'date' : 'text';
            campo.maxLength = 255;
        }
        if (tipo !== 'selecao') { campo.value = valor; }
        campo.className = 'editando-campo';
        if (campo.tagName === 'INPUT' && campo.type === 'text') {
            // O campo acompanha o tamanho do que esta escrito; o botao Salvar fica logo ao lado.
            var ajustar = function () { campo.style.width = Math.min(Math.max(campo.value.length + 2, 8), 70) + 'ch'; };
            campo.addEventListener('input', ajustar);
            ajustar();
        }
        campo.setAttribute('aria-label', 'Editar valor');
        return campo;
    }

    function fechar() {
        if (!ativo) { return; }
        var alvo = ativo.alvo;
        ativo.caixa.remove();
        alvo.hidden = false;
        ativo = null;
    }

    function avisar(texto) {
        ativo.erro.textContent = texto;
        ativo.erro.hidden = false;
        ativo.campo.focus();
    }

    function salvar() {
        if (!ativo || ativo.salvando) { return; }
        var sessao = ativo;
        sessao.salvando = true;
        sessao.botao.disabled = true;
        sessao.erro.hidden = true;

        fetch(sessao.alvo.getAttribute('data-url'), {
            method: 'PATCH',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': token,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({ valor: sessao.campo.value })
        }).then(function (resposta) {
            return resposta.json().catch(function () { return {}; }).then(function (dados) {
                return { ok: resposta.ok, status: resposta.status, dados: dados };
            });
        }).then(function (r) {
            sessao.salvando = false;
            sessao.botao.disabled = false;
            if (r.ok) {
                sessao.alvo.setAttribute('data-valor', r.dados.valor === null || r.dados.valor === undefined ? '' : r.dados.valor);
                mostrar(sessao.alvo, r.dados.exibicao);
                if (r.dados.titulo && !sessao.alvo.closest('h1')) {
                    var titulo = document.querySelector('.titulo-pagina h1');
                    if (titulo) { titulo.textContent = r.dados.titulo; }
                }
                fechar();
                sessao.alvo.focus();
                return;
            }
            var mensagem = 'Não foi possível salvar. Tente novamente.';
            if (r.status === 422 && r.dados.errors) {
                var primeiro = Object.keys(r.dados.errors)[0];
                mensagem = r.dados.errors[primeiro][0];
            } else if (r.status === 403) {
                mensagem = 'Você não tem permissão para editar este campo.';
            } else if (r.status === 419) {
                mensagem = 'Sua sessão expirou. Recarregue a página.';
            }
            avisar(mensagem);
        }).catch(function () {
            sessao.salvando = false;
            sessao.botao.disabled = false;
            avisar('Sem conexão. Tente novamente.');
        });
    }

    function abrir(alvo) {
        if (ativo && ativo.alvo === alvo) { return; }
        fechar();

        var caixa = document.createElement('span');
        caixa.className = 'editando';
        var campo = criarCampo(alvo);
        var botao = document.createElement('button');
        botao.type = 'button';
        botao.className = 'salvar-flutuante';
        botao.textContent = 'Salvar';
        var erro = document.createElement('span');
        erro.className = 'erro-campo';
        erro.setAttribute('role', 'alert');
        erro.hidden = true;

        caixa.appendChild(campo);
        caixa.appendChild(botao);
        caixa.appendChild(erro);
        alvo.hidden = true;
        alvo.parentNode.insertBefore(caixa, alvo.nextSibling);
        ativo = { alvo: alvo, caixa: caixa, campo: campo, botao: botao, erro: erro, salvando: false };

        botao.addEventListener('click', salvar);
        campo.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') { e.preventDefault(); var a = alvo; fechar(); a.focus(); }
            if (e.key === 'Enter' && (campo.tagName !== 'TEXTAREA' || e.ctrlKey || e.metaKey)) { e.preventDefault(); salvar(); }
        });
        campo.focus();
        if (campo.select && campo.tagName !== 'SELECT') { campo.select(); }
    }

    document.addEventListener('click', function (e) {
        var alvo = e.target.closest('[data-editavel]');
        if (alvo) { abrir(alvo); return; }
        if (ativo && !ativo.salvando && !e.target.closest('.editando')) { fechar(); }
    });

    document.addEventListener('keydown', function (e) {
        if ((e.key === 'Enter' || e.key === ' ') && e.target.matches && e.target.matches('[data-editavel]')) {
            e.preventDefault();
            abrir(e.target);
        }
    });
})();
