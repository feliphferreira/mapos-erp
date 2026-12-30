'use strict';

var EXT_VERSION = '1.2.0';
var ALARM_NAME = 'mapos_backup_auto_alarm';
var DEFAULT_SETTINGS = {
  erpOrigin: '',
  backupUrl: '',
  lojaSlug: 'matriz',
  subpasta: 'MapOS-Backups',
  organizarPorMes: true,
  notificar: true,
  autoAlarmeHoras: 0,
  retencaoQtd: 30,
  limparAntigos: false
};
var RETENTION_VALUES = [0, 10, 20, 30, 60];

function normalizarRetencao(val) {
  var n = parseInt(val, 10);
  if (isNaN(n) || RETENTION_VALUES.indexOf(n) === -1) {
    return 30;
  }
  return n;
}

function extrairSlugBackupArquivo(filename) {
  var base = String(filename || '').replace(/\\/g, '/').split('/').pop() || '';
  var m = base.match(/^backup-([a-zA-Z0-9_\-]+?)-\d{4}-\d{2}-\d{2}/i);
  if (m && m[1]) {
    return m[1].toLowerCase().slice(0, 48);
  }
  return '';
}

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

function lerHistorico() {
  return new Promise(function (resolve) {
    chrome.storage.local.get({ backupHistorico: [] }, function (res) {
      resolve(Array.isArray(res.backupHistorico) ? res.backupHistorico : []);
    });
  });
}

function removerDownloadAntigo(downloadId) {
  return new Promise(function (resolve) {
    if (!downloadId || !chrome.downloads) {
      resolve();
      return;
    }
    try {
      chrome.downloads.removeFile(downloadId, function () {
        void chrome.runtime.lastError;
        try {
          chrome.downloads.erase({ id: downloadId }, function () {
            void chrome.runtime.lastError;
            resolve();
          });
        } catch (e2) {
          resolve();
        }
      });
    } catch (e) {
      resolve();
    }
  });
}

function aplicarRetencao(cfg, forcarLimpeza) {
  return lerHistorico().then(function (hist) {
    var limite = normalizarRetencao(cfg.retencaoQtd);
    if (limite <= 0 || hist.length <= limite) {
      return { removidos: 0, total: hist.length, limite: limite };
    }
    if (!cfg.limparAntigos && !forcarLimpeza) {
      var hoje = new Date().toISOString().slice(0, 10);
      chrome.storage.local.get({ ultimoAvisoRetencao: '' }, function (st) {
        if (st.ultimoAvisoRetencao !== hoje) {
          chrome.storage.local.set({ ultimoAvisoRetencao: hoje });
          notificar('Backups acumulados', 'Há ' + hist.length + ' cópias salvas (limite: ' + limite + ').', cfg);
        }
      });
      return { removidos: 0, total: hist.length, limite: limite };
    }

    var manter = hist.slice(0, limite);
    var remover = hist.slice(limite);
    return Promise.all(remover.map(function (it) {
      return removerDownloadAntigo(it && it.downloadId);
    })).then(function () {
      return new Promise(function (resolve) {
        chrome.storage.local.set({ backupHistorico: manter }, function () {
          resolve({ removidos: remover.length, total: manter.length, limite: limite });
        });
      });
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

    var cfgEfetiva = Object.assign({}, cfg, {
      retencaoQtd: (opts && typeof opts.retencaoQtd === 'number') ? normalizarRetencao(opts.retencaoQtd) : normalizarRetencao(cfg.retencaoQtd),
      limparAntigos: (opts && typeof opts.limparAntigos === 'boolean') ? opts.limparAntigos : Boolean(cfg.limparAntigos)
    });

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
        loja: String(loja || cfg.lojaSlug || 'matriz'),
        downloadId: downloadId,
        origem: (opts && opts.origem) || 'manual'
      };
      lerHistorico().then(function (hist) {
        var nextHist = [reg].concat(hist).slice(0, 200);
        chrome.storage.local.set({ ultimoBackup: reg, backupHistorico: nextHist }, function () {
          aplicarRetencao(cfgEfetiva, false);
        });
      });
      notificar('Map-OS Backup salvo', 'Arquivo enviado para Downloads/' + caminho, cfgEfetiva);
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
        if (typeof defs.retencaoQtd === 'number') merged.retencaoQtd = normalizarRetencao(defs.retencaoQtd);
        if (typeof defs.limparAntigos === 'boolean') merged.limparAntigos = defs.limparAntigos;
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
  // Não intercepta downloads já disparados por esta própria extensão (preserva saveAs: false e o caminho)
  if (item && item.byExtensionId && item.byExtensionId === chrome.runtime.id) {
    return false;
  }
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
    var slugLoja = cfg.lojaSlug;
    if (/\/multilojas\/backupLoja/i.test(itemUrl)) {
      var slugArq = extrairSlugBackupArquivo(item.filename || '');
      if (slugArq) slugLoja = slugArq;
    }
    var destino = montarCaminhoRelativo(cfg, item.filename || '', slugLoja);
    suggest({ filename: destino, conflictAction: 'uniquify' });
  });
  return true;
});

chrome.runtime.onMessage.addListener(function (msg, sender, sendResponse) {
  if (!msg || !msg.type) {
    return false;
  }

  if (msg.type === 'MAPOS_EXT_GET_STATE') {
    Promise.all([lerConfig(), lerUltimoBackup(), lerHistorico()]).then(function (arr) {
      sendResponse({
        ok: true,
        config: arr[0],
        ultimoBackup: arr[1],
        historicoCount: arr[2].length,
        version: EXT_VERSION
      });
    });
    return true;
  }

  if (msg.type === 'MAPOS_EXT_SYNC_CONFIG') {
    var senderOriginSync = (sender && sender.url) ? extrairOrigem(sender.url) : '';
    lerConfig().then(function (atual) {
      if (sender && sender.tab && atual.erpOrigin && senderOriginSync && senderOriginSync !== extrairOrigem(atual.erpOrigin)) {
        sendResponse({ ok: false, error: 'Origem não autorizada.' });
        return;
      }
      var p = msg.payload || {};
      var next = Object.assign({}, atual);
      if (p.subpasta !== undefined) next.subpasta = sanitizarSubpasta(p.subpasta);
      if (typeof p.organizarPorMes === 'boolean') next.organizarPorMes = p.organizarPorMes;
      if (p.retencaoQtd !== undefined) next.retencaoQtd = normalizarRetencao(p.retencaoQtd);
      if (typeof p.limparAntigos === 'boolean') next.limparAntigos = p.limparAntigos;
      chrome.storage.sync.set(next, function () {
        sendResponse({ ok: true, config: next });
      });
    });
    return true;
  }

  if (msg.type === 'MAPOS_EXT_CLEANUP_NOW') {
    lerConfig().then(function (cfg) {
      aplicarRetencao(cfg, true).then(function (res) {
        sendResponse({ ok: true, result: res });
      });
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
        autoAlarmeHoras: parseInt(msg.autoAlarmeHoras, 10) || 0,
        retencaoQtd: msg.retencaoQtd !== undefined ? normalizarRetencao(msg.retencaoQtd) : normalizarRetencao(atual.retencaoQtd),
        limparAntigos: msg.limparAntigos !== undefined ? Boolean(msg.limparAntigos) : Boolean(atual.limparAntigos)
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

  if (msg.type === 'MAPOS_EXT_OPEN_DL_SETTINGS') {
    var ua = (typeof navigator !== 'undefined' && navigator.userAgent) ? navigator.userAgent : '';
    var dlUrl = /Edg\//.test(ua) ? 'edge://settings/downloads' : 'chrome://settings/downloads';
    try {
      chrome.tabs.create({ url: dlUrl }, function () {
        var err = chrome.runtime.lastError;
        sendResponse({ ok: !err, url: dlUrl, error: err ? err.message : '' });
      });
    } catch (e) {
      sendResponse({ ok: false, error: 'Abra manualmente ' + dlUrl });
    }
    return true;
  }

  return false;
});
