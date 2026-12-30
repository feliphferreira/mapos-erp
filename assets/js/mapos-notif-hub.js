/* ============================================================================
 * Central de Notificações Flutuante ERP (Map-OS)
 * Controla FAB animado, bolinhas por assunto e mini popup paginado.
 * ============================================================================ */
(function () {
    'use strict';

    var hub = document.getElementById('maposNotifHub');
    if (!hub) {
        return;
    }

    var endpoint = hub.getAttribute('data-endpoint') || '';
    var posLogEndpoint = hub.getAttribute('data-pos-log-endpoint') || '';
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
    var closeCardBtn = document.getElementById('maposNotifCloseCardBtn');
    var refreshBtn = document.getElementById('maposNotifRefreshBtn');

    var state = {
        modulos: [],
        total: 0,
        urgentes: 0,
        expanded: false,
        activeModuleId: null,
        pageByModule: {},
        loading: false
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

    function renderBubbles() {
        if (!bubblesWrap) {
            return;
        }
        bubblesWrap.innerHTML = '';

        var total = state.modulos.length;
        state.modulos.forEach(function (mod, idx) {
            var row = createEl('div', 'mapos-notif-bubble-row');
            if (state.activeModuleId === mod.id) {
                row.classList.add('is-active');
            }
            // Delay escalonado de baixo para cima
            var delayIndex = Math.max(0, total - 1 - idx);
            row.style.setProperty('--idx', String(delayIndex));
            row.style.setProperty('--nh-mod-color', mod.cor || '#4f46e5');
            row.setAttribute('data-module-id', mod.id);

            var label = createEl('button', 'mapos-notif-bubble-label', mod.titulo);
            label.type = 'button';
            label.setAttribute('aria-label', 'Abrir notificações de ' + mod.titulo);

            var btn = createEl('button', 'mapos-notif-bubble-btn');
            btn.type = 'button';
            btn.title = mod.titulo + ' (' + mod.total + ')';
            btn.setAttribute('aria-label', mod.titulo + ': ' + mod.total);

            var icon = createEl('i', 'bx ' + (mod.icone || 'bx-bell'));
            btn.appendChild(icon);

            var countText = mod.total > 99 ? '99+' : String(mod.total);
            var count = createEl('span', 'mapos-notif-bubble-count', countText);
            btn.appendChild(count);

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

    function updateHubClasses() {
        hub.classList.toggle('is-expanded', state.expanded);
        hub.classList.toggle('has-card', Boolean(state.expanded && state.activeModuleId));
        hub.classList.toggle('has-urgent', state.urgentes > 0);
        if (fabBtn) {
            fabBtn.setAttribute('aria-expanded', state.expanded ? 'true' : 'false');
        }
        if (card) {
            card.setAttribute('aria-hidden', state.expanded && state.activeModuleId ? 'false' : 'true');
        }
        var rows = bubblesWrap ? bubblesWrap.querySelectorAll('.mapos-notif-bubble-row') : [];
        for (var i = 0; i < rows.length; i++) {
            rows[i].classList.toggle('is-active', rows[i].getAttribute('data-module-id') === state.activeModuleId);
        }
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
            var dot = createEl('span', 'mapos-notif-dot' + (realIdx === activeIdx ? ' is-active' : ''));
            cardDots.appendChild(dot);
        }
    }

    function postPosLog(posLog) {
        if (!posLog || !posLogEndpoint) {
            return;
        }
        if (window.jQuery && window.jQuery.post) {
            window.jQuery.post(posLogEndpoint, {
                os_id: posLog.os_id,
                tipo: posLog.tipo
            });
        }
    }

    function renderCard(animate) {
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
                cardFooter.appendChild(a);
            });
        }

        updateHubClasses();
    }

    function openModule(moduleId) {
        if (state.activeModuleId === moduleId && state.expanded) {
            state.activeModuleId = null;
            updateHubClasses();
            return;
        }
        state.expanded = true;
        state.activeModuleId = moduleId;
        renderCard(true);
    }

    function toggleExpand() {
        if (!state.modulos.length) {
            return;
        }
        if (state.expanded) {
            closeAll();
        } else {
            state.expanded = true;
            updateHubClasses();
        }
    }

    function closeCard() {
        state.activeModuleId = null;
        updateHubClasses();
    }

    function closeAll() {
        state.expanded = false;
        state.activeModuleId = null;
        updateHubClasses();
    }

    var lastEscapeAt = 0;

    function handleEscape() {
        var now = Date.now();
        if (now - lastEscapeAt < 120) {
            return true;
        }
        if (!state.expanded && !state.activeModuleId) {
            return false;
        }
        lastEscapeAt = now;
        if (state.activeModuleId) {
            closeCard();
            return true;
        }
        closeAll();
        return true;
    }

    function stepPage(delta) {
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

    function applyData(data) {
        var modulos = (data && Array.isArray(data.modulos)) ? data.modulos : [];
        state.modulos = modulos;
        state.total = data && typeof data.total === 'number' ? data.total : 0;
        state.urgentes = data && typeof data.urgentes === 'number' ? data.urgentes : 0;

        if (!modulos.length || state.total <= 0) {
            hub.hidden = true;
            closeAll();
            return;
        }

        if (fabBadge) {
            fabBadge.textContent = state.total > 99 ? '99+' : String(state.total);
        }
        if (fabBtn) {
            fabBtn.title = state.total === 1
                ? 'Central de Notificações: 1 pendência'
                : 'Central de Notificações: ' + state.total + ' pendências';
        }

        // Mantém módulo ativo se ainda existir
        if (state.activeModuleId && !getActiveModule()) {
            state.activeModuleId = null;
        }

        renderBubbles();
        if (state.activeModuleId) {
            renderCard(false);
        }
        updateHubClasses();
        hub.hidden = false;
    }

    function fetchNotifications(isManual) {
        if (state.loading) {
            return;
        }
        state.loading = true;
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
                    applyData(json);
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
            fetchNotifications(true);
        });
    }
    if (backdrop) {
        backdrop.addEventListener('click', function (e) {
            e.stopPropagation();
            closeAll();
        });
    }

    // Fechar ao clicar fora
    document.addEventListener('click', function (e) {
        if (!state.expanded && !state.activeModuleId) {
            return;
        }
        if (hub.contains(e.target)) {
            return;
        }
        closeAll();
    });

    // Atalhos de teclado quando aberto
    document.addEventListener('keydown', function (e) {
        if (!state.expanded && !state.activeModuleId) {
            return;
        }
        var tag = e.target && e.target.tagName ? e.target.tagName.toLowerCase() : '';
        if (tag === 'input' || tag === 'textarea' || tag === 'select') {
            return;
        }
        if (e.key === 'ArrowLeft' && state.activeModuleId) {
            e.preventDefault();
            stepPage(-1);
        } else if (e.key === 'ArrowRight' && state.activeModuleId) {
            e.preventDefault();
            stepPage(1);
        } else if (e.key === 'Escape') {
            handleEscape();
        }
    });

    window.MaposNotifHub = {
        refresh: function () {
            fetchNotifications(true);
        },
        close: closeAll,
        handleEscape: handleEscape,
        openModule: openModule
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            fetchNotifications(false);
        });
    } else {
        fetchNotifications(false);
    }
})();
