(function (window, document) {
    'use strict';

    function parse(val) {
        if (typeof val === 'number') {
            return (isFinite(val) && val >= 0) ? val : 0;
        }
        if (val === null || val === undefined) {
            return 0;
        }
        var s = String(val).trim().replace(/R\$|\s+/g, '');
        if (!s) {
            return 0;
        }
        if (s.indexOf(',') !== -1 && s.indexOf('.') !== -1) {
            if (s.lastIndexOf(',') > s.lastIndexOf('.')) {
                s = s.replace(/\./g, '').replace(',', '.');
            } else {
                s = s.replace(/,/g, '');
            }
        } else if (s.indexOf(',') !== -1) {
            s = s.replace(',', '.');
        }
        var n = parseFloat(s);
        return (!isNaN(n) && isFinite(n) && n >= 0) ? n : 0;
    }

    function formatCentsDigits(raw) {
        var digits = String(raw || '').replace(/\D/g, '');
        if (!digits) {
            return '';
        }
        if (digits.length > 12) {
            digits = digits.slice(0, 12);
        }
        var cents = parseInt(digits, 10);
        if (isNaN(cents) || cents <= 0) {
            return '';
        }
        var inteiro = String(Math.floor(cents / 100)).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        var dec = String(cents % 100);
        if (dec.length < 2) {
            dec = '0' + dec;
        }
        return inteiro + ',' + dec;
    }

    function formatNumber(num, allowZero) {
        var n = parse(num);
        if (n <= 0 && !allowZero) {
            return '';
        }
        return (Math.round((n + 0.0000001) * 100) / 100).toLocaleString('pt-BR', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    function formatPercentTrimmed(num) {
        var n = parse(num);
        if (n <= 0) {
            return '';
        }
        var rounded = Math.round((n + 0.0000001) * 100) / 100;
        var s = rounded.toFixed(2).replace('.', ',').replace(/,?0+$/, '');
        return s;
    }

    function formatPercentInput(raw) {
        var s = String(raw || '').replace(/\./g, ',').replace(/[^0-9,]/g, '');
        var idx = s.indexOf(',');
        if (idx !== -1) {
            var before = s.slice(0, idx + 1);
            var after = s.slice(idx + 1).replace(/,/g, '').slice(0, 2);
            s = before + after;
        }
        return s;
    }

    function resolveElements(target) {
        if (!target) {
            return [];
        }
        if (typeof target === 'string') {
            return Array.prototype.slice.call(document.querySelectorAll(target));
        }
        if (target.jquery) {
            return target.toArray();
        }
        if (target.nodeType === 1) {
            return [target];
        }
        if (typeof target.length === 'number') {
            return Array.prototype.slice.call(target);
        }
        return [];
    }

    function resolveAllowZero(el, opts) {
        if (opts && typeof opts.allowZero === 'boolean') {
            return opts.allowZero;
        }
        return Boolean(el && el.getAttribute && el.getAttribute('data-allow-zero') === '1');
    }

    function applyFormatToElement(el, opts) {
        if (!el || el.readOnly || el.disabled) {
            return;
        }
        var isPct = Boolean(opts && typeof opts.isPercent === 'function' && opts.isPercent(el));
        var allowZero = resolveAllowZero(el, opts);
        el.setAttribute('inputmode', isPct ? 'decimal' : 'numeric');
        var raw = String(el.value || '');
        var formatted = isPct ? formatPercentInput(raw) : formatCentsDigits(raw);
        if (!isPct && formatted === '' && allowZero && raw.replace(/\D/g, '') !== '') {
            formatted = '0,00';
        }
        if (el.value !== formatted) {
            el.value = formatted;
        }
        if (!isPct && document.activeElement === el && typeof el.setSelectionRange === 'function') {
            var len = el.value.length;
            try {
                el.setSelectionRange(len, len);
            } catch (e) {
                // ignore non-selectable inputs
            }
        }
    }

    function attach(target, opts) {
        opts = opts || {};
        var els = resolveElements(target);
        els.forEach(function (el) {
            if (!el || el.dataset.maposMoneyBound === '1') {
                return;
            }
            el.dataset.maposMoneyBound = '1';
            var isPct = Boolean(typeof opts.isPercent === 'function' && opts.isPercent(el));
            var allowZero = resolveAllowZero(el, opts);
            if (el.type !== 'text') {
                el.type = 'text';
            }
            el.setAttribute('inputmode', isPct ? 'decimal' : 'numeric');
            if (el.value !== '') {
                if (isPct) {
                    el.value = formatPercentTrimmed(el.value);
                } else {
                    el.value = formatNumber(el.value, allowZero);
                }
            }
            el.addEventListener('input', function () {
                if (el.readOnly || el.disabled) {
                    return;
                }
                applyFormatToElement(el, opts);
            });
            el.addEventListener('focus', function () {
                var pctNow = Boolean(typeof opts.isPercent === 'function' && opts.isPercent(el));
                el.setAttribute('inputmode', pctNow ? 'decimal' : 'numeric');
            });
        });
    }

    function bindDelegated(containerTarget, selector, opts) {
        opts = opts || {};
        var containers = resolveElements(containerTarget);
        containers.forEach(function (container) {
            if (!container) {
                return;
            }
            var prev = container.dataset.maposMoneyDelegated || '';
            if (prev === selector) {
                return;
            }
            container.dataset.maposMoneyDelegated = selector;
            container.addEventListener('input', function (e) {
                var el = e.target && e.target.closest ? e.target.closest(selector) : null;
                if (!el || !container.contains(el) || el.readOnly || el.disabled) {
                    return;
                }
                applyFormatToElement(el, opts);
            });
        });
    }

    function setValue(target, num, opts) {
        opts = opts || {};
        var els = resolveElements(target);
        els.forEach(function (el) {
            if (!el) {
                return;
            }
            var isPct = Boolean(typeof opts.isPercent === 'function' && opts.isPercent(el));
            var allowZero = resolveAllowZero(el, opts);
            if (num === null || num === undefined || num === '') {
                el.value = allowZero && !isPct ? '0,00' : '';
                return;
            }
            el.value = isPct ? formatPercentTrimmed(num) : formatNumber(num, allowZero);
        });
    }

    function attachAll(root) {
        var scope = root && root.querySelectorAll ? root : document;
        var selector = 'input.money:not([data-no-money-mask="1"]), input[data-money-input="1"]';
        var els = Array.prototype.slice.call(scope.querySelectorAll(selector));
        attach(els);
    }

    function switchMode(target, toMode) {
        var els = resolveElements(target);
        var isPct = toMode === 'porcento';
        els.forEach(function (el) {
            var allowZero = resolveAllowZero(el, null);
            el.setAttribute('inputmode', isPct ? 'decimal' : 'numeric');
            el.setAttribute('placeholder', isPct ? '0' : '0,00');
            if (!el.value) {
                return;
            }
            var num = parse(el.value);
            if (num <= 0 && !allowZero) {
                el.value = '';
                return;
            }
            el.value = isPct ? formatPercentTrimmed(num) : formatNumber(num, allowZero);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            attachAll(document);
        });
    } else {
        attachAll(document);
    }

    window.MaposMoneyInput = {
        parse: parse,
        formatCentsDigits: formatCentsDigits,
        formatNumber: formatNumber,
        formatPercentTrimmed: formatPercentTrimmed,
        formatPercentInput: formatPercentInput,
        attach: attach,
        attachAll: attachAll,
        setValue: setValue,
        bindDelegated: bindDelegated,
        switchMode: switchMode
    };
})(window, document);
