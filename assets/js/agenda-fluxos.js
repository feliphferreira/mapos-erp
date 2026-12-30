(function ($) {
    'use strict';

    if (window.MaposAgendaFluxosInit) {
        return;
    }

    var PX_PER_MIN = 1.8; // 108px por hora
    var DAY_MINUTES = 1440;
    var DAY_HEIGHT = Math.round(DAY_MINUTES * PX_PER_MIN); // 2592px
    var MIN_CARD_COL_PX = 220; // Largura mínima confortável por coluna paralela (estilo app)

    var MESES_PT = [
        'Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho',
        'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'
    ];
    var DIAS_SEMANA_PT = [
        'Domingo', 'Segunda-feira', 'Terça-feira', 'Quarta-feira',
        'Quinta-feira', 'Sexta-feira', 'Sábado'
    ];
    var DIAS_CURTOS_PT = ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'];

    function pad2(n) {
        return n < 10 ? '0' + n : String(n);
    }

    function getTodayYmd() {
        var d = new Date();
        return d.getFullYear() + '-' + pad2(d.getMonth() + 1) + '-' + pad2(d.getDate());
    }

    function hhmmToMin(hm) {
        if (!hm) return 0;
        var p = String(hm).split(':');
        return (parseInt(p[0], 10) || 0) * 60 + (parseInt(p[1], 10) || 0);
    }

    function formatDur(mins) {
        mins = Math.max(0, Math.round(mins));
        var h = Math.floor(mins / 60);
        var m = mins % 60;
        if (h > 0 && m > 0) return h + 'h ' + pad2(m) + 'm';
        if (h > 0) return h + 'h';
        return m + ' min';
    }

    function formatDateHuman(ymd) {
        if (!ymd) return '';
        var p = ymd.split('-');
        var d = new Date(parseInt(p[0], 10), parseInt(p[1], 10) - 1, parseInt(p[2], 10), 12, 0, 0);
        var now = new Date();
        var todayYmd = now.getFullYear() + '-' + pad2(now.getMonth() + 1) + '-' + pad2(now.getDate());
        var mesCurto = MESES_PT[d.getMonth()].slice(0, 3);
        if (ymd === todayYmd) {
            return 'Hoje • ' + parseInt(p[2], 10) + ' ' + mesCurto;
        }
        return DIAS_CURTOS_PT[d.getDay()] + ', ' + parseInt(p[2], 10) + ' ' + mesCurto;
    }

    function addDaysYmd(ymd, delta) {
        var p = ymd.split('-');
        var d = new Date(parseInt(p[0], 10), parseInt(p[1], 10) - 1, parseInt(p[2], 10), 12, 0, 0);
        d.setDate(d.getDate() + delta);
        return d.getFullYear() + '-' + pad2(d.getMonth() + 1) + '-' + pad2(d.getDate());
    }

    function escapeHtml(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function hexToRgba(hex, alpha) {
        var clean = String(hex || '').replace('#', '').trim();
        if (clean.length === 3) {
            clean = clean[0] + clean[0] + clean[1] + clean[1] + clean[2] + clean[2];
        }
        if (!/^[0-9a-fA-F]{6}$/.test(clean)) {
            return 'rgba(14, 165, 233, ' + alpha + ')';
        }
        var r = parseInt(clean.slice(0, 2), 16);
        var g = parseInt(clean.slice(2, 4), 16);
        var b = parseInt(clean.slice(4, 6), 16);
        return 'rgba(' + r + ', ' + g + ', ' + b + ', ' + alpha + ')';
    }

    function toast(msg, type) {
        if (window.showMaposToast) {
            window.showMaposToast(msg, type || 'success', 2800);
        } else {
            alert(msg);
        }
    }

    function refreshCsrfForms() {
        var csrfTokenName = $('meta[name="csrf-token-name"]').attr('content');
        var csrfCookieName = $('meta[name="csrf-cookie-name"]').attr('content');
        if (window.setCsrfTokenInAllForms && csrfTokenName && csrfCookieName) {
            window.setCsrfTokenInAllForms(csrfTokenName, csrfCookieName);
        }
    }

    function assignOverlapColumns(items) {
        var endOf = function (x) {
            return x._layoutEndMin !== undefined ? x._layoutEndMin : x._endMin;
        };

        items.sort(function (a, b) {
            if (a._startMin !== b._startMin) return a._startMin - b._startMin;
            return endOf(b) - endOf(a);
        });

        var clusters = [];
        var currentCluster = [];
        var clusterEnd = -1;

        items.forEach(function (it) {
            if (currentCluster.length === 0 || it._startMin < clusterEnd) {
                currentCluster.push(it);
                clusterEnd = Math.max(clusterEnd, endOf(it));
            } else {
                clusters.push(currentCluster);
                currentCluster = [it];
                clusterEnd = endOf(it);
            }
        });
        if (currentCluster.length > 0) clusters.push(currentCluster);

        clusters.forEach(function (cluster) {
            var colsEnd = [];
            cluster.forEach(function (it) {
                var placed = -1;
                for (var c = 0; c < colsEnd.length; c++) {
                    if (colsEnd[c] <= it._startMin) {
                        placed = c;
                        break;
                    }
                }
                if (placed === -1) {
                    placed = colsEnd.length;
                    colsEnd.push(endOf(it));
                } else {
                    colsEnd[placed] = endOf(it);
                }
                it._colIndex = placed;
            });
            var totalCols = colsEnd.length;
            cluster.forEach(function (it) {
                it._totalCols = totalCols;
            });
        });

        return items;
    }

    function initAgendaWidget() {
        var cfg = window.MAPOS_AGENDA_CONFIG;
        var root = document.getElementById('afRootWidget');
        if (!cfg || !root) return;

        // Move modais para o body para evitar corte de overflow/z-index do Bootstrap 2
        ['#afModalEvento', '#afModalFluxos', '#afModalGoogle', '#afModalDetalheOs', '#afModalDetalheEvento', '#afModalTour'].forEach(function (sel) {
            var el = document.querySelector(sel);
            if (el && el.parentNode !== document.body) {
                document.body.appendChild(el);
            }
        });

        var afModalSavedScrollY = null;

        function lockModalBodyScroll() {
            if (afModalSavedScrollY === null && !document.documentElement.classList.contains('af-modal-open')) {
                afModalSavedScrollY = Math.round(window.pageYOffset || document.documentElement.scrollTop || document.body.scrollTop || 0);
            }
            document.documentElement.classList.add('af-modal-open');
            document.body.classList.add('af-modal-open');
        }

        function syncModalBodyScrollLock() {
            var anyOpen = $('.af-modal.in').length > 0;
            if (anyOpen) {
                lockModalBodyScroll();
                return;
            }
            document.documentElement.classList.remove('af-modal-open');
            document.body.classList.remove('af-modal-open');
            if (afModalSavedScrollY !== null) {
                var targetY = afModalSavedScrollY;
                afModalSavedScrollY = null;
                window.scrollTo(0, targetY);
                requestAnimationFrame(function () {
                    window.scrollTo(0, targetY);
                });
            }
        }

        $('.af-modal')
            .on('show show.bs.modal shown shown.bs.modal', function () {
                hideHoverPopover();
                lockModalBodyScroll();
            })
            .on('hidden hidden.bs.modal', function () {
                syncModalBodyScrollLock();
            });

        var hoverPopoverEl = null;
        var hoverHideTimer = null;
        var hoverActiveAnchor = null;
        var hoverLastPointer = null;
        var lastTouchTs = 0;
        var isProgrammaticDayScroll = false;

        document.addEventListener('touchstart', function () {
            lastTouchTs = Date.now();
            hideHoverPopover();
        }, { passive: true, capture: true });

        function canUseHoverPopover(e) {
            if (Date.now() - lastTouchTs < 800) {
                return false;
            }
            if (e && e.originalEvent && e.originalEvent.sourceCapabilities && e.originalEvent.sourceCapabilities.firesTouchEvents) {
                return false;
            }
            return true;
        }

        function ensureHoverPopover() {
            if (hoverPopoverEl && document.body.contains(hoverPopoverEl)) {
                return hoverPopoverEl;
            }
            hoverPopoverEl = document.getElementById('afHoverPopover');
            if (!hoverPopoverEl) {
                hoverPopoverEl = document.createElement('div');
                hoverPopoverEl.id = 'afHoverPopover';
                hoverPopoverEl.className = 'af-hover-popover';
                hoverPopoverEl.setAttribute('role', 'tooltip');
                hoverPopoverEl.setAttribute('aria-hidden', 'true');
                document.body.appendChild(hoverPopoverEl);
            }
            var themeAttr = String($(root).attr('data-af-theme') || '');
            var isDarkTheme = (themeAttr === 'puredark' || themeAttr === 'darkviolet' || themeAttr === 'darkorange');
            hoverPopoverEl.classList.toggle('is-dark', isDarkTheme);
            return hoverPopoverEl;
        }
        ensureHoverPopover();

        function hideHoverPopover() {
            clearTimeout(hoverHideTimer);
            hoverActiveAnchor = null;
            hoverLastPointer = null;
            if (!hoverPopoverEl) return;
            hoverPopoverEl.classList.remove('is-visible');
            hoverPopoverEl.setAttribute('aria-hidden', 'true');
        }

        function buildHoverPopoverHtml(item) {
            var ext = (item && item.extendedProps) ? item.extendedProps : {};
            var titulo = ext.titulo || (item && item.title) || ext.serie_titulo || 'Agendamento';
            var horaTxt = '';
            if (ext.dia_inteiro || ext.sem_horario) {
                horaTxt = 'Dia inteiro';
            } else if (ext.tipo_rotulo === 'permanencia') {
                horaTxt = (ext.hora_inicio || '') + ' – ' + (ext.hora_fim || '');
            } else if (ext.hora_inicio || ext.hora_fim) {
                horaTxt = (ext.hora_inicio || '') + (ext.hora_fim ? ' – ' + ext.hora_fim : '');
            }

            var statusBadge = '';
            if (ext.concluido) {
                statusBadge = '<span class="af-hp-badge is-done"><i class="bx bx-check"></i> Concluído</span>';
            } else if (ext.tipo_item === 'os') {
                statusBadge = '<span class="af-hp-badge">O.S. #' + escapeHtml(ext.os_id || ext.id || '') + (ext.status_os ? (' • ' + escapeHtml(ext.status_os)) : '') + '</span>';
            } else if (ext.fluxo_nome) {
                statusBadge = '<span class="af-hp-badge">' + escapeHtml(ext.fluxo_nome) + '</span>';
            }

            var descTxt = '';
            if (ext.tipo_item === 'os') {
                descTxt = ext.agendamento_obs || ext.defeito_texto || '';
            } else {
                descTxt = ext.descricao || '';
            }

            var metaLines = [];
            if (ext.tipo_item === 'os') {
                if (ext.cliente_nome) {
                    metaLines.push('<div><strong>Cliente:</strong> ' + escapeHtml(ext.cliente_nome) + '</div>');
                }
                if (ext.tecnico_nome) {
                    metaLines.push('<div><strong>Técnico:</strong> ' + escapeHtml(ext.tecnico_nome) + '</div>');
                }
                if (ext.descricao_produto) {
                    metaLines.push('<div><strong>Aparelho:</strong> ' + escapeHtml(ext.descricao_produto) + '</div>');
                }
            } else {
                if (ext.local_ou_veiculo) {
                    metaLines.push('<div><strong>Local / Veículo:</strong> ' + escapeHtml(ext.local_ou_veiculo) + '</div>');
                }
                if (ext.os_id) {
                    metaLines.push('<div><strong>O.S. #' + escapeHtml(ext.os_id) + ':</strong> ' + escapeHtml(ext.os_cliente || ext.os_status || 'Vinculada') + '</div>');
                }
                if (!descTxt && ext.descricao_produto) {
                    metaLines.push('<div><strong>Aparelho:</strong> ' + escapeHtml(ext.descricao_produto) + '</div>');
                }
            }

            var html = '<div class="af-hp-top">'
                + '<span class="af-hp-time"><i class="bx bx-time-five"></i> ' + escapeHtml(horaTxt || 'Agendamento') + '</span>'
                + statusBadge
                + '</div>'
                + '<div class="af-hp-title">' + escapeHtml(titulo) + '</div>';

            if (descTxt) {
                html += '<div class="af-hp-desc">' + escapeHtml(descTxt) + '</div>';
            } else if (metaLines.length === 0) {
                html += '<div class="af-hp-desc" style="opacity:0.7;">Sem descrição adicional.</div>';
            }

            if (metaLines.length > 0) {
                html += '<div class="af-hp-meta">' + metaLines.join('') + '</div>';
            }

            return html;
        }

        function positionHoverPopover(anchorEl, pointerEvent) {
            if (!hoverPopoverEl || !anchorEl) return;
            var margin = 12;
            var gap = 10;
            var winW = window.innerWidth || document.documentElement.clientWidth || 1280;
            var winH = window.innerHeight || document.documentElement.clientHeight || 800;

            var popRect = hoverPopoverEl.getBoundingClientRect();
            var popW = popRect.width || Math.min(320, winW - margin * 2);
            var popH = popRect.height || 110;

            var rect = anchorEl.getBoundingClientRect();
            var vpEl = document.getElementById('afDayViewport');
            var anchorTop = rect.top;
            var anchorBottom = rect.bottom;
            if (vpEl && vpEl.contains(anchorEl)) {
                var vpRect = vpEl.getBoundingClientRect();
                anchorTop = Math.max(rect.top, vpRect.top);
                anchorBottom = Math.min(rect.bottom, vpRect.bottom);
            }

            var refX = (pointerEvent && typeof pointerEvent.clientX === 'number' && pointerEvent.clientX > 0)
                ? pointerEvent.clientX
                : (rect.left + rect.width / 2);
            var left = Math.round(refX - popW / 2);
            left = Math.max(margin, Math.min(winW - popW - margin, left));

            var top;
            if (anchorTop - gap - popH >= margin) {
                top = Math.round(anchorTop - gap - popH);
            } else if (anchorBottom + gap + popH <= winH - margin) {
                top = Math.round(anchorBottom + gap);
            } else if (pointerEvent && typeof pointerEvent.clientY === 'number' && pointerEvent.clientY > 0) {
                var preferAboveCursor = pointerEvent.clientY - gap - popH;
                top = preferAboveCursor >= margin
                    ? Math.round(preferAboveCursor)
                    : Math.round(Math.min(winH - popH - margin, pointerEvent.clientY + gap));
            } else {
                top = margin;
            }
            top = Math.max(margin, Math.min(winH - popH - margin, top));

            hoverPopoverEl.style.left = left + 'px';
            hoverPopoverEl.style.top = top + 'px';
        }

        function showHoverPopover(anchorEl, item, pointerEvent) {
            if (!canUseHoverPopover(pointerEvent) || !anchorEl || !item) return;
            if ($('.af-modal.in').length > 0) return;
            clearTimeout(hoverHideTimer);
            var pop = ensureHoverPopover();
            var ext = item.extendedProps || {};
            var cor = item.color || ext.cor || ext.fluxo_cor || '#0284c7';
            pop.style.setProperty('--pop-color', cor);
            pop.innerHTML = buildHoverPopoverHtml(item);
            hoverActiveAnchor = anchorEl;
            if (pointerEvent && typeof pointerEvent.clientX === 'number') {
                hoverLastPointer = { clientX: pointerEvent.clientX, clientY: pointerEvent.clientY };
            }
            positionHoverPopover(anchorEl, pointerEvent);
            pop.classList.add('is-visible');
            pop.setAttribute('aria-hidden', 'false');
        }

        function bindHoverPopover($els, getItemFn) {
            $els.off('mouseenter.afHover mousemove.afHover mouseleave.afHover')
                .on('mouseenter.afHover', function (e) {
                    var item = getItemFn(this);
                    if (item) {
                        showHoverPopover(this, item, e);
                    }
                })
                .on('mousemove.afHover', function (e) {
                    if (!canUseHoverPopover(e)) return;
                    if (hoverActiveAnchor === this && hoverPopoverEl && hoverPopoverEl.classList.contains('is-visible')) {
                        hoverLastPointer = { clientX: e.clientX, clientY: e.clientY };
                        positionHoverPopover(this, e);
                    }
                })
                .on('mouseleave.afHover', function () {
                    var self = this;
                    clearTimeout(hoverHideTimer);
                    hoverHideTimer = setTimeout(function () {
                        if (hoverActiveAnchor === self) {
                            hideHoverPopover();
                        }
                    }, 50);
                });
        }

        $(document).on('keydown.afHover', function (e) {
            if (e.key === 'Escape') {
                hideHoverPopover();
            }
        });
        $(window).on('blur.afHover resize.afHover', hideHoverPopover);

        var STATE_PREFIX = 'mapos_af_state_' + (cfg.userId || 0) + '_';
        var STATE_KEY = STATE_PREFIX + (cfg.sessionUid || 'sess');
        var PREFS_KEY = 'mapos_af_prefs_' + (cfg.userId || 0);

        function clearStaleStorageKeys(storageObj) {
            try {
                for (var i = storageObj.length - 1; i >= 0; i--) {
                    var k = storageObj.key(i);
                    if (k && k.indexOf(STATE_PREFIX) === 0 && k !== STATE_KEY) {
                        storageObj.removeItem(k);
                    }
                }
            } catch (e) {}
        }

        function loadSavedSessionState() {
            try {
                clearStaleStorageKeys(localStorage);
                clearStaleStorageKeys(sessionStorage);
                var raw = localStorage.getItem(STATE_KEY);
                if (!raw) {
                    raw = sessionStorage.getItem(STATE_KEY + '_' + (cfg.context || 'painel'));
                }
                if (!raw) return null;
                return JSON.parse(raw);
            } catch (e) {
                return null;
            }
        }

        function loadLocalUserPrefs() {
            try {
                var raw = localStorage.getItem(PREFS_KEY);
                return raw ? JSON.parse(raw) : null;
            } catch (e) {
                return null;
            }
        }

        function sortFluxosByOrderArray(fluxosList, orderIds) {
            var list = Array.isArray(fluxosList) ? fluxosList.slice() : [];
            var ordem = Array.isArray(orderIds) ? orderIds.map(Number).filter(function (v) { return v > 0; }) : [];
            if (!ordem.length || list.length <= 1) {
                return list;
            }
            var posMap = {};
            ordem.forEach(function (id, idx) {
                if (posMap[id] === undefined) {
                    posMap[id] = idx;
                }
            });
            return list.map(function (fl, origIdx) {
                var fid = Number(fl.id);
                return {
                    origIdx: origIdx,
                    pos: posMap[fid] !== undefined ? posMap[fid] : (100000 + origIdx),
                    fluxo: fl
                };
            }).sort(function (a, b) {
                return a.pos !== b.pos ? (a.pos - b.pos) : (a.origIdx - b.origIdx);
            }).map(function (entry) {
                return entry.fluxo;
            });
        }

        var serverPrefs = (cfg.userPrefs && typeof cfg.userPrefs === 'object') ? cfg.userPrefs : null;
        var localPrefs = loadLocalUserPrefs();
        var basePrefs = (serverPrefs && serverPrefs.has_saved) ? serverPrefs : (localPrefs || serverPrefs || {});
        var orderedFluxos = sortFluxosByOrderArray(cfg.fluxos || [], basePrefs.fluxo_ordem || []);

        var savedState = loadSavedSessionState();
        var initialYmd = getTodayYmd();
        var fluxoIdsExistentes = orderedFluxos.map(function (f) { return Number(f.id); });
        var ctxKey = cfg.context || 'painel';
        var savedScrollMap = (savedState && savedState.scrollByContext && typeof savedState.scrollByContext === 'object')
            ? savedState.scrollByContext
            : {};

        function getDefaultSelectedFluxoId() {
            var fluxosList = (typeof state !== 'undefined' && state && Array.isArray(state.fluxos)) ? state.fluxos : orderedFluxos;
            var osFl = fluxosList.filter(function (f) { return f.origem === 'sistema_os'; })[0];
            if (osFl) return Number(osFl.id);
            var defFl = fluxosList.filter(function (f) { return Number(f.visivel_padrao) === 1; })[0];
            if (defFl) return Number(defFl.id);
            return fluxosList.length > 0 ? Number(fluxosList[0].id) : 0;
        }

        var savedOrderIds = Array.isArray(basePrefs.fluxo_ordem)
            ? basePrefs.fluxo_ordem.map(Number).filter(function (id) { return fluxoIdsExistentes.indexOf(id) !== -1; })
            : [];

        var initialFluxoId = 0;
        if (savedState && savedState.selectedFluxoId && fluxoIdsExistentes.indexOf(Number(savedState.selectedFluxoId)) !== -1) {
            initialFluxoId = Number(savedState.selectedFluxoId);
        } else if (savedState && Array.isArray(savedState.selectedFluxoIds) && savedState.selectedFluxoIds.length > 0) {
            var validLegacy = savedState.selectedFluxoIds.map(Number).filter(function (id) {
                return fluxoIdsExistentes.indexOf(id) !== -1;
            });
            initialFluxoId = validLegacy.length > 0 ? validLegacy[0] : getDefaultSelectedFluxoId();
        } else if (savedOrderIds.length > 0 && orderedFluxos.length > 0) {
            initialFluxoId = Number(orderedFluxos[0].id);
        } else if (basePrefs && basePrefs.selected_fluxo_id && fluxoIdsExistentes.indexOf(Number(basePrefs.selected_fluxo_id)) !== -1) {
            initialFluxoId = Number(basePrefs.selected_fluxo_id);
        } else {
            initialFluxoId = getDefaultSelectedFluxoId();
        }

        var initialViewMode = (savedState && (savedState.viewMode === 'dia' || savedState.viewMode === 'mes'))
            ? savedState.viewMode
            : ((basePrefs && basePrefs.view_mode === 'mes') ? 'mes' : 'dia');
        var initialStatusOs = (savedState && typeof savedState.statusOs === 'string')
            ? savedState.statusOs
            : ((basePrefs && typeof basePrefs.status_os === 'string') ? basePrefs.status_os : '');
        var initialTecnicoId = (savedState && savedState.tecnicoId !== undefined)
            ? String(savedState.tecnicoId || '0')
            : ((basePrefs && basePrefs.tecnico_id !== undefined) ? String(basePrefs.tecnico_id || '0') : '0');
        var defaultScrollLock = (ctxKey === 'painel');
        var initialScrollLocked = (ctxKey === 'painel')
            ? true
            : ((savedState && typeof savedState.scrollLocked === 'boolean') ? savedState.scrollLocked : defaultScrollLock);
        var initialLiveLock = (ctxKey === 'painel')
            ? true
            : ((savedState && typeof savedState.liveLock === 'boolean')
                ? savedState.liveLock
                : ((basePrefs && typeof basePrefs.live_lock === 'boolean') ? basePrefs.live_lock : false));

        var state = {
            viewMode: initialViewMode,
            selectedDate: (savedState && savedState.selectedDate) ? savedState.selectedDate : initialYmd,
            monthYear: (savedState && savedState.monthYear) ? Number(savedState.monthYear) : parseInt(initialYmd.slice(0, 4), 10),
            monthIndex: (savedState && typeof savedState.monthIndex === 'number') ? savedState.monthIndex : (parseInt(initialYmd.slice(5, 7), 10) - 1),
            monthItems: [],
            monthReqSeq: 0,
            fluxos: orderedFluxos,
            fluxoOrdemCustom: savedOrderIds,
            selectedFluxoId: initialFluxoId,
            statusOs: initialStatusOs,
            tecnicoId: initialTecnicoId,
            dayItems: [],
            stageHeight: 0,
            liveLock: initialLiveLock,
            scrollLocked: initialScrollLocked,
            miniCalYear: parseInt(initialYmd.slice(0, 4), 10),
            miniCalMonth: parseInt(initialYmd.slice(5, 7), 10) - 1,
            pendingDayScrollTop: (savedState && typeof savedState.dayScrollTop === 'number') ? savedState.dayScrollTop : null,
            pendingPageScrollY: (typeof savedScrollMap[ctxKey] === 'number') ? savedScrollMap[ctxKey] : null,
            scrollByContext: savedScrollMap,
            expandedItemIds: {},
            minuteScale: [],
            yAtMinute: [],
            currentOsExt: null,
            currentEvExt: null
        };

        $('#afFilterStatusOs').val(state.statusOs);
        $('#afFilterTecnicoOs').val(state.tecnicoId);

        var prefsSyncTimer = null;
        function buildPersistentPrefsPayload() {
            var ordemIds = (Array.isArray(state.fluxoOrdemCustom) && state.fluxoOrdemCustom.length > 0)
                ? state.fluxoOrdemCustom.slice()
                : state.fluxos.map(function (f) { return Number(f.id); }).filter(function (v) { return v > 0; });
            return {
                fluxo_ordem: ordemIds,
                view_mode: state.viewMode === 'dia' ? 'dia' : 'mes',
                selected_fluxo_id: Number(state.selectedFluxoId || 0) || null,
                status_os: String(state.statusOs || ''),
                tecnico_id: Number(state.tecnicoId || 0),
                live_lock: !!state.liveLock
            };
        }

        function saveUserPrefsToServer(immediate) {
            if (!cfg.urls || !cfg.urls.salvarPreferencias) return;
            clearTimeout(prefsSyncTimer);
            var sendNow = function () {
                var p = buildPersistentPrefsPayload();
                $.ajax({
                    type: 'POST',
                    url: cfg.urls.salvarPreferencias,
                    dataType: 'json',
                    data: {
                        fluxo_ordem: JSON.stringify(p.fluxo_ordem),
                        view_mode: p.view_mode,
                        selected_fluxo_id: p.selected_fluxo_id ? String(p.selected_fluxo_id) : '0',
                        status_os: p.status_os,
                        tecnico_id: String(p.tecnico_id || 0),
                        live_lock: p.live_lock ? '1' : '0'
                    }
                });
            };
            if (immediate) {
                sendNow();
            } else {
                prefsSyncTimer = setTimeout(sendNow, 260);
            }
        }

        function persistSessionState(opts) {
            opts = opts || {};
            try {
                var vpEl = document.getElementById('afDayViewport');
                state.scrollByContext[ctxKey] = Math.round(window.pageYOffset || document.documentElement.scrollTop || 0);
                var payload = {
                    viewMode: state.viewMode,
                    selectedDate: state.selectedDate,
                    monthYear: state.monthYear,
                    monthIndex: state.monthIndex,
                    selectedFluxoId: Number(state.selectedFluxoId || 0),
                    statusOs: state.statusOs,
                    tecnicoId: state.tecnicoId,
                    liveLock: state.liveLock,
                    scrollLocked: state.scrollLocked,
                    dayScrollTop: vpEl ? Math.round(vpEl.scrollTop) : (state.pendingDayScrollTop || 0),
                    scrollByContext: state.scrollByContext
                };
                localStorage.setItem(STATE_KEY, JSON.stringify(payload));
                localStorage.setItem(PREFS_KEY, JSON.stringify(buildPersistentPrefsPayload()));
            } catch (e) {}
            if (!opts.skipServer) {
                saveUserPrefsToServer(!!opts.immediateServer);
            }
        }

        var pageScrollTimer = null;
        window.addEventListener('scroll', function () {
            if (document.documentElement.classList.contains('af-modal-open')) {
                return;
            }
            clearTimeout(pageScrollTimer);
            pageScrollTimer = setTimeout(function () {
                persistSessionState({ skipServer: true });
            }, 90);
        }, { passive: true });
        window.addEventListener('pagehide', function () {
            persistSessionState({ skipServer: true });
        });
        window.addEventListener('beforeunload', function () {
            persistSessionState({ skipServer: true });
        });

        // Sincroniza configurações e ordem das pílulas entre abas abertas
        window.addEventListener('storage', function (e) {
            if (!e || !e.newValue) return;
            if (e.key === PREFS_KEY) {
                try {
                    var extPrefs = JSON.parse(e.newValue);
                    if (extPrefs && Array.isArray(extPrefs.fluxo_ordem) && extPrefs.fluxo_ordem.length > 0) {
                        state.fluxoOrdemCustom = extPrefs.fluxo_ordem.map(Number).filter(function (v) { return v > 0; });
                        state.fluxos = sortFluxosByOrderArray(state.fluxos, state.fluxoOrdemCustom);
                        renderFluxoChips();
                    }
                } catch (errP) {}
                return;
            }
            if (e.key !== STATE_KEY) return;
            try {
                var extState = JSON.parse(e.newValue);
                if (!extState) return;
                var changed = false;
                if (extState.selectedFluxoId && Number(extState.selectedFluxoId) !== Number(state.selectedFluxoId)) {
                    if (state.fluxos.some(function (f) { return Number(f.id) === Number(extState.selectedFluxoId); })) {
                        state.selectedFluxoId = Number(extState.selectedFluxoId);
                        changed = true;
                    }
                }
                if (typeof extState.statusOs === 'string' && extState.statusOs !== state.statusOs) {
                    state.statusOs = extState.statusOs;
                    $('#afFilterStatusOs').val(state.statusOs);
                    changed = true;
                }
                if (extState.tecnicoId !== undefined && String(extState.tecnicoId) !== String(state.tecnicoId)) {
                    state.tecnicoId = String(extState.tecnicoId || '0');
                    $('#afFilterTecnicoOs').val(state.tecnicoId);
                    changed = true;
                }
                if (typeof extState.liveLock === 'boolean' && extState.liveLock !== state.liveLock) {
                    state.liveLock = extState.liveLock;
                    refreshLivePill();
                }
                if (extState.viewMode && (extState.viewMode === 'dia' || extState.viewMode === 'mes')) {
                    if (extState.viewMode !== state.viewMode || (extState.selectedDate && extState.selectedDate !== state.selectedDate) || (typeof extState.monthIndex === 'number' && (extState.monthIndex !== state.monthIndex || extState.monthYear !== state.monthYear))) {
                        state.selectedDate = extState.selectedDate || state.selectedDate;
                        if (extState.monthYear) state.monthYear = Number(extState.monthYear);
                        if (typeof extState.monthIndex === 'number') state.monthIndex = extState.monthIndex;
                        renderFluxoChips();
                        setMode(extState.viewMode, state.selectedDate, { preserveLiveLock: true, skipPersist: true });
                        return;
                    }
                }
                if (changed) {
                    renderFluxoChips();
                    reloadActiveView();
                }
            } catch (err) {}
        });

        // Popula grade 1..31 da recorrência mensal
        var monthGridHtml = '';
        for (var d = 1; d <= 31; d++) {
            monthGridHtml += '<button type="button" class="af-mday-btn" data-m="' + d + '">' + d + '</button>';
        }
        $('#afEvMonthdayGrid').html(monthGridHtml);

        function getActiveFluxo() {
            return state.fluxos.filter(function (f) {
                return Number(f.id) === Number(state.selectedFluxoId);
            })[0] || state.fluxos[0] || null;
        }

        function isOsFlowSelected() {
            var active = getActiveFluxo();
            return !!(active && active.origem === 'sistema_os');
        }

        function renderFluxoChips() {
            var html = '';
            var totalFluxos = state.fluxos.length;
            state.fluxos.forEach(function (f, idx) {
                var fid = Number(f.id);
                var sel = Number(state.selectedFluxoId) === fid;
                var tipoTag = f.origem === 'sistema_os'
                    ? 'Geral + O.S.'
                    : (f.tipo_rotulo === 'permanencia' ? 'Chegada/Saída' : 'Horário');
                html += '<button type="button" class="af-fluxo-chip ' + (sel ? 'is-selected' : '') + '" '
                    + 'data-fluxo-id="' + fid + '" style="--chip-color:' + escapeHtml(f.cor) + ';" aria-pressed="' + (sel ? 'true' : 'false') + '">'
                    + (totalFluxos > 1 ? '<span class="af-chip-grip" title="Arrastar para reordenar"><i class="bx bx-grid-vertical"></i></span>' : '')
                    + '<span class="af-dot" style="background:' + escapeHtml(f.cor) + ';"></span>'
                    + '<i class="bx ' + escapeHtml(f.icone || 'bx-calendar-event') + '"></i>'
                    + '<span>' + escapeHtml(f.nome) + '</span>'
                    + (idx === 0 && totalFluxos > 1 ? '<span class="af-chip-pin" title="Fluxo inicial padrão"><i class="bx bxs-pin"></i></span>' : '')
                    + '<span class="af-fluxo-chip-tag">' + tipoTag + '</span>'
                    + '<span class="af-chip-check"><i class="bx bx-check"></i></span>'
                    + '</button>';
            });
            $('#afFluxoChipsContainer').html(html);
            $('#afOsFiltersContainer').toggle(isOsFlowSelected());
        }

        function captureMonthStageHeight() {
            var mesEl = document.getElementById('afMesContainer');
            if (!mesEl || state.viewMode !== 'mes') return;
            var h = Math.round(mesEl.getBoundingClientRect().height);
            if (h > 240) {
                state.stageHeight = h;
                var diaEl = document.getElementById('afDiaContainer');
                if (diaEl) {
                    diaEl.style.height = h + 'px';
                    diaEl.style.flex = '0 0 auto';
                }
            }
        }

        function resolveDayStageHeight() {
            var minSafe = cfg.context === 'modulo' ? 520 : 450;
            if (cfg.context === 'modulo') {
                return Math.max(minSafe, Math.min(720, Math.round(window.innerHeight * 0.68)));
            }

            var painelGrid = root.closest('.af-painel-grid');
            if (painelGrid && window.innerWidth >= 1120) {
                var widgetContent = root.parentElement;
                var tbEl = root.querySelector('.af-toolbar');
                var fbEl = root.querySelector('.af-fluxos-bar');
                if (widgetContent) {
                    var cs = window.getComputedStyle(widgetContent);
                    var padV = (parseFloat(cs.paddingTop) || 0) + (parseFloat(cs.paddingBottom) || 0);
                    var tbH = tbEl ? (tbEl.getBoundingClientRect().height + (parseFloat(window.getComputedStyle(tbEl).marginBottom) || 0)) : 0;
                    var fbH = fbEl ? (fbEl.getBoundingClientRect().height + (parseFloat(window.getComputedStyle(fbEl).marginBottom) || 0)) : 0;
                    var avail = Math.round(widgetContent.clientHeight - padV - tbH - fbH);
                    if (avail >= minSafe) {
                        return avail;
                    }
                }
                return Math.max(minSafe, state.stageHeight || 480);
            }

            return Math.max(minSafe, Math.min(580, Math.round(window.innerHeight * 0.62)));
        }
        // ======================== VISÃO MENSAL COMPACTA (QUADRADINHOS + PONTOS) ========================
        function getMonthGridCells(year, monthIdx) {
            var firstDay = new Date(year, monthIdx, 1, 12, 0, 0);
            var startOffset = firstDay.getDay();
            var daysInMonth = new Date(year, monthIdx + 1, 0, 12, 0, 0).getDate();
            var totalCells = Math.ceil((startOffset + daysInMonth) / 7) * 7;
            var cells = [];
            for (var i = 0; i < totalCells; i++) {
                var dt = new Date(year, monthIdx, 1 - startOffset + i, 12, 0, 0);
                var ymd = dt.getFullYear() + '-' + pad2(dt.getMonth() + 1) + '-' + pad2(dt.getDate());
                cells.push({
                    ymd: ymd,
                    dayNum: dt.getDate(),
                    isOutside: dt.getMonth() !== monthIdx
                });
            }
            return cells;
        }

        function renderMonthGrid() {
            var year = state.monthYear;
            var monthIdx = state.monthIndex;
            $('#afMonthTitleLabel').text(MESES_PT[monthIdx] + ' de ' + year);

            var cells = getMonthGridCells(year, monthIdx);
            if (!cells.length) return;

            var gridStart = cells[0].ymd;
            var gridEnd = cells[cells.length - 1].ymd;
            var monthPrefix = year + '-' + pad2(monthIdx + 1);
            var itemsByDay = {};
            cells.forEach(function (c) {
                itemsByDay[c.ymd] = [];
            });

            var sideItems = [];
            (state.monthItems || []).forEach(function (it) {
                var ext = it.extendedProps || {};
                var dIni = ext.data_inicio || (it.start ? String(it.start).slice(0, 10) : '');
                var dFim = ext.data_fim || dIni;
                if (!dIni) return;
                if (dFim < dIni) dFim = dIni;

                if (dFim >= monthPrefix + '-01' && dIni <= monthPrefix + '-31') {
                    sideItems.push(it);
                }

                if (dFim < gridStart || dIni > gridEnd) return;
                var cur = dIni < gridStart ? gridStart : dIni;
                var lim = dFim > gridEnd ? gridEnd : dFim;
                var guard = 0;
                while (cur && cur <= lim && guard < 45) {
                    if (itemsByDay[cur]) {
                        itemsByDay[cur].push(it);
                    }
                    cur = addDaysYmd(cur, 1);
                    guard++;
                }
            });

            var todayYmd = getTodayYmd();
            var gridHtml = '';

            cells.forEach(function (cell) {
                var list = itemsByDay[cell.ymd] || [];
                var cls = 'af-month-cell';
                if (cell.isOutside) cls += ' is-outside';
                if (cell.ymd === todayYmd) cls += ' is-today';
                if (list.length > 0) cls += ' has-events';

                var dotsHtml = '';
                if (list.length > 0 && list.length <= 4) {
                    list.forEach(function (it) {
                        var ext = it.extendedProps || {};
                        var cor = it.color || ext.cor || '#0284c7';
                        dotsHtml += '<span class="af-cell-dot" style="background:' + escapeHtml(cor) + ';"></span>';
                    });
                } else if (list.length > 4) {
                    var chosenColors = [];
                    var seenColors = {};
                    list.forEach(function (it) {
                        if (chosenColors.length >= 3) return;
                        var ext = it.extendedProps || {};
                        var cor = it.color || ext.cor || '#0284c7';
                        if (!seenColors[cor]) {
                            seenColors[cor] = true;
                            chosenColors.push(cor);
                        }
                    });
                    list.forEach(function (it) {
                        if (chosenColors.length >= 3) return;
                        var ext = it.extendedProps || {};
                        var cor = it.color || ext.cor || '#0284c7';
                        chosenColors.push(cor);
                    });
                    chosenColors.forEach(function (c) {
                        dotsHtml += '<span class="af-cell-dot" style="background:' + escapeHtml(c) + ';"></span>';
                    });
                    dotsHtml += '<span class="af-cell-more">+' + (list.length - chosenColors.length) + '</span>';
                }

                var brDate = cell.ymd.split('-').reverse().join('/');
                var tip = brDate + ' — ';
                if (list.length === 0) {
                    tip += 'Sem agendamentos (clique para abrir o Fluxo Diário)';
                } else {
                    var resumo = list.slice(0, 3).map(function (it) { return it.title; }).join(' | ');
                    if (list.length > 3) resumo += ' (+' + (list.length - 3) + ')';
                    tip += list.length + ' item(ns): ' + resumo + ' • Clique para abrir o Fluxo Diário';
                }

                gridHtml += '<button type="button" class="' + cls + '" data-ymd="' + cell.ymd + '" title="' + escapeHtml(tip) + '" role="gridcell">'
                    + '<span class="af-cell-num">' + cell.dayNum + '</span>'
                    + '<span class="af-cell-dots">' + dotsHtml + '</span>'
                    + '</button>';
            });

            $('#afMonthGrid').html(gridHtml);

            // Legenda compacta abaixo dos quadrados
            var fluxoTotals = {};
            sideItems.forEach(function (it) {
                var ext = it.extendedProps || {};
                var fname = ext.fluxo_nome || 'Agenda';
                var fcor = ext.fluxo_cor || it.color || '#0284c7';
                if (!fluxoTotals[fname]) {
                    fluxoTotals[fname] = { nome: fname, cor: fcor, count: 0 };
                }
                fluxoTotals[fname].count++;
            });

            var legendHtml = '';
            Object.keys(fluxoTotals).slice(0, 4).forEach(function (k) {
                var info = fluxoTotals[k];
                legendHtml += '<span class="af-legend-item">'
                    + '<span class="af-legend-dot" style="background:' + escapeHtml(info.cor) + ';"></span>'
                    + '<span>' + escapeHtml(info.nome) + ': ' + info.count + '</span>'
                    + '</span>';
            });
            legendHtml += '<span class="af-legend-item">Toque em um dia para abrir o Fluxo Diário</span>';
            $('#afMonthLegend').html(legendHtml);

            // Painel lateral do mês
            $('#afMonthSideCount').text(sideItems.length);
            var sideMap = {};
            var sideHtml = '';
            if (sideItems.length === 0) {
                sideHtml = '<div class="af-side-empty">'
                    + '<i class="bx bx-calendar-check"></i>'
                    + '<div>Nenhum agendamento neste mês para os fluxos ativos.</div>'
                    + (cfg.permissoes.editarAgenda
                        ? '<button type="button" class="button btn btn-mini btn-success af-tb-btn" id="afSideEmptyAddBtn">'
                          + '<span class="button__icon"><i class="bx bx-plus-circle"></i></span>'
                          + '<span class="button__text2">Novo Agendamento</span>'
                          + '</button>'
                        : '')
                    + '</div>';
            } else {
                sideItems.slice(0, 80).forEach(function (it, idx) {
                    var ext = it.extendedProps || {};
                    var cor = it.color || ext.cor || '#0284c7';
                    var dIniBr = (ext.data_inicio || '').split('-').reverse().slice(0, 2).join('/');
                    var horaTxt = (ext.sem_horario || ext.dia_inteiro)
                        ? 'Sem hora'
                        : ((ext.hora_inicio || '') + (ext.hora_fim ? '–' + ext.hora_fim : ''));
                    sideMap[idx] = it;
                    sideHtml += '<button type="button" class="af-side-item" data-side-idx="' + idx + '" style="--side-color:' + escapeHtml(cor) + ';">'
                        + '<span class="af-side-item-top"><span>' + escapeHtml(dIniBr + (horaTxt ? ' • ' + horaTxt : '')) + '</span><span>' + escapeHtml(ext.fluxo_nome || '') + '</span></span>'
                        + '<span class="af-side-item-title">' + escapeHtml(it.title) + '</span>'
                        + '</button>';
                });
            }
            $('#afMonthSideList').html(sideHtml);
            $('#afSideEmptyAddBtn').off('click').on('click', function () {
                var targetDate = state.monthYear + '-' + pad2(state.monthIndex + 1) + '-01';
                var today = getTodayYmd();
                if (today.slice(0, 7) === targetDate.slice(0, 7)) {
                    targetDate = today;
                }
                openEventModal({
                    data_inicio: targetDate,
                    data_fim: targetDate,
                    hora_inicio: '09:00',
                    hora_fim: '11:00'
                });
            });
            $('#afMonthSideList .af-side-item').off('click').on('click', function () {
                hideHoverPopover();
                var idx = parseInt($(this).attr('data-side-idx'), 10);
                var item = sideMap[idx];
                if (item) handleItemClick(item.extendedProps || {}, item.title);
            });
            bindHoverPopover($('#afMonthSideList .af-side-item'), function (el) {
                var idx = parseInt($(el).attr('data-side-idx'), 10);
                return sideMap[idx] || null;
            });

            captureMonthStageHeight();
            requestAnimationFrame(captureMonthStageHeight);
        }

        function loadAndRenderMonth() {
            var cells = getMonthGridCells(state.monthYear, state.monthIndex);
            if (!cells.length) return;
            renderMonthGrid();

            var reqId = ++state.monthReqSeq;
            var qs = new URLSearchParams({
                start: cells[0].ymd,
                end: cells[cells.length - 1].ymd,
                inclusivo: '1',
                fluxo_ids_present: '1',
                fluxo_ids: String(state.selectedFluxoId || ''),
                status_os: state.statusOs,
                tecnico_id: state.tecnicoId
            });

            fetch(cfg.urls.eventos + '?' + qs.toString(), { credentials: 'same-origin' })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (reqId !== state.monthReqSeq) return;
                    state.monthItems = Array.isArray(data) ? data : [];
                    renderMonthGrid();
                })
                .catch(function () {
                    if (reqId !== state.monthReqSeq) return;
                    toast('Falha ao carregar agendamentos do mês.', 'error');
                });
        }

        $(document).on('click', '#afMonthGrid .af-month-cell[data-ymd]', function () {
            var ymd = $(this).attr('data-ymd');
            if (ymd) {
                setMode('dia', ymd);
            }
        });

        $('#afBtnPrevMonth').on('click', function () {
            state.monthIndex--;
            if (state.monthIndex < 0) {
                state.monthIndex = 11;
                state.monthYear--;
            }
            loadAndRenderMonth();
            persistSessionState();
        });

        $('#afBtnNextMonth').on('click', function () {
            state.monthIndex++;
            if (state.monthIndex > 11) {
                state.monthIndex = 0;
                state.monthYear++;
            }
            loadAndRenderMonth();
            persistSessionState();
        });

        $('#afBtnMonthToday').on('click', function () {
            var hoje = getTodayYmd();
            state.monthYear = parseInt(hoje.slice(0, 4), 10);
            state.monthIndex = parseInt(hoje.slice(5, 7), 10) - 1;
            loadAndRenderMonth();
            persistSessionState();
        });

        function reloadActiveView() {
            if (state.viewMode === 'mes') {
                loadAndRenderMonth();
            } else {
                loadAndRenderDay(state.liveLock);
            }
        }

        function setMode(mode, dateStr, opts) {
            opts = opts || {};
            if (mode === 'dia') {
                if (state.viewMode === 'mes') {
                    captureMonthStageHeight();
                }
                state.viewMode = 'dia';
                $('.af-seg-btn[data-af-mode]').removeClass('is-active');
                $('.af-seg-btn[data-af-mode="dia"]').addClass('is-active');

                state.selectedDate = dateStr || state.selectedDate || getTodayYmd();
                $('#afSelectedDateInput').val(state.selectedDate);
                $('#afSelectedDateHuman').text(formatDateHuman(state.selectedDate));
                if (!opts.preserveLiveLock) {
                    state.liveLock = (state.selectedDate === getTodayYmd());
                }

                $('#afMesContainer').hide();
                var diaEl = document.getElementById('afDiaContainer');
                var resolvedH = resolveDayStageHeight();
                state.stageHeight = resolvedH;
                if (diaEl) {
                    diaEl.style.height = resolvedH + 'px';
                    diaEl.style.flex = '0 0 auto';
                    diaEl.style.display = 'flex';
                }

                var shouldScrollToLive = opts.preserveScroll ? state.liveLock : true;
                renderDailyTimeline(shouldScrollToLive);
                requestAnimationFrame(function () {
                    updateNowLine(shouldScrollToLive);
                    if (opts.preserveScroll && !state.liveLock && state.pendingDayScrollTop !== null) {
                        var vpRestore = document.getElementById('afDayViewport');
                        if (vpRestore) {
                            vpRestore.scrollTop = state.pendingDayScrollTop;
                        }
                    }
                });
                loadAndRenderDay(shouldScrollToLive, opts.preserveScroll);
                if (!opts.skipPersist) {
                    persistSessionState();
                }
            } else {
                state.viewMode = 'mes';
                $('.af-seg-btn[data-af-mode]').removeClass('is-active');
                $('.af-seg-btn[data-af-mode="mes"]').addClass('is-active');

                if (dateStr) {
                    state.monthYear = parseInt(dateStr.slice(0, 4), 10);
                    state.monthIndex = parseInt(dateStr.slice(5, 7), 10) - 1;
                } else if (state.selectedDate && !opts.skipMonthSync) {
                    state.monthYear = parseInt(state.selectedDate.slice(0, 4), 10);
                    state.monthIndex = parseInt(state.selectedDate.slice(5, 7), 10) - 1;
                }
                $('#afDiaContainer').hide();
                $('#afMesContainer').css('display', 'flex');
                loadAndRenderMonth();
                if (!opts.skipPersist) {
                    persistSessionState();
                }
            }
        }

        function loadAndRenderDay(scrollToLive, isRestore) {
            var ymd = state.selectedDate;
            $('#afSelectedDateInput').val(ymd);
            $('#afSelectedDateHuman').text(formatDateHuman(ymd));

            var qs = new URLSearchParams({
                start: ymd,
                end: ymd,
                inclusivo: '1',
                fluxo_ids_present: '1',
                fluxo_ids: String(state.selectedFluxoId || ''),
                status_os: state.statusOs,
                tecnico_id: state.tecnicoId
            });

            fetch(cfg.urls.eventos + '?' + qs.toString(), { credentials: 'same-origin' })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    state.dayItems = Array.isArray(data) ? data : [];
                    renderDailyTimeline(scrollToLive);
                    if (isRestore && !state.liveLock && state.pendingDayScrollTop !== null) {
                        var vpRestore = document.getElementById('afDayViewport');
                        if (vpRestore) {
                            vpRestore.scrollTop = state.pendingDayScrollTop;
                        }
                        state.pendingDayScrollTop = null;
                    }
                })
                .catch(function () {
                    toast('Falha ao carregar o fluxo do dia.', 'error');
                });
        }

        function resetTimelineAxis() {
            state.minuteScale = new Array(DAY_MINUTES);
            state.yAtMinute = new Array(DAY_MINUTES + 1);
            var acc = 0;
            state.yAtMinute[0] = 0;
            for (var m = 0; m < DAY_MINUTES; m++) {
                state.minuteScale[m] = PX_PER_MIN;
                acc += PX_PER_MIN;
                state.yAtMinute[m + 1] = acc;
            }
        }

        function rebuildYAtMinute() {
            var acc = 0;
            state.yAtMinute[0] = 0;
            for (var m = 0; m < DAY_MINUTES; m++) {
                acc += state.minuteScale[m];
                state.yAtMinute[m + 1] = acc;
            }
        }

        function minuteToY(minFloat) {
            if (!state.yAtMinute || state.yAtMinute.length < DAY_MINUTES + 1) {
                return Math.round(minFloat * PX_PER_MIN);
            }
            var clamped = Math.max(0, Math.min(DAY_MINUTES, minFloat));
            var lo = Math.floor(clamped);
            var frac = clamped - lo;
            var base = state.yAtMinute[lo] || 0;
            var step = lo < DAY_MINUTES ? (state.minuteScale[lo] || PX_PER_MIN) : 0;
            return base + frac * step;
        }

        function yToMinute(yPx) {
            if (!state.yAtMinute || state.yAtMinute.length < DAY_MINUTES + 1) {
                return Math.max(0, Math.min(DAY_MINUTES, yPx / PX_PER_MIN));
            }
            var totalH = state.yAtMinute[DAY_MINUTES] || DAY_HEIGHT;
            var y = Math.max(0, Math.min(totalH, yPx));
            var lo = 0;
            var hi = DAY_MINUTES;
            while (lo < hi) {
                var mid = (lo + hi + 1) >> 1;
                if (state.yAtMinute[mid] <= y) {
                    lo = mid;
                } else {
                    hi = mid - 1;
                }
            }
            if (lo >= DAY_MINUTES) return DAY_MINUTES;
            var span = state.minuteScale[lo] || PX_PER_MIN;
            return lo + Math.min(1, Math.max(0, (y - state.yAtMinute[lo]) / span));
        }

        function buildGutterAndGrid() {
            resetTimelineAxis();
            var labelsHtml = '';
            var linesHtml = '';
            for (var h = 0; h <= 24; h++) {
                var minMark = h * 60;
                var topPx = Math.round(minuteToY(minMark));
                var labelTxt = (h < 24 ? pad2(h) : '24') + ':00';
                labelsHtml += '<div class="af-hour-label" data-hour="' + h + '" data-min="' + minMark + '" style="top:' + topPx + 'px;">' + labelTxt + '</div>';
                linesHtml += '<div class="af-grid-line-hour" data-min="' + minMark + '" style="top:' + topPx + 'px;"></div>';
                if (h < 24) {
                    var halfMin = minMark + 30;
                    var halfPx = Math.round(minuteToY(halfMin));
                    linesHtml += '<div class="af-grid-line-half" data-min="' + halfMin + '" style="top:' + halfPx + 'px;"></div>';
                }
            }
            $('#afTimeGutter').css('height', DAY_HEIGHT + 'px');
            $('#afHourLabels').html(labelsHtml);
            $('#afLanesArea').css('height', DAY_HEIGHT + 'px');
            $('#afGridLines').html(linesHtml);
        }

        function recomputeTimelineLayout() {
            var canvasEl = document.getElementById('afDayCanvas');
            var lanesEl = document.getElementById('afLanesColumns');
            if (!lanesEl) return;

            resetTimelineAxis();

            var expandedNodes = lanesEl.querySelectorAll('.af-event-bar.is-expanded');
            if (expandedNodes.length > 0) {
                if (canvasEl) canvasEl.classList.add('is-measuring-layout');
                var entries = [];
                for (var i = 0; i < expandedNodes.length; i++) {
                    var barEl = expandedNodes[i];
                    var sMin = Math.max(0, Math.min(DAY_MINUTES - 1, parseInt(barEl.getAttribute('data-start-min'), 10) || 0));
                    var eMin = Math.max(sMin + 1, Math.min(DAY_MINUTES, parseInt(barEl.getAttribute('data-end-min'), 10) || (sMin + 30)));
                    barEl.classList.add('is-measuring');
                    entries.push({ el: barEl, sMin: sMin, eMin: eMin, span: eMin - sMin, neededH: 0 });
                }
                entries.forEach(function (entry) {
                    entry.neededH = Math.max(40, Math.ceil(entry.el.scrollHeight) + 6);
                });
                entries.forEach(function (entry) {
                    entry.el.classList.remove('is-measuring');
                });
                if (canvasEl) canvasEl.classList.remove('is-measuring-layout');

                // Processa dos menores intervalos para os maiores para evitar excesso de estiramento
                entries.sort(function (a, b) {
                    if (a.span !== b.span) return a.span - b.span;
                    return a.sMin - b.sMin;
                });

                entries.forEach(function (entry) {
                    var curH = state.yAtMinute[entry.eMin] - state.yAtMinute[entry.sMin];
                    if (entry.neededH > curH) {
                        var extra = entry.neededH - curH;
                        var deltaPerMin = extra / entry.span;
                        for (var m = entry.sMin; m < entry.eMin; m++) {
                            state.minuteScale[m] += deltaPerMin;
                        }
                        rebuildYAtMinute();
                    }
                });
            }

            var totalH = Math.round(state.yAtMinute[DAY_MINUTES] || DAY_HEIGHT);
            $('#afTimeGutter').css('height', totalH + 'px');
            $('#afLanesArea').css('height', totalH + 'px');

            $('#afHourLabels .af-hour-label[data-min]').each(function () {
                var min = parseInt($(this).attr('data-min'), 10) || 0;
                this.style.top = Math.round(minuteToY(min)) + 'px';
            });
            $('#afGridLines .af-grid-line-hour[data-min], #afGridLines .af-grid-line-half[data-min]').each(function () {
                var min = parseInt($(this).attr('data-min'), 10) || 0;
                this.style.top = Math.round(minuteToY(min)) + 'px';
            });

            var allBars = lanesEl.querySelectorAll('.af-event-bar');
            for (var b = 0; b < allBars.length; b++) {
                var bEl = allBars[b];
                var bStart = Math.max(0, Math.min(DAY_MINUTES - 1, parseInt(bEl.getAttribute('data-start-min'), 10) || 0));
                var bEnd = Math.max(bStart + 1, Math.min(DAY_MINUTES, parseInt(bEl.getAttribute('data-end-min'), 10) || (bStart + 30)));
                var yTop = Math.round(state.yAtMinute[bStart]);
                var yBot = Math.round(state.yAtMinute[bEnd]);
                bEl.style.top = yTop + 'px';
                bEl.style.height = Math.max(40, yBot - yTop) + 'px';
            }

            updateNowLine(false);
        }

        function getLanesDefinition() {
            var active = getActiveFluxo();
            if (!active) {
                return [{ id: 0, nome: 'Nenhum fluxo selecionado', cor: '#94a3b8', icone: 'bx-info-circle', tipo_rotulo: 'padrao', origem: 'manual', unified: false }];
            }
            return [{
                id: Number(active.id),
                nome: active.nome,
                cor: active.cor,
                icone: active.icone,
                tipo_rotulo: active.tipo_rotulo,
                origem: active.origem,
                unified: false
            }];
        }

        function syncDayHorizontalScrollHint() {
            var vp = document.getElementById('afDayViewport');
            var $hint = $('#afHScrollHint');
            if (!vp || !$hint.length) return;
            var hasHScroll = (vp.scrollWidth - vp.clientWidth) > 4;
            $hint.css('display', hasHScroll ? 'inline-flex' : 'none');
        }

        function renderDailyTimeline(scrollToLive) {
            hideHoverPopover();
            var isToday = (state.selectedDate === getTodayYmd());
            var viewport = document.getElementById('afDayViewport');
            var dayRenderKey = String(state.selectedDate || '') + '|' + String(state.activeFluxoId || '');
            var sameDayAndFluxo = (state.lastRenderedDayKey === dayRenderKey);
            state.lastRenderedDayKey = dayRenderKey;
            var prevDayScrollTop = viewport ? viewport.scrollTop : 0;
            var prevDayScrollLeft = (viewport && sameDayAndFluxo) ? viewport.scrollLeft : 0;

            $('#afDayCanvas').css({
                paddingTop: '0px',
                paddingBottom: '0px'
            });

            buildGutterAndGrid();

            // Separa itens de dia inteiro / sem horário definido dos itens com barra horária
            var allDayItems = [];
            var timedItems = [];

            state.dayItems.forEach(function (it) {
                var ext = it.extendedProps || {};
                if (ext.sem_horario || ext.dia_inteiro) {
                    allDayItems.push(it);
                } else {
                    var sMin = (ext.data_inicio && ext.data_inicio < state.selectedDate) ? 0 : hhmmToMin(ext.hora_inicio);
                    var eMin = (ext.data_fim && ext.data_fim > state.selectedDate) ? DAY_MINUTES : hhmmToMin(ext.hora_fim);
                    if (eMin <= sMin) eMin = Math.min(DAY_MINUTES, sMin + 30);
                    it._startMin = sMin;
                    it._realEndMin = Math.min(DAY_MINUTES, eMin);
                    // Separa altura visual mínima (25 min) da duração real do compromisso
                    it._layoutEndMin = Math.max(sMin + 25, it._realEndMin);
                    it._endMin = it._layoutEndMin;
                    timedItems.push(it);
                }
            });

            // Faixa de OS/Eventos sem hora definida (sem quebra de linha)
            if (allDayItems.length > 0) {
                var stripHtml = '<span class="af-allday-label"><i class="bx bx-pin"></i> Sem horário <span class="af-allday-count">' + allDayItems.length + '</span></span>';
                allDayItems.forEach(function (it, idx) {
                    var ext = it.extendedProps || {};
                    stripHtml += '<button type="button" class="af-allday-pill" data-allday-idx="' + idx + '" style="--pill-color:' + escapeHtml(it.color || '#436eee') + ';">'
                        + '<span>' + escapeHtml(it.title) + '</span>'
                        + '</button>';
                });
                $('#afAllDayStrip').html(stripHtml).addClass('has-items');
                $('#afAllDayStrip .af-allday-pill').off('click').on('click', function () {
                    if (allDayStripDragged) return;
                    hideHoverPopover();
                    var i = parseInt($(this).attr('data-allday-idx'), 10);
                    var item = allDayItems[i];
                    if (item) handleItemClick(item.extendedProps || {}, item.title);
                });
                bindHoverPopover($('#afAllDayStrip .af-allday-pill'), function (el) {
                    var i = parseInt($(el).attr('data-allday-idx'), 10);
                    return allDayItems[i] || null;
                });
            } else {
                $('#afAllDayStrip').empty().removeClass('has-items');
            }

            var lanes = getLanesDefinition();
            $('#afDayColumnsHeader').toggleClass('is-single-lane', lanes.length <= 1);
            $('#afColsHeadTrack').css({
                width: '100%',
                minWidth: '0'
            });

            var headHtml = '';
            var lanesHtml = '';
            var now = new Date();
            var nowMin = now.getHours() * 60 + now.getMinutes() + now.getSeconds() / 60;

            var renderedBarsMap = {};
            var laneMaxCols = 1;

            lanes.forEach(function (lane, lIdx) {
                var laneItems = timedItems.filter(function (it) {
                    return Number((it.extendedProps || {}).fluxo_id) === Number(lane.id);
                });

                headHtml += '<div class="af-col-head">'
                    + '<div class="af-col-head-title">'
                    + '<span class="af-dot" style="background:' + escapeHtml(lane.cor) + ';width:10px;height:10px;"></span>'
                    + '<i class="bx ' + escapeHtml(lane.icone || 'bx-calendar') + '"></i>'
                    + '<span>' + escapeHtml(lane.nome) + '</span>'
                    + '</div>'
                    + '<span class="af-col-head-sub"><span>' + laneItems.length + ' no dia</span></span>'
                    + '</div>';

                var packed = assignOverlapColumns(laneItems.slice());
                packed.forEach(function (it) {
                    if (it._totalCols > laneMaxCols) {
                        laneMaxCols = it._totalCols;
                    }
                });
                var barsHtml = '';

                packed.forEach(function (it, bIdx) {
                    var ext = it.extendedProps || {};
                    var realEndMin = it._realEndMin !== undefined ? it._realEndMin : it._endMin;
                    var layoutEndMin = it._layoutEndMin !== undefined ? it._layoutEndMin : it._endMin;
                    var topPx = Math.round(minuteToY(it._startMin));
                    var heightPx = Math.max(40, Math.round(minuteToY(layoutEndMin) - minuteToY(it._startMin)));
                    var leftPct = (it._colIndex / it._totalCols) * 100;
                    var widthPct = (1 / it._totalCols) * 100;
                    var cor = it.color || ext.cor || '#0ea5e9';
                    var durMin = Math.max(1, realEndMin - it._startMin);
                    var durLabelMin = durMin;
                    if (ext.data_inicio && ext.data_fim && ext.data_fim > ext.data_inicio) {
                        var dSpan = Math.round((new Date(ext.data_fim + 'T12:00:00') - new Date(ext.data_inicio + 'T12:00:00')) / 86400000);
                        durLabelMin = Math.max(1, (hhmmToMin(ext.hora_fim) - hhmmToMin(ext.hora_inicio)) + dSpan * 1440);
                    }

                    var barKey = lIdx + '_' + bIdx;
                    renderedBarsMap[barKey] = it;

                    var isConcluded = !!ext.concluido;
                    var isActiveNow = !isConcluded && isToday && nowMin >= it._startMin && nowMin < realEndMin;
                    var progressPct = 0;
                    if (isConcluded) {
                        progressPct = 100;
                    } else if (isActiveNow && durMin > 0) {
                        progressPct = Math.min(100, Math.max(0, ((nowMin - it._startMin) / durMin) * 100));
                    } else if (isToday && nowMin >= realEndMin) {
                        progressPct = 100;
                    }

                    var liveBadge = '';
                    if (isConcluded) {
                        liveBadge = '<span class="af-bar-status-done"><i class="bx bx-check"></i> Concluído</span>';
                    } else if (isToday) {
                        if (isActiveNow) {
                            var restante = Math.max(1, Math.ceil(realEndMin - nowMin));
                            liveBadge = '<span class="af-bar-status-live">'
                                + (ext.tipo_rotulo === 'permanencia' ? 'Em permanência • sai em ' : 'Em andamento • restam ')
                                + formatDur(restante)
                                + '</span>';
                        } else if (it._startMin > nowMin && (it._startMin - nowMin) <= 180) {
                            var falta = Math.max(1, Math.ceil(it._startMin - nowMin));
                            liveBadge = '<span class="af-bar-status-live" style="background:rgba(14,165,233,0.14);color:#0369a1;">'
                                + (ext.tipo_rotulo === 'permanencia' ? 'Chega em ' : 'Inicia em ')
                                + formatDur(falta)
                                + '</span>';
                        }
                    }

                    var topTagTxt = ext.tipo_rotulo === 'permanencia'
                        ? ('Chegada ' + ext.hora_inicio + ' • Permanência ' + formatDur(durLabelMin))
                        : (ext.hora_inicio + ' – ' + ext.hora_fim + ' (' + formatDur(durLabelMin) + ')');

                    var metaLine = ext.tipo_item === 'os'
                        ? ('Status: ' + (ext.status_os || '-') + (ext.tecnico_nome ? ' • Téc.: ' + ext.tecnico_nome : ''))
                        : ((ext.local_ou_veiculo ? ext.local_ou_veiculo + ' • ' : '') + (ext.fluxo_nome || ''));

                    var footRight = ext.tipo_rotulo === 'permanencia'
                        ? ('Saída ' + ext.hora_fim)
                        : (ext.is_recorrente ? '<i class="bx bx-repeat"></i> Série' : '');

                    var detailsRows = [];
                    if (ext.tipo_item === 'os') {
                        detailsRows.push('<div class="af-bar-detail-row"><strong>Cliente:</strong> ' + escapeHtml(ext.cliente_nome || '-') + '</div>');
                        if (ext.agendamento_obs) {
                            detailsRows.push('<div class="af-bar-detail-row"><strong>Local/Obs.:</strong> ' + escapeHtml(ext.agendamento_obs) + '</div>');
                        }
                        if (ext.descricao_produto) {
                            detailsRows.push('<div class="af-bar-detail-row"><strong>Aparelho:</strong> ' + escapeHtml(ext.descricao_produto) + '</div>');
                        }
                        if (ext.defeito_texto) {
                            detailsRows.push('<div class="af-bar-detail-row"><strong>Defeito:</strong> ' + escapeHtml(ext.defeito_texto) + '</div>');
                        }
                    } else {
                        if (ext.local_ou_veiculo) {
                            detailsRows.push('<div class="af-bar-detail-row"><strong>Local/Veículo:</strong> ' + escapeHtml(ext.local_ou_veiculo) + '</div>');
                        }
                        if (ext.os_id) {
                            detailsRows.push('<div class="af-bar-detail-row"><strong>O.S. Vinculada:</strong> #' + escapeHtml(ext.os_id) + (ext.os_cliente ? (' — ' + escapeHtml(ext.os_cliente)) : '') + '</div>');
                        }
                        if (ext.descricao_produto) {
                            detailsRows.push('<div class="af-bar-detail-row"><strong>Aparelho:</strong> ' + escapeHtml(ext.descricao_produto) + '</div>');
                        }
                        if (ext.defeito_texto) {
                            detailsRows.push('<div class="af-bar-detail-row"><strong>Defeito:</strong> ' + escapeHtml(ext.defeito_texto) + '</div>');
                        }
                        if (ext.descricao) {
                            detailsRows.push('<div class="af-bar-detail-row"><strong>Detalhes:</strong> ' + escapeHtml(ext.descricao) + '</div>');
                        }
                        if (detailsRows.length === 0) {
                            detailsRows.push('<div class="af-bar-detail-row"><strong>Horário:</strong> ' + escapeHtml(topTagTxt) + '</div>');
                        }
                    }

                    var osPillHtml = (ext.tipo_item !== 'os' && ext.os_id)
                        ? '<span class="af-bar-os-pill">O.S. #' + escapeHtml(ext.os_id) + '</span>'
                        : '';
                    var isBarExpanded = !!state.expandedItemIds[String(it.id)];
                    var expandBtnHtml = '<button type="button" class="af-bar-expand-btn" title="' + (isBarExpanded ? 'Recolher detalhes' : 'Expandir detalhes') + '" aria-label="Expandir detalhes" aria-expanded="' + (isBarExpanded ? 'true' : 'false') + '"><i class="bx bx-chevron-down"></i></button>';

                    barsHtml += '<div class="af-event-bar ' + (isActiveNow ? 'is-now-active ' : '') + (isConcluded ? 'is-concluded ' : '') + (isBarExpanded ? 'is-expanded' : '') + '" '
                        + 'data-bar-key="' + barKey + '" '
                        + 'data-item-id="' + escapeHtml(it.id) + '" '
                        + 'data-start-min="' + Math.round(it._startMin) + '" '
                        + 'data-end-min="' + Math.round(realEndMin) + '" '
                        + 'style="top:' + topPx + 'px;height:' + heightPx + 'px;'
                        + 'left:calc(' + leftPct.toFixed(2) + '% + 4px);'
                        + 'width:calc(' + widthPct.toFixed(2) + '% - 8px);'
                        + '--bar-color:' + escapeHtml(cor) + ';">'
                        + '<div class="af-event-bar-tint"></div>'
                        + (progressPct > 0 ? '<div class="af-event-bar-progress" style="height:' + progressPct.toFixed(1) + '%;"></div>' : '')
                        + '<div class="af-event-bar-inner">'
                        + '  <div class="af-bar-top">'
                        + '    <div class="af-bar-top-main">'
                        + '      <span class="af-bar-tag">' + escapeHtml(topTagTxt) + '</span>'
                        +        liveBadge
                        + '    </div>'
                        +      expandBtnHtml
                        + '  </div>'
                        + '  <div class="af-bar-title">' + osPillHtml + '<span>' + escapeHtml(it.title) + '</span></div>'
                        + '  <div class="af-bar-meta">' + escapeHtml(metaLine) + '</div>'
                        + '  <div class="af-bar-details">' + detailsRows.join('') + '</div>'
                        + (heightPx >= 64 ? ('  <div class="af-bar-foot" style="margin-top:auto;"><span>' + footRight + '</span>' + (ext.is_excecao ? '<span style="color:#d97706;">Ajustado no dia</span>' : '') + '</div>') : '')
                        + '</div>'
                        + '</div>';
                });

                lanesHtml += '<div class="af-lane" data-lane-fluxo="' + escapeHtml(lane.id) + '" data-lane-origem="' + escapeHtml(lane.origem) + '">' + barsHtml + '</div>';
            });

            var laneMinWidth = laneMaxCols > 1 ? (laneMaxCols * MIN_CARD_COL_PX) : 0;
            $('#afLanesArea').css('min-width', laneMinWidth > 0 ? (laneMinWidth + 'px') : '0');
            $('#afLanesColumns').css('min-width', laneMinWidth > 0 ? (laneMinWidth + 'px') : '0');
            $('#afDayCanvas').css({
                width: laneMinWidth > 0 ? 'max-content' : '100%',
                minWidth: '100%'
            });

            $('#afColsHeadTrack').html(headHtml);
            $('#afLanesColumns').html(lanesHtml);

            $('#afLanesColumns .af-bar-expand-btn').on('click', function (e) {
                e.stopPropagation();
                e.preventDefault();
                var $bar = $(this).closest('.af-event-bar');
                var itemId = String($bar.attr('data-item-id') || '');
                var expanded = !$bar.hasClass('is-expanded');
                if (itemId) {
                    if (expanded) {
                        state.expandedItemIds[itemId] = true;
                    } else {
                        delete state.expandedItemIds[itemId];
                    }
                }
                $bar.toggleClass('is-expanded', expanded);
                $(this).attr('aria-expanded', expanded ? 'true' : 'false')
                    .attr('title', expanded ? 'Recolher detalhes' : 'Expandir detalhes');

                if (expanded && state.selectedDate === getTodayYmd() && (state.liveLock || state.scrollLocked)) {
                    state.liveLock = false;
                    state.scrollLocked = false;
                    refreshLivePill();
                    persistSessionState();
                }

                recomputeTimelineLayout();
            });

            $('#afLanesColumns .af-event-bar').on('click', function (e) {
                if ($(e.target).closest('.af-bar-expand-btn').length) return;
                hideHoverPopover();
                e.stopPropagation();
                var k = $(this).attr('data-bar-key');
                var it = renderedBarsMap[k];
                if (it) handleItemClick(it.extendedProps || {}, it.title);
            });
            bindHoverPopover($('#afLanesColumns .af-event-bar'), function (el) {
                var k = $(el).attr('data-bar-key');
                return renderedBarsMap[k] || null;
            });

            // Clique em área vazia de uma coluna abre criação rápida (somente quando destravado; duplo clique alterna trava)
            var laneClickTimer = null;
            $('#afLanesColumns .af-lane').on('click', function (e) {
                if (!cfg.permissoes.editarAgenda) return;
                if ($(e.target).closest('.af-event-bar').length) return;
                if (state.scrollLocked) return;

                var laneEl = this;
                var clickClientY = e.clientY;
                clearTimeout(laneClickTimer);
                laneClickTimer = setTimeout(function () {
                    if (state.scrollLocked) return;
                    var rect = laneEl.getBoundingClientRect();
                    var yRel = Math.max(0, clickClientY - rect.top);
                    var rawMins = yToMinute(yRel);
                    var mins = Math.min(23 * 60, Math.floor(rawMins / 30) * 30);
                    var hIni = pad2(Math.floor(mins / 60)) + ':' + pad2(mins % 60);
                    var minsFim = Math.min(23 * 60 + 55, mins + 60);
                    var hFim = pad2(Math.floor(minsFim / 60)) + ':' + pad2(minsFim % 60);

                    var laneFluxo = $(laneEl).attr('data-lane-fluxo');
                    var laneOrigem = $(laneEl).attr('data-lane-origem');

                    if (laneOrigem === 'sistema_os') {
                        if (typeof window.Swal !== 'undefined') {
                            Swal.fire({
                                title: 'Agendar às ' + hIni,
                                text: 'Escolha se deseja criar um agendamento na Agenda Geral ou uma nova Ordem de Serviço:',
                                icon: 'question',
                                showCancelButton: true,
                                showDenyButton: true,
                                confirmButtonText: 'Agendamento Geral',
                                confirmButtonColor: '#10b981',
                                denyButtonText: 'Nova O.S. Agendada',
                                denyButtonColor: '#436eee',
                                cancelButtonText: 'Cancelar'
                            }).then(function (r) {
                                if (r.isConfirmed) {
                                    openEventModal({
                                        fluxo_id: laneFluxo && laneFluxo !== '0' ? laneFluxo : getDefaultEventFluxoId(),
                                        data_inicio: state.selectedDate,
                                        data_fim: state.selectedDate,
                                        hora_inicio: hIni,
                                        hora_fim: hFim
                                    });
                                } else if (r.isDenied) {
                                    window.location.href = cfg.urls.osAdicionar + '?agendar_data=' + encodeURIComponent(state.selectedDate)
                                        + '&agendar_hora_inicio=' + encodeURIComponent(hIni)
                                        + '&agendar_hora_fim=' + encodeURIComponent(hFim);
                                }
                            });
                        } else {
                            window.location.href = cfg.urls.osAdicionar + '?agendar_data=' + encodeURIComponent(state.selectedDate)
                                + '&agendar_hora_inicio=' + encodeURIComponent(hIni)
                                + '&agendar_hora_fim=' + encodeURIComponent(hFim);
                        }
                        return;
                    }

                    openEventModal({
                        fluxo_id: laneFluxo && laneFluxo !== '0' ? laneFluxo : getDefaultEventFluxoId(),
                        data_inicio: state.selectedDate,
                        data_fim: state.selectedDate,
                        hora_inicio: hIni,
                        hora_fim: hFim
                    });
                }, 240);
            });
            $('#afLanesColumns .af-lane').on('dblclick', function () {
                clearTimeout(laneClickTimer);
            });

            recomputeTimelineLayout();
            updateNowLine(scrollToLive);
            if (!isToday && scrollToLive) {
                var vpOther = document.getElementById('afDayViewport');
                if (vpOther) {
                    var firstMin = null;
                    timedItems.forEach(function (it) {
                        if (firstMin === null || it._startMin < firstMin) {
                            firstMin = it._startMin;
                        }
                    });
                    var targetMin = firstMin !== null ? Math.max(0, firstMin - 45) : 8 * 60;
                    vpOther.scrollTop = Math.min(Math.max(0, vpOther.scrollHeight - vpOther.clientHeight), Math.round(minuteToY(targetMin)));
                }
            } else if (!scrollToLive && viewport && prevDayScrollTop > 0) {
                viewport.scrollTop = prevDayScrollTop;
            }
            if (viewport) {
                var maxScrollLeft = Math.max(0, viewport.scrollWidth - viewport.clientWidth);
                viewport.scrollLeft = prevDayScrollLeft > 0 ? Math.min(prevDayScrollLeft, maxScrollLeft) : 0;
            }
            syncDayHorizontalScrollHint();
            refreshLivePill();
        }

        function applyScrollLockUi() {
            var isToday = (state.selectedDate === getTodayYmd());
            var locked = !!state.scrollLocked;
            $('#afDayShell').toggleClass('is-scroll-locked', locked).toggleClass('is-scroll-unlocked', !locked);
            $('#afDayViewport').toggleClass('is-scroll-locked', locked).toggleClass('is-scroll-unlocked', !locked);

            var $btnToday = $('#afBtnToday');
            if ($btnToday.length) {
                $btnToday.toggle(!isToday);
            }

            var $floatBtn = $('#afScrollLockOverlayBtn');
            var $floatIcon = $('#afScrollLockFloatIcon');
            var $floatTxt = $('#afScrollLockFloatText');
            if ($floatBtn.length) {
                $floatBtn.toggleClass('is-locked', locked).toggleClass('is-unlocked', !locked);
                if (locked) {
                    $floatIcon.attr('class', 'bx bx-lock-open-alt');
                    $floatTxt.text('Destravar horários');
                    $floatBtn.attr('title', 'Destravar rolagem dos horários (ou duplo clique na grade)');
                } else {
                    $floatIcon.attr('class', 'bx bx-lock-alt');
                    $floatTxt.text(isToday ? 'Travar em Agora' : 'Travar horários');
                    $floatBtn.attr('title', isToday ? 'Centralizar na linha Agora e travar' : 'Travar posição da grade');
                }
            }
        }

        function refreshLivePill() {
            var isToday = (state.selectedDate === getTodayYmd());
            var $pill = $('#afLivePillBtn');
            var $txt = $('#afLivePillText');
            var $icon = $('#afLiveLockIcon');
            applyScrollLockUi();
            if (!isToday) {
                $pill.toggleClass('is-locked', !!state.scrollLocked).toggleClass('is-unlocked', !state.scrollLocked);
                if ($icon.length) {
                    $icon.attr('class', state.scrollLocked ? 'bx bx-lock-alt af-live-lock-icon' : 'bx bx-lock-open-alt af-live-lock-icon');
                }
                $txt.text(state.scrollLocked ? 'Travado' : 'Livre');
                return;
            }
            if (state.scrollLocked && state.liveLock) {
                $pill.addClass('is-locked').removeClass('is-unlocked');
                if ($icon.length) $icon.attr('class', 'bx bx-lock-alt af-live-lock-icon');
                $txt.text('Ao Vivo');
            } else if (state.scrollLocked) {
                $pill.addClass('is-locked').removeClass('is-unlocked');
                if ($icon.length) $icon.attr('class', 'bx bx-lock-alt af-live-lock-icon');
                $txt.text('Travado');
            } else {
                $pill.removeClass('is-locked').addClass('is-unlocked');
                if ($icon.length) $icon.attr('class', 'bx bx-lock-open-alt af-live-lock-icon');
                $txt.text('Livre');
            }
        }

        function toggleScrollLock() {
            var isToday = (state.selectedDate === getTodayYmd());
            if (state.scrollLocked) {
                state.scrollLocked = false;
                state.liveLock = false;
                refreshLivePill();
            } else {
                state.scrollLocked = true;
                if (isToday) {
                    state.liveLock = true;
                    refreshLivePill();
                    updateNowLine(true);
                } else {
                    state.liveLock = false;
                    refreshLivePill();
                }
            }
            persistSessionState();
        }

        function updateNowLine(shouldCenterScroll) {
            var isToday = (state.selectedDate === getTodayYmd());
            var $nowLine = $('#afNowLine');
            var $nowPin = $('#afNowGutterPin');
            if (!isToday || state.viewMode !== 'dia') {
                $nowLine.hide();
                $nowPin.hide();
                $('#afHourLabels .af-hour-label').css('opacity', '');
                return;
            }

            var now = new Date();
            var nowMin = now.getHours() * 60 + now.getMinutes() + (now.getSeconds() / 60);
            var yLine = Math.round(minuteToY(nowMin));
            var hmNow = pad2(now.getHours()) + ':' + pad2(now.getMinutes());

            $('#afNowBadge').text(hmNow);
            $nowPin.css({ display: 'block', top: yLine + 'px' });
            $nowLine.css({ display: 'block', top: yLine + 'px' });

            // Evita sobreposição visual entre o badge vermelho da hora atual e o rótulo de hora cheia adjacente
            $('#afHourLabels .af-hour-label').each(function () {
                var lblTop = parseFloat(this.style.top || '0');
                var tooClose = Math.abs(lblTop - yLine) < 16;
                this.style.opacity = tooClose ? '0' : '1';
            });

            if (shouldCenterScroll || (state.liveLock && state.scrollLocked)) {
                var vp = document.getElementById('afDayViewport');
                if (vp) {
                    var vpHeight = vp.clientHeight || state.stageHeight || 420;
                    var maxScroll = Math.max(0, vp.scrollHeight - vpHeight);
                    var targetScroll = Math.max(0, Math.min(maxScroll, Math.round(yLine - (vpHeight / 2))));
                    if (Math.abs(vp.scrollTop - targetScroll) >= 1) {
                        isProgrammaticDayScroll = true;
                        vp.scrollTop = targetScroll;
                        requestAnimationFrame(function () {
                            isProgrammaticDayScroll = false;
                        });
                    }
                }
            }
        }

        // Atualiza posição exata da linha central Ao Vivo a cada 1 segundo
        setInterval(function () {
            if (state.viewMode !== 'dia') return;
            var today = getTodayYmd();
            if (state.liveLock && state.selectedDate !== today) {
                state.selectedDate = today;
                loadAndRenderDay(true);
                return;
            }
            if (state.selectedDate === today) {
                updateNowLine(state.liveLock && state.scrollLocked);
            }
        }, 1000);

        // Atualiza as barras e contagens regressivas ao vivo a cada 15s
        setInterval(function () {
            if (state.viewMode !== 'dia') return;
            var isToday = (state.selectedDate === getTodayYmd());
            if (!isToday) return;
            renderDailyTimeline(state.liveLock && state.scrollLocked);
        }, 15000);

        // Controle inteligente de scroll: travado = página rola livre sem cair na grade;
        // destravado (botão cadeado ou duplo clique/toque) = rola a grade livremente
        var viewportEl = document.getElementById('afDayViewport');
        var colsHeadScrollerEl = document.getElementById('afColsHeadScroller');

        function breakLiveLockOnUserScroll() {
            if (state.scrollLocked) {
                // Trava ativa: nunca destrava com scroll normal da página!
                return;
            }
            if (state.selectedDate === getTodayYmd() && state.liveLock) {
                state.liveLock = false;
                refreshLivePill();
                persistSessionState();
            }
        }

        var lastTapTime = 0;
        var lastTapX = 0;
        var lastTapY = 0;
        var touchStartY = 0;
        var touchStartX = 0;
        if (viewportEl) {
            viewportEl.addEventListener('wheel', function (e) {
                hideHoverPopover();
                if (!state.scrollLocked && Math.abs(e.deltaY || 0) > 0) {
                    breakLiveLockOnUserScroll();
                }
            }, { passive: true });

            viewportEl.addEventListener('dblclick', function (e) {
                if (e.target && e.target.closest && e.target.closest('.af-event-bar, button, a, input, select')) {
                    return;
                }
                toggleScrollLock();
            });

            viewportEl.addEventListener('touchstart', function (e) {
                hideHoverPopover();
                if (e.touches && e.touches[0]) {
                    touchStartY = e.touches[0].clientY;
                    touchStartX = e.touches[0].clientX;
                }
            }, { passive: true });

            viewportEl.addEventListener('touchend', function (e) {
                if (e.target && e.target.closest && e.target.closest('.af-event-bar, button, a, input, select')) {
                    return;
                }
                if (e.changedTouches && e.changedTouches[0]) {
                    var t = e.changedTouches[0];
                    var nowTs = Date.now();
                    var moved = Math.hypot(t.clientX - touchStartX, t.clientY - touchStartY);
                    if (moved < 12) {
                        var distPrev = Math.hypot(t.clientX - lastTapX, t.clientY - lastTapY);
                        if (nowTs - lastTapTime < 320 && distPrev < 36) {
                            toggleScrollLock();
                            lastTapTime = 0;
                        } else {
                            lastTapTime = nowTs;
                            lastTapX = t.clientX;
                            lastTapY = t.clientY;
                        }
                    }
                }
            }, { passive: true });

            viewportEl.addEventListener('touchmove', function (e) {
                if (state.scrollLocked || !e.touches || !e.touches[0]) return;
                var dy = Math.abs(e.touches[0].clientY - touchStartY);
                var dx = Math.abs(e.touches[0].clientX - touchStartX);
                if (dy > 6 && dy >= dx) {
                    breakLiveLockOnUserScroll();
                }
            }, { passive: true });

            viewportEl.addEventListener('mousedown', function (e) {
                if (state.scrollLocked) return;
                var rect = viewportEl.getBoundingClientRect();
                if (e.clientX >= rect.right - 22) {
                    breakLiveLockOnUserScroll();
                }
            });

            viewportEl.addEventListener('keydown', function (e) {
                if (state.scrollLocked) return;
                var keys = ['ArrowUp', 'ArrowDown', 'PageUp', 'PageDown', 'Home', 'End', ' '];
                if (keys.indexOf(e.key) !== -1) {
                    breakLiveLockOnUserScroll();
                }
            });

            viewportEl.addEventListener('scroll', function () {
                if (isProgrammaticDayScroll) {
                    if (hoverActiveAnchor && hoverPopoverEl && hoverPopoverEl.classList.contains('is-visible')) {
                        positionHoverPopover(hoverActiveAnchor, hoverLastPointer);
                    }
                } else {
                    hideHoverPopover();
                }
                if (colsHeadScrollerEl) {
                    colsHeadScrollerEl.scrollLeft = viewportEl.scrollLeft;
                }
                clearTimeout(pageScrollTimer);
                pageScrollTimer = setTimeout(function () {
                    persistSessionState({ skipServer: true });
                }, 90);
            });
        }

        $('#afLivePillBtn, #afScrollLockOverlayBtn').on('click', function () {
            toggleScrollLock();
        });

        // Menu compacto [⋮] da barra superior da agenda
        var $moreWrap = $('#afMoreWrap');
        var $moreTrigger = $('#afBtnMoreActions');
        function closeMoreMenu() {
            $moreWrap.removeClass('is-open');
            $moreTrigger.attr('aria-expanded', 'false');
        }
        $moreTrigger.on('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            var opening = !$moreWrap.hasClass('is-open');
            $moreWrap.toggleClass('is-open', opening);
            $moreTrigger.attr('aria-expanded', opening ? 'true' : 'false');
        });
        $('#afMoreMenu').on('click', '.af-more-item', function () {
            closeMoreMenu();
        });
        $(document).on('click.afMoreClose', function (e) {
            if (!$moreWrap.is(e.target) && $moreWrap.has(e.target).length === 0) {
                closeMoreMenu();
            }
        });
        $(document).on('keydown.afMoreEsc', function (e) {
            if (e.key === 'Escape') {
                closeMoreMenu();
            }
        });

        // Pílula de data clicável abre o seletor nativo
        $('#afDateTriggerBtn').on('click', function (e) {
            var inp = document.getElementById('afSelectedDateInput');
            if (!inp || e.target === inp) return;
            if (typeof inp.showPicker === 'function') {
                try {
                    inp.showPicker();
                    return;
                } catch (err) {}
            }
            inp.focus();
            inp.click();
        });

        // Navegação de modos e datas
        $('#afBtnModeMes').on('click', function () { setMode('mes'); });
        $('#afBtnModeDia').on('click', function () { setMode('dia', state.selectedDate || getTodayYmd()); });
        $('#afBtnPrevDay').on('click', function () {
            state.selectedDate = addDaysYmd(state.selectedDate, -1);
            state.liveLock = (state.selectedDate === getTodayYmd());
            loadAndRenderDay(true);
            persistSessionState();
        });
        $('#afBtnNextDay').on('click', function () {
            state.selectedDate = addDaysYmd(state.selectedDate, 1);
            state.liveLock = (state.selectedDate === getTodayYmd());
            loadAndRenderDay(true);
            persistSessionState();
        });
        $('#afBtnToday').on('click', function () {
            state.selectedDate = getTodayYmd();
            state.liveLock = true;
            state.scrollLocked = true;
            loadAndRenderDay(true);
            persistSessionState();
        });
        $('#afSelectedDateInput').on('change', function () {
            var val = $(this).val();
            if (val) {
                state.selectedDate = val;
                state.liveLock = (val === getTodayYmd());
                loadAndRenderDay(true);
                persistSessionState();
            }
        });

        // Deslize suave em linha única nas pílulas de fluxos e na faixa sem horário marcado
        function enableHorizontalSwipeScroll(el, onDragFlag) {
            if (!el) return;
            var down = false;
            var startX = 0;
            var scrollLeftStart = 0;

            el.addEventListener('wheel', function (e) {
                if (el.scrollWidth > el.clientWidth && Math.abs(e.deltaY) > Math.abs(e.deltaX)) {
                    el.scrollLeft += e.deltaY;
                    e.preventDefault();
                }
            }, { passive: false });

            el.addEventListener('mousedown', function (e) {
                if (e.button !== 0) return;
                down = true;
                onDragFlag(false);
                startX = e.pageX;
                scrollLeftStart = el.scrollLeft;
            });

            window.addEventListener('mousemove', function (e) {
                if (!down) return;
                var dx = e.pageX - startX;
                if (Math.abs(dx) > 6) {
                    onDragFlag(true);
                    el.scrollLeft = scrollLeftStart - dx;
                }
            });

            window.addEventListener('mouseup', function () {
                if (down) {
                    down = false;
                    setTimeout(function () { onDragFlag(false); }, 0);
                }
            });
        }

        var chipsDraggedUntil = 0;
        function initFluxoChipsDragReorder(el) {
            if (!el) return;

            el.addEventListener('wheel', function (e) {
                if (el.scrollWidth > el.clientWidth && Math.abs(e.deltaY) > Math.abs(e.deltaX)) {
                    el.scrollLeft += e.deltaY;
                    e.preventDefault();
                }
            }, { passive: false });

            var dragMode = ''; // 'pending-mouse' | 'reorder' | 'scroll'
            var dragChip = null;
            var startX = 0;
            var scrollLeftStart = 0;
            var initialOrder = [];
            var longPressTimer = null;

            function getDomOrder() {
                var nodes = el.querySelectorAll('.af-fluxo-chip');
                var ids = [];
                for (var i = 0; i < nodes.length; i++) {
                    var fid = Number(nodes[i].getAttribute('data-fluxo-id') || 0);
                    if (fid > 0) ids.push(fid);
                }
                return ids;
            }

            function sameOrder(a, b) {
                if (a.length !== b.length) return false;
                for (var i = 0; i < a.length; i++) {
                    if (Number(a[i]) !== Number(b[i])) return false;
                }
                return true;
            }

            function enterReorderMode() {
                if (!dragChip) return;
                dragMode = 'reorder';
                dragChip.classList.add('is-dragging-chip');
                el.classList.add('is-reordering');
            }

            function performReorderStep(clientX) {
                if (!dragChip || dragMode !== 'reorder') return;

                if (el.scrollWidth > el.clientWidth) {
                    var cRect = el.getBoundingClientRect();
                    if (clientX < cRect.left + 32) {
                        el.scrollLeft -= 8;
                    } else if (clientX > cRect.right - 32) {
                        el.scrollLeft += 8;
                    }
                }

                var moved = true;
                var guard = 0;
                while (moved && guard < 12) {
                    moved = false;
                    guard++;
                    var prev = dragChip.previousElementSibling;
                    if (prev && prev.classList && prev.classList.contains('af-fluxo-chip')) {
                        var pr = prev.getBoundingClientRect();
                        if (clientX < pr.left + pr.width * 0.55) {
                            el.insertBefore(dragChip, prev);
                            moved = true;
                            continue;
                        }
                    }
                    var next = dragChip.nextElementSibling;
                    if (next && next.classList && next.classList.contains('af-fluxo-chip')) {
                        var nr = next.getBoundingClientRect();
                        if (clientX > nr.left + nr.width * 0.45) {
                            el.insertBefore(next, dragChip);
                            moved = true;
                        }
                    }
                }
            }

            function finishDrag() {
                clearTimeout(longPressTimer);
                longPressTimer = null;
                el.classList.remove('is-reordering');
                if (dragChip) {
                    dragChip.classList.remove('is-dragging-chip');
                }

                var wasMode = dragMode;
                dragMode = '';
                dragChip = null;

                if (wasMode === 'scroll') {
                    chipsDraggedUntil = Date.now() + 180;
                    return;
                }
                if (wasMode !== 'reorder') {
                    return;
                }

                chipsDraggedUntil = Date.now() + 200;
                var newOrder = getDomOrder();
                if (!newOrder.length || sameOrder(initialOrder, newOrder)) {
                    return;
                }

                var oldFirst = initialOrder[0];
                var newFirst = newOrder[0];
                state.fluxoOrdemCustom = newOrder.slice();
                state.fluxos = sortFluxosByOrderArray(state.fluxos, state.fluxoOrdemCustom);

                if (Number(newFirst) !== Number(oldFirst) && newFirst > 0) {
                    state.selectedFluxoId = Number(newFirst);
                    state.expandedItemIds = {};
                    renderFluxoChips();
                    renderFluxosAdminList();
                    reloadActiveView();
                    var activeFl = getActiveFluxo();
                    toast('Fluxo inicial salvo: ' + (activeFl ? activeFl.nome : ''));
                } else {
                    renderFluxoChips();
                    renderFluxosAdminList();
                }
                persistSessionState({ immediateServer: true });
            }

            el.addEventListener('mousedown', function (e) {
                if (e.button !== 0) return;
                var chip = e.target && e.target.closest ? e.target.closest('.af-fluxo-chip') : null;
                startX = e.clientX;
                scrollLeftStart = el.scrollLeft;
                if (chip && state.fluxos.length > 1) {
                    dragChip = chip;
                    dragMode = 'pending-mouse';
                    initialOrder = getDomOrder();
                } else if (el.scrollWidth > el.clientWidth) {
                    dragMode = 'pending-scroll';
                }
            });

            window.addEventListener('mousemove', function (e) {
                if (!dragMode) return;
                var dx = e.clientX - startX;
                if (dragMode === 'pending-mouse') {
                    if (Math.abs(dx) >= 8) {
                        enterReorderMode();
                    }
                } else if (dragMode === 'pending-scroll') {
                    if (Math.abs(dx) >= 6) {
                        dragMode = 'scroll';
                    }
                }

                if (dragMode === 'reorder') {
                    e.preventDefault();
                    performReorderStep(e.clientX);
                } else if (dragMode === 'scroll') {
                    el.scrollLeft = scrollLeftStart - dx;
                }
            });

            window.addEventListener('mouseup', function () {
                if (dragMode) {
                    finishDrag();
                }
            });

            el.addEventListener('touchstart', function (e) {
                if (!e.touches || e.touches.length !== 1) return;
                var chip = e.target && e.target.closest ? e.target.closest('.af-fluxo-chip') : null;
                if (!chip || state.fluxos.length <= 1) return;
                dragChip = chip;
                initialOrder = getDomOrder();
                startX = e.touches[0].clientX;
                var onGrip = !!(e.target.closest && e.target.closest('.af-chip-grip'));
                if (onGrip) {
                    dragMode = 'pending-touch-grip';
                } else {
                    dragMode = 'pending-touch-hold';
                    longPressTimer = setTimeout(function () {
                        if (dragMode === 'pending-touch-hold' && dragChip) {
                            enterReorderMode();
                            if (navigator.vibrate) {
                                try { navigator.vibrate(18); } catch (vErr) {}
                            }
                        }
                    }, 240);
                }
            }, { passive: true });

            el.addEventListener('touchmove', function (e) {
                if (!dragMode || !e.touches || !e.touches[0]) return;
                var cx = e.touches[0].clientX;
                if (dragMode === 'pending-touch-grip') {
                    if (Math.abs(cx - startX) >= 4) {
                        enterReorderMode();
                    }
                } else if (dragMode === 'pending-touch-hold') {
                    if (Math.abs(cx - startX) > 8) {
                        clearTimeout(longPressTimer);
                        dragMode = '';
                        dragChip = null;
                        return;
                    }
                }
                if (dragMode === 'reorder') {
                    e.preventDefault();
                    performReorderStep(cx);
                }
            }, { passive: false });

            el.addEventListener('touchend', function () {
                if (dragMode) {
                    finishDrag();
                }
            });
            el.addEventListener('touchcancel', function () {
                if (dragMode) {
                    finishDrag();
                }
            });
        }

        initFluxoChipsDragReorder(document.getElementById('afFluxoChipsContainer'));

        var allDayStripDragged = false;
        enableHorizontalSwipeScroll(document.getElementById('afAllDayStrip'), function (v) { allDayStripDragged = v; });

        // Seleção única de Fluxo (apenas um fluxo visível por vez)
        $(document).on('click', '#afFluxoChipsContainer .af-fluxo-chip', function () {
            if (Date.now() < chipsDraggedUntil) return;
            var fid = Number($(this).attr('data-fluxo-id'));
            if (fid === Number(state.selectedFluxoId)) return;
            state.selectedFluxoId = fid;
            state.expandedItemIds = {};
            renderFluxoChips();
            reloadActiveView();
            persistSessionState();
        });

        $('#afFilterStatusOs').on('change', function () {
            state.statusOs = $(this).val() || '';
            reloadActiveView();
            persistSessionState();
        });
        $('#afFilterTecnicoOs').on('change', function () {
            state.tecnicoId = $(this).val() || '0';
            reloadActiveView();
            persistSessionState();
        });

        function formatRecorrenciaResumo(ext) {
            if (!ext || !ext.is_recorrente) return '';
            var intervalo = Math.max(1, parseInt(ext.recorrencia_intervalo, 10) || 1);
            var txt = '';
            if (ext.recorrencia_tipo === 'diaria') {
                txt = intervalo === 1 ? 'Todos os dias' : ('A cada ' + intervalo + ' dias');
            } else if (ext.recorrencia_tipo === 'semanal') {
                var nomes = ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'];
                var dias = String(ext.recorrencia_dias_semana || '').split(',').filter(Boolean).map(function (w) {
                    return nomes[parseInt(w, 10)] || '';
                }).filter(Boolean);
                txt = (intervalo === 1 ? 'Semanal' : ('A cada ' + intervalo + ' semanas')) + (dias.length ? (' (' + dias.join(', ') + ')') : '');
            } else if (ext.recorrencia_tipo === 'mensal_dias') {
                txt = (intervalo === 1 ? 'Mensal' : ('A cada ' + intervalo + ' meses')) + (ext.recorrencia_dias_mes ? (' (dias ' + ext.recorrencia_dias_mes + ')') : '');
            }
            if (ext.recorrencia_fim) {
                txt += ' até ' + String(ext.recorrencia_fim).split('-').reverse().join('/');
            }
            return txt;
        }

        function openEventDetailModal(ext, title) {
            var normalizedExt = $.extend({}, ext || {}, {
                titulo: (ext && (ext.titulo || ext.title)) || title || (ext && ext.serie_titulo) || ''
            });
            state.currentEvExt = normalizedExt;
            ext = normalizedExt;
            var cor = ext.cor || ext.fluxo_cor || '#0284c7';
            var badgesHtml = '<span class="af-det-badge" style="background:rgba(15,23,42,0.06);border:1px solid ' + escapeHtml(cor) + ';">'
                + '<span class="af-dot" style="background:' + escapeHtml(cor) + ';width:8px;height:8px;"></span>'
                + '<i class="bx ' + escapeHtml(ext.fluxo_icone || 'bx-calendar-event') + '" style="color:' + escapeHtml(cor) + ';"></i>'
                + '<span>' + escapeHtml(ext.fluxo_nome || 'Agenda') + '</span>'
                + '</span>';
            if (ext.concluido) {
                badgesHtml += '<span class="af-det-badge" style="background:#dcfce7;color:#166534;"><i class="bx bx-check"></i> Concluído</span>';
            }
            if (ext.is_recorrente) {
                badgesHtml += '<span class="af-det-badge" style="background:#e0f2fe;color:#0369a1;"><i class="bx bx-repeat"></i> Série</span>';
            }
            if (ext.is_excecao) {
                badgesHtml += '<span class="af-det-badge" style="background:#fef3c7;color:#92400e;">Ajustado no dia</span>';
            }
            $('#afDetEvBadges').html(badgesHtml);
            $('#afDetEvTitulo').text(ext.titulo || title || 'Agendamento');

            var dIniBr = (ext.data_inicio || '').split('-').reverse().join('/');
            var dFimBr = (ext.data_fim || ext.data_inicio || '').split('-').reverse().join('/');
            var dataStr = (dFimBr && dFimBr !== dIniBr) ? (dIniBr + ' até ' + dFimBr) : dIniBr;
            var horarioStr = '';
            if (ext.dia_inteiro || ext.sem_horario) {
                horarioStr = 'Dia inteiro / Sem horário marcado';
            } else {
                var durMin = Math.max(0, hhmmToMin(ext.hora_fim) - hhmmToMin(ext.hora_inicio));
                if (ext.data_fim && ext.data_inicio && ext.data_fim > ext.data_inicio) {
                    durMin += Math.round((new Date(ext.data_fim + 'T12:00:00') - new Date(ext.data_inicio + 'T12:00:00')) / 60000);
                }
                horarioStr = ext.tipo_rotulo === 'permanencia'
                    ? ('Chegada ' + ext.hora_inicio + ' • Saída ' + ext.hora_fim + (durMin > 0 ? ' (Permanência ' + formatDur(durMin) + ')' : ''))
                    : (ext.hora_inicio + ' – ' + ext.hora_fim + (durMin > 0 ? ' (' + formatDur(durMin) + ')' : ''));
            }
            $('#afDetEvHorarioBox')
                .css('border-left-color', cor)
                .html('<div><strong><i class="bx bx-calendar"></i> Data:</strong> ' + escapeHtml(dataStr || '-') + '</div>'
                    + '<div><strong><i class="bx bx-time-five"></i> Horário:</strong> ' + escapeHtml(horarioStr) + '</div>');

            if (ext.local_ou_veiculo) {
                $('#afDetEvLocalRow').html('<strong><i class="bx bx-map"></i> Plataforma / Veículo / Local:</strong> ' + escapeHtml(ext.local_ou_veiculo)).show();
            } else {
                $('#afDetEvLocalRow').hide().empty();
            }

            var recResumo = formatRecorrenciaResumo(ext);
            if (recResumo) {
                $('#afDetEvRecRow').html('<strong><i class="bx bx-repeat"></i> Repetição:</strong> ' + escapeHtml(recResumo)).show();
            } else {
                $('#afDetEvRecRow').hide().empty();
            }

            if (ext.os_id) {
                var osCard = '<div class="af-os-linked-card" style="margin-top:0;">'
                    + '<div class="af-os-linked-head">'
                    + '<span><strong><i class="bx bx-wrench"></i> O.S. #' + escapeHtml(ext.os_id) + '</strong>'
                    + (ext.os_cliente ? (' — ' + escapeHtml(ext.os_cliente)) : '')
                    + (ext.os_status ? (' <span style="opacity:0.85;">(' + escapeHtml(ext.os_status) + ')</span>') : '')
                    + '</span>'
                    + (cfg.permissoes.verOs ? '<a href="' + escapeHtml(cfg.urls.osVisualizar + ext.os_id) + '" target="_blank" rel="noopener" style="font-size:11.5px;font-weight:700;color:#1d4ed8;text-decoration:underline;">Abrir O.S.</a>' : '')
                    + '</div>';
                if (ext.descricao_produto) {
                    osCard += '<div style="font-size:12px;"><strong>Aparelho:</strong> ' + escapeHtml(ext.descricao_produto) + '</div>';
                }
                if (ext.defeito_texto) {
                    osCard += '<div style="font-size:12px;"><strong>Defeito:</strong> ' + escapeHtml(ext.defeito_texto) + '</div>';
                }
                osCard += '</div>';
                $('#afDetEvOsRow').html(osCard).show();
            } else {
                $('#afDetEvOsRow').hide().empty();
            }

            if (ext.descricao) {
                $('#afDetEvDescRow').html('<strong>Observações:</strong><br>' + escapeHtml(ext.descricao)).show();
            } else {
                $('#afDetEvDescRow').html('<span style="color:#64748b;">Sem observações adicionais registradas.</span>').show();
            }

            if (ext.google_url) {
                $('#afDetEvGoogleUrl').attr('href', ext.google_url).show();
            } else {
                $('#afDetEvGoogleUrl').hide();
            }

            if (cfg.permissoes.editarAgenda) {
                $('#afDetEvBtnEditar').show();
                $('#afDetEvBtnExcluir').show();
                var podeConcluir = ext.permite_concluir !== undefined ? !!ext.permite_concluir : fluxoPermiteConcluir(ext.fluxo_id);
                if (!ext.concluido && !ext.dia_inteiro && podeConcluir) {
                    $('#afDetEvBtnConcluir').show();
                } else {
                    $('#afDetEvBtnConcluir').hide();
                }
            } else {
                $('#afDetEvBtnEditar, #afDetEvBtnExcluir, #afDetEvBtnConcluir').hide();
            }

            $('#afModalDetalheEvento').modal('show');
        }

        // Clique em item (OS ou Evento de Fluxo) — sempre abre visualização antes de editar
        function handleItemClick(ext, title) {
            if (ext.tipo_item === 'os') {
                state.currentOsExt = ext;
                $('#afOsModalId').text(ext.os_id || ext.id);
                $('#afOsModalCliente').html(ext.cliente || '');
                $('#afOsModalTecnico').html('<b>Técnico / Responsável:</b> ' + escapeHtml(ext.tecnico_nome || '-'));
                $('#afOsModalStatus').html(ext.status || '');
                $('#afOsModalAgendamento').html(ext.agendamentoHtml || '');
                $('#afOsModalDataInicial').html(ext.dataInicial || '');
                $('#afOsModalDataFinal').html(ext.dataFinal || '');
                $('#afOsModalGarantia').html(ext.garantia || '');
                $('#afOsModalDescription').html(ext.description || '');
                $('#afOsModalDefeito').html(ext.defeito || '');
                $('#afOsModalObservacoes').html(ext.observacoes || '');
                $('#afOsModalTotal').html(ext.total || '');
                $('#afOsModalDesconto').html(ext.desconto || '');
                $('#afOsModalValorFaturado').html(ext.valorFaturado || '');

                if (cfg.permissoes.verOs) {
                    $('#afOsModalVer').attr('href', cfg.urls.osVisualizar + ext.id).show();
                } else {
                    $('#afOsModalVer').hide();
                }

                if (cfg.permissoes.editarOs && ext.editar) {
                    $('#afOsModalEditar').attr('href', cfg.urls.osEditar + ext.id + '?tab=agendamento').show();
                } else {
                    $('#afOsModalEditar').hide();
                }

                var podeConcluirOs = ext.permite_concluir !== undefined ? !!ext.permite_concluir : fluxoPermiteConcluir(ext.fluxo_id);
                if (cfg.permissoes.editarAgenda && !ext.sem_horario && !ext.concluido && podeConcluirOs) {
                    $('#afOsModalConcluir').show();
                } else {
                    $('#afOsModalConcluir').hide();
                }

                if (cfg.permissoes.excluirOs && $('#modalIdExcluir').length) {
                    $('#modalIdExcluir').val(ext.id);
                    $('#afOsModalExcluir').show();
                } else {
                    $('#afOsModalExcluir').hide();
                }

                $('#afOsModalGoogleUrl').attr('href', ext.google_url || '#');
                $('#afModalDetalheOs').modal('show');
                return;
            }

            // Item de Fluxo — abre somente visualização primeiro (com botão Editar)
            openEventDetailModal(ext, title);
        }

        $('#afDetEvBtnEditar').on('click', function () {
            var evExt = state.currentEvExt;
            if (!evExt) return;
            $('#afModalDetalheEvento').one('hidden hidden.bs.modal', function () {
                openEventModal(evExt);
            }).modal('hide');
        });

        $('#afDetEvBtnConcluir').on('click', function () {
            var ext = state.currentEvExt || {};
            var id = Number(ext.evento_id || 0);
            var dataOrig = ext.data_original || ext.data_inicio || '';
            abrirFluxoConclusao('fluxo_evento', id, dataOrig, '#afModalDetalheEvento');
        });

        $('#afDetEvBtnExcluir').on('click', function () {
            var ext = state.currentEvExt || {};
            var evId = Number(ext.evento_id || 0);
            if (!evId || !confirm('Excluir toda esta série/agendamento permanentemente?')) return;
            $.ajax({
                type: 'POST',
                url: cfg.urls.excluirEvento,
                data: { id: evId },
                dataType: 'json',
                success: function (res) {
                    if (res && res.success) {
                        $('#afModalDetalheEvento').modal('hide');
                        toast(res.message || 'Excluído com sucesso!');
                        reloadActiveView();
                    } else {
                        toast((res && res.message) || 'Erro ao excluir.', 'error');
                    }
                }
            });
        });

        $('#afOsModalExcluir').on('click', function () {
            if (!$('#modal-excluir-os').length) return;
            $('#afModalDetalheOs').one('hidden hidden.bs.modal', function () {
                $('#modal-excluir-os').modal('show');
            }).modal('hide');
        });

        // ======================== MODAL EVENTO & MINI-CALENDÁRIO ========================
        function getEditableFluxos() {
            return state.fluxos.slice();
        }

        function getDefaultEventFluxoId() {
            var editable = getEditableFluxos();
            if (!editable.length) return null;
            var activeId = Number(state.selectedFluxoId || 0);
            if (activeId && editable.some(function (f) { return Number(f.id) === activeId; })) {
                return activeId;
            }
            var osFl = editable.filter(function (f) { return f.origem === 'sistema_os'; })[0];
            return osFl ? Number(osFl.id) : Number(editable[0].id);
        }

        function syncMiniCalToInput() {
            var y = state.miniCalYear;
            var m = state.miniCalMonth;
            $('#afMiniCalLabel').text(MESES_PT[m] + ' ' + y);

            var firstDay = new Date(y, m, 1);
            var startOffset = firstDay.getDay();
            var daysInMonth = new Date(y, m + 1, 0).getDate();
            var selectedYmd = $('#afEvDataInicio').val();
            var today = getTodayYmd();

            var html = '';
            var prevDays = new Date(y, m, 0).getDate();
            for (var i = startOffset - 1; i >= 0; i--) {
                html += '<button type="button" class="af-mini-day is-outside" disabled>' + (prevDays - i) + '</button>';
            }
            for (var d = 1; d <= daysInMonth; d++) {
                var curYmd = y + '-' + pad2(m + 1) + '-' + pad2(d);
                var cls = 'af-mini-day';
                if (curYmd === today) cls += ' is-today';
                if (curYmd === selectedYmd) cls += ' is-selected';
                html += '<button type="button" class="' + cls + '" data-ymd="' + curYmd + '">' + d + '</button>';
            }
            $('#afMiniCalDays').html(html);
        }

        $('#afMiniCalPrev').on('click', function () {
            state.miniCalMonth--;
            if (state.miniCalMonth < 0) {
                state.miniCalMonth = 11;
                state.miniCalYear--;
            }
            syncMiniCalToInput();
        });
        $('#afMiniCalNext').on('click', function () {
            state.miniCalMonth++;
            if (state.miniCalMonth > 11) {
                state.miniCalMonth = 0;
                state.miniCalYear++;
            }
            syncMiniCalToInput();
        });
        $(document).on('click', '#afMiniCalDays .af-mini-day[data-ymd]', function () {
            var ymd = $(this).attr('data-ymd');
            var prevIni = $('#afEvDataInicio').val();
            var prevFim = $('#afEvDataFim').val();
            $('#afEvDataInicio').val(ymd);
            if (!prevFim || prevFim === prevIni || prevFim < ymd) {
                $('#afEvDataFim').val(ymd);
            }
            syncMiniCalToInput();
            updateDuracaoPreview();
        });

        function setEvModalTab(tabName) {
            var tab = tabName || 'principal';
            if (tab === 'calendario' && window.innerWidth > 760) {
                tab = 'principal';
            }
            var $form = $('#afFormEvento');
            $form.attr('data-ev-active', tab);
            var paneTarget = (tab === 'extras') ? 'extras' : 'principal';
            $form.find('.af-ev-pane').removeClass('is-active');
            $form.find('.af-ev-pane[data-ev-pane="' + paneTarget + '"]').addClass('is-active');
            var $bar = $('#afEvTabsBar');
            $bar.find('.af-ev-tab-btn').removeClass('is-active').attr('aria-selected', 'false');
            var $active = $bar.find('.af-ev-tab-btn[data-ev-tab="' + tab + '"]').addClass('is-active').attr('aria-selected', 'true');
            if ($bar.length && $active.length) {
                var barEl = $bar[0];
                var actEl = $active[0];
                var targetLeft = Math.max(0, actEl.offsetLeft - (barEl.clientWidth - actEl.offsetWidth) / 2);
                barEl.scrollTo({ left: targetLeft, behavior: 'smooth' });
            }
        }

        function syncEvExtrasDot() {
            var hasRec = ($('#afEvRecTipo').val() || 'nenhuma') !== 'nenhuma' || $('#afEvIsRecorrente').val() === '1';
            var hasDesc = String($('#afEvDescricao').val() || '').trim().length > 0;
            $('#afEvExtrasDot').toggle(hasRec || hasDesc);
        }

        function updateMaposVhVar() {
            var h = (window.visualViewport && window.visualViewport.height) ? window.visualViewport.height : window.innerHeight;
            document.documentElement.style.setProperty('--mapos-vh', Math.round(h) + 'px');
        }
        updateMaposVhVar();
        window.addEventListener('resize', updateMaposVhVar);
        if (window.visualViewport) {
            window.visualViewport.addEventListener('resize', updateMaposVhVar);
        }

        $(document).on('click', '#afEvTabsBar .af-ev-tab-btn', function () {
            setEvModalTab($(this).attr('data-ev-tab'));
        });
        $('#afEvRecTipo, #afEvDescricao').on('change input', syncEvExtrasDot);

        $('#afEvDataInicio').on('change', function () {
            var v = $(this).val();
            if (v) {
                state.miniCalYear = parseInt(v.slice(0, 4), 10);
                state.miniCalMonth = parseInt(v.slice(5, 7), 10) - 1;
                if ($('#afEvDataFim').val() < v) {
                    $('#afEvDataFim').val(v);
                }
                syncMiniCalToInput();
            }
        });

        var afTimePicker = null;
        if (window.MaposTimePicker && document.getElementById('afEvTimePickerMount')) {
            afTimePicker = window.MaposTimePicker.mount({
                container: '#afEvTimePickerMount',
                startDate: '#afEvDataInicio',
                startTime: '#afEvHoraInicio',
                endDate: '#afEvDataFim',
                endTime: '#afEvHoraFim',
                allDay: '#afEvDiaInteiro',
                chips: [15, 30, 60, 90, 120],
                onChange: function () {
                    syncModalEventoConcluirBtn();
                }
            });
        }

        function updateDuracaoPreview() {
            if ($('#afEvDiaInteiro').is(':checked')) {
                $('#afEvDuracaoPreview').val('Dia inteiro');
                $('#afEvHoraInicio, #afEvHoraFim').prop('disabled', true);
                if (afTimePicker) afTimePicker.syncFromInputs();
                return;
            }
            $('#afEvHoraInicio, #afEvHoraFim').prop('disabled', false);
            var mIni = hhmmToMin($('#afEvHoraInicio').val());
            var mFim = hhmmToMin($('#afEvHoraFim').val());
            if ($('#afEvDataFim').val() > $('#afEvDataInicio').val()) {
                var p1 = $('#afEvDataInicio').val().split('-');
                var p2 = $('#afEvDataFim').val().split('-');
                var dt1 = new Date(p1[0], p1[1] - 1, p1[2]);
                var dt2 = new Date(p2[0], p2[1] - 1, p2[2]);
                var days = Math.round((dt2 - dt1) / 86400000);
                mFim += days * 1440;
            }
            var diff = mFim - mIni;
            $('#afEvDuracaoPreview').val(diff > 0 ? formatDur(diff) : 'Inválido');
            if (afTimePicker) afTimePicker.syncFromInputs();
        }

        $('#afEvHoraInicio, #afEvHoraFim, #afEvDataFim, #afEvDiaInteiro').on('change input', function () {
            updateDuracaoPreview();
            syncModalEventoConcluirBtn();
        });

        $(document).on('click', '#afEvDurChips .af-dur-chip', function () {
            var dur = parseInt($(this).attr('data-dur'), 10) || 60;
            $('#afEvDiaInteiro').prop('checked', false);
            var hIni = $('#afEvHoraInicio').val() || '09:00';
            var dIni = $('#afEvDataInicio').val() || getTodayYmd();
            var startMin = hhmmToMin(hIni);
            var endTotal = startMin + dur;
            var dayOffset = Math.floor(endTotal / 1440);
            var endMinInDay = endTotal % 1440;
            var hFimStr = pad2(Math.floor(endMinInDay / 60)) + ':' + pad2(endMinInDay % 60);
            $('#afEvHoraInicio').val(hIni);
            $('#afEvDataFim').val(dayOffset > 0 ? addDaysYmd(dIni, dayOffset) : dIni);
            $('#afEvHoraFim').val(hFimStr);
            updateDuracaoPreview();
        });

        function syncRecorrenciaUi() {
            var t = $('#afEvRecTipo').val();
            $('#afEvRecDiasSemanaWrap').toggle(t === 'semanal');
            $('#afEvRecDiasMesWrap').toggle(t === 'mensal_dias');
            $('#afEvRecExtraWrap').css('display', t === 'nenhuma' ? 'none' : 'grid');
        }

        $('#afEvRecTipo').on('change', function () {
            var t = $(this).val();
            if (t === 'semanal' && $('#afEvWeekdayChips .af-wday-chip.is-active').length === 0) {
                var dStr = $('#afEvDataInicio').val() || getTodayYmd();
                var p = dStr.split('-');
                var w = new Date(p[0], p[1] - 1, p[2], 12).getDay();
                $('#afEvWeekdayChips .af-wday-chip[data-w="' + w + '"]').addClass('is-active');
            }
            if (t === 'mensal_dias' && $('#afEvMonthdayGrid .af-mday-btn.is-active').length === 0) {
                var dStr2 = $('#afEvDataInicio').val() || getTodayYmd();
                var md = parseInt(dStr2.slice(8, 10), 10);
                $('#afEvMonthdayGrid .af-mday-btn[data-m="' + md + '"]').addClass('is-active');
            }
            syncRecorrenciaUi();
        });

        $(document).on('click', '#afEvWeekdayChips .af-wday-chip', function () {
            $(this).toggleClass('is-active');
        });
        $(document).on('click', '#afEvMonthdayGrid .af-mday-btn', function () {
            $(this).toggleClass('is-active');
        });

        var osSearchTimer = null;
        var osSearchSeq = 0;

        function setLinkedOs(osInfo) {
            if (!osInfo || !(osInfo.os_id || osInfo.idOs)) {
                $('#afEvOsId').val('');
                $('#afEvOsBusca').val('');
                $('#afEvOsResultados').hide().empty();
                $('#afEvOsVinculadaCard').hide().empty();
                return;
            }

            var osId = Number(osInfo.os_id || osInfo.idOs);
            var cliente = osInfo.os_cliente || osInfo.nomeCliente || 'Consumidor Final';
            var status = osInfo.os_status || osInfo.status || '';
            var prod = osInfo.descricao_produto || '';
            var def = osInfo.defeito_texto || '';

            $('#afEvOsId').val(String(osId));
            $('#afEvOsBusca').val('');
            $('#afEvOsResultados').hide().empty();

            var cardHtml = '<div class="af-os-linked-head">'
                + '<span><strong><i class="bx bx-wrench"></i> O.S. #' + escapeHtml(osId) + '</strong> — ' + escapeHtml(cliente)
                + (status ? ' <span style="opacity:0.8;">(' + escapeHtml(status) + ')</span>' : '') + '</span>'
                + '<span class="af-os-linked-actions">'
                + (cfg.permissoes.verOs ? '<a href="' + escapeHtml(cfg.urls.osVisualizar + osId) + '" target="_blank" rel="noopener" style="font-size:11px;font-weight:700;color:#1d4ed8;text-decoration:underline;">Abrir O.S.</a>' : '')
                + '<button type="button" class="af-os-unlink-btn" id="afEvOsRemoverBtn">Remover vínculo</button>'
                + '</span>'
                + '</div>';
            if (prod) {
                cardHtml += '<div style="font-size:11.5px;color:#1e293b;"><strong>Aparelho:</strong> ' + escapeHtml(prod) + '</div>';
            }
            if (def) {
                cardHtml += '<div style="font-size:11.5px;color:#1e293b;"><strong>Defeito:</strong> ' + escapeHtml(def) + '</div>';
            }
            $('#afEvOsVinculadaCard').html(cardHtml).show();
        }

        function fetchOsSearch(term) {
            if (!cfg.urls.buscarOs) return;
            var seq = ++osSearchSeq;
            var qs = new URLSearchParams({ q: term || '' });
            fetch(cfg.urls.buscarOs + '?' + qs.toString(), { credentials: 'same-origin' })
                .then(function (r) { return r.json(); })
                .then(function (res) {
                    if (seq !== osSearchSeq) return;
                    var itens = (res && Array.isArray(res.itens)) ? res.itens : [];
                    if (!itens.length) {
                        $('#afEvOsResultados').html('<div style="padding:8px 10px;font-size:12px;color:#64748b;">Nenhuma O.S. encontrada.</div>').show();
                        return;
                    }
                    var html = '';
                    itens.forEach(function (it, idx) {
                        var subParts = [];
                        if (it.descricao_produto) subParts.push('Aparelho: ' + it.descricao_produto);
                        if (it.defeito_texto) subParts.push('Defeito: ' + it.defeito_texto);
                        if (!subParts.length && it.dataInicial) subParts.push('Criada em ' + it.dataInicial);
                        html += '<button type="button" class="af-os-search-item" data-os-idx="' + idx + '">'
                            + '<div><strong>O.S. #' + escapeHtml(it.idOs) + '</strong> — ' + escapeHtml(it.nomeCliente)
                            + (it.status ? ' <span style="color:#64748b;font-size:11px;">(' + escapeHtml(it.status) + ')</span>' : '') + '</div>'
                            + (subParts.length ? ('<div class="af-os-search-sub">' + escapeHtml(subParts.join(' • ')) + '</div>') : '')
                            + '</button>';
                    });
                    $('#afEvOsResultados').data('osItens', itens).html(html).show();
                })
                .catch(function () {});
        }

        $('#afEvOsBusca').on('focus', function () {
            if ($('#afEvOsResultados').is(':hidden')) {
                fetchOsSearch($(this).val());
            }
        }).on('input', function () {
            var q = $(this).val();
            clearTimeout(osSearchTimer);
            osSearchTimer = setTimeout(function () {
                fetchOsSearch(q);
            }, 220);
        });

        $(document).on('click', '#afEvOsResultados .af-os-search-item', function () {
            var idx = parseInt($(this).attr('data-os-idx'), 10);
            var itens = $('#afEvOsResultados').data('osItens') || [];
            var item = itens[idx];
            if (!item) return;
            setLinkedOs(item);
            if (!$.trim($('#afEvTitulo').val())) {
                $('#afEvTitulo').val('OS #' + item.idOs + ' - ' + (item.nomeCliente || 'Atendimento'));
            }
        });

        $(document).on('click', '#afEvOsRemoverBtn', function () {
            setLinkedOs(null);
        });

        $(document).on('click', function (e) {
            if (!$(e.target).closest('#afEvOsWrap').length) {
                $('#afEvOsResultados').hide();
            }
        });

        function fluxoPermiteConcluir(fluxoId) {
            var fid = Number(fluxoId || 0);
            var fl = state.fluxos.filter(function (f) { return Number(f.id) === fid; })[0];
            if (!fl || fl.permite_concluir === undefined || fl.permite_concluir === null) {
                return true;
            }
            return Number(fl.permite_concluir) === 1;
        }

        function syncModalEventoConcluirBtn() {
            var evId = $('#afEvId').val();
            var ext = state.currentEvExt || {};
            var fid = Number($('#afEvFluxoId').val() || ext.fluxo_id || 0);
            var podeConcluir = cfg.permissoes.editarAgenda
                && !!evId
                && !ext.concluido
                && !$('#afEvDiaInteiro').is(':checked')
                && fluxoPermiteConcluir(fid);
            $('#afBtnConcluirEvento').toggle(!!podeConcluir);
        }

        function syncEventFluxoLabels() {
            var fid = Number($('#afEvFluxoId').val());
            var fl = state.fluxos.filter(function (f) { return Number(f.id) === fid; })[0];
            if (fl && fl.tipo_rotulo === 'permanencia') {
                $('#afEvLblHoraIni').text('Hora Chegada');
                $('#afEvLblHoraFim').text('Hora Saída');
                if (afTimePicker) afTimePicker.setMode('permanencia');
                $('#afEvOsWrap').hide();
                setLinkedOs(null);
            } else {
                $('#afEvLblHoraIni').text('Hora Início');
                $('#afEvLblHoraFim').text('Hora Término');
                if (afTimePicker) afTimePicker.setMode('default');
                $('#afEvOsWrap').show();
            }
            syncModalEventoConcluirBtn();
        }

        $('#afEvFluxoId').on('change', function () {
            var fid = Number($(this).val());
            var fl = state.fluxos.filter(function (f) { return Number(f.id) === fid; })[0];
            if (fl && !$('#afEvId').val()) {
                $('#afEvCorCustom').val(fl.cor || '#0284c7');
            }
            syncEventFluxoLabels();
        });

        function applyEventoFieldsByScope(isUserSwitch) {
            var scope = $('input[name="afEvEscopo"]:checked').val();
            var isRec = $('#afEvIsRecorrente').val() === '1';
            var isDayOnly = (isRec && scope === 'excecao_dia');
            $('#afEvRecorrenciaBox').toggle(!isDayOnly);

            if (isUserSwitch && isRec && state.currentEvExt) {
                var ev = state.currentEvExt;
                if (scope === 'serie') {
                    $('#afEvTitulo').val(ev.serie_titulo || ev.titulo || '');
                    $('#afEvDescricao').val(ev.serie_descricao !== undefined ? ev.serie_descricao : (ev.descricao || ''));
                    $('#afEvDataInicio').val(ev.serie_data_inicio || ev.data_inicio || state.selectedDate);
                    $('#afEvDataFim').val(ev.serie_data_fim || ev.serie_data_inicio || ev.data_fim || state.selectedDate);
                    $('#afEvHoraInicio').val(ev.serie_hora_inicio || ev.hora_inicio || '09:00');
                    $('#afEvHoraFim').val(ev.serie_hora_fim || ev.hora_fim || '11:00');
                } else {
                    $('#afEvTitulo').val(ev.titulo || ev.serie_titulo || '');
                    $('#afEvDescricao').val(ev.descricao !== undefined ? ev.descricao : '');
                    $('#afEvDataInicio').val(ev.data_inicio || state.selectedDate);
                    $('#afEvDataFim').val(ev.data_fim || ev.data_inicio || state.selectedDate);
                    $('#afEvHoraInicio').val(ev.hora_inicio || '09:00');
                    $('#afEvHoraFim').val(ev.hora_fim || '11:00');
                }
                var dCur = $('#afEvDataInicio').val();
                if (dCur && dCur.length >= 7) {
                    state.miniCalYear = parseInt(dCur.slice(0, 4), 10);
                    state.miniCalMonth = parseInt(dCur.slice(5, 7), 10) - 1;
                }
                syncMiniCalToInput();
                updateDuracaoPreview();
            }
        }

        $('input[name="afEvEscopo"]').on('change', function () {
            applyEventoFieldsByScope(true);
        });

        function openEventModal(preset) {
            preset = preset || {};
            var editableFluxos = getEditableFluxos();
            if (editableFluxos.length === 0) {
                toast('Crie primeiro um fluxo antes de adicionar eventos.', 'error');
                openFluxosModal();
                return;
            }

            var flOpts = '';
            editableFluxos.forEach(function (f) {
                flOpts += '<option value="' + f.id + '">' + escapeHtml(f.nome) + '</option>';
            });
            $('#afEvFluxoId').html(flOpts);

            var isEdit = !!(preset.evento_id);
            var tituloInicial = preset.titulo || preset.title || preset.serie_titulo || '';
            var normalizedPreset = $.extend({}, preset, { titulo: tituloInicial });
            state.currentEvExt = isEdit ? normalizedPreset : null;
            $('#afEvId').val(isEdit ? preset.evento_id : '');
            $('#afEvDataOriginal').val(preset.data_original || preset.data_inicio || state.selectedDate);
            $('#afEvIsExcecao').val(preset.is_excecao ? '1' : '0');
            $('#afEvIsRecorrente').val(preset.is_recorrente ? '1' : '0');

            var chosenFluxo = preset.fluxo_id ? Number(preset.fluxo_id) : (getDefaultEventFluxoId() || Number(editableFluxos[0].id));
            if (!editableFluxos.some(function (f) { return Number(f.id) === chosenFluxo; })) {
                chosenFluxo = getDefaultEventFluxoId() || Number(editableFluxos[0].id);
            }
            $('#afEvFluxoId').val(String(chosenFluxo));

            var flObj = editableFluxos.filter(function (f) { return Number(f.id) === chosenFluxo; })[0] || editableFluxos[0];
            $('#afEvCorCustom').val(preset.cor_custom || preset.cor || (flObj ? flObj.cor : '#0284c7'));

            $('#afEvTitulo').val(tituloInicial);
            $('#afEvLocal').val(preset.local_ou_veiculo || '');
            $('#afEvDescricao').val(preset.descricao || '');
            syncEventFluxoLabels();
            if (preset.os_id && (!flObj || flObj.tipo_rotulo !== 'permanencia')) {
                setLinkedOs(preset);
            } else {
                setLinkedOs(null);
            }

            var dIni = preset.data_inicio || state.selectedDate || getTodayYmd();
            var dFim = preset.data_fim || dIni;
            $('#afEvDataInicio').val(dIni);
            $('#afEvDataFim').val(dFim);
            $('#afEvHoraInicio').val(preset.hora_inicio || '09:00');
            $('#afEvHoraFim').val(preset.hora_fim || '11:00');
            $('#afEvDiaInteiro').prop('checked', !!preset.dia_inteiro);

            state.miniCalYear = parseInt(dIni.slice(0, 4), 10);
            state.miniCalMonth = parseInt(dIni.slice(5, 7), 10) - 1;
            syncMiniCalToInput();

            $('#afEvRecTipo').val(preset.recorrencia_tipo || 'nenhuma');
            $('#afEvRecIntervalo').val(preset.recorrencia_intervalo || 1);
            $('#afEvRecFim').val(preset.recorrencia_fim || '');

            $('#afEvWeekdayChips .af-wday-chip').removeClass('is-active');
            if (preset.recorrencia_dias_semana) {
                String(preset.recorrencia_dias_semana).split(',').forEach(function (w) {
                    $('#afEvWeekdayChips .af-wday-chip[data-w="' + w.trim() + '"]').addClass('is-active');
                });
            }

            $('#afEvMonthdayGrid .af-mday-btn').removeClass('is-active');
            if (preset.recorrencia_dias_mes) {
                String(preset.recorrencia_dias_mes).split(',').forEach(function (m) {
                    $('#afEvMonthdayGrid .af-mday-btn[data-m="' + m.trim() + '"]').addClass('is-active');
                });
            }

            if (isEdit && preset.is_recorrente) {
                $('#afEvScopeBox').show();
                $('#afEvScopeDateLabel').text((preset.data_original || dIni).split('-').reverse().join('/'));
                $('input[name="afEvEscopo"][value="excecao_dia"]').prop('checked', true);
                $('#afBtnRestaurarDia').toggle(!!preset.is_excecao);
            } else {
                $('#afEvScopeBox').hide();
                $('input[name="afEvEscopo"][value="serie"]').prop('checked', true);
                $('#afBtnRestaurarDia').hide();
            }

            if (isEdit) {
                $('#afModalEventoTitle').text('Editar Agendamento');
                $('#afBtnExcluirEvento .button__text2').text(preset.is_recorrente ? 'Excluir Série' : 'Excluir');
                $('#afBtnExcluirEvento').show();
                syncModalEventoConcluirBtn();
                if (preset.google_url) {
                    $('#afEvGoogleLink').attr('href', preset.google_url).show();
                } else {
                    $('#afEvGoogleLink').hide();
                }
            } else {
                $('#afModalEventoTitle').text('Novo Agendamento');
                $('#afBtnExcluirEvento').hide();
                $('#afBtnConcluirEvento').hide();
                $('#afEvGoogleLink').hide();
            }

            syncRecorrenciaUi();
            applyEventoFieldsByScope(false);
            updateDuracaoPreview();
            syncEvExtrasDot();
            setEvModalTab('principal');
            updateMaposVhVar();
            if (afTimePicker) {
                afTimePicker.close();
                afTimePicker.syncFromInputs();
            }
            $('#afModalEvento').modal('show');
        }

        $('#afBtnNovoEvento').on('click', function () {
            openEventModal({
                fluxo_id: getDefaultEventFluxoId(),
                data_inicio: state.selectedDate,
                data_fim: state.selectedDate,
                hora_inicio: '09:00',
                hora_fim: '10:00'
            });
        });

        function executarSalvarEventoAjax(payload) {
            $.ajax({
                type: 'POST',
                url: cfg.urls.salvarEvento,
                data: payload,
                dataType: 'json',
                success: function (res) {
                    if (res && res.success) {
                        $('#afModalEvento').modal('hide');
                        toast(res.message || 'Agendamento salvo!');
                        reloadActiveView();
                    } else {
                        toast((res && res.message) || 'Não foi possível salvar.', 'error');
                    }
                },
                error: function () {
                    toast('Erro ao salvar agendamento.', 'error');
                }
            });
        }

        $('#afBtnSalvarEvento').on('click', function () {
            var evId = $('#afEvId').val();
            var isRec = $('#afEvIsRecorrente').val() === '1';
            var scope = isRec ? $('input[name="afEvEscopo"]:checked').val() : 'serie';

            var diasSem = [];
            $('#afEvWeekdayChips .af-wday-chip.is-active').each(function () {
                diasSem.push($(this).attr('data-w'));
            });
            var diasMes = [];
            $('#afEvMonthdayGrid .af-mday-btn.is-active').each(function () {
                diasMes.push($(this).attr('data-m'));
            });

            var payload = {
                id: evId,
                escopo_edicao: evId ? scope : 'serie',
                data_original: $('#afEvDataOriginal').val(),
                fluxo_id: $('#afEvFluxoId').val(),
                os_id: $('#afEvOsId').val() || '',
                titulo: $('#afEvTitulo').val(),
                local_ou_veiculo: $('#afEvLocal').val(),
                descricao: $('#afEvDescricao').val(),
                cor_custom: $('#afEvCorCustom').val(),
                data_inicio: $('#afEvDataInicio').val(),
                hora_inicio: $('#afEvHoraInicio').val(),
                data_fim: $('#afEvDataFim').val(),
                hora_fim: $('#afEvHoraFim').val(),
                dia_inteiro: $('#afEvDiaInteiro').is(':checked') ? 1 : 0,
                recorrencia_tipo: $('#afEvRecTipo').val(),
                recorrencia_intervalo: $('#afEvRecIntervalo').val(),
                recorrencia_dias_semana: diasSem.join(','),
                recorrencia_dias_mes: diasMes.join(','),
                recorrencia_fim: $('#afEvRecFim').val()
            };

            if (!$.trim(payload.titulo)) {
                toast('Informe um título para o agendamento.', 'error');
                $('#afEvTitulo').focus();
                return;
            }

            if (payload.dia_inteiro || !cfg.urls.verificarConflito || typeof window.Swal === 'undefined') {
                executarSalvarEventoAjax(payload);
                return;
            }

            $.ajax({
                type: 'GET',
                url: cfg.urls.verificarConflito,
                data: {
                    fluxo_id: payload.fluxo_id,
                    is_os: '0',
                    ignorar_evento_id: evId || 0,
                    ignorar_data_original: (evId && scope === 'excecao_dia') ? payload.data_original : '',
                    data_inicio: payload.data_inicio,
                    hora_inicio: payload.hora_inicio,
                    data_fim: payload.data_fim,
                    hora_fim: payload.hora_fim
                },
                dataType: 'json',
                success: function (chk) {
                    if (!chk || !chk.tem_conflito || !chk.conflitos || !chk.conflitos.length) {
                        executarSalvarEventoAjax(payload);
                        return;
                    }

                    var sug = chk.sugestao;
                    var html = '<div class="af-swal-box">'
                        + '<div>Você já está ocupado neste horário com o(s) seguinte(s) compromisso(s):</div>'
                        + '<div class="af-swal-list">';
                    chk.conflitos.forEach(function (c) {
                        html += '<div class="af-swal-row">'
                            + '<span><strong>' + escapeHtml(c.titulo) + '</strong>' + (c.fluxo_nome ? ' <small style="color:#64748b;">(' + escapeHtml(c.fluxo_nome) + ')</small>' : '') + '</span>'
                            + '<span style="white-space:nowrap;font-weight:700;color:#b91c1c;">' + escapeHtml(c.inicio_hm + ' – ' + c.fim_hm) + '</span>'
                            + '</div>';
                    });
                    html += '</div>';
                    if (sug) {
                        html += '<div class="af-swal-suggest"><i class="bx bx-time-five"></i> Próximo horário livre sugerido: ' + escapeHtml(sug.label) + '</div>';
                    }
                    html += '</div>';

                    Swal.fire({
                        title: 'Horário ocupado!',
                        html: html,
                        icon: 'warning',
                        showCancelButton: true,
                        showDenyButton: !!sug,
                        confirmButtonText: sug ? ('Usar ' + sug.hora_inicio + ' – ' + sug.hora_fim) : 'Salvar mesmo assim',
                        confirmButtonColor: sug ? '#16a34a' : '#d97706',
                        denyButtonText: 'Salvar mesmo assim',
                        denyButtonColor: '#d97706',
                        cancelButtonText: 'Cancelar'
                    }).then(function (r) {
                        if (r.isConfirmed && sug) {
                            payload.data_inicio = sug.data_inicio;
                            payload.hora_inicio = sug.hora_inicio;
                            payload.data_fim = sug.data_fim;
                            payload.hora_fim = sug.hora_fim;
                            $('#afEvDataInicio').val(sug.data_inicio);
                            $('#afEvHoraInicio').val(sug.hora_inicio);
                            $('#afEvDataFim').val(sug.data_fim);
                            $('#afEvHoraFim').val(sug.hora_fim);
                            syncMiniCalToInput();
                            updateDuracaoPreview();
                            executarSalvarEventoAjax(payload);
                        } else if ((r.isConfirmed && !sug) || r.isDenied) {
                            executarSalvarEventoAjax(payload);
                        }
                    });
                },
                error: function () {
                    executarSalvarEventoAjax(payload);
                }
            });
        });

        function abrirFluxoConclusao(tipoItem, id, dataOrig, modalToClose) {
            if (!id || !cfg.urls.previaConcluir) return;
            var now = new Date();
            var horaCli = pad2(now.getHours()) + ':' + pad2(now.getMinutes());

            $.ajax({
                type: 'GET',
                url: cfg.urls.previaConcluir,
                data: {
                    tipo_item: tipoItem,
                    id: id,
                    data_original: dataOrig || '',
                    hora_conclusao: horaCli
                },
                dataType: 'json',
                success: function (prev) {
                    if (!prev || !prev.success) {
                        toast((prev && prev.message) || 'Não foi possível preparar conclusão.', 'error');
                        return;
                    }

                    var itemInf = prev.item || {};
                    var sobrou = parseInt(prev.tempo_sobrou_min, 10) || 0;
                    var proximos = Array.isArray(prev.proximos) ? prev.proximos : [];
                    var temAdiantamento = !!prev.concluido_antes && sobrou >= 1 && proximos.length > 0;
                    var podeFinalizarOs = !!prev.is_os && prev.status_os_atual !== 'Finalizado' && prev.status_os_atual !== 'Faturado';

                    var html = '<div class="af-swal-box">'
                        + '<div><strong>' + escapeHtml(itemInf.titulo || '') + '</strong></div>'
                        + '<div style="font-size:12px;color:#475569;margin-top:2px;">Previsto: ' + escapeHtml(itemInf.hora_inicio + ' – ' + itemInf.hora_fim_previsto)
                        + (prev.concluido_antes ? (' • Término antecipado para <strong>' + escapeHtml(prev.novo_fim_item) + '</strong>') : '')
                        + '</div>';

                    if (prev.concluido_antes) {
                        html += '<div class="af-swal-suggest" style="background:#eff6ff;border-color:#bfdbfe;color:#1e3a8a;">'
                            + '<i class="bx bx-timer"></i> Tempo economizado: <strong>' + escapeHtml(formatDur(sobrou)) + '</strong>'
                            + '</div>';
                    }

                    if (temAdiantamento) {
                        html += '<div style="margin-top:8px;font-weight:700;font-size:12px;">Deseja adiantar os próximos agendamentos de hoje?</div>'
                            + '<div class="af-swal-list">';
                        proximos.forEach(function (px) {
                            html += '<div class="af-swal-row">'
                                + '<span><strong>' + escapeHtml(px.titulo) + '</strong></span>'
                                + '<span style="white-space:nowrap;">' + escapeHtml(px.atual_ini + '–' + px.atual_fim) + ' &rarr; <strong style="color:#15803d;">' + escapeHtml(px.novo_ini + '–' + px.novo_fim) + '</strong></span>'
                                + '</div>';
                        });
                        html += '</div>';
                    }

                    if (podeFinalizarOs) {
                        html += '<label style="display:flex;align-items:center;gap:6px;margin-top:10px;font-size:12.5px;font-weight:600;cursor:pointer;">'
                            + '<input type="checkbox" id="afSwalFinalizarOs" checked style="margin:0;"> Alterar status da O.S. para <strong>Finalizado</strong>'
                            + '</label>';
                    }
                    html += '</div>';

                    function enviarConclusao(adiantarFlag, finalizarOsFlag) {
                        $.ajax({
                            type: 'POST',
                            url: cfg.urls.concluirItem,
                            data: {
                                tipo_item: tipoItem,
                                id: id,
                                data_original: dataOrig || '',
                                hora_conclusao: horaCli,
                                adiantar_demais: adiantarFlag ? '1' : '0',
                                finalizar_os: finalizarOsFlag ? '1' : '0'
                            },
                            dataType: 'json',
                            success: function (res) {
                                if (res && res.success) {
                                    if (modalToClose) $(modalToClose).modal('hide');
                                    toast(res.message || 'Agendamento concluído!');
                                    reloadActiveView();
                                } else {
                                    toast((res && res.message) || 'Erro ao concluir.', 'error');
                                }
                            },
                            error: function () {
                                toast('Falha de comunicação ao concluir.', 'error');
                            }
                        });
                    }

                    if (typeof window.Swal === 'undefined') {
                        enviarConclusao(temAdiantamento, podeFinalizarOs);
                        return;
                    }

                    Swal.fire({
                        title: temAdiantamento ? 'Concluir antes do horário?' : 'Concluir agendamento',
                        html: html,
                        icon: 'question',
                        showCancelButton: true,
                        showDenyButton: temAdiantamento,
                        confirmButtonText: temAdiantamento ? ('Concluir e adiantar (-' + sobrou + ' min)') : 'Confirmar Conclusão',
                        confirmButtonColor: '#16a34a',
                        denyButtonText: 'Concluir sem alterar demais',
                        denyButtonColor: '#0284c7',
                        cancelButtonText: 'Cancelar'
                    }).then(function (r) {
                        var finOs = $('#afSwalFinalizarOs').is(':checked');
                        if (r.isConfirmed) {
                            enviarConclusao(temAdiantamento, finOs);
                        } else if (r.isDenied) {
                            enviarConclusao(false, finOs);
                        }
                    });
                },
                error: function () {
                    toast('Erro ao verificar adiantamento da agenda.', 'error');
                }
            });
        }

        $('#afBtnConcluirEvento').on('click', function () {
            var ext = state.currentEvExt || {};
            var id = Number($('#afEvId').val() || ext.evento_id || 0);
            var dataOrig = $('#afEvDataOriginal').val() || ext.data_original || ext.data_inicio || '';
            abrirFluxoConclusao('fluxo_evento', id, dataOrig, '#afModalEvento');
        });

        $('#afOsModalConcluir').on('click', function () {
            var ext = state.currentOsExt;
            if (!ext || !ext.id) return;
            abrirFluxoConclusao('os', Number(ext.id), ext.data_inicio || '', '#afModalDetalheOs');
        });

        $('#afBtnCancelarDia').on('click', function () {
            var evId = $('#afEvId').val();
            if (!evId) return;
            $.ajax({
                type: 'POST',
                url: cfg.urls.salvarEvento,
                data: {
                    id: evId,
                    escopo_edicao: 'cancelar_dia',
                    data_original: $('#afEvDataOriginal').val()
                },
                dataType: 'json',
                success: function (res) {
                    if (res && res.success) {
                        $('#afModalEvento').modal('hide');
                        toast(res.message || 'Cancelado neste dia.');
                        reloadActiveView();
                    } else {
                        toast((res && res.message) || 'Erro ao cancelar.', 'error');
                    }
                }
            });
        });

        $('#afBtnRestaurarDia').on('click', function () {
            var evId = $('#afEvId').val();
            if (!evId) return;
            $.ajax({
                type: 'POST',
                url: cfg.urls.salvarEvento,
                data: {
                    id: evId,
                    escopo_edicao: 'restaurar_dia',
                    data_original: $('#afEvDataOriginal').val()
                },
                dataType: 'json',
                success: function (res) {
                    if (res && res.success) {
                        $('#afModalEvento').modal('hide');
                        toast(res.message || 'Horário restaurado.');
                        reloadActiveView();
                    } else {
                        toast((res && res.message) || 'Erro ao restaurar.', 'error');
                    }
                }
            });
        });

        $('#afBtnExcluirEvento').on('click', function () {
            var evId = $('#afEvId').val();
            if (!evId || !confirm('Excluir toda esta série/agendamento permanentemente?')) return;
            $.ajax({
                type: 'POST',
                url: cfg.urls.excluirEvento,
                data: { id: evId },
                dataType: 'json',
                success: function (res) {
                    if (res && res.success) {
                        $('#afModalEvento').modal('hide');
                        toast(res.message || 'Excluído com sucesso!');
                        reloadActiveView();
                    } else {
                        toast((res && res.message) || 'Erro ao excluir.', 'error');
                    }
                }
            });
        });

        // ======================== MODAL GERENCIAR FLUXOS ========================
        function hasBusFluxo() {
            return state.fluxos.some(function (f) {
                return f.tipo_rotulo === 'permanencia' || String(f.slug || '').indexOf('onibus') !== -1;
            });
        }

        function showFluxosListView() {
            $('#afFluxosFormView, #afFluxosFooterForm').hide();
            $('#afFluxosListView, #afFluxosFooterList').show();
            $('#afModalFluxos .modal-body').scrollTop(0);
        }

        function showFluxosFormView() {
            $('#afFluxosListView, #afFluxosFooterList').hide();
            $('#afFluxosFormView, #afFluxosFooterForm').show();
            $('#afModalFluxos .modal-body').scrollTop(0);
        }

        function renderFluxosAdminList() {
            var total = state.fluxos.length;
            $('#afFluxosCountBadge').text(total === 1 ? '1 fluxo' : (total + ' fluxos'));
            var html = '';
            state.fluxos.forEach(function (f, idx) {
                var rotLabel = f.tipo_rotulo === 'permanencia' ? 'Chegada • Permanência • Saída' : 'Início • Término';
                var permiteConcluir = Number(f.permite_concluir !== undefined ? f.permite_concluir : 1) === 1;
                var concluirBadge = permiteConcluir
                    ? '<span class="af-fl-meta-pill is-done-on"><i class="bx bx-check-double"></i> Com conclusão</span>'
                    : '<span class="af-fl-meta-pill is-done-off">Sem conclusão</span>';
                var corHex = f.cor || '#0ea5e9';
                var tileStyle = 'background:' + escapeHtml(hexToRgba(corHex, 0.12)) + ';border-color:' + escapeHtml(hexToRgba(corHex, 0.28)) + ';color:' + escapeHtml(corHex) + ';';
                var isFirst = idx === 0;
                var isLast = idx === total - 1;
                var moveBtns = '';
                if (total > 1) {
                    moveBtns = '<button type="button" class="af-fl-icon-action is-move af-move-fluxo-btn' + (isFirst ? ' is-disabled-action' : '') + '" data-id="' + f.id + '" data-dir="-1" title="' + (isFirst ? 'Já está em primeiro' : 'Subir posição') + '" aria-label="Subir posição"' + (isFirst ? ' disabled aria-disabled="true"' : '') + '><i class="bx bx-chevron-up"></i></button>'
                        + '<button type="button" class="af-fl-icon-action is-move af-move-fluxo-btn' + (isLast ? ' is-disabled-action' : '') + '" data-id="' + f.id + '" data-dir="1" title="' + (isLast ? 'Já está por último' : 'Descer posição') + '" aria-label="Descer posição"' + (isLast ? ' disabled aria-disabled="true"' : '') + '><i class="bx bx-chevron-down"></i></button>';
                }
                html += '<div class="af-fluxo-card">'
                    + '<div class="af-fl-card-main">'
                    + '<div class="af-fl-icon-tile" style="' + tileStyle + '">'
                    + '<i class="bx ' + escapeHtml(f.icone || 'bx-calendar-event') + '"></i>'
                    + '</div>'
                    + '<div class="af-fl-card-body">'
                    + '<div class="af-fl-title-row">'
                    + '<div class="af-fl-title">' + escapeHtml(f.nome) + '</div>'
                    + (isFirst ? '<span class="af-fl-badge-principal"><i class="bx bxs-pin"></i> Inicial</span>' : '')
                    + '</div>'
                    + '<div class="af-fl-meta-pills">'
                    + '<span class="af-fl-meta-pill">' + escapeHtml(rotLabel) + '</span>'
                    + concluirBadge
                    + '</div>'
                    + (f.descricao ? '<div class="af-fl-desc">' + escapeHtml(f.descricao) + '</div>' : '')
                    + '</div>'
                    + '</div>'
                    + '<div class="af-fl-actions">'
                    + moveBtns
                    + '<button type="button" class="af-fl-icon-action is-edit af-edit-fluxo-btn" data-id="' + f.id + '" title="Editar fluxo" aria-label="Editar fluxo">'
                    + '<i class="bx bx-edit-alt"></i>'
                    + '</button>'
                    + (f.origem !== 'sistema_os'
                        ? '<button type="button" class="af-fl-icon-action is-delete af-del-fluxo-btn" data-id="' + f.id + '" title="Excluir fluxo" aria-label="Excluir fluxo"><i class="bx bx-trash"></i></button>'
                        : '')
                    + '</div>'
                    + '</div>';
            });
            $('#afFluxosListAdmin').html(html);
        }

        function resetFluxoForm() {
            $('#afFlId').val('');
            $('#afFluxoFormHeading').text('Novo Fluxo');
            $('#afFlNome').val('');
            $('#afFlDescricao').val('');
            $('#afFlTipoRotulo').val('permanencia').prop('disabled', false);
            $('#afFlCor').val('#0ea5e9');
            $('#afFlIcone').val('bx-calendar-event');
            $('#afFlVisivelPadrao').prop('checked', true);
            $('#afFlPermiteConcluir').prop('checked', false);
            $('#afFlColorSwatches .af-swatch').removeClass('is-active');
            $('#afFlColorSwatches .af-swatch[data-color="#0ea5e9"]').addClass('is-active');
            $('#afFlIconSwatches .af-icon-btn').removeClass('is-active');
            $('#afFlIconSwatches .af-icon-btn[data-icon="bx-calendar-event"]').addClass('is-active');
        }

        function openFluxosModal() {
            renderFluxosAdminList();
            resetFluxoForm();
            showFluxosListView();
            $('#afModalFluxos').modal('show');
        }

        $('#afBtnGerenciarFluxos').on('click', openFluxosModal);
        $('#afBtnAbrirNovoFluxo').on('click', function () {
            resetFluxoForm();
            showFluxosFormView();
            $('#afFlNome').focus();
        });
        $('#afBtnVoltarListaFluxo, #afBtnCancelarFormFluxo').on('click', function () {
            resetFluxoForm();
            showFluxosListView();
        });

        $('#afFlTipoRotulo').on('change', function () {
            if (!$('#afFlId').val()) {
                $('#afFlPermiteConcluir').prop('checked', $(this).val() !== 'permanencia');
            }
        });

        $(document).on('click', '#afFlColorSwatches .af-swatch', function () {
            var c = $(this).attr('data-color');
            $('#afFlCor').val(c);
            $('#afFlColorSwatches .af-swatch').removeClass('is-active');
            $(this).addClass('is-active');
        });
        $('#afFlCor').on('input change', function () {
            var c = String($(this).val() || '').toLowerCase();
            $('#afFlColorSwatches .af-swatch').removeClass('is-active');
            $('#afFlColorSwatches .af-swatch[data-color="' + c + '"]').addClass('is-active');
        });
        $(document).on('click', '#afFlIconSwatches .af-icon-btn', function () {
            var ic = $(this).attr('data-icon');
            $('#afFlIcone').val(ic);
            $('#afFlIconSwatches .af-icon-btn').removeClass('is-active');
            $(this).addClass('is-active');
        });

        $(document).on('click', '.af-edit-fluxo-btn', function () {
            var fid = Number($(this).attr('data-id'));
            var fl = state.fluxos.filter(function (f) { return Number(f.id) === fid; })[0];
            if (!fl) return;
            var corLower = String(fl.cor || '#0ea5e9').toLowerCase();
            $('#afFlId').val(fl.id);
            $('#afFluxoFormHeading').text('Editar Fluxo: ' + fl.nome);
            $('#afFlNome').val(fl.nome);
            $('#afFlDescricao').val(fl.descricao || '');
            $('#afFlTipoRotulo').val(fl.tipo_rotulo).prop('disabled', fl.origem === 'sistema_os');
            $('#afFlCor').val(fl.cor || '#0ea5e9');
            $('#afFlIcone').val(fl.icone);
            $('#afFlVisivelPadrao').prop('checked', Number(fl.visivel_padrao) === 1);
            $('#afFlPermiteConcluir').prop('checked', Number(fl.permite_concluir !== undefined ? fl.permite_concluir : 1) === 1);
            $('#afFlColorSwatches .af-swatch').removeClass('is-active');
            $('#afFlColorSwatches .af-swatch[data-color="' + corLower + '"]').addClass('is-active');
            $('#afFlIconSwatches .af-icon-btn').removeClass('is-active');
            $('#afFlIconSwatches .af-icon-btn[data-icon="' + fl.icone + '"]').addClass('is-active');
            showFluxosFormView();
            $('#afFlNome').focus();
        });

        // Reaplica ordenação salva quando fluxos são adicionados/excluídos no modal
        function syncFluxosAfterCrud(fluxosList) {
            state.fluxos = sortFluxosByOrderArray(fluxosList || [], state.fluxoOrdemCustom);
            var validIds = state.fluxos.map(function (f) { return Number(f.id); });
            state.fluxoOrdemCustom = (state.fluxoOrdemCustom || []).filter(function (id) {
                return validIds.indexOf(Number(id)) !== -1;
            });
            validIds.forEach(function (fid) {
                if (state.fluxoOrdemCustom.indexOf(fid) === -1 && state.fluxoOrdemCustom.length > 0) {
                    state.fluxoOrdemCustom.push(fid);
                }
            });
        }

        $(document).on('click', '.af-move-fluxo-btn', function () {
            if ($(this).prop('disabled') || $(this).hasClass('is-disabled-action')) return;
            var fid = Number($(this).attr('data-id'));
            var dir = parseInt($(this).attr('data-dir'), 10) || 0;
            if (!fid || !dir || state.fluxos.length <= 1) return;

            var idx = -1;
            for (var i = 0; i < state.fluxos.length; i++) {
                if (Number(state.fluxos[i].id) === fid) {
                    idx = i;
                    break;
                }
            }
            var targetIdx = idx + dir;
            if (idx === -1 || targetIdx < 0 || targetIdx >= state.fluxos.length) return;

            var oldFirstId = Number(state.fluxos[0].id);
            var arr = state.fluxos.slice();
            var moved = arr.splice(idx, 1)[0];
            arr.splice(targetIdx, 0, moved);

            state.fluxos = arr;
            state.fluxoOrdemCustom = arr.map(function (f) { return Number(f.id); }).filter(function (v) { return v > 0; });

            var newFirstId = Number(state.fluxos[0].id);
            if (newFirstId !== oldFirstId) {
                state.selectedFluxoId = newFirstId;
                state.expandedItemIds = {};
                reloadActiveView();
                toast('Fluxo inicial salvo: ' + state.fluxos[0].nome);
            }

            renderFluxosAdminList();
            renderFluxoChips();
            persistSessionState({ immediateServer: true });
        });

        $(document).on('click', '.af-del-fluxo-btn', function () {
            var fid = Number($(this).attr('data-id'));
            if (!confirm('Excluir este fluxo e todos os seus agendamentos?')) return;
            $.ajax({
                type: 'POST',
                url: cfg.urls.excluirFluxo,
                data: { id: fid },
                dataType: 'json',
                success: function (res) {
                    if (res && res.success) {
                        syncFluxosAfterCrud(res.fluxos || []);
                        if (Number(state.selectedFluxoId) === fid) {
                            state.selectedFluxoId = getDefaultSelectedFluxoId();
                        }
                        renderFluxosAdminList();
                        renderFluxoChips();
                        reloadActiveView();
                        persistSessionState({ immediateServer: true });
                        toast(res.message || 'Fluxo excluído.');
                    } else {
                        toast((res && res.message) || 'Não foi possível excluir.', 'error');
                    }
                }
            });
        });

        function salvarFluxoAjax(payload) {
            $.ajax({
                type: 'POST',
                url: cfg.urls.salvarFluxo,
                data: payload,
                dataType: 'json',
                success: function (res) {
                    if (res && res.success) {
                        syncFluxosAfterCrud(res.fluxos || []);
                        if (res.id) {
                            state.selectedFluxoId = Number(res.id);
                        }
                        renderFluxosAdminList();
                        renderFluxoChips();
                        reloadActiveView();
                        persistSessionState({ immediateServer: true });
                        resetFluxoForm();
                        showFluxosListView();
                        toast(res.message || 'Fluxo salvo!');
                    } else {
                        toast((res && res.message) || 'Erro ao salvar fluxo.', 'error');
                    }
                }
            });
        }

        $('#afBtnSalvarFluxo').on('click', function () {
            salvarFluxoAjax({
                id: $('#afFlId').val(),
                nome: $('#afFlNome').val(),
                descricao: $('#afFlDescricao').val(),
                tipo_rotulo: $('#afFlTipoRotulo').val(),
                cor: $('#afFlCor').val(),
                icone: $('#afFlIcone').val(),
                visivel_padrao: $('#afFlVisivelPadrao').is(':checked') ? 1 : 0,
                permite_concluir: $('#afFlPermiteConcluir').is(':checked') ? 1 : 0
            });
        });

        // Expõe gatilho global para botão no Guia do módulo Agenda
        window.MaposAgendaCriarModeloOnibus = function () {
            salvarFluxoAjax({ preset: 'onibus' });
        };

        // ======================== MODAL GOOGLE AGENDA ZERO-API ========================
        function syncGoogleModalFeed() {
            var url = $('#afGoogleFeedSelect').val() || cfg.urls.icsFeedBase;
            $('#afGoogleFeedUrl').val(url);
            $('#afBtnBaixarFeedIcs').attr('href', url + '?download=1');
            var cidParam = encodeURIComponent(url.replace(/^https?:\/\//i, 'webcal://'));
            $('#afBtnAssinarGoogle').attr('href', 'https://calendar.google.com/calendar/r?cid=' + cidParam);
        }

        function openGoogleModal() {
            var feedOpts = '<option value="' + escapeHtml(cfg.urls.icsFeedBase) + '">Todos os Fluxos + OS Agendadas</option>';
            state.fluxos.forEach(function (f) {
                feedOpts += '<option value="' + escapeHtml(cfg.urls.icsFluxoBase + f.ics_token) + '">Somente Fluxo: ' + escapeHtml(f.nome) + '</option>';
            });
            $('#afGoogleFeedSelect').html(feedOpts);
            syncGoogleModalFeed();

            var impOpts = '';
            getEditableFluxos().forEach(function (f) {
                impOpts += '<option value="' + f.id + '">' + escapeHtml(f.nome) + '</option>';
            });
            $('#afGoogleImportFluxo').html(impOpts || '<option value="">Crie um fluxo personalizado primeiro</option>');
            $('#afModalGoogle').modal('show');
        }

        $('#afBtnGoogleAgenda').on('click', openGoogleModal);
        $('#afGoogleFeedSelect').on('change', syncGoogleModalFeed);

        $('#afBtnCopiarFeedIcs').on('click', function () {
            var txt = $('#afGoogleFeedUrl').val();
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(txt).then(function () {
                    toast('Link .ics copiado!');
                });
            } else {
                document.getElementById('afGoogleFeedUrl').select();
                document.execCommand('copy');
                toast('Link .ics copiado!');
            }
        });

        $('#afBtnSyncIcsUrl').on('click', function () {
            var fid = $('#afGoogleImportFluxo').val();
            var url = $('#afGoogleImportUrl').val().trim();
            if (!fid || !url) {
                toast('Escolha um fluxo de destino e informe a URL .ics do Google Agenda.', 'error');
                return;
            }
            $.ajax({
                type: 'POST',
                url: cfg.urls.sincronizarIcs,
                data: { fluxo_id: fid, ics_url: url },
                dataType: 'json',
                success: function (res) {
                    toast((res && res.message) || 'Sincronização executada.', res && res.success ? 'success' : 'error');
                    if (res && res.success) reloadActiveView();
                },
                error: function () {
                    toast('Falha ao sincronizar URL .ics.', 'error');
                }
            });
        });

        $('#afBtnImportIcsFile').on('click', function () {
            var fid = $('#afGoogleImportFluxo').val();
            var fileInput = document.getElementById('afGoogleImportFile');
            if (!fid || !fileInput || !fileInput.files || !fileInput.files[0]) {
                toast('Escolha o fluxo de destino e selecione um arquivo .ics.', 'error');
                return;
            }
            var csrfName = $('meta[name="csrf-token-name"]').attr('content');
            var csrfCookie = $('meta[name="csrf-cookie-name"]').attr('content');
            var cookieMatch = document.cookie.match(new RegExp('(^| )' + csrfCookie + '=([^;]+)'));
            var fd = new FormData();
            fd.append('fluxo_id', fid);
            fd.append('arquivo_ics', fileInput.files[0]);
            if (csrfName && cookieMatch) {
                fd.append(csrfName, cookieMatch[2]);
            }

            fetch(cfg.urls.sincronizarIcs, {
                method: 'POST',
                body: fd,
                credentials: 'same-origin'
            })
                .then(function (r) { return r.json(); })
                .then(function (res) {
                    refreshCsrfForms();
                    toast((res && res.message) || 'Arquivo processado.', res && res.success ? 'success' : 'error');
                    if (res && res.success) {
                        fileInput.value = '';
                        reloadActiveView();
                    }
                })
                .catch(function () {
                    toast('Erro ao importar arquivo .ics.', 'error');
                });
        });

        // ======================== TOUR PASSO A PASSO (POP-UP ÚNICO + REABERTURA) ========================
        var TOUR_STORAGE_KEY = 'mapos_af_tour_v1_done_' + (cfg.userId || 0);
        var tourSteps = [
            {
                icon: 'bx-git-branch',
                color: '#0284c7',
                title: '1. Fluxo Único por Visualização',
                desc: 'Cada pílula representa um fluxo independente — começando por Agenda Geral & O.S., além de fluxos extras como Horários de Ônibus, Entregas ou Revisões.',
                preview: '<strong>Dica rápida:</strong> selecione um fluxo por vez nas pílulas acima do calendário para manter a linha do tempo limpa e organizada. Clique em <strong>Fluxos</strong> para criar novos fluxos.',
                showBusPreset: false
            },
            {
                icon: 'bx-bus',
                color: '#d97706',
                title: '2. Fluxo de Ônibus: Chegada • Permanência • Saída',
                desc: 'Ideal para pátio, guichê ou oficina: cadastre horários de chegada e saída (ex.: 09:00 às 11:00) e acompanhe a barra vertical proporcional com contador ao vivo.',
                preview: '<div style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;"><span><strong>Exemplo:</strong> Chegada 09:00 • Permanência 2h • Saída 11:00</span><span class="label label-warning">Ao vivo: Em permanência</span></div>',
                showBusPreset: !!cfg.permissoes.editarAgenda
            },
            {
                icon: 'bx-time-five',
                color: '#ef4444',
                title: '3. Mês ↔ Fluxo Diário & Linha Central Ao Vivo',
                desc: 'Comece na visão Mensal e clique em qualquer dia para entrar direto no Fluxo Diário daquela data.',
                preview: 'No dia de hoje, a linha vermelha <strong>AGORA</strong> fica centralizada enquanto o dia avança. Clique na seta do card para expandir os detalhes sem sobrepor os horários seguintes, ou toque no card para visualizar antes de editar.',
                showBusPreset: false
            },
            {
                icon: 'bx-wrench',
                color: '#436eee',
                title: '4. Agendamento nas Ordens de Serviço',
                desc: 'Ao criar ou editar qualquer O.S., abra a aba Agendamento para marcar dia e hora de início e finalização sem alterar as datas originais da O.S.',
                preview: 'A aba mostra a <strong>Prévia dos Fluxos no Dia</strong> (com o botão <strong>Usar horário</strong> para encaixar o atendimento na janela de um ônibus) e alerta automaticamente se o técnico já tiver outra O.S. no horário.',
                showBusPreset: false
            },
            {
                icon: 'bxl-google',
                color: '#10b981',
                title: '5. Recorrência & Google Agenda sem API',
                desc: 'Agende repetições diárias, por dias da semana (D..S) ou dias do mês (5, 15, 25), com ajuste ou cancelamento de apenas 1 dia específico.',
                preview: 'No botão <strong>Google Agenda</strong> você assina o link <code>.ics</code> com sua própria conta Google em 1 clique ou importa eventos do Google Agenda sem precisar configurar chave de API.',
                showBusPreset: false
            }
        ];
        var tourIndex = 0;

        function markTourSeen() {
            try {
                localStorage.setItem(TOUR_STORAGE_KEY, '1');
            } catch (e) {}
        }

        function renderTourStep() {
            var total = tourSteps.length;
            var step = tourSteps[tourIndex] || tourSteps[0];
            $('#afTourStepBadge').text('Passo ' + (tourIndex + 1) + ' de ' + total);
            $('#afTourIconBox').css('background', step.color);
            $('#afTourIcon').attr('class', 'bx ' + step.icon);
            $('#afTourTitle').text(step.title);
            $('#afTourDesc').text(step.desc);
            $('#afTourPreview').html(step.preview);

            var dotsHtml = '';
            for (var i = 0; i < total; i++) {
                dotsHtml += '<button type="button" class="af-tour-dot ' + (i === tourIndex ? 'is-active' : '') + '" data-tour-step="' + i + '" aria-label="Ir ao passo ' + (i + 1) + '"></button>';
            }
            $('#afTourDots').html(dotsHtml);

            $('#afTourBtnPrev').toggle(tourIndex > 0);
            $('#afTourBtnAction').toggle(!!step.showBusPreset && !hasBusFluxo());
            $('#afTourNextTxt').text(tourIndex >= total - 1 ? 'Concluir' : 'Próximo');
            $('#afTourBtnNext .button__icon i').attr('class', 'bx ' + (tourIndex >= total - 1 ? 'bx-check' : 'bx-chevron-right'));
        }

        function openTour(startIdx) {
            tourIndex = Math.max(0, Math.min(tourSteps.length - 1, startIdx || 0));
            renderTourStep();
            $('#afModalTour').modal('show');
        }

        $(document).on('click', '#afTourDots .af-tour-dot', function () {
            tourIndex = parseInt($(this).attr('data-tour-step'), 10) || 0;
            renderTourStep();
        });

        $('#afTourBtnPrev').on('click', function () {
            if (tourIndex > 0) {
                tourIndex--;
                renderTourStep();
            }
        });

        $('#afTourBtnNext').on('click', function () {
            if (tourIndex < tourSteps.length - 1) {
                tourIndex++;
                renderTourStep();
            } else {
                markTourSeen();
                $('#afModalTour').modal('hide');
            }
        });

        $('#afTourBtnPular').on('click', function () {
            markTourSeen();
            $('#afModalTour').modal('hide');
        });

        $('#afTourBtnAction').on('click', function () {
            salvarFluxoAjax({ preset: 'onibus' });
        });

        $('#afModalTour').on('hidden hidden.bs.modal', function () {
            markTourSeen();
        });

        $('#afStartTourBtn').on('click', function () {
            openTour(0);
        });

        var resizeDiaTimer = null;
        var lastResizeW = window.innerWidth;
        var lastResizeH = window.innerHeight;
        $(window).on('resize', function () {
            var curW = window.innerWidth;
            var curH = window.innerHeight;
            if (curW === lastResizeW && Math.abs(curH - lastResizeH) < 180) {
                return;
            }
            clearTimeout(resizeDiaTimer);
            resizeDiaTimer = setTimeout(function () {
                lastResizeW = window.innerWidth;
                lastResizeH = window.innerHeight;
                if (state.viewMode === 'mes') {
                    captureMonthStageHeight();
                    return;
                }
                var hNew = resolveDayStageHeight();
                var diaEl = document.getElementById('afDiaContainer');
                if (diaEl && hNew > 180 && Math.abs((state.stageHeight || 0) - hNew) > 6) {
                    state.stageHeight = hNew;
                    diaEl.style.height = hNew + 'px';
                }
                $('#afSelectedDateHuman').text(formatDateHuman(state.selectedDate));
                recomputeTimelineLayout();
                syncDayHorizontalScrollHint();
            }, 120);
        });

        renderFluxoChips();
        if (state.viewMode === 'dia') {
            setMode('dia', state.selectedDate, { preserveLiveLock: true, preserveScroll: true, skipPersist: true });
        } else {
            loadAndRenderMonth();
        }
        if (state.pendingPageScrollY !== null && state.pendingPageScrollY > 0) {
            var targetPageY = state.pendingPageScrollY;
            state.pendingPageScrollY = null;
            requestAnimationFrame(function () {
                window.scrollTo(0, targetPageY);
                setTimeout(function () {
                    window.scrollTo(0, targetPageY);
                }, 140);
            });
        }

        // Exibe o tour passo a passo automaticamente apenas na primeira visita ao módulo Agenda
        if (cfg.context === 'modulo' && $('#afModalTour').length) {
            var alreadyDone = false;
            try {
                alreadyDone = localStorage.getItem(TOUR_STORAGE_KEY) === '1';
            } catch (e) {}
            if (!alreadyDone) {
                setTimeout(function () {
                    openTour(0);
                }, 260);
            }
        }
    }

    $(document).ready(function () {
        initAgendaWidget();
    });

    window.MaposAgendaFluxosInit = initAgendaWidget;
})(jQuery);
