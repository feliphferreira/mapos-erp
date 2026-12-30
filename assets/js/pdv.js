(function ($) {
    'use strict';

    var CFG = window.MAPOS_PDV_CONFIG || {};
    var cf = CFG.consumidorFinal || { id: 0, nome: 'Consumidor Final' };

    var defaultPrefs = CFG.prefs || { auto_print: false, print_format: '80mm' };
    var DRAFT_KEY = 'mapos_pdv_draft_u' + String(CFG.usuarioId || 0);
    var RECENT_CLI_KEY = 'mapos_pdv_recent_cli_u' + String(CFG.usuarioId || 0);

    var state = {
        cart: [],
        selectedIndex: -1,
        editingVendaId: 0,
        editingVendaStatus: 'Aberto',
        editingStockReserved: {},
        observacoes: '',
        descontoGlobal: { tipo: 'real', valor: 0 },
        recentClients: [],
        recentesMap: {},
        cliente: {
            id: cf.id || 0,
            nome: cf.nome || 'Consumidor Final',
            sub: 'Cliente padrão do caixa'
        },
        prefs: {
            auto_print: !!defaultPrefs.auto_print,
            print_format: defaultPrefs.print_format === 'a4' ? 'a4' : '80mm'
        },
        prodResults: [],
        prodActiveIdx: -1,
        prodTimer: null,
        prodXhr: null,
        prodSeq: 0,
        stagedProduct: null,
        cliResults: [],
        cliCacheDefault: null,
        cliTimer: null,
        cliXhr: null,
        cliSeq: 0
    };

    function r2(n) {
        return Math.round((Number(n || 0) + 0.0000001) * 100) / 100;
    }

    function brl(n) {
        return 'R$ ' + Number(n || 0).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function esc(s) {
        return $('<div>').text(s === null || s === undefined ? '' : String(s)).html();
    }

    function parseMoney(v) {
        if (window.MaposMoneyInput && typeof window.MaposMoneyInput.parse === 'function') {
            return window.MaposMoneyInput.parse(v);
        }
        var s = String(v || '').replace(/[^0-9,.\-]/g, '');
        if (s.indexOf(',') !== -1) s = s.replace(/\./g, '').replace(',', '.');
        var n = parseFloat(s);
        return isNaN(n) ? 0 : n;
    }

    function fmtNum(n) {
        if (window.MaposMoneyInput && typeof window.MaposMoneyInput.formatNumber === 'function') {
            return window.MaposMoneyInput.formatNumber(n);
        }
        return r2(n).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function calcItemTotals(it) {
        var bruto = r2(it.preco * it.quantidade);
        var valDesc = Math.max(0, Number(it.desconto || 0));
        var descReais = 0;
        if (it.tipo_desconto === 'porcento') {
            valDesc = Math.min(100, valDesc);
            descReais = r2(bruto * valDesc / 100);
        } else {
            descReais = r2(Math.min(bruto, valDesc));
        }
        var liquido = r2(Math.max(0, bruto - descReais));
        return { bruto: bruto, descReais: descReais, liquido: liquido };
    }

    function getCartTotals() {
        var subtotal = 0, descontosItens = 0, volumes = 0;
        state.cart.forEach(function (it) {
            var t = calcItemTotals(it);
            subtotal += t.liquido;
            descontosItens += t.descReais;
            volumes += Number(it.quantidade || 0);
        });
        var brutoItens = r2(subtotal);
        var dg = state.descontoGlobal || { tipo: 'real', valor: 0 };
        var dgVal = Math.max(0, Number(dg.valor || 0));
        var descontoGlobalReais = dg.tipo === 'porcento'
            ? r2(brutoItens * Math.min(100, dgVal) / 100)
            : r2(Math.min(brutoItens, dgVal));
        var totalFinal = r2(Math.max(0, brutoItens - descontoGlobalReais));
        return {
            brutoItens: brutoItens,
            descontosItens: r2(descontosItens),
            descontoGlobalReais: descontoGlobalReais,
            descontos: r2(descontosItens + descontoGlobalReais),
            total: totalFinal,
            itens: state.cart.length,
            volumes: r2(volumes)
        };
    }

    function formatarQtd(q) {
        var num = Number(q || 0);
        return Number.isInteger(num) ? String(num) : String(num).replace('.', ',');
    }

    function isTouchOrCompact() {
        if (window.innerWidth <= 960) return true;
        try {
            if (window.matchMedia && window.matchMedia('(pointer: coarse)').matches) return true;
        } catch (e) {}
        return false;
    }

    function focusSearchIfDesktop(selectText) {
        if (isTouchOrCompact()) return;
        var $inp = $('#pdv-busca-produto');
        if (!$inp.length) return;
        $inp.focus();
        if (selectText) $inp.select();
    }

    function clearDraft() {
        try {
            if (window.localStorage) {
                window.localStorage.removeItem(DRAFT_KEY);
            }
        } catch (e) {}
    }

    function persistDraft() {
        try {
            if (!window.localStorage) return;
            var hasCustomCliente = Number(state.cliente.id || 0) !== Number(cf.id || 0) ||
                String(state.cliente.nome || '') !== String(cf.nome || 'Consumidor Final');
            var hasObs = String(state.observacoes || '').trim() !== '';
            var hasDescGlob = state.descontoGlobal && Number(state.descontoGlobal.valor || 0) > 0;
            if (!state.cart.length && !state.editingVendaId && !hasCustomCliente && !hasObs && !hasDescGlob) {
                window.localStorage.removeItem(DRAFT_KEY);
                return;
            }
            window.localStorage.setItem(DRAFT_KEY, JSON.stringify({
                v: 2,
                savedAt: Date.now(),
                editingVendaId: Number(state.editingVendaId || 0),
                editingVendaStatus: state.editingVendaStatus || 'Aberto',
                editingStockReserved: state.editingStockReserved || {},
                observacoes: String(state.observacoes || ''),
                descontoGlobal: state.descontoGlobal || { tipo: 'real', valor: 0 },
                vendedores_id: $('#pdvVendedorSelect').length ? String($('#pdvVendedorSelect').val() || '0') : '',
                selectedIndex: Number(state.selectedIndex),
                cliente: state.cliente,
                cart: state.cart
            }));
        } catch (e) {}
    }

    function commitActiveCartInput() {
        var active = document.activeElement;
        if (!active) return;
        var $el = $(active);
        if (!$el.length || !$el.closest('#pdvCartList').length) return;
        var idx = parseInt($el.attr('data-idx'), 10);
        var it = state.cart[idx];
        if (!it) return;
        if ($el.hasClass('js-pdv-qty-inp')) {
            var q = parseFloat(String($el.val() || '').replace(',', '.'));
            if (!isNaN(q) && q > 0) {
                var estMax = estoqueEfetivoItem(it.id, it.variacao_id, it.estoque);
                if (!CFG.controlEstoque || it.sempre_em_estoque || (qtdReservadaNoCarrinho(it.id, it.variacao_id, idx) + q <= estMax)) {
                    it.quantidade = r2(q);
                }
            }
        } else if ($el.hasClass('js-pdv-price-inp')) {
            var p = parseMoney($el.val());
            if (!isNaN(p) && p >= 0) {
                it.preco = r2(p);
            }
        }
    }

    function restoreDraft() {
        try {
            if (!window.localStorage) return null;
            var raw = window.localStorage.getItem(DRAFT_KEY);
            if (!raw) return null;
            var data = JSON.parse(raw);
            if (!data || typeof data !== 'object') {
                clearDraft();
                return null;
            }

            var itens = Array.isArray(data.cart) ? data.cart.reduce(function (acc, it) {
                if (!it || typeof it !== 'object') return acc;
                var id = parseInt(it.id, 10) || 0;
                var qtd = r2(Number(it.quantidade || 0));
                var preco = r2(Number(it.preco || 0));
                if (id <= 0 || isNaN(qtd) || qtd <= 0 || isNaN(preco) || preco < 0) return acc;
                acc.push({
                    id: id,
                    variacao_id: parseInt(it.variacao_id, 10) || 0,
                    variacao_nome: String(it.variacao_nome || ''),
                    descricao: String(it.descricao || ('Produto #' + id)),
                    preco: preco,
                    estoque: Number(it.estoque || 0),
                    sempre_em_estoque: !!it.sempre_em_estoque,
                    codbar: String(it.codbar || ''),
                    quantidade: qtd,
                    desconto: Math.max(0, r2(Number(it.desconto || 0))),
                    tipo_desconto: it.tipo_desconto === 'porcento' ? 'porcento' : 'real'
                });
                return acc;
            }, []) : [];

            var editingId = parseInt(data.editingVendaId, 10) || 0;
            var cli = (data.cliente && typeof data.cliente === 'object') ? {
                id: parseInt(data.cliente.id, 10) || (cf.id || 0),
                nome: String(data.cliente.nome || cf.nome || 'Consumidor Final'),
                sub: String(data.cliente.sub || '')
            } : null;

            var hasCustomCli = cli && (Number(cli.id) !== Number(cf.id || 0) || cli.nome !== (cf.nome || 'Consumidor Final'));
            var obsRestored = String(data.observacoes || '');
            var dgRestored = (data.descontoGlobal && typeof data.descontoGlobal === 'object') ? {
                tipo: data.descontoGlobal.tipo === 'porcento' ? 'porcento' : 'real',
                valor: Math.max(0, r2(Number(data.descontoGlobal.valor || 0)))
            } : { tipo: 'real', valor: 0 };
            if (!itens.length && editingId <= 0 && !hasCustomCli && obsRestored.trim() === '' && dgRestored.valor <= 0) {
                clearDraft();
                return null;
            }

            state.cart = itens;
            state.editingVendaId = editingId;
            state.editingVendaStatus = String(data.editingVendaStatus || 'Aberto');
            state.editingStockReserved = (data.editingStockReserved && typeof data.editingStockReserved === 'object') ? data.editingStockReserved : {};
            state.observacoes = obsRestored;
            state.descontoGlobal = dgRestored;
            state.selectedIndex = (typeof data.selectedIndex === 'number' && data.selectedIndex >= 0 && data.selectedIndex < itens.length)
                ? data.selectedIndex
                : (itens.length ? 0 : -1);
            if (cli) {
                state.cliente = cli;
            }
            if ($('#pdvVendedorSelect').length && typeof data.vendedores_id === 'string' && data.vendedores_id !== '') {
                $('#pdvVendedorSelect').val(data.vendedores_id);
            }

            return {
                restored: true,
                editingVendaId: editingId,
                itensCount: itens.length
            };
        } catch (e) {
            clearDraft();
            return null;
        }
    }

    function estoqueEfetivoItem(prodId, variacaoId, estoqueBase) {
        var key = String(Number(prodId || 0)) + ':' + String(Number(variacaoId || 0));
        var reservado = (state.editingStockReserved && Number(state.editingStockReserved[key])) || 0;
        return Number(estoqueBase || 0) + reservado;
    }

    function syncMobileVendLabel() {
        var $sel = $('#pdvVendedorSelect');
        var $lbl = $('#pdvMobileVendNome');
        if (!$sel.length || !$lbl.length) return;
        var val = String($sel.val() || '0');
        if (val === '0') {
            $lbl.text('Sem vendedor');
            return;
        }
        var optTxt = String($sel.find('option:selected').text() || '').trim();
        var shortTxt = optTxt.split('—')[0].trim();
        $lbl.text(shortTxt || 'Vendedor');
    }

    function syncObsUi() {
        var obsTxt = String(state.observacoes || '').trim();
        $('#pdvObsRapida').val(String(state.observacoes || ''));
        $('#pdvObsBadge').toggleClass('is-hidden', obsTxt === '');
    }

    function readLocalRecentClients() {
        try {
            if (!window.localStorage) return [];
            var raw = window.localStorage.getItem(RECENT_CLI_KEY);
            var arr = raw ? JSON.parse(raw) : [];
            return Array.isArray(arr) ? arr : [];
        } catch (e) {
            return [];
        }
    }

    function saveRecentClientLocal(c) {
        if (!c || !Number(c.id || 0) || Number(c.id) === Number(cf.id || 0)) return;
        try {
            var cur = readLocalRecentClients().filter(function (x) {
                return x && Number(x.id) !== Number(c.id);
            });
            cur.unshift({
                id: Number(c.id),
                nome: String(c.nome || ''),
                celular: String(c.celular || ''),
                documento: String(c.documento || '')
            });
            if (cur.length > 6) cur = cur.slice(0, 6);
            if (window.localStorage) {
                window.localStorage.setItem(RECENT_CLI_KEY, JSON.stringify(cur));
            }
            mergeAndRenderRecentClients(cur);
        } catch (e) {}
    }

    function mergeAndRenderRecentClients(extraList) {
        var seen = {};
        var merged = [];
        var cfId = Number(cf.id || 0);
        if (cfId > 0) {
            seen[cfId] = true;
            merged.push({ id: cfId, nome: cf.nome || 'Consumidor Final', isDefault: true });
        }
        var pushOne = function (c) {
            if (!c || !Number(c.id || 0)) return;
            var id = Number(c.id);
            if (seen[id] || merged.length >= 7) return;
            seen[id] = true;
            merged.push({
                id: id,
                nome: String(c.nome || ''),
                celular: String(c.celular || ''),
                documento: String(c.documento || '')
            });
        };
        readLocalRecentClients().forEach(pushOne);
        (extraList || []).forEach(pushOne);
        state.recentClients = merged;
        var $strip = $('#pdvCliRecentsStrip').empty();
        if (merged.length <= 1) {
            $strip.addClass('is-hidden');
            return;
        }
        merged.forEach(function (c, idx) {
            var isAct = Number(c.id) === Number(state.cliente.id);
            var label = c.isDefault ? 'Consumidor' : String(c.nome || '').split(' ').slice(0, 2).join(' ');
            $strip.append(
                '<button type="button" class="pdv-cli-recent-pill' + (isAct ? ' is-active' : '') + '" data-ridx="' + idx + '" title="' + esc(c.nome) + '">' +
                    (c.isDefault ? '<i class="bx bx-user"></i>' : '<i class="bx bx-time-five"></i>') +
                    '<span>' + esc(label) + '</span>' +
                '</button>'
            );
        });
        $strip.removeClass('is-hidden');
    }

    function carregarUltimosClientes() {
        mergeAndRenderRecentClients([]);
        if (!CFG.urlUltimosClientes) return;
        $.getJSON(CFG.urlUltimosClientes).done(function (res) {
            if (res && res.result && Array.isArray(res.clientes)) {
                mergeAndRenderRecentClients(res.clientes);
            }
        });
    }

    function renderCliente() {
        var isDefaultCli = Number(state.cliente.id || 0) === Number(cf.id || 0);
        var nomeCli = state.cliente.nome || 'Consumidor Final';
        $('#pdvClienteNome').text(nomeCli);
        $('#pdvMobileCliNome').text(nomeCli);
        $('#pdvClienteInfo').text(state.cliente.sub || (isDefaultCli ? 'Cliente padrão do caixa' : 'Cliente selecionado'));
        $('#pdvBtnResetCliente').toggleClass('is-hidden', isDefaultCli);
        if (state.recentClients.length > 0) {
            $('#pdvCliRecentsStrip .pdv-cli-recent-pill').each(function () {
                var ridx = parseInt($(this).attr('data-ridx'), 10);
                var rc = state.recentClients[ridx];
                $(this).toggleClass('is-active', !!(rc && Number(rc.id) === Number(state.cliente.id)));
            });
        }
        if (window.MaposFaturarModal && typeof window.MaposFaturarModal.setCliente === 'function') {
            window.MaposFaturarModal.setCliente(state.cliente.id, state.cliente.nome);
        }
        syncMobileVendLabel();
        persistDraft();
    }

    function garantirItemVisivelNoCarrinho(idx, forceBottom) {
        var listEl = document.getElementById('pdvCartList');
        if (!listEl || !state.cart.length) return;

        var ajustarScroll = function () {
            var el = document.getElementById('pdvCartList');
            if (!el || !el.children.length) return;
            if (forceBottom || idx >= el.children.length - 1) {
                el.scrollTop = el.scrollHeight;
                return;
            }
            if (idx >= 0 && el.children[idx]) {
                var itemEl = el.children[idx];
                var listRect = el.getBoundingClientRect();
                var itemRect = itemEl.getBoundingClientRect();
                if (itemRect.top < listRect.top) {
                    el.scrollTop = Math.max(0, el.scrollTop - (listRect.top - itemRect.top) - 6);
                } else if (itemRect.bottom > listRect.bottom) {
                    el.scrollTop += (itemRect.bottom - listRect.bottom) + 6;
                }
            }
        };

        ajustarScroll();
        if (typeof window.requestAnimationFrame === 'function') {
            window.requestAnimationFrame(ajustarScroll);
        }
    }

    function syncActionPermissions() {
        var isEditing = Number(state.editingVendaId || 0) > 0;
        var podeSalvar = isEditing ? !!CFG.podeEditar : !!CFG.podeVender;
        var podeFat = podeSalvar && !!CFG.podeFaturar;
        var msgFat = !CFG.podeFaturar
            ? 'Sem permissão para faturar vendas'
            : (isEditing ? 'Sem permissão para editar vendas' : 'Sem permissão para registrar vendas');
        var msgSave = isEditing ? 'Sem permissão para editar vendas' : 'Sem permissão para salvar vendas';

        $('#pdvBtnFaturar, #pdvMobileBtnFaturar').each(function () {
            $(this)
                .toggleClass('is-disabled-action', !podeFat)
                .prop('disabled', !podeFat)
                .attr('aria-disabled', podeFat ? 'false' : 'true')
                .attr('title', podeFat ? 'Faturar e receber venda' : msgFat);
        });

        $('#pdvBtnSalvarAberta, #pdvTrayBtnSalvar').each(function () {
            $(this)
                .toggleClass('is-disabled-action', !podeSalvar)
                .prop('disabled', !podeSalvar)
                .attr('aria-disabled', podeSalvar ? 'false' : 'true')
                .attr('title', podeSalvar ? 'Salvar venda em aberto' : msgSave);
        });
    }

    function renderCart(opts) {
        opts = opts || {};
        var hasItems = state.cart.length > 0;
        var isEditing = Number(state.editingVendaId || 0) > 0;
        $('#pdvEmptyState').toggleClass('is-hidden', hasItems);
        $('#pdvCartWrap').toggleClass('is-hidden', !hasItems);

        if (isEditing) {
            $('#pdvCaixaBadge').removeClass('is-free is-busy').addClass('is-editing');
            $('#pdvCaixaBadgeText').text('Editando #' + state.editingVendaId);
        } else if (hasItems) {
            $('#pdvCaixaBadge').removeClass('is-free is-editing').addClass('is-busy');
            $('#pdvCaixaBadgeText').text('Em venda');
        } else {
            $('#pdvCaixaBadge').removeClass('is-busy is-editing').addClass('is-free');
            $('#pdvCaixaBadgeText').text('Livre');
            state.selectedIndex = -1;
        }

        if (state.selectedIndex >= state.cart.length) {
            state.selectedIndex = state.cart.length - 1;
        }

        var listEl = document.getElementById('pdvCartList');
        var prevScrollTop = listEl ? listEl.scrollTop : 0;

        var $list = $('#pdvCartList').empty();
        state.cart.forEach(function (it, idx) {
            var t = calcItemTotals(it);
            var isSel = idx === state.selectedIndex;
            var descTxt = '';
            if (t.descReais > 0) {
                descTxt = it.tipo_desconto === 'porcento'
                    ? (String(it.desconto).replace('.', ',') + '% (-' + brl(t.descReais) + ')')
                    : ('-' + brl(t.descReais));
            }
            var cardHtml =
                '<div class="pdv-cart-item' + (isSel ? ' is-selected' : '') + '" data-idx="' + idx + '">' +
                    '<div class="pdv-item-head">' +
                        '<div class="pdv-item-title-col">' +
                            '<span class="pdv-item-num">' + (idx + 1) + '</span>' +
                            '<div class="pdv-item-info">' +
                                '<div class="pdv-item-name" title="' + esc(it.descricao) + '">' + esc(it.descricao) + '</div>' +
                                ((it.codbar || descTxt)
                                    ? '<div class="pdv-item-meta-row">' +
                                        (it.codbar ? '<span class="pdv-item-cod">Cód: ' + esc(it.codbar) + '</span>' : '') +
                                        (descTxt ? '<span class="pdv-item-desc-pill"><i class="bx bxs-discount"></i> ' + esc(descTxt) + '</span>' : '') +
                                      '</div>'
                                    : '') +
                            '</div>' +
                        '</div>' +
                        '<div class="pdv-item-sub-col">' +
                            (t.descReais > 0 ? '<span class="pdv-item-bruto-old">' + brl(t.bruto) + '</span>' : '') +
                            '<div class="pdv-item-subtotal">' + brl(t.liquido) + '</div>' +
                        '</div>' +
                    '</div>' +
                    '<div class="pdv-item-foot">' +
                        '<div class="pdv-item-controls">' +
                            '<div class="pdv-qty-ctrl">' +
                                '<button type="button" class="js-pdv-qty-dec" data-idx="' + idx + '" title="Diminuir">−</button>' +
                                '<input type="text" class="pdv-qty-input js-pdv-qty-inp" data-idx="' + idx + '" value="' + esc(formatarQtd(it.quantidade)) + '" aria-label="Quantidade">' +
                                '<button type="button" class="js-pdv-qty-inc" data-idx="' + idx + '" title="Aumentar">+</button>' +
                            '</div>' +
                            '<label class="pdv-unit-field"><span>Unit. R$</span>' +
                                '<input type="text" inputmode="numeric" class="pdv-unit-price-input js-pdv-price-inp" data-idx="' + idx + '" value="' + esc(fmtNum(it.preco)) + '" aria-label="Preço unitário">' +
                            '</label>' +
                        '</div>' +
                        '<div class="pdv-item-actions">' +
                            (CFG.podeDesconto
                                ? '<button type="button" class="pdv-item-icon-btn is-desc js-pdv-desc-btn" data-idx="' + idx + '" title="Desconto no item"><i class="bx bxs-discount"></i></button>'
                                : '<button type="button" class="pdv-item-icon-btn is-desc is-disabled-action" disabled aria-disabled="true" title="Sem permissão para aplicar descontos"><i class="bx bxs-discount"></i></button>') +
                            '<button type="button" class="pdv-item-icon-btn is-del js-pdv-del-btn" data-idx="' + idx + '" title="Remover item"><i class="bx bx-trash-alt"></i></button>' +
                        '</div>' +
                    '</div>' +
                '</div>';
            $list.append(cardHtml);
        });

        if (listEl && hasItems) {
            listEl.scrollTop = prevScrollTop;
            if (opts.scrollToBottom || opts.scrollToSelected) {
                garantirItemVisivelNoCarrinho(state.selectedIndex, !!opts.scrollToBottom);
            }
        }

        var totals = getCartTotals();
        var descParts = [];
        if (totals.descontosItens > 0) descParts.push('Itens: -' + brl(totals.descontosItens));
        if (totals.descontoGlobalReais > 0) {
            var dg = state.descontoGlobal;
            var dgTxt = dg.tipo === 'porcento' ? (String(dg.valor).replace('.', ',') + '%') : brl(totals.descontoGlobalReais);
            descParts.push('Global: -' + dgTxt);
        }
        var descResumoTxt = descParts.join(' • ');
        $('#pdvTotalItens, #pdvDockItens').text(totals.itens);
        $('#pdvCartCountBadge').text(totals.itens === 1 ? '1 item' : (totals.itens + ' itens'));
        $('#pdvTotalVolumes, #pdvDockVolumes').text(formatarQtd(totals.volumes));
        $('#pdvTotalDescontosTxt').text(descResumoTxt).toggleClass('is-hidden', !descResumoTxt);
        $('#pdvDockDesc').text(totals.descontos > 0 ? ('• Desc.: -' + brl(totals.descontos)) : '');
        $('#pdvTotalGeral, #pdvDockTotal').text(brl(totals.total));

        var hasDescGlob = state.descontoGlobal && Number(state.descontoGlobal.valor || 0) > 0;
        $('#pdvBtnDescGlobal').toggleClass('is-active', hasDescGlob);
        $('#pdvGlobalDescLbl').text(
            hasDescGlob
                ? (state.descontoGlobal.tipo === 'porcento' ? ('-' + String(state.descontoGlobal.valor).replace('.', ',') + '%') : ('-' + brl(totals.descontoGlobalReais)))
                : 'Desconto'
        );

        syncActionPermissions();
        persistDraft();
    }

    function setTopMenuOpen(open) {
        var shouldOpen = !!open;
        if (shouldOpen && typeof window.MaposFecharMenusTopo === 'function') {
            window.MaposFecharMenusTopo();
        }
        $('#pdvTopPopover').toggleClass('open', shouldOpen).attr('aria-hidden', shouldOpen ? 'false' : 'true');
        $('#pdvBtnTopMenu').attr('aria-expanded', shouldOpen ? 'true' : 'false');
    }

    function setCtxDrawerOpen(open, focusTarget) {
        var shouldOpen = !!open && window.innerWidth <= 960;
        $('#pdvCtxDrawer').toggleClass('is-drawer-open', shouldOpen);
        $('#pdvCtxBackdrop').toggleClass('is-open', shouldOpen).attr('aria-hidden', shouldOpen ? 'false' : 'true');
        $('#pdvMobileCliChip, #pdvMobileVendChip').attr('aria-expanded', shouldOpen ? 'true' : 'false');
        if (shouldOpen) {
            if (typeof window.MaposFecharMenusTopo === 'function') {
                window.MaposFecharMenusTopo();
            }
            if (typeof window.MaposFecharSidebarMobile === 'function') {
                window.MaposFecharSidebarMobile();
            }
            setTopMenuOpen(false);
            setMobileFabOpen(false);
            if (focusTarget === 'cliente') {
                setTimeout(function () { openCliPickerPdv(); }, 60);
            } else if (focusTarget === 'vendedor' && $('#pdvVendedorSelect').length) {
                setTimeout(function () { $('#pdvVendedorSelect').focus(); }, 60);
            }
        } else {
            closeCliPicker();
        }
    }

    function setMobileFabOpen(open) {
        var $dock = $('#pdvMobileDock');
        if (!$dock.length) return;
        var shouldOpen = !!open;
        if (shouldOpen && typeof window.MaposFecharMenusTopo === 'function') {
            window.MaposFecharMenusTopo();
        }
        $dock.toggleClass('is-fab-open', shouldOpen);
        $('#pdvFabToggle').attr('aria-expanded', shouldOpen ? 'true' : 'false');
        $('#pdvFabTray').attr('aria-hidden', shouldOpen ? 'false' : 'true');
        $('#pdvFabToggle i')
            .toggleClass('bx-grid-alt', !shouldOpen)
            .toggleClass('bx-x', shouldOpen);
        if (shouldOpen) {
            setTopMenuOpen(false);
        }
    }

    function fecharPopoversPdv() {
        closeProdDropdown();
        closeCliPicker();
        fecharMenuDotsRecentes();
        setTopMenuOpen(false);
        setCtxDrawerOpen(false);
        setMobileFabOpen(false);
    }
    window.MaposFecharPopoversPdv = fecharPopoversPdv;

    function qtdReservadaNoCarrinho(prodId, variacaoId, ignorarIdx) {
        var total = 0;
        state.cart.forEach(function (it, idx) {
            if (idx !== ignorarIdx && Number(it.id) === Number(prodId) && Number(it.variacao_id || 0) === Number(variacaoId || 0)) {
                total += Number(it.quantidade || 0);
            }
        });
        return total;
    }

    function addProductToCart(prod, qtdAdd) {
        var qtd = Number(qtdAdd || 1);
        if (isNaN(qtd) || qtd <= 0) qtd = 1;

        var existenteIdx = -1;
        for (var i = 0; i < state.cart.length; i++) {
            var it = state.cart[i];
            if (Number(it.id) === Number(prod.id) && Number(it.variacao_id || 0) === Number(prod.variacao_id || 0) && Number(it.desconto || 0) === 0 && r2(it.preco) === r2(prod.preco)) {
                existenteIdx = i;
                break;
            }
        }

        if (CFG.controlEstoque && !prod.sempre_em_estoque) {
            var usado = qtdReservadaNoCarrinho(prod.id, prod.variacao_id, -1);
            var estoqueDisp = estoqueEfetivoItem(prod.id, prod.variacao_id, prod.estoque);
            if (usado + qtd > estoqueDisp) {
                if (window.showMaposToast) {
                    window.showMaposToast('Estoque insuficiente para "' + prod.descricao + '" (disp.: ' + estoqueDisp + ').', 'warning', 2600);
                }
                return false;
            }
        }

        if (existenteIdx >= 0) {
            state.cart[existenteIdx].quantidade = r2(Number(state.cart[existenteIdx].quantidade) + qtd);
            state.selectedIndex = existenteIdx;
        } else {
            state.cart.push({
                id: Number(prod.id),
                variacao_id: Number(prod.variacao_id || 0),
                variacao_nome: prod.variacao_nome || '',
                descricao: prod.descricao || '',
                preco: r2(prod.preco || 0),
                estoque: Number(prod.estoque || 0),
                sempre_em_estoque: !!prod.sempre_em_estoque,
                codbar: prod.codbar || '',
                quantidade: r2(qtd),
                desconto: 0,
                tipo_desconto: 'real'
            });
            state.selectedIndex = state.cart.length - 1;
        }

        renderCart({ scrollToSelected: true, scrollToBottom: existenteIdx < 0 });
        return true;
    }

    function parseBuscaMultiplicador(raw) {
        var txt = String(raw || '').trim();
        var m = txt.match(/^(\d+(?:[.,]\d+)?)\*(.+)$/);
        if (m) {
            var q = parseFloat(m[1].replace(',', '.'));
            return {
                qtd: (!isNaN(q) && q > 0) ? q : 1,
                termo: $.trim(m[2]),
                hasMultiplier: true
            };
        }
        var qCampo = parseFloat(String($('#pdv-qtd-rapida').val() || '1').replace(',', '.'));
        return {
            qtd: (!isNaN(qCampo) && qCampo > 0) ? qCampo : 1,
            termo: txt,
            hasMultiplier: false
        };
    }

    function clearStagedProduct() {
        state.stagedProduct = null;
        $('#pdvSearchWrap').removeClass('is-staged');
        $('#pdvStagedBar').addClass('is-hidden');
        $('#pdvStagedName').text('');
        $('#pdvBtnAddIcon').removeClass('bx-check').addClass('bx-plus');
    }

    function stageProductForQty(prod, qtdInicial) {
        if (!prod) return;
        state.stagedProduct = prod;
        closeProdDropdown();
        $('#pdvSearchWrap').addClass('is-staged');
        $('#pdvStagedName').text(prod.descricao || '');
        $('#pdvStagedBar').removeClass('is-hidden');
        $('#pdvBtnAddIcon').removeClass('bx-plus').addClass('bx-check');
        $('#pdv-busca-produto').val(prod.descricao || '');
        var qNum = Number(qtdInicial || 1);
        var qVal = (!isNaN(qNum) && qNum > 0) ? formatarQtd(qNum) : '1';
        var $qtd = $('#pdv-qtd-rapida').val(qVal);
        setTimeout(function () {
            $qtd.focus().select();
        }, 0);
    }

    function confirmStagedProduct() {
        var prod = state.stagedProduct;
        if (!prod) return false;
        var q = parseFloat(String($('#pdv-qtd-rapida').val() || '1').replace(',', '.'));
        if (isNaN(q) || q <= 0) {
            if (window.showMaposToast) {
                window.showMaposToast('Informe uma quantidade válida maior que zero.', 'warning', 2000);
            }
            $('#pdv-qtd-rapida').focus().select();
            return false;
        }
        if (addProductToCart(prod, q)) {
            clearStagedProduct();
            $('#pdv-busca-produto').val('');
            $('#pdv-qtd-rapida').val('1');
            closeProdDropdown();
            focusSearchIfDesktop();
            return true;
        }
        $('#pdv-qtd-rapida').focus().select();
        return false;
    }

    function closeProdDropdown() {
        $('#pdv-prod-dropdown').removeClass('open').empty();
        state.prodActiveIdx = -1;
    }

    function renderProdDropdown(list) {
        state.prodResults = Array.isArray(list) ? list : [];
        state.prodActiveIdx = -1;
        var $dd = $('#pdv-prod-dropdown');
        if (!state.prodResults.length) {
            $dd.html('<div class="fat-cli-empty">Nenhum produto encontrado.</div>').addClass('open');
            return;
        }
        var html = '';
        state.prodResults.forEach(function (p, idx) {
            var estTxt = p.sempre_em_estoque ? 'Sempre em estoque' : ('Estoque: ' + p.estoque);
            var codTxt = p.codbar ? ('Cód: ' + p.codbar + ' • ') : '';
            html += '<div class="pdv-prod-opt" data-idx="' + idx + '" role="option">' +
                '<div class="pdv-prod-opt-info">' +
                    '<div class="pdv-prod-opt-title">' + esc(p.descricao) + '</div>' +
                    '<div class="pdv-prod-opt-meta">' + esc(codTxt + estTxt) + '</div>' +
                '</div>' +
                '<div class="pdv-prod-opt-right">' +
                    '<div class="pdv-prod-opt-price">' + brl(p.preco) + '</div>' +
                    '<button type="button" class="pdv-opt-quick-add js-pdv-opt-quick-add" data-idx="' + idx + '" title="Adicionar direto" aria-label="Adicionar ' + esc(p.descricao) + '"><i class="bx bx-plus"></i></button>' +
                '</div>' +
                '</div>';
        });
        $dd.html(html).addClass('open');
    }

    function buscarProdutos(termo, autoSelectFirst) {
        var parsed = parseBuscaMultiplicador(termo);
        if (state.prodXhr && state.prodXhr.readyState !== 4) {
            state.prodXhr.abort();
        }
        var mySeq = ++state.prodSeq;
        state.prodXhr = $.ajax({
            url: CFG.urlBuscarProdutos,
            type: 'GET',
            dataType: 'json',
            cache: false,
            timeout: 15000,
            data: { q: parsed.termo, _: Date.now() }
        }).done(function (res) {
            state.prodXhr = null;
            if (mySeq !== state.prodSeq) return;
            if (!res || !res.result) return;
            var list = res.itens || [];
            if ((res.exact_barcode || autoSelectFirst) && list.length > 0) {
                stageProductForQty(list[0], parsed.hasMultiplier ? parsed.qtd : 1);
                return;
            }
            renderProdDropdown(list);
        }).fail(function (xhr, status) {
            if (state.prodXhr === xhr) state.prodXhr = null;
            if (status === 'abort' || (xhr && xhr.status === 401)) return;
            if (mySeq !== state.prodSeq) return;
            if (window.showMaposToast) {
                window.showMaposToast('Falha ao buscar produtos. Tente novamente.', 'error', 2400);
            }
        });
    }

    function closeCliPicker() {
        $('#pdvCliPickerWrap').removeClass('open');
        $('#pdvCliDropdown').empty();
    }

    function selectClientePdv(c) {
        if (!c) return;
        state.cliente = {
            id: Number(c.id || 0),
            nome: c.nome || 'Consumidor Final',
            sub: c.celular ? ('Cel: ' + c.celular) : (c.documento ? ('Doc: ' + c.documento) : (Number(c.id) === Number(cf.id) ? 'Cliente padrão do caixa' : 'Cliente selecionado'))
        };
        saveRecentClientLocal(c);
        renderCliente();
        closeCliPicker();
        if (window.innerWidth <= 960) {
            setCtxDrawerOpen(false);
        }
        focusSearchIfDesktop();
    }

    function renderCliDropdownPdv(list) {
        state.cliResults = Array.isArray(list) ? list : [];
        var $dd = $('#pdvCliDropdown').empty();
        if (!state.cliResults.length) {
            $dd.html('<div class="fat-cli-empty">Nenhum cliente encontrado.</div>');
            return;
        }
        state.cliResults.forEach(function (c, idx) {
            var isSel = Number(c.id) === Number(state.cliente.id);
            var subs = [];
            if (c.celular) subs.push('Cel: ' + c.celular);
            else if (c.telefone) subs.push('Tel: ' + c.telefone);
            if (c.documento) subs.push('Doc: ' + c.documento);
            var $item = $('<div class="fat-cli-item' + (isSel ? ' is-selected' : '') + '" data-idx="' + idx + '">' +
                '<div class="fat-cli-item-main"><span>' + esc(c.nome) + '</span>' +
                (c.is_consumidor_final ? '<span class="fat-cli-badge">Padrão</span>' : (isSel ? '<span class="fat-cli-badge">Selecionado</span>' : '')) +
                '</div>' +
                (subs.length ? '<div class="fat-cli-item-sub">' + esc(subs.join(' • ')) + '</div>' : '') +
                '</div>');
            $dd.append($item);
        });
    }

    function openCliPickerPdv() {
        var $wrap = $('#pdvCliPickerWrap');
        $wrap.addClass('open');
        $('#pdvCliSearchInput').val('').trigger('focus');
        if (Array.isArray(state.cliCacheDefault)) {
            renderCliDropdownPdv(state.cliCacheDefault);
            return;
        }
        $('#pdvCliDropdown').html('<div class="fat-cli-empty">Carregando clientes...</div>');
        $.getJSON(CFG.urlBuscarClientes, { q: '', limit: 25 }).done(function (res) {
            var list = (res && res.result && Array.isArray(res.clientes)) ? res.clientes : [];
            state.cliCacheDefault = list;
            renderCliDropdownPdv(list);
        });
    }

    function resetToCaixaLivre() {
        state.cart = [];
        state.selectedIndex = -1;
        state.editingVendaId = 0;
        state.editingVendaStatus = 'Aberto';
        state.editingStockReserved = {};
        state.observacoes = '';
        state.descontoGlobal = { tipo: 'real', valor: 0 };
        state.cliente = {
            id: cf.id || 0,
            nome: cf.nome || 'Consumidor Final',
            sub: 'Cliente padrão do caixa'
        };
        syncObsUi();
        clearStagedProduct();
        closeProdDropdown();
        closeCliPicker();
        renderCliente();
        renderCart();
        clearDraft();
        var $vendSel = $('#pdvVendedorSelect');
        if ($vendSel.length) {
            $vendSel.val(String($vendSel.attr('data-default-vendedor') || '0'));
        }
        if ($('#pdvComPersChk').length) {
            $('#pdvComPersChk').prop('checked', false);
            $('#pdvComTipo').val('porcentagem').prop('disabled', true);
            $('#pdvComBase').val('lucro').prop('disabled', true);
            $('#pdvComValor').val('').prop('disabled', true);
            $('#pdvComObsManual').val('');
            $('#pdvComissaoAjPanel').hide();
        }
        syncMobileVendLabel();
        $('#pdv-busca-produto').val('');
        $('#pdv-qtd-rapida').val('1');
        focusSearchIfDesktop();
    }

    function acaoNovaVenda() {
        if ($('#modal-pdv-sucesso').hasClass('in')) {
            $('#modal-pdv-sucesso').modal('hide');
            resetToCaixaLivre();
            return;
        }
        if (state.editingVendaId > 0) {
            Swal.fire({
                type: 'question',
                title: 'Sair da edição da Venda #' + state.editingVendaId + '?',
                text: 'As alterações não salvas no caixa serão descartadas e a venda original permanecerá como estava.',
                showCancelButton: true,
                confirmButtonText: 'Sim, limpar caixa',
                cancelButtonText: 'Continuar edição'
            }).then(function (r) {
                if (r && (r.value || r.isConfirmed)) {
                    resetToCaixaLivre();
                }
            });
            return;
        }
        if (!state.cart.length) {
            resetToCaixaLivre();
            if (window.showMaposToast) window.showMaposToast('Caixa livre para nova venda.', 'success', 1600);
            return;
        }
        Swal.fire({
            type: 'question',
            title: 'Iniciar Nova Venda?',
            text: 'Os itens atuais do carrinho serão limpos e o caixa voltará para CAIXA LIVRE.',
            showCancelButton: true,
            confirmButtonText: 'Sim, limpar caixa',
            cancelButtonText: 'Continuar venda'
        }).then(function (r) {
            if (r && (r.value || r.isConfirmed)) {
                resetToCaixaLivre();
            }
        });
    }

    function acaoFaturar() {
        var podeFaturarAgora = (state.editingVendaId > 0 ? CFG.podeEditar : CFG.podeVender);
        if (!podeFaturarAgora || !CFG.podeFaturar) {
            var msgBloq = !CFG.podeFaturar
                ? 'Você não tem permissão para faturar vendas no PDV.'
                : 'Você não tem permissão para concluir esta venda.';
            if (window.showMaposAcessoRestrito) {
                window.showMaposAcessoRestrito(msgBloq);
            } else if (window.Swal) {
                Swal.fire({ type: 'warning', title: 'Acesso restrito', text: msgBloq });
            }
            return;
        }
        fecharPopoversPdv();
        if (!state.cart.length) {
            if (window.showMaposToast) window.showMaposToast('Adicione produtos antes de faturar.', 'warning', 2200);
            focusSearchIfDesktop();
            return;
        }
        var totals = getCartTotals();
        if (window.MaposFaturarModal && typeof window.MaposFaturarModal.openPdv === 'function') {
            window.MaposFaturarModal.openPdv({
                total: totals.brutoItens,
                desconto: state.descontoGlobal ? Number(state.descontoGlobal.valor || 0) : 0,
                tipoDesconto: state.descontoGlobal ? state.descontoGlobal.tipo : 'real',
                itens: totals.itens,
                clienteId: state.cliente.id,
                clienteNome: state.cliente.nome,
                descricao: state.editingVendaId > 0 ? ('Venda Nº ' + state.editingVendaId) : 'Venda PDV',
                formaPadrao: 'Dinheiro',
                onSubmit: function (formArray, doneUnlock) {
                    var postObj = {};
                    formArray.forEach(function (pair) {
                        if (pair.name.slice(-2) === '[]') {
                            if (!Array.isArray(postObj[pair.name])) postObj[pair.name] = [];
                            postObj[pair.name].push(pair.value);
                        } else {
                            postObj[pair.name] = pair.value;
                        }
                    });
                    postObj.venda_id = state.editingVendaId || 0;
                    postObj.observacoes = state.observacoes || '';
                    postObj.itens_json = JSON.stringify(state.cart);
                    postObj.clientes_id = $('#fat-clientes-id').val() || state.cliente.id;
                    postObj.cliente = $('#fat-cliente').val() || state.cliente.nome;
                    postObj.vendedores_id = $('#pdvVendedorSelect').length ? ($('#pdvVendedorSelect').val() || '0') : '';
                    if ($('#pdvComPersChk').length) {
                        postObj.comissao_personalizada = $('#pdvComPersChk').is(':checked') ? '1' : '0';
                        postObj.comissao_tipo = $('#pdvComTipo').val() || 'porcentagem';
                        postObj.comissao_base = $('#pdvComBase').val() || 'lucro';
                        postObj.comissao_valor = $('#pdvComValor').val() || '';
                        postObj.comissao_obs_manual = $('#pdvComObsManual').val() || '';
                    }

                    $.ajax({
                        type: 'POST',
                        url: CFG.urlFinalizar,
                        data: postObj,
                        dataType: 'json'
                    }).done(function (res) {
                        if (res && res.csrf_token && typeof window.setCsrfTokenInAllForms === 'function') {
                            window.setCsrfTokenInAllForms(res.csrf_token);
                        }
                        if (res && res.result) {
                            fecharModalEAbrir($('#modal-faturar'), function () {
                                resetToCaixaLivre();
                                abrirModalSucesso(res);
                            });
                            return;
                        }
                        if (res && res.refresh && typeof res.cliente_saldo !== 'undefined' && window.MaposFaturarModal && typeof window.MaposFaturarModal.refreshSaldo === 'function') {
                            window.MaposFaturarModal.refreshSaldo(res.cliente_saldo);
                        }
                        doneUnlock();
                        Swal.fire({ type: 'warning', title: 'Atenção', text: (res && res.messages) || 'Erro ao finalizar venda.' });
                    }).fail(function (xhr) {
                        doneUnlock();
                        var resJson = xhr.responseJSON || {};
                        if (resJson && resJson.require_open_caixa) {
                            fecharModalEAbrir($('#modal-faturar'), function () {
                                if (typeof window.pdvAbrirModalCaixa === 'function') window.pdvAbrirModalCaixa();
                            });
                            Swal.fire({ type: 'warning', title: 'Caixa fechado', text: resJson.messages || 'Abra um turno de caixa antes de vender.' });
                            return;
                        }
                        if (resJson && resJson.refresh && typeof resJson.cliente_saldo !== 'undefined' && window.MaposFaturarModal && typeof window.MaposFaturarModal.refreshSaldo === 'function') {
                            window.MaposFaturarModal.refreshSaldo(resJson.cliente_saldo);
                        }
                        var msg = resJson.messages || 'Erro de comunicação ao finalizar venda.';
                        Swal.fire({ type: 'error', title: 'Atenção', text: msg });
                    });
                }
            });
        }
    }

    function atualizarIndicadorConfig() {
        var autoPrint = !!state.prefs.auto_print;
        var fmt = state.prefs.print_format === 'a4' ? 'a4' : '80mm';
        $('#pdvCfgAutoDot, #pdvCfgAutoDotMob, #pdvCfgAutoDotPop').toggle(autoPrint);
        $('#pdvSucPrefLabel').text(fmt === 'a4' ? 'Padrão: Papel A4' : 'Padrão: Cupom 80mm');
        $('#pdvSucCupom').toggleClass('btn-info', fmt === '80mm').toggleClass('btn-inverse', fmt !== '80mm');
        $('#pdvSucA4').toggleClass('btn-info', fmt === 'a4').toggleClass('btn-inverse', fmt !== 'a4');
    }

    function atualizarPreviewDescGlobModal() {
        var bruto = getCartTotals().brutoItens;
        var tipo = $('#pdvDescGlobTipo').val() === 'porcento' ? 'porcento' : 'real';
        var val = Math.max(0, parseMoney($('#pdvDescGlobValor').val()));
        var desc = tipo === 'porcento' ? (bruto * Math.min(100, val) / 100) : Math.min(bruto, val);
        $('#pdvDescGlobPreview').text(brl(Math.max(0, bruto - desc)));
    }

    function abrirModalDescontoGlobal() {
        fecharPopoversPdv();
        if (!CFG.podeDesconto) {
            if (window.showMaposAcessoRestrito) {
                window.showMaposAcessoRestrito('Você não tem permissão para aplicar descontos.');
            } else if (window.Swal) {
                Swal.fire({ type: 'warning', title: 'Acesso restrito', text: 'Você não tem permissão para aplicar descontos.' });
            }
            return;
        }
        if (!state.cart.length) {
            if (window.showMaposToast) window.showMaposToast('Adicione produtos antes de aplicar desconto.', 'warning', 2000);
            return;
        }
        var $m = $('#modal-pdv-desconto-global');
        if ($m.parent()[0] !== document.body) $m.appendTo(document.body);
        var totals = getCartTotals();
        var dg = state.descontoGlobal || { tipo: 'real', valor: 0 };
        var tipo = dg.tipo === 'porcento' ? 'porcento' : 'real';
        var val = Number(dg.valor || 0);
        $('#pdvDescGlobBrutoTxt').text(brl(totals.brutoItens));
        $('#pdvDescGlobTipo').val(tipo);
        if (CFG.maxDescontoPct !== null && typeof CFG.maxDescontoPct !== 'undefined') {
            $('#pdvDescGlobLimitHint').text('Limite máximo de desconto: ' + String(CFG.maxDescontoPct).replace('.', ',') + '%').removeClass('is-hidden');
        } else {
            $('#pdvDescGlobLimitHint').addClass('is-hidden').text('');
        }
        if (window.MaposMoneyInput) {
            $('#pdvDescGlobValor')
                .val(val > 0 ? (tipo === 'porcento' ? window.MaposMoneyInput.formatPercentTrimmed(val) : window.MaposMoneyInput.formatNumber(val)) : '')
                .attr('inputmode', tipo === 'porcento' ? 'decimal' : 'numeric')
                .attr('placeholder', tipo === 'porcento' ? '0' : '0,00');
        } else {
            $('#pdvDescGlobValor').val(val > 0 ? String(val).replace('.', ',') : '');
        }
        atualizarPreviewDescGlobModal();
        $m.modal('show');
        setTimeout(function () { $('#pdvDescGlobValor').focus(); }, 180);
    }

    var scanState = {
        stream: null,
        detector: null,
        zxingReader: null,
        zxingPromise: null,
        rafId: 0,
        facingMode: 'environment',
        torchOn: false,
        active: false,
        lastCode: '',
        lastAt: 0
    };

    function setScanStatus(msg, isError) {
        $('#pdvScanStatus').text(msg || '').toggleClass('is-error', !!isError);
    }

    function carregarFallbackZxing() {
        if (window.ZXing && typeof window.ZXing.BrowserMultiFormatReader === 'function') {
            return Promise.resolve(window.ZXing);
        }
        if (scanState.zxingPromise) {
            return scanState.zxingPromise;
        }
        if (!CFG.urlBarcodeFallback) {
            return Promise.reject(new Error('Fallback ZXing indisponível'));
        }
        scanState.zxingPromise = new Promise(function (resolve, reject) {
            var script = document.createElement('script');
            script.src = CFG.urlBarcodeFallback;
            script.async = true;
            script.onload = function () {
                if (window.ZXing && typeof window.ZXing.BrowserMultiFormatReader === 'function') {
                    resolve(window.ZXing);
                } else {
                    scanState.zxingPromise = null;
                    reject(new Error('Biblioteca ZXing inválida'));
                }
            };
            script.onerror = function () {
                scanState.zxingPromise = null;
                reject(new Error('Falha ao carregar leitor alternativo'));
            };
            document.head.appendChild(script);
        });
        return scanState.zxingPromise;
    }

    function iniciarFallbackZxing(stream, video) {
        setScanStatus('Ativando leitor alternativo...', false);
        carregarFallbackZxing().then(function (ZX) {
            if (!scanState.active || !video) return;
            var hints = null;
            try {
                if (ZX.DecodeHintType && ZX.BarcodeFormat && typeof Map === 'function') {
                    hints = new Map();
                    hints.set(ZX.DecodeHintType.POSSIBLE_FORMATS, [
                        ZX.BarcodeFormat.EAN_13,
                        ZX.BarcodeFormat.EAN_8,
                        ZX.BarcodeFormat.UPC_A,
                        ZX.BarcodeFormat.UPC_E,
                        ZX.BarcodeFormat.CODE_128,
                        ZX.BarcodeFormat.CODE_39,
                        ZX.BarcodeFormat.ITF,
                        ZX.BarcodeFormat.QR_CODE
                    ]);
                }
            } catch (e) {
                hints = null;
            }
            var reader = hints ? new ZX.BrowserMultiFormatReader(hints) : new ZX.BrowserMultiFormatReader();
            scanState.zxingReader = reader;
            setScanStatus('Aponte a câmera para o código de barras.', false);
            reader.decodeFromStream(stream, video, function (result) {
                if (!scanState.active || !result) return;
                var val = String(typeof result.getText === 'function' ? result.getText() : (result.text || '')).trim();
                var now = Date.now();
                if (val && (val !== scanState.lastCode || now - scanState.lastAt > 1500)) {
                    scanState.lastCode = val;
                    scanState.lastAt = now;
                    beepScanOk();
                    aplicarCodigoScaneado(val);
                }
            }).catch(function () {
                if (scanState.active) {
                    setScanStatus('Não foi possível iniciar o leitor automático. Digite o código abaixo.', true);
                }
            });
        }).catch(function () {
            if (scanState.active) {
                setScanStatus('Este navegador não possui leitura automática nativa. Digite ou cole o código abaixo.', true);
            }
        });
    }

    function pararScannerCamera() {
        scanState.active = false;
        scanState.torchOn = false;
        if (scanState.rafId) {
            cancelAnimationFrame(scanState.rafId);
            scanState.rafId = 0;
        }
        if (scanState.zxingReader) {
            try { scanState.zxingReader.reset(); } catch (e) {}
            scanState.zxingReader = null;
        }
        if (scanState.stream) {
            try {
                scanState.stream.getTracks().forEach(function (t) { try { t.stop(); } catch (e) {} });
            } catch (e) {}
            scanState.stream = null;
        }
        var video = document.getElementById('pdvScanVideo');
        if (video) {
            try { video.pause(); } catch (e) {}
            video.srcObject = null;
        }
        $('#pdvScanTorchBtn').addClass('is-hidden');
    }

    function beepScanOk() {
        try {
            if (navigator.vibrate) navigator.vibrate(60);
            var Ctx = window.AudioContext || window.webkitAudioContext;
            if (!Ctx) return;
            var ctx = new Ctx();
            var osc = ctx.createOscillator();
            var gain = ctx.createGain();
            osc.type = 'sine';
            osc.frequency.value = 1040;
            gain.gain.value = 0.08;
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start();
            setTimeout(function () {
                try { osc.stop(); ctx.close(); } catch (e) {}
            }, 90);
        } catch (e) {}
    }

    function aplicarCodigoScaneado(code) {
        var clean = String(code || '').trim();
        if (!clean) return;
        pararScannerCamera();
        $('#modal-pdv-scanner').modal('hide');
        $('#pdv-busca-produto').val(clean);
        clearStagedProduct();
        buscarProdutos(clean, true);
    }

    function iniciarLoopBarcode() {
        if (!scanState.active || !scanState.detector) return;
        var video = document.getElementById('pdvScanVideo');
        if (!video || video.readyState < 2) {
            scanState.rafId = requestAnimationFrame(iniciarLoopBarcode);
            return;
        }
        scanState.detector.detect(video).then(function (codes) {
            if (!scanState.active) return;
            if (Array.isArray(codes) && codes.length > 0) {
                var val = String(codes[0].rawValue || '').trim();
                var now = Date.now();
                if (val && (val !== scanState.lastCode || now - scanState.lastAt > 1500)) {
                    scanState.lastCode = val;
                    scanState.lastAt = now;
                    beepScanOk();
                    aplicarCodigoScaneado(val);
                    return;
                }
            }
            scanState.rafId = requestAnimationFrame(iniciarLoopBarcode);
        }).catch(function () {
            if (scanState.active) {
                scanState.rafId = requestAnimationFrame(iniciarLoopBarcode);
            }
        });
    }

    function solicitarStreamCamera(facingMode) {
        var primary = {
            video: { facingMode: { ideal: facingMode }, width: { ideal: 1280 }, height: { ideal: 720 } },
            audio: false
        };
        return navigator.mediaDevices.getUserMedia(primary).catch(function (err) {
            var name = (err && err.name) ? err.name : '';
            if (name === 'OverconstrainedError' || name === 'NotFoundError' || name === 'DevicesNotFoundError') {
                return navigator.mediaDevices.getUserMedia({ video: true, audio: false });
            }
            throw err;
        });
    }

    function iniciarCameraScanner() {
        pararScannerCamera();
        scanState.active = true;
        if (!window.isSecureContext) {
            setScanStatus('A câmera exige acesso via HTTPS (conexão segura). Digite o código abaixo.', true);
            return;
        }
        if (!navigator.mediaDevices || typeof navigator.mediaDevices.getUserMedia !== 'function') {
            setScanStatus('Câmera indisponível neste navegador. Digite o código abaixo.', true);
            return;
        }
        setScanStatus('Solicitando acesso à câmera...', false);
        solicitarStreamCamera(scanState.facingMode).then(function (stream) {
            if (!scanState.active) {
                stream.getTracks().forEach(function (t) { t.stop(); });
                return;
            }
            scanState.stream = stream;
            var video = document.getElementById('pdvScanVideo');
            if (video) {
                video.srcObject = stream;
                video.play().catch(function () {});
            }
            try {
                var track = stream.getVideoTracks()[0];
                var caps = (track && typeof track.getCapabilities === 'function') ? track.getCapabilities() : null;
                $('#pdvScanTorchBtn').toggleClass('is-hidden', !(caps && caps.torch));
            } catch (e) {}

            if ('BarcodeDetector' in window) {
                var prepareDetector = (typeof window.BarcodeDetector.getSupportedFormats === 'function')
                    ? window.BarcodeDetector.getSupportedFormats().catch(function () { return ['ean_13', 'ean_8', 'code_128', 'code_39', 'qr_code']; })
                    : Promise.resolve(['ean_13', 'ean_8', 'code_128', 'code_39', 'upc_a', 'upc_e', 'qr_code']);
                prepareDetector.then(function (fmts) {
                    if (!scanState.active) return;
                    try {
                        scanState.detector = new window.BarcodeDetector({ formats: fmts });
                        setScanStatus('Aponte a câmera para o código de barras.', false);
                        iniciarLoopBarcode();
                    } catch (err) {
                        iniciarFallbackZxing(stream, video);
                    }
                });
            } else {
                iniciarFallbackZxing(stream, video);
            }
        }).catch(function (err) {
            if (!scanState.active) return;
            var name = (err && err.name) ? err.name : '';
            if (name === 'NotAllowedError' || name === 'PermissionDeniedError' || name === 'SecurityError') {
                setScanStatus('Permissão de câmera bloqueada. Autorize o acesso à câmera no navegador ou digite o código abaixo.', true);
            } else if (name === 'NotFoundError' || name === 'DevicesNotFoundError') {
                setScanStatus('Nenhuma câmera encontrada neste dispositivo. Digite o código abaixo.', true);
            } else if (name === 'NotReadableError' || name === 'TrackStartError') {
                setScanStatus('A câmera está em uso por outro aplicativo. Feche o outro app ou digite o código abaixo.', true);
            } else {
                setScanStatus('Não foi possível iniciar a câmera (' + (name || 'erro') + '). Digite o código abaixo.', true);
            }
        });
    }

    function abrirScannerCamera() {
        fecharPopoversPdv();
        var $m = $('#modal-pdv-scanner');
        if ($m.parent()[0] !== document.body) $m.appendTo(document.body);
        $('#pdvScanManualInput').val('');
        $m.modal('show');
        iniciarCameraScanner();
    }

    function abrirModalAtalhos() {
        fecharPopoversPdv();
        var $m = $('#modal-pdv-atalhos');
        if ($m.parent()[0] !== document.body) $m.appendTo(document.body);
        $m.modal('show');
    }

    function abrirModalConfig() {
        fecharPopoversPdv();
        var $m = $('#modal-pdv-config');
        if ($m.parent()[0] !== document.body) $m.appendTo(document.body);
        $('#pdvCfgAutoPrint').prop('checked', !!state.prefs.auto_print);
        var fmt = state.prefs.print_format === 'a4' ? 'a4' : '80mm';
        $('#pdvCfgFormatChoices input[name="pdvCfgFormat"][value="' + fmt + '"]').prop('checked', true).trigger('change');
        $('#pdvBtnSalvarConfig').prop('disabled', false);
        $m.modal('show');
    }

    function dispararImpressaoAutomatica(res) {
        if (!state.prefs.auto_print) return false;
        var fmt = state.prefs.print_format === 'a4' ? 'a4' : '80mm';
        var url = fmt === 'a4' ? res.url_a4 : res.url_cupom;
        if (!url) return false;

        var $frame = $('#pdvAutoPrintFrame');
        if ($frame.length) {
            $frame.attr('src', url);
            return true;
        }
        window.open(url, '_blank');
        return true;
    }

    function fecharModalEAbrir($fromModal, onReady) {
        var done = false;
        var timer = null;
        var finish = function () {
            if (done) return;
            done = true;
            if (timer) {
                clearTimeout(timer);
                timer = null;
            }
            $('html, body').removeClass('fat-modal-open');
            if ($('.modal.in:visible').length === 0) {
                $('.modal-backdrop').remove();
                $('html, body').removeClass('pdv-modal-lock');
            }
            if (typeof onReady === 'function') {
                onReady();
            }
        };

        if ($fromModal && $fromModal.length && ($fromModal.hasClass('in') || $fromModal.is(':visible'))) {
            $fromModal.off('hidden.pdvSeq').one('hidden.pdvSeq', finish);
            timer = setTimeout(finish, 420);
            $fromModal.modal('hide');
        } else {
            finish();
        }
    }

    function abrirModalSucesso(res, opts) {
        opts = opts || {};
        var modoAberta = !!opts.modoAberta;
        $('html, body').removeClass('fat-modal-open');
        if ($('.modal.in:visible').length === 0) {
            $('.modal-backdrop').remove();
        }
        var $m = $('#modal-pdv-sucesso');
        if ($m.parent()[0] !== document.body) $m.appendTo(document.body);

        if (modoAberta) {
            $('#pdvSucessoTituloTxt').text((res.atualizada ? 'Venda Atualizada' : 'Venda Salva') + ' (' + (res.status || 'Aberto') + ')');
            $('#pdvSucHeroTitle').html('Venda <strong id="pdvSucVendaId">#' + esc(res.venda_id) + '</strong> ' + (res.atualizada ? 'atualizada' : 'salva') + ' sem faturar');
            $('#pdvSucLiquidoLbl').text('Total do Pedido');
            $('#pdvSucLiquido').text(brl(res.total));
            $('#pdvSucPago').text(brl(0));
            $('#pdvSucTrocoBox').removeClass('is-full-row').hide();
            $('#pdvSucCreditoBox').removeClass('is-full-row').hide();
            $('#pdvSucPendBox').addClass('is-full-row').show();
            $('#pdvSucPend').text(brl(res.total));
        } else {
            $('#pdvSucessoTituloTxt').text('Venda Concluída');
            $('#pdvSucHeroTitle').html('Venda <strong id="pdvSucVendaId">#' + esc(res.venda_id) + '</strong> registrada com sucesso');
            $('#pdvSucLiquidoLbl').text('Total Líquido');
            var recebido = r2(Number(res.pago || 0) + Number(res.troco || 0));
            $('#pdvSucLiquido').text(brl(res.liquido));
            $('#pdvSucPago').text(brl(recebido));

            var temTroco = Number(res.troco || 0) > 0;
            var temPend = Number(res.pendente || 0) > 0;
            var temCred = Number(res.credito_usado || 0) > 0;

            $('#pdvSucTrocoBox').removeClass('is-full-row').toggle(temTroco);
            if (temTroco) {
                $('#pdvSucTroco').text(brl(res.troco));
                if (!temPend && !temCred) $('#pdvSucTrocoBox').addClass('is-full-row');
            }

            $('#pdvSucPendBox').removeClass('is-full-row').toggle(temPend);
            if (temPend) {
                $('#pdvSucPend').text(brl(res.pendente));
                if (!temTroco && !temCred) $('#pdvSucPendBox').addClass('is-full-row');
            }

            $('#pdvSucCreditoBox').removeClass('is-full-row').toggle(temCred);
            if (temCred) {
                $('#pdvSucCredito').text(brl(res.credito_usado));
                if (!temTroco && !temPend) $('#pdvSucCreditoBox').addClass('is-full-row');
            }
        }

        $('#pdvSucCliente').text(res.cliente || 'Consumidor Final');
        $('#pdvSucCupom').attr('href', res.url_cupom || '#');
        $('#pdvSucA4').attr('href', res.url_a4 || '#');
        $('#pdvSucVer').attr('href', res.url_visualizar || '#');
        $('#pdvSucWhatsapp').attr('data-venda-id', res.venda_id || '0');
        atualizarIndicadorConfig();

        if (!modoAberta && dispararImpressaoAutomatica(res)) {
            $('#pdvSucAutoPrintFmt').text(state.prefs.print_format === 'a4' ? 'Papel A4' : 'Cupom 80mm');
            $('#pdvSucAutoPrintNotice').css('display', 'inline-flex');
        } else {
            $('#pdvSucAutoPrintNotice').hide();
        }

        $m.modal('show');
        setTimeout(function () { $('#pdvSucNovaBtn').focus(); }, 180);
    }

    function acaoSalvarAberta() {
        var podeSalvar = state.editingVendaId > 0 ? CFG.podeEditar : CFG.podeVender;
        if (!podeSalvar) return;
        fecharPopoversPdv();
        if (!state.cart.length) {
            if (window.showMaposToast) window.showMaposToast('Adicione produtos antes de salvar a venda (F9).', 'warning', 2200);
            return;
        }
        var $m = $('#modal-pdv-salvar-aberta');
        if ($m.parent()[0] !== document.body) $m.appendTo(document.body);
        var statusAtual = state.editingVendaId > 0 && state.editingVendaStatus === 'Orçamento' ? 'Orçamento' : 'Aberto';
        $('#pdvStatusChoices input[name="pdvSalvarStatus"][value="' + statusAtual + '"]').prop('checked', true).trigger('change');
        $('#pdvSalvarObs').val(state.observacoes || '');
        $('#pdvSalvarTitulo').html('<i class="bx bx-save" style="color:#2563eb;"></i> ' + (state.editingVendaId > 0 ? ('Atualizar venda #' + state.editingVendaId) : 'Salvar venda sem faturar'));
        $('#pdvBtnConfirmarSalvarAberta .button__text2').text(state.editingVendaId > 0 ? 'Atualizar venda' : 'Salvar venda');
        $('#pdvBtnConfirmarSalvarAberta').prop('disabled', false);
        $m.modal('show');
    }

    function enviarSalvarAberta(statusEscolhido) {
        var $btn = $('#pdvBtnConfirmarSalvarAberta');
        var obsVal = String($('#pdvSalvarObs').val() || '').trim();
        state.observacoes = obsVal;
        syncObsUi();
        $btn.prop('disabled', true);
        $.ajax({
            type: 'POST',
            url: CFG.urlSalvarAberta,
            data: {
                venda_id: state.editingVendaId || 0,
                itens_json: JSON.stringify(state.cart),
                clientes_id: state.cliente.id,
                cliente: state.cliente.nome,
                vendedores_id: $('#pdvVendedorSelect').length ? ($('#pdvVendedorSelect').val() || '0') : '',
                comissao_personalizada: $('#pdvComPersChk').length ? ($('#pdvComPersChk').is(':checked') ? '1' : '0') : '0',
                comissao_tipo: $('#pdvComTipo').length ? ($('#pdvComTipo').val() || 'porcentagem') : '',
                comissao_base: $('#pdvComBase').length ? ($('#pdvComBase').val() || 'lucro') : '',
                comissao_valor: $('#pdvComValor').length ? ($('#pdvComValor').val() || '') : '',
                comissao_obs_manual: $('#pdvComObsManual').length ? ($('#pdvComObsManual').val() || '') : '',
                status: statusEscolhido || 'Aberto',
                observacoes: obsVal,
                desconto_global: state.descontoGlobal ? String(state.descontoGlobal.valor || 0) : '0',
                tipo_desconto_global: state.descontoGlobal ? state.descontoGlobal.tipo : 'real'
            },
            dataType: 'json'
        }).done(function (res) {
            if (res && res.csrf_token && typeof window.setCsrfTokenInAllForms === 'function') {
                window.setCsrfTokenInAllForms(res.csrf_token);
            }
            $btn.prop('disabled', false);
            if (res && res.result) {
                fecharModalEAbrir($('#modal-pdv-salvar-aberta'), function () {
                    resetToCaixaLivre();
                    abrirModalSucesso(res, { modoAberta: true });
                });
            } else {
                Swal.fire({ type: 'error', title: 'Atenção', text: (res && res.messages) || 'Não foi possível salvar.' });
            }
        }).fail(function (xhr) {
            $btn.prop('disabled', false);
            var msg = (xhr.responseJSON && xhr.responseJSON.messages) || 'Erro ao salvar venda.';
            Swal.fire({ type: 'error', title: 'Atenção', text: msg });
        });
    }

    function atualizarPreviewDescModal() {
        var bruto = parseFloat($('#pdvDescBruto').val()) || 0;
        var tipo = $('#pdvDescTipo').val();
        var val = Math.max(0, parseMoney($('#pdvDescValor').val()));
        var desc = tipo === 'porcento' ? (bruto * Math.min(100, val) / 100) : Math.min(bruto, val);
        $('#pdvDescPreview').text(brl(Math.max(0, bruto - desc)));
    }

    function abrirModalDescontoItem(idx) {
        fecharPopoversPdv();
        if (!CFG.podeDesconto) {
            if (window.showMaposAcessoRestrito) {
                window.showMaposAcessoRestrito('Você não tem permissão para aplicar descontos.');
            } else if (window.Swal) {
                Swal.fire({ type: 'warning', title: 'Acesso restrito', text: 'Você não tem permissão para aplicar descontos.' });
            }
            return;
        }
        if (!state.cart.length) {
            if (window.showMaposToast) window.showMaposToast('Nenhum item no carrinho para desconto.', 'warning', 2000);
            return;
        }
        var targetIdx = (typeof idx === 'number' && idx >= 0 && state.cart[idx])
            ? idx
            : (state.selectedIndex >= 0 ? state.selectedIndex : state.cart.length - 1);
        var it = state.cart[targetIdx];
        if (!it) return;

        state.selectedIndex = targetIdx;
        renderCart();

        var $m = $('#modal-pdv-desconto-item');
        if ($m.parent()[0] !== document.body) $m.appendTo(document.body);

        var bruto = r2(it.preco * it.quantidade);
        var tipo = it.tipo_desconto === 'porcento' ? 'porcento' : 'real';
        var descAtual = Number(it.desconto || 0);

        $('#pdvDescIdx').val(targetIdx);
        $('#pdvDescBruto').val(bruto.toFixed(2));
        $('#pdvDescNome').text(it.descricao);
        $('#pdvDescBrutoTxt').text(brl(bruto));
        $('#pdvDescTipo').val(tipo);
        if (CFG.maxDescontoPct !== null && typeof CFG.maxDescontoPct !== 'undefined') {
            $('#pdvDescLimitHint').text('Limite máximo de desconto: ' + String(CFG.maxDescontoPct).replace('.', ',') + '%').removeClass('is-hidden');
        } else {
            $('#pdvDescLimitHint').addClass('is-hidden').text('');
        }
        if (window.MaposMoneyInput) {
            $('#pdvDescValor').val(descAtual > 0 ? (tipo === 'porcento' ? window.MaposMoneyInput.formatPercentTrimmed(descAtual) : window.MaposMoneyInput.formatNumber(descAtual)) : '');
            $('#pdvDescValor').attr('inputmode', tipo === 'porcento' ? 'decimal' : 'numeric').attr('placeholder', tipo === 'porcento' ? '0' : '0,00');
        } else {
            $('#pdvDescValor').val(descAtual > 0 ? String(descAtual).replace('.', ',') : '');
        }
        atualizarPreviewDescModal();
        $m.modal('show');
        setTimeout(function () { $('#pdvDescValor').focus(); }, 180);
    }

    function carregarVendaNoPdv(vendaId) {
        var id = parseInt(vendaId, 10) || 0;
        if (!id || !CFG.urlCarregarVenda) return;

        $.getJSON(CFG.urlCarregarVenda + '/' + id).done(function (res) {
            if (!res || !res.result) {
                Swal.fire({ type: 'warning', title: 'Atenção', text: (res && res.messages) || 'Não foi possível carregar a venda.' });
                return;
            }
            var cli = res.cliente || {};
            var subCli = cli.celular
                ? ('Cel: ' + cli.celular)
                : (cli.telefone ? ('Tel: ' + cli.telefone) : (cli.documento ? ('Doc: ' + cli.documento) : (Number(cli.id) === Number(cf.id) ? 'Cliente padrão do caixa' : 'Cliente da venda #' + id)));

            state.editingVendaId = Number(res.venda_id || id);
            state.editingVendaStatus = String(res.status || 'Aberto');
            state.editingStockReserved = (res.estoque_reservado && typeof res.estoque_reservado === 'object') ? res.estoque_reservado : {};
            state.observacoes = String(res.observacoes || '');
            state.descontoGlobal = {
                tipo: res.tipo_desconto === 'porcento' ? 'porcento' : 'real',
                valor: Math.max(0, r2(Number(res.desconto || 0)))
            };
            syncObsUi();
            if ($('#pdvVendedorSelect').length && typeof res.vendedores_id !== 'undefined') {
                $('#pdvVendedorSelect').val(String(res.vendedores_id || '0'));
            }
            if ($('#pdvComPersChk').length) {
                var hasOvr = res.comissao_valor !== undefined && res.comissao_valor !== null && String(res.comissao_valor) !== '';
                $('#pdvComPersChk').prop('checked', hasOvr);
                $('#pdvComTipo').val(res.comissao_tipo === 'valor' ? 'valor' : 'porcentagem').prop('disabled', !hasOvr);
                $('#pdvComBase').val(res.comissao_base === 'total' ? 'total' : 'lucro').prop('disabled', !hasOvr);
                $('#pdvComValor').val(hasOvr ? String(res.comissao_valor) : '').prop('disabled', !hasOvr);
                $('#pdvComObsManual').val(res.comissao_obs ? String(res.comissao_obs) : '');
                if (hasOvr) {
                    $('#pdvComissaoAjPanel').css('display', 'flex');
                } else {
                    $('#pdvComissaoAjPanel').hide();
                }
            }
            state.cliente = {
                id: Number(cli.id || cf.id || 0),
                nome: String(cli.nome || cf.nome || 'Consumidor Final'),
                sub: subCli
            };
            state.cart = Array.isArray(res.itens) ? res.itens.map(function (it) {
                return {
                    id: Number(it.id || 0),
                    variacao_id: Number(it.variacao_id || 0),
                    variacao_nome: String(it.variacao_nome || ''),
                    descricao: String(it.descricao || ''),
                    preco: r2(it.preco || 0),
                    estoque: Number(it.estoque || 0),
                    sempre_em_estoque: !!it.sempre_em_estoque,
                    codbar: String(it.codbar || ''),
                    quantidade: r2(it.quantidade || 1),
                    desconto: r2(it.desconto || 0),
                    tipo_desconto: it.tipo_desconto === 'porcento' ? 'porcento' : 'real'
                };
            }) : [];
            state.selectedIndex = state.cart.length ? state.cart.length - 1 : -1;

            clearStagedProduct();
            closeProdDropdown();
            closeCliPicker();
            renderCliente();
            renderCart({ scrollToBottom: true });
            $('#pdv-busca-produto').val('');
            $('#pdv-qtd-rapida').val('1');
            focusSearchIfDesktop();
            if (window.showMaposToast) {
                window.showMaposToast('Venda #' + state.editingVendaId + ' carregada para edição.', 'success', 2200);
            }
        }).fail(function (xhr) {
            var msg = (xhr.responseJSON && xhr.responseJSON.messages) || 'Não foi possível carregar a venda para edição.';
            Swal.fire({ type: 'warning', title: 'Atenção', text: msg });
        });
    }

    function getRecentesDotsMenuEl() {
        var $menu = $('#pdvRecentesDotsMenu');
        if (!$menu.length) {
            $menu = $('<div id="pdvRecentesDotsMenu" class="pdv-dots-menu" role="menu"></div>').appendTo(document.body);
        }
        return $menu;
    }

    function fecharMenuDotsRecentes() {
        $('#pdvRecentesDotsMenu').removeClass('open').empty();
        $('.btn-pdv-dots.active').removeClass('active');
    }

    function montarMenuDotsVenda(v) {
        var html = '';
        html += '<a href="' + esc(v.url_visualizar) + '" class="pdv-dots-item is-view" title="Visualizar venda"><i class="bx bx-show"></i><span>Visualizar</span></a>';
        html += '<button type="button" class="pdv-dots-item is-zap js-open-whatsapp-pedido" data-venda-id="' + v.id + '" title="Enviar pedido no WhatsApp"><i class="bx bxl-whatsapp"></i><span>WhatsApp</span></button>';
        html += '<a href="' + esc(v.url_cupom) + '" target="_blank" class="pdv-dots-item is-cupom" title="Imprimir Cupom 80mm"><i class="bx bx-receipt"></i><span>Cupom 80mm</span></a>';
        html += '<a href="' + esc(v.url_a4) + '" target="_blank" class="pdv-dots-item is-a4" title="Imprimir Papel A4"><i class="bx bx-printer"></i><span>Papel A4</span></a>';

        if (!v.faturado && v.pode_editar_pdv) {
            html += '<button type="button" class="pdv-dots-item is-edit js-pdv-editar-venda" data-venda-id="' + v.id + '" title="Editar venda no PDV"><i class="bx bx-edit"></i><span>Editar no PDV</span></button>';
        } else {
            var motivoEdit = v.faturado
                ? 'Venda já faturada — edição indisponível'
                : (String(v.status || '').toLowerCase() === 'cancelado'
                    ? 'Venda cancelada — edição indisponível'
                    : 'Sem permissão para editar venda');
            html += '<button type="button" class="pdv-dots-item is-edit is-disabled-action" disabled aria-disabled="true" title="' + esc(motivoEdit) + '"><i class="bx bx-edit"></i><span>Editar no PDV</span></button>';
        }

        if (v.pode_excluir_pdv) {
            html += '<button type="button" class="pdv-dots-item is-del js-pdv-excluir-venda" data-venda-id="' + v.id + '" title="Excluir venda"><i class="bx bx-trash-alt"></i><span>Excluir</span></button>';
        } else {
            var motivoDel = v.faturado
                ? 'Venda já faturada — exclusão indisponível'
                : 'Sem permissão para excluir venda';
            html += '<button type="button" class="pdv-dots-item is-del is-disabled-action" disabled aria-disabled="true" title="' + esc(motivoDel) + '"><i class="bx bx-trash-alt"></i><span>Excluir</span></button>';
        }

        return html;
    }

    function abrirUltimasVendas() {
        fecharPopoversPdv();
        var $m = $('#modal-pdv-recentes');
        if ($m.parent()[0] !== document.body) $m.appendTo(document.body);
        $('#pdvRecentesBody').html('<tr><td colspan="5" style="text-align:center;">Carregando...</td></tr>');
        $('#pdvRecentesMobile').html('<div style="text-align:center; padding:14px; font-size:13px;">Carregando...</div>');
        $m.modal('show');
        $.getJSON(CFG.urlUltimasVendas).done(function (res) {
            var rows = (res && res.result && Array.isArray(res.vendas)) ? res.vendas : [];
            state.recentesMap = {};
            if (!rows.length) {
                $('#pdvRecentesBody').html('<tr><td colspan="5" style="text-align:center;">Nenhuma venda encontrada.</td></tr>');
                $('#pdvRecentesMobile').html('<div style="text-align:center; padding:14px; font-size:13px;">Nenhuma venda encontrada.</div>');
                return;
            }
            var html = '';
            var htmlMob = '';
            rows.forEach(function (v) {
                state.recentesMap[v.id] = v;
                html += '<tr>' +
                    '<td>#' + v.id + '</td>' +
                    '<td>' + esc(v.cliente) + '</td>' +
                    '<td>' + esc(v.status) + '</td>' +
                    '<td style="text-align:right; font-weight:700;">' + brl(v.total) + '</td>' +
                    '<td style="text-align:center; white-space:nowrap;">' +
                        '<div class="pdv-dots-wrap">' +
                            '<button type="button" class="btn-pdv-dots" data-venda-id="' + v.id + '" title="Ações da Venda" aria-label="Ações da Venda #' + v.id + '"><i class="bx bx-dots-vertical-rounded"></i></button>' +
                        '</div>' +
                    '</td></tr>';
                htmlMob += '<div class="pdv-rec-card">' +
                    '<div class="pdv-rec-card-main">' +
                        '<div class="pdv-rec-card-top">' +
                            '<span class="pdv-rec-card-id">#' + v.id + '</span>' +
                            '<span class="pdv-rec-card-status">' + esc(v.status) + '</span>' +
                        '</div>' +
                        '<div class="pdv-rec-card-cli">' + esc(v.cliente) + '</div>' +
                    '</div>' +
                    '<div class="pdv-rec-card-right">' +
                        '<span class="pdv-rec-card-total">' + brl(v.total) + '</span>' +
                        '<div class="pdv-dots-wrap">' +
                            '<button type="button" class="btn-pdv-dots" data-venda-id="' + v.id + '" title="Ações da Venda" aria-label="Ações da Venda #' + v.id + '"><i class="bx bx-dots-vertical-rounded"></i></button>' +
                        '</div>' +
                    '</div>' +
                '</div>';
            });
            $('#pdvRecentesBody').html(html);
            $('#pdvRecentesMobile').html(htmlMob);
        });
    }

    var deferredInstallPrompt = null;

    function isStandalonePdv() {
        try {
            var qCombined = (window.location && window.location.search ? window.location.search : '') +
                '&' + String(window.__initialSearch || '').replace(/^\?/, '');
            if (/(?:^\?|&)pwa=1(?:&|$)/.test(qCombined)) {
                try { window.sessionStorage.setItem('mapos_pdv_pwa', '1'); } catch (e1) {}
                return true;
            }
            if (window.sessionStorage && window.sessionStorage.getItem('mapos_pdv_pwa') === '1') {
                return true;
            }
            if (document.documentElement && document.documentElement.classList.contains('is-pdv-pwa')) {
                return true;
            }
            if (window.navigator && window.navigator.standalone === true) {
                return true;
            }
            if (document.referrer && document.referrer.indexOf('android-app://') === 0) {
                return true;
            }
            if (window.matchMedia) {
                var modes = ['standalone', 'minimal-ui', 'fullscreen', 'window-controls-overlay'];
                for (var i = 0; i < modes.length; i++) {
                    if (window.matchMedia('(display-mode: ' + modes[i] + ')').matches) {
                        return true;
                    }
                }
            }
        } catch (e) {}
        return false;
    }

    function aplicarEstadoInstalacaoPdv() {
        var installed = isStandalonePdv();
        if (document.documentElement) {
            document.documentElement.classList.toggle('is-pdv-pwa', installed);
        }
        $('#pdvBtnInstalarApp, #pdvBtnInstalarAppPop').toggleClass('is-hidden-pwa', installed).toggle(!installed);
        $('#pdvTopbarActions').toggleClass('is-standalone', installed);
    }

    function observarDisplayModePdv() {
        if (!window.matchMedia) return;
        var modes = ['standalone', 'minimal-ui', 'fullscreen', 'window-controls-overlay'];
        modes.forEach(function (mode) {
            try {
                var mql = window.matchMedia('(display-mode: ' + mode + ')');
                if (typeof mql.addEventListener === 'function') {
                    mql.addEventListener('change', aplicarEstadoInstalacaoPdv);
                } else if (typeof mql.addListener === 'function') {
                    mql.addListener(aplicarEstadoInstalacaoPdv);
                }
            } catch (e) {}
        });
    }

    function registrarServiceWorkerPdv() {
        if (!CFG.urlSw || !('serviceWorker' in navigator) || !window.isSecureContext) return;
        window.addEventListener('load', function () {
            navigator.serviceWorker.register(CFG.urlSw, { scope: CFG.swScope || './' }).catch(function () {});
        });
    }

    function acaoInstalarAppPdv() {
        fecharPopoversPdv();
        if (deferredInstallPrompt && typeof deferredInstallPrompt.prompt === 'function') {
            var promptEvt = deferredInstallPrompt;
            deferredInstallPrompt = null;
            promptEvt.prompt();
            if (promptEvt.userChoice && typeof promptEvt.userChoice.then === 'function') {
                promptEvt.userChoice.then(function (choice) {
                    if (choice && choice.outcome === 'accepted') {
                        $('#pdvBtnInstalarApp').hide();
                        $('#pdvTopbarActions').addClass('is-standalone');
                    }
                }).catch(function () {});
            }
            return;
        }
        var $m = $('#modal-pdv-instalar');
        if ($m.parent()[0] !== document.body) $m.appendTo(document.body);
        $('#pdvInstallHttpsNote').toggle(!window.isSecureContext);
        $m.modal('show');
    }

    $(document).ready(function () {
        $(document).on('show.pdvPopovers', '.modal', fecharPopoversPdv);

        function syncPdvViewportHeight() {
            var h = Math.round(window.visualViewport ? window.visualViewport.height : window.innerHeight);
            if (h >= 200) {
                document.documentElement.style.setProperty('--pdv-vh', h + 'px');
            }
        }
        syncPdvViewportHeight();

        $(window).on('resize.pdvLayout orientationchange.pdvLayout pageshow.pdvLayout', function () {
            syncPdvViewportHeight();
            if (window.innerWidth > 960) {
                setTopMenuOpen(false);
                setCtxDrawerOpen(false);
                setMobileFabOpen(false);
            }
        });
        if (window.visualViewport) {
            window.visualViewport.addEventListener('resize', syncPdvViewportHeight, { passive: true });
            window.visualViewport.addEventListener('scroll', syncPdvViewportHeight, { passive: true });
        }

        var restoredInfo = restoreDraft();
        syncObsUi();
        renderCliente();
        renderCart({ scrollToBottom: !!(restoredInfo && restoredInfo.restored) });
        carregarUltimosClientes();
        atualizarIndicadorConfig();
        aplicarEstadoInstalacaoPdv();
        observarDisplayModePdv();
        registrarServiceWorkerPdv();
        setTimeout(function () { focusSearchIfDesktop(); }, 120);

        if (restoredInfo && restoredInfo.restored) {
            if (restoredInfo.editingVendaId > 0) {
                if (window.showMaposToast) {
                    window.showMaposToast('Edição da venda #' + restoredInfo.editingVendaId + ' restaurada.', 'info', 2200);
                }
                if (CFG.urlCarregarVenda) {
                    $.getJSON(CFG.urlCarregarVenda + '/' + restoredInfo.editingVendaId, { verificar: 1 }).done(function (res) {
                        if (res && res.result && res.estoque_reservado) {
                            state.editingStockReserved = res.estoque_reservado;
                            persistDraft();
                        }
                    }).fail(function (xhr) {
                        if (xhr.status === 404 || xhr.status === 422) {
                            clearDraft();
                            resetToCaixaLivre();
                            if (window.showMaposToast) {
                                window.showMaposToast('A venda em edição foi faturada ou não está mais aberta.', 'warning', 2600);
                            }
                        }
                    });
                }
            } else if (restoredInfo.itensCount > 0 && window.showMaposToast) {
                window.showMaposToast('Venda em aberto restaurada.', 'info', 2000);
            }
        }

        window.addEventListener('beforeunload', function () {
            pararScannerCamera();
            commitActiveCartInput();
            persistDraft();
        });

        window.addEventListener('beforeinstallprompt', function (e) {
            e.preventDefault();
            deferredInstallPrompt = e;
            aplicarEstadoInstalacaoPdv();
        });
        window.addEventListener('appinstalled', function () {
            deferredInstallPrompt = null;
            $('#pdvBtnInstalarApp').hide();
            $('#pdvTopbarActions').addClass('is-standalone');
            if (window.showMaposToast) window.showMaposToast('Frente de Caixa instalado como aplicativo!', 'success', 2600);
        });
        $('.js-pdv-open-instalar').on('click', acaoInstalarAppPdv);
        $('.js-pdv-open-recentes').on('click', abrirUltimasVendas);
        $('.js-pdv-open-config').on('click', abrirModalConfig);
        $('.js-pdv-open-shortcuts').on('click', abrirModalAtalhos);
        $('#pdvBtnDescGlobal').on('click', abrirModalDescontoGlobal);
        $('#pdvBtnScanCam').on('click', abrirScannerCamera);
        $('#pdvScanSwitchBtn').on('click', function () {
            scanState.facingMode = scanState.facingMode === 'environment' ? 'user' : 'environment';
            iniciarCameraScanner();
        });
        $('#pdvScanTorchBtn').on('click', function () {
            if (!scanState.stream) return;
            var track = scanState.stream.getVideoTracks()[0];
            if (!track || typeof track.applyConstraints !== 'function') return;
            scanState.torchOn = !scanState.torchOn;
            track.applyConstraints({ advanced: [{ torch: scanState.torchOn }] }).catch(function () {
                scanState.torchOn = false;
            });
        });
        $('#pdvScanManualBtn').on('click', function () {
            aplicarCodigoScaneado($('#pdvScanManualInput').val());
        });
        $('#pdvScanManualInput').on('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                aplicarCodigoScaneado($(this).val());
            }
        });
        $('#pdvBtnToggleObs').on('click', function () {
            var $body = $('#pdvObsBody');
            var willOpen = $body.hasClass('is-hidden');
            $body.toggleClass('is-hidden', !willOpen);
            $(this).attr('aria-expanded', willOpen ? 'true' : 'false');
            if (willOpen) {
                setTimeout(function () { $('#pdvObsRapida').focus(); }, 40);
            }
        });
        $('#pdvObsRapida').on('input', function () {
            state.observacoes = String($(this).val() || '');
            $('#pdvObsBadge').toggleClass('is-hidden', state.observacoes.trim() === '');
            persistDraft();
        });
        $('#pdvCliRecentsStrip').on('click', '.pdv-cli-recent-pill', function () {
            if (cliRecentsDragMoved) return;
            var ridx = parseInt($(this).attr('data-ridx'), 10);
            var rc = state.recentClients[ridx];
            if (rc) {
                selectClientePdv(rc);
            }
        });
        var cliRecentsDrag = false, cliRecentsDragMoved = false, cliRecentsStartX = 0, cliRecentsStartScroll = 0;
        $('#pdvCliRecentsStrip').on('mousedown', function (e) {
            if (e.button !== 0 || this.scrollWidth <= this.clientWidth) return;
            cliRecentsDrag = true;
            cliRecentsDragMoved = false;
            cliRecentsStartX = e.pageX;
            cliRecentsStartScroll = this.scrollLeft;
        });
        $(document).on('mousemove.pdvCliRecents', function (e) {
            if (!cliRecentsDrag) return;
            var el = document.getElementById('pdvCliRecentsStrip');
            if (!el) return;
            var dx = e.pageX - cliRecentsStartX;
            if (Math.abs(dx) > 4) cliRecentsDragMoved = true;
            if (cliRecentsDragMoved) el.scrollLeft = cliRecentsStartScroll - dx;
        }).on('mouseup.pdvCliRecents', function () {
            if (!cliRecentsDrag) return;
            cliRecentsDrag = false;
            setTimeout(function () { cliRecentsDragMoved = false; }, 30);
        });
        $('#pdvBtnTopMenu').on('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            setTopMenuOpen(!$('#pdvTopPopover').hasClass('open'));
        });
        $('#pdvMobileCliChip').on('click', function () {
            setCtxDrawerOpen(true, 'cliente');
        });
        $('#pdvMobileVendChip').on('click', function () {
            setCtxDrawerOpen(true, 'vendedor');
        });
        $('#pdvBtnCloseCtxDrawer, #pdvCtxBackdrop').on('click', function () {
            setCtxDrawerOpen(false);
        });
        $('#pdvBtnClearStaged').on('click', function () {
            clearStagedProduct();
            $('#pdv-busca-produto').val('');
            $('#pdv-qtd-rapida').val('1');
            focusSearchIfDesktop();
        });
        $('#pdvBtnCloseCliPicker').on('click', closeCliPicker);
        $('#pdvVendedorSelect').on('change', function () {
            syncMobileVendLabel();
            persistDraft();
        });
        $('#pdvSucWhatsapp').on('click', function () {
            var vid = $(this).attr('data-venda-id');
            if (window.MaposWhatsappPedido && vid) {
                window.MaposWhatsappPedido.abrir(vid);
            }
        });

        if (window.MaposMoneyInput) {
            window.MaposMoneyInput.attach('#pdvDescValor', {
                isPercent: function () { return $('#pdvDescTipo').val() === 'porcento'; }
            });
            window.MaposMoneyInput.attach('#pdvDescGlobValor', {
                isPercent: function () { return $('#pdvDescGlobTipo').val() === 'porcento'; }
            });
            $('#pdvDescGlobTipo').on('change', function () {
                window.MaposMoneyInput.switchMode('#pdvDescGlobValor', $(this).val());
                atualizarPreviewDescGlobModal();
            });
            if ($('#pdvComValor').length) {
                window.MaposMoneyInput.attach('#pdvComValor', {
                    isPercent: function () { return $('#pdvComTipo').val() === 'porcentagem'; }
                });
                $('#pdvComTipo').on('change', function () {
                    window.MaposMoneyInput.switchMode('#pdvComValor', $(this).val() === 'porcentagem' ? 'porcento' : 'real');
                });
            }
            window.MaposMoneyInput.bindDelegated('#pdvCartList', '.js-pdv-price-inp');
            $('#pdvDescTipo').on('change', function () {
                window.MaposMoneyInput.switchMode('#pdvDescValor', $(this).val());
                atualizarPreviewDescModal();
            });
        }

        // Eventos dos modais PDV com lock somente em hidden (GUIA §2.6)
        $('#modal-pdv-desconto-item, #modal-pdv-desconto-global, #modal-pdv-scanner, #modal-pdv-sucesso, #modal-pdv-recentes, #modal-pdv-salvar-aberta, #modal-pdv-config, #modal-pdv-instalar, #modal-pdv-atalhos').on('show shown', function () {
            $('html, body').addClass('pdv-modal-lock');
        }).on('hide', function () {
            if ($(this).is('#modal-pdv-recentes')) {
                fecharMenuDotsRecentes();
            }
            if ($(this).is('#modal-pdv-scanner')) {
                pararScannerCamera();
            }
        }).on('hidden', function () {
            if ($(this).is('#modal-pdv-scanner')) {
                pararScannerCamera();
            }
            if ($('.modal.in').not('.pdv-modal').length === 0 && $('.pdv-modal.in').length === 0) {
                $('html, body').removeClass('pdv-modal-lock');
            }
            if (!$(this).is('#modal-pdv-sucesso')) {
                setTimeout(function () { focusSearchIfDesktop(); }, 60);
            }
        });
        $('#pdvCfgFormatChoices').on('change', 'input[name="pdvCfgFormat"]', function () {
            $('#pdvCfgFormatChoices .pdv-status-option').removeClass('is-active');
            $(this).closest('.pdv-status-option').addClass('is-active');
        });
        $('#formPdvConfig').on('submit', function (e) {
            e.preventDefault();
            var $btn = $('#pdvBtnSalvarConfig');
            var autoPrint = $('#pdvCfgAutoPrint').is(':checked') ? '1' : '0';
            var printFormat = $('#pdvCfgFormatChoices input[name="pdvCfgFormat"]:checked').val() === 'a4' ? 'a4' : '80mm';
            $btn.prop('disabled', true);

            $.ajax({
                type: 'POST',
                url: CFG.urlSalvarConfig,
                data: {
                    auto_print: autoPrint,
                    print_format: printFormat
                },
                dataType: 'json'
            }).done(function (res) {
                if (res && res.csrf_token && typeof window.setCsrfTokenInAllForms === 'function') {
                    window.setCsrfTokenInAllForms(res.csrf_token);
                }
                if (res && res.result && res.prefs) {
                    state.prefs = {
                        auto_print: !!res.prefs.auto_print,
                        print_format: res.prefs.print_format === 'a4' ? 'a4' : '80mm'
                    };
                    atualizarIndicadorConfig();
                    $('#modal-pdv-config').modal('hide');
                    if (window.showMaposToast) window.showMaposToast(res.message || 'Preferências salvas!', 'success', 2000);
                } else {
                    Swal.fire({ type: 'error', title: 'Atenção', text: (res && res.messages) || 'Não foi possível salvar preferências.' });
                }
            }).fail(function () {
                Swal.fire({ type: 'error', title: 'Atenção', text: 'Erro ao salvar preferências do PDV.' });
            }).always(function () {
                $btn.prop('disabled', false);
            });
        });

        $('#pdvStatusChoices').on('change', 'input[name="pdvSalvarStatus"]', function () {
            $('#pdvStatusChoices .pdv-status-option').removeClass('is-active');
            $(this).closest('.pdv-status-option').addClass('is-active');
        });
        $('#formPdvSalvarAberta').on('submit', function (e) {
            e.preventDefault();
            var statusEscolhido = $('#pdvStatusChoices input[name="pdvSalvarStatus"]:checked').val() || 'Aberto';
            enviarSalvarAberta(statusEscolhido);
        });

        // Busca de produtos + fluxo Produto -> Quantidade -> Enter
        $('#pdv-busca-produto').on('input', function () {
            clearStagedProduct();
            var raw = $(this).val() || '';
            var parsed = parseBuscaMultiplicador(raw);
            clearTimeout(state.prodTimer);
            if (!parsed.termo) {
                closeProdDropdown();
                return;
            }
            state.prodTimer = setTimeout(function () {
                buscarProdutos(raw, false);
            }, 150);
        }).on('keydown', function (e) {
            var $dd = $('#pdv-prod-dropdown');
            var $opts = $dd.find('.pdv-prod-opt');
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                if ($dd.hasClass('open') && $opts.length) {
                    state.prodActiveIdx = (state.prodActiveIdx + 1) % $opts.length;
                    $opts.removeClass('is-active').eq(state.prodActiveIdx).addClass('is-active')[0].scrollIntoView({ block: 'nearest' });
                } else {
                    buscarProdutos($(this).val() || '', false);
                }
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                if ($dd.hasClass('open') && $opts.length) {
                    state.prodActiveIdx = state.prodActiveIdx <= 0 ? $opts.length - 1 : state.prodActiveIdx - 1;
                    $opts.removeClass('is-active').eq(state.prodActiveIdx).addClass('is-active')[0].scrollIntoView({ block: 'nearest' });
                }
            } else if (e.key === 'Enter') {
                e.preventDefault();
                var parsed = parseBuscaMultiplicador($(this).val() || '');
                if ($dd.hasClass('open') && state.prodResults.length > 0) {
                    var idx = state.prodActiveIdx >= 0 ? state.prodActiveIdx : 0;
                    stageProductForQty(state.prodResults[idx], parsed.hasMultiplier ? parsed.qtd : 1);
                    return;
                }
                if (state.stagedProduct) {
                    $('#pdv-qtd-rapida').focus().select();
                    return;
                }
                if (parsed.termo) {
                    buscarProdutos($(this).val(), true);
                }
            } else if (e.key === 'Escape' && $dd.hasClass('open')) {
                e.preventDefault();
                e.stopPropagation();
                closeProdDropdown();
            }
        });

        $('#pdv-qtd-rapida').on('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                e.stopPropagation();
                if (state.stagedProduct) {
                    confirmStagedProduct();
                    return;
                }
                var val = $('#pdv-busca-produto').val() || '';
                var parsed = parseBuscaMultiplicador(val);
                if ($('#pdv-prod-dropdown').hasClass('open') && state.prodResults.length > 0) {
                    var idx = state.prodActiveIdx >= 0 ? state.prodActiveIdx : 0;
                    stageProductForQty(state.prodResults[idx], parsed.hasMultiplier ? parsed.qtd : 1);
                } else if (parsed.termo) {
                    buscarProdutos(val, true);
                } else {
                    $('#pdv-busca-produto').focus();
                }
            } else if (e.key === 'Escape' && state.stagedProduct) {
                e.preventDefault();
                e.stopPropagation();
                clearStagedProduct();
                $('#pdv-busca-produto').val('').focus();
                $('#pdv-qtd-rapida').val('1');
            }
        });

        $('#pdvBtnAddFirst').on('click', function () {
            if (state.stagedProduct) {
                confirmStagedProduct();
                return;
            }
            var val = $('#pdv-busca-produto').val() || '';
            var parsed = parseBuscaMultiplicador(val);
            if ($('#pdv-prod-dropdown').hasClass('open') && state.prodResults.length > 0) {
                var idx = state.prodActiveIdx >= 0 ? state.prodActiveIdx : 0;
                stageProductForQty(state.prodResults[idx], parsed.hasMultiplier ? parsed.qtd : 1);
                return;
            }
            if (parsed.termo) {
                buscarProdutos(val, true);
            } else {
                $('#pdv-busca-produto').focus();
                buscarProdutos('', false);
            }
        });

        $(document).on('mousedown', '.js-pdv-opt-quick-add', function (e) {
            e.preventDefault();
            e.stopPropagation();
            var idx = parseInt($(this).attr('data-idx'), 10);
            var parsed = parseBuscaMultiplicador($('#pdv-busca-produto').val() || '');
            var qtd = parsed.hasMultiplier ? parsed.qtd : (parseFloat(String($('#pdv-qtd-rapida').val() || '1').replace(',', '.')) || 1);
            if (!isNaN(idx) && state.prodResults[idx]) {
                if (addProductToCart(state.prodResults[idx], qtd)) {
                    clearStagedProduct();
                    $('#pdv-busca-produto').val('');
                    $('#pdv-qtd-rapida').val('1');
                    closeProdDropdown();
                    focusSearchIfDesktop();
                }
            }
        });

        $(document).on('mousedown', '.pdv-prod-opt', function (e) {
            if ($(e.target).closest('.js-pdv-opt-quick-add').length) return;
            e.preventDefault();
            var idx = parseInt($(this).attr('data-idx'), 10);
            var parsed = parseBuscaMultiplicador($('#pdv-busca-produto').val() || '');
            if (!isNaN(idx) && state.prodResults[idx]) {
                stageProductForQty(state.prodResults[idx], parsed.hasMultiplier ? parsed.qtd : 1);
            }
        });

        $(document).on('mousedown.pdvOutside', function (e) {
            if (!$(e.target).closest('.pdv-search-wrap').length) {
                closeProdDropdown();
            }
            if (!$(e.target).closest('.pdv-cli-card').length) {
                closeCliPicker();
            }
            if (!$(e.target).closest('.pdv-top-menu-wrap').length) {
                setTopMenuOpen(false);
            }
        });

        // Troca de cliente no painel lateral
        $('#pdvBtnTrocarCliente').on('click', function () {
            if ($('#pdvCliPickerWrap').hasClass('open')) {
                closeCliPicker();
            } else {
                openCliPickerPdv();
            }
        });
        $('#pdvBtnResetCliente').on('click', function () {
            selectClientePdv({ id: cf.id || 0, nome: cf.nome || 'Consumidor Final' });
        });
        $('#pdvCliSearchInput').on('input', function () {
            var q = ($(this).val() || '').trim();
            clearTimeout(state.cliTimer);
            state.cliTimer = setTimeout(function () {
                if (state.cliXhr && state.cliXhr.readyState !== 4) {
                    state.cliXhr.abort();
                }
                var mySeq = ++state.cliSeq;
                state.cliXhr = $.ajax({
                    url: CFG.urlBuscarClientes,
                    type: 'GET',
                    dataType: 'json',
                    cache: false,
                    timeout: 15000,
                    data: { q: q, limit: 25, _: Date.now() }
                }).done(function (res) {
                    state.cliXhr = null;
                    if (mySeq !== state.cliSeq) return;
                    renderCliDropdownPdv((res && res.result && Array.isArray(res.clientes)) ? res.clientes : []);
                }).fail(function (xhr, status) {
                    if (state.cliXhr === xhr) state.cliXhr = null;
                    if (status === 'abort' || (xhr && xhr.status === 401)) return;
                    if (mySeq !== state.cliSeq) return;
                    $('#pdvCliDropdown').html('<div class="fat-cli-empty">Falha ao consultar clientes.</div>');
                });
            }, 160);
        });

        $(window).on('pageshow', function (e) {
            if (e.originalEvent && e.originalEvent.persisted) {
                clearTimeout(state.prodTimer);
                clearTimeout(state.cliTimer);
                if (state.prodXhr && state.prodXhr.readyState !== 4) state.prodXhr.abort();
                if (state.cliXhr && state.cliXhr.readyState !== 4) state.cliXhr.abort();
                state.prodXhr = null;
                state.cliXhr = null;
            }
        });
        $('#pdvCliDropdown').on('mousedown', '.fat-cli-item', function (e) {
            e.preventDefault();
            var idx = parseInt($(this).attr('data-idx'), 10);
            if (!isNaN(idx) && state.cliResults[idx]) {
                selectClientePdv(state.cliResults[idx]);
            }
        });

        $(document).on('mapos:clienteCadastrado', function (e, cliente, target) {
            state.cliCacheDefault = null;
            if (target === 'pdv' && cliente && cliente.id) {
                selectClientePdv(cliente);
            }
        });
        $(document).on('fat:clienteAlterado', function (e, cli) {
            if (cli && cli.nome) {
                state.cliente = {
                    id: Number(cli.id || 0),
                    nome: cli.nome,
                    sub: Number(cli.id) === Number(cf.id) ? 'Cliente padrão do caixa' : 'Alterado no faturamento'
                };
                renderCliente();
            }
        });

        // Arraste vertical com o mouse na lista de itens + ações do carrinho
        var cartDragActive = false;
        var cartDragMoved = false;
        var cartDragStartY = 0;
        var cartDragStartScroll = 0;

        $('#pdvCartList').on('mousedown', function (e) {
            if (e.button !== 0) return;
            if ($(e.target).closest('input, button, a, label, .pdv-qty-ctrl, .pdv-unit-field, .pdv-item-actions').length) return;
            if (this.scrollHeight <= this.clientHeight + 2) return;
            cartDragActive = true;
            cartDragMoved = false;
            cartDragStartY = e.clientY;
            cartDragStartScroll = this.scrollTop;
        });

        $(document).on('mousemove.pdvCartDrag', function (e) {
            if (!cartDragActive) return;
            var el = document.getElementById('pdvCartList');
            if (!el) return;
            var dy = e.clientY - cartDragStartY;
            if (!cartDragMoved && Math.abs(dy) > 5) {
                cartDragMoved = true;
                el.classList.add('is-dragging');
                if (window.getSelection) {
                    try { window.getSelection().removeAllRanges(); } catch (err) {}
                }
            }
            if (cartDragMoved) {
                e.preventDefault();
                el.scrollTop = cartDragStartScroll - dy;
            }
        }).on('mouseup.pdvCartDrag', function () {
            if (!cartDragActive) return;
            cartDragActive = false;
            var el = document.getElementById('pdvCartList');
            if (el) el.classList.remove('is-dragging');
            if (cartDragMoved) {
                setTimeout(function () { cartDragMoved = false; }, 0);
            }
        });

        $('#pdvCartList').on('click', '.pdv-cart-item', function (e) {
            if (cartDragMoved) {
                e.preventDefault();
                e.stopPropagation();
                return;
            }
            if ($(e.target).closest('button, input, label.pdv-unit-field').length) return;
            state.selectedIndex = parseInt($(this).attr('data-idx'), 10);
            $('#pdvCartList .pdv-cart-item').removeClass('is-selected').eq(state.selectedIndex).addClass('is-selected');
            persistDraft();
        }).on('click', '.js-pdv-qty-inc', function () {
            var idx = parseInt($(this).attr('data-idx'), 10);
            var it = state.cart[idx];
            if (!it) return;
            var novaQtd = r2(Number(it.quantidade) + 1);
            var estMaxInc = estoqueEfetivoItem(it.id, it.variacao_id, it.estoque);
            if (CFG.controlEstoque && !it.sempre_em_estoque && qtdReservadaNoCarrinho(it.id, it.variacao_id, idx) + novaQtd > estMaxInc) {
                if (window.showMaposToast) window.showMaposToast('Limite de estoque atingido (' + estMaxInc + ').', 'warning', 2000);
                return;
            }
            it.quantidade = novaQtd;
            state.selectedIndex = idx;
            renderCart();
        }).on('click', '.js-pdv-qty-dec', function () {
            var idx = parseInt($(this).attr('data-idx'), 10);
            var it = state.cart[idx];
            if (!it) return;
            if (Number(it.quantidade) <= 1) {
                state.cart.splice(idx, 1);
            } else {
                it.quantidade = r2(Number(it.quantidade) - 1);
                state.selectedIndex = idx;
            }
            renderCart();
        }).on('change', '.js-pdv-qty-inp', function () {
            var idx = parseInt($(this).attr('data-idx'), 10);
            var it = state.cart[idx];
            if (!it) return;
            var q = parseFloat(String($(this).val() || '').replace(',', '.'));
            if (isNaN(q) || q <= 0) {
                renderCart();
                return;
            }
            var estMaxInp = estoqueEfetivoItem(it.id, it.variacao_id, it.estoque);
            if (CFG.controlEstoque && !it.sempre_em_estoque && qtdReservadaNoCarrinho(it.id, it.variacao_id, idx) + q > estMaxInp) {
                if (window.showMaposToast) window.showMaposToast('Estoque disponível: ' + estMaxInp, 'warning', 2200);
                renderCart();
                return;
            }
            it.quantidade = r2(q);
            state.selectedIndex = idx;
            renderCart();
        }).on('keydown', '.js-pdv-qty-inp, .js-pdv-price-inp', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                $(this).trigger('blur');
                $('#pdv-busca-produto').focus();
            }
        }).on('blur', '.js-pdv-price-inp', function () {
            var idx = parseInt($(this).attr('data-idx'), 10);
            var it = state.cart[idx];
            if (!it) return;
            var novoPreco = Math.max(0, parseMoney($(this).val()));
            it.preco = r2(novoPreco);
            state.selectedIndex = idx;
            renderCart();
        }).on('click', '.js-pdv-desc-btn', function () {
            abrirModalDescontoItem(parseInt($(this).attr('data-idx'), 10));
        }).on('click', '.js-pdv-del-btn', function () {
            var idx = parseInt($(this).attr('data-idx'), 10);
            state.cart.splice(idx, 1);
            renderCart();
        });

        // Desconto do item
        $('#pdvDescValor').on('input', atualizarPreviewDescModal);
        $('#formPdvDescontoItem').on('submit', function (e) {
            e.preventDefault();
            if (!CFG.podeDesconto) return;
            var idx = parseInt($('#pdvDescIdx').val(), 10);
            var it = state.cart[idx];
            if (!it) return;
            var bruto = r2(it.preco * it.quantidade);
            var tipo = $('#pdvDescTipo').val() === 'porcento' ? 'porcento' : 'real';
            var val = Math.max(0, parseMoney($('#pdvDescValor').val()));
            if (tipo === 'porcento' && val > 100) val = 100;
            if (CFG.maxDescontoPct !== null && typeof CFG.maxDescontoPct !== 'undefined' && val > 0) {
                var pctEfetivo = tipo === 'porcento' ? val : (bruto > 0 ? (Math.min(bruto, val) / bruto) * 100 : 0);
                if (pctEfetivo > Number(CFG.maxDescontoPct) + 0.001) {
                    if (window.showMaposToast) {
                        window.showMaposToast('Desconto máximo permitido: ' + String(CFG.maxDescontoPct).replace('.', ',') + '%.', 'warning', 2600);
                    }
                    return;
                }
            }
            it.tipo_desconto = tipo;
            it.desconto = r2(val);
            $('#modal-pdv-desconto-item').modal('hide');
            renderCart();
        });
        $('#pdvBtnRemoverDescItem').on('click', function () {
            var idx = parseInt($('#pdvDescIdx').val(), 10);
            var it = state.cart[idx];
            if (!it) return;
            it.desconto = 0;
            it.tipo_desconto = 'real';
            $('#modal-pdv-desconto-item').modal('hide');
            renderCart();
        });

        $('#pdvDescGlobValor').on('input', atualizarPreviewDescGlobModal);
        $('#formPdvDescontoGlobal').on('submit', function (e) {
            e.preventDefault();
            if (!CFG.podeDesconto) return;
            var bruto = getCartTotals().brutoItens;
            var tipo = $('#pdvDescGlobTipo').val() === 'porcento' ? 'porcento' : 'real';
            var val = Math.max(0, parseMoney($('#pdvDescGlobValor').val()));
            if (tipo === 'porcento' && val > 100) val = 100;
            if (CFG.maxDescontoPct !== null && typeof CFG.maxDescontoPct !== 'undefined' && val > 0) {
                var pctEf = tipo === 'porcento' ? val : (bruto > 0 ? (Math.min(bruto, val) / bruto) * 100 : 0);
                if (pctEf > Number(CFG.maxDescontoPct) + 0.001) {
                    if (window.showMaposToast) {
                        window.showMaposToast('Desconto máximo permitido: ' + String(CFG.maxDescontoPct).replace('.', ',') + '%.', 'warning', 2600);
                    }
                    return;
                }
            }
            state.descontoGlobal = { tipo: tipo, valor: r2(val) };
            $('#modal-pdv-desconto-global').modal('hide');
            renderCart();
        });
        $('#pdvBtnRemoverDescGlobal').on('click', function () {
            state.descontoGlobal = { tipo: 'real', valor: 0 };
            $('#modal-pdv-desconto-global').modal('hide');
            renderCart();
        });

        // Botões principais
        $('#pdvBtnFaturar, #pdvMobileBtnFaturar').on('click', acaoFaturar);
        $('#pdvBtnNovaVenda, #pdvSucNovaBtn').on('click', acaoNovaVenda);
        $('#pdvBtnSalvarAberta').on('click', acaoSalvarAberta);

        // Barra inferior mobile + menu expansível
        $('#pdvFabToggle').on('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            var isOpen = $('#pdvMobileDock').hasClass('is-fab-open');
            setMobileFabOpen(!isOpen);
        });

        $(document).on('click.pdvFabOutside', function (e) {
            if ($('#pdvMobileDock').hasClass('is-fab-open') && !$(e.target).closest('#pdvMobileDock').length) {
                setMobileFabOpen(false);
            }
        });

        $(document).on('click', '.pdv-expand-item[data-pdv-fab-action]', function () {
            var action = $(this).attr('data-pdv-fab-action');
            setMobileFabOpen(false);
            if (action === 'descglobal') {
                abrirModalDescontoGlobal();
            } else if (action === 'salvar') {
                acaoSalvarAberta();
            } else if (action === 'limpar') {
                acaoNovaVenda();
            } else if (action === 'cliente') {
                setCtxDrawerOpen(true, 'cliente');
            } else if (action === 'recentes') {
                abrirUltimasVendas();
            } else if (action === 'config') {
                abrirModalConfig();
            }
        });

        /* Menu 3 pontinhos em Recentes (mesma lógica da página de Produtos) */
        $(document).on('click', '.btn-pdv-dots', function (e) {
            e.preventDefault();
            e.stopPropagation();
            var $btn = $(this);
            var vid = parseInt($btn.attr('data-venda-id'), 10) || 0;
            var venda = state.recentesMap[vid];
            if (!venda) return;

            var wasActive = $btn.hasClass('active');
            fecharMenuDotsRecentes();
            if (wasActive) return;

            var $menu = getRecentesDotsMenuEl();
            $menu.html(montarMenuDotsVenda(venda));
            $menu.css({ visibility: 'hidden', display: 'block', top: '-9999px', left: '-9999px' });
            var menuH = $menu.outerHeight() || 220;
            var menuW = $menu.outerWidth() || 198;
            $menu.css({ visibility: '', display: '' });

            var rect = this.getBoundingClientRect();
            var leftPos = Math.max(8, Math.min(window.innerWidth - menuW - 8, rect.right - menuW));
            var spaceBelow = window.innerHeight - rect.bottom - 8;
            var topPos = (spaceBelow >= menuH || rect.top < menuH + 8)
                ? Math.min(window.innerHeight - menuH - 8, rect.bottom + 4)
                : Math.max(8, rect.top - menuH - 4);

            $menu.css({ top: topPos + 'px', left: leftPos + 'px' }).addClass('open');
            $btn.addClass('active');
        });

        $(document).on('click', '#pdvRecentesDotsMenu .pdv-dots-item', function (e) {
            if ($(this).hasClass('is-disabled-action') || $(this).is(':disabled')) {
                e.preventDefault();
                e.stopPropagation();
                return false;
            }
            fecharMenuDotsRecentes();
        });

        $(document).on('click.pdvDotsOutside', function (e) {
            if (!$(e.target).closest('.pdv-dots-wrap, #pdvRecentesDotsMenu').length) {
                fecharMenuDotsRecentes();
            }
        });

        $(window).on('scroll resize', fecharMenuDotsRecentes);
        $('#modal-pdv-recentes .modal-body, #modal-pdv-recentes .table-responsive').on('scroll', fecharMenuDotsRecentes);

        $(document).on('click', '.js-pdv-editar-venda', function () {
            var vendaId = parseInt($(this).attr('data-venda-id'), 10) || 0;
            if (!vendaId) return;
            fecharMenuDotsRecentes();
            $('#modal-pdv-recentes').modal('hide');
            if (Number(state.editingVendaId) === vendaId) {
                if (window.showMaposToast) {
                    window.showMaposToast('Venda #' + vendaId + ' já está aberta para edição.', 'info', 2000);
                }
                return;
            }
            if (state.cart.length > 0 || state.editingVendaId > 0) {
                Swal.fire({
                    type: 'question',
                    title: 'Carregar Venda #' + vendaId + '?',
                    text: 'Os itens atualmente no caixa serão substituídos pelos desta venda.',
                    showCancelButton: true,
                    confirmButtonText: 'Sim, carregar venda',
                    cancelButtonText: 'Cancelar'
                }).then(function (r) {
                    if (r && (r.value || r.isConfirmed)) {
                        carregarVendaNoPdv(vendaId);
                    }
                });
                return;
            }
            carregarVendaNoPdv(vendaId);
        });

        $(document).on('click', '.js-pdv-excluir-venda', function () {
            var vendaId = parseInt($(this).attr('data-venda-id'), 10) || 0;
            if (!vendaId || !CFG.urlExcluirVenda) return;
            fecharMenuDotsRecentes();
            $('#modal-pdv-recentes').modal('hide');
            Swal.fire({
                type: 'warning',
                title: 'Excluir Venda #' + vendaId + '?',
                text: 'Esta ação remove a venda e devolve os produtos ao estoque.',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                confirmButtonText: 'Sim, excluir',
                cancelButtonText: 'Cancelar'
            }).then(function (r) {
                if (!r || !(r.value || r.isConfirmed)) {
                    abrirUltimasVendas();
                    return;
                }
                $.ajax({
                    type: 'POST',
                    url: CFG.urlExcluirVenda,
                    data: { venda_id: vendaId },
                    dataType: 'json'
                }).done(function (res) {
                    if (res && res.csrf_token && typeof window.setCsrfTokenInAllForms === 'function') {
                        window.setCsrfTokenInAllForms(res.csrf_token);
                    }
                    if (res && res.result) {
                        if (Number(state.editingVendaId) === vendaId) {
                            resetToCaixaLivre();
                        }
                        if (window.showMaposToast) {
                            window.showMaposToast(res.message || ('Venda #' + vendaId + ' excluída.'), 'success', 2200);
                        }
                        abrirUltimasVendas();
                    } else {
                        Swal.fire({ type: 'error', title: 'Atenção', text: (res && res.messages) || 'Não foi possível excluir a venda.' }).then(function () {
                            abrirUltimasVendas();
                        });
                    }
                }).fail(function (xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.messages) || 'Erro ao excluir venda.';
                    Swal.fire({ type: 'error', title: 'Atenção', text: msg }).then(function () {
                        abrirUltimasVendas();
                    });
                });
            });
        });

        var suppressNextEscKeyup = false;
        var suppressEscTimer = null;

        function armarBloqueioEscKeyup() {
            suppressNextEscKeyup = true;
            clearTimeout(suppressEscTimer);
            suppressEscTimer = setTimeout(function () {
                suppressNextEscKeyup = false;
            }, 350);
        }

        window.addEventListener('keyup', function (e) {
            if (suppressNextEscKeyup && (e.key === 'Escape' || (e.which || e.keyCode) === 27)) {
                suppressNextEscKeyup = false;
                clearTimeout(suppressEscTimer);
                e.stopImmediatePropagation();
                e.preventDefault();
            }
        }, true);

        function isSwalOpen() {
            return (window.Swal && typeof window.Swal.isVisible === 'function' && window.Swal.isVisible()) ||
                $('.swal2-container.swal2-shown').length > 0;
        }

        function dispararAtalho(key) {
            if (isSwalOpen()) {
                return;
            }

            if (window.MaposFaturarModal && window.MaposFaturarModal.isOpen()) {
                if (key === 'F3') {
                    window.MaposFaturarModal.submit();
                } else if (key === 'F6') {
                    window.MaposFaturarModal.openClienteList();
                } else if (key === 'ESC') {
                    if ($('#fat-cli-dropdown').hasClass('open')) {
                        armarBloqueioEscKeyup();
                        $('#fat-cli-dropdown').removeClass('open');
                    } else {
                        $('#modal-faturar').modal('hide');
                    }
                }
                return;
            }

            if ($('#modal-pdv-sucesso').hasClass('in')) {
                if (key === 'F2') {
                    acaoNovaVenda();
                } else if (key === 'ESC') {
                    $('#modal-pdv-sucesso').modal('hide');
                    resetToCaixaLivre();
                }
                return;
            }

            if ($('.modal.in').length > 0) {
                if (key === 'ESC') {
                    if ($('#modal-whatsapp-pedido').hasClass('in')) {
                        $('#modal-whatsapp-pedido').modal('hide');
                    } else if ($('#modalCadastroRapidoCliente').hasClass('in')) {
                        $('#modalCadastroRapidoCliente').modal('hide');
                    } else if ($('#modal-pdv-scanner').hasClass('in')) {
                        $('#modal-pdv-scanner').modal('hide');
                    } else if ($('#modal-pdv-desconto-global').hasClass('in')) {
                        $('#modal-pdv-desconto-global').modal('hide');
                    } else if ($('#modal-pdv-atalhos').hasClass('in')) {
                        $('#modal-pdv-atalhos').modal('hide');
                    } else if ($('#modal-pdv-instalar').hasClass('in')) {
                        $('#modal-pdv-instalar').modal('hide');
                    } else if ($('#modal-pdv-config').hasClass('in')) {
                        $('#modal-pdv-config').modal('hide');
                    } else if ($('#modal-pdv-salvar-aberta').hasClass('in')) {
                        $('#modal-pdv-salvar-aberta').modal('hide');
                    } else if ($('#modal-pdv-desconto-item').hasClass('in')) {
                        $('#modal-pdv-desconto-item').modal('hide');
                    } else if ($('#pdvRecentesDotsMenu').hasClass('open')) {
                        armarBloqueioEscKeyup();
                        fecharMenuDotsRecentes();
                    } else if ($('#modal-pdv-recentes').hasClass('in')) {
                        $('#modal-pdv-recentes').modal('hide');
                    } else {
                        $('.modal.in').last().modal('hide');
                    }
                }
                return;
            }

            if (key === 'F2') {
                acaoNovaVenda();
            } else if (key === 'F3') {
                acaoFaturar();
            } else if (key === 'F4') {
                $('#pdv-busca-produto').focus().select();
                buscarProdutos($('#pdv-busca-produto').val() || '', false);
            } else if (key === 'F6') {
                openCliPickerPdv();
            } else if (key === 'F7') {
                if (state.cart.length > 0) {
                    var idx = state.selectedIndex >= 0 ? state.selectedIndex : state.cart.length - 1;
                    var $qInp = $('#pdvCartList .js-pdv-qty-inp[data-idx="' + idx + '"]');
                    if ($qInp.length) {
                        $qInp.focus().select();
                        return;
                    }
                }
                $('#pdv-qtd-rapida').focus().select();
            } else if (key === 'F8') {
                abrirModalDescontoItem();
            } else if (key === 'F9') {
                acaoSalvarAberta();
            } else if (key === 'F10') {
                abrirUltimasVendas();
            } else if (key === 'ESC') {
                if ($('#pdvTopPopover').hasClass('open')) {
                    setTopMenuOpen(false);
                } else if ($('#pdvMobileDock').hasClass('is-fab-open')) {
                    setMobileFabOpen(false);
                } else if ($('#pdvCtxDrawer').hasClass('is-drawer-open')) {
                    setCtxDrawerOpen(false);
                } else if ($('#pdv-prod-dropdown').hasClass('open')) {
                    closeProdDropdown();
                } else if (state.stagedProduct) {
                    clearStagedProduct();
                    $('#pdv-busca-produto').val('');
                    $('#pdv-qtd-rapida').val('1');
                    focusSearchIfDesktop();
                } else if ($('#pdvCliPickerWrap').hasClass('open')) {
                    closeCliPicker();
                } else if (state.cart.length > 0 || state.editingVendaId > 0) {
                    acaoNovaVenda();
                }
            }
        }

        $(document).on('click', '#pdvBtnToggleComissaoAj', function () {
            var $p = $('#pdvComissaoAjPanel');
            if (!$p.length) return;
            if ($p.is(':visible')) {
                $p.hide();
            } else {
                $p.css('display', 'flex');
            }
        });
        $(document).on('change', '#pdvComPersChk', function () {
            var on = $(this).is(':checked');
            $('#pdvComTipo, #pdvComBase, #pdvComValor').prop('disabled', !on);
        });

        // Controle de Caixa por Turno (Etapa 4.1)
        var $cxModal = $('#pdvModalCaixa');
        if ($cxModal.length && $cxModal.parent()[0] !== document.body) {
            $cxModal.appendTo(document.body);
        }
        var caixaAtual = CFG.caixaAberto || null;
        var cxSubTab = 'mov';

        function syncTurnoBadge() {
            var $btn = $('#pdvBtnTurnoCaixa');
            if (!$btn.length) return;
            if (caixaAtual && caixaAtual.id) {
                $btn.removeClass('is-closed').addClass('is-open');
                $btn.find('i').attr('class', 'bx bx-lock-open-alt');
                $('#pdvBtnTurnoText').text('Caixa #' + caixaAtual.id);
            } else {
                $btn.removeClass('is-open').addClass('is-closed');
                $btn.find('i').attr('class', 'bx bx-lock-alt');
                $('#pdvBtnTurnoText').text('Abrir Caixa');
            }
        }

        function setCxBtnVisible($el, show) {
            $el.toggleClass('is-hidden', !show).css('display', show ? '' : 'none');
        }
        function renderCxModalState() {
            $('#pdvCxPaneResultado').hide();
            setCxBtnVisible($('#pdvCxBtnComp'), false);
            if (!caixaAtual || !caixaAtual.id) {
                $('#pdvCxModalTitle').text('Abrir Turno de Caixa');
                $('#pdvCxPaneAbrir').show();
                $('#pdvCxPaneAberto').hide();
                setCxBtnVisible($('#pdvCxBtnAbrir'), true);
                setCxBtnVisible($('#pdvCxBtnMov'), false);
                setCxBtnVisible($('#pdvCxBtnFechar'), false);
            } else {
                $('#pdvCxModalTitle').text('Caixa #' + caixaAtual.id + ' — Em aberto');
                $('#pdvCxPaneAbrir').hide();
                $('#pdvCxPaneAberto').show();
                setCxBtnVisible($('#pdvCxBtnAbrir'), false);
                $('#pdvCxOpenSummary').html(
                    '<span>Fundo: <strong>' + brl(caixaAtual.saldo_abertura) + '</strong></span>' +
                    '<span style="color:#15803d;">Supr.: <strong>+' + brl(caixaAtual.total_suprimentos) + '</strong></span>' +
                    '<span style="color:#dc2626;">Sangria: <strong>-' + brl(caixaAtual.total_sangrias) + '</strong></span>'
                );
                var movs = caixaAtual.movimentacoes || [];
                var $ml = $('#pdvCxMovList').empty();
                if (!movs.length) {
                    $ml.html('<div style="font-size:12px;color:#64748b;text-align:center;padding:8px;">Nenhuma movimentação ainda.</div>');
                } else {
                    movs.forEach(function (m) {
                        var cor = m.tipo === 'suprimento' ? '#15803d' : '#dc2626';
                        var sg = m.tipo === 'suprimento' ? '+' : '-';
                        $ml.append('<div class="pdv-cx-mov-row"><span><strong>' + esc(m.tipo.toUpperCase()) + '</strong> • ' + esc(m.motivo) + '</span><strong style="color:' + cor + ';">' + sg + ' ' + brl(m.valor) + '</strong></div>');
                    });
                }
                $('.pdv-cx-tab').removeClass('is-active');
                $('.pdv-cx-tab[data-cx-tab="' + cxSubTab + '"]').addClass('is-active');
                $('.pdv-cx-subpane').removeClass('is-active');
                $('.pdv-cx-subpane[data-cx-pane="' + cxSubTab + '"]').addClass('is-active');
                setCxBtnVisible($('#pdvCxBtnMov'), cxSubTab === 'mov');
                setCxBtnVisible($('#pdvCxBtnFechar'), cxSubTab === 'fechar');
            }
        }

        window.pdvAbrirModalCaixa = function () {
            fecharPopoversPdv();
            cxSubTab = 'mov';
            renderCxModalState();
            $cxModal.modal('show');
        };
        $(document).on('click', '#pdvBtnTurnoCaixa, .js-pdv-open-turno', window.pdvAbrirModalCaixa);
        $(document).on('click', '.pdv-cx-tab', function () {
            cxSubTab = $(this).attr('data-cx-tab') || 'mov';
            renderCxModalState();
        });
        $('#pdvCxBtnAbrir').on('click', function () {
            $.post(CFG.urlAbrirCaixa, {
                saldo_abertura: $('#pdvCxFundo').val(),
                conta_id: $('#pdvCxConta').val() || '',
                observacao: $('#pdvCxObsAbrir').val() || ''
            }, function (res) {
                if (res && res.csrf_token && window.setCsrfTokenInAllForms) window.setCsrfTokenInAllForms(res.csrf_token);
                if (res && res.result) {
                    caixaAtual = res.caixa;
                    syncTurnoBadge();
                    renderCxModalState();
                    if (window.showMaposToast) window.showMaposToast(res.messages, 'success', 2800);
                } else {
                    Swal.fire({ type: 'warning', title: 'Atenção', text: (res && res.messages) || 'Não foi possível abrir o caixa.' });
                }
            }, 'json');
        });
        $('#pdvCxBtnMov').on('click', function () {
            var motivo = ($('#pdvCxMovMotivo').val() || '').trim();
            if (motivo.length < 3) {
                Swal.fire({ type: 'warning', title: 'Motivo obrigatório', text: 'Descreva o motivo da sangria ou suprimento.' });
                return;
            }
            $.post(CFG.urlMovimentarCaixa, {
                tipo: $('#pdvCxMovTipo').val(),
                valor: $('#pdvCxMovValor').val(),
                forma_pgto: $('#pdvCxMovForma').val(),
                motivo: motivo
            }, function (res) {
                if (res && res.csrf_token && window.setCsrfTokenInAllForms) window.setCsrfTokenInAllForms(res.csrf_token);
                if (res && res.result) {
                    caixaAtual = res.caixa;
                    $('#pdvCxMovValor').val('');
                    $('#pdvCxMovMotivo').val('');
                    renderCxModalState();
                    if (window.showMaposToast) window.showMaposToast(res.messages, 'success', 2800);
                } else {
                    Swal.fire({ type: 'warning', title: 'Atenção', text: (res && res.messages) || 'Erro na movimentação.' });
                }
            }, 'json');
        });
        $('#pdvCxBtnFechar').on('click', function () {
            $.post(CFG.urlFecharCaixa, {
                contado_dinheiro: $('#pdvCntDinheiro').val(),
                contado_pix: $('#pdvCntPix').val(),
                contado_debito: $('#pdvCntDebito').val(),
                contado_credito: $('#pdvCntCredito').val(),
                contado_outros: $('#pdvCntOutros').val(),
                observacao: $('#pdvCxObsFechar').val() || ''
            }, function (res) {
                if (res && res.csrf_token && window.setCsrfTokenInAllForms) window.setCsrfTokenInAllForms(res.csrf_token);
                if (res && res.result && res.relatorio) {
                    var rel = res.relatorio;
                    caixaAtual = null;
                    syncTurnoBadge();
                    $('#pdvCxPaneAbrir, #pdvCxPaneAberto').hide();
                    setCxBtnVisible($('#pdvCxBtnAbrir'), false);
                    setCxBtnVisible($('#pdvCxBtnMov'), false);
                    setCxBtnVisible($('#pdvCxBtnFechar'), false);
                    var difTot = Number(rel.diferenca_total || 0);
                    var bTxt = difTot === 0 ? 'Sem divergência' : (difTot > 0 ? 'Sobra +' + brl(difTot) : 'Quebra ' + brl(difTot));
                    var rows = ['dinheiro', 'pix', 'debito', 'credito', 'outros'].map(function (k) {
                        return '<tr><td style="text-transform:capitalize;">' + k + '</td><td style="text-align:right;">' + brl((rel.esperado || {})[k] || 0) + '</td><td style="text-align:right;">' + brl((rel.contado || {})[k] || 0) + '</td><td style="text-align:right;font-weight:700;">' + brl((rel.diferenca || {})[k] || 0) + '</td></tr>';
                    }).join('');
                    $('#pdvCxResultContent').html(
                        '<div style="font-weight:800;font-size:15px;margin-bottom:8px;">Turno #' + rel.id + ' fechado — ' + bTxt + '</div>' +
                        '<table style="width:100%;border-collapse:collapse;font-size:12.5px;"><thead><tr><th style="text-align:left;padding:5px;border-bottom:1px solid #cbd5e1;">Forma</th><th style="text-align:right;padding:5px;border-bottom:1px solid #cbd5e1;">Esperado</th><th style="text-align:right;padding:5px;border-bottom:1px solid #cbd5e1;">Contado</th><th style="text-align:right;padding:5px;border-bottom:1px solid #cbd5e1;">Dif.</th></tr></thead><tbody>' + rows + '</tbody></table>'
                    );
                    $('#pdvCxPaneResultado').show();
                    if (res.url_comprovante) setCxBtnVisible($('#pdvCxBtnComp').attr('href', res.url_comprovante), true);
                    $('#pdvCxModalTitle').text('Resultado da Conferência');
                } else {
                    Swal.fire({ type: 'warning', title: 'Atenção', text: (res && res.messages) || 'Erro ao fechar caixa.' });
                }
            }, 'json');
        });
        syncTurnoBadge();

        // Atalhos globais exclusivos dentro do Frente de Caixa
        $(document).on('keydown.pdvShortcuts', function (e) {
            var code = e.which || e.keyCode;
            var map = {
                113: 'F2',
                114: 'F3',
                115: 'F4',
                117: 'F6',
                118: 'F7',
                119: 'F8',
                120: 'F9',
                121: 'F10',
                27: 'ESC'
            };
            var mapped = map[code];
            if (mapped) {
                if (isSwalOpen()) {
                    return;
                }
                e.preventDefault();
                e.stopPropagation();
                dispararAtalho(mapped);
            }
        });
    });
})(jQuery);
