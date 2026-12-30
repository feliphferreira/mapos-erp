'use strict';

var ALARM_NAME = 'mapos_backup_auto_alarm';
var DEFAULT_SETTINGS = {
  erpOrigin: '',
  backupUrl: '',
  lojaSlug: 'matriz',
  subpasta: 'MapOS-Backups',
  organizarPorMes: true,
  notificar: true,
  autoAlarmeHoras: 0
};

function sanitizarSubpasta(raw) {
  var s = String(raw || '').replace(/\\/g, '/').replace(/\.\.+/g, '');
  s = s.replace(/[^a-zA-Z0-9_\-\/ ]/g, '').replace(/\/+/g, '/').replace(/^\/+|\/+$/g, '').trim();
  if (!s) {
    return 'MapOS-Backups';
  }
  return s.slice(0, 80);
}

function sanitizarArquivo(raw) {
  var f = String(raw || '').replace(/\\/g, '/').split('/').pop() || '';
  f = f.replace(/[^a-zA-Z0-9_\-\.]/g, '_').replace(/\.+/g, '.').replace(/^\.+/, '');
  if (!f) {
    var d = new Date();
    f = 'backup-mapos-' + d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0') + '-' + String(d.getHours()).padStart(2, '0') + 'h' + String(d.getMinutes()).padStart(2, '0') + '.zip';
  }
  if (!/\.zip$/i.test(f)) {
    f += '.zip';
  }
  return f;
}

function extrairOrigem(urlStr) {
  try {
    return new URL(urlStr).origin;
  } catch (e) {
    return '';
  }
}

function montarCaminhoRelativo(cfg, arquivoBase, lojaSlugOverride) {
  var sub = sanitizarSubpasta(cfg.subpasta);
  var arq = sanitizarArquivo(arquivoBase);
  if (cfg.organizarPorMes) {
    var d = new Date();
    var mes = d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0');
    var loja = String(lojaSlugOverride || cfg.lojaSlug || 'matriz').replace(/[^a-zA-Z0-9_\-]/g, '-').toLowerCase() || 'matriz';
    return sub + '/' + loja + '/' + mes + '/' + arq;
  }
  return sub + '/' + arq;
}

function lerConfig() {
  return new Promise(function (resolve) {
    chrome.storage.sync.get(DEFAULT_SETTINGS, function (res) {
      resolve(Object.assign({}, DEFAULT_SETTINGS, res || {}));
    });
  });
}

function lerUltimoBackup() {
  return new Promise(function (resolve) {
    chrome.storage.local.get({ ultimoBackup: null }, function (res) {
      resolve(res.ultimoBackup || null);
    });
  });
}

function registrarAlarme(horas) {
  chrome.alarms.clear(ALARM_NAME, function () {
    var h = parseInt(horas, 10) || 0;
    if (h > 0) {
      chrome.alarms.create(ALARM_NAME, { periodInMinutes: h * 60 });
    }
  });
}

function notificar(titulo, mensagem, cfg) {
  if (!cfg.notificar || !chrome.notifications) {
    return;
  }
  try {
    chrome.notifications.create({
      type: 'basic',
      iconUrl: 'icons/icon128.png',
      title: titulo,
      message: mensagem
    });
  } catch (e) {}
}

function dispararBackup(opts, cfg) {
  return new Promise(function (resolve) {
    var url = String((opts && opts.url) || cfg.backupUrl || '').trim();
    if (!url || !/^https?:\/\//i.test(url)) {
      resolve({ ok: false, error: 'URL de backup não configurada.' });
      return;
    }

    var arquivo = (opts && opts.filename) ? opts.filename : '';
    var loja = (opts && opts.lojaSlug) ? opts.lojaSlug : cfg.lojaSlug;
    var subTemp = (opts && opts.subpasta) ? opts.subpasta : cfg.subpasta;
    var orgTemp = (opts && typeof opts.organizarPorMes === 'boolean') ? opts.organizarPorMes : cfg.organizarPorMes;
    var caminho = montarCaminhoRelativo({ subpasta: subTemp, organizarPorMes: orgTemp, lojaSlug: loja }, arquivo, loja);

    chrome.downloads.download({
      url: url,
      filename: caminho,
      saveAs: false,
      conflictAction: 'uniquify'
    }, function (downloadId) {
      if (chrome.runtime.lastError || !downloadId) {
        var msg = (chrome.runtime.lastError && chrome.runtime.lastError.message) || 'Falha ao iniciar download.';
        resolve({ ok: false, error: msg });
        return;
      }

      var reg = {
        em: new Date().toISOString(),
        arquivo: caminho,
        downloadId: downloadId,
        origem: (opts && opts.origem) || 'manual'
      };
      chrome.storage.local.set({ ultimoBackup: reg });
      notificar('Map-OS Backup salvo', 'Arquivo enviado para Downloads/' + caminho, cfg);
      resolve({ ok: true, downloadId: downloadId, filename: caminho, ultimoBackup: reg });
    });
  });
}

chrome.runtime.onInstalled.addListener(function () {
  fetch(chrome.runtime.getURL('defaults.json'))
    .then(function (r) { return r.json(); })
    .then(function (defs) {
      lerConfig().then(function (atual) {
        var merged = Object.assign({}, atual);
        if (!merged.erpOrigin && defs.erpOrigin) merged.erpOrigin = String(defs.erpOrigin);
        if (!merged.backupUrl && defs.backupUrl) merged.backupUrl = String(defs.backupUrl);
        if (defs.lojaSlug && (!merged.lojaSlug || merged.lojaSlug === 'matriz')) merged.lojaSlug = String(defs.lojaSlug);
        if (defs.subpasta && (!merged.subpasta || merged.subpasta === 'MapOS-Backups')) merged.subpasta = sanitizarSubpasta(defs.subpasta);
        if (typeof defs.organizarPorMes === 'boolean') merged.organizarPorMes = defs.organizarPorMes;
        chrome.storage.sync.set(merged);
        registrarAlarme(merged.autoAlarmeHoras);
      });
    })
    .catch(function () {
      lerConfig().then(function (atual) {
        registrarAlarme(atual.autoAlarmeHoras);
      });
    });
});

chrome.alarms.onAlarm.addListener(function (alarm) {
  if (!alarm || alarm.name !== ALARM_NAME) {
    return;
  }
  lerConfig().then(function (cfg) {
    if (cfg.backupUrl) {
      dispararBackup({ url: cfg.backupUrl, origem: 'alarme' }, cfg);
    }
  });
});

chrome.downloads.onDeterminingFilename.addListener(function (item, suggest) {
  var itemUrl = String((item && item.url) || '');
  if (!/\/mapos\/(backup|backupAutoDownload)|\/multilojas\/backupLoja/i.test(itemUrl)) {
    return false;
  }
  lerConfig().then(function (cfg) {
    var originItem = extrairOrigem(itemUrl);
    if (cfg.erpOrigin && originItem && originItem !== extrairOrigem(cfg.erpOrigin)) {
      suggest();
      return;
    }
    var destino = montarCaminhoRelativo(cfg, item.filename || '', cfg.lojaSlug);
    suggest({ filename: destino, conflictAction: 'uniquify' });
  });
  return true;
});

chrome.runtime.onMessage.addListener(function (msg, sender, sendResponse) {
  if (!msg || !msg.type) {
    return false;
  }

  if (msg.type === 'MAPOS_EXT_GET_STATE') {
    Promise.all([lerConfig(), lerUltimoBackup()]).then(function (pair) {
      sendResponse({ ok: true, config: pair[0], ultimoBackup: pair[1], version: '1.0.0' });
    });
    return true;
  }

  if (msg.type === 'MAPOS_EXT_SAVE_CONFIG') {
    lerConfig().then(function (atual) {
      var next = Object.assign({}, atual, {
        erpOrigin: extrairOrigem(msg.erpOrigin || atual.erpOrigin) || String(msg.erpOrigin || '').trim(),
        backupUrl: String(msg.backupUrl !== undefined ? msg.backupUrl : atual.backupUrl).trim(),
        lojaSlug: String(msg.lojaSlug || atual.lojaSlug || 'matriz').replace(/[^a-zA-Z0-9_\-]/g, '-').toLowerCase(),
        subpasta: sanitizarSubpasta(msg.subpasta || atual.subpasta),
        organizarPorMes: Boolean(msg.organizarPorMes),
        notificar: Boolean(msg.notificar),
        autoAlarmeHoras: parseInt(msg.autoAlarmeHoras, 10) || 0
      });
      chrome.storage.sync.set(next, function () {
        registrarAlarme(next.autoAlarmeHoras);
        sendResponse({ ok: true, config: next });
      });
    });
    return true;
  }

  if (msg.type === 'MAPOS_EXT_TRIGGER_BACKUP') {
    lerConfig().then(function (cfg) {
      var senderOrigin = (sender && sender.url) ? extrairOrigem(sender.url) : '';
      var targetOrigin = extrairOrigem((msg.payload && msg.payload.url) || cfg.backupUrl);
      if (sender && sender.tab && cfg.erpOrigin && senderOrigin && senderOrigin !== extrairOrigem(cfg.erpOrigin)) {
        sendResponse({ ok: false, error: 'Origem não autorizada nas configurações da extensão.' });
        return;
      }
      if (!cfg.erpOrigin && senderOrigin) {
        cfg.erpOrigin = senderOrigin;
        chrome.storage.sync.set({ erpOrigin: senderOrigin });
      }
      if (targetOrigin && cfg.erpOrigin && targetOrigin !== extrairOrigem(cfg.erpOrigin)) {
        sendResponse({ ok: false, error: 'URL de backup pertence a outra origem.' });
        return;
      }
      dispararBackup(msg.payload || {}, cfg).then(sendResponse);
    });
    return true;
  }

  return false;
});
