(function (window, document) {
    'use strict';

    var ACTIVE_SELECTOR = '.mapos-dots-menu.open';
    var BUTTON_SELECTOR = '.btn-mapos-dots';
    var ENHANCE_TIMER = null;

    var LABEL_ALIASES = {
        'ver mais detalhes': 'Visualizar',
        'visualizar e imprimir': 'Visualizar',
        'visualizar compra': 'Visualizar',
        'visualizar os': 'Visualizar O.S.',
        'visualizar produto': 'Visualizar',
        'visualizar detalhes': 'Visualizar',
        'imprimir nao fiscal': 'Cupom 80mm',
        'imprimir não fiscal': 'Cupom 80mm',
        'imprimir cupom 80mm': 'Cupom 80mm',
        'imprimir papel a4': 'Papel A4',
        'gerar pdf': 'Imprimir PDF',
        'editar produto': 'Editar',
        'editar cliente': 'Editar',
        'editar servico': 'Editar',
        'editar serviço': 'Editar',
        'editar venda': 'Editar',
        'editar os': 'Editar',
        'editar o.s.': 'Editar',
        'editar lancamento': 'Editar',
        'editar lançamento': 'Editar',
        'editar permissoes': 'Editar Permissões',
        'editar permissões': 'Editar Permissões',
        'excluir produto': 'Excluir',
        'excluir cliente': 'Excluir',
        'excluir servico': 'Excluir',
        'excluir serviço': 'Excluir',
        'excluir venda': 'Excluir',
        'excluir os': 'Excluir',
        'excluir o.s.': 'Excluir',
        'excluir lancamento': 'Excluir',
        'excluir lançamento': 'Excluir',
        'excluir checklist': 'Excluir',
        'excluir anotacao': 'Excluir',
        'excluir anotação': 'Excluir',
        'excluir cobranca': 'Excluir',
        'excluir cobrança': 'Excluir',
        'excluir item': 'Excluir',
        'abrir na ordem de servico': 'Abrir na O.S.',
        'abrir na ordem de serviço': 'Abrir na O.S.',
        'aplicar ou editar desconto do item': 'Desconto do Item',
        'aplicar ou editar desconto do servico': 'Desconto do Serviço',
        'aplicar ou editar desconto do serviço': 'Desconto do Serviço',
        'acompanhamento pos-servico e cupom': 'Pós-Serviço',
        'acompanhamento pós-serviço e cupom': 'Pós-Serviço',
        'enviar link do pedido no whatsapp': 'WhatsApp'
    };

    function getViewportWidth() {
        return document.documentElement.clientWidth || window.innerWidth || 1024;
    }

    function getViewportHeight() {
        return window.innerHeight || document.documentElement.clientHeight || 768;
    }

    function closeAll() {
        var openMenus = document.querySelectorAll(ACTIVE_SELECTOR);
        for (var i = 0; i < openMenus.length; i++) {
            openMenus[i].classList.remove('open');
        }
        var activeBtns = document.querySelectorAll(BUTTON_SELECTOR + '.active');
        for (var j = 0; j < activeBtns.length; j++) {
            activeBtns[j].classList.remove('active');
            activeBtns[j].setAttribute('aria-expanded', 'false');
        }
    }

    function closeForeignMenus() {
        var foreignMenus = document.querySelectorAll(
            '.prod-dots-menu.open, .vendas-dots-menu.open, .pos-dots-menu.open, .status-dropdown-menu.open'
        );
        for (var i = 0; i < foreignMenus.length; i++) {
            foreignMenus[i].classList.remove('open');
        }
        var foreignBtns = document.querySelectorAll(
            '.btn-prod-dots.active, .btn-vendas-dots.active, .btn-acoes-dots.active'
        );
        for (var j = 0; j < foreignBtns.length; j++) {
            foreignBtns[j].classList.remove('active');
        }
    }

    function positionMenu(btn, menu) {
        if (!btn || !menu) {
            return;
        }
        var rect = btn.getBoundingClientRect();
        var viewW = getViewportWidth();
        var viewH = getViewportHeight();

        menu.style.visibility = 'hidden';
        menu.style.display = 'block';
        menu.style.top = '-9999px';
        menu.style.left = '-9999px';
        menu.style.right = 'auto';

        var menuW = menu.offsetWidth || 192;
        var menuH = menu.offsetHeight || 160;

        menu.style.visibility = '';
        menu.style.display = '';

        var leftPos = Math.max(8, Math.min(viewW - menuW - 8, rect.right - menuW));
        var spaceBelow = viewH - rect.bottom - 8;
        var spaceAbove = rect.top - 8;
        var topPos;

        if (spaceBelow >= menuH || spaceBelow >= spaceAbove) {
            topPos = Math.min(viewH - menuH - 8, rect.bottom + 4);
        } else {
            topPos = Math.max(8, rect.top - menuH - 4);
        }
        if (topPos < 8) {
            topPos = 8;
        }

        menu.style.top = Math.round(topPos) + 'px';
        menu.style.left = Math.round(leftPos) + 'px';
        menu.style.right = 'auto';
    }

    function open(btn) {
        if (!btn) {
            return;
        }
        var wrap = btn.closest('.mapos-dots-wrap');
        if (!wrap) {
            return;
        }
        var menu = wrap.querySelector('.mapos-dots-menu');
        if (!menu) {
            return;
        }
        var wasOpen = menu.classList.contains('open');

        closeForeignMenus();
        closeAll();

        if (!wasOpen) {
            positionMenu(btn, menu);
            menu.classList.add('open');
            btn.classList.add('active');
            btn.setAttribute('aria-expanded', 'true');
        }
    }

    function isDisabledItem(el) {
        if (!el) {
            return false;
        }
        return el.classList.contains('is-disabled-action') ||
            el.classList.contains('btn-estoque-disabled') ||
            el.getAttribute('aria-disabled') === 'true' ||
            el.hasAttribute('disabled') ||
            Boolean(el.disabled);
    }

    function isActionTag(el) {
        if (!el || el.nodeType !== 1) {
            return false;
        }
        var tag = el.tagName;
        if (tag === 'A' || tag === 'BUTTON') {
            return true;
        }
        if (tag === 'SPAN') {
            return /(?:^|\s)(btn-nwe\d*|btn|editar|excluir|servico|anotacao)(?:\s|$)/.test(el.className || '');
        }
        return false;
    }

    function normalizeLabel(raw, el) {
        var text = (raw || '').replace(/\s+/g, ' ').trim();
        if (text) {
            var lower = text.toLowerCase();
            if (Object.prototype.hasOwnProperty.call(LABEL_ALIASES, lower)) {
                return LABEL_ALIASES[lower];
            }
            return text;
        }

        var icon = el.querySelector('i');
        var iconCls = icon ? (icon.className || '') : '';
        var cls = el.className || '';

        if (/whatsapp/i.test(iconCls)) return 'WhatsApp';
        if (/show|eye/i.test(iconCls) || /\bbtn-nwe\b/.test(cls)) return 'Visualizar';
        if (/printer/i.test(iconCls) || /\bbtn-nwe6\b/.test(cls)) return 'Imprimir';
        if (/discount/i.test(iconCls)) return 'Desconto';
        if (/edit|pencil/i.test(iconCls) || /\bbtn-nwe3\b/.test(cls)) return 'Editar';
        if (/trash/i.test(iconCls) || /\bbtn-nwe4\b/.test(cls)) return 'Excluir';
        if (/download/i.test(iconCls)) return 'Baixar';
        if (/refresh|sync/i.test(iconCls)) return 'Atualizar';
        if (/check-shield/i.test(iconCls)) return 'Checklist';
        if (/check/i.test(iconCls)) return 'Confirmar';
        if (/barcode/i.test(iconCls)) return 'Boleto';
        if (/envelope|mail-send/i.test(iconCls)) return 'Enviar E-mail';
        if (/plus-circle/i.test(iconCls)) return 'Adicionar';
        if (/key/i.test(iconCls)) return 'Área do Cliente';
        if (/log-out-circle/i.test(iconCls)) return 'Checklist Saída';
        if (/notification-off/i.test(iconCls)) return 'Desativar';
        if (/bx-x\b/i.test(iconCls)) return 'Cancelar';
        return 'Ação';
    }

    function applySemanticClass(el) {
        if (/(?:^|\s)is-(view|zap|cupom|alt|a4|edit|extra|del)(?:\s|$)/.test(el.className || '')) {
            return;
        }
        var cls = el.className || '';
        var icon = el.querySelector('i');
        var iconCls = icon ? (icon.className || '') : '';
        var titleLower = (el.getAttribute('title') || el.getAttribute('data-original-title') || '').toLowerCase();

        if (/whatsapp/i.test(iconCls)) {
            el.classList.add('is-zap');
        } else if (/receipt/i.test(iconCls) || titleLower.indexOf('não fiscal') !== -1 || titleLower.indexOf('cupom') !== -1) {
            el.classList.add('is-cupom');
        } else if (/\bbtn-nwe\b/.test(cls) || /show|eye|download|barcode/i.test(iconCls)) {
            el.classList.add('is-view');
        } else if (/\bbtn-nwe2\b/.test(cls) || /key|heart|mail-send|history/i.test(iconCls)) {
            el.classList.add('is-alt');
        } else if (/\bbtn-nwe3\b/.test(cls) || /edit|pencil|discount|check\b/i.test(iconCls)) {
            el.classList.add('is-edit');
        } else if (/\bbtn-nwe4\b/.test(cls) || /trash|notification-off|\bbx-x\b/i.test(iconCls)) {
            el.classList.add('is-del');
        } else if (/\bbtn-nwe5\b/.test(cls) || /check-shield|plus-circle|envelope|log-out|star|slider/i.test(iconCls)) {
            el.classList.add('is-extra');
        } else if (/\bbtn-nwe6\b/.test(cls) || /printer/i.test(iconCls)) {
            el.classList.add('is-a4');
        } else {
            el.classList.add('is-view');
        }
    }

    function mapFaIconToBoxicon(icon) {
        if (!icon) {
            return;
        }
        var cls = icon.className || '';
        if (cls.indexOf('bx') !== -1) {
            return;
        }
        if (/eye/.test(cls)) {
            icon.className = 'bx bx-show';
        } else if (/edit/.test(cls)) {
            icon.className = 'bx bx-edit';
        } else if (/trash/.test(cls)) {
            icon.className = 'bx bx-trash-alt';
        } else if (/print/.test(cls)) {
            icon.className = 'bx bx-printer';
        } else {
            icon.className = 'bx bx-chevron-right';
        }
    }

    function getHeaderTextForCell(td) {
        var tr = td.parentElement;
        var table = td.closest('table');
        if (!tr || !table) {
            return null;
        }
        var cellIndex = Array.prototype.indexOf.call(tr.children, td);
        if (cellIndex < 0) {
            return null;
        }
        var thead = table.querySelector('thead');
        if (!thead) {
            return '';
        }
        var headRow = thead.rows[thead.rows.length - 1];
        if (!headRow || !headRow.cells[cellIndex]) {
            return '';
        }
        return (headRow.cells[cellIndex].textContent || '').replace(/\s+/g, ' ').trim();
    }

    function centerColumnHeader(td) {
        var tr = td.parentElement;
        var table = td.closest('table');
        if (!tr || !table) {
            return;
        }
        var cellIndex = Array.prototype.indexOf.call(tr.children, td);
        var thead = table.querySelector('thead');
        if (!thead || !thead.rows.length || cellIndex < 0) {
            return;
        }
        var headRow = thead.rows[thead.rows.length - 1];
        if (headRow && headRow.cells[cellIndex]) {
            headRow.cells[cellIndex].classList.add('mapos-dots-col-head');
        }
    }

    function extractActionElements(td) {
        var container = td;
        var nonEmptyNodes = [];
        for (var i = 0; i < td.childNodes.length; i++) {
            var n = td.childNodes[i];
            if (n.nodeType === 3 && !n.nodeValue.trim()) {
                continue;
            }
            if (n.nodeType === 8) {
                continue;
            }
            nonEmptyNodes.push(n);
        }

        if (nonEmptyNodes.length === 1 && nonEmptyNodes[0].nodeType === 1 && nonEmptyNodes[0].tagName === 'DIV') {
            var innerDiv = nonEmptyNodes[0];
            if (innerDiv.matches('.item-acoes-inline, [align="center"]')) {
                container = innerDiv;
                nonEmptyNodes = [];
                for (var j = 0; j < container.childNodes.length; j++) {
                    var dn = container.childNodes[j];
                    if (dn.nodeType === 3 && !dn.nodeValue.trim()) {
                        continue;
                    }
                    if (dn.nodeType === 8) {
                        continue;
                    }
                    nonEmptyNodes.push(dn);
                }
            }
        }

        if (!nonEmptyNodes.length) {
            return null;
        }

        var actions = [];
        for (var k = 0; k < nonEmptyNodes.length; k++) {
            var node = nonEmptyNodes[k];
            if (!isActionTag(node)) {
                return null;
            }
            actions.push(node);
        }

        var hasBtnNwe = false;
        var allIconOnlyBtns = true;
        for (var m = 0; m < actions.length; m++) {
            var el = actions[m];
            var cls = el.className || '';
            if (/(?:^|\s)btn-nwe\d*(?:\s|$)/.test(cls)) {
                hasBtnNwe = true;
            }
            var hasIcon = Boolean(el.querySelector('i'));
            var visibleText = (el.textContent || '').replace(/\s+/g, ' ').trim();
            if (!hasIcon || visibleText.length > 0 || !/(?:^|\s)btn(?:\s|$)/.test(cls)) {
                allIconOnlyBtns = false;
            }
        }

        if (hasBtnNwe) {
            return actions;
        }

        if (allIconOnlyBtns) {
            var headText = getHeaderTextForCell(td);
            if (headText !== null) {
                var hLower = headText.toLowerCase();
                if (hLower === '' || hLower === 'ações' || hLower === 'acoes') {
                    return actions;
                }
            }
        }

        return null;
    }

    function markRowAndTable(td) {
        if (!td) {
            return;
        }
        var tr = td.parentElement;
        if (tr && tr.tagName === 'TR') {
            tr.classList.add('mapos-dots-row');
        }
        var table = td.closest('table');
        if (table) {
            table.classList.add('mapos-dots-table');
        }
    }

    function enhanceCell(td) {
        if (!td || td.getAttribute('data-dots-enhanced') === '1') {
            return;
        }
        if (td.closest('[data-no-dots], .pdv-root, #modal-pdv-recentes')) {
            return;
        }
        var closestModal = td.closest('.modal');
        if (closestModal && closestModal.getAttribute('data-dots-enable') !== '1') {
            return;
        }
        if (td.querySelector('.mapos-dots-wrap, .prod-dots-wrap, .vendas-dots-wrap, .pdv-dots-wrap, .pos-acoes-mobile-wrap, input, select, textarea, img')) {
            if (td.querySelector('.mapos-dots-wrap')) {
                td.classList.add('mapos-dots-cell');
                markRowAndTable(td);
                centerColumnHeader(td);
                td.setAttribute('data-dots-enhanced', '1');
            }
            return;
        }

        var actions = extractActionElements(td);
        if (!actions || !actions.length) {
            return;
        }

        var wrap = document.createElement('div');
        wrap.className = 'mapos-dots-wrap';

        var toggleBtn = document.createElement('button');
        toggleBtn.type = 'button';
        toggleBtn.className = 'btn-mapos-dots';
        toggleBtn.title = 'Ações';
        toggleBtn.setAttribute('aria-label', 'Ações');
        toggleBtn.setAttribute('aria-expanded', 'false');
        toggleBtn.innerHTML = '<i class="bx bx-dots-vertical-rounded"></i>';

        var menu = document.createElement('div');
        menu.className = 'mapos-dots-menu';
        menu.setAttribute('role', 'menu');

        for (var i = 0; i < actions.length; i++) {
            var item = actions[i];

            if (window.jQuery) {
                try {
                    var $item = window.jQuery(item);
                    if ($item.data('tooltip')) {
                        $item.tooltip('destroy');
                    }
                } catch (err) {
                    // ignore tooltip cleanup error
                }
            }

            var rawTitle = item.getAttribute('data-dots-label') ||
                item.getAttribute('data-original-title') ||
                item.getAttribute('title') ||
                '';
            var labelText = normalizeLabel(rawTitle, item);

            item.classList.remove(
                'btn', 'btn-info', 'btn-primary', 'btn-success', 'btn-warning',
                'btn-danger', 'btn-inverse', 'btn-mini', 'btn-small',
                'tip-top', 'tip-bottom', 'tip-left', 'tip-right'
            );
            item.classList.add('mapos-dots-item');
            if (item.style && item.style.marginRight) {
                item.style.marginRight = '';
            }
            item.setAttribute('role', 'menuitem');
            item.removeAttribute('data-original-title');
            if (!item.getAttribute('title')) {
                item.setAttribute('title', labelText);
            }

            applySemanticClass(item);

            var existingIcon = item.querySelector('i');
            if (existingIcon) {
                mapFaIconToBoxicon(existingIcon);
                existingIcon.classList.remove('bx-xs');
            } else {
                existingIcon = document.createElement('i');
                existingIcon.className = 'bx bx-chevron-right';
            }

            var existingLabel = item.querySelector('.mapos-dots-label');
            if (!existingLabel) {
                item.textContent = '';
                item.appendChild(existingIcon);
                var spanLabel = document.createElement('span');
                spanLabel.className = 'mapos-dots-label';
                spanLabel.textContent = labelText;
                item.appendChild(spanLabel);
            }

            menu.appendChild(item);
        }

        wrap.appendChild(toggleBtn);
        wrap.appendChild(menu);

        td.innerHTML = '';
        td.appendChild(wrap);
        td.classList.add('mapos-dots-cell');
        td.setAttribute('data-dots-enhanced', '1');
        markRowAndTable(td);
        centerColumnHeader(td);
    }

    function enhance(root) {
        var scope = root && root.querySelectorAll ? root : document;
        var cells = scope.querySelectorAll('table tbody tr > td');
        for (var i = 0; i < cells.length; i++) {
            enhanceCell(cells[i]);
        }
        var explicitWraps = scope.querySelectorAll('.mapos-dots-wrap');
        for (var j = 0; j < explicitWraps.length; j++) {
            var parentTd = explicitWraps[j].closest('td');
            if (parentTd) {
                parentTd.classList.add('mapos-dots-cell');
                markRowAndTable(parentTd);
                centerColumnHeader(parentTd);
                parentTd.setAttribute('data-dots-enhanced', '1');
            }
        }
    }

    function scheduleEnhance() {
        if (ENHANCE_TIMER !== null) {
            return;
        }
        var raf = window.requestAnimationFrame || function (cb) { return window.setTimeout(cb, 16); };
        ENHANCE_TIMER = raf(function () {
            ENHANCE_TIMER = null;
            enhance(document);
        });
    }

    function bindEvents() {
        document.addEventListener('click', function (e) {
            var dotsBtn = e.target.closest ? e.target.closest(BUTTON_SELECTOR) : null;
            if (dotsBtn) {
                e.preventDefault();
                e.stopPropagation();
                open(dotsBtn);
                return;
            }

            var item = e.target.closest ? e.target.closest('.mapos-dots-menu .mapos-dots-item') : null;
            if (item) {
                if (isDisabledItem(item)) {
                    e.preventDefault();
                    e.stopPropagation();
                    return;
                }
                closeAll();
                return;
            }

            if (e.target.closest && e.target.closest('.status-pill, .btn-prod-dots')) {
                closeAll();
                return;
            }

            if (!e.target.closest || !e.target.closest('.mapos-dots-wrap')) {
                closeAll();
            }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' || e.which === 27 || e.keyCode === 27) {
                if (document.querySelector(ACTIVE_SELECTOR)) {
                    closeAll();
                    e.preventDefault();
                    e.stopPropagation();
                }
            }
        }, true);

        window.addEventListener('resize', closeAll);
        window.addEventListener('scroll', function (e) {
            if (e.target && e.target.classList && e.target.classList.contains('mapos-dots-menu')) {
                return;
            }
            closeAll();
        }, true);

        if (window.MutationObserver && document.body) {
            var observer = new window.MutationObserver(function (mutations) {
                for (var i = 0; i < mutations.length; i++) {
                    if (mutations[i].addedNodes && mutations[i].addedNodes.length > 0) {
                        scheduleEnhance();
                        break;
                    }
                }
            });
            observer.observe(document.body, { childList: true, subtree: true });
        }
    }

    window.MaposDotsMenu = {
        open: open,
        closeAll: closeAll,
        enhance: enhance,
        positionMenu: positionMenu
    };

    function init() {
        bindEvents();
        enhance(document);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})(window, document);
