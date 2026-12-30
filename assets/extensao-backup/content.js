'use strict';

(function () {
  var CHANNEL = 'mapos-backup-bridge';

  window.addEventListener('message', function (ev) {
    if (ev.source !== window || !ev.data || ev.data.channel !== CHANNEL) {
      return;
    }
    var msg = ev.data;

    if (msg.type === 'PING') {
      chrome.runtime.sendMessage({ type: 'MAPOS_EXT_GET_STATE' }, function (res) {
        if (chrome.runtime.lastError || !res || !res.ok) {
          return;
        }
        window.postMessage({
          channel: CHANNEL,
          type: 'PONG',
          requestId: msg.requestId || '',
          version: res.version || '1.1.0',
          subpasta: (res.config && res.config.subpasta) || 'MapOS-Backups',
          organizarPorMes: Boolean(res.config && res.config.organizarPorMes),
          retencaoQtd: (res.config && typeof res.config.retencaoQtd === 'number') ? res.config.retencaoQtd : 30,
          limparAntigos: Boolean(res.config && res.config.limparAntigos),
          ultimoBackup: res.ultimoBackup || null
        }, window.location.origin);
      });
      return;
    }

    if (msg.type === 'SYNC_CONFIG') {
      chrome.runtime.sendMessage({
        type: 'MAPOS_EXT_SYNC_CONFIG',
        payload: msg.payload || {}
      }, function (res) {
        var payload = res || { ok: false };
        window.postMessage({
          channel: CHANNEL,
          type: 'SYNC_CONFIG_RESULT',
          requestId: msg.requestId || '',
          result: payload
        }, window.location.origin);
      });
      return;
    }

    if (msg.type === 'TRIGGER_BACKUP') {
      chrome.runtime.sendMessage({
        type: 'MAPOS_EXT_TRIGGER_BACKUP',
        payload: msg.payload || {}
      }, function (res) {
        var payload = res || { ok: false, error: (chrome.runtime.lastError && chrome.runtime.lastError.message) || 'Extensão sem resposta.' };
        window.postMessage({
          channel: CHANNEL,
          type: 'TRIGGER_RESULT',
          requestId: msg.requestId || '',
          result: payload
        }, window.location.origin);
      });
    }
  });
})();
