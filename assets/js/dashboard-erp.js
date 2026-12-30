(function ($) {
    'use strict';

    var STORAGE_VALORES_KEY = 'mapos_ocultar_valores';
    var MESES_CURTOS = ['Jan', 'Fev', 'Mar', 'Abr', 'Mai', 'Jun', 'Jul', 'Ago', 'Set', 'Out', 'Nov', 'Dez'];
    var MESES_LONGOS = ['Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho', 'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'];
    var PAY_COLORS = ['#0284c7', '#10b981', '#f59e0b', '#8b5cf6', '#ef4444', '#06b6d4', '#ec4899', '#64748b'];

    function isDarkTheme() {
        return document.documentElement.classList.contains('mapos-theme-dark')
            || document.body.classList.contains('dark')
            || document.body.classList.contains('puredark')
            || document.body.classList.contains('darkviolet')
            || document.body.classList.contains('darkorange')
            || !!document.querySelector('.dash-erp-root.is-default-dark-cards');
    }

    function fmtBRL(val) {
        var n = Number(val || 0);
        if (!isFinite(n)) n = 0;
        return new Intl.NumberFormat('pt-BR', {
            style: 'currency',
            currency: 'BRL',
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }).format(n);
    }

    function fmtBRLCompact(val) {
        var n = Number(val || 0);
        if (!isFinite(n)) n = 0;
        if (Math.abs(n) >= 1000) {
            return new Intl.NumberFormat('pt-BR', {
                style: 'currency',
                currency: 'BRL',
                notation: 'compact',
                maximumFractionDigits: 1
            }).format(n);
        }
        return new Intl.NumberFormat('pt-BR', {
            style: 'currency',
            currency: 'BRL',
            maximumFractionDigits: 0
        }).format(n);
    }

    function fmtQtd(q) {
        var n = Number(q || 0);
        if (Math.floor(n) === n) return String(n);
        return n.toLocaleString('pt-BR', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
    }

    function esc(str) {
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function iniciais(nome) {
        var parts = String(nome || '?').trim().split(/\s+/).filter(Boolean);
        if (parts.length === 0) return '?';
        if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
        return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
    }

    function notify(msg, type) {
        if (typeof window.showMaposToast === 'function') {
            window.showMaposToast(msg, type || 'success', 2600);
        } else if (window.Swal && typeof window.Swal.fire === 'function') {
            window.Swal.fire({ toast: true, position: 'top-end', icon: type || 'success', title: msg, showConfirmButton: false, timer: 2400 });
        }
    }

    function syncVisualViewportVar() {
        var vh = window.visualViewport ? window.visualViewport.height : window.innerHeight;
        document.documentElement.style.setProperty('--mapos-vh', Math.round(vh) + 'px');
    }

    function shiftMonth(ano, mes, delta) {
        var d = new Date(ano, mes - 1 + delta, 1);
        return { ano: d.getFullYear(), mes: d.getMonth() + 1 };
    }

    function pad2(n) {
        return n < 10 ? ('0' + n) : String(n);
    }

    function currentYm() {
        var d = new Date();
        return d.getFullYear() + '-' + pad2(d.getMonth() + 1);
    }

    function todayYmd() {
        var d = new Date();
        return d.getFullYear() + '-' + pad2(d.getMonth() + 1) + '-' + pad2(d.getDate());
    }

    function shiftYm(ym, deltaMonths) {
        var parts = String(ym || currentYm()).split('-');
        var y = parseInt(parts[0], 10) || new Date().getFullYear();
        var m = parseInt(parts[1], 10) || (new Date().getMonth() + 1);
        var d = new Date(y, m - 1 + deltaMonths, 1);
        var out = d.getFullYear() + '-' + pad2(d.getMonth() + 1);
        var maxYm = currentYm();
        return out > maxYm ? maxYm : out;
    }

    function shiftYmd(ymd, deltaDays) {
        var parts = String(ymd || todayYmd()).split('-');
        var y = parseInt(parts[0], 10) || new Date().getFullYear();
        var m = parseInt(parts[1], 10) || (new Date().getMonth() + 1);
        var day = parseInt(parts[2], 10) || new Date().getDate();
        var d = new Date(y, m - 1, day + deltaDays, 12, 0, 0);
        var out = d.getFullYear() + '-' + pad2(d.getMonth() + 1) + '-' + pad2(d.getDate());
        var maxYmd = todayYmd();
        return out > maxYmd ? maxYmd : out;
    }

    function enableDragRail(el) {
        if (!el || el.getAttribute('data-dash-drag') === '1') return;
        el.setAttribute('data-dash-drag', '1');
        var down = false, dragged = false, startX = 0, startScroll = 0, suppressUntil = 0;

        el.addEventListener('mousedown', function (e) {
            if (e.button !== 0) return;
            down = true;
            dragged = false;
            startX = e.pageX;
            startScroll = el.scrollLeft;
        });
        document.addEventListener('mousemove', function (e) {
            if (!down) return;
            var dx = e.pageX - startX;
            if (!dragged && Math.abs(dx) > 5) {
                dragged = true;
                el.classList.add('is-dragging');
            }
            if (dragged) {
                e.preventDefault();
                el.scrollLeft = startScroll - dx;
            }
        });
        function end() {
            if (!down) return;
            if (dragged) suppressUntil = Date.now() + 150;
            down = false;
            dragged = false;
            el.classList.remove('is-dragging');
        }
        document.addEventListener('mouseup', end);
        window.addEventListener('blur', end);
        el.addEventListener('click', function (e) {
            if (Date.now() < suppressUntil) {
                e.preventDefault();
                e.stopPropagation();
            }
        }, true);
    }

    function initDashboard() {
        var cfg = window.MAPOS_DASH_CONFIG || {};
        var initData = window.MAPOS_DASH_DATA || {};
        var ajaxUrls = cfg.urls || {};
        var activeRequests = {};
        var charts = {};
        var widgetPrefsState = $.extend({}, initData.widgetPrefs || {});
        var wpSaveTimer = null;
        var wpSaveInFlight = false;
        var wpSaveDirty = false;
        var wpSaveRetry = 0;

        function buildWidgetPrefsBody() {
            var params = new URLSearchParams();
            params.set('widget_prefs', JSON.stringify(widgetPrefsState));
            var csrfName = $('meta[name="csrf-token-name"]').attr('content') || '';
            var csrfCookie = $('meta[name="csrf-cookie-name"]').attr('content') || '';
            if (csrfName && csrfCookie && typeof window.getCookie === 'function') {
                var tok = window.getCookie(csrfCookie);
                if (tok) params.set(csrfName, tok);
            } else if (csrfName && csrfCookie) {
                var esc = String(csrfCookie).replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
                var m = document.cookie.match(new RegExp('(?:^|; )' + esc + '=([^;]*)'));
                if (m) params.set(csrfName, decodeURIComponent(m[1]));
            }
            return params;
        }

        function flushWidgetPrefsAjax() {
            if (!ajaxUrls.salvarPrefs) return;
            clearTimeout(wpSaveTimer);
            wpSaveTimer = null;
            if (wpSaveInFlight) {
                wpSaveDirty = true;
                return;
            }
            wpSaveInFlight = true;
            wpSaveDirty = false;
            $.ajax({
                url: ajaxUrls.salvarPrefs,
                type: 'POST',
                dataType: 'json',
                data: { widget_prefs: JSON.stringify(widgetPrefsState) }
            }).done(function () {
                wpSaveRetry = 0;
            }).fail(function (jqXHR) {
                if (jqXHR && jqXHR.status === 403 && wpSaveRetry < 1) {
                    wpSaveRetry += 1;
                    wpSaveDirty = true;
                    setTimeout(function () {
                        if (!wpSaveInFlight && wpSaveDirty) {
                            flushWidgetPrefsAjax();
                        }
                    }, 180);
                }
            }).always(function () {
                wpSaveInFlight = false;
                if (wpSaveDirty && !wpSaveTimer) {
                    if (wpSaveRetry === 0) {
                        flushWidgetPrefsAjax();
                    }
                }
            });
        }

        function flushWidgetPrefsOnUnload() {
            if (!ajaxUrls.salvarPrefs) return;
            if (!wpSaveTimer && !wpSaveDirty) return;
            clearTimeout(wpSaveTimer);
            wpSaveTimer = null;
            wpSaveDirty = false;
            if (typeof window.fetch === 'function') {
                try {
                    window.fetch(ajaxUrls.salvarPrefs, {
                        method: 'POST',
                        credentials: 'same-origin',
                        keepalive: true,
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: buildWidgetPrefsBody().toString()
                    });
                } catch (err) {}
            }
        }

        window.addEventListener('pagehide', flushWidgetPrefsOnUnload);
        window.addEventListener('beforeunload', flushWidgetPrefsOnUnload);

        function saveWidgetPref(patch, immediate) {
            if (!ajaxUrls.salvarPrefs || !patch || typeof patch !== 'object') return;
            widgetPrefsState = $.extend({}, widgetPrefsState, patch);
            wpSaveDirty = true;
            if (immediate) {
                flushWidgetPrefsAjax();
                return;
            }
            clearTimeout(wpSaveTimer);
            wpSaveTimer = setTimeout(flushWidgetPrefsAjax, 280);
        }

        function escAttrDelta(str) {
            return String(str || '')
                .replace(/&/g, '&amp;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;');
        }

        function buildKpiTooltip(kp, kpiObj) {
            var oculto = (kp && kp.comparativo_tooltip) || '';
            if (!kp || !kpiObj) {
                return { real: oculto, oculto: oculto };
            }
            var perAtu = kp.comparativo_periodo_atual || kp.periodo_label || 'Atual';
            var perAnt = kp.comparativo_periodo_anterior || 'Anterior';
            var vAtu = kpiObj.atual_comparado !== undefined ? kpiObj.atual_comparado : (kpiObj.valor || 0);
            var vAnt = kpiObj.anterior !== undefined ? kpiObj.anterior : 0;
            return {
                real: perAtu + ': ' + fmtBRL(vAtu) + ' · ' + perAnt + ': ' + fmtBRL(vAnt),
                oculto: oculto
            };
        }

        function buildDeltaHtml(pct, invertColor, tooltipReal, tooltipOculto) {
            var tipReal = tooltipReal || '';
            var tipOculto = tooltipOculto || tipReal;
            var activeTip = isValoresOcultos() ? tipOculto : tipReal;
            var titleAttr = tipReal
                ? ' title="' + escAttrDelta(activeTip) + '" data-tooltip-real="' + escAttrDelta(tipReal) + '" data-tooltip-oculto="' + escAttrDelta(tipOculto) + '"'
                : '';
            if (pct === null || pct === undefined) {
                return '<span class="dash-delta-badge is-flat"' + titleAttr + '>novo</span>';
            }
            var p = Number(pct || 0);
            if (Math.abs(p) < 0.05) {
                return '<span class="dash-delta-badge is-flat"' + titleAttr + '>0%</span>';
            }
            var up = p > 0;
            var good = invertColor ? !up : up;
            var cls = good ? 'is-up' : 'is-down';
            var icon = up ? 'bx-trending-up' : 'bx-trending-down';
            var sinal = up ? '+' : '';
            return '<span class="dash-delta-badge ' + cls + '"' + titleAttr + '><i class="bx ' + icon + '"></i> ' + sinal + p.toFixed(1).replace('.', ',') + '%</span>';
        }

        function abortPrev(key) {
            if (activeRequests[key] && typeof activeRequests[key].abort === 'function') {
                activeRequests[key].abort();
            }
        }

        function chartColors() {
            var dark = isDarkTheme();
            return {
                text: dark ? '#cbd5e1' : '#475569',
                grid: dark ? 'rgba(148, 163, 184, 0.14)' : 'rgba(15, 23, 42, 0.08)',
                tooltipBg: dark ? '#0f172a' : '#1e293b'
            };
        }

        // Ocultar / Mostrar valores sensíveis global
        function aplicarValoresOcultos(ocultar) {
            var $body = $(document.body);
            var $btn = $('#btnToggleValoresPainel');
            if (ocultar) {
                $body.addClass('mapos-valores-ocultos');
                $('.js-valor-sensivel').each(function () {
                    var $el = $(this);
                    if ($el.attr('data-valor-real') === undefined) {
                        $el.attr('data-valor-real', $el.text());
                    }
                    $el.text('R$ •••••');
                });
                if ($btn.length) {
                    $btn.attr('aria-pressed', 'true');
                    $btn.find('i').attr('class', 'bx bx-show');
                    $btn.find('.js-toggle-label').text('Mostrar Valores');
                }
                $('.dash-delta-badge[data-tooltip-real]').each(function () {
                    var $b = $(this);
                    $b.attr('title', $b.attr('data-tooltip-oculto') || '');
                });
            } else {
                $body.removeClass('mapos-valores-ocultos');
                $('.js-valor-sensivel').each(function () {
                    var $el = $(this);
                    var real = $el.attr('data-valor-real');
                    if (real !== undefined) {
                        $el.text(real);
                    }
                });
                if ($btn.length) {
                    $btn.attr('aria-pressed', 'false');
                    $btn.find('i').attr('class', 'bx bx-hide');
                    $btn.find('.js-toggle-label').text('Ocultar Valores');
                }
                $('.dash-delta-badge[data-tooltip-real]').each(function () {
                    var $b = $(this);
                    $b.attr('title', $b.attr('data-tooltip-real') || '');
                });
            }
        }

        function isValoresOcultos() {
            return document.body.classList.contains('mapos-valores-ocultos');
        }

        function setSensitiveText($el, text) {
            $el.attr('data-valor-real', text);
            $el.text(isValoresOcultos() ? 'R$ •••••' : text);
        }

        var initialHidden = false;
        try {
            initialHidden = window.localStorage && window.localStorage.getItem(STORAGE_VALORES_KEY) === '1';
        } catch (e) {}
        aplicarValoresOcultos(initialHidden);

        $(document).on('click', '#btnToggleValoresPainel', function () {
            var next = !isValoresOcultos();
            try { if (window.localStorage) window.localStorage.setItem(STORAGE_VALORES_KEY, next ? '1' : '0'); } catch (e) {}
            aplicarValoresOcultos(next);
        });

        $(document).on('click', '.js-mostrar-valores-btn', function () {
            try { if (window.localStorage) window.localStorage.setItem(STORAGE_VALORES_KEY, '0'); } catch (e) {}
            aplicarValoresOcultos(false);
        });

        // Motor de Layout Mosaico / Masonry Bento (encaixa cada card pela altura real, sem espaço morto)
        var MASONRY_ROW_UNIT = 8;
        var MASONRY_GAP_Y = 16;
        var masonryRaf = null;

        function layoutMasonryGrid() {
            var grid = document.getElementById('dashGrid');
            if (!grid) return;
            var widgets = grid.querySelectorAll(':scope > .dash-widget');
            if (window.innerWidth <= 1020) {
                grid.classList.remove('is-masonry-ready');
                for (var i = 0; i < widgets.length; i++) {
                    if (widgets[i].style.gridRowEnd) {
                        widgets[i].style.gridRowEnd = '';
                        delete widgets[i].dataset.masonryRows;
                    }
                }
                return;
            }
            for (var j = 0; j < widgets.length; j++) {
                var w = widgets[j];
                var innerH = 0;
                for (var cIdx = 0; cIdx < w.children.length; cIdx++) {
                    var ch = w.children[cIdx];
                    var cs = window.getComputedStyle(ch);
                    if (cs.display === 'none') continue;
                    var mt = parseFloat(cs.marginTop) || 0;
                    var mb = parseFloat(cs.marginBottom) || 0;
                    innerH += ch.getBoundingClientRect().height + mt + mb;
                }
                var rows = Math.max(1, Math.ceil((innerH + MASONRY_GAP_Y) / MASONRY_ROW_UNIT));
                var rowsStr = String(rows);
                if (w.dataset.masonryRows !== rowsStr) {
                    w.dataset.masonryRows = rowsStr;
                    w.style.gridRowEnd = 'span ' + rows;
                }
            }
            grid.classList.add('is-masonry-ready');
        }

        function scheduleMasonry() {
            if (masonryRaf) cancelAnimationFrame(masonryRaf);
            masonryRaf = requestAnimationFrame(function () {
                masonryRaf = null;
                layoutMasonryGrid();
            });
        }

        layoutMasonryGrid();
        setTimeout(scheduleMasonry, 180);
        setTimeout(scheduleMasonry, 600);

        if (typeof window.ResizeObserver === 'function') {
            var masonryRo = new ResizeObserver(function () {
                scheduleMasonry();
            });
            $('#dashGrid > .dash-widget').children().each(function () {
                masonryRo.observe(this);
            });
        }

        // Recolher / Expandir individual por card (persistido em widget_prefs.collapsed_widgets)
        var initialCollapsed = Array.isArray(widgetPrefsState.collapsed_widgets)
            ? widgetPrefsState.collapsed_widgets.map(String)
            : [];
        $('#dashGrid > .dash-widget').each(function () {
            var $w = $(this);
            var wid = String($w.attr('data-widget-id') || '');
            var $card = $w.children('.dash-card').first();
            var $head = $card.children('.dash-card-head').first();
            if (!$card.length || !$head.length) return;
            var $ctrls = $head.children('.dash-card-controls').first();
            if (!$ctrls.length) {
                $ctrls = $('<div class="dash-card-controls"></div>').appendTo($head);
            }
            var isCol = wid && initialCollapsed.indexOf(wid) !== -1;
            if (isCol) $card.addClass('is-collapsed');
            var $btnCol = $('<button type="button" class="dash-collapse-btn js-card-collapse" aria-expanded="' + (isCol ? 'false' : 'true') + '" title="' + (isCol ? 'Expandir card' : 'Recolher card') + '"><i class="bx bx-chevron-down"></i></button>');
            $ctrls.append($btnCol);
        });
        scheduleMasonry();

        $(document).on('click', '.js-card-collapse', function (e) {
            e.preventDefault();
            e.stopPropagation();
            var $btn = $(this);
            var $card = $btn.closest('.dash-card');
            var wid = String($btn.closest('.dash-widget').attr('data-widget-id') || '');
            var collapsed = !$card.hasClass('is-collapsed');
            $card.toggleClass('is-collapsed', collapsed);
            $btn.attr('aria-expanded', collapsed ? 'false' : 'true')
                .attr('title', collapsed ? 'Expandir card' : 'Recolher card');
            if (wid) {
                var list = Array.isArray(widgetPrefsState.collapsed_widgets)
                    ? widgetPrefsState.collapsed_widgets.map(String)
                    : [];
                var idx = list.indexOf(wid);
                if (collapsed && idx === -1) list.push(wid);
                if (!collapsed && idx !== -1) list.splice(idx, 1);
                saveWidgetPref({ collapsed_widgets: list }, true);
            }
            scheduleMasonry();
            if (!collapsed) {
                setTimeout(function () {
                    Object.keys(charts).forEach(function (k) {
                        if (charts[k] && typeof charts[k].resize === 'function') charts[k].resize();
                    });
                    if (window.MaposScrollHint && typeof window.MaposScrollHint.refreshAll === 'function') {
                        window.MaposScrollHint.refreshAll();
                    }
                    scheduleMasonry();
                }, 60);
            }
        });

        // Modal de Estoque (corrigido: somente links do modal de estoque)
        $(document).on('click', 'a[href="#atualizar-estoque"][produto]', function () {
            var produto = $(this).attr('produto') || '';
            var estoque = $(this).attr('estoque') || '';
            $('#idProduto').val(produto);
            $('#estoqueAtual').val(estoque);
        });

        // Modal de Exclusão de O.S.
        $(document).on('click', '[data-delete-os-id]', function () {
            $('#modalIdExcluir').val($(this).attr('data-delete-os-id') || '');
        });

        if ($.fn.validate && $('#formEstoque').length) {
            $('#formEstoque').validate({
                rules: { estoque: { required: true, number: true } },
                messages: { estoque: { required: 'Campo Requerido.', number: 'Informe um número válido.' } },
                errorClass: 'help-inline',
                errorElement: 'span',
                highlight: function (element) { $(element).parents('.control-group').addClass('error'); },
                unhighlight: function (element) { $(element).parents('.control-group').removeClass('error').addClass('success'); }
            });
        }

        // Abas consolidadas de O.S. e Indicadores do Mês com MaposScrollHint global
        if (window.MaposScrollHint && typeof window.MaposScrollHint.scan === 'function') {
            window.MaposScrollHint.scan(document.querySelector('.dash-erp-root') || document);
        }
        $(document).on('click', '.painel-os-tab-btn', function () {
            var tabId = $(this).attr('data-os-tab');
            if (!tabId) return;
            $('.painel-os-tab-btn').removeClass('is-active').attr('aria-selected', 'false');
            $(this).addClass('is-active').attr('aria-selected', 'true');
            $('.painel-os-pane').removeClass('is-active');
            $('.painel-os-pane[data-os-pane="' + tabId + '"]').addClass('is-active');
            if (this.scrollIntoView) {
                this.scrollIntoView({ behavior: 'smooth', inline: 'nearest', block: 'nearest' });
            }
            scheduleMasonry();
        });

        // ---------- 0. KPIs Financeiros do Mês (seletor < >) ----------
        var kpiState = {
            ano: (initData.kpisMes && initData.kpisMes.ano) || (new Date().getFullYear()),
            mes: (initData.kpisMes && initData.kpisMes.mes) || (new Date().getMonth() + 1)
        };

        $(document).on('click', '.js-kpi-nav', function () {
            var delta = parseInt($(this).attr('data-delta'), 10) || 0;
            var next = shiftMonth(kpiState.ano, kpiState.mes, delta);
            kpiState.ano = next.ano;
            kpiState.mes = next.mes;
            var $w = $('[data-widget-id="kpis_mes"]');
            abortPrev('kpis_mes');
            $w.addClass('is-loading');
            activeRequests.kpis_mes = $.ajax({
                url: ajaxUrls.dados,
                type: 'GET',
                dataType: 'json',
                cache: false,
                timeout: 15000,
                data: { widget: 'kpis_mes', ano: kpiState.ano, mes: kpiState.mes }
            }).done(function (res) {
                if (res && res.result && res.data) {
                    var kp = res.data;
                    var salVal = Number((kp.saldo && kp.saldo.valor) || 0);
                    var compLabel = kp.comparativo_label || 'vs mês anterior';
                    var compTooltip = kp.comparativo_tooltip || '';
                    var qtdDocs = Number((kp.ticket_medio && kp.ticket_medio.qtd_docs) || 0);
                    var recTip = buildKpiTooltip(kp, kp.receita);
                    var desTip = buildKpiTooltip(kp, kp.despesa);
                    var salTip = buildKpiTooltip(kp, kp.saldo);
                    var ticTip = buildKpiTooltip(kp, kp.ticket_medio);
                    $('#kpiPeriodoLabel').text(kp.periodo_label || '');
                    $('#kpiComparativoLabel').text(compLabel).attr('title', compTooltip);
                    $('#kpiRecPeriod').text(kp.periodo_label || '');
                    setSensitiveText($('#kpiRecVal'), fmtBRL((kp.receita && kp.receita.valor) || 0));
                    var recTaxa = Number((kp.receita && kp.receita.taxas_maquininha) || 0);
                    if (recTaxa > 0.004) {
                        var recLiqPos = Number((kp.receita && kp.receita.liquido_pos_taxa) || 0);
                        setSensitiveText($('#kpiRecMaqSub'), 'Líq. ' + fmtBRL(recLiqPos) + ' · Taxa −' + fmtBRL(recTaxa));
                        $('#kpiRecMaqSub').show();
                    } else {
                        $('#kpiRecMaqSub').hide();
                    }
                    $('#kpiRecDelta').html(buildDeltaHtml(kp.receita ? kp.receita.var_pct : null, false, recTip.real, recTip.oculto));
                    setSensitiveText($('#kpiDesVal'), fmtBRL((kp.despesa && kp.despesa.valor) || 0));
                    $('#kpiDesPeriod').text(compLabel);
                    $('#kpiDesDelta').html(buildDeltaHtml(kp.despesa ? kp.despesa.var_pct : null, true, desTip.real, desTip.oculto));
                    setSensitiveText($('#kpiSalVal'), fmtBRL(salVal));
                    var salTaxa = Number((kp.saldo && kp.saldo.taxas_maquininha) || 0);
                    if (salTaxa > 0.004) {
                        var salLiqPos = Number((kp.saldo && kp.saldo.liquido_pos_taxa) || 0);
                        setSensitiveText($('#kpiSalMaqSub'), 'Pós-maquininha: ' + fmtBRL(salLiqPos));
                        $('#kpiSalMaqSub').show();
                    } else {
                        $('#kpiSalMaqSub').hide();
                    }
                    $('#kpiSalVal').toggleClass('is-neg', salVal < 0).toggleClass('is-pos', salVal >= 0);
                    $('#kpiSalDelta').html(buildDeltaHtml(kp.saldo ? kp.saldo.var_pct : null, false, salTip.real, salTip.oculto));
                    setSensitiveText($('#kpiTicVal'), fmtBRL((kp.ticket_medio && kp.ticket_medio.valor) || 0));
                    $('#kpiTicDocs').text(qtdDocs + (qtdDocs === 1 ? ' venda/O.S.' : ' vendas/O.S.'));
                    $('#kpiTicDelta').html(buildDeltaHtml(kp.ticket_medio ? kp.ticket_medio.var_pct : null, false, ticTip.real, ticTip.oculto));
                }
            }).fail(function (xhr, status) {
                if (status !== 'abort') notify('Falha ao atualizar KPIs do mês.', 'error');
            }).always(function () {
                $w.removeClass('is-loading');
            });
        });

        // ---------- 1. Evolução de Faturamento ----------
        var evoState = {
            modo: (initData.evolucao && initData.evolucao.modo) || 'mes',
            fim_ym: (initData.evolucao && initData.evolucao.fim_ym) || currentYm(),
            fim_dia: (initData.evolucao && initData.evolucao.fim_dia) || todayYmd(),
            can_next: !!(initData.evolucao && initData.evolucao.can_next),
            rawData: initData.evolucao || null,
            zoomStart: 0,
            zoomEnd: 0
        };

        function syncEvoZoomControls(total) {
            var maxIdx = Math.max(0, total - 1);
            var s = Math.max(0, Math.min(evoState.zoomStart, maxIdx));
            var e = Math.max(s, Math.min(evoState.zoomEnd, maxIdx));
            evoState.zoomStart = s;
            evoState.zoomEnd = e;

            var $s = $('#evoZoomStart');
            var $e = $('#evoZoomEnd');
            if ($s.length) {
                $s.attr('max', String(maxIdx)).val(String(s));
            }
            if ($e.length) {
                $e.attr('max', String(maxIdx)).val(String(e));
            }
            var leftPct = maxIdx > 0 ? (s / maxIdx) * 100 : 0;
            var widthPct = maxIdx > 0 ? ((e - s) / maxIdx) * 100 : 100;
            $('#evoZoomFill').css({ left: leftPct + '%', width: Math.max(widthPct, 2) + '%' });

            var count = e - s + 1;
            var isZoomed = (s > 0 || e < maxIdx);
            $('#evoZoomResetBtn').toggle(isZoomed);

            $('.js-evo-zoom-preset').each(function () {
                var n = parseInt($(this).attr('data-days'), 10) || 0;
                var active = (e === maxIdx && (count === n || (n >= total && !isZoomed)));
                $(this).toggleClass('is-active', active);
            });

            var labels = (evoState.rawData && evoState.rawData.labels) || [];
            var lIni = labels[s] || '';
            var lFim = labels[e] || '';
            $('#evoZoomRangeText').text(lIni && lFim ? (lIni + ' – ' + lFim + ' • ' + count + 'd') : '');
        }

        function drawEvolucaoChart() {
            var d = evoState.rawData;
            if (!d || typeof Chart === 'undefined') return;
            var canvas = document.getElementById('dashEvolucaoChart');
            if (!canvas) return;

            var allLabels = d.labels || [];
            var allFull = d.full_labels || allLabels;
            var allRec = d.receitas || [];
            var allDes = d.despesas || [];
            var allLuc = d.lucros || [];
            var total = allLabels.length;
            var isDias = (d.modo === 'dias');

            var s = 0;
            var e = Math.max(0, total - 1);
            if (isDias && total > 1) {
                s = Math.max(0, Math.min(evoState.zoomStart, total - 2));
                e = Math.max(s + 1, Math.min(evoState.zoomEnd, total - 1));
                evoState.zoomStart = s;
                evoState.zoomEnd = e;
                syncEvoZoomControls(total);
            }

            var labels = isDias ? allLabels.slice(s, e + 1) : allLabels;
            var fullLabels = isDias ? allFull.slice(s, e + 1) : allFull;
            var receitas = isDias ? allRec.slice(s, e + 1) : allRec;
            var despesas = isDias ? allDes.slice(s, e + 1) : allDes;
            var lucros = isDias ? allLuc.slice(s, e + 1) : allLuc;

            var sumRec = 0;
            var bestIdx = -1;
            var bestVal = -1;
            for (var i = 0; i < receitas.length; i++) {
                var v = Number(receitas[i] || 0);
                sumRec += v;
                if (v > bestVal) {
                    bestVal = v;
                    bestIdx = i;
                }
            }
            var mediaVal = receitas.length ? (sumRec / receitas.length) : 0;
            var melhorLbl = (bestIdx >= 0 && bestVal > 0)
                ? (isDias ? ('Dia ' + (labels[bestIdx] || '')) : (labels[bestIdx] || '—'))
                : '—';

            $('#evoPeriodoLabel').text(d.periodo_label || '');
            setSensitiveText($('#evoTotalRec'), fmtBRL(sumRec));
            $('#evoMediaLabel').text(isDias ? 'Média/dia' : (d.media_label || 'Média/mês'));
            setSensitiveText($('#evoMediaVal'), fmtBRL(mediaVal));
            $('#evoMelhorLabel').text('Melhor • ' + melhorLbl);
            setSensitiveText($('#evoMelhorVal'), fmtBRL(bestVal > 0 ? bestVal : 0));

            var c = chartColors();
            if (charts.evolucao) {
                charts.evolucao.destroy();
            }
            var ctx = canvas.getContext('2d');
            var gradRec = ctx.createLinearGradient(0, 0, 0, 240);
            gradRec.addColorStop(0, 'rgba(2, 132, 199, 0.28)');
            gradRec.addColorStop(1, 'rgba(2, 132, 199, 0.01)');

            var ptR = isDias ? (labels.length <= 12 ? 4 : 2.5) : 3.5;

            charts.evolucao = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [
                        {
                            label: 'Receita',
                            data: receitas,
                            borderColor: '#0284c7',
                            backgroundColor: gradRec,
                            fill: true,
                            tension: 0.35,
                            borderWidth: 2.5,
                            pointRadius: ptR,
                            pointHoverRadius: 5
                        },
                        {
                            label: 'Despesas',
                            data: despesas,
                            borderColor: '#ef4444',
                            backgroundColor: 'rgba(239, 68, 68, 0.06)',
                            fill: false,
                            tension: 0.35,
                            borderWidth: 2,
                            borderDash: [4, 4],
                            pointRadius: isDias ? (labels.length <= 12 ? 3 : 2) : 3
                        },
                        {
                            label: 'Lucro Líquido',
                            data: lucros,
                            borderColor: '#10b981',
                            backgroundColor: 'rgba(16, 185, 129, 0.06)',
                            fill: false,
                            tension: 0.35,
                            borderWidth: 2,
                            pointRadius: isDias ? (labels.length <= 12 ? 3 : 2) : 3
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: { usePointStyle: true, color: c.text, boxWidth: 8, padding: 12 }
                        },
                        tooltip: {
                            backgroundColor: c.tooltipBg,
                            callbacks: {
                                title: function (items) {
                                    if (!items || !items.length) return '';
                                    var idx = items[0].dataIndex;
                                    return fullLabels[idx] || items[0].label || '';
                                },
                                label: function (ctxItem) {
                                    return ctxItem.dataset.label + ': ' + fmtBRL(ctxItem.parsed.y);
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            ticks: { color: c.text, maxRotation: 0, autoSkip: true, maxTicksLimit: isDias ? 10 : 12 }
                        },
                        y: {
                            beginAtZero: true,
                            grid: { color: c.grid },
                            ticks: {
                                color: c.text,
                                callback: function (v) { return fmtBRLCompact(v); }
                            }
                        }
                    }
                }
            });
            if (window.MaposCharts) window.MaposCharts.register(charts.evolucao);
            scheduleMasonry();
        }

        function renderEvolucao(d) {
            if (!d) return;
            evoState.modo = d.modo || evoState.modo;
            evoState.fim_ym = d.fim_ym || evoState.fim_ym || currentYm();
            evoState.fim_dia = d.fim_dia || evoState.fim_dia || todayYmd();
            evoState.can_next = !!d.can_next;
            evoState.rawData = d;
            var total = (d.labels || []).length;
            var maxIdx = Math.max(0, total - 1);
            var startIdx = 0;
            var endIdx = maxIdx;

            if (evoState.modo === 'dias' && total > 1) {
                var savedRange = widgetPrefsState.evolucao_zoom_range;
                var dates = Array.isArray(d.dates) ? d.dates : [];
                var restoredRange = false;
                if (savedRange && typeof savedRange === 'object' && savedRange.start && savedRange.end && dates.length === total) {
                    var iS = -1;
                    var iE = -1;
                    for (var i = 0; i < dates.length; i++) {
                        if (iS === -1 && dates[i] >= savedRange.start) iS = i;
                        if (dates[i] <= savedRange.end) iE = i;
                    }
                    if (iS >= 0 && iE > iS) {
                        startIdx = iS;
                        endIdx = iE;
                        restoredRange = true;
                    }
                }
                if (!restoredRange) {
                    var prefDias = parseInt(widgetPrefsState.evolucao_zoom_dias, 10);
                    if (!isNaN(prefDias) && prefDias >= 2 && prefDias < total) {
                        endIdx = maxIdx;
                        startIdx = Math.max(0, total - prefDias);
                    }
                }
            }

            evoState.zoomStart = startIdx;
            evoState.zoomEnd = endIdx;

            $('.js-evo-nav[data-delta="1"]').prop('disabled', !evoState.can_next);
            $('#evoZoomBar').toggle(evoState.modo === 'dias');
            drawEvolucaoChart();
        }

        function fetchEvolucao() {
            var $w = $('[data-widget-id="evolucao_faturamento"]');
            abortPrev('evolucao');
            $w.addClass('is-loading');
            activeRequests.evolucao = $.ajax({
                url: ajaxUrls.dados,
                type: 'GET',
                dataType: 'json',
                cache: false,
                timeout: 15000,
                data: {
                    widget: 'evolucao',
                    modo: evoState.modo,
                    fim_ym: evoState.fim_ym,
                    fim_dia: evoState.fim_dia
                }
            }).done(function (res) {
                if (res && res.result && res.data) renderEvolucao(res.data);
            }).fail(function (xhr, status) {
                if (status !== 'abort') notify('Não foi possível atualizar a evolução.', 'error');
            }).always(function () {
                $w.removeClass('is-loading');
            });
        }

        if (initData.evolucao) renderEvolucao(initData.evolucao);

        $(document).on('click', '.js-evo-mode', function () {
            var modo = $(this).attr('data-modo') === 'dias' ? 'dias' : 'mes';
            if (modo === evoState.modo) return;
            evoState.modo = modo;
            if (modo === 'dias') {
                evoState.fim_dia = todayYmd();
            } else {
                evoState.fim_ym = currentYm();
            }
            $('.js-evo-mode').removeClass('is-active');
            $(this).addClass('is-active');
            saveWidgetPref({ evolucao_modo: modo }, true);
            fetchEvolucao();
        });

        $(document).on('click', '.js-evo-nav', function () {
            if ($(this).prop('disabled')) return;
            var delta = parseInt($(this).attr('data-delta'), 10) || 0;
            if (evoState.modo === 'dias') {
                evoState.fim_dia = shiftYmd(evoState.fim_dia, delta * 30);
            } else {
                evoState.fim_ym = shiftYm(evoState.fim_ym, delta * 12);
            }
            fetchEvolucao();
        });

        // Controles de zoom diário (presets, passo +/-, reset e slider duplo — persistidos no banco)
        function applyEvoZoom(startIdx, endIdx, shouldSave, immediate) {
            if (!evoState.rawData || evoState.modo !== 'dias') return;
            var total = (evoState.rawData.labels || []).length;
            if (total < 2) return;
            var s = Math.max(0, Math.min(startIdx, total - 2));
            var e = Math.max(s + 1, Math.min(endIdx, total - 1));
            var changed = (s !== evoState.zoomStart || e !== evoState.zoomEnd);
            if (!changed && !shouldSave) return;
            evoState.zoomStart = s;
            evoState.zoomEnd = e;
            if (changed) drawEvolucaoChart();
            if (shouldSave) {
                var count = e - s + 1;
                var dates = Array.isArray(evoState.rawData.dates) ? evoState.rawData.dates : [];
                var patch = { evolucao_zoom_dias: count, evolucao_zoom_range: null };
                if (e < total - 1 && dates[s] && dates[e]) {
                    patch.evolucao_zoom_range = { start: dates[s], end: dates[e] };
                }
                saveWidgetPref(patch, !!immediate);
            }
        }

        $(document).on('input change', '#evoZoomStart', function () {
            var s = parseInt(this.value, 10) || 0;
            if (s >= evoState.zoomEnd) s = Math.max(0, evoState.zoomEnd - 1);
            this.value = String(s);
            applyEvoZoom(s, evoState.zoomEnd, true, false);
        });

        $(document).on('input change', '#evoZoomEnd', function () {
            var total = (evoState.rawData && evoState.rawData.labels) ? evoState.rawData.labels.length : 30;
            var e = parseInt(this.value, 10) || (total - 1);
            if (e <= evoState.zoomStart) e = Math.min(total - 1, evoState.zoomStart + 1);
            this.value = String(e);
            applyEvoZoom(evoState.zoomStart, e, true, false);
        });

        $(document).on('click', '.js-evo-zoom-preset', function () {
            if (!evoState.rawData || evoState.modo !== 'dias') return;
            var total = (evoState.rawData.labels || []).length;
            var n = parseInt($(this).attr('data-days'), 10) || total;
            var last = Math.max(0, total - 1);
            var start = n >= total ? 0 : Math.max(0, last - n + 1);
            applyEvoZoom(start, last, true, true);
        });

        $(document).on('click', '.js-evo-zoom-step', function () {
            if (!evoState.rawData || evoState.modo !== 'dias') return;
            var total = (evoState.rawData.labels || []).length;
            var maxIdx = Math.max(0, total - 1);
            var stepDir = parseInt($(this).attr('data-step'), 10) || 0;
            var curSpan = evoState.zoomEnd - evoState.zoomStart;
            if (stepDir > 0) {
                var cut = Math.max(1, Math.round(curSpan * 0.25));
                if (curSpan <= 1) return;
                applyEvoZoom(evoState.zoomStart + Math.floor(cut / 2), evoState.zoomEnd - Math.ceil(cut / 2), true, true);
            } else if (stepDir < 0) {
                var add = Math.max(1, Math.round(curSpan * 0.35));
                var ns = Math.max(0, evoState.zoomStart - Math.floor(add / 2));
                var ne = Math.min(maxIdx, evoState.zoomEnd + Math.ceil(add / 2));
                applyEvoZoom(ns, ne, true, true);
            }
        });

        $(document).on('click', '.js-evo-zoom-reset', function () {
            if (!evoState.rawData || evoState.modo !== 'dias') return;
            var total = (evoState.rawData.labels || []).length;
            applyEvoZoom(0, Math.max(0, total - 1), true, true);
        });

        // Seleção horizontal (brush) no desktop e pinça (2 dedos) no mobile via utilitário global MaposCharts
        var evoCanvasEl = document.getElementById('dashEvolucaoChart');
        if (evoCanvasEl && window.MaposCharts) {
            window.MaposCharts.attachDailyZoom({
                canvas: evoCanvasEl,
                brushOverlay: document.getElementById('evoBrushOverlay'),
                getChart: function () { return charts.evolucao; },
                getRange: function () { return { start: evoState.zoomStart, end: evoState.zoomEnd }; },
                getTotal: function () { return (evoState.rawData && evoState.rawData.labels) ? evoState.rawData.labels.length : 0; },
                isEnabled: function () { return !!(evoState.rawData && evoState.modo === 'dias'); },
                onZoom: function (s, e) { applyEvoZoom(s, e, true, true); }
            });
        }

        // ---------- 2. Top Produtos / Serviços ----------
        var topState = {
            tipo: (initData.topProdutos && initData.topProdutos.tipo) || 'produtos',
            criterio: (initData.topProdutos && initData.topProdutos.criterio) || 'vendidos',
            periodo: (initData.topProdutos && initData.topProdutos.periodo) || '30d'
        };

        function renderTopProdutos(d) {
            var $box = $('#dashTopProdutosBody');
            if (!$box.length || !d) return;
            var isServ = (d.tipo === 'servicos');
            $('#dashTopTitle').text(isServ ? 'Top Serviços' : 'Top Produtos');
            var itens = Array.isArray(d.itens) ? d.itens : [];
            if (itens.length === 0) {
                $box.html('<div class="dash-empty-box"><i class="bx ' + (isServ ? 'bx-wrench' : 'bx-package') + '"></i><span>Sem ' + (isServ ? 'serviços' : 'produtos') + ' registrados em ' + esc(d.periodo_label || 'no período') + '.</span></div>');
                return;
            }
            var isProfit = (d.criterio === 'lucrativos');
            var html = '<div class="dash-top-list">';
            itens.forEach(function (it, idx) {
                var rank = idx + 1;
                var rankCls = rank <= 3 ? (' is-' + rank) : '';
                var lucro = Number(it.lucro || 0);
                var margem = Number(it.margem_pct || 0);
                var unLabel = isServ ? 'x' : ' un.';
                var primaryTxt = isProfit ? fmtBRL(lucro) : (fmtQtd(it.qtd) + unLabel);
                var primaryAttr = isProfit ? (' class="dash-top-primary ' + (lucro < 0 ? 'is-loss' : 'is-profit') + ' js-valor-sensivel" data-valor-real="' + esc(primaryTxt) + '"') : ' class="dash-top-primary"';
                var showPrimary = isProfit && isValoresOcultos() ? 'R$ •••••' : primaryTxt;

                var secTxt = isProfit ? (fmtQtd(it.qtd) + (isServ ? ' exec.' : ' un. vendidas')) : fmtBRL(it.faturamento);
                var secHtml = isProfit
                    ? esc(secTxt)
                    : '<span class="js-valor-sensivel" data-valor-real="' + esc(secTxt) + '">' + esc(isValoresOcultos() ? 'R$ •••••' : secTxt) + '</span>';

                var pid = parseInt(it.idProdutos || 0, 10);
                var baseHref = isServ ? (ajaxUrls.servicoEditar || '') : (ajaxUrls.produtoVer || '');
                var itemHref = (pid > 0 && baseHref) ? (baseHref + pid) : '';
                var openTag = itemHref
                    ? '<a class="dash-top-row is-link" href="' + esc(itemHref) + '" title="Abrir ' + esc(it.descricao) + '">'
                    : '<div class="dash-top-row">';
                var closeTag = itemHref ? '</a>' : '</div>';

                html += openTag
                    + '<span class="dash-rank-badge' + rankCls + '">' + rank + '</span>'
                    + '<div class="dash-top-main">'
                    + '<span class="dash-top-name" title="' + esc(it.descricao) + '">' + esc(it.descricao) + '</span>'
                    + '<div class="dash-bar-track"><div class="dash-bar-fill' + (isProfit ? (lucro < 0 ? ' is-danger' : ' is-profit') : '') + '" style="width:' + Math.max(4, Number(it.barra_pct || 0)) + '%"></div></div>'
                    + '<div class="dash-top-sub">'
                    + '<span>' + secHtml + '</span>'
                    + '<span class="dash-margin-pill' + (margem < 0 ? ' is-neg' : '') + '">Margem ' + margem.toFixed(1).replace('.', ',') + '%</span>'
                    + '</div>'
                    + '</div>'
                    + '<div class="dash-top-right">'
                    + '<span' + primaryAttr + '>' + esc(showPrimary) + '</span>'
                    + (isProfit ? ('<span class="dash-top-sub">Fat. <span class="js-valor-sensivel" data-valor-real="' + esc(fmtBRL(it.faturamento)) + '">' + esc(isValoresOcultos() ? 'R$ •••••' : fmtBRL(it.faturamento)) + '</span></span>') : '')
                    + '</div>'
                    + closeTag;
            });
            html += '</div>';
            $box.html(html);
        }

        function fetchTopProdutos() {
            var $w = $('[data-widget-id="top_produtos"]');
            abortPrev('top_produtos');
            $w.addClass('is-loading');
            activeRequests.top_produtos = $.ajax({
                url: ajaxUrls.dados,
                type: 'GET',
                dataType: 'json',
                cache: false,
                timeout: 15000,
                data: { widget: 'top_produtos', tipo: topState.tipo, criterio: topState.criterio, periodo: topState.periodo }
            }).done(function (res) {
                if (res && res.result && res.data) renderTopProdutos(res.data);
            }).fail(function (xhr, status) {
                if (status !== 'abort') notify('Não foi possível carregar o ranking.', 'error');
            }).always(function () {
                $w.removeClass('is-loading');
            });
        }

        if (initData.topProdutos) renderTopProdutos(initData.topProdutos);

        $(document).on('click', '.js-top-tipo', function () {
            var tp = $(this).attr('data-tipo') === 'servicos' ? 'servicos' : 'produtos';
            if (tp === topState.tipo) return;
            topState.tipo = tp;
            $('.js-top-tipo').removeClass('is-active');
            $(this).addClass('is-active');
            saveWidgetPref({ top_tipo: tp });
            fetchTopProdutos();
        });

        $(document).on('click', '.js-top-criterio', function () {
            var crit = $(this).attr('data-criterio') === 'lucrativos' ? 'lucrativos' : 'vendidos';
            if (crit === topState.criterio) return;
            topState.criterio = crit;
            $('.js-top-criterio').removeClass('is-active');
            $(this).addClass('is-active');
            saveWidgetPref({ top_criterio: crit });
            fetchTopProdutos();
        });

        $(document).on('click', '.js-top-periodo', function () {
            var per = $(this).attr('data-periodo') || '30d';
            if (per === topState.periodo) return;
            topState.periodo = per;
            $('.js-top-periodo').removeClass('is-active');
            $(this).addClass('is-active');
            saveWidgetPref({ top_periodo: per });
            fetchTopProdutos();
        });

        // ---------- 3. Formas de Pagamento ----------
        var payState = {
            ano: (initData.formasPgto && initData.formasPgto.ano) || (new Date().getFullYear()),
            mes: (initData.formasPgto && initData.formasPgto.mes) || (new Date().getMonth() + 1)
        };

        function renderFormasPgto(d) {
            var $wrap = $('#dashFormasPgtoWrap');
            if (!$wrap.length || !d) return;
            payState.ano = Number(d.ano || payState.ano);
            payState.mes = Number(d.mes || payState.mes);
            $('#payPeriodoLabel').text(MESES_CURTOS[payState.mes - 1] + '/' + payState.ano);

            var itens = Array.isArray(d.itens) ? d.itens : [];
            if (charts.pay) {
                charts.pay.destroy();
                charts.pay = null;
            }
            if (itens.length === 0) {
                $wrap.html('<div class="dash-empty-box"><i class="bx bx-credit-card"></i><span>Nenhuma receita recebida em ' + esc(d.periodo_label || 'neste mês') + '.</span></div>');
                return;
            }
            var html = '<div class="dash-pay-layout">'
                + '<div class="dash-chart-box is-compact dash-chart-sensitive"><canvas id="dashPayChart"></canvas>'
                + '<div class="dash-chart-hidden-overlay"><span><i class="bx bx-hide"></i> Valores ocultos</span><button type="button" class="dash-show-btn js-mostrar-valores-btn">Mostrar</button></div></div>'
                + '<div class="dash-pay-list">';
            itens.slice(0, 7).forEach(function (it, idx) {
                var col = PAY_COLORS[idx % PAY_COLORS.length];
                var vTxt = fmtBRL(it.total);
                html += '<div class="dash-pay-row">'
                    + '<div class="dash-pay-left"><span class="dash-pay-dot" style="background:' + col + '"></span><span class="dash-pay-name" title="' + esc(it.forma) + '">' + esc(it.forma) + '</span></div>'
                    + '<div class="dash-pay-right"><span class="js-valor-sensivel" data-valor-real="' + esc(vTxt) + '">' + esc(isValoresOcultos() ? 'R$ •••••' : vTxt) + '</span><span class="dash-pay-pct">' + Number(it.pct || 0).toFixed(0) + '%</span></div>'
                    + '</div>';
            });
            html += '</div></div>';
            $wrap.html(html);

            var canvas = document.getElementById('dashPayChart');
            if (canvas && typeof Chart !== 'undefined') {
                var c = chartColors();
                charts.pay = new Chart(canvas.getContext('2d'), {
                    type: 'doughnut',
                    data: {
                        labels: itens.map(function (it) { return it.forma; }),
                        datasets: [{
                            data: itens.map(function (it) { return it.total; }),
                            backgroundColor: itens.map(function (_, i) { return PAY_COLORS[i % PAY_COLORS.length]; }),
                            borderWidth: 2,
                            borderColor: isDarkTheme() ? '#1b2232' : '#ffffff'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '64%',
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                backgroundColor: c.tooltipBg,
                                callbacks: {
                                    label: function (ctxItem) {
                                        var it = itens[ctxItem.dataIndex] || {};
                                        return (ctxItem.label || '') + ': ' + fmtBRL(ctxItem.parsed) + ' (' + Number(it.pct || 0).toFixed(1) + '%)';
                                    }
                                }
                            }
                        }
                    }
                });
                if (window.MaposCharts) window.MaposCharts.register(charts.pay);
            }
        }

        if (initData.formasPgto) renderFormasPgto(initData.formasPgto);

        $(document).on('click', '.js-pay-nav', function () {
            var delta = parseInt($(this).attr('data-delta'), 10) || 0;
            var next = shiftMonth(payState.ano, payState.mes, delta);
            payState.ano = next.ano;
            payState.mes = next.mes;
            var $w = $('[data-widget-id="formas_pagamento"]');
            abortPrev('formas_pagamento');
            $w.addClass('is-loading');
            activeRequests.formas_pagamento = $.ajax({
                url: ajaxUrls.dados,
                type: 'GET',
                dataType: 'json',
                cache: false,
                timeout: 15000,
                data: { widget: 'formas_pagamento', ano: payState.ano, mes: payState.mes }
            }).done(function (res) {
                if (res && res.result && res.data) renderFormasPgto(res.data);
            }).fail(function (xhr, status) {
                if (status !== 'abort') notify('Falha ao atualizar formas de pagamento.', 'error');
            }).always(function () {
                $w.removeClass('is-loading');
            });
        });

        // ---------- 4. Balanço Mensal (janela móvel de 12 meses) ----------
        var balState = {
            fim_ym: (initData.balanco && initData.balanco.fim_ym) || currentYm(),
            can_next: !!(initData.balanco && initData.balanco.can_next)
        };

        function renderBalanco(d) {
            var canvas = document.getElementById('dashBalancoChart');
            if (!canvas || !d || typeof Chart === 'undefined') return;
            balState.fim_ym = d.fim_ym || balState.fim_ym || currentYm();
            balState.can_next = !!d.can_next;
            $('#balAnoLabel').text(d.periodo_label || '');
            $('.js-bal-nav[data-delta="1"]').prop('disabled', !balState.can_next);

            var c = chartColors();
            if (charts.balanco) charts.balanco.destroy();
            charts.balanco = new Chart(canvas.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: d.labels || MESES_CURTOS,
                    datasets: [
                        { label: 'Receita Líquida', data: d.receita_liquida || [], backgroundColor: 'rgba(16, 185, 129, 0.72)', borderRadius: 6 },
                        { label: 'Receita Bruta', data: d.receita_bruta || [], backgroundColor: 'rgba(2, 132, 199, 0.65)', borderRadius: 6 },
                        { label: 'Despesas', data: d.despesas || [], backgroundColor: 'rgba(239, 68, 68, 0.68)', borderRadius: 6 },
                        { label: 'Inadimplência', data: d.inadimplencia || [], backgroundColor: 'rgba(245, 158, 11, 0.72)', borderRadius: 6 }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom', labels: { usePointStyle: true, color: c.text, boxWidth: 8 } },
                        tooltip: {
                            backgroundColor: c.tooltipBg,
                            callbacks: {
                                label: function (ctxItem) { return ctxItem.dataset.label + ': ' + fmtBRL(ctxItem.parsed.y); }
                            }
                        }
                    },
                    scales: {
                        x: { grid: { display: false }, ticks: { color: c.text } },
                        y: {
                            grid: { color: c.grid },
                            ticks: {
                                color: c.text,
                                callback: function (value) { return fmtBRLCompact(value); }
                            }
                        }
                    }
                }
            });
            if (window.MaposCharts) window.MaposCharts.register(charts.balanco);
        }

        if (initData.balanco) renderBalanco(initData.balanco);

        $(document).on('click', '.js-bal-nav', function () {
            if ($(this).prop('disabled')) return;
            var delta = parseInt($(this).attr('data-delta'), 10) || 0;
            balState.fim_ym = shiftYm(balState.fim_ym, delta * 12);
            var $w = $('[data-widget-id="balanco_mensal"]');
            abortPrev('balanco_mensal');
            $w.addClass('is-loading');
            activeRequests.balanco_mensal = $.ajax({
                url: ajaxUrls.dados,
                type: 'GET',
                dataType: 'json',
                cache: false,
                timeout: 15000,
                data: { widget: 'balanco_mensal', fim_ym: balState.fim_ym }
            }).done(function (res) {
                if (res && res.result && res.data) renderBalanco(res.data);
            }).fail(function (xhr, status) {
                if (status !== 'abort') notify('Falha ao atualizar o balanço mensal.', 'error');
            }).always(function () {
                $w.removeClass('is-loading');
            });
        });

        // ---------- 5. Resumo Financeiro Consolidado ----------
        function renderResumoFin(d) {
            if (!d) return;
            var recTot = Math.max(0.01, Number(d.receita_total || 0));
            var desTot = Math.max(0.01, Number(d.despesa_total || 0));
            var rp = Number(d.receita_paga || 0), rpe = Number(d.receita_pendente || 0);
            var dp = Number(d.despesa_paga || 0), dpe = Number(d.despesa_pendente || 0);
            var salReal = Number(d.saldo_realizado || 0), salPrev = Number(d.saldo_previsto || 0);

            setSensitiveText($('#rfRecTotal'), fmtBRL(d.receita_total));
            setSensitiveText($('#rfRecPaga'), fmtBRL(rp));
            setSensitiveText($('#rfRecPend'), fmtBRL(rpe));
            $('#rfRecPagaBar').css('width', Math.min(100, (rp / recTot) * 100) + '%');
            $('#rfRecPendBar').css('width', Math.min(100, (rpe / recTot) * 100) + '%');

            setSensitiveText($('#rfDesTotal'), fmtBRL(d.despesa_total));
            setSensitiveText($('#rfDesPaga'), fmtBRL(dp));
            setSensitiveText($('#rfDesPend'), fmtBRL(dpe));
            $('#rfDesPagaBar').css('width', Math.min(100, (dp / desTot) * 100) + '%');
            $('#rfDesPendBar').css('width', Math.min(100, (dpe / desTot) * 100) + '%');

            setSensitiveText($('#rfSaldoReal'), fmtBRL(salReal));
            $('#rfSaldoReal').toggleClass('is-pos', salReal >= 0).toggleClass('is-neg', salReal < 0);
            setSensitiveText($('#rfSaldoPrev'), fmtBRL(salPrev));
            $('#rfSaldoPrev').toggleClass('is-pos', salPrev >= 0).toggleClass('is-neg', salPrev < 0);
        }

        $(document).on('click', '.js-rf-periodo', function () {
            var per = $(this).attr('data-periodo') || 'mes';
            $('.js-rf-periodo').removeClass('is-active');
            $(this).addClass('is-active');
            saveWidgetPref({ resumo_fin_periodo: per });
            var $w = $('[data-widget-id="estatisticas_financeiras"]');
            abortPrev('resumo_financeiro');
            $w.addClass('is-loading');
            activeRequests.resumo_financeiro = $.ajax({
                url: ajaxUrls.dados,
                type: 'GET',
                dataType: 'json',
                cache: false,
                timeout: 15000,
                data: { widget: 'resumo_financeiro', periodo: per }
            }).done(function (res) {
                if (res && res.result && res.data) renderResumoFin(res.data);
            }).fail(function (xhr, status) {
                if (status !== 'abort') notify('Falha ao atualizar resumo financeiro.', 'error');
            }).always(function () {
                $w.removeClass('is-loading');
            });
        });

        // ---------- 6. Metas e Ranking de Vendedores ----------
        var vendState = {
            ano: (initData.vendedores && initData.vendedores.ano) || (new Date().getFullYear()),
            mes: (initData.vendedores && initData.vendedores.mes) || (new Date().getMonth() + 1)
        };

        function renderVendedores(d) {
            var $box = $('#dashVendedoresBody');
            if (!$box.length || !d) return;
            vendState.ano = Number(d.ano || vendState.ano);
            vendState.mes = Number(d.mes || vendState.mes);
            $('#vendPeriodoLabel').text(MESES_CURTOS[vendState.mes - 1] + '/' + vendState.ano);

            var itens = Array.isArray(d.itens) ? d.itens : [];
            if (itens.length === 0) {
                $box.html('<div class="dash-empty-box"><i class="bx bx-medal"></i><span>Sem vendas ou O.S. faturadas em ' + esc(d.periodo_label || 'neste mês') + '.</span></div>');
                return;
            }
            var html = '<div class="dash-vend-list">';
            itens.forEach(function (v) {
                var fatTxt = fmtBRL(v.faturamento);
                var metaVal = Number(v.meta_valor || 0);
                var metaPct = Math.min(100, Math.max(0, Number(v.meta_pct || 0)));
                html += '<div class="dash-vend-row">'
                    + '<div class="dash-vend-top">'
                    + '<div class="dash-vend-user">'
                    + '<span class="dash-avatar">' + esc(iniciais(v.nome)) + '</span>'
                    + '<div style="min-width:0;">'
                    + '<div class="dash-vend-name" title="' + esc(v.nome) + '">' + esc(v.nome) + '</div>'
                    + '<div class="dash-vend-docs">' + Number(v.qtd_docs || 0) + ' documento(s)</div>'
                    + '</div></div>'
                    + '<div class="dash-vend-values">'
                    + '<div class="dash-vend-fat js-valor-sensivel" data-valor-real="' + esc(fatTxt) + '">' + esc(isValoresOcultos() ? 'R$ •••••' : fatTxt) + '</div>'
                    + '<div class="dash-vend-meta-txt">' + (metaVal > 0 ? ('Meta ' + Number(v.meta_pct || 0).toFixed(0) + '%') : ('Lucro <span class="js-valor-sensivel" data-valor-real="' + esc(fmtBRL(v.lucro)) + '">' + esc(isValoresOcultos() ? 'R$ •••••' : fmtBRL(v.lucro)) + '</span>')) + '</div>'
                    + '</div></div>'
                    + (metaVal > 0 ? ('<div class="dash-bar-track"><div class="dash-bar-fill' + (metaPct >= 100 ? ' is-profit' : (metaPct < 45 ? ' is-amber' : '')) + '" style="width:' + metaPct + '%"></div></div>') : '')
                    + '</div>';
            });
            html += '</div>';
            $box.html(html);
        }

        $(document).on('click', '.js-vend-nav', function () {
            var delta = parseInt($(this).attr('data-delta'), 10) || 0;
            var next = shiftMonth(vendState.ano, vendState.mes, delta);
            vendState.ano = next.ano;
            vendState.mes = next.mes;
            var $w = $('[data-widget-id="ranking_vendedores"]');
            abortPrev('vendedores');
            $w.addClass('is-loading');
            activeRequests.vendedores = $.ajax({
                url: ajaxUrls.dados,
                type: 'GET',
                dataType: 'json',
                cache: false,
                timeout: 15000,
                data: { widget: 'vendedores', ano: vendState.ano, mes: vendState.mes }
            }).done(function (res) {
                if (res && res.result && res.data) renderVendedores(res.data);
            }).fail(function (xhr, status) {
                if (status !== 'abort') notify('Falha ao atualizar ranking de vendedores.', 'error');
            }).always(function () {
                $w.removeClass('is-loading');
            });
        });

        // ---------- 7. Gráfico de O.S. por Status ----------
        var osCanvas = document.getElementById('osStatusBarChart');
        if (osCanvas && initData.osChart && typeof Chart !== 'undefined') {
            var osChartMode = 'qtd';
            var oc = chartColors();
            charts.osStatus = new Chart(osCanvas.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: initData.osChart.labels || [],
                    datasets: [{
                        label: 'Quantidade de O.S.',
                        data: initData.osChart.qtds || [],
                        backgroundColor: initData.osChart.cores || [],
                        borderRadius: 7,
                        maxBarThickness: 44
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: oc.tooltipBg,
                            callbacks: {
                                label: function (ctxItem) {
                                    var val = ctxItem.parsed && typeof ctxItem.parsed.y === 'number' ? ctxItem.parsed.y : 0;
                                    if (osChartMode === 'valor') return 'Valor Total: ' + fmtBRL(val);
                                    return 'Quantidade: ' + val + ' O.S.';
                                }
                            }
                        }
                    },
                    scales: {
                        x: { grid: { display: false }, ticks: { color: oc.text } },
                        y: {
                            beginAtZero: true,
                            grid: { color: oc.grid },
                            ticks: {
                                color: oc.text,
                                precision: 0,
                                callback: function (v) {
                                    return osChartMode === 'valor' ? fmtBRLCompact(v) : v;
                                }
                            }
                        }
                    }
                }
            });
            if (window.MaposCharts) window.MaposCharts.register(charts.osStatus);

            $(document).on('click', '.js-os-chart-mode', function () {
                var mode = $(this).attr('data-mode') === 'valor' ? 'valor' : 'qtd';
                if (mode === osChartMode) return;
                osChartMode = mode;
                $('.js-os-chart-mode').removeClass('is-active');
                $(this).addClass('is-active');
                if (mode === 'valor') {
                    charts.osStatus.data.datasets[0].label = 'Valor Total (R$)';
                    charts.osStatus.data.datasets[0].data = initData.osChart.valores || [];
                    $('#painelOsChartWrap').addClass('is-valor-mode');
                } else {
                    charts.osStatus.data.datasets[0].label = 'Quantidade de O.S.';
                    charts.osStatus.data.datasets[0].data = initData.osChart.qtds || [];
                    $('#painelOsChartWrap').removeClass('is-valor-mode');
                }
                charts.osStatus.update();
            });
        }

        // ---------- 7.5 Top Clientes / Recorrência ----------
        var cliState = { periodo: (initData.topClientes && initData.topClientes.periodo) || '90d' };

        function renderTopClientes(d) {
            var $box = $('#dashTopClientesBody');
            if (!$box.length || !d) return;
            var itens = Array.isArray(d.itens) ? d.itens : [];
            if (itens.length === 0) {
                $box.html('<div class="dash-empty-box"><i class="bx bx-user-check"></i><span>Sem vendas ou O.S. faturadas em ' + esc(d.periodo_label || 'no período') + '.</span></div>');
                return;
            }
            var html = '<div class="dash-top-list">';
            itens.forEach(function (it) {
                var totTxt = fmtBRL(it.total_gasto);
                var cid = parseInt(it.idClientes || 0, 10);
                var cliHref = (cid > 0 && ajaxUrls.clienteVer) ? (ajaxUrls.clienteVer + cid) : '';
                var openCli = cliHref
                    ? '<a class="dash-top-row is-link" href="' + esc(cliHref) + '" title="Abrir ' + esc(it.nome) + '">'
                    : '<div class="dash-top-row">';
                var closeCli = cliHref ? '</a>' : '</div>';
                html += openCli
                    + '<span class="dash-avatar" style="width:28px;height:28px;font-size:11px;">' + esc(iniciais(it.nome)) + '</span>'
                    + '<div class="dash-top-main">'
                    + '<span class="dash-top-name" title="' + esc(it.nome) + '">' + esc(it.nome) + '</span>'
                    + '<div class="dash-bar-track"><div class="dash-bar-fill" style="width:' + Math.max(4, Number(it.barra_pct || 0)) + '%"></div></div>'
                    + '<div class="dash-top-sub"><span>' + Number(it.qtd_compras || 0) + ' compra(s)/O.S.</span><span>Última: ' + esc(it.ultima_data_br || '—') + '</span></div>'
                    + '</div>'
                    + '<div class="dash-top-right"><span class="dash-top-primary js-valor-sensivel" data-valor-real="' + esc(totTxt) + '">' + esc(isValoresOcultos() ? 'R$ •••••' : totTxt) + '</span></div>'
                    + closeCli;
            });
            html += '</div>';
            $box.html(html);
        }

        if (initData.topClientes) renderTopClientes(initData.topClientes);

        $(document).on('click', '.js-cli-periodo', function () {
            var per = $(this).attr('data-periodo') || '90d';
            if (per === cliState.periodo) return;
            cliState.periodo = per;
            $('.js-cli-periodo').removeClass('is-active');
            $(this).addClass('is-active');
            saveWidgetPref({ clientes_periodo: per });
            var $w = $('[data-widget-id="top_clientes"]');
            abortPrev('top_clientes');
            $w.addClass('is-loading');
            activeRequests.top_clientes = $.ajax({
                url: ajaxUrls.dados,
                type: 'GET',
                dataType: 'json',
                cache: false,
                timeout: 15000,
                data: { widget: 'top_clientes', periodo: per }
            }).done(function (res) {
                if (res && res.result && res.data) renderTopClientes(res.data);
            }).fail(function (xhr, status) {
                if (status !== 'abort') notify('Falha ao atualizar Top Clientes.', 'error');
            }).always(function () {
                $w.removeClass('is-loading');
            });
        });

        // ---------- 7.6 Fluxo de Caixa Previsto ----------
        var fpState = { dias: (initData.fluxoPrevisto && initData.fluxoPrevisto.dias) || 15 };

        function renderFluxoPrevisto(d) {
            var canvas = document.getElementById('dashFluxoPrevChart');
            if (!canvas || !d || typeof Chart === 'undefined') return;
            var saldo = Number(d.saldo_projetado || 0);
            setSensitiveText($('#fpTotalEnt'), fmtBRL(d.total_entradas || 0));
            setSensitiveText($('#fpTotalSai'), fmtBRL(d.total_saidas || 0));
            setSensitiveText($('#fpSaldoProj'), fmtBRL(saldo));
            $('#fpSaldoProj').toggleClass('is-pos', saldo >= 0).toggleClass('is-neg', saldo < 0);

            var c = chartColors();
            if (charts.fluxoPrev) charts.fluxoPrev.destroy();
            charts.fluxoPrev = new Chart(canvas.getContext('2d'), {
                data: {
                    labels: d.labels || [],
                    datasets: [
                        { type: 'bar', label: 'A Receber', data: d.entradas || [], backgroundColor: 'rgba(16, 185, 129, 0.72)', borderRadius: 4, order: 2 },
                        { type: 'bar', label: 'A Pagar', data: d.saidas || [], backgroundColor: 'rgba(239, 68, 68, 0.7)', borderRadius: 4, order: 2 },
                        { type: 'line', label: 'Saldo Acumulado', data: d.saldo_acumulado || [], borderColor: '#0284c7', backgroundColor: '#0284c7', tension: 0.3, borderWidth: 2, pointRadius: d.dias === 30 ? 1.5 : 3, fill: false, order: 1 }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { position: 'bottom', labels: { usePointStyle: true, color: c.text, boxWidth: 8 } },
                        tooltip: {
                            backgroundColor: c.tooltipBg,
                            callbacks: { label: function (ctxItem) { return ctxItem.dataset.label + ': ' + fmtBRL(ctxItem.parsed.y); } }
                        }
                    },
                    scales: {
                        x: { grid: { display: false }, ticks: { color: c.text, maxTicksLimit: 10 } },
                        y: { grid: { color: c.grid }, ticks: { color: c.text, callback: function (v) { return fmtBRLCompact(v); } } }
                    }
                }
            });
            if (window.MaposCharts) window.MaposCharts.register(charts.fluxoPrev);
        }

        if (initData.fluxoPrevisto) renderFluxoPrevisto(initData.fluxoPrevisto);

        $(document).on('click', '.js-fp-dias', function () {
            var dias = parseInt($(this).attr('data-dias'), 10) || 15;
            if (dias === fpState.dias) return;
            fpState.dias = dias;
            $('.js-fp-dias').removeClass('is-active');
            $(this).addClass('is-active');
            saveWidgetPref({ fluxo_previsto_dias: dias });
            var $w = $('[data-widget-id="fluxo_caixa_previsto"]');
            abortPrev('fluxo_previsto');
            $w.addClass('is-loading');
            activeRequests.fluxo_previsto = $.ajax({
                url: ajaxUrls.dados,
                type: 'GET',
                dataType: 'json',
                cache: false,
                timeout: 15000,
                data: { widget: 'fluxo_previsto', dias: dias }
            }).done(function (res) {
                if (res && res.result && res.data) renderFluxoPrevisto(res.data);
            }).fail(function (xhr, status) {
                if (status !== 'abort') notify('Falha ao atualizar projeção de caixa.', 'error');
            }).always(function () {
                $w.removeClass('is-loading');
            });
        });

        // Resize com debounce para todos os gráficos Chart.js (ignora variações só de altura da barra de endereço mobile)
        var resizeTimer = null;
        var resizeMasonryTimer = null;
        var lastDashW = window.innerWidth;
        var wasNarrow = lastDashW <= 1020;
        window.addEventListener('resize', function () {
            if ($('#dashModalConfig').hasClass('in')) {
                syncVisualViewportVar();
            }
            var curDashW = window.innerWidth;
            if (curDashW === lastDashW) {
                return;
            }
            var isNarrow = curDashW <= 1020;
            lastDashW = curDashW;
            if (isNarrow !== wasNarrow) {
                wasNarrow = isNarrow;
                $('#dashGrid > .dash-widget').each(function () {
                    delete this.dataset.masonryRows;
                });
                layoutMasonryGrid();
            }
            clearTimeout(resizeTimer);
            clearTimeout(resizeMasonryTimer);
            resizeTimer = setTimeout(function () {
                Object.keys(charts).forEach(function (k) {
                    if (charts[k] && typeof charts[k].resize === 'function') {
                        charts[k].resize();
                    }
                });
                layoutMasonryGrid();
                resizeMasonryTimer = setTimeout(scheduleMasonry, 220);
            }, 130);
        });
        if (window.visualViewport) {
            window.visualViewport.addEventListener('resize', function () {
                if ($('#dashModalConfig').hasClass('in')) {
                    syncVisualViewportVar();
                }
            });
        }
        syncVisualViewportVar();

        // ---------- 8. Modal de Personalização do Dashboard ----------
        var $cfgModal = $('#dashModalConfig');
        if ($cfgModal.length) {
            var cfgModalSavedScrollY = null;
            $cfgModal.appendTo(document.body);
            $cfgModal.on('show shown show.bs.modal shown.bs.modal', function () {
                if (cfgModalSavedScrollY === null && !document.documentElement.classList.contains('dash-cfg-open')) {
                    cfgModalSavedScrollY = Math.round(window.pageYOffset || document.documentElement.scrollTop || document.body.scrollTop || 0);
                }
                syncVisualViewportVar();
                $('html, body').addClass('dash-cfg-open');
            });
            $cfgModal.on('hidden hidden.bs.modal', function () {
                if ($('.modal.in').not('#dashModalConfig').length === 0) {
                    $('html, body').removeClass('dash-cfg-open');
                    if (cfgModalSavedScrollY !== null) {
                        var restoreY = cfgModalSavedScrollY;
                        cfgModalSavedScrollY = null;
                        window.scrollTo(0, restoreY);
                        requestAnimationFrame(function () {
                            window.scrollTo(0, restoreY);
                        });
                    }
                }
            });

            $(document).on('click', '#btnOpenDashConfig', function () {
                $cfgModal.modal('show');
            });

            // Abas do modal Personalizar
            $cfgModal.on('click', '.dash-cfg-tab', function () {
                var t = $(this).attr('data-cfg-tab');
                if (!t) return;
                $cfgModal.find('.dash-cfg-tab').removeClass('is-active').attr('aria-selected', 'false');
                $(this).addClass('is-active').attr('aria-selected', 'true');
                $cfgModal.find('.dash-cfg-pane').removeClass('is-active');
                $cfgModal.find('.dash-cfg-pane[data-cfg-pane="' + t + '"]').addClass('is-active');
            });

            // Toggle visual
            $cfgModal.on('change', '.js-dash-cfg-toggle', function () {
                $(this).closest('.dash-cfg-item').toggleClass('is-off', !this.checked);
            });

            // Drag & drop (mouse HTML5 + toque mobile via alça .dash-cfg-grip) para todas as listas do modal
            function bindModalDragList(listEl) {
                if (!listEl) return;
                var draggedItem = null;

                listEl.addEventListener('dragstart', function (e) {
                    var item = e.target.closest('.dash-cfg-item');
                    if (!item || item.parentNode !== listEl) return;
                    draggedItem = item;
                    item.classList.add('is-dragging');
                    e.dataTransfer.effectAllowed = 'move';
                    try { e.dataTransfer.setData('text/plain', 'move'); } catch (err) {}
                });
                listEl.addEventListener('dragend', function () {
                    if (draggedItem) draggedItem.classList.remove('is-dragging');
                    draggedItem = null;
                });
                listEl.addEventListener('dragover', function (e) {
                    if (!draggedItem) return;
                    e.preventDefault();
                    var target = e.target.closest('.dash-cfg-item');
                    if (!target || target === draggedItem || target.parentNode !== listEl) return;
                    var rect = target.getBoundingClientRect();
                    var after = (e.clientY - rect.top) > (rect.height / 2);
                    if (after) {
                        listEl.insertBefore(draggedItem, target.nextSibling);
                    } else {
                        listEl.insertBefore(draggedItem, target);
                    }
                });

                // Suporte a toque (mobile) pegando pela alça .dash-cfg-grip
                var touchDragged = null;
                listEl.addEventListener('touchstart', function (e) {
                    var grip = e.target.closest('.dash-cfg-grip');
                    if (!grip) return;
                    var item = grip.closest('.dash-cfg-item');
                    if (!item || item.parentNode !== listEl) return;
                    touchDragged = item;
                    item.classList.add('is-dragging');
                }, { passive: true });

                listEl.addEventListener('touchmove', function (e) {
                    if (!touchDragged || !e.touches || !e.touches[0]) return;
                    e.preventDefault();
                    var y = e.touches[0].clientY;
                    var elUnder = document.elementFromPoint(e.touches[0].clientX, y);
                    var target = elUnder && elUnder.closest ? elUnder.closest('.dash-cfg-item') : null;
                    if (!target || target === touchDragged || target.parentNode !== listEl) return;
                    var rect = target.getBoundingClientRect();
                    var after = (y - rect.top) > (rect.height / 2);
                    if (after) {
                        listEl.insertBefore(touchDragged, target.nextSibling);
                    } else {
                        listEl.insertBefore(touchDragged, target);
                    }
                }, { passive: false });

                function endTouchDrag() {
                    if (touchDragged) {
                        touchDragged.classList.remove('is-dragging');
                        touchDragged = null;
                    }
                }
                listEl.addEventListener('touchend', endTouchDrag, { passive: true });
                listEl.addEventListener('touchcancel', endTouchDrag, { passive: true });
            }
            bindModalDragList(document.getElementById('dashCfgList'));
            bindModalDragList(document.getElementById('dashCfgShortcutsList'));
            bindModalDragList(document.getElementById('dashCfgKpisList'));
            bindModalDragList(document.getElementById('dashCfgOsTabsList'));

            // Salvar preferências (cards, atalhos, KPIs e pílulas de O.S.)
            $('#dashCfgSaveBtn').on('click', function () {
                var order = [], enabled = {};
                $('#dashCfgList .dash-cfg-item').each(function () {
                    var wid = $(this).attr('data-wid');
                    if (!wid) return;
                    order.push(wid);
                    enabled[wid] = $(this).find('.js-dash-cfg-toggle').is(':checked') ? 1 : 0;
                });

                var scOrder = [], scEnabled = {};
                $('#dashCfgShortcutsList .dash-cfg-item').each(function () {
                    var sid = $(this).attr('data-sc-id');
                    if (!sid) return;
                    scOrder.push(sid);
                    scEnabled[sid] = $(this).find('.js-dash-cfg-toggle').is(':checked') ? 1 : 0;
                });

                var kpiOrder = [], kpiEnabled = {};
                $('#dashCfgKpisList .dash-cfg-item').each(function () {
                    var kid = $(this).attr('data-kpi-id');
                    if (!kid) return;
                    kpiOrder.push(kid);
                    kpiEnabled[kid] = $(this).find('.js-dash-cfg-toggle').is(':checked') ? 1 : 0;
                });

                var osTabsOrder = [];
                $('#dashCfgOsTabsList .dash-cfg-item').each(function () {
                    var tid = $(this).attr('data-os-tab-id');
                    if (tid) osTabsOrder.push(tid);
                });

                var postData = {
                    order: JSON.stringify(order),
                    enabled: JSON.stringify(enabled)
                };
                if (scOrder.length) {
                    postData.shortcuts_order = JSON.stringify(scOrder);
                    postData.shortcuts_enabled = JSON.stringify(scEnabled);
                }
                if (kpiOrder.length) {
                    postData.kpis_order = JSON.stringify(kpiOrder);
                    postData.kpis_enabled = JSON.stringify(kpiEnabled);
                }
                if (osTabsOrder.length) {
                    postData.os_tabs_order = JSON.stringify(osTabsOrder);
                }
                clearTimeout(wpSaveTimer);
                wpSaveTimer = null;
                var $darkOpt = $('#dashCfgDefaultDarkCards');
                if ($darkOpt.length) {
                    widgetPrefsState.default_dark_cards = $darkOpt.is(':checked');
                }
                postData.widget_prefs = JSON.stringify(widgetPrefsState);

                var $btn = $(this).prop('disabled', true);
                $.ajax({
                    url: ajaxUrls.salvarPrefs,
                    type: 'POST',
                    dataType: 'json',
                    data: postData
                }).done(function (res) {
                    if (res && res.result) {
                        notify('Dashboard atualizado com sucesso.', 'success');
                        window.location.reload();
                    } else {
                        notify((res && res.message) || 'Erro ao salvar preferências.', 'error');
                        $btn.prop('disabled', false);
                    }
                }).fail(function () {
                    notify('Erro de comunicação ao salvar preferências.', 'error');
                    $btn.prop('disabled', false);
                });
            });

            // Restaurar padrão
            $('#dashCfgResetBtn').on('click', function () {
                var $btn = $(this).prop('disabled', true);
                $.ajax({
                    url: ajaxUrls.salvarPrefs,
                    type: 'POST',
                    dataType: 'json',
                    data: { reset: 1 }
                }).done(function (res) {
                    if (res && res.result) {
                        notify('Padrão restaurado.', 'success');
                        window.location.reload();
                    } else {
                        $btn.prop('disabled', false);
                    }
                }).fail(function () {
                    notify('Erro ao restaurar padrão.', 'error');
                    $btn.prop('disabled', false);
                });
            });
        }
    }

    $(document).ready(initDashboard);
})(jQuery);
