/* ============================================================================
 * Central de Notificações Flutuante ERP v2 (Map-OS)
 * Controla FAB animado, bolinhas por assunto, mini popup paginado,
 * triagem (Adiar 2h / Visto hoje), preferências por usuário, cobrança
 * WhatsApp no Financeiro, som discreto, alerta do navegador e polling.
 * ============================================================================ */
(function () {
    'use strict';

    var hub = document.getElementById('maposNotifHub');
    if (!hub) {
        return;
    }

    var endpoint = hub.getAttribute('data-endpoint') || '';
    var posLogEndpoint = hub.getAttribute('data-pos-log-endpoint') || '';
    var prefEndpoint = hub.getAttribute('data-pref-endpoint') || '';
    var acaoEndpoint = hub.getAttribute('data-acao-endpoint') || '';
    var restoreEndpoint = hub.getAttribute('data-restore-endpoint') || '';
    var cobrancaEndpoint = hub.getAttribute('data-cobranca-endpoint') || '';
    var agendaConcluirEndpoint = hub.getAttribute('data-agenda-concluir-endpoint') || '';
    if (!endpoint) {
        return;
    }

    var fabBtn = document.getElementById('maposNotifFab');
    var fabBadge = document.getElementById('maposNotifFabBadge');
    var bubblesWrap = document.getElementById('maposNotifBubbles');
    var backdrop = document.getElementById('maposNotifBackdrop');
    var card = document.getElementById('maposNotifCard');
    var cardIconWrap = document.getElementById('maposNotifCardIcon');
    var cardIcon = document.getElementById('maposNotifCardIconEl');
    var cardTitle = document.getElementById('maposNotifCardTitle');
    var cardSub = document.getElementById('maposNotifCardSub');
    var itemView = document.getElementById('maposNotifItemView');
    var prefsView = document.getElementById('maposNotifPrefsView');
    var prefsBtn = document.getElementById('maposNotifPrefsBtn');
    var prefsModulesWrap = document.getElementById('maposNotifPrefsModules');
    var prefSound = document.getElementById('maposNotifPrefSound');
    var testSoundBtn = document.getElementById('maposNotifTestSoundBtn');
    var prefDesktop = document.getElementById('maposNotifPrefDesktop');
    var prefInterval = document.getElementById('maposNotifPrefInterval');
    var desktopHint = document.getElementById('maposNotifDesktopHint');
    var restoreWrap = document.getElementById('maposNotifRestoreWrap');
    var restoreBtn = document.getElementById('maposNotifRestoreBtn');
    var restoreText = document.getElementById('maposNotifRestoreText');
    var prefsBackBtn = document.getElementById('maposNotifPrefsBackBtn');
    var prefsSaveBtn = document.getElementById('maposNotifPrefsSaveBtn');
    var cardBadge = document.getElementById('maposNotifItemBadge');
    var cardCounter = document.getElementById('maposNotifPageCounter');
    var cardItemTitle = document.getElementById('maposNotifItemTitle');
    var cardItemSub = document.getElementById('maposNotifItemSub');
    var cardItemDetail = document.getElementById('maposNotifItemDetail');
    var cardItemContent = document.getElementById('maposNotifItemContent');
    var cardDots = document.getElementById('maposNotifDots');
    var cardAllLink = document.getElementById('maposNotifAllLink');
    var cardFooter = document.getElementById('maposNotifCardFooter');
    var prevBtn = document.getElementById('maposNotifPrevBtn');
    var nextBtn = document.getElementById('maposNotifNextBtn');
    var completeBtn = document.getElementById('maposNotifCompleteBtn');
    var snooze2hBtn = document.getElementById('maposNotifSnooze2hBtn');
    var seenTodayBtn = document.getElementById('maposNotifSeenTodayBtn');
    var closeCardBtn = document.getElementById('maposNotifCloseCardBtn');
    var refreshBtn = document.getElementById('maposNotifRefreshBtn');

    var state = {
        modulos: [],
        catalogo: [],
        preferencias: {
            modulos_ocultos: [],
            som_ativo: true,
            desktop_ativo: false,
            intervalo_seg: 180
        },
        total: 0,
        urgentes: 0,
        ocultasCount: 0,
        expanded: false,
        activeModuleId: null,
        showingPrefs: false,
        pageByModule: {},
        seenIds: {},
        initialized: false,
        loading: false,
        lastFetchAt: 0,
        pollTimer: null,
        agendaTimer: null
    };

    function createEl(tag, className, text) {
        var el = document.createElement(tag);
        if (className) {
            el.className = className;
        }
        if (typeof text === 'string') {
            el.textContent = text;
        }
        return el;
    }

    function showToast(msg, type) {
        if (window.showMaposToast) {
            window.showMaposToast(msg, type || 'info', 2200);
        }
    }

    function ajaxPost(url, data, onDone, onFail) {
        if (!url) {
            return;
        }
        if (window.jQuery && window.jQuery.ajax) {
            window.jQuery.ajax({
                url: url,
                type: 'POST',
                dataType: 'json',
                data: data || {}
            }).done(function (res) {
                if (typeof onDone === 'function') {
                    onDone(res);
                }
            }).fail(function () {
                if (typeof onFail === 'function') {
                    onFail();
                }
            });
            return;
        }
        fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: new URLSearchParams(data || {}).toString()
        })
            .then(function (r) { return r.json(); })
            .then(function (res) { if (typeof onDone === 'function') onDone(res); })
            .catch(function () { if (typeof onFail === 'function') onFail(); });
    }

    var sharedAudioCtx = null;

    function getAudioCtx() {
        try {
            var AudioCtx = window.AudioContext || window.webkitAudioContext;
            if (!AudioCtx) {
                return null;
            }
            if (!sharedAudioCtx) {
                sharedAudioCtx = new AudioCtx();
            }
            if (sharedAudioCtx.state === 'suspended' && typeof sharedAudioCtx.resume === 'function') {
                sharedAudioCtx.resume().catch(function () {});
            }
            return sharedAudioCtx;
        } catch (err) {
            return null;
        }
    }

    function playToneSequence(steps) {
        try {
            var ctx = getAudioCtx();
            if (!ctx) {
                return;
            }
            var now = ctx.currentTime;
            steps.forEach(function (st) {
                var osc = ctx.createOscillator();
                var gain = ctx.createGain();
                var t0 = now + (st.at || 0);
                var dur = st.dur || 0.2;
                osc.type = st.type || 'sine';
                osc.frequency.setValueAtTime(st.freq, t0);
                gain.gain.setValueAtTime(0.0001, t0);
                gain.gain.exponentialRampToValueAtTime(st.vol || 0.06, t0 + 0.018);
                gain.gain.exponentialRampToValueAtTime(0.0001, t0 + dur);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start(t0);
                osc.stop(t0 + dur + 0.02);
            });
        } catch (err) {
            // Navegador pode bloquear áudio sem interação prévia
        }
    }

    function playSoftChime() {
        playToneSequence([
            { freq: 587.33, at: 0.0, dur: 0.20, vol: 0.055, type: 'sine' },
            { freq: 880.00, at: 0.10, dur: 0.22, vol: 0.055, type: 'sine' }
        ]);
    }

    // Toque ascendente limpo: início de O.S. agendada
    function playStartAlert() {
        playToneSequence([
            { freq: 523.25, at: 0.00, dur: 0.16, vol: 0.06, type: 'sine' },
            { freq: 659.25, at: 0.11, dur: 0.18, vol: 0.065, type: 'sine' },
            { freq: 783.99, at: 0.23, dur: 0.26, vol: 0.07, type: 'triangle' }
        ]);
    }

    // Sinal rítmico descendente (tempo esgotado): deixa óbvio que o prazo venceu sem concluir
    function playTimeoutAlarm() {
        playToneSequence([
            { freq: 880.00, at: 0.00, dur: 0.15, vol: 0.085, type: 'triangle' },
            { freq: 659.25, at: 0.14, dur: 0.17, vol: 0.085, type: 'triangle' },
            { freq: 880.00, at: 0.42, dur: 0.15, vol: 0.09, type: 'triangle' },
            { freq: 659.25, at: 0.56, dur: 0.16, vol: 0.09, type: 'triangle' },
            { freq: 440.00, at: 0.72, dur: 0.34, vol: 0.095, type: 'triangle' }
        ]);
    }

    function firedKeyMap() {
        try {
            var raw = window.sessionStorage.getItem('mapos_notif_fired_v1');
            return raw ? JSON.parse(raw) : {};
        } catch (err) {
            return {};
        }
    }

    function markFiredOnce(key) {
        var map = firedKeyMap();
        if (map[key]) {
            return false;
        }
        map[key] = 1;
        try {
            var keys = Object.keys(map);
            if (keys.length > 120) {
                var trimmed = {};
                keys.slice(-80).forEach(function (k) { trimmed[k] = 1; });
                map = trimmed;
            }
            window.sessionStorage.setItem('mapos_notif_fired_v1', JSON.stringify(map));
        } catch (err) {}
        return true;
    }

    function todayKey() {
        var d = new Date();
        return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
    }

    function evaluateAgendaItemPhase(item, nowMs) {
        if (!item) {
            return 'normal';
        }
        if (item.alerta_fase === 'tempo_vencido') {
            return 'tempo_vencido';
        }
        var iniMs = item.inicio_iso ? Date.parse(item.inicio_iso) : NaN;
        var fimMs = item.fim_iso ? Date.parse(item.fim_iso) : NaN;
        if (!isNaN(fimMs) && nowMs >= fimMs) {
            return 'tempo_vencido';
        }
        if (!isNaN(iniMs) && nowMs >= (iniMs - 15 * 60 * 1000) && nowMs < iniMs) {
            return 'inicio_proximo';
        }
        if (!isNaN(iniMs) && nowMs >= iniMs && (isNaN(fimMs) || nowMs < fimMs) && nowMs <= (iniMs + 15 * 60 * 1000)) {
            return 'em_inicio';
        }
        return item.alerta_fase || 'normal';
    }

    function checkAgendaTimers(isSilentBoot) {
        var agendaMod = null;
        for (var i = 0; i < state.modulos.length; i++) {
            if (state.modulos[i].id === 'agenda') {
                agendaMod = state.modulos[i];
                break;
            }
        }
        if (!agendaMod || !Array.isArray(agendaMod.itens) || !agendaMod.itens.length) {
            return;
        }

        var nowMs = Date.now();
        var day = todayKey();
        var mudou = false;
        var alarmItem = null;
        var startItem = null;

        agendaMod.itens.forEach(function (item) {
            var fase = evaluateAgendaItemPhase(item, nowMs);
            if (fase === 'tempo_vencido') {
                if (item.alerta_fase !== 'tempo_vencido' || !item.urgente) {
                    item.alerta_fase = 'tempo_vencido';
                    item.urgente = true;
                    item.badge_tone = 'danger';
                    item.badge = item.hora_fim_hm ? ('Tempo vencido · ' + item.hora_fim_hm) : 'Tempo vencido';
                    mudou = true;
                }
                if (markFiredOnce('expired:' + item.id + ':' + day) && !alarmItem) {
                    alarmItem = item;
                }
            } else if (fase === 'inicio_proximo' || fase === 'em_inicio') {
                if (item.alerta_fase !== fase) {
                    item.alerta_fase = fase;
                    mudou = true;
                }
                var iniMs = item.inicio_iso ? Date.parse(item.inicio_iso) : NaN;
                if (fase === 'inicio_proximo' && !isNaN(iniMs)) {
                    var mins = Math.max(1, Math.ceil((iniMs - nowMs) / 60000));
                    item.badge = 'Inicia em ' + mins + ' min';
                    item.badge_tone = 'warning';
                    mudou = true;
                } else if (fase === 'em_inicio') {
                    item.badge = item.hora_fim_hm ? ('Em andamento · ' + item.hora_inicio_hm + '–' + item.hora_fim_hm) : ('Iniciou · ' + item.hora_inicio_hm);
                    item.badge_tone = 'info';
                    mudou = true;
                }
                if ((item.is_os_agendada || !isSilentBoot) && markFiredOnce('start:' + item.id + ':' + day) && !startItem) {
                    startItem = item;
                }
            }
        });

        if (mudou) {
            var urgTotal = 0;
            state.modulos.forEach(function (m) {
                var u = 0;
                (m.itens || []).forEach(function (it) { if (it.urgente) u++; });
                m.urgentes = u;
                urgTotal += u;
            });
            state.urgentes = urgTotal;
            renderBubbles();
            if (state.activeModuleId === 'agenda' && !state.showingPrefs) {
                renderCard(false);
            }
            updateHubClasses();
        }

        if (alarmItem) {
            if (state.preferencias.som_ativo) {
                playTimeoutAlarm();
            }
            if (state.preferencias.desktop_ativo) {
                notifyDesktop('agenda', 'Tempo vencido na Agenda', alarmItem.titulo + ' — prazo encerrado sem concluir.');
            }
            if (window.showMaposToast) {
                window.showMaposToast('Tempo vencido: ' + alarmItem.titulo, 'error', 5500);
            }
        } else if (startItem) {
            if (state.preferencias.som_ativo) {
                playStartAlert();
            }
            if (state.preferencias.desktop_ativo) {
                notifyDesktop('agenda', 'Início de O.S. agendada', startItem.titulo);
            }
            if (window.showMaposToast) {
                window.showMaposToast('Início agendado: ' + startItem.titulo, 'warning', 4500);
            }
        }
    }

    ['pointerdown', 'keydown'].forEach(function (evtName) {
        document.addEventListener(evtName, function unlockOnce() {
            getAudioCtx();
            document.removeEventListener(evtName, unlockOnce);
        }, { once: true, passive: true });
    });

    function notifyDesktop(modId, modTitulo, itemTitulo) {
        if (!('Notification' in window) || Notification.permission !== 'granted') {
            return;
        }
        try {
            var n = new Notification('Map-OS ERP — ' + modTitulo, {
                body: itemTitulo || 'Nova pendência disponível.',
                tag: 'mapos-notif-hub'
            });
            n.onclick = function () {
                window.focus();
                if (modId) {
                    openModule(modId);
                }
                n.close();
            };
        } catch (err) {
            // Ignora erro silenciosamente
        }
    }

    function getActiveModule() {
        if (!state.activeModuleId) {
            return null;
        }
        for (var i = 0; i < state.modulos.length; i++) {
            if (state.modulos[i].id === state.activeModuleId) {
                return state.modulos[i];
            }
        }
        return null;
    }

    function updateHubClasses() {
        var hasCard = Boolean(state.expanded && (state.showingPrefs || state.activeModuleId));
        var isQuiet = (state.total <= 0);
        hub.classList.toggle('is-expanded', state.expanded);
        hub.classList.toggle('has-card', hasCard);
        hub.classList.toggle('has-urgent', state.urgentes > 0 && !isQuiet);
        hub.classList.toggle('is-quiet', isQuiet);

        if (fabBtn) {
            fabBtn.setAttribute('aria-expanded', state.expanded ? 'true' : 'false');
        }
        if (card) {
            card.setAttribute('aria-hidden', hasCard ? 'false' : 'true');
        }
        if (prefsBtn) {
            prefsBtn.classList.toggle('is-active', state.showingPrefs);
        }
        if (itemView) {
            itemView.hidden = state.showingPrefs;
        }
        if (prefsView) {
            prefsView.hidden = !state.showingPrefs;
        }

        var rows = bubblesWrap ? bubblesWrap.querySelectorAll('.mapos-notif-bubble-row') : [];
        for (var i = 0; i < rows.length; i++) {
            var mid = rows[i].getAttribute('data-module-id');
            rows[i].classList.toggle('is-active', (!state.showingPrefs && mid === state.activeModuleId) || (state.showingPrefs && mid === '__prefs__'));
        }
    }

    function renderBubbles() {
        if (!bubblesWrap) {
            return;
        }
        bubblesWrap.innerHTML = '';

        state.modulos.forEach(function (mod, idx) {
            var row = createEl('div', 'mapos-notif-bubble-row');
            if (!state.showingPrefs && state.activeModuleId === mod.id) {
                row.classList.add('is-active');
            }
            var delayIndex = Math.max(0, state.modulos.length - 1 - idx);
            row.style.setProperty('--idx', String(delayIndex));
            row.style.setProperty('--nh-mod-color', mod.cor || '#4f46e5');
            row.setAttribute('data-module-id', mod.id);

            var label = createEl('button', 'mapos-notif-bubble-label', mod.titulo);
            label.type = 'button';
            label.setAttribute('aria-label', 'Abrir notificações de ' + mod.titulo);

            var btn = createEl('button', 'mapos-notif-bubble-btn');
            btn.type = 'button';
            btn.title = mod.titulo;
            btn.setAttribute('aria-label', mod.titulo + ': ' + mod.total);
            btn.appendChild(createEl('i', 'bx ' + (mod.icone || 'bx-bell')));

            var countText = mod.total > 99 ? '99+' : String(mod.total);
            btn.appendChild(createEl('span', 'mapos-notif-bubble-count', countText));

            function onSelect(e) {
                e.stopPropagation();
                openModule(mod.id);
            }
            label.addEventListener('click', onSelect);
            btn.addEventListener('click', onSelect);

            row.appendChild(label);
            row.appendChild(btn);
            bubblesWrap.appendChild(row);
        });
    }

    function renderDots(total, activeIdx) {
        if (!cardDots) {
            return;
        }
        cardDots.innerHTML = '';
        var maxDots = 7;
        if (total <= 1) {
            return;
        }
        var count = Math.min(total, maxDots);
        var start = 0;
        if (total > maxDots) {
            start = Math.max(0, Math.min(activeIdx - Math.floor(maxDots / 2), total - maxDots));
        }
        for (var i = 0; i < count; i++) {
            var realIdx = start + i;
            cardDots.appendChild(createEl('span', 'mapos-notif-dot' + (realIdx === activeIdx ? ' is-active' : '')));
        }
    }

    function postPosLog(posLog) {
        if (!posLog || !posLogEndpoint) {
            return;
        }
        ajaxPost(posLogEndpoint, { os_id: posLog.os_id, tipo: posLog.tipo });
    }

    function postCobrancaLog(cobrancaLog, item) {
        if (!cobrancaLog || !cobrancaEndpoint) {
            return;
        }
        ajaxPost(cobrancaEndpoint, { lancamento_id: cobrancaLog.lancamento_id }, function (res) {
            if (res && res.ok && item && String(item.detalhe || '').indexOf('Cobrança enviada hoje') === -1) {
                item.detalhe = (item.detalhe ? item.detalhe + ' • ' : '') + 'Cobrança enviada hoje';
                if (cardItemDetail) {
                    cardItemDetail.textContent = item.detalhe;
                    cardItemDetail.style.display = '';
                }
            }
        });
    }

    function renderCard(animate) {
        if (state.showingPrefs) {
            renderPrefs();
            return;
        }

        var mod = getActiveModule();
        if (!mod || !mod.itens || !mod.itens.length) {
            state.activeModuleId = null;
            updateHubClasses();
            return;
        }

        var idx = state.pageByModule[mod.id] || 0;
        if (idx < 0) {
            idx = 0;
        }
        if (idx >= mod.itens.length) {
            idx = mod.itens.length - 1;
        }
        state.pageByModule[mod.id] = idx;

        var item = mod.itens[idx];
        var color = mod.cor || '#4f46e5';

        hub.style.setProperty('--nh-accent', color);
        if (card) {
            card.style.borderTopColor = color;
        }
        if (cardIconWrap) {
            cardIconWrap.style.background = color;
        }
        if (cardIcon) {
            cardIcon.className = 'bx ' + (mod.icone || 'bx-bell');
        }
        if (cardTitle) {
            cardTitle.textContent = mod.titulo;
        }
        if (cardSub) {
            cardSub.textContent = mod.total === 1 ? '1 ocorrência pendente' : mod.total + ' ocorrências pendentes';
        }
        if (cardAllLink) {
            cardAllLink.href = mod.url_painel || '#';
            cardAllLink.style.color = color;
        }

        if (animate && cardItemContent) {
            cardItemContent.style.animation = 'none';
            void cardItemContent.offsetWidth;
            cardItemContent.style.animation = '';
        }

        if (cardItemContent) {
            cardItemContent.classList.toggle('is-timeout-alert', item.alerta_fase === 'tempo_vencido');
        }
        if (cardBadge) {
            var tone = item.badge_tone || 'neutral';
            cardBadge.className = 'mapos-notif-badge mapos-notif-badge--' + tone;
            cardBadge.textContent = item.badge || 'Pendente';
        }
        if (cardCounter) {
            cardCounter.textContent = (idx + 1) + ' / ' + mod.itens.length;
        }
        if (cardItemTitle) {
            cardItemTitle.textContent = item.titulo || '';
        }
        if (cardItemSub) {
            cardItemSub.textContent = item.subtitulo || '';
            cardItemSub.style.display = item.subtitulo ? '' : 'none';
        }
        if (cardItemDetail) {
            cardItemDetail.textContent = item.detalhe || '';
            cardItemDetail.style.display = item.detalhe ? '' : 'none';
        }

        if (prevBtn) {
            prevBtn.disabled = (idx <= 0);
        }
        if (nextBtn) {
            nextBtn.disabled = (idx >= mod.itens.length - 1);
        }
        if (completeBtn && seenTodayBtn) {
            var podeConcluirAgenda = Boolean(item.agenda_concluir && agendaConcluirEndpoint);
            completeBtn.hidden = !podeConcluirAgenda;
            seenTodayBtn.hidden = podeConcluirAgenda;
        }
        renderDots(mod.itens.length, idx);

        if (cardFooter) {
            cardFooter.innerHTML = '';
            var acoes = Array.isArray(item.acoes) ? item.acoes : [];
            if (!acoes.length && mod.url_painel) {
                acoes = [{
                    label: 'Abrir módulo',
                    url: mod.url_painel,
                    icone: 'bx-right-arrow-alt',
                    tipo: 'primary'
                }];
            }

            acoes.forEach(function (acao) {
                var a = createEl('a', 'mapos-notif-action-btn');
                if (acao.tipo === 'primary') {
                    a.classList.add('mapos-notif-action-btn--primary');
                } else if (acao.tipo === 'whatsapp') {
                    a.classList.add('mapos-notif-action-btn--whatsapp');
                }
                a.href = acao.url || '#';
                if (acao.externo) {
                    a.target = '_blank';
                    a.rel = 'noopener noreferrer';
                }
                if (acao.icone) {
                    a.appendChild(createEl('i', 'bx ' + acao.icone));
                }
                a.appendChild(createEl('span', '', acao.label || 'Abrir'));
                if (acao.pos_log) {
                    a.addEventListener('click', function () {
                        postPosLog(acao.pos_log);
                    });
                }
                if (acao.cobranca_log) {
                    a.addEventListener('click', function () {
                        postCobrancaLog(acao.cobranca_log, item);
                    });
                }
                cardFooter.appendChild(a);
            });
        }

        updateHubClasses();
    }

    function renderPrefs() {
        var accent = '#475569';
        hub.style.setProperty('--nh-accent', '#4f46e5');
        if (card) {
            card.style.borderTopColor = accent;
        }
        if (cardIconWrap) {
            cardIconWrap.style.background = accent;
        }
        if (cardIcon) {
            cardIcon.className = 'bx bx-slider-alt';
        }
        if (cardTitle) {
            cardTitle.textContent = 'Preferências';
        }
        if (cardSub) {
            cardSub.textContent = 'Personalize seus alertas';
        }

        if (prefsModulesWrap) {
            prefsModulesWrap.innerHTML = '';
            state.catalogo.forEach(function (cat) {
                var row = createEl('label', 'mapos-notif-pref-row');
                var left = createEl('span', 'mapos-notif-pref-text');
                var dot = createEl('span', 'mapos-notif-pref-dot');
                dot.style.background = cat.cor || '#4f46e5';
                left.appendChild(dot);
                left.appendChild(createEl('span', '', cat.titulo));
                if (cat.total_bruto > 0) {
                    left.appendChild(createEl('span', 'mapos-notif-pref-count', String(cat.total_bruto)));
                }

                var cb = createEl('input', 'mapos-notif-switch');
                cb.type = 'checkbox';
                cb.checked = Boolean(cat.habilitado);
                cb.setAttribute('data-pref-mod', cat.id);

                row.appendChild(left);
                row.appendChild(cb);
                prefsModulesWrap.appendChild(row);
            });
        }

        if (prefSound) {
            prefSound.checked = Boolean(state.preferencias.som_ativo);
        }
        if (prefDesktop) {
            prefDesktop.checked = Boolean(state.preferencias.desktop_ativo);
        }
        if (prefInterval) {
            prefInterval.value = String(state.preferencias.intervalo_seg != null ? state.preferencias.intervalo_seg : 180);
        }
        updateDesktopHint();

        if (restoreWrap && restoreText) {
            if (state.ocultasCount > 0) {
                restoreWrap.hidden = false;
                restoreText.textContent = state.ocultasCount === 1
                    ? 'Restaurar 1 oculta'
                    : 'Restaurar ' + state.ocultasCount + ' ocultas';
            } else {
                restoreWrap.hidden = true;
            }
        }

        updateHubClasses();
    }

    function updateDesktopHint() {
        if (!desktopHint) {
            return;
        }
        if (!('Notification' in window)) {
            desktopHint.textContent = 'Este navegador não suporta alertas nativos.';
            desktopHint.hidden = false;
            return;
        }
        if (prefDesktop && prefDesktop.checked && Notification.permission === 'denied') {
            desktopHint.textContent = 'Alertas bloqueados nas permissões do navegador.';
            desktopHint.hidden = false;
            return;
        }
        desktopHint.hidden = true;
    }

    function openPrefs() {
        state.expanded = true;
        state.showingPrefs = true;
        renderPrefs();
    }

    function closePrefs() {
        state.showingPrefs = false;
        if (state.activeModuleId && getActiveModule()) {
            renderCard(false);
        } else {
            updateHubClasses();
        }
    }

    function openModule(moduleId) {
        if (moduleId === '__prefs__') {
            openPrefs();
            return;
        }
        if (state.activeModuleId === moduleId && state.expanded && !state.showingPrefs) {
            state.activeModuleId = null;
            updateHubClasses();
            return;
        }
        state.expanded = true;
        state.showingPrefs = false;
        state.activeModuleId = moduleId;
        renderCard(true);
    }

    function toggleExpand() {
        if (!state.catalogo.length && !state.modulos.length) {
            return;
        }
        if (state.expanded) {
            closeAll();
        } else if (!state.modulos.length) {
            openPrefs();
        } else {
            state.expanded = true;
            updateHubClasses();
        }
    }

    function closeCard() {
        state.showingPrefs = false;
        state.activeModuleId = null;
        updateHubClasses();
    }

    function closeAll() {
        state.expanded = false;
        state.showingPrefs = false;
        state.activeModuleId = null;
        updateHubClasses();
    }

    var lastEscapeAt = 0;

    function handleEscape() {
        var now = Date.now();
        if (now - lastEscapeAt < 120) {
            return true;
        }
        if (!state.expanded && !state.activeModuleId && !state.showingPrefs) {
            return false;
        }
        lastEscapeAt = now;
        if (state.showingPrefs || state.activeModuleId) {
            closeCard();
            return true;
        }
        closeAll();
        return true;
    }

    function stepPage(delta) {
        if (state.showingPrefs) {
            return;
        }
        var mod = getActiveModule();
        if (!mod || !mod.itens || mod.itens.length <= 1) {
            return;
        }
        var current = state.pageByModule[mod.id] || 0;
        var next = current + delta;
        if (next < 0 || next >= mod.itens.length) {
            return;
        }
        state.pageByModule[mod.id] = next;
        renderCard(true);
    }

    function removeCurrentItemFromState(mod, idx, item) {
        mod.itens.splice(idx, 1);
        mod.total = mod.itens.length;
        if (item.urgente) {
            mod.urgentes = Math.max(0, (mod.urgentes || 0) - 1);
            state.urgentes = Math.max(0, state.urgentes - 1);
        }
        state.total = Math.max(0, state.total - 1);
        if (fabBadge) {
            fabBadge.textContent = state.total > 99 ? '99+' : String(state.total);
        }
        if (mod.itens.length === 0) {
            state.modulos = state.modulos.filter(function (m) { return m.id !== mod.id; });
            state.activeModuleId = null;
        } else if (idx >= mod.itens.length) {
            state.pageByModule[mod.id] = mod.itens.length - 1;
        }
        renderBubbles();
        if (state.activeModuleId) {
            renderCard(true);
        } else {
            updateHubClasses();
        }
    }

    function handleCompleteAgendaItem() {
        var mod = getActiveModule();
        if (!mod || !mod.itens || !mod.itens.length || !agendaConcluirEndpoint) {
            return;
        }
        var idx = state.pageByModule[mod.id] || 0;
        var item = mod.itens[idx];
        if (!item || !item.agenda_concluir) {
            return;
        }
        if (completeBtn) {
            completeBtn.disabled = true;
        }
        ajaxPost(agendaConcluirEndpoint, {
            tipo_item: item.agenda_concluir.tipo_item || 'fluxo_evento',
            id: item.agenda_concluir.id,
            data_original: item.agenda_concluir.data_original || ''
        }, function (res) {
            if (completeBtn) {
                completeBtn.disabled = false;
            }
            if (!res || !res.success) {
                showToast((res && res.message) || 'Não foi possível concluir o compromisso.', 'error');
                return;
            }
            removeCurrentItemFromState(mod, idx, item);
            showToast('Compromisso marcado como concluído.', 'success');
        }, function () {
            if (completeBtn) {
                completeBtn.disabled = false;
            }
            showToast('Erro ao comunicar com o servidor.', 'error');
        });
    }

    function handleItemAction(acao) {
        var mod = getActiveModule();
        if (!mod || !mod.itens || !mod.itens.length) {
            return;
        }
        var idx = state.pageByModule[mod.id] || 0;
        var item = mod.itens[idx];
        if (!item || !item.id) {
            return;
        }

        ajaxPost(acaoEndpoint, {
            item_chave: item.id,
            acao: acao
        }, function (res) {
            if (!res || !res.ok) {
                showToast('Não foi possível atualizar a notificação.', 'error');
                return;
            }
            state.ocultasCount = typeof res.ocultas_count === 'number' ? res.ocultas_count : (state.ocultasCount + 1);
            removeCurrentItemFromState(mod, idx, item);
            showToast(acao === 'adiar_2h' ? 'Ocorrência adiada por 2 horas.' : 'Ocorrência marcada como vista hoje.', 'success');
        }, function () {
            showToast('Erro ao comunicar com o servidor.', 'error');
        });
    }

    function savePreferences() {
        var modulosOcultos = [];
        if (prefsModulesWrap) {
            var cbs = prefsModulesWrap.querySelectorAll('input[data-pref-mod]');
            for (var i = 0; i < cbs.length; i++) {
                if (!cbs[i].checked) {
                    modulosOcultos.push(cbs[i].getAttribute('data-pref-mod'));
                }
            }
        }
        var payload = {
            modulos_ocultos: JSON.stringify(modulosOcultos),
            som_ativo: prefSound && prefSound.checked ? 1 : 0,
            desktop_ativo: prefDesktop && prefDesktop.checked ? 1 : 0,
            intervalo_seg: prefInterval ? prefInterval.value : 180
        };

        if (prefsSaveBtn) {
            prefsSaveBtn.disabled = true;
        }
        ajaxPost(prefEndpoint, payload, function (res) {
            if (prefsSaveBtn) {
                prefsSaveBtn.disabled = false;
            }
            if (res && res.ok) {
                applyData(res, false);
                showToast('Preferências salvas.', 'success');
                closePrefs();
            } else {
                showToast('Erro ao salvar preferências.', 'error');
            }
        }, function () {
            if (prefsSaveBtn) {
                prefsSaveBtn.disabled = false;
            }
            showToast('Erro ao comunicar com o servidor.', 'error');
        });
    }

    function restoreHidden() {
        if (!restoreEndpoint) {
            return;
        }
        ajaxPost(restoreEndpoint, {}, function (res) {
            if (res && res.ok) {
                applyData(res, false);
                renderPrefs();
                showToast(
                    res.restauradas > 0
                        ? res.restauradas + ' ocorrência(s) restaurada(s).'
                        : 'Nenhuma ocorrência oculta para restaurar.',
                    'success'
                );
            }
        });
    }

    function schedulePolling() {
        if (state.pollTimer) {
            clearInterval(state.pollTimer);
            state.pollTimer = null;
        }
        var seg = parseInt(state.preferencias.intervalo_seg, 10);
        if (!seg || seg <= 0) {
            return;
        }
        state.pollTimer = setInterval(function () {
            if (document.hidden) {
                return;
            }
            fetchNotifications(false, true);
        }, seg * 1000);
    }

    function applyData(data, isPolling) {
        var modulos = (data && Array.isArray(data.modulos)) ? data.modulos : [];
        var catalogo = (data && Array.isArray(data.catalogo_modulos)) ? data.catalogo_modulos : [];
        if (data && data.preferencias) {
            state.preferencias = data.preferencias;
        }
        state.ocultasCount = data && typeof data.ocultas_count === 'number' ? data.ocultas_count : 0;

        // Detecta novos itens no polling para som/alerta nativo
        var currentIds = {};
        var firstNew = null;
        modulos.forEach(function (mod) {
            (mod.itens || []).forEach(function (it) {
                var k = mod.id + ':' + it.id;
                currentIds[k] = true;
                if (state.initialized && isPolling && !state.seenIds[k] && !firstNew) {
                    firstNew = { modId: mod.id, modTitulo: mod.titulo, titulo: it.titulo };
                }
            });
        });
        state.seenIds = currentIds;
        state.initialized = true;

        if (firstNew) {
            if (state.preferencias.som_ativo) {
                playSoftChime();
            }
            if (state.preferencias.desktop_ativo) {
                notifyDesktop(firstNew.modId, firstNew.modTitulo, firstNew.titulo);
            }
        }

        state.modulos = modulos;
        state.catalogo = catalogo;
        state.total = data && typeof data.total === 'number' ? data.total : 0;
        state.urgentes = data && typeof data.urgentes === 'number' ? data.urgentes : 0;

        // Mantém FAB visível em modo discreto se houver preferências/ocultas/módulos silenciados
        var podeMostrarHub = modulos.length > 0 || state.ocultasCount > 0 || (state.preferencias.modulos_ocultos && state.preferencias.modulos_ocultos.length > 0 && catalogo.length > 0);
        if (!podeMostrarHub) {
            hub.hidden = true;
            closeAll();
            schedulePolling();
            return;
        }

        if (fabBadge) {
            fabBadge.textContent = state.total > 99 ? '99+' : String(state.total);
        }
        if (fabBtn) {
            if (state.total <= 0) {
                fabBtn.title = 'Central de Notificações: nenhuma pendência ativa';
            } else if (state.total === 1) {
                fabBtn.title = 'Central de Notificações: 1 pendência';
            } else {
                fabBtn.title = 'Central de Notificações: ' + state.total + ' pendências';
            }
        }

        if (state.activeModuleId && !getActiveModule()) {
            state.activeModuleId = null;
        }

        renderBubbles();
        if (state.showingPrefs) {
            renderPrefs();
        } else if (state.activeModuleId) {
            renderCard(false);
        }
        updateHubClasses();
        hub.hidden = false;
        checkAgendaTimers(!isPolling);
        schedulePolling();
    }

    function fetchNotifications(isManual, isPolling) {
        if (state.loading) {
            return;
        }
        state.loading = true;
        state.lastFetchAt = Date.now();
        if (isManual && refreshBtn) {
            refreshBtn.classList.add('is-spinning');
        }

        fetch(endpoint, {
            method: 'GET',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
            .then(function (resp) {
                if (!resp.ok) {
                    throw new Error('HTTP ' + resp.status);
                }
                return resp.json();
            })
            .then(function (json) {
                if (json && json.ok) {
                    applyData(json, Boolean(isPolling));
                }
            })
            .catch(function () {
                // Falha silenciosa para não interromper uso do ERP
            })
            .finally(function () {
                state.loading = false;
                if (refreshBtn) {
                    refreshBtn.classList.remove('is-spinning');
                }
            });
    }

    if (fabBtn) {
        fabBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            toggleExpand();
        });
    }
    if (prefsBtn) {
        prefsBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            if (state.showingPrefs) {
                closePrefs();
            } else {
                openPrefs();
            }
        });
    }
    if (prefsBackBtn) {
        prefsBackBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            closePrefs();
        });
    }
    if (prefsSaveBtn) {
        prefsSaveBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            savePreferences();
        });
    }
    if (restoreBtn) {
        restoreBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            restoreHidden();
        });
    }
    if (testSoundBtn) {
        testSoundBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            playTimeoutAlarm();
            showToast('Alerta de tempo vencido testado.', 'info');
        });
    }
    if (prefDesktop) {
        prefDesktop.addEventListener('change', function () {
            if (prefDesktop.checked && 'Notification' in window && Notification.permission === 'default') {
                Notification.requestPermission().then(function () {
                    updateDesktopHint();
                });
            } else {
                updateDesktopHint();
            }
        });
    }
    if (completeBtn) {
        completeBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            handleCompleteAgendaItem();
        });
    }
    if (snooze2hBtn) {
        snooze2hBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            handleItemAction('adiar_2h');
        });
    }
    if (seenTodayBtn) {
        seenTodayBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            handleItemAction('visto_hoje');
        });
    }
    if (prevBtn) {
        prevBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            stepPage(-1);
        });
    }
    if (nextBtn) {
        nextBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            stepPage(1);
        });
    }
    if (closeCardBtn) {
        closeCardBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            closeCard();
        });
    }
    if (refreshBtn) {
        refreshBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            fetchNotifications(true, false);
        });
    }
    if (backdrop) {
        backdrop.addEventListener('click', function (e) {
            e.stopPropagation();
            closeAll();
        });
    }

    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) {
            checkAgendaTimers(false);
            if (Date.now() - state.lastFetchAt >= 60000) {
                fetchNotifications(false, true);
            }
        }
    });

    document.addEventListener('click', function (e) {
        if (!state.expanded && !state.activeModuleId && !state.showingPrefs) {
            return;
        }
        if (hub.contains(e.target)) {
            return;
        }
        closeAll();
    });

    document.addEventListener('keydown', function (e) {
        if (!state.expanded && !state.activeModuleId && !state.showingPrefs) {
            return;
        }
        var tag = e.target && e.target.tagName ? e.target.tagName.toLowerCase() : '';
        if (tag === 'input' || tag === 'textarea' || tag === 'select') {
            return;
        }
        if (e.key === 'ArrowLeft' && state.activeModuleId && !state.showingPrefs) {
            e.preventDefault();
            stepPage(-1);
        } else if (e.key === 'ArrowRight' && state.activeModuleId && !state.showingPrefs) {
            e.preventDefault();
            stepPage(1);
        } else if (e.key === 'Escape') {
            handleEscape();
        }
    });

    window.MaposNotifHub = {
        refresh: function () {
            fetchNotifications(true, false);
        },
        close: closeAll,
        handleEscape: handleEscape,
        openModule: openModule,
        openPrefs: openPrefs
    };

    if (!state.agendaTimer) {
        state.agendaTimer = setInterval(function () {
            if (!document.hidden) {
                checkAgendaTimers(false);
            }
        }, 30000);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            fetchNotifications(false, false);
        });
    } else {
        fetchNotifications(false, false);
    }
})();
