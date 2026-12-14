(function () {
  'use strict';

  var token = document.querySelector('meta[name="csrf-token"]').content;
  var $ = function (id) { return document.getElementById(id); };
  var passos = ['passo-senha', 'passo-inicio', 'passo-qr', 'passo-codigos'];

  function mostrar(id) {
    passos.forEach(function (p) { $(p).hidden = p !== id; });
  }

  function erro(texto) {
    $('msg').textContent = texto;
    $('msg').hidden = !texto;
  }

  function req(metodo, url, corpo) {
    var opcoes = {
      method: metodo,
      credentials: 'same-origin',
      headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': token, 'X-Requested-With': 'XMLHttpRequest' }
    };
    if (corpo) {
      opcoes.headers['Content-Type'] = 'application/json';
      opcoes.body = JSON.stringify(corpo);
    }
    return fetch(url, opcoes);
  }

  function mensagem(resposta, padrao) {
    return resposta.json().then(function (j) {
      if (j && j.errors) { return Object.values(j.errors)[0][0]; }
      return (j && j.message) || padrao;
    }, function () { return padrao; });
  }

  function iniciar() {
    erro('');
    req('POST', '/user/two-factor-authentication').then(function (r) {
      if (r.status === 423) { mostrar('passo-senha'); return; }
      if (!r.ok) { return mensagem(r, 'Não foi possível iniciar.').then(erro); }
      return carregarQr();
    });
  }

  function carregarQr() {
    return Promise.all([
      req('GET', '/user/two-factor-qr-code').then(function (r) { return r.json(); }),
      req('GET', '/user/two-factor-secret-key').then(function (r) { return r.json(); })
    ]).then(function (res) {
      $('qr').innerHTML = res[0].svg;
      $('chave').textContent = res[1].secretKey;
      mostrar('passo-qr');
      $('codigo').focus();
    });
  }

  $('btn-iniciar').addEventListener('click', iniciar);

  $('btn-senha').addEventListener('click', function () {
    erro('');
    req('POST', '/user/confirm-password', { password: $('senha').value }).then(function (r) {
      $('senha').value = '';
      if (r.ok) { iniciar(); return; }
      return mensagem(r, 'Senha incorreta.').then(erro);
    });
  });

  $('btn-confirmar').addEventListener('click', function () {
    erro('');
    req('POST', '/user/confirmed-two-factor-authentication', { code: $('codigo').value.trim() }).then(function (r) {
      if (!r.ok) { return mensagem(r, 'Código inválido.').then(erro); }
      return req('GET', '/user/two-factor-recovery-codes').then(function (rc) { return rc.json(); }).then(function (codigos) {
        $('codigos').textContent = codigos.join('\n');
        mostrar('passo-codigos');
      });
    });
  });
})();
