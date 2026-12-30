/* ============================================================================
 * Ponte entre o Map-OS ERP e a Extensão Chrome de Backup Automático Silencioso
 * ============================================================================ */
(function () {
    'use strict';

    var cfg = window.MaposBackupBridgeCfg || null;
    if (!cfg || !cfg.configUrl || !cfg.downloadUrl) {
        return;
    }

    var CHANNEL = 'mapos-backup-bridge';
    var state = {
        installed: false,
        version: '',
        subpasta: 'MapOS-Backups',
        ultimoBackup: null
    };
    var pending = {};
    var reqSeq = 0;

    function nextId() {
        reqSeq += 1;
        return 'mbkp_' + Date.now() + '_' + reqSeq;
    }

    function sendPing() {
        window.postMessage({
            channel: CHANNEL,
            type: 'PING',
            requestId: nextId()
        }, window.location.origin);
    }

    function triggerBackup(opts, cb) {
        if (!state.installed) {
            if (typeof cb === 'function') {
                cb({ ok: false, error: 'Extensão não detectada no navegador.' });
            }
            return;
        }
        var rid = nextId();
        pending[rid] = typeof cb === 'function' ? cb : null;

        setTimeout(function () {
            if (pending[rid]) {
                var fn = pending[rid];
                delete pending[rid];
                fn({ ok: false, error: 'Tempo esgotado aguardando resposta da extensão.' });
            }
        }, 12000);

        window.postMessage({
            channel: CHANNEL,
            type: 'TRIGGER_BACKUP',
            requestId: rid,
            payload: {
                url: (opts && opts.url) || cfg.downloadUrl,
                filename: (opts && opts.filename) || '',
                lojaSlug: (opts && opts.lojaSlug) || cfg.lojaSlug || 'matriz',
                subpasta: (opts && opts.subpasta) || state.subpasta || 'MapOS-Backups',
                organizarPorMes: (opts && typeof opts.organizarPorMes === 'boolean') ? opts.organizarPorMes : true,
                retencaoQtd: (opts && typeof opts.retencaoQtd === 'number') ? opts.retencaoQtd : undefined,
                limparAntigos: (opts && typeof opts.limparAntigos === 'boolean') ? opts.limparAntigos : undefined,
                origem: (opts && opts.origem) || 'erp'
            }
        }, window.location.origin);
    }

    function syncConfig(partialCfg, cb) {
        if (!state.installed) {
            if (typeof cb === 'function') cb({ ok: false });
            return;
        }
        var rid = nextId();
        pending[rid] = typeof cb === 'function' ? cb : null;
        setTimeout(function () {
            if (pending[rid]) {
                var fn = pending[rid];
                delete pending[rid];
                fn({ ok: false });
            }
        }, 5000);
        window.postMessage({
            channel: CHANNEL,
            type: 'SYNC_CONFIG',
            requestId: rid,
            payload: partialCfg || {}
        }, window.location.origin);
    }

    function maybeAutoTrigger() {
        try {
            if (window.sessionStorage.getItem('mapos_auto_bkp_checked') === '1') {
                return;
            }
            window.sessionStorage.setItem('mapos_auto_bkp_checked', '1');
        } catch (err) {}

        fetch(cfg.configUrl, {
            method: 'GET',
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (json) {
                if (!json || !json.ok || !json.config || !json.deve_disparar_agora) {
                    return;
                }
                triggerBackup({
                    url: cfg.downloadUrl + '?origem=auto',
                    lojaSlug: cfg.lojaSlug || 'matriz',
                    subpasta: json.config.subpasta_padrao || state.subpasta,
                    organizarPorMes: Boolean(json.config.organizar_por_mes),
                    retencaoQtd: (typeof json.config.retencao_qtd === 'number') ? json.config.retencao_qtd : undefined,
                    limparAntigos: Boolean(json.config.limpar_antigos_ext),
                    origem: 'auto'
                }, function (res) {
                    if (res && res.ok && window.showMaposToast) {
                        window.showMaposToast('Backup automático salvo em Downloads/' + res.filename, 'success', 4200);
                    }
                    document.dispatchEvent(new CustomEvent('mapos:backup-done', { detail: res }));
                });
            })
            .catch(function () {});
    }

    window.addEventListener('message', function (ev) {
        if (ev.source !== window || !ev.data || ev.data.channel !== CHANNEL) {
            return;
        }
        var msg = ev.data;

        if (msg.type === 'PONG') {
            var first = !state.installed;
            state.installed = true;
            state.version = msg.version || '1.0.0';
            state.subpasta = msg.subpasta || 'MapOS-Backups';
            state.ultimoBackup = msg.ultimoBackup || null;
            document.dispatchEvent(new CustomEvent('mapos:backup-ext-ready', { detail: state }));
            if (first) {
                maybeAutoTrigger();
            }
            return;
        }

        if (msg.type === 'TRIGGER_RESULT' && msg.requestId && pending[msg.requestId]) {
            var cb = pending[msg.requestId];
            delete pending[msg.requestId];
            if (msg.result && msg.result.ultimoBackup) {
                state.ultimoBackup = msg.result.ultimoBackup;
            }
            cb(msg.result || { ok: false, error: 'Resposta inválida da extensão.' });
            return;
        }

        if (msg.type === 'SYNC_CONFIG_RESULT' && msg.requestId && pending[msg.requestId]) {
            var scb = pending[msg.requestId];
            delete pending[msg.requestId];
            if (msg.result && msg.result.config && msg.result.config.subpasta) {
                state.subpasta = msg.result.config.subpasta;
            }
            scb(msg.result || { ok: false });
            return;
        }

        if (msg.type === 'OPEN_DL_SETTINGS_RESULT' && msg.requestId && pending[msg.requestId]) {
            var dcb = pending[msg.requestId];
            delete pending[msg.requestId];
            dcb(msg.result || { ok: false });
        }
    });

    function openDownloadsSettings(cb) {
        if (!state.installed) {
            if (typeof cb === 'function') cb({ ok: false, error: 'Extensão não detectada.' });
            return;
        }
        var rid = nextId();
        pending[rid] = typeof cb === 'function' ? cb : null;
        window.postMessage({
            channel: CHANNEL,
            type: 'OPEN_DL_SETTINGS',
            requestId: rid
        }, window.location.origin);
    }

    window.MaposBackupBridge = {
        getState: function () { return state; },
        ping: sendPing,
        trigger: triggerBackup,
        syncConfig: syncConfig,
        openDownloadsSettings: openDownloadsSettings
    };

    // Dispara ping imediato e repete após 600ms para cobrir atraso de carregamento do content script
    sendPing();
    setTimeout(sendPing, 600);
})();
