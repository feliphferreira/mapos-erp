/* ============================================================================
 * Map-OS ERP — Caixa & Bancos / Tesouraria (Etapa 4)
 * ============================================================================ */
(function ($) {
    'use strict';

    var cfg = window.MAPOS_TS_CFG;
    if (!cfg || !document.getElementById('tsRoot')) {
        return;
    }

    var state = {
        contas: [],
        transferencias: [],
        turnos: [],
        taxas: [],
        bandeira: 'todas',
        concItens: [],
        regras: [],
        fluxoDias: 30,
        fluxoChart: null
    };

    function esc(s) {
        return String(s === undefined || s === null ? '' : s)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }
    function money(v) {
        var n = Number(v) || 0;
        return 'R$ ' + n.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }
    function parseBr(s) {
        if (typeof s === 'number') return s;
        var c = String(s || '').replace(/[^\d.,\-]/g, '');
        if (!c) return 0;
        var lc = c.lastIndexOf(','), ld = c.lastIndexOf('.');
        if (lc !== -1 && ld !== -1) c = lc > ld ? c.replace(/\./g, '').replace(',', '.') : c.replace(/,/g, '');
        else if (lc !== -1) c = c.replace(',', '.');
        return parseFloat(c) || 0;
    }
    function fmtData(ymd) {
        if (!ymd || ymd.length < 10) return '-';
        var p = ymd.slice(0, 10).split('-');
        return p[2] + '/' + p[1] + '/' + p[0];
    }
    function fmtDt(dt) {
        if (!dt) return '-';
        return fmtData(dt.slice(0, 10)) + ' ' + dt.slice(11, 16);
    }
    function toast(msg, type) {
        if (window.showMaposToast) window.showMaposToast(msg, type || 'success', 3200);
        else alert(msg);
    }
    function getCsrf() {
        var m = document.cookie.match(/MAPOS_CSRF_COOKIE=([^;]+)/);
        var meta = document.querySelector('meta[name="csrf-token-name"]');
        return { name: meta ? meta.getAttribute('content') : 'MAPOS_CSRF_TOKEN', value: m ? decodeURIComponent(m[1]) : '' };
    }
    function syncCsrf(res) {
        if (res && res.csrf_token) {
            var mh = document.querySelector('meta[name="csrf-token-hash"]');
            if (mh) mh.setAttribute('content', res.csrf_token);
        }
    }
    function setMoney(sel, val, allowZero) {
        var el = document.querySelector(sel);
        if (!el) return;
        if (window.MaposMoneyInput && typeof window.MaposMoneyInput.setValue === 'function') {
            window.MaposMoneyInput.setValue(el, val, allowZero);
        } else {
            el.value = (Number(val) || 0).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }
    }
    function updateVh() {
        var h = (window.visualViewport && window.visualViewport.height) ? window.visualViewport.height : window.innerHeight;
        document.documentElement.style.setProperty('--mapos-vh', Math.round(h) + 'px');
    }
    updateVh();
    window.addEventListener('resize', updateVh);

    // Move modais para body
    ['#tsModalConta', '#tsModalTransf', '#tsModalExtrato', '#tsModalConcLanc', '#tsModalRegras'].forEach(function (sel) {
        var el = document.querySelector(sel);
        if (el && el.parentNode !== document.body) document.body.appendChild(el);
    });

    function setTab(tab) {
        var $bar = $('#tsTabsBar');
        $bar.find('.ts-tab-btn').removeClass('is-active');
        var $btn = $bar.find('.ts-tab-btn[data-ts-tab="' + tab + '"]').addClass('is-active');
        $('.ts-pane').removeClass('is-active');
        $('.ts-pane[data-ts-pane="' + tab + '"]').addClass('is-active');
        if ($bar.length && $btn.length) {
            $bar[0].scrollTo({ left: Math.max(0, $btn[0].offsetLeft - ($bar[0].clientWidth - $btn[0].offsetWidth) / 2), behavior: 'smooth' });
        }
        if (tab === 'turnos') loadTurnos();
        else if (tab === 'taxas') loadTaxas();
        else if (tab === 'conciliacao') loadConciliacao();
        else if (tab === 'fluxo') loadFluxo();
    }

    function populateContaSelects() {
        var ativas = state.contas.filter(function (c) { return Number(c.ativo) === 1; });
        var opts = '';
        ativas.forEach(function (c) {
            opts += '<option value="' + c.id + '">' + esc(c.nome) + '</option>';
        });
        $('#tsTrOrigem, #tsTrDestino, #tsImpConta').each(function () {
            var cur = $(this).val();
            $(this).html(opts);
            if (cur) $(this).val(cur);
        });
        if (ativas.length >= 2 && $('#tsTrOrigem').val() === $('#tsTrDestino').val()) {
            $('#tsTrDestino').val(ativas[1].id);
        }
        var optsAll = '<option value="0">Todas as contas</option>' + opts;
        $('#tsConcFiltroConta, #tsFluxoConta').each(function () {
            var cur = $(this).val() || '0';
            $(this).html(optsAll).val(cur);
        });
    }

    function renderContas() {
        var $g = $('#tsAccountsGrid').empty();
        if (!state.contas.length) {
            $g.html('<div class="ts-empty">Nenhuma carteira cadastrada.</div>');
            return;
        }
        state.contas.forEach(function (c) {
            var neg = c.saldo_atual < 0 ? ' is-neg' : '';
            var inat = Number(c.ativo) === 0 ? ' is-inativa' : '';
            var badge = c.padrao ? '<span class="ts-pill-tag is-ok">Padrão</span>' : (Number(c.ativo) === 0 ? '<span class="ts-pill-tag is-warn">Inativa</span>' : '');
            var acts = '<button type="button" class="ts-icon-btn ts-btn-extrato" data-id="' + c.id + '" title="Ver extrato"><i class="bx bx-list-ul"></i></button>';
            if (cfg.perms.edit) acts += '<button type="button" class="ts-icon-btn ts-btn-edit-conta" data-id="' + c.id + '" title="Editar"><i class="bx bx-edit-alt"></i></button>';
            if (cfg.perms.del) acts += '<button type="button" class="ts-icon-btn is-del ts-btn-del-conta" data-id="' + c.id + '" title="Excluir"><i class="bx bx-trash"></i></button>';
            $g.append(
                '<div class="ts-acc-card' + inat + '" style="border-top-color:' + esc(c.cor || '#2563eb') + ';">'
                + '<div class="ts-acc-top"><div><div class="ts-acc-name">' + esc(c.nome) + '</div><div class="ts-acc-type">' + esc(c.tipo_label) + (c.banco_nome ? ' • ' + esc(c.banco_nome) : '') + '</div></div>' + badge + '</div>'
                + '<div class="ts-acc-bal' + neg + '">' + money(c.saldo_atual) + '</div>'
                + '<div class="ts-acc-meta"><span class="is-pos">+ ' + money(c.total_entradas) + '</span><span class="is-neg">- ' + money(c.total_saidas) + '</span></div>'
                + '<div class="ts-acc-actions">' + acts + '</div>'
                + '</div>'
            );
        });
    }

    function renderTransferencias() {
        var $tb = $('#tsTransfBody').empty();
        var $cm = $('#tsTransfCards').empty();
        if (!state.transferencias.length) {
            $('#tsTransfEmpty').show();
            return;
        }
        $('#tsTransfEmpty').hide();
        state.transferencias.forEach(function (t) {
            var del = cfg.perms.del ? '<button type="button" class="ts-icon-btn is-del ts-btn-del-transf" data-id="' + t.id + '" title="Remover"><i class="bx bx-trash"></i></button>' : '';
            $tb.append(
                '<tr><td>' + fmtData(t.data_transferencia) + '</td>'
                + '<td><strong>' + esc(t.origem_nome) + '</strong> → <strong>' + esc(t.destino_nome) + '</strong></td>'
                + '<td>' + esc(t.descricao) + '</td>'
                + '<td class="ts-num"><strong>' + money(t.valor) + '</strong></td>'
                + '<td class="ts-num">' + del + '</td></tr>'
            );
            $cm.append(
                '<div class="ts-mcard"><div style="display:flex;justify-content:space-between;gap:8px;"><strong>' + money(t.valor) + '</strong><span>' + fmtData(t.data_transferencia) + '</span></div>'
                + '<div style="font-size:12.5px;">' + esc(t.origem_nome) + ' → ' + esc(t.destino_nome) + '</div>'
                + '<div class="ts-conc-sub">' + esc(t.descricao) + '</div>'
                + (del ? '<div style="text-align:right;">' + del + '</div>' : '') + '</div>'
            );
        });
    }

    function loadResumo() {
        $.getJSON(cfg.urls.resumo, function (res) {
            if (!res || !res.ok) return;
            state.contas = res.contas || [];
            state.transferencias = res.transferencias || [];
            $('#tsKpiSaldo').text(money(res.saldo_total));
            var ativas = state.contas.filter(function (c) { return Number(c.ativo) === 1; }).length;
            $('#tsKpiContasQtd').text(ativas + ' carteira(s) ativa(s)');
            $('#tsKpiTurnos').text(String(res.turnos_abertos || 0));
            $('#tsKpiConc').text(String(res.conciliacao_pendentes || 0));
            $('#tsKpiProj').text(money(res.projecao_30d));
            $('#tsKpiProjCard').toggleClass('is-danger', (res.dias_negativos_30d || 0) > 0).toggleClass('is-info', (res.dias_negativos_30d || 0) === 0);
            $('#tsKpiProjSub').text((res.dias_negativos_30d || 0) > 0 ? res.dias_negativos_30d + ' dia(s) negativo(s)' : 'Fluxo saudável');
            if ((res.sem_conta_qtd || 0) > 0) {
                $('#tsSemContaQtd').text(res.sem_conta_qtd);
                $('#tsSemContaNotice').show();
            } else $('#tsSemContaNotice').hide();
            $('#tsChkExigirCaixa').prop('checked', !!res.exigir_caixa_aberto);
            populateContaSelects();
            renderContas();
            renderTransferencias();
        });
    }

    // ---- TURNOS ----
    function loadTurnos() {
        $.getJSON(cfg.urls.listarTurnos, function (res) {
            if (!res || !res.ok) return;
            $('#tsChkExigirCaixa').prop('checked', !!res.exigir_caixa_aberto);
            var list = res.turnos || [];
            var $tb = $('#tsTurnosBody').empty();
            var $cm = $('#tsTurnosCards').empty();
            if (!list.length) { $('#tsTurnosEmpty').show(); return; }
            $('#tsTurnosEmpty').hide();
            list.forEach(function (t) {
                var stBadge = t.status === 'aberto'
                    ? '<span class="ts-pill-tag is-ok">Aberto</span>'
                    : '<span class="ts-pill-tag">Fechado</span>';
                var difHtml = t.status === 'aberto' ? '<span class="ts-conc-sub">Conferência cega</span>'
                    : (Number(t.diferenca_total) === 0 ? '<span class="ts-pill-tag is-ok">Exato</span>'
                        : (Number(t.diferenca_total) > 0 ? '<span class="ts-pill-tag">+' + money(t.diferenca_total) + '</span>'
                            : '<span class="ts-pill-tag is-neg">' + money(t.diferenca_total) + '</span>'));
                var link = '<a class="ts-icon-btn" href="' + esc(cfg.urls.comprovanteTurno + t.id) + '" target="_blank" rel="noopener" title="Comprovante"><i class="bx bx-printer"></i></a>';
                $tb.append(
                    '<tr><td><strong>#' + t.id + '</strong> ' + stBadge + '</td>'
                    + '<td>' + esc(t.operador_nome) + '</td>'
                    + '<td>' + fmtDt(t.aberto_em) + (t.fechado_em ? '<br><small>' + fmtDt(t.fechado_em) + '</small>' : '') + '</td>'
                    + '<td class="ts-num">' + money(t.saldo_abertura) + '</td>'
                    + '<td class="ts-num"><span class="is-pos">+' + money(t.total_suprimentos) + '</span> / <span class="is-neg">-' + money(t.total_sangrias) + '</span></td>'
                    + '<td class="ts-num">' + difHtml + '</td>'
                    + '<td class="ts-num">' + link + '</td></tr>'
                );
                $cm.append(
                    '<div class="ts-mcard"><div style="display:flex;justify-content:space-between;align-items:center;"><strong>Turno #' + t.id + '</strong>' + stBadge + '</div>'
                    + '<div style="font-size:12.5px;">' + esc(t.operador_nome) + ' • Fundo ' + money(t.saldo_abertura) + '</div>'
                    + '<div style="display:flex;justify-content:space-between;align-items:center;">' + difHtml + link + '</div></div>'
                );
            });
        });
    }

    // ---- TAXAS ----
    function labelTaxa(it) {
        if (it.forma === 'pix') return 'PIX';
        if (it.forma === 'debito') return 'Cartão Débito';
        return 'Crédito ' + it.parcelas + 'x';
    }
    function recalcTaxasSim() {
        var base = Math.max(0, parseBr($('#tsSimValor').val()));
        $('.ts-taxa-row').each(function () {
            var pct = Math.max(0, parseBr($(this).find('.js-taxa-pct').val()));
            var liq = Math.max(0, base - (base * pct / 100));
            $(this).find('.js-taxa-sim').text(money(liq));
        });
    }
    function loadTaxas() {
        $.getJSON(cfg.urls.listarTaxas + '?bandeira=' + encodeURIComponent(state.bandeira), function (res) {
            if (!res || !res.ok) return;
            state.taxas = res.itens || [];
            $('#tsChkTaxasAtivo').prop('checked', !!res.ativo);
            var contasOpts = '<option value="">Padrão</option>';
            state.contas.filter(function (c) { return Number(c.ativo) === 1; }).forEach(function (c) {
                contasOpts += '<option value="' + c.id + '">' + esc(c.nome) + '</option>';
            });
            var $tb = $('#tsTaxasBody').empty();
            var $cm = $('#tsTaxasCards').empty();
            state.taxas.forEach(function (it, idx) {
                var pctStr = Number(it.taxa_pct || 0).toFixed(2).replace('.', ',');
                var dis = cfg.perms.edit ? '' : ' disabled';
                $tb.append(
                    '<tr class="ts-taxa-row" data-idx="' + idx + '" data-forma="' + esc(it.forma) + '" data-parcelas="' + it.parcelas + '">'
                    + '<td><strong>' + esc(labelTaxa(it)) + '</strong></td>'
                    + '<td><input type="text" class="ts-taxa-input js-taxa-pct" value="' + pctStr + '"' + dis + ' /></td>'
                    + '<td><input type="number" min="0" max="365" class="ts-taxa-input js-taxa-prazo" value="' + Number(it.prazo_dias || 0) + '"' + dis + ' /></td>'
                    + '<td><select class="ts-taxa-conta js-taxa-conta"' + dis + '>' + contasOpts + '</select></td>'
                    + '<td class="ts-num"><strong class="is-pos js-taxa-sim">R$ 0,00</strong></td></tr>'
                );
                $tb.find('tr:last .js-taxa-conta').val(it.conta_destino_id || '');
                $cm.append(
                    '<div class="ts-mcard"><div style="display:flex;justify-content:space-between;"><strong>' + esc(labelTaxa(it)) + '</strong><span>' + pctStr + '% • D+' + Number(it.prazo_dias || 0) + '</span></div></div>'
                );
            });
            recalcTaxasSim();
        });
    }

    // ---- CONCILIAÇÃO ----
    function loadConciliacao() {
        var cid = $('#tsConcFiltroConta').val() || '0';
        var st = $('#tsConcFiltroStatus').val() || 'pendente';
        $.getJSON(cfg.urls.listarConciliacao + '?conta_id=' + cid + '&status=' + st, function (res) {
            if (!res || !res.ok) return;
            state.concItens = res.itens || [];
            state.regras = res.regras || [];
            var $l = $('#tsConcList').empty();
            if (!state.concItens.length) { $('#tsConcEmpty').show(); return; }
            $('#tsConcEmpty').hide();
            state.concItens.forEach(function (it) {
                var valCls = it.tipo === 'credito' ? 'is-pos' : 'is-neg';
                var sinal = it.tipo === 'credito' ? '+ ' : '- ';
                var html = '<div class="ts-conc-item" data-conc="' + it.id + '">'
                    + '<div class="ts-conc-top"><div><div class="ts-conc-title">' + esc(it.descricao) + '</div>'
                    + '<div class="ts-conc-sub">' + fmtData(it.data_tx) + ' • ' + esc(it.conta_nome || 'Conta') + (it.origem_arquivo ? ' • ' + esc(it.origem_arquivo) : '') + '</div></div>'
                    + '<strong class="' + valCls + '" style="font-size:15px;">' + sinal + money(it.valor) + '</strong></div>';

                if (it.status === 'pendente') {
                    if (it.sugestoes && it.sugestoes.length) {
                        var s = it.sugestoes[0];
                        html += '<div class="ts-conc-match"><span><strong>Sugestão (' + s.score + '%):</strong> ' + esc(s.descricao) + ' • ' + fmtData(s.data_ref) + ' • ' + money(s.valor) + '</span>'
                            + '<button type="button" class="ts-mini-btn is-ok js-conc-match" data-conc="' + it.id + '" data-lanc="' + s.idLancamentos + '"><i class="bx bx-check"></i> Conciliar</button></div>';
                    }
                    var regraTag = it.regra_sugerida ? ' <span class="ts-pill-tag is-ok">Regra: ' + esc(it.regra_sugerida.categoria_nome || it.regra_sugerida.padrao_texto) + '</span>' : '';
                    html += '<div class="ts-conc-actions">' + regraTag
                        + '<button type="button" class="ts-mini-btn is-pri js-conc-criar" data-conc="' + it.id + '"><i class="bx bx-plus"></i> Criar Lançamento</button>'
                        + '<button type="button" class="ts-mini-btn is-warn js-conc-ignorar" data-conc="' + it.id + '"><i class="bx bx-hide"></i> Ignorar</button></div>';
                } else {
                    html += '<div class="ts-conc-actions">'
                        + (it.lanc_descricao ? '<span class="ts-conc-sub" style="margin-right:auto;">Vinculado: ' + esc(it.lanc_descricao) + '</span>' : '')
                        + '<button type="button" class="ts-mini-btn js-conc-desfazer" data-conc="' + it.id + '"><i class="bx bx-undo"></i> Desfazer</button></div>';
                }
                html += '</div>';
                $l.append(html);
            });
        });
    }

    // ---- FLUXO PROJETADO ----
    function loadFluxo() {
        var cid = $('#tsFluxoConta').val() || '0';
        var atr = $('#tsFluxoAtrasados').is(':checked') ? '1' : '0';
        $.getJSON(cfg.urls.fluxoProjetado + '?dias=' + state.fluxoDias + '&conta_id=' + cid + '&incluir_atrasados=' + atr, function (res) {
            if (!res || !res.ok) return;
            var k = res.kpis || {};
            $('#tsFlxIni').text(money(k.saldo_inicial));
            $('#tsFlxEnt').text('+ ' + money(k.total_entradas));
            $('#tsFlxSai').text('- ' + money(k.total_saidas));
            $('#tsFlxFim').text(money(k.saldo_final_projetado)).toggleClass('is-neg', k.saldo_final_projetado < 0).toggleClass('is-pos', k.saldo_final_projetado >= 0);

            if ((k.dias_negativos || 0) > 0) {
                $('#tsRiskText').text('Atenção: projeção aponta saldo negativo em ' + k.dias_negativos + ' dia(s). Menor saldo: ' + money(k.menor_saldo) + ' em ' + fmtData(k.menor_saldo_data) + '.');
                $('#tsRiskBanner').show();
            } else $('#tsRiskBanner').hide();

            var serie = res.serie || [];
            var canvasEl = document.getElementById('tsFluxoChart');
            var wrapEl = canvasEl ? canvasEl.parentNode : null;
            if (window.Chart && canvasEl) {
                var svgOld = wrapEl ? wrapEl.querySelector('.ts-svg-fallback') : null;
                if (svgOld) svgOld.remove();
                canvasEl.style.display = 'block';
                var ctx = canvasEl.getContext('2d');
                if (state.fluxoChart) state.fluxoChart.destroy();
                var isDark = document.documentElement.classList.contains('mapos-theme-dark');
                var tickColor = isDark ? '#cbd5e1' : '#475569';
                state.fluxoChart = new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: serie.map(function (d) { return d.label; }),
                        datasets: [
                            { label: 'Entradas', data: serie.map(function (d) { return d.entradas; }), backgroundColor: 'rgba(22, 163, 74, 0.72)', borderRadius: 4, order: 2 },
                            { label: 'Saídas', data: serie.map(function (d) { return d.saidas; }), backgroundColor: 'rgba(220, 38, 38, 0.72)', borderRadius: 4, order: 2 },
                            {
                                label: 'Saldo Projetado', type: 'line',
                                data: serie.map(function (d) { return d.saldo_acumulado; }),
                                borderColor: '#2563eb', backgroundColor: 'rgba(37,99,235,0.1)',
                                borderWidth: 2.5, pointRadius: 2, tension: 0.25, fill: false, order: 1
                            }
                        ]
                    },
                    options: {
                        responsive: true, maintainAspectRatio: false,
                        plugins: { legend: { labels: { color: tickColor } } },
                        scales: {
                            x: { ticks: { color: tickColor, maxTicksLimit: 12 }, grid: { display: false } },
                            y: { ticks: { color: tickColor }, grid: { color: isDark ? 'rgba(148,163,184,0.15)' : 'rgba(15,23,42,0.08)' } }
                        }
                    }
                });
            } else if (wrapEl && serie.length) {
                if (canvasEl) canvasEl.style.display = 'none';
                var oldSvg = wrapEl.querySelector('.ts-svg-fallback');
                if (oldSvg) oldSvg.remove();
                var vals = serie.map(function (d) { return Number(d.saldo_acumulado) || 0; });
                var minV = Math.min.apply(null, vals.concat([0])), maxV = Math.max.apply(null, vals.concat([1]));
                var spanV = (maxV - minV) || 1;
                var W = 900, H = 240, pad = 28;
                var pts = serie.map(function (d, i) {
                    var x = pad + (i / Math.max(1, serie.length - 1)) * (W - pad * 2);
                    var y = H - pad - ((Number(d.saldo_acumulado) - minV) / spanV) * (H - pad * 2);
                    return x.toFixed(1) + ',' + y.toFixed(1);
                }).join(' ');
                var y0 = H - pad - ((0 - minV) / spanV) * (H - pad * 2);
                var div = document.createElement('div');
                div.className = 'ts-svg-fallback';
                div.style.cssText = 'width:100%;height:100%;display:flex;align-items:center;';
                div.innerHTML = '<svg viewBox="0 0 ' + W + ' ' + H + '" style="width:100%;height:100%;">'
                    + '<line x1="' + pad + '" y1="' + y0.toFixed(1) + '" x2="' + (W - pad) + '" y2="' + y0.toFixed(1) + '" stroke="#94a3b8" stroke-dasharray="4 4"/>'
                    + '<polyline fill="none" stroke="#2563eb" stroke-width="3" points="' + pts + '"/>'
                    + '<text x="' + pad + '" y="18" font-size="12" fill="#475569">Saldo projetado (' + serie.length + ' dias)</text>'
                    + '</svg>';
                wrapEl.appendChild(div);
            }

            var movs = serie.filter(function (d) { return d.entradas > 0 || d.saidas > 0 || d.risco_negativo; });
            var $tb = $('#tsFluxoBody').empty();
            var $cm = $('#tsFluxoCards').empty();
            if (!movs.length) { $('#tsFluxoEmpty').show(); return; }
            $('#tsFluxoEmpty').hide();
            movs.slice(0, 60).forEach(function (d) {
                var rc = d.risco_negativo ? ' class="is-risk"' : '';
                var sCls = d.saldo_acumulado < 0 ? 'is-neg' : 'is-pos';
                $tb.append(
                    '<tr' + rc + '><td><strong>' + fmtData(d.data) + '</strong>' + (d.risco_negativo ? ' <span class="ts-pill-tag is-neg">Negativo</span>' : '') + '</td>'
                    + '<td class="ts-num is-pos">' + (d.entradas > 0 ? '+ ' + money(d.entradas) : '-') + '</td>'
                    + '<td class="ts-num is-neg">' + (d.saidas > 0 ? '- ' + money(d.saidas) : '-') + '</td>'
                    + '<td class="ts-num">' + (d.recorrencias_previstas > 0 ? money(d.recorrencias_previstas) : '-') + '</td>'
                    + '<td class="ts-num ' + sCls + '">' + money(d.saldo_acumulado) + '</td></tr>'
                );
                $cm.append(
                    '<div class="ts-mcard' + (d.risco_negativo ? ' is-risk' : '') + '"><div style="display:flex;justify-content:space-between;"><strong>' + fmtData(d.data) + '</strong><strong class="' + sCls + '">' + money(d.saldo_acumulado) + '</strong></div>'
                    + '<div style="font-size:12px;"><span class="is-pos">+' + money(d.entradas) + '</span> • <span class="is-neg">-' + money(d.saidas) + '</span></div></div>'
                );
            });
        });
    }

    // ---- EVENTOS ----
    $(document).on('click', '#tsTabsBar .ts-tab-btn', function () { setTab($(this).attr('data-ts-tab')); });
    $(document).on('change', '.ts-file-input', function () {
        var f = this.files && this.files[0];
        var $w = $('.ts-file-drop[data-file-drop="' + this.id + '"]');
        if (f) { $w.addClass('has-file'); $w.find('.ts-file-name').text(f.name); $w.find('.ts-file-clear').show(); }
        else { $w.removeClass('has-file'); $w.find('.ts-file-name').text('Escolher arquivo .ofx ou .csv'); $w.find('.ts-file-clear').hide(); }
    });
    $(document).on('click', '.ts-file-clear', function () {
        var id = $(this).attr('data-clear-file');
        var el = document.getElementById(id); if (el) el.value = '';
        var $w = $('.ts-file-drop[data-file-drop="' + id + '"]');
        $w.removeClass('has-file'); $w.find('.ts-file-name').text('Escolher arquivo .ofx ou .csv'); $(this).hide();
    });

    // Conta CRUD
    $('#tsBtnNovaConta').on('click', function () {
        $('#tsFormConta')[0].reset();
        $('#tsContaId').val('');
        $('#tsModalContaTitle').text('Nova Conta');
        $('#tsContaCor').val('#2563eb');
        $('#tsContaDataIni').val(new Date().toISOString().slice(0, 10));
        setMoney('#tsContaSaldoIni', 0, true);
        updateVh();
        $('#tsModalConta').modal('show');
    });
    $(document).on('click', '.ts-btn-edit-conta', function () {
        var id = Number($(this).attr('data-id'));
        var c = state.contas.find(function (x) { return x.id === id; });
        if (!c) return;
        $('#tsContaId').val(c.id);
        $('#tsModalContaTitle').text('Editar Conta');
        $('#tsContaNome').val(c.nome);
        $('#tsContaTipo').val(c.tipo);
        $('#tsContaCor').val(c.cor || '#2563eb');
        $('#tsContaDataIni').val(c.data_saldo_inicial);
        $('#tsContaBanco').val(c.banco_nome || '');
        $('#tsContaAg').val(c.agencia || '');
        $('#tsContaNum').val(c.numero_conta || '');
        $('#tsContaObs').val(c.observacoes || '');
        $('#tsContaPadrao').prop('checked', !!c.padrao);
        setMoney('#tsContaSaldoIni', c.saldo_inicial, true);
        updateVh();
        $('#tsModalConta').modal('show');
    });
    $('#tsBtnSalvarConta').on('click', function () {
        var csrf = getCsrf();
        var data = $('#tsFormConta').serializeArray();
        if (csrf.value) data.push({ name: csrf.name, value: csrf.value });
        $.post(cfg.urls.salvarConta, data, function (res) {
            syncCsrf(res);
            if (res && res.ok) { $('#tsModalConta').modal('hide'); toast(res.message, 'success'); loadResumo(); }
            else toast((res && res.message) || 'Erro ao salvar.', 'error');
        }, 'json');
    });
    $(document).on('click', '.ts-btn-del-conta', function () {
        if (!confirm('Excluir ou desativar esta conta?')) return;
        var csrf = getCsrf();
        var d = { id: $(this).attr('data-id') }; if (csrf.value) d[csrf.name] = csrf.value;
        $.post(cfg.urls.excluirConta, d, function (res) { syncCsrf(res); toast((res && res.message) || 'Concluído.', 'success'); loadResumo(); }, 'json');
    });
    $(document).on('click', '.ts-btn-extrato', function () {
        var id = $(this).attr('data-id');
        $.getJSON(cfg.urls.extratoConta + id, function (res) {
            if (!res || !res.ok) return;
            $('#tsExtTitle').text('Extrato — ' + res.conta.nome);
            $('#tsExtIni').text(money(res.conta.saldo_inicial));
            $('#tsExtData').text(fmtData(res.conta.data_saldo_inicial));
            $('#tsExtAtual').text(money(res.conta.saldo_atual));
            var movs = res.movimentacoes || [];
            $('#tsExtQtd').text(String(movs.length));
            var $l = $('#tsExtList').empty();
            if (!movs.length) $l.html('<div class="ts-empty">Sem movimentos desde a data do saldo inicial.</div>');
            movs.forEach(function (m) {
                var cls = m.direcao === 'entrada' ? 'is-pos' : 'is-neg';
                var sg = m.direcao === 'entrada' ? '+ ' : '- ';
                $l.append('<div class="ts-ext-row"><div><strong>' + esc(m.descricao) + '</strong><div class="ts-conc-sub">' + fmtData(m.data) + ' • ' + esc(m.detalhe) + '</div></div><div style="text-align:right;"><strong class="' + cls + '">' + sg + money(m.valor) + '</strong><div class="ts-conc-sub">Saldo ' + money(m.saldo_apos) + '</div></div></div>');
            });
            updateVh();
            $('#tsModalExtrato').modal('show');
        });
    });

    // Transferência
    $('#tsBtnTransferir').on('click', function () {
        populateContaSelects();
        $('#tsTrValor').val(''); $('#tsTrDesc').val('');
        $('#tsTrData').val(new Date().toISOString().slice(0, 10));
        setMoney('#tsTrValor', 0, false);
        updateVh();
        $('#tsModalTransf').modal('show');
    });
    $('#tsBtnSalvarTransf').on('click', function () {
        var csrf = getCsrf();
        var data = $('#tsFormTransf').serializeArray();
        if (csrf.value) data.push({ name: csrf.name, value: csrf.value });
        $.post(cfg.urls.criarTransferencia, data, function (res) {
            syncCsrf(res);
            if (res && res.ok) { $('#tsModalTransf').modal('hide'); toast(res.message, 'success'); loadResumo(); }
            else toast((res && res.message) || 'Erro.', 'error');
        }, 'json').fail(function (xhr) {
            syncCsrf(xhr.responseJSON);
            toast((xhr.responseJSON && xhr.responseJSON.message) || 'Falha na transferência.', 'error');
        });
    });
    $(document).on('click', '.ts-btn-del-transf', function () {
        if (!confirm('Remover esta transferência?')) return;
        var csrf = getCsrf();
        var d = { id: $(this).attr('data-id') }; if (csrf.value) d[csrf.name] = csrf.value;
        $.post(cfg.urls.excluirTransferencia, d, function (res) { syncCsrf(res); toast((res && res.message) || 'Removida.', 'success'); loadResumo(); }, 'json');
    });

    // Exigir caixa aberto
    $('#tsChkExigirCaixa').on('change', function () {
        var csrf = getCsrf();
        var d = { exigir_caixa_aberto: $(this).is(':checked') ? '1' : '0' }; if (csrf.value) d[csrf.name] = csrf.value;
        $.post(cfg.urls.salvarConfigCaixa, d, function (res) { syncCsrf(res); toast((res && res.message) || 'Configuração salva.', 'success'); }, 'json');
    });

    // Taxas
    $(document).on('click', '#tsBandeiraPills .ts-pill-mini', function () {
        $('#tsBandeiraPills .ts-pill-mini').removeClass('is-active');
        $(this).addClass('is-active');
        state.bandeira = $(this).attr('data-bandeira');
        loadTaxas();
    });
    $(document).on('input keyup change', '.js-taxa-pct, #tsSimValor', recalcTaxasSim);
    $('#tsBtnSalvarTaxas').on('click', function () {
        var itens = [];
        $('.ts-taxa-row').each(function () {
            itens.push({
                forma: $(this).attr('data-forma'),
                parcelas: Number($(this).attr('data-parcelas')),
                taxa_pct: $(this).find('.js-taxa-pct').val(),
                prazo_dias: Number($(this).find('.js-taxa-prazo').val() || 0),
                conta_destino_id: $(this).find('.js-taxa-conta').val() || null
            });
        });
        var csrf = getCsrf();
        var d = { bandeira: state.bandeira, ativo: $('#tsChkTaxasAtivo').is(':checked') ? '1' : '0', itens_json: JSON.stringify(itens) };
        if (csrf.value) d[csrf.name] = csrf.value;
        $.post(cfg.urls.salvarTaxasLote, d, function (res) {
            syncCsrf(res);
            if (res && res.ok) toast(res.message, 'success');
            else toast((res && res.message) || 'Erro.', 'error');
        }, 'json');
    });

    // Conciliação
    $('#tsBtnImportar').on('click', function () {
        var fd = new FormData(document.getElementById('tsFormImportar'));
        var csrf = getCsrf(); if (csrf.value) fd.set(csrf.name, csrf.value);
        $.ajax({ url: cfg.urls.importarExtrato, type: 'POST', data: fd, processData: false, contentType: false, dataType: 'json' })
            .done(function (res) { syncCsrf(res); toast(res.message || 'Importado!', 'success'); loadResumo(); loadConciliacao(); })
            .fail(function (xhr) { syncCsrf(xhr.responseJSON); toast((xhr.responseJSON && xhr.responseJSON.message) || 'Erro na importação.', 'error'); });
    });
    $('#tsBtnAtualizarConc, #tsConcFiltroConta, #tsConcFiltroStatus').on('click change', function (e) {
        if (e.type === 'click' || this.tagName === 'SELECT') loadConciliacao();
    });
    $(document).on('click', '.js-conc-match', function () {
        var csrf = getCsrf();
        var d = { conciliacao_id: $(this).attr('data-conc'), lancamento_id: $(this).attr('data-lanc') };
        if (csrf.value) d[csrf.name] = csrf.value;
        $.post(cfg.urls.conciliarItem, d, function (res) { syncCsrf(res); toast((res && res.message) || 'Conciliado!', 'success'); loadResumo(); loadConciliacao(); }, 'json');
    });
    $(document).on('click', '.js-conc-criar', function () {
        var id = Number($(this).attr('data-conc'));
        var it = state.concItens.find(function (x) { return x.id === id; });
        if (!it) return;
        var rg = it.regra_sugerida;
        $('#tsClId').val(it.id);
        $('#tsClRegraId').val(rg ? rg.id : '');
        $('#tsClDesc').val((rg && rg.descricao_padrao) || it.descricao);
        $('#tsClCat').val((rg && rg.categoria_id) || '');
        $('#tsClCentro').val((rg && rg.centro_custo_id) || '');
        $('#tsClForma').val((rg && rg.forma_pgto) || 'Transferência');
        $('#tsClPadrao').val(it.descricao.slice(0, 40));
        $('#tsClSalvarRegra').prop('checked', !rg);
        updateVh();
        $('#tsModalConcLanc').modal('show');
    });
    $('#tsBtnSalvarConcLanc').on('click', function () {
        var csrf = getCsrf();
        var data = $('#tsFormConcLanc').serializeArray();
        if (csrf.value) data.push({ name: csrf.name, value: csrf.value });
        $.post(cfg.urls.criarLancamentoConciliacao, data, function (res) {
            syncCsrf(res);
            if (res && res.ok) { $('#tsModalConcLanc').modal('hide'); toast(res.message, 'success'); loadResumo(); loadConciliacao(); }
            else toast((res && res.message) || 'Erro.', 'error');
        }, 'json');
    });
    $(document).on('click', '.js-conc-ignorar', function () {
        var csrf = getCsrf(); var d = { conciliacao_id: $(this).attr('data-conc') }; if (csrf.value) d[csrf.name] = csrf.value;
        $.post(cfg.urls.ignorarConciliacao, d, function (res) { syncCsrf(res); loadResumo(); loadConciliacao(); }, 'json');
    });
    $(document).on('click', '.js-conc-desfazer', function () {
        var csrf = getCsrf(); var d = { conciliacao_id: $(this).attr('data-conc') }; if (csrf.value) d[csrf.name] = csrf.value;
        $.post(cfg.urls.desfazerConciliacao, d, function (res) { syncCsrf(res); loadResumo(); loadConciliacao(); }, 'json');
    });
    $('#tsBtnGerenciarRegras').on('click', function () {
        $.getJSON(cfg.urls.listarRegras, function (res) {
            var rgs = (res && res.regras) || [];
            var $l = $('#tsRegrasList').empty();
            if (!rgs.length) $('#tsRegrasEmpty').show();
            else {
                $('#tsRegrasEmpty').hide();
                rgs.forEach(function (r) {
                    var del = cfg.perms.del ? '<button type="button" class="ts-icon-btn is-del js-del-regra" data-id="' + r.id + '"><i class="bx bx-trash"></i></button>' : '';
                    $l.append('<div class="ts-ext-row"><div><strong>"' + esc(r.padrao_texto) + '"</strong><div class="ts-conc-sub">' + esc(r.tipo) + (r.categoria_nome ? ' • ' + esc(r.categoria_nome) : '') + ' • usada ' + r.vezes_aplicada + 'x</div></div>' + del + '</div>');
                });
            }
            updateVh();
            $('#tsModalRegras').modal('show');
        });
    });
    $(document).on('click', '.js-del-regra', function () {
        var csrf = getCsrf(); var d = { id: $(this).attr('data-id') }; if (csrf.value) d[csrf.name] = csrf.value;
        $.post(cfg.urls.excluirRegra, d, function () { $('#tsBtnGerenciarRegras').trigger('click'); }, 'json');
    });

    // Fluxo
    $(document).on('click', '#tsFluxoDias .ts-pill-mini', function () {
        $('#tsFluxoDias .ts-pill-mini').removeClass('is-active');
        $(this).addClass('is-active');
        state.fluxoDias = Number($(this).attr('data-dias')) || 30;
        loadFluxo();
    });
    $('#tsFluxoConta, #tsFluxoAtrasados').on('change', loadFluxo);

    // Boot
    loadResumo();
    if (cfg.tabInicial && cfg.tabInicial !== 'contas') {
        setTab(cfg.tabInicial);
    }
})(jQuery);
