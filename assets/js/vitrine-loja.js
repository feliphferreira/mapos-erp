(function (window, document) {
    'use strict';

    var cfg = window.VitrineLojaCfg || {};
    var STORAGE_KEY = 'mapos_vitrine_sacola_' + (cfg.storeKey || 'loja');

    function getBag() {
        try {
            var raw = localStorage.getItem(STORAGE_KEY);
            var arr = raw ? JSON.parse(raw) : [];
            return Array.isArray(arr) ? arr : [];
        } catch (e) {
            return [];
        }
    }

    function saveBag(items) {
        try {
            localStorage.setItem(STORAGE_KEY, JSON.stringify(items));
        } catch (e) {}
        renderBag();
    }

    function fmtMoney(val) {
        return 'R$ ' + Number(val || 0).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function esc(s) {
        return String(s || '').replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    function getCsrfField() {
        var tn = document.querySelector('meta[name="csrf-token-name"]');
        var hv = document.querySelector('meta[name="csrf-hash"]');
        if (tn && hv) {
            return { name: tn.getAttribute('content'), value: hv.getAttribute('content') };
        }
        return null;
    }

    function openBag() {
        var d = document.getElementById('vitBagDrawer');
        var b = document.getElementById('vitBagBackdrop');
        if (d) d.classList.add('open');
        if (b) b.classList.add('open');
    }

    function closeBag() {
        var d = document.getElementById('vitBagDrawer');
        var b = document.getElementById('vitBagBackdrop');
        if (d) d.classList.remove('open');
        if (b) b.classList.remove('open');
    }

    function renderBag() {
        var items = getBag();
        var countEl = document.getElementById('vitBagCountBadge');
        var totalQty = 0;
        var totalVal = 0;
        var hasSobConsulta = false;

        items.forEach(function (it) {
            var q = parseInt(it.qtd || 1, 10) || 1;
            totalQty += q;
            if (it.sob_consulta) hasSobConsulta = true;
            else totalVal += (parseFloat(it.preco || 0) * q);
        });

        if (countEl) countEl.textContent = String(totalQty);

        var body = document.getElementById('vitBagBody');
        var totalEl = document.getElementById('vitBagTotalTxt');
        var showPrice = cfg.mostrarPreco !== false;
        if (totalEl) {
            totalEl.textContent = (!showPrice || (hasSobConsulta && totalVal <= 0))
                ? 'Sob consulta'
                : (fmtMoney(totalVal) + (hasSobConsulta ? ' + sob consulta' : ''));
        }
        if (!body) return;

        if (!items.length) {
            body.innerHTML = '<div style="text-align:center; padding:32px 12px; opacity:.7;">Sua sacola está vazia. Adicione produtos ou serviços para enviar o pedido pelo WhatsApp.</div>';
            return;
        }

        body.innerHTML = items.map(function (it, idx) {
            var q = parseInt(it.qtd || 1, 10) || 1;
            var priceStr = (!showPrice || it.sob_consulta) ? 'Sob consulta' : fmtMoney(parseFloat(it.preco || 0) * q);
            return '<div class="vit-bag-row">'
                + (it.img ? '<img src="' + esc(it.img) + '" alt="">' : '')
                + '<div style="flex:1 1 auto; min-width:0;">'
                + '<div style="font-weight:700; font-size:13.5px; word-break:break-word;">' + esc(it.nome) + '</div>'
                + (it.variacao_nome ? '<div style="font-size:11.5px; opacity:.75;">Opção: ' + esc(it.variacao_nome) + '</div>' : '')
                + (showPrice ? '<div style="font-size:12.5px; font-weight:800; color:var(--vit-primary);">' + priceStr + '</div>' : '')
                + '</div>'
                + '<div style="display:flex; align-items:center; gap:5px;">'
                + '<button type="button" class="vit-icon-btn" style="height:28px; padding:0 8px;" data-bag-dec="' + idx + '">-</button>'
                + '<strong style="font-size:13px; min-width:18px; text-align:center;">' + q + '</strong>'
                + '<button type="button" class="vit-icon-btn" style="height:28px; padding:0 8px;" data-bag-inc="' + idx + '">+</button>'
                + '<button type="button" class="vit-icon-btn" style="height:28px; padding:0 8px; color:#dc2626;" data-bag-rm="' + idx + '" title="Remover">&times;</button>'
                + '</div>'
                + '</div>';
        }).join('');
    }

    function addItemToBag(item, openDrawer) {
        var items = getBag();
        var found = -1;
        for (var i = 0; i < items.length; i++) {
            if (items[i].tipo === item.tipo && String(items[i].id) === String(item.id) && String(items[i].variacao_id || 0) === String(item.variacao_id || 0)) {
                found = i;
                break;
            }
        }
        if (found >= 0) {
            items[found].qtd = (parseInt(items[found].qtd || 1, 10) || 1) + (parseInt(item.qtd || 1, 10) || 1);
        } else {
            items.push({
                tipo: item.tipo || 'produto',
                id: parseInt(item.id, 10),
                nome: item.nome || '',
                variacao_id: parseInt(item.variacao_id || 0, 10) || 0,
                variacao_nome: item.variacao_nome || '',
                preco: parseFloat(item.preco || 0),
                sob_consulta: !!item.sob_consulta,
                img: item.img || '',
                qtd: parseInt(item.qtd || 1, 10) || 1
            });
        }
        saveBag(items);
        if (openDrawer) openBag();
    }

    function sendOrderViaBackendOrDirect(items, clienteNome, clienteWhats, clienteObs, btnEl) {
        if (!items || !items.length) return;

        if (!cfg.registrarOrcamento || !cfg.endpointPedido) {
            var showPriceDir = cfg.mostrarPreco !== false;
            var lines = items.map(function (it) {
                var q = parseInt(it.qtd || 1, 10) || 1;
                var p = (!showPriceDir || it.sob_consulta) ? 'Sob consulta' : fmtMoney(parseFloat(it.preco || 0) * q);
                return '• ' + q + 'x ' + it.nome + (it.variacao_nome ? ' [' + it.variacao_nome + ']' : '') + (showPriceDir ? (' → ' + p) : '');
            });
            var text = 'Olá! Segue meu pedido da vitrine *' + (cfg.nomeLoja || '') + '*:\n' + lines.join('\n');
            if (clienteNome || clienteWhats) {
                text += '\n• Cliente: ' + (clienteNome || '') + (clienteWhats ? ' (' + clienteWhats + ')' : '');
            }
            if (clienteObs) text += '\n• Obs.: ' + clienteObs;
            var qStr = '?text=' + encodeURIComponent(text) + (cfg.whatsapp ? '&phone=' + encodeURIComponent(cfg.whatsapp) : '');
            window.open('https://api.whatsapp.com/send' + qStr, '_blank', 'noopener');
            return;
        }

        if (btnEl) btnEl.disabled = true;
        var fd = new FormData();
        fd.append('cliente_nome', clienteNome || '');
        fd.append('cliente_whatsapp', clienteWhats || '');
        fd.append('cliente_obs', clienteObs || '');
        fd.append('empresa_site', '');
        fd.append('itens_json', JSON.stringify(items));
        var csrf = getCsrfField();
        if (csrf) fd.append(csrf.name, csrf.value);

        fetch(cfg.endpointPedido, { method: 'POST', body: fd })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (res && res.MAPOS_TOKEN) {
                    var hv = document.querySelector('meta[name="csrf-hash"]');
                    if (hv) hv.setAttribute('content', res.MAPOS_TOKEN);
                }
                if (res && res.result && res.whatsapp_url) {
                    window.open(res.whatsapp_url, '_blank', 'noopener');
                } else {
                    alert((res && res.message) || 'Não foi possível registrar o pedido.');
                }
            })
            .catch(function () {
                alert('Erro de comunicação ao registrar pedido.');
            })
            .finally(function () {
                if (btnEl) btnEl.disabled = false;
            });
    }

    document.addEventListener('DOMContentLoaded', function () {
        renderBag();

        // Arraste horizontal no menu (pílulas de categoria usam MaposScrollHint)
        document.querySelectorAll('.vit-mobile-nav-strip, .vit-nav-links').forEach(function (track) {
            var down = false, sx = 0, ss = 0, moved = false;
            track.addEventListener('mousedown', function (e) {
                down = true; moved = false; sx = e.pageX - track.offsetLeft; ss = track.scrollLeft;
            });
            window.addEventListener('mouseup', function () { down = false; });
            track.addEventListener('mousemove', function (e) {
                if (!down) return;
                var x = e.pageX - track.offsetLeft;
                if (Math.abs(x - sx) > 5) {
                    moved = true;
                    track.scrollLeft = ss - (x - sx);
                }
            });
            track.addEventListener('click', function (e) {
                if (moved) { e.preventDefault(); e.stopPropagation(); moved = false; }
            }, true);
        });

        // Motor unificado de busca em tempo real, pílulas de categoria, limpar filtros e paginação AJAX
        // (zero pesquisa fantasma, zero atraso extra com _live=1 e zero resquícios de busca anterior)
        function createLiveSearchEngine(opts) {
            var form = document.getElementById(opts.formId);
            var wrap = document.getElementById(opts.resultsId);
            if (!form || !wrap || typeof window.fetch !== 'function') return null;

            var qInput = form.querySelector('[name="q"]');
            var sortSel = form.querySelector('[name="ordem"]');
            var minInp = form.querySelector('[name="min"]');
            var maxInp = form.querySelector('[name="max"]');
            var estChk = form.querySelector('[name="estoque"]');
            var tipoInp = form.querySelector('[name="tipo"]');
            var catInp = form.querySelector('[name="cat"]');
            var clearBtn = document.getElementById(opts.clearBtnId || '');
            var hideOnFilter = !!opts.hideOnFilter;
            var scrollTargetId = opts.scrollTargetId || opts.resultsId;
            var paginationSel = opts.paginationSel || '';

            var state = {
                timer: null,
                controller: null,
                seq: 0,
                lastUrl: canonicalizeUrl(window.location.href),
                inFlightUrl: ''
            };

            function getBaseUrl() {
                var act = form.getAttribute('action') || window.location.pathname;
                return act.split('?')[0].split('#')[0];
            }

            function canonicalizeUrl(rawUrl) {
                try {
                    var u = new URL(rawUrl, window.location.origin);
                    u.searchParams.delete('_live');
                    u.hash = '';
                    var entries = Array.from(u.searchParams.entries()).sort(function (a, b) {
                        return a[0] === b[0] ? a[1].localeCompare(b[1]) : a[0].localeCompare(b[0]);
                    });
                    var cleanParams = new URLSearchParams();
                    entries.forEach(function (kv) {
                        if (kv[1] !== '') cleanParams.append(kv[0], kv[1]);
                    });
                    var qs = cleanParams.toString();
                    return u.pathname + (qs ? '?' + qs : '');
                } catch (e) {
                    return String(rawUrl || '').split('#')[0];
                }
            }

            function buildUrl(overridePg) {
                var params = new URLSearchParams();
                if (tipoInp && tipoInp.value.trim() && tipoInp.value.trim() !== 'todos') {
                    params.set('tipo', tipoInp.value.trim());
                }
                if (catInp && catInp.value.trim()) {
                    params.set('cat', catInp.value.trim());
                }
                if (qInput && qInput.value.trim()) {
                    params.set('q', qInput.value.trim());
                }
                if (sortSel && sortSel.value.trim() && sortSel.value.trim() !== 'destaque') {
                    params.set('ordem', sortSel.value.trim());
                }
                if (minInp && minInp.value.trim()) {
                    params.set('min', minInp.value.trim());
                }
                if (maxInp && maxInp.value.trim()) {
                    params.set('max', maxInp.value.trim());
                }
                if (estChk && estChk.checked) {
                    params.set('estoque', '1');
                }
                if (overridePg && overridePg > 1) {
                    params.set('pg', String(overridePg));
                }
                var qs = params.toString();
                return getBaseUrl() + (qs ? '?' + qs : '');
            }

            function hasActiveFilter() {
                return !!((qInput && qInput.value.trim())
                    || (minInp && minInp.value.trim())
                    || (maxInp && maxInp.value.trim())
                    || (estChk && estChk.checked)
                    || (sortSel && sortSel.value !== 'destaque')
                    || (catInp && catInp.value.trim())
                    || (tipoInp && tipoInp.value.trim() && tipoInp.value.trim() !== 'todos' && opts.defaultTipo !== tipoInp.value.trim()));
            }

            function syncUiFlagsAndPills() {
                var activeFilter = hasActiveFilter();
                if (clearBtn) clearBtn.style.display = activeFilter ? '' : 'none';
                if (hideOnFilter) {
                    document.querySelectorAll('[data-vit-hide-on-filter="1"]').forEach(function (sec) {
                        sec.style.display = activeFilter ? 'none' : '';
                    });
                }

                // Sincroniza href e estado ativo de todas as pílulas de categoria (sem resquícios de busca anterior!)
                var basePath = '';
                try { basePath = new URL(getBaseUrl(), window.location.origin).pathname; } catch (e) { basePath = window.location.pathname; }
                var curCat = catInp ? catInp.value.trim() : '';
                var curTipo = tipoInp ? (tipoInp.value.trim() || 'todos') : 'todos';

                document.querySelectorAll('.vit-pills-bar .vit-cat-pill').forEach(function (pill) {
                    var href = pill.getAttribute('href') || '';
                    if (!href) return;
                    var u;
                    try { u = new URL(href, window.location.origin); } catch (e) { return; }
                    if (u.pathname !== basePath) return; // deixa link externo (/loja/servicos) intacto

                    var pillCat = u.searchParams.get('cat') || '';
                    var pillTipo = u.searchParams.get('tipo') || 'todos';
                    var nextParams = new URLSearchParams();
                    if (pillTipo !== 'todos') nextParams.set('tipo', pillTipo);
                    if (pillCat) nextParams.set('cat', pillCat);
                    if (qInput && qInput.value.trim()) nextParams.set('q', qInput.value.trim());
                    if (sortSel && sortSel.value && sortSel.value !== 'destaque') nextParams.set('ordem', sortSel.value);
                    if (minInp && minInp.value.trim()) nextParams.set('min', minInp.value.trim());
                    if (maxInp && maxInp.value.trim()) nextParams.set('max', maxInp.value.trim());
                    if (estChk && estChk.checked) nextParams.set('estoque', '1');
                    var nqs = nextParams.toString();
                    pill.setAttribute('href', getBaseUrl() + (nqs ? '?' + nqs : ''));

                    var isMatch = (pillCat === curCat) && (pillCat !== '' || pillTipo === curTipo);
                    pill.classList.toggle('is-active', isMatch);
                });
            }

            function syncFormFromLocation() {
                try {
                    var params = new URLSearchParams(window.location.search);
                    if (qInput) qInput.value = params.get('q') || '';
                    if (catInp) catInp.value = params.get('cat') || '';
                    if (tipoInp) tipoInp.value = params.get('tipo') || opts.defaultTipo || 'todos';
                    if (sortSel) sortSel.value = params.get('ordem') || 'destaque';
                    if (minInp) minInp.value = params.get('min') || '';
                    if (maxInp) maxInp.value = params.get('max') || '';
                    if (estChk) estChk.checked = params.get('estoque') === '1';
                    syncUiFlagsAndPills();
                } catch (e) {}
            }

            function executeFetch(targetUrl, pushHist, scrollToTop, force) {
                var cleanUrl = targetUrl.split('#')[0];
                var canon = canonicalizeUrl(cleanUrl);
                if (!force && (canon === state.lastUrl || canon === state.inFlightUrl)) {
                    syncUiFlagsAndPills();
                    return;
                }

                if (state.timer) {
                    clearTimeout(state.timer);
                    state.timer = null;
                }
                if (state.controller && typeof state.controller.abort === 'function') {
                    state.controller.abort();
                }

                syncUiFlagsAndPills();
                var fetchUrl = cleanUrl + (cleanUrl.indexOf('?') !== -1 ? '&' : '?') + '_live=1';
                var controller = typeof AbortController !== 'undefined' ? new AbortController() : null;
                state.controller = controller;
                state.inFlightUrl = canon;
                var mySeq = ++state.seq;
                var timeoutId = controller ? setTimeout(function () { controller.abort(); }, 12000) : null;
                wrap.classList.add('is-loading');

                fetch(fetchUrl, {
                    method: 'GET',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    cache: 'no-store',
                    signal: controller ? controller.signal : undefined
                })
                    .then(function (resp) { return resp.text(); })
                    .then(function (html) {
                        if (mySeq !== state.seq) return;
                        var doc = new DOMParser().parseFromString(html, 'text/html');
                        var nextWrap = doc.getElementById(opts.resultsId);
                        if (nextWrap) {
                            wrap.innerHTML = nextWrap.innerHTML;
                            if (window.MaposScrollHint && typeof window.MaposScrollHint.initAll === 'function') {
                                window.MaposScrollHint.initAll(wrap);
                            }
                        }
                        state.lastUrl = canon;
                        state.inFlightUrl = '';
                        if (window.history) {
                            if (pushHist && window.history.pushState) {
                                window.history.pushState(null, '', targetUrl);
                            } else if (window.history.replaceState) {
                                window.history.replaceState(null, '', cleanUrl);
                            }
                        }
                        if (scrollToTop) {
                            var sEl = document.getElementById(scrollTargetId) || wrap;
                            if (sEl && sEl.scrollIntoView) {
                                sEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
                            }
                        }
                    })
                    .catch(function (err) {
                        if (err && err.name === 'AbortError') return;
                        if (mySeq === state.seq) state.inFlightUrl = '';
                    })
                    .finally(function () {
                        if (timeoutId) clearTimeout(timeoutId);
                        if (mySeq === state.seq) {
                            state.controller = null;
                            state.inFlightUrl = '';
                            wrap.classList.remove('is-loading');
                        }
                    });
            }

            function scheduleFetch(delayMs) {
                if (state.timer) clearTimeout(state.timer);
                state.timer = setTimeout(function () {
                    state.timer = null;
                    executeFetch(buildUrl(1), false, false, false);
                }, delayMs);
            }

            form.addEventListener('submit', function (e) {
                e.preventDefault();
                executeFetch(buildUrl(1), false, false, false);
            });

            [qInput, minInp, maxInp].forEach(function (inp) {
                if (!inp) return;
                inp.addEventListener('input', function () {
                    var val = (inp.value || '').trim();
                    if (val === '') {
                        if (state.timer) clearTimeout(state.timer);
                        executeFetch(buildUrl(1), false, false, false);
                    } else {
                        scheduleFetch(280);
                    }
                });
            });

            if (qInput) {
                qInput.addEventListener('keydown', function (e) {
                    if (e.key === 'Escape' && qInput.value !== '') {
                        qInput.value = '';
                        if (state.timer) clearTimeout(state.timer);
                        executeFetch(buildUrl(1), false, false, false);
                    }
                });
            }

            [sortSel, estChk].forEach(function (ctrl) {
                if (!ctrl) return;
                ctrl.addEventListener('change', function () {
                    if (state.timer) clearTimeout(state.timer);
                    executeFetch(buildUrl(1), false, false, false);
                });
            });

            if (clearBtn) {
                clearBtn.addEventListener('click', function (e) {
                    if (!clearBtn.hasAttribute('data-clear-live')) return;
                    e.preventDefault();
                    if (qInput) qInput.value = '';
                    if (minInp) minInp.value = '';
                    if (maxInp) maxInp.value = '';
                    if (estChk) estChk.checked = false;
                    if (sortSel) sortSel.value = 'destaque';
                    if (catInp) catInp.value = '';
                    if (tipoInp) tipoInp.value = opts.defaultTipo || 'todos';
                    executeFetch(getBaseUrl(), true, false, true);
                });
            }

            // Clique nas pílulas de categoria dentro do mesmo pathname sem reload e sem resquício
            document.addEventListener('click', function (ev) {
                var pill = ev.target.closest ? ev.target.closest('.vit-pills-bar .vit-cat-pill') : null;
                if (!pill) return;
                var href = pill.getAttribute('href') || '';
                if (!href) return;
                var u, basePath;
                try {
                    u = new URL(href, window.location.origin);
                    basePath = new URL(getBaseUrl(), window.location.origin).pathname;
                } catch (e) { return; }
                if (u.pathname !== basePath) return; // ex.: link dedicado /loja/servicos segue normal
                ev.preventDefault();
                if (catInp) catInp.value = u.searchParams.get('cat') || '';
                if (tipoInp) tipoInp.value = u.searchParams.get('tipo') || opts.defaultTipo || 'todos';
                executeFetch(buildUrl(1), true, false, false);
            });

            // Paginação unificada no MESMO AbortController/seq da busca (zero corrida!)
            if (paginationSel) {
                document.addEventListener('click', function (ev) {
                    var pgLink = ev.target.closest ? ev.target.closest(paginationSel) : null;
                    if (!pgLink) return;
                    var href = pgLink.getAttribute('href');
                    if (!href) return;
                    ev.preventDefault();
                    executeFetch(href, true, true, true);
                });
            }

            window.addEventListener('popstate', function () {
                syncFormFromLocation();
                executeFetch(window.location.href, false, false, true);
            });
            window.addEventListener('pageshow', function (ev) {
                if (ev.persisted) {
                    syncFormFromLocation();
                }
            });

            syncUiFlagsAndPills();
            return { executeFetch: executeFetch, sync: syncUiFlagsAndPills };
        }

        var catalogEngine = createLiveSearchEngine({
            formId: 'vitSearchForm',
            resultsId: 'vitCatalogResults',
            clearBtnId: 'vitClearFiltersLink',
            hideOnFilter: true,
            scrollTargetId: 'catalogo',
            paginationSel: '.vit-page-link',
            defaultTipo: 'todos'
        });
        var dedServEngine = createLiveSearchEngine({
            formId: 'vitDedServSearchForm',
            resultsId: 'vitDedicatedServicesResults',
            clearBtnId: 'vitDedServClearLink',
            hideOnFilter: false,
            scrollTargetId: 'vitDedicatedServicesResults',
            paginationSel: '.vit-ded-serv-page-link',
            defaultTipo: 'servicos'
        });
        var resultsWrap = document.getElementById('vitCatalogResults');
        var searchForm = document.getElementById('vitSearchForm');

        var btnOpenBag = document.getElementById('vitOpenBagBtn');
        var btnCloseBag = document.getElementById('vitCloseBagBtn');
        var bagBackdrop = document.getElementById('vitBagBackdrop');
        if (btnOpenBag) btnOpenBag.addEventListener('click', openBag);
        if (btnCloseBag) btnCloseBag.addEventListener('click', closeBag);
        if (bagBackdrop) bagBackdrop.addEventListener('click', closeBag);

        document.addEventListener('click', function (e) {
            var addBtn = e.target.closest('[data-vit-add]');
            if (addBtn) {
                e.preventDefault();
                var itemJson = addBtn.getAttribute('data-vit-add');
                try {
                    addItemToBag(JSON.parse(itemJson), true);
                } catch (err) {}
                return;
            }

            var buyBtn = e.target.closest('[data-vit-buy]');
            if (buyBtn) {
                e.preventDefault();
                try {
                    var oneItem = JSON.parse(buyBtn.getAttribute('data-vit-buy'));
                    sendOrderViaBackendOrDirect([oneItem], '', '', '', buyBtn);
                } catch (err2) {}
                return;
            }

            var decBtn = e.target.closest('[data-bag-dec]');
            if (decBtn) {
                var idxD = parseInt(decBtn.getAttribute('data-bag-dec'), 10);
                var arrD = getBag();
                if (arrD[idxD]) {
                    arrD[idxD].qtd = Math.max(1, (parseInt(arrD[idxD].qtd || 1, 10) || 1) - 1);
                    saveBag(arrD);
                }
                return;
            }

            var incBtn = e.target.closest('[data-bag-inc]');
            if (incBtn) {
                var idxI = parseInt(incBtn.getAttribute('data-bag-inc'), 10);
                var arrI = getBag();
                if (arrI[idxI]) {
                    arrI[idxI].qtd = (parseInt(arrI[idxI].qtd || 1, 10) || 1) + 1;
                    saveBag(arrI);
                }
                return;
            }

            var rmBtn = e.target.closest('[data-bag-rm]');
            if (rmBtn) {
                var idxR = parseInt(rmBtn.getAttribute('data-bag-rm'), 10);
                var arrR = getBag();
                arrR.splice(idxR, 1);
                saveBag(arrR);
            }
        });

        var sendBagBtn = document.getElementById('vitBagSendBtn');
        if (sendBagBtn) {
            sendBagBtn.addEventListener('click', function () {
                var items = getBag();
                var nome = (document.getElementById('vitBagNome') || {}).value || '';
                var whats = (document.getElementById('vitBagWhats') || {}).value || '';
                var obs = (document.getElementById('vitBagObs') || {}).value || '';
                sendOrderViaBackendOrDirect(items, nome, whats, obs, sendBagBtn);
            });
        }

        // Galeria de miniaturas na página do produto
        document.querySelectorAll('.vit-thumb-item').forEach(function (thumb) {
            thumb.addEventListener('click', function () {
                var mainImg = document.getElementById('vitDetailMainImg');
                if (mainImg) mainImg.src = this.getAttribute('data-img');
                document.querySelectorAll('.vit-thumb-item').forEach(function (t) { t.classList.remove('is-active'); });
                this.classList.add('is-active');
            });
        });

        // Seleção de variações por minipílulas nos cards do catálogo
        document.addEventListener('click', function (ev) {
            var pill = ev.target.closest ? ev.target.closest('.vit-card-var-pill') : null;
            if (!pill) return;
            ev.preventDefault();
            var card = pill.closest('.vit-item-card');
            if (!card) return;

            card.querySelectorAll('.vit-card-var-pill').forEach(function (x) {
                var active = (x === pill);
                x.classList.toggle('is-active', active);
                x.setAttribute('aria-selected', active ? 'true' : 'false');
            });
            var track = pill.closest ? pill.closest('.vit-card-vars-track') : null;
            if (track && typeof track.scrollTo === 'function') {
                var targetLeft = pill.offsetLeft - Math.max(0, (track.clientWidth - pill.offsetWidth) / 2);
                try { track.scrollTo({ left: Math.max(0, targetLeft), behavior: 'smooth' }); } catch (e) { track.scrollLeft = Math.max(0, targetLeft); }
            }

            var preco = parseFloat(pill.getAttribute('data-preco') || '0');
            var varId = parseInt(pill.getAttribute('data-var-id') || '0', 10) || 0;
            var varNome = pill.getAttribute('data-var-nome') || '';
            var ctrlEst = pill.getAttribute('data-controla-estoque');
            var qtdEst = parseInt(pill.getAttribute('data-estoque') || '0', 10) || 0;
            var varImg = pill.getAttribute('data-img') || '';

            var imgWrap = card.querySelector('.vit-card-img-wrap');
            if (imgWrap) {
                var defaultImg = imgWrap.getAttribute('data-default-img') || '';
                var targetImg = varImg || defaultImg;
                if (targetImg) {
                    var imgEl = imgWrap.querySelector('img');
                    if (!imgEl) {
                        var noImg = imgWrap.querySelector('.vit-card-no-img');
                        if (noImg) noImg.remove();
                        imgEl = document.createElement('img');
                        imgEl.loading = 'lazy';
                        imgEl.alt = (card.querySelector('.vit-card-title') || {}).textContent || '';
                        imgWrap.appendChild(imgEl);
                    }
                    if (imgEl.getAttribute('src') !== targetImg) {
                        imgEl.classList.add('is-img-swapping');
                        imgEl.onload = function () { imgEl.classList.remove('is-img-swapping'); };
                        imgEl.onerror = function () { imgEl.classList.remove('is-img-swapping'); };
                        imgEl.setAttribute('src', targetImg);
                        setTimeout(function () { imgEl.classList.remove('is-img-swapping'); }, 260);
                    }
                }
            }

            var priceEl = card.querySelector('.vit-price-now');
            if (priceEl && !priceEl.getAttribute('data-sob-consulta') && preco > 0 && cfg.mostrarPreco !== false) {
                priceEl.textContent = fmtMoney(preco);
                priceEl.classList.remove('is-price-pop');
                void priceEl.offsetWidth;
                priceEl.classList.add('is-price-pop');
            }

            var stockEl = card.querySelector('.vit-stock-pill');
            if (stockEl && ctrlEst !== null) {
                var disp = ctrlEst !== '1' || qtdEst > 0;
                stockEl.classList.toggle('is-ok', disp);
                stockEl.classList.toggle('is-out', !disp);
                var ic = stockEl.querySelector('i');
                if (ic) ic.className = 'bx ' + (disp ? 'bx-check-circle' : 'bx-x-circle');
                var sp = stockEl.querySelector('span');
                if (sp) {
                    sp.textContent = !disp
                        ? 'Indisponível'
                        : (ctrlEst === '1' ? ('Estoque: ' + qtdEst + ' un.') : 'Disponível');
                }
            }

            card.querySelectorAll('[data-vit-buy], [data-vit-add]').forEach(function (btn) {
                var attr = btn.hasAttribute('data-vit-buy') ? 'data-vit-buy' : 'data-vit-add';
                try {
                    var obj = JSON.parse(btn.getAttribute(attr));
                    obj.variacao_id = varId;
                    obj.variacao_nome = varNome;
                    if (!obj.sob_consulta && preco > 0) obj.preco = preco;
                    if (varImg) {
                        obj.img = varImg;
                    } else if (imgWrap && imgWrap.getAttribute('data-default-img')) {
                        obj.img = imgWrap.getAttribute('data-default-img');
                    }
                    btn.setAttribute(attr, JSON.stringify(obj));
                } catch (err) {}
            });
        });

        // Seleção de variações na página do produto
        var varBtns = document.querySelectorAll('.vit-var-pill');
        if (varBtns.length) {
            varBtns.forEach(function (vb) {
                vb.addEventListener('click', function () {
                    varBtns.forEach(function (x) { x.classList.remove('is-active'); });
                    this.classList.add('is-active');
                    var preco = parseFloat(this.getAttribute('data-preco') || '0');
                    var varId = parseInt(this.getAttribute('data-var-id') || '0', 10) || 0;
                    var varNome = this.getAttribute('data-var-nome') || '';
                    var ctrlEst = this.getAttribute('data-controla-estoque');
                    var qtdEst = parseInt(this.getAttribute('data-estoque') || '0', 10) || 0;
                    var varImg = this.getAttribute('data-img') || '';
                    var mainImg = document.getElementById('vitDetailMainImg');
                    var mainTargetImg = varImg || (mainImg ? (mainImg.getAttribute('data-default-img') || '') : '');
                    if (mainImg && mainTargetImg && mainImg.getAttribute('src') !== mainTargetImg) {
                        mainImg.classList.add('is-img-swapping');
                        mainImg.onload = function () { mainImg.classList.remove('is-img-swapping'); };
                        mainImg.setAttribute('src', mainTargetImg);
                        setTimeout(function () { mainImg.classList.remove('is-img-swapping'); }, 260);
                    }
                    var priceEl = document.getElementById('vitDetailPrice');
                    if (priceEl && !priceEl.getAttribute('data-sob-consulta') && preco > 0 && cfg.mostrarPreco !== false) {
                        priceEl.textContent = fmtMoney(preco);
                    }
                    var stockEl = document.getElementById('vitDetailStockBadge');
                    if (stockEl && ctrlEst !== null) {
                        var disp = ctrlEst !== '1' || qtdEst > 0;
                        stockEl.classList.toggle('is-ok', disp);
                        stockEl.classList.toggle('is-out', !disp);
                        var ic = stockEl.querySelector('i');
                        if (ic) ic.className = 'bx ' + (disp ? 'bx-check-circle' : 'bx-x-circle');
                        var sp = stockEl.querySelector('span');
                        if (sp) {
                            sp.textContent = !disp
                                ? 'Indisponível no momento'
                                : (ctrlEst === '1' ? ('Disponível: ' + qtdEst + ' un.') : 'Disponível para encomenda ou entrega');
                        }
                    }
                    ['vitDetailBuyBtn', 'vitDetailAddBtn'].forEach(function (btnId) {
                        var b = document.getElementById(btnId);
                        if (!b) return;
                        var attrName = btnId === 'vitDetailBuyBtn' ? 'data-vit-buy' : 'data-vit-add';
                        try {
                            var obj = JSON.parse(b.getAttribute(attrName));
                            obj.variacao_id = varId;
                            obj.variacao_nome = varNome;
                            if (!obj.sob_consulta && preco > 0) obj.preco = preco;
                            if (mainTargetImg) obj.img = mainTargetImg;
                            b.setAttribute(attrName, JSON.stringify(obj));
                        } catch (e) {}
                    });
                });
            });
        }

        // Paginação curta independente de serviços na Home (usa _live=1)
        document.addEventListener('click', function (ev) {
            var pgLink = ev.target.closest ? ev.target.closest('.vit-serv-page-link') : null;
            var targetWrap = document.getElementById('vitServicesResults');
            if (!pgLink || !targetWrap || typeof window.fetch !== 'function') return;
            var href = pgLink.getAttribute('href');
            if (!href) return;
            ev.preventDefault();
            var baseHref = href.split('#')[0];
            var fetchUrl = baseHref + (baseHref.indexOf('?') !== -1 ? '&' : '?') + '_live=1';
            targetWrap.classList.add('is-loading');
            fetch(fetchUrl, {
                method: 'GET',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                cache: 'no-store'
            })
                .then(function (r) { return r.text(); })
                .then(function (html) {
                    var doc = new DOMParser().parseFromString(html, 'text/html');
                    var nextWrap = doc.getElementById('vitServicesResults');
                    if (nextWrap) {
                        targetWrap.innerHTML = nextWrap.innerHTML;
                        if (window.MaposScrollHint && typeof window.MaposScrollHint.initAll === 'function') {
                            window.MaposScrollHint.initAll(targetWrap);
                        }
                    }
                    if (window.history && window.history.pushState) {
                        window.history.pushState(null, '', href);
                    }
                    var sEl = document.getElementById('servicos') || targetWrap;
                    if (sEl && sEl.scrollIntoView) {
                        sEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }
                })
                .catch(function () {
                    window.location.href = href;
                })
                .finally(function () {
                    targetWrap.classList.remove('is-loading');
                });
        });

        // Setas de rolagem horizontal para carrosséis de Produtos e Serviços
        document.addEventListener('click', function (ev) {
            var btn = ev.target.closest ? ev.target.closest('.vit-carousel-nav-btn') : null;
            if (!btn) return;
            var sec = btn.closest('.vit-block-section');
            if (!sec) return;
            var track = sec.querySelector('.vit-cards-carousel');
            if (!track) return;
            var dir = parseInt(btn.getAttribute('data-carousel-dir') || '1', 10) || 1;
            var step = Math.max(240, Math.round(track.clientWidth * 0.8));
            track.scrollBy({ left: dir * step, behavior: 'smooth' });
        });

        // Carrossel de Banners Principais
        document.querySelectorAll('.vit-hero-carousel').forEach(function (car) {
            var slides = Array.prototype.slice.call(car.querySelectorAll('.vit-hero-slide'));
            var dots = Array.prototype.slice.call(car.querySelectorAll('.vit-hero-dot'));
            if (slides.length < 2) return;
            var cur = 0;
            var timer = null;
            var autoplayMs = (parseInt(car.getAttribute('data-autoplay') || '0', 10) || 0) * 1000;
            function showSlide(idx) {
                cur = (idx + slides.length) % slides.length;
                slides.forEach(function (s, i) { s.classList.toggle('is-active', i === cur); });
                dots.forEach(function (d, i) { d.classList.toggle('is-active', i === cur); });
            }
            function startAuto() {
                if (!autoplayMs) return;
                stopAuto();
                timer = setInterval(function () { showSlide(cur + 1); }, autoplayMs);
            }
            function stopAuto() {
                if (timer) { clearInterval(timer); timer = null; }
            }
            var prev = car.querySelector('.vit-hero-arrow.is-prev');
            var next = car.querySelector('.vit-hero-arrow.is-next');
            if (prev) prev.addEventListener('click', function () { showSlide(cur - 1); startAuto(); });
            if (next) next.addEventListener('click', function () { showSlide(cur + 1); startAuto(); });
            dots.forEach(function (d, i) {
                d.addEventListener('click', function () { showSlide(i); startAuto(); });
            });
            car.addEventListener('mouseenter', stopAuto);
            car.addEventListener('mouseleave', startAuto);
            startAuto();
        });

        // Formulário da página de Contato
        var contactForm = document.getElementById('vitContactForm');
        if (contactForm) {
            contactForm.addEventListener('submit', function (e) {
                e.preventDefault();
                var nome = (document.getElementById('vitContactName') || {}).value || '';
                var assunto = (document.getElementById('vitContactSubject') || {}).value || '';
                var msg = (document.getElementById('vitContactMsg') || {}).value || '';
                var texto = 'Olá *' + (cfg.nomeLoja || '') + '*!\n• Nome: ' + nome
                    + (assunto ? '\n• Assunto: ' + assunto : '')
                    + '\n• Mensagem: ' + msg;
                var qStr = '?text=' + encodeURIComponent(texto) + (cfg.whatsapp ? '&phone=' + encodeURIComponent(cfg.whatsapp) : '');
                window.open('https://api.whatsapp.com/send' + qStr, '_blank', 'noopener');
            });
        }
    });
})(window, document);
