/* ============================================================================
 * Map-OS ERP — Contas a Pagar (Etapa 3)
 * ============================================================================ */
(function ($) {
    'use strict';

    var cfg = window.MAPOS_CP_CFG;
    if (!cfg || !document.getElementById('cpRoot')) {
        return;
    }

    var state = {
        pagina: 1,
        titulos: [],
        recorrencias: [],
        fornecedores: [],
        categorias: [],
        centros: [],
        selectedIds: {},
        currentPaySaldo: 0
    };

    function esc(s) {
        return String(s === undefined || s === null ? '' : s)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function money(v) {
        var n = Number(v) || 0;
        return 'R$ ' + n.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function parseBr(s) {
        if (typeof s === 'number') return s;
        var clean = String(s || '').replace(/[^\d.,\-]/g, '');
        if (!clean) return 0;
        var lc = clean.lastIndexOf(',');
        var ld = clean.lastIndexOf('.');
        if (lc !== -1 && ld !== -1) {
            clean = lc > ld ? clean.replace(/\./g, '').replace(',', '.') : clean.replace(/,/g, '');
        } else if (lc !== -1) {
            clean = clean.replace(',', '.');
        }
        return parseFloat(clean) || 0;
    }

    function fmtData(ymd) {
        if (!ymd || ymd.length < 10) return '-';
        var p = ymd.slice(0, 10).split('-');
        return p[2] + '/' + p[1] + '/' + p[0];
    }

    function toast(msg, type) {
        if (window.showMaposToast) {
            window.showMaposToast(msg, type || 'success', 3000);
        } else {
            alert(msg);
        }
    }

    function updateCsrf(res) {
        if (res && res.MAPOS_TOKEN) {
            var metaName = document.querySelector('meta[name="csrf-token-name"]');
            var metaHash = document.querySelector('meta[name="csrf-token-hash"]');
            if (metaHash) metaHash.setAttribute('content', res.MAPOS_TOKEN);
            if (metaName && window.setCsrfTokenInAllForms) {
                window.setCsrfTokenInAllForms(metaName.getAttribute('content'), 'MAPOS_CSRF_COOKIE');
            }
        }
    }

    function getCsrfField() {
        var metaName = document.querySelector('meta[name="csrf-token-name"]');
        var name = metaName ? metaName.getAttribute('content') : 'MAPOS_CSRF_TOKEN';
        var m = document.cookie.match(/MAPOS_CSRF_COOKIE=([^;]+)/);
        return { name: name, value: m ? decodeURIComponent(m[1]) : '' };
    }

    function setMoneyInput(sel, val, allowZero) {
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

    // Move modais para body (Bootstrap 2 z-index safe)
    ['#cpModalTitulo', '#cpModalPagar', '#cpModalRec', '#cpModalForn', '#cpModalSimple'].forEach(function (sel) {
        var el = document.querySelector(sel);
        if (el && el.parentNode !== document.body) {
            document.body.appendChild(el);
        }
    });

    function setTab(tabName) {
        var $bar = $('#cpTabsBar');
        $bar.find('.cp-tab-btn').removeClass('is-active');
        var $btn = $bar.find('.cp-tab-btn[data-cp-tab="' + tabName + '"]').addClass('is-active');
        $('.cp-pane').removeClass('is-active');
        $('.cp-pane[data-cp-pane="' + tabName + '"]').addClass('is-active');
        if ($bar.length && $btn.length) {
            var barEl = $bar[0];
            var actEl = $btn[0];
            barEl.scrollTo({ left: Math.max(0, actEl.offsetLeft - (barEl.clientWidth - actEl.offsetWidth) / 2), behavior: 'smooth' });
        }
    }

    function renderSelectOptions() {
        var catOpts = '<option value="">Sem categoria</option>';
        var catFil = '<option value="">Todas</option>';
        state.categorias.forEach(function (c) {
            if (!c.ativo) return;
            catOpts += '<option value="' + c.id + '">' + esc(c.nome) + '</option>';
            catFil += '<option value="' + c.id + '">' + esc(c.nome) + '</option>';
        });
        var prevFilCat = $('#cpFilCategoria').val();
        $('#cpFilCategoria').html(catFil).val(prevFilCat || '');
        $('#cpTitCat, #cpRecCat').html(catOpts);

        var ccOpts = '<option value="">Sem centro</option>';
        var ccFil = '<option value="">Todos</option>';
        state.centros.forEach(function (c) {
            if (!c.ativo) return;
            ccOpts += '<option value="' + c.id + '">' + esc(c.nome) + '</option>';
            ccFil += '<option value="' + c.id + '">' + esc(c.nome) + '</option>';
        });
        var prevFilCc = $('#cpFilCentro').val();
        $('#cpFilCentro').html(ccFil).val(prevFilCc || '');
        $('#cpTitCentro, #cpRecCentro').html(ccOpts);

        var fOpts = '<option value="">Selecionar fornecedor</option>';
        var fFil = '<option value="">Todos</option>';
        state.fornecedores.forEach(function (f) {
            fOpts += '<option value="' + f.id + '" data-nome="' + esc(f.nome) + '" data-pix="' + esc(f.chave_pix) + '" data-cat="' + (f.categoria_padrao_id || '') + '">' + esc(f.nome) + '</option>';
            fFil += '<option value="' + f.id + '">' + esc(f.nome) + '</option>';
        });
        var prevFilF = $('#cpFilFornecedor').val();
        $('#cpFilFornecedor').html(fFil).val(prevFilF || '');
        $('#cpTitFornSel, #cpRecForn').html(fOpts);
    }

    function renderKpis(k) {
        if (!k) return;
        $('#cpKpiVencVal').text(money(k.vencidas_valor));
        $('#cpKpiVencQtd').text(k.vencidas_qtd + (k.vencidas_qtd === 1 ? ' título' : ' títulos'));
        $('#cpKpiHojeVal').text(money(k.hoje_valor));
        $('#cpKpiHojeQtd').text(k.hoje_qtd + (k.hoje_qtd === 1 ? ' título' : ' títulos'));
        $('#cpKpiProx7Val').text(money(k.prox7_valor));
        $('#cpKpiProx7Qtd').text(k.prox7_qtd + (k.prox7_qtd === 1 ? ' título' : ' títulos'));
        $('#cpKpiAbertoVal').text(money(k.aberto_valor));
        $('#cpKpiAbertoQtd').text(k.aberto_qtd + (k.aberto_qtd === 1 ? ' título' : ' títulos'));
        $('#cpKpiPagoVal').text(money(k.pago_mes_valor));
        $('#cpKpiPagoQtd').text(k.pago_mes_qtd + (k.pago_mes_qtd === 1 ? ' quitado' : ' quitados'));
    }

    function syncBatchBar() {
        var ids = Object.keys(state.selectedIds).filter(function (k) { return state.selectedIds[k]; });
        if (ids.length > 0 && cfg.perms.edit) {
            var soma = 0;
            state.titulos.forEach(function (t) {
                if (state.selectedIds[String(t.id)]) soma += t.saldo_restante;
            });
            $('#cpBatchText').text(ids.length + ' selecionado(s) • ' + money(soma));
            $('#cpBatchBar').addClass('is-open');
        } else {
            $('#cpBatchBar').removeClass('is-open');
        }
    }

    function renderTitulos(total, pagina, paginas) {
        var $tb = $('#cpTableBody').empty();
        var $cards = $('#cpCardsBody').empty();
        $('#cpEmptyState').toggle(state.titulos.length === 0);

        state.titulos.forEach(function (t) {
            var chk = (!t.baixado && cfg.perms.edit)
                ? '<input type="checkbox" class="cp-row-chk" data-id="' + t.id + '"' + (state.selectedIds[String(t.id)] ? ' checked' : '') + ' />'
                : '';
            var catPill = t.categoria_nome
                ? '<span class="cp-cat-pill"><span class="cp-cat-dot" style="background:' + esc(t.categoria_cor) + '"></span>' + esc(t.categoria_nome) + '</span>'
                : '<span style="color:#94a3b8;font-size:11.5px;">-</span>';
            var stBadge = '<span class="cp-status-badge cp-st-' + esc(t.situacao) + '">' + esc(t.situacao_label) + '</span>';
            var valorMostrado = t.baixado ? (t.valor_pago_acumulado > 0 ? t.valor_pago_acumulado : t.valor) : t.saldo_restante;
            var valorSub = (!t.baixado && t.valor_pago_acumulado > 0)
                ? ('<div style="font-size:11px;color:#64748b;font-weight:600;">de ' + money(t.valor) + '</div>')
                : '';

            var subBits = [];
            if (t.fornecedor_nome) subBits.push('<span>' + esc(t.fornecedor_nome) + '</span>');
            if (t.numero_documento) subBits.push('<span>Doc ' + esc(t.numero_documento) + '</span>');
            if (t.centro_custo_nome) subBits.push('<span>' + esc(t.centro_custo_nome) + '</span>');
            if (t.aprovador_nome) subBits.push('<span style="color:#15803d;"><i class="bx bx-badge-check"></i> Aprovado</span>');

            var acts = '';
            if (t.tem_anexo) {
                acts += '<a href="' + esc(t.anexo_url) + '" target="_blank" rel="noopener" class="cp-icon-btn" title="Ver anexo"><i class="bx bx-paperclip"></i></a>';
            }
            if (t.chave_pix) {
                acts += '<button type="button" class="cp-icon-btn cp-btn-copy-pix" data-pix="' + esc(t.chave_pix) + '" title="Copiar chave PIX"><i class="bx bx-copy"></i></button>';
            }
            if (cfg.perms.edit) {
                acts += '<button type="button" class="cp-icon-btn is-pay cp-btn-pagar" data-id="' + t.id + '" title="' + (t.baixado ? 'Ver baixas' : 'Registrar pagamento') + '"><i class="bx ' + (t.baixado ? 'bx-history' : 'bx-dollar') + '"></i></button>';
                acts += '<button type="button" class="cp-icon-btn cp-btn-editar" data-id="' + t.id + '" title="Editar"><i class="bx bx-edit-alt"></i></button>';
            }
            if (cfg.perms.del) {
                acts += '<button type="button" class="cp-icon-btn is-del cp-btn-excluir" data-id="' + t.id + '" title="Excluir"><i class="bx bx-trash"></i></button>';
            }

            $tb.append(
                '<tr>'
                + (cfg.perms.edit ? '<td>' + chk + '</td>' : '')
                + '<td><div class="cp-desc-main">' + esc(t.descricao) + '</div><div class="cp-desc-sub">' + subBits.join(' • ') + '</div></td>'
                + '<td>' + catPill + '</td>'
                + '<td style="white-space:nowrap;">' + fmtData(t.data_vencimento) + '</td>'
                + '<td>' + stBadge + '</td>'
                + '<td class="cp-money-col">' + money(valorMostrado) + valorSub + '</td>'
                + '<td style="text-align:right;"><div class="cp-row-actions">' + acts + '</div></td>'
                + '</tr>'
            );

            $cards.append(
                '<div class="cp-mcard">'
                + '  <div class="cp-mcard-top">'
                + '    <div style="min-width:0;"><div class="cp-desc-main">' + esc(t.descricao) + '</div><div class="cp-desc-sub">' + esc(t.fornecedor_nome || 'Sem fornecedor') + '</div></div>'
                +      stBadge
                + '  </div>'
                + '  <div class="cp-mcard-meta">'
                + '    <div><span style="color:#64748b;">Vencimento:</span><br/><strong>' + fmtData(t.data_vencimento) + '</strong></div>'
                + '    <div style="text-align:right;"><span style="color:#64748b;">' + (t.baixado ? 'Pago' : 'Saldo') + ':</span><br/><strong>' + money(valorMostrado) + '</strong></div>'
                + '  </div>'
                + '  <div style="display:flex;align-items:center;justify-content:space-between;gap:6px;">'
                +      catPill
                + '    <div class="cp-mcard-actions">' + acts + '</div>'
                + '  </div>'
                + '</div>'
            );
        });

        var $pg = $('#cpPagination').empty();
        if (total > 0) {
            $pg.append('<span>Mostrando página ' + pagina + ' de ' + paginas + ' (' + total + ' registros)</span>');
            if (paginas > 1) {
                var nav = '<div style="display:flex;gap:6px;">';
                nav += '<button type="button" class="cp-icon-btn cp-pg-btn" data-pg="' + (pagina - 1) + '"' + (pagina <= 1 ? ' disabled style="opacity:.4;"' : '') + '><i class="bx bx-chevron-left"></i></button>';
                nav += '<button type="button" class="cp-icon-btn cp-pg-btn" data-pg="' + (pagina + 1) + '"' + (pagina >= paginas ? ' disabled style="opacity:.4;"' : '') + '><i class="bx bx-chevron-right"></i></button>';
                nav += '</div>';
                $pg.append(nav);
            }
        }
        syncBatchBar();
    }

    function renderRecorrencias() {
        var $l = $('#cpRecList').empty();
        if (!state.recorrencias.length) {
            $l.html('<div class="cp-empty">Nenhuma despesa fixa cadastrada ainda.</div>');
            return;
        }
        state.recorrencias.forEach(function (r) {
            var sub = 'Todo dia ' + r.dia_vencimento + ' • ' + (r.periodicidade === 'anual' ? 'Anual' : 'Mensal');
            if (r.fornecedor_nome) sub += ' • ' + r.fornecedor_nome;
            if (r.categoria_nome) sub += ' • ' + r.categoria_nome;
            var acts = '';
            if (cfg.perms.edit) acts += '<button type="button" class="cp-icon-btn cp-btn-edit-rec" data-id="' + r.id + '" title="Editar"><i class="bx bx-edit-alt"></i></button>';
            if (cfg.perms.del) acts += '<button type="button" class="cp-icon-btn is-del cp-btn-del-rec" data-id="' + r.id + '" title="Excluir"><i class="bx bx-trash"></i></button>';
            $l.append(
                '<div class="cp-simple-item">'
                + '<div style="min-width:0;"><div class="cp-desc-main">' + esc(r.descricao) + '</div><div class="cp-desc-sub">' + esc(sub) + '</div></div>'
                + '<div style="display:flex;align-items:center;gap:10px;"><strong>' + money(r.valor) + '</strong><div class="cp-row-actions">' + acts + '</div></div>'
                + '</div>'
            );
        });
    }

    function renderFornecedores() {
        var $l = $('#cpFornList').empty();
        if (!state.fornecedores.length) {
            $l.html('<div class="cp-empty">Nenhum fornecedor cadastrado.</div>');
            return;
        }
        state.fornecedores.forEach(function (f) {
            var info = [];
            if (f.documento) info.push(f.documento);
            if (f.celular || f.telefone) info.push(f.celular || f.telefone);
            if (f.chave_pix) info.push('PIX: ' + f.chave_pix);
            var acts = '';
            if (f.chave_pix) acts += '<button type="button" class="cp-icon-btn cp-btn-copy-pix" data-pix="' + esc(f.chave_pix) + '" title="Copiar chave PIX"><i class="bx bx-copy"></i></button>';
            if (cfg.perms.edit) acts += '<button type="button" class="cp-icon-btn cp-btn-edit-forn" data-id="' + f.id + '" title="Editar"><i class="bx bx-edit-alt"></i></button>';
            $l.append(
                '<div class="cp-simple-item">'
                + '<div style="min-width:0;"><div class="cp-desc-main">' + esc(f.nome) + '</div><div class="cp-desc-sub">' + esc(info.join(' • ') || 'Sem dados complementares') + '</div><div class="cp-desc-sub">Aberto: <strong>' + money(f.total_aberto) + '</strong> • Pago: <strong>' + money(f.total_pago) + '</strong></div></div>'
                + '<div class="cp-row-actions">' + acts + '</div>'
                + '</div>'
            );
        });
    }

    function renderCategoriasECentros() {
        var $c = $('#cpCatList').empty();
        state.categorias.forEach(function (cat) {
            var acts = (cfg.perms.edit || cfg.perms.add)
                ? '<button type="button" class="cp-icon-btn cp-btn-edit-cat" data-id="' + cat.id + '" title="Editar"><i class="bx bx-edit-alt"></i></button>'
                : '';
            $c.append(
                '<div class="cp-simple-item">'
                + '<div style="display:flex;align-items:center;gap:8px;min-width:0;"><span class="cp-cat-dot" style="width:12px;height:12px;background:' + esc(cat.cor) + '"></span><div class="cp-desc-main">' + esc(cat.nome) + '</div></div>'
                + '<div class="cp-row-actions">' + acts + '</div>'
                + '</div>'
            );
        });

        var $cc = $('#cpCentroList').empty();
        state.centros.forEach(function (ct) {
            var acts = (cfg.perms.edit || cfg.perms.add)
                ? '<button type="button" class="cp-icon-btn cp-btn-edit-centro" data-id="' + ct.id + '" title="Editar"><i class="bx bx-edit-alt"></i></button>'
                : '';
            $cc.append(
                '<div class="cp-simple-item">'
                + '<div class="cp-desc-main">' + esc(ct.nome) + (ct.codigo ? ' <span class="cp-cat-pill">' + esc(ct.codigo) + '</span>' : '') + '</div>'
                + '<div class="cp-row-actions">' + acts + '</div>'
                + '</div>'
            );
        });
    }

    function loadDados(cb) {
        var qs = new URLSearchParams({
            status: $('#cpFilStatus').val() || 'abertos',
            busca: ($('#cpFilBusca').val() || '').trim(),
            categoria_id: $('#cpFilCategoria').val() || '',
            centro_custo_id: $('#cpFilCentro').val() || '',
            fornecedor_id: $('#cpFilFornecedor').val() || '',
            busca_forn: ($('#cpBuscaForn').val() || '').trim(),
            pagina: String(state.pagina)
        });
        $.getJSON(cfg.urls.dados + '?' + qs.toString(), function (res) {
            if (!res || !res.ok) return;
            state.titulos = res.itens || [];
            state.recorrencias = res.recorrencias || [];
            state.fornecedores = res.fornecedores || [];
            state.categorias = res.categorias || [];
            state.centros = res.centros || [];
            renderKpis(res.kpis);
            renderSelectOptions();
            renderTitulos(res.total || 0, res.pagina || 1, res.paginas || 1);
            renderRecorrencias();
            renderFornecedores();
            renderCategoriasECentros();
            if (typeof cb === 'function') cb();
        });
    }

    function atualizarTotalPagarLive() {
        var p = parseBr($('#cpPayPrincipal').val());
        var j = parseBr($('#cpPayJuros').val());
        var m = parseBr($('#cpPayMulta').val());
        var d = parseBr($('#cpPayDesc').val());
        var tot = Math.max(0, p + j + m - d);
        $('#cpPayTotalLive').text(money(tot));
    }

    function abrirModalPagamento(id) {
        $.getJSON(cfg.urls.detalhes + id, function (res) {
            if (!res || !res.ok || !res.titulo) {
                toast('Título não encontrado.', 'error');
                return;
            }
            var t = res.titulo;
            state.currentPaySaldo = t.saldo_restante;
            $('#cpPayId').val(t.id);
            $('#cpPayTitleInfo').text(t.descricao + (t.fornecedor_nome ? ' — ' + t.fornecedor_nome : ''));
            $('#cpPaySumOrig').text(money(t.valor));
            $('#cpPaySumPago').text(money(t.valor_pago_acumulado));
            $('#cpPaySumSaldo').text(money(t.saldo_restante));
            $('#cpPayData').val(new Date().toISOString().slice(0, 10));
            $('#cpPayForma').val(t.forma_pgto || 'PIX');
            $('#cpPayObs').val('');
            $('#cpPayComprovante').val('');
            setMoneyInput('#cpPayPrincipal', t.saldo_restante > 0 ? t.saldo_restante : 0, true);
            setMoneyInput('#cpPayJuros', 0, true);
            setMoneyInput('#cpPayMulta', 0, true);
            setMoneyInput('#cpPayDesc', 0, true);
            atualizarTotalPagarLive();

            $('#cpFormPagar').toggle(!t.baixado);
            $('#cpBtnConfirmarPagar').toggle(!t.baixado && cfg.perms.edit);

            var pags = t.pagamentos || [];
            if (pags.length) {
                var h = '';
                pags.forEach(function (p) {
                    var estBtn = (!p.estornado && cfg.perms.edit)
                        ? '<button type="button" class="cp-icon-btn is-del cp-btn-estornar" data-pag="' + p.id + '" data-tit="' + t.id + '" title="Estornar baixa"><i class="bx bx-undo"></i></button>'
                        : '';
                    var compBtn = p.tem_comprovante
                        ? '<a href="' + esc(p.comprovante_url) + '" target="_blank" rel="noopener" class="cp-icon-btn" title="Ver comprovante"><i class="bx bx-paperclip"></i></a>'
                        : '';
                    h += '<div class="cp-pay-hist-item' + (p.estornado ? ' is-estornado' : '') + '">'
                        + '<div><strong>' + fmtData(p.data_pagamento) + ' • ' + money(p.valor_total_pago) + '</strong>'
                        + '<div style="font-size:11px;color:#64748b;">' + esc(p.forma_pgto || '-')
                        + (p.valor_juros > 0 ? ' • Juros ' + money(p.valor_juros) : '')
                        + (p.valor_multa > 0 ? ' • Multa ' + money(p.valor_multa) : '')
                        + (p.valor_desconto > 0 ? ' • Desc ' + money(p.valor_desconto) : '')
                        + (p.estornado ? ' • ESTORNADO' : '')
                        + '</div></div>'
                        + '<div class="cp-row-actions">' + compBtn + estBtn + '</div>'
                        + '</div>';
                });
                $('#cpPayHistList').html(h);
                $('#cpPayHistWrap').show();
            } else {
                $('#cpPayHistWrap').hide();
            }

            updateVh();
            $('#cpModalPagar').modal('show');
        });
    }

    // Eventos UI
    $(document).on('click', '#cpTabsBar .cp-tab-btn', function () { setTab($(this).attr('data-cp-tab')); });
    $(document).on('click', '.cp-kpi-card', function () {
        setTab('titulos');
        $('#cpFilStatus').val($(this).attr('data-cp-kpi'));
        state.pagina = 1;
        loadDados();
    });
    $('#cpBtnFiltrar').on('click', function () { state.pagina = 1; loadDados(); });
    $('#cpFilStatus, #cpFilCategoria, #cpFilCentro, #cpFilFornecedor').on('change', function () { state.pagina = 1; loadDados(); });
    $('#cpFilBusca').on('keydown', function (e) { if (e.key === 'Enter') { state.pagina = 1; loadDados(); } });
    var fornTimer = null;
    $('#cpBuscaForn').on('input', function () { clearTimeout(fornTimer); fornTimer = setTimeout(loadDados, 250); });
    $(document).on('click', '.cp-pg-btn', function () {
        var pg = parseInt($(this).attr('data-pg'), 10);
        if (pg >= 1) { state.pagina = pg; loadDados(); }
    });

    $(document).on('change', '#cpCheckAll', function () {
        var ck = $(this).is(':checked');
        state.selectedIds = {};
        $('.cp-row-chk').each(function () {
            $(this).prop('checked', ck);
            if (ck) state.selectedIds[$(this).attr('data-id')] = true;
        });
        syncBatchBar();
    });
    $(document).on('change', '.cp-row-chk', function () {
        var id = $(this).attr('data-id');
        if ($(this).is(':checked')) state.selectedIds[id] = true;
        else delete state.selectedIds[id];
        syncBatchBar();
    });

    $(document).on('click', '.cp-btn-copy-pix', function () {
        var pix = $(this).attr('data-pix') || '';
        if (navigator.clipboard && pix) {
            navigator.clipboard.writeText(pix).then(function () { toast('Chave PIX copiada!', 'success'); });
        }
    });

    // Novo / Editar Título
    $('#cpBtnNovoTitulo').on('click', function () {
        $('#cpFormTitulo')[0].reset();
        $('#cpTitId').val('');
        $('#cpModalTituloLabel').text('Nova Conta a Pagar');
        $('#cpBoletoInfo').hide();
        $('#cpParcelasRow, #cpJaPagoWrap').show();
        $('#cpTitVenc').val(new Date().toISOString().slice(0, 10));
        setMoneyInput('#cpTitValor', 0, false);
        updateVh();
        $('#cpModalTitulo').modal('show');
    });

    $('#cpTitFornSel').on('change', function () {
        var $opt = $(this).find(':selected');
        if ($opt.val()) {
            $('#cpTitFornNome').val($opt.attr('data-nome') || '');
            if ($opt.attr('data-pix') && !$('#cpTitPix').val()) $('#cpTitPix').val($opt.attr('data-pix'));
            if ($opt.attr('data-cat') && !$('#cpTitCat').val()) $('#cpTitCat').val($opt.attr('data-cat'));
        }
    });

    $('#cpBtnLerBoleto').on('click', function () {
        var cod = ($('#cpTitBarcode').val() || '').trim();
        if (!cod) { toast('Cole a linha digitável primeiro.', 'warning'); return; }
        var csrf = getCsrfField();
        var data = { codigo: cod };
        if (csrf.value) data[csrf.name] = csrf.value;
        $.post(cfg.urls.parsearBoleto, data, function (res) {
            updateCsrf(res);
            if (!res || !res.ok) {
                $('#cpBoletoInfo').text((res && res.message) || 'Código inválido.').show();
                return;
            }
            var parts = [];
            if (res.banco_nome) parts.push(res.banco_nome);
            if (res.valor) {
                setMoneyInput('#cpTitValor', res.valor, false);
                parts.push(money(res.valor));
            }
            if (res.vencimento) {
                $('#cpTitVenc').val(res.vencimento);
                parts.push('Venc.: ' + fmtData(res.vencimento));
            }
            $('#cpTitForma').val('Boleto');
            $('#cpBoletoInfo').text('Identificado: ' + parts.join(' • ')).show();
            toast('Boleto lido com sucesso!', 'success');
        }, 'json').fail(function (xhr) {
            var j = xhr.responseJSON || {};
            $('#cpBoletoInfo').text(j.message || 'Não foi possível ler o boleto.').show();
        });
    });

    $(document).on('click', '.cp-btn-editar', function () {
        var id = $(this).attr('data-id');
        $.getJSON(cfg.urls.detalhes + id, function (res) {
            if (!res || !res.ok || !res.titulo) return;
            var t = res.titulo;
            $('#cpFormTitulo')[0].reset();
            $('#cpTitId').val(t.id);
            $('#cpModalTituloLabel').text('Editar Conta a Pagar #' + t.id);
            $('#cpTitBarcode').val(t.codigo_barras || '');
            $('#cpBoletoInfo').hide();
            $('#cpTitDesc').val(t.descricao);
            $('#cpTitFornSel').val(t.fornecedor_id || '');
            $('#cpTitFornNome').val(t.fornecedor_nome || '');
            $('#cpTitCat').val(t.categoria_id || '');
            $('#cpTitCentro').val(t.centro_custo_id || '');
            setMoneyInput('#cpTitValor', t.valor, false);
            $('#cpTitVenc').val(t.data_vencimento);
            $('#cpTitForma').val(t.forma_pgto || 'Boleto');
            $('#cpTitDoc').val(t.numero_documento || '');
            $('#cpTitPix').val(t.chave_pix || '');
            $('#cpTitObs').val(t.observacoes || '');
            $('#cpParcelasRow, #cpJaPagoWrap').hide();
            updateVh();
            $('#cpModalTitulo').modal('show');
        });
    });

    $('#cpBtnSalvarTitulo').on('click', function () {
        var $btn = $(this).prop('disabled', true);
        var fd = new FormData(document.getElementById('cpFormTitulo'));
        var csrf = getCsrfField();
        if (csrf.value) fd.set(csrf.name, csrf.value);
        $.ajax({
            url: cfg.urls.salvarTitulo,
            type: 'POST',
            data: fd,
            processData: false,
            contentType: false,
            dataType: 'json'
        }).done(function (res) {
            updateCsrf(res);
            if (res && res.ok) {
                $('#cpModalTitulo').modal('hide');
                toast(res.message || 'Salvo!', 'success');
                loadDados();
            } else {
                toast((res && res.message) || 'Erro ao salvar.', 'error');
            }
        }).fail(function (xhr) {
            updateCsrf(xhr.responseJSON);
            toast((xhr.responseJSON && xhr.responseJSON.message) || 'Falha ao salvar conta.', 'error');
        }).always(function () { $btn.prop('disabled', false); });
    });

    // Pagamento / Baixa Parcial / Estorno
    $(document).on('click', '.cp-btn-pagar', function () { abrirModalPagamento($(this).attr('data-id')); });
    $('#cpPayPrincipal, #cpPayJuros, #cpPayMulta, #cpPayDesc').on('input change keyup', atualizarTotalPagarLive);

    $('#cpBtnConfirmarPagar').on('click', function () {
        var $btn = $(this).prop('disabled', true);
        var fd = new FormData(document.getElementById('cpFormPagar'));
        var csrf = getCsrfField();
        if (csrf.value) fd.set(csrf.name, csrf.value);
        $.ajax({
            url: cfg.urls.pagar,
            type: 'POST',
            data: fd,
            processData: false,
            contentType: false,
            dataType: 'json'
        }).done(function (res) {
            updateCsrf(res);
            if (res && res.ok) {
                $('#cpModalPagar').modal('hide');
                toast(res.message || 'Pagamento registrado!', 'success');
                loadDados();
            } else {
                toast((res && res.message) || 'Erro ao pagar.', 'error');
            }
        }).fail(function (xhr) {
            updateCsrf(xhr.responseJSON);
            toast((xhr.responseJSON && xhr.responseJSON.message) || 'Falha ao registrar baixa.', 'error');
        }).always(function () { $btn.prop('disabled', false); });
    });

    $(document).on('click', '.cp-btn-estornar', function () {
        var pagId = $(this).attr('data-pag');
        var titId = $(this).attr('data-tit');
        if (!confirm('Deseja estornar esta baixa?')) return;
        var csrf = getCsrfField();
        var data = { pagamento_id: pagId };
        if (csrf.value) data[csrf.name] = csrf.value;
        $.post(cfg.urls.estornarPagamento, data, function (res) {
            updateCsrf(res);
            if (res && res.ok) {
                toast(res.message || 'Estornado!', 'success');
                loadDados();
                abrirModalPagamento(titId);
            } else {
                toast((res && res.message) || 'Erro ao estornar.', 'error');
            }
        }, 'json');
    });

    $('#cpBtnPagarLote').on('click', function () {
        var ids = Object.keys(state.selectedIds).filter(function (k) { return state.selectedIds[k]; });
        if (!ids.length) return;
        if (!confirm('Quitar ' + ids.length + ' título(s) selecionado(s) pelo saldo integral?')) return;
        var csrf = getCsrfField();
        var data = { ids: ids.join(','), data_pagamento: $('#cpBatchData').val(), forma_pgto: $('#cpBatchForma').val() };
        if (csrf.value) data[csrf.name] = csrf.value;
        $.post(cfg.urls.pagarLote, data, function (res) {
            updateCsrf(res);
            if (res && res.ok) {
                state.selectedIds = {};
                $('#cpCheckAll').prop('checked', false);
                toast(res.message || 'Títulos quitados!', 'success');
                loadDados();
            } else {
                toast((res && res.message) || 'Falha na baixa em lote.', 'error');
            }
        }, 'json');
    });

    $(document).on('click', '.cp-btn-excluir', function () {
        var id = $(this).attr('data-id');
        if (!confirm('Excluir permanentemente esta conta a pagar?')) return;
        var csrf = getCsrfField();
        var data = { id: id };
        if (csrf.value) data[csrf.name] = csrf.value;
        $.post(cfg.urls.excluirTitulo, data, function (res) {
            updateCsrf(res);
            if (res && res.ok) {
                toast(res.message || 'Excluído!', 'success');
                loadDados();
            } else {
                toast((res && res.message) || 'Erro ao excluir.', 'error');
            }
        }, 'json');
    });

    // Despesas Fixas
    $('#cpBtnGerarRec').on('click', function () {
        var csrf = getCsrfField();
        var data = { competencia: new Date().toISOString().slice(0, 7) };
        if (csrf.value) data[csrf.name] = csrf.value;
        $.post(cfg.urls.gerarRecorrencias, data, function (res) {
            updateCsrf(res);
            toast((res && res.message) || 'Verificação concluída.', 'success');
            loadDados();
        }, 'json');
    });
    $('#cpBtnNovaRec').on('click', function () {
        $('#cpFormRec')[0].reset();
        $('#cpRecId').val('');
        setMoneyInput('#cpRecValor', 0, false);
        updateVh();
        $('#cpModalRec').modal('show');
    });
    $(document).on('click', '.cp-btn-edit-rec', function () {
        var id = Number($(this).attr('data-id'));
        var r = state.recorrencias.find(function (x) { return x.id === id; });
        if (!r) return;
        $('#cpRecId').val(r.id);
        $('#cpRecDesc').val(r.descricao);
        setMoneyInput('#cpRecValor', r.valor, false);
        $('#cpRecDia').val(r.dia_vencimento);
        $('#cpRecPer').val(r.periodicidade || 'mensal');
        $('#cpRecCat').val(r.categoria_id || '');
        $('#cpRecForn').val(r.fornecedor_id || '');
        $('#cpRecCentro').val(r.centro_custo_id || '');
        $('#cpRecInicio').val(r.data_inicio || '');
        $('#cpRecPix').val(r.chave_pix || '');
        updateVh();
        $('#cpModalRec').modal('show');
    });
    $('#cpBtnSalvarRec').on('click', function () {
        var csrf = getCsrfField();
        var data = $('#cpFormRec').serializeArray();
        if (csrf.value) data.push({ name: csrf.name, value: csrf.value });
        $.post(cfg.urls.salvarRecorrencia, data, function (res) {
            updateCsrf(res);
            if (res && res.ok) {
                $('#cpModalRec').modal('hide');
                toast(res.message || 'Salvo!', 'success');
                loadDados();
            } else toast((res && res.message) || 'Erro.', 'error');
        }, 'json');
    });
    $(document).on('click', '.cp-btn-del-rec', function () {
        if (!confirm('Remover esta despesa fixa?')) return;
        var csrf = getCsrfField();
        var data = { id: $(this).attr('data-id') };
        if (csrf.value) data[csrf.name] = csrf.value;
        $.post(cfg.urls.excluirRecorrencia, data, function (res) {
            updateCsrf(res);
            toast((res && res.message) || 'Removido.', 'success');
            loadDados();
        }, 'json');
    });

    // Fornecedores
    $('#cpBtnNovoForn').on('click', function () {
        $('#cpFormForn')[0].reset();
        $('#cpFornId').val('');
        updateVh();
        $('#cpModalForn').modal('show');
    });
    $(document).on('click', '.cp-btn-edit-forn', function () {
        var id = Number($(this).attr('data-id'));
        var f = state.fornecedores.find(function (x) { return x.id === id; });
        if (!f) return;
        $('#cpFornId').val(f.id);
        $('#cpFornNome').val(f.nome);
        $('#cpFornRazao').val(f.razao_social || '');
        $('#cpFornDoc').val(f.documento || '');
        $('#cpFornIe').val(f.inscricao_estadual || '');
        $('#cpFornPrazo').val(f.prazo_padrao_dias || 30);
        $('#cpFornTel').val(f.telefone || '');
        $('#cpFornCel').val(f.celular || '');
        $('#cpFornPix').val(f.chave_pix || '');
        $('#cpFornBanco').val(f.banco_info || '');
        $('#cpFornEmail').val(f.email || '');
        updateVh();
        $('#cpModalForn').modal('show');
    });
    $('#cpBtnSalvarForn').on('click', function () {
        var csrf = getCsrfField();
        var data = $('#cpFormForn').serializeArray();
        if (csrf.value) data.push({ name: csrf.name, value: csrf.value });
        $.post(cfg.urls.salvarFornecedor, data, function (res) {
            updateCsrf(res);
            if (res && res.ok) {
                $('#cpModalForn').modal('hide');
                toast(res.message || 'Fornecedor salvo!', 'success');
                loadDados();
            } else toast((res && res.message) || 'Erro.', 'error');
        }, 'json');
    });

    // Categorias e Centros de Custo
    function openSimpleModal(tipo, obj) {
        $('#cpFormSimple')[0].reset();
        $('#cpSimpleTipo').val(tipo);
        $('#cpSimpleId').val(obj ? obj.id : '');
        $('#cpSimpleNome').val(obj ? obj.nome : '');
        if (tipo === 'categoria') {
            $('#cpSimpleTitle').text(obj ? 'Editar Categoria' : 'Nova Categoria');
            $('#cpSimpleGrupoWrap, #cpSimpleCorWrap').show();
            $('#cpSimpleCodigoWrap').hide();
            $('#cpSimpleGrupo').val(obj ? (obj.dre_grupo || 'despesa_operacional') : 'despesa_operacional');
            $('#cpSimpleCor').val(obj ? (obj.cor || '#0284c7') : '#0284c7');
        } else {
            $('#cpSimpleTitle').text(obj ? 'Editar Centro de Custo' : 'Novo Centro de Custo');
            $('#cpSimpleGrupoWrap, #cpSimpleCorWrap').hide();
            $('#cpSimpleCodigoWrap').show();
            $('#cpSimpleCodigo').val(obj ? (obj.codigo || '') : '');
        }
        updateVh();
        $('#cpModalSimple').modal('show');
    }
    $('#cpBtnNovaCat').on('click', function () { openSimpleModal('categoria', null); });
    $('#cpBtnNovoCentro').on('click', function () { openSimpleModal('centro', null); });
    $(document).on('click', '.cp-btn-edit-cat', function () {
        var id = Number($(this).attr('data-id'));
        openSimpleModal('categoria', state.categorias.find(function (x) { return x.id === id; }));
    });
    $(document).on('click', '.cp-btn-edit-centro', function () {
        var id = Number($(this).attr('data-id'));
        openSimpleModal('centro', state.centros.find(function (x) { return x.id === id; }));
    });
    $('#cpBtnSalvarSimple').on('click', function () {
        var tipo = $('#cpSimpleTipo').val();
        var url = tipo === 'categoria' ? cfg.urls.salvarCategoria : cfg.urls.salvarCentroCusto;
        var csrf = getCsrfField();
        var data = $('#cpFormSimple').serializeArray();
        if (csrf.value) data.push({ name: csrf.name, value: csrf.value });
        $.post(url, data, function (res) {
            updateCsrf(res);
            if (res && res.ok) {
                $('#cpModalSimple').modal('hide');
                toast(res.message || 'Salvo!', 'success');
                loadDados();
            } else toast((res && res.message) || 'Erro.', 'error');
        }, 'json');
    });

    // Boot
    loadDados(function () {
        if (cfg.pagarId > 0) {
            abrirModalPagamento(cfg.pagarId);
        }
    });
})(jQuery);
