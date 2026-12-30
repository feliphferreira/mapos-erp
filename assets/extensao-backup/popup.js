'use strict';

(function () {
  var erpOrigin = document.getElementById('erpOrigin');
  var subpasta = document.getElementById('subpasta');
  var autoAlarmeHoras = document.getElementById('autoAlarmeHoras');
  var organizarPorMes = document.getElementById('organizarPorMes');
  var notificar = document.getElementById('notificar');
  var lastBox = document.getElementById('lastBox');
  var statusMsg = document.getElementById('statusMsg');
  var btnSalvar = document.getElementById('btnSalvar');
  var btnAgora = document.getElementById('btnAgora');
  var backupUrlAtual = '';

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
    organizarPorMes.checked = Boolean(c.organizarPorMes);
    notificar.checked = Boolean(c.notificar);
    backupUrlAtual = c.backupUrl || '';
    renderLast(res.ultimoBackup);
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
      organizarPorMes: organizarPorMes.checked,
      notificar: notificar.checked
    }, function (res) {
      btnSalvar.disabled = false;
      if (res && res.ok) {
        subpasta.value = res.config.subpasta;
        erpOrigin.value = res.config.erpOrigin;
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
})();
