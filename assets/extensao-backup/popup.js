'use strict';

(function () {
  var erpOrigin = document.getElementById('erpOrigin');
  var subpasta = document.getElementById('subpasta');
  var autoAlarmeHoras = document.getElementById('autoAlarmeHoras');
  var retencaoQtd = document.getElementById('retencaoQtd');
  var organizarPorMes = document.getElementById('organizarPorMes');
  var limparAntigos = document.getElementById('limparAntigos');
  var notificar = document.getElementById('notificar');
  var lastBox = document.getElementById('lastBox');
  var btnLimpar = document.getElementById('btnLimpar');
  var statusMsg = document.getElementById('statusMsg');
  var btnSalvar = document.getElementById('btnSalvar');
  var btnAgora = document.getElementById('btnAgora');
  var btnDlSettings = document.getElementById('btnDlSettings');
  var backupUrlAtual = '';
  var historicoCountAtual = 0;

  function atualizarBotaoLimpar() {
    var lim = parseInt(retencaoQtd.value, 10) || 0;
    if (lim > 0 && historicoCountAtual > lim) {
      btnLimpar.style.display = 'block';
      var exc = historicoCountAtual - lim;
      btnLimpar.textContent = 'Limpar ' + exc + (exc === 1 ? ' excedente' : ' excedentes');
    } else {
      btnLimpar.style.display = 'none';
    }
  }

  function setStatus(txt, isErr) {
    statusMsg.textContent = txt || '';
    statusMsg.className = 'status' + (isErr ? ' err' : '');
  }

  function renderLast(ultimo) {
    if (!ultimo || !ultimo.em) {
      lastBox.textContent = 'Nenhum backup registrado nesta extensão.';
      return;
    }
    var dt = new Date(ultimo.em);
    var dtFmt = isNaN(dt.getTime()) ? ultimo.em : dt.toLocaleString('pt-BR');
    lastBox.textContent = 'Último backup: ' + dtFmt + ' — Downloads/' + (ultimo.arquivo || '');
  }

  chrome.runtime.sendMessage({ type: 'MAPOS_EXT_GET_STATE' }, function (res) {
    if (!res || !res.ok) {
      setStatus('Erro ao carregar configurações.', true);
      return;
    }
    var c = res.config || {};
    erpOrigin.value = c.erpOrigin || '';
    subpasta.value = c.subpasta || 'MapOS-Backups';
    autoAlarmeHoras.value = String(c.autoAlarmeHoras || 0);
    retencaoQtd.value = String(c.retencaoQtd !== undefined ? c.retencaoQtd : 30);
    organizarPorMes.checked = Boolean(c.organizarPorMes);
    limparAntigos.checked = Boolean(c.limparAntigos);
    notificar.checked = Boolean(c.notificar);
    backupUrlAtual = c.backupUrl || '';
    historicoCountAtual = Number(res.historicoCount || 0);
    renderLast(res.ultimoBackup);
    atualizarBotaoLimpar();
  });

  retencaoQtd.addEventListener('change', atualizarBotaoLimpar);

  btnLimpar.addEventListener('click', function () {
    btnLimpar.disabled = true;
    setStatus('Limpando cópias antigas...');
    chrome.runtime.sendMessage({ type: 'MAPOS_EXT_CLEANUP_NOW' }, function (res) {
      btnLimpar.disabled = false;
      if (res && res.ok && res.result) {
        historicoCountAtual = res.result.total;
        atualizarBotaoLimpar();
        setStatus(res.result.removidos + ' backup(s) antigo(s) removido(s).');
      } else {
        setStatus('Não foi possível limpar agora.', true);
      }
    });
  });

  btnSalvar.addEventListener('click', function () {
    btnSalvar.disabled = true;
    setStatus('Salvando...');
    chrome.runtime.sendMessage({
      type: 'MAPOS_EXT_SAVE_CONFIG',
      erpOrigin: erpOrigin.value.trim(),
      backupUrl: backupUrlAtual,
      subpasta: subpasta.value.trim() || 'MapOS-Backups',
      autoAlarmeHoras: parseInt(autoAlarmeHoras.value, 10) || 0,
      retencaoQtd: parseInt(retencaoQtd.value, 10) || 0,
      organizarPorMes: organizarPorMes.checked,
      limparAntigos: limparAntigos.checked,
      notificar: notificar.checked
    }, function (res) {
      btnSalvar.disabled = false;
      if (res && res.ok) {
        subpasta.value = res.config.subpasta;
        erpOrigin.value = res.config.erpOrigin;
        atualizarBotaoLimpar();
        setStatus('Configurações salvas.');
      } else {
        setStatus('Não foi possível salvar.', true);
      }
    });
  });

  btnAgora.addEventListener('click', function () {
    btnAgora.disabled = true;
    setStatus('Iniciando backup...');
    chrome.runtime.sendMessage({
      type: 'MAPOS_EXT_TRIGGER_BACKUP',
      payload: {
        url: backupUrlAtual,
        subpasta: subpasta.value.trim() || 'MapOS-Backups',
        organizarPorMes: organizarPorMes.checked,
        origem: 'popup'
      }
    }, function (res) {
      btnAgora.disabled = false;
      if (res && res.ok) {
        renderLast(res.ultimoBackup);
        setStatus('Salvo em Downloads/' + res.filename);
      } else {
        setStatus((res && res.error) || 'Falha ao iniciar backup.', true);
      }
    });
  });

  if (btnDlSettings) {
    btnDlSettings.addEventListener('click', function () {
      chrome.runtime.sendMessage({ type: 'MAPOS_EXT_OPEN_DL_SETTINGS' }, function (res) {
        if (!res || !res.ok) {
          setStatus('Abra chrome://settings/downloads', true);
        }
      });
    });
  }
})();
