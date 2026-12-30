/* ============================================================================
 * Map-OS Google Calendar-style Date & Time Range Picker
 * Reutilizável na Agenda e na Ordem de Serviço.
 * Preserva 100% dos inputs originais (#afEv* / #osAg*) para compatibilidade.
 * ============================================================================ */
(function (window) {
    'use strict';

    if (window.MaposTimePicker) {
        return;
    }

    var DIAS_CURTOS = ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'];
    var MESES_CURTOS = ['jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez'];
    var CHIPS_PADRAO = [15, 30, 60, 90, 120];
    var activePopover = null;
    var activeInstance = null;
    var globalBound = false;

    function pad2(n) {
        n = Math.floor(Math.abs(Number(n) || 0));
        return (n < 10 ? '0' : '') + n;
    }

    function parseYmd(ymd) {
        if (!ymd || !/^\d{4}-\d{2}-\d{2}$/.test(String(ymd))) {
            return null;
        }
        var p = String(ymd).split('-');
        return new Date(parseInt(p[0], 10), parseInt(p[1], 10) - 1, parseInt(p[2], 10), 12, 0, 0);
    }

    function formatYmd(dt) {
        return dt.getFullYear() + '-' + pad2(dt.getMonth() + 1) + '-' + pad2(dt.getDate());
    }

    function addDaysYmd(ymd, delta) {
        var dt = parseYmd(ymd) || new Date();
        dt.setDate(dt.getDate() + delta);
        return formatYmd(dt);
    }

    function diffDaysYmd(dIni, dFim) {
        var a = parseYmd(dIni);
        var b = parseYmd(dFim);
        if (!a || !b) return 0;
        return Math.round((b.getTime() - a.getTime()) / 86400000);
    }

    function formatDatePt(ymd) {
        var dt = parseYmd(ymd);
        if (!dt) return 'Escolher data';
        return DIAS_CURTOS[dt.getDay()] + ', ' + dt.getDate() + ' ' + MESES_CURTOS[dt.getMonth()] + ' ' + dt.getFullYear();
    }

    function normalizeHhmm(raw) {
        var s = String(raw || '').trim();
        if (!s) return null;
        var m = s.match(/^(\d{1,2})\s*[:hH\.]?\s*(\d{0,2})$/);
        if (!m) return null;
        var hh = parseInt(m[1], 10);
        var mm = m[2] === '' ? 0 : parseInt(m[2], 10);
        if (m[2].length === 1 && s.indexOf(':') === -1 && s.indexOf('.') === -1 && s.toLowerCase().indexOf('h') === -1) {
            return null;
        }
        if (isNaN(hh) || isNaN(mm) || hh < 0 || hh > 23 || mm < 0 || mm > 59) {
            return null;
        }
        return pad2(hh) + ':' + pad2(mm);
    }

    function hhmmToMin(hm) {
        var n = normalizeHhmm(hm);
        if (!n) return null;
        var p = n.split(':');
        return parseInt(p[0], 10) * 60 + parseInt(p[1], 10);
    }

    function minToHhmm(totalMin) {
        var m = ((Math.round(totalMin) % 1440) + 1440) % 1440;
        return pad2(Math.floor(m / 60)) + ':' + pad2(m % 60);
    }

    function formatDuration(mins) {
        mins = Math.round(mins);
        if (mins < 0) return 'Ajustar horário';
        if (mins === 0) return '0 min';
        var d = Math.floor(mins / 1440);
        var rem = mins % 1440;
        var h = Math.floor(rem / 60);
        var m = rem % 60;
        var parts = [];
        if (d > 0) parts.push(d + (d === 1 ? ' dia' : ' dias'));
        if (h > 0) {
            if (m > 0 && d === 0) {
                return h + 'h ' + pad2(m) + 'min';
            }
            parts.push(h + ' h');
        }
        if (m > 0 && (d > 0 || h === 0)) {
            parts.push(m + ' min');
        }
        return parts.join(' ');
    }

    function getEl(ref) {
        if (!ref) return null;
        if (typeof ref === 'string') return document.querySelector(ref);
        return ref;
    }

    function emitChange(el) {
        if (!el) return;
        try {
            el.dispatchEvent(new Event('change', { bubbles: true }));
        } catch (e) {
            var ev = document.createEvent('Event');
            ev.initEvent('change', true, true);
            el.dispatchEvent(ev);
        }
    }

    function ensurePopover() {
        if (activePopover && document.body.contains(activePopover)) {
            return activePopover;
        }
        var pop = document.createElement('div');
        pop.className = 'mtp-popover';
        pop.setAttribute('role', 'listbox');
        document.body.appendChild(pop);
        activePopover = pop;
        return pop;
    }

    function closePopover() {
        if (activePopover) {
            activePopover.classList.remove('is-open');
            activePopover.innerHTML = '';
        }
        if (activeInstance) {
            activeInstance._clearOpenClass();
            activeInstance = null;
        }
    }

    function bindGlobalEvents() {
        if (globalBound) return;
        globalBound = true;
        document.addEventListener('mousedown', function (ev) {
            if (!activePopover || !activePopover.classList.contains('is-open')) return;
            if (activePopover.contains(ev.target)) return;
            if (activeInstance && activeInstance._ownsTarget(ev.target)) return;
            closePopover();
        });
        document.addEventListener('keydown', function (ev) {
            if (ev.key === 'Escape' && activePopover && activePopover.classList.contains('is-open')) {
                closePopover();
            }
        });
        window.addEventListener('resize', closePopover);
        window.addEventListener('scroll', function (ev) {
            if (!activePopover || !activePopover.classList.contains('is-open')) return;
            if (ev.target && (ev.target === activePopover || activePopover.contains(ev.target))) return;
            closePopover();
        }, true);
    }

    function positionPopover(pop, anchorEl) {
        var rect = anchorEl.getBoundingClientRect();
        var popW = Math.min(220, window.innerWidth - 16);
        pop.style.width = popW + 'px';
        var left = rect.left;
        if (left + popW > window.innerWidth - 8) {
            left = Math.max(8, window.innerWidth - popW - 8);
        }
        if (left < 8) left = 8;

        var spaceBelow = window.innerHeight - rect.bottom - 10;
        var spaceAbove = rect.top - 10;
        var desiredH = Math.min(248, pop.scrollHeight || 248);

        var top;
        if (spaceBelow >= desiredH || spaceBelow >= spaceAbove) {
            top = rect.bottom + 4;
            pop.style.maxHeight = Math.max(120, Math.min(248, spaceBelow)) + 'px';
        } else {
            var mh = Math.max(120, Math.min(248, spaceAbove));
            pop.style.maxHeight = mh + 'px';
            top = Math.max(8, rect.top - Math.min(desiredH, mh) - 4);
        }
        pop.style.left = Math.round(left) + 'px';
        pop.style.top = Math.round(top) + 'px';
    }

    function mount(options) {
        bindGlobalEvents();
        var container = getEl(options.container);
        var startDateEl = getEl(options.startDate);
        var startTimeEl = getEl(options.startTime);
        var endDateEl = getEl(options.endDate);
        var endTimeEl = getEl(options.endTime);
        var allDayEl = getEl(options.allDay);

        if (!container || !startDateEl || !startTimeEl || !endDateEl || !endTimeEl) {
            return null;
        }

        var mode = options.mode || 'default';
        var titleText = options.title || (mode === 'permanencia' ? 'Chegada e saída' : 'Data e horário');
        var showEndDateManually = false;
        var lastDurationMin = 60;
        var chips = Array.isArray(options.chips) && options.chips.length ? options.chips : CHIPS_PADRAO;

        var root = document.createElement('div');
        root.className = 'mtp-shell';

        var html = ''
            + '<div class="mtp-header-row">'
            + '  <span class="mtp-title-wrap"><i class="bx bx-time-five"></i><span data-mtp="title"></span></span>'
            + '  <span class="mtp-dur-pill" data-mtp="durPill">1 h</span>'
            + '</div>'
            + '<div class="mtp-main-row">'
            + '  <div class="mtp-date-wrap">'
            + '    <button type="button" class="mtp-date-btn" data-mtp="startDateBtn" aria-label="Data inicial">'
            + '      <i class="bx bx-calendar"></i><span data-mtp="startDateLbl"></span>'
            + '    </button>'
            + '    <input type="date" class="mtp-native-date" data-mtp="startDateNative" tabindex="-1" aria-hidden="true" />'
            + '  </div>'
            + '  <div class="mtp-time-group">'
            + '    <div class="mtp-time-field" data-mtp="startTimeWrap">'
            + '      <input type="text" class="mtp-time-input" data-mtp="startTimeInput" inputmode="numeric" maxlength="5" autocomplete="off" placeholder="09:00" aria-label="Hora inicial" />'
            + '      <button type="button" class="mtp-time-caret" data-mtp="startTimeBtn" aria-label="Listar horários iniciais"><i class="bx bx-chevron-down"></i></button>'
            + '    </div>'
            + '    <span class="mtp-sep">–</span>'
            + '    <div class="mtp-time-field" data-mtp="endTimeWrap">'
            + '      <input type="text" class="mtp-time-input" data-mtp="endTimeInput" inputmode="numeric" maxlength="5" autocomplete="off" placeholder="10:00" aria-label="Hora final" />'
            + '      <button type="button" class="mtp-time-caret" data-mtp="endTimeBtn" aria-label="Listar horários finais"><i class="bx bx-chevron-down"></i></button>'
            + '    </div>'
            + '  </div>'
            + '  <button type="button" class="mtp-toggle-enddate" data-mtp="toggleEndDateBtn"><i class="bx bx-calendar-plus"></i> Data final</button>'
            + '</div>'
            + '<div class="mtp-enddate-row" data-mtp="endDateRow" style="display:none;">'
            + '  <span class="mtp-enddate-label">Termina em</span>'
            + '  <div class="mtp-date-wrap">'
            + '    <button type="button" class="mtp-date-btn" data-mtp="endDateBtn" aria-label="Data final">'
            + '      <i class="bx bx-calendar"></i><span data-mtp="endDateLbl"></span>'
            + '    </button>'
            + '    <input type="date" class="mtp-native-date" data-mtp="endDateNative" tabindex="-1" aria-hidden="true" />'
            + '  </div>'
            + '  <button type="button" class="mtp-remove-enddate" data-mtp="removeEndDateBtn" title="Usar mesma data"><i class="bx bx-x"></i></button>'
            + '</div>'
            + '<div class="mtp-chips-row" data-mtp="chipsRow">'
            + '  <span class="mtp-chips-label">Duração</span>';
        chips.forEach(function (c) {
            html += '<button type="button" class="mtp-dur-chip" data-mtp-dur="' + c + '">' + formatDuration(c).replace(' h', 'h').replace('1h 30min', '1h30') + '</button>';
        });
        html += '</div>';

        root.innerHTML = html;
        container.innerHTML = '';
        container.appendChild(root);

        var q = function (name) { return root.querySelector('[data-mtp="' + name + '"]'); };
        var titleEl = q('title');
        var durPill = q('durPill');
        var startDateBtn = q('startDateBtn');
        var startDateLbl = q('startDateLbl');
        var startDateNative = q('startDateNative');
        var endDateBtn = q('endDateBtn');
        var endDateLbl = q('endDateLbl');
        var endDateNative = q('endDateNative');
        var endDateRow = q('endDateRow');
        var toggleEndDateBtn = q('toggleEndDateBtn');
        var removeEndDateBtn = q('removeEndDateBtn');
        var startTimeWrap = q('startTimeWrap');
        var endTimeWrap = q('endTimeWrap');
        var startTimeInput = q('startTimeInput');
        var endTimeInput = q('endTimeInput');
        var startTimeBtn = q('startTimeBtn');
        var endTimeBtn = q('endTimeBtn');
        var chipsRow = q('chipsRow');

        titleEl.textContent = titleText;

        function computeDurationMin() {
            var dIni = startDateEl.value || formatYmd(new Date());
            var dFim = endDateEl.value || dIni;
            var mIni = hhmmToMin(startTimeEl.value);
            var mFim = hhmmToMin(endTimeEl.value);
            if (mIni === null || mFim === null) return null;
            return diffDaysYmd(dIni, dFim) * 1440 + (mFim - mIni);
        }

        function isAllDay() {
            return !!(allDayEl && allDayEl.checked);
        }

        function syncFromInputs() {
            var today = formatYmd(new Date());
            var dIni = startDateEl.value || today;
            var dFim = endDateEl.value || dIni;
            if (!startDateEl.value) startDateEl.value = dIni;
            if (!endDateEl.value) endDateEl.value = dFim;

            startDateLbl.textContent = formatDatePt(dIni);
            startDateNative.value = dIni;
            endDateLbl.textContent = formatDatePt(dFim);
            endDateNative.value = dFim;

            var multiDay = dFim > dIni;
            var showEnd = multiDay || showEndDateManually;
            endDateRow.style.display = showEnd ? 'flex' : 'none';
            toggleEndDateBtn.style.display = showEnd ? 'none' : 'inline-flex';

            var hIni = normalizeHhmm(startTimeEl.value) || '09:00';
            var hFim = normalizeHhmm(endTimeEl.value) || '10:00';
            if (document.activeElement !== startTimeInput) startTimeInput.value = hIni;
            if (document.activeElement !== endTimeInput) endTimeInput.value = hFim;

            var allDay = isAllDay();
            startTimeWrap.classList.toggle('is-disabled', allDay);
            endTimeWrap.classList.toggle('is-disabled', allDay);
            startTimeInput.disabled = allDay;
            endTimeInput.disabled = allDay;
            startTimeBtn.disabled = allDay;
            endTimeBtn.disabled = allDay;
            chipsRow.style.opacity = allDay ? '0.45' : '1';
            chipsRow.style.pointerEvents = allDay ? 'none' : 'auto';

            durPill.classList.remove('is-invalid', 'is-allday');
            var durMin = null;
            if (allDay) {
                durPill.textContent = 'Dia inteiro';
                durPill.classList.add('is-allday');
            } else {
                durMin = computeDurationMin();
                if (durMin === null || durMin <= 0) {
                    durPill.textContent = 'Ajustar horário';
                    durPill.classList.add('is-invalid');
                } else {
                    lastDurationMin = durMin;
                    durPill.textContent = formatDuration(durMin);
                }
            }

            var chipEls = chipsRow.querySelectorAll('.mtp-dur-chip');
            for (var i = 0; i < chipEls.length; i++) {
                var cv = parseInt(chipEls[i].getAttribute('data-mtp-dur'), 10);
                chipEls[i].classList.toggle('is-active', !allDay && durMin === cv);
            }
        }

        function notifyChanged() {
            syncFromInputs();
            if (typeof options.onChange === 'function') {
                options.onChange();
            }
        }

        function applyStartTime(hhmm, preserveDuration) {
            var norm = normalizeHhmm(hhmm);
            if (!norm) return;
            var prevDur = lastDurationMin > 0 ? lastDurationMin : 60;
            startTimeEl.value = norm;
            startTimeInput.value = norm;

            if (preserveDuration) {
                var dIni = startDateEl.value || formatYmd(new Date());
                var sMin = hhmmToMin(norm);
                var endTotal = sMin + prevDur;
                var dayOff = Math.floor(endTotal / 1440);
                endDateEl.value = dayOff > 0 ? addDaysYmd(dIni, dayOff) : dIni;
                endTimeEl.value = minToHhmm(endTotal);
                endTimeInput.value = endTimeEl.value;
                emitChange(endDateEl);
                emitChange(endTimeEl);
            }
            emitChange(startTimeEl);
            notifyChanged();
        }

        function applyEndTime(hhmm, dayOffset) {
            var norm = normalizeHhmm(hhmm);
            if (!norm) return;
            endTimeEl.value = norm;
            endTimeInput.value = norm;
            if (typeof dayOffset === 'number') {
                var dIni = startDateEl.value || formatYmd(new Date());
                endDateEl.value = dayOffset > 0 ? addDaysYmd(dIni, dayOffset) : dIni;
                emitChange(endDateEl);
            }
            emitChange(endTimeEl);
            notifyChanged();
        }

        function applyDuration(durMin) {
            if (allDayEl && allDayEl.checked) {
                allDayEl.checked = false;
                emitChange(allDayEl);
            }
            var dIni = startDateEl.value || formatYmd(new Date());
            var sMin = hhmmToMin(startTimeEl.value);
            if (sMin === null) sMin = 9 * 60;
            var endTotal = sMin + durMin;
            var dayOff = Math.floor(endTotal / 1440);
            endDateEl.value = dayOff > 0 ? addDaysYmd(dIni, dayOff) : dIni;
            endTimeEl.value = minToHhmm(endTotal);
            endTimeInput.value = endTimeEl.value;
            lastDurationMin = durMin;
            emitChange(endDateEl);
            emitChange(endTimeEl);
            notifyChanged();
        }

        function openStartPopover() {
            if (isAllDay()) return;
            var pop = ensurePopover();
            if (activeInstance === api && pop.classList.contains('is-open') && startTimeWrap.classList.contains('is-open')) {
                closePopover();
                return;
            }
            closePopover();
            var cur = normalizeHhmm(startTimeEl.value) || '09:00';
            var curMin = hhmmToMin(cur);
            var frag = document.createDocumentFragment();
            var selectedEl = null;

            for (var m = 0; m < 1440; m += 15) {
                var lbl = minToHhmm(m);
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'mtp-opt' + (lbl === cur ? ' is-selected' : '');
                btn.setAttribute('data-val', lbl);
                btn.innerHTML = '<span>' + lbl + '</span>';
                (function (val) {
                    btn.addEventListener('click', function () {
                        applyStartTime(val, true);
                        closePopover();
                    });
                })(lbl);
                if (lbl === cur || (!selectedEl && curMin !== null && m >= curMin)) {
                    selectedEl = btn;
                }
                frag.appendChild(btn);
            }
            pop.innerHTML = '';
            pop.appendChild(frag);
            pop.classList.add('is-open');
            startTimeWrap.classList.add('is-open');
            activeInstance = api;
            positionPopover(pop, startTimeWrap);
            if (selectedEl) {
                pop.scrollTop = Math.max(0, selectedEl.offsetTop - pop.clientHeight / 2 + selectedEl.offsetHeight / 2);
            }
        }

        function openEndPopover() {
            if (isAllDay()) return;
            var pop = ensurePopover();
            if (activeInstance === api && pop.classList.contains('is-open') && endTimeWrap.classList.contains('is-open')) {
                closePopover();
                return;
            }
            closePopover();
            var sMin = hhmmToMin(startTimeEl.value);
            if (sMin === null) sMin = 9 * 60;
            var curDur = computeDurationMin();
            var frag = document.createDocumentFragment();
            var selectedEl = null;

            // Slots estilo Google Calendar: 15, 30, 45 min, depois intervalos de 30 min até 12h + até fim do dia
            var offsets = [15, 30, 45, 60, 90, 120, 150, 180, 210, 240, 300, 360, 420, 480, 540, 600, 660, 720];
            var seen = {};
            offsets.forEach(function (off) {
                var endTotal = sMin + off;
                var dayOff = Math.floor(endTotal / 1440);
                var lbl = minToHhmm(endTotal);
                var key = dayOff + '_' + lbl;
                if (seen[key]) return;
                seen[key] = true;
                var btn = document.createElement('button');
                btn.type = 'button';
                var isSel = curDur === off;
                btn.className = 'mtp-opt' + (isSel ? ' is-selected' : '');
                var daySuffix = dayOff > 0 ? (' (+' + dayOff + 'd)') : '';
                btn.innerHTML = '<span>' + lbl + daySuffix + '</span><span class="mtp-opt-dur">' + formatDuration(off) + '</span>';
                (function (val, dOff) {
                    btn.addEventListener('click', function () {
                        applyEndTime(val, dOff);
                        closePopover();
                    });
                })(lbl, dayOff);
                if (isSel) selectedEl = btn;
                frag.appendChild(btn);
            });

            // Caso o usuário tenha escolhido um horário livre no mesmo dia fora dos offsets padrão
            var nextQ = Math.ceil((sMin + 1) / 15) * 15;
            if (nextQ < 1440 && !seen['0_' + minToHhmm(nextQ)] && nextQ - sMin < 15) {
                var qBtn = document.createElement('button');
                qBtn.type = 'button';
                qBtn.className = 'mtp-opt';
                var qLbl = minToHhmm(nextQ);
                var qDur = nextQ - sMin;
                qBtn.innerHTML = '<span>' + qLbl + '</span><span class="mtp-opt-dur">' + formatDuration(qDur) + '</span>';
                qBtn.addEventListener('click', function () {
                    applyEndTime(qLbl, 0);
                    closePopover();
                });
                frag.insertBefore(qBtn, frag.firstChild);
            }

            pop.innerHTML = '';
            pop.appendChild(frag);
            pop.classList.add('is-open');
            endTimeWrap.classList.add('is-open');
            activeInstance = api;
            positionPopover(pop, endTimeWrap);
            if (selectedEl) {
                pop.scrollTop = Math.max(0, selectedEl.offsetTop - pop.clientHeight / 2 + selectedEl.offsetHeight / 2);
            }
        }

        startDateNative.addEventListener('change', function () {
            var v = startDateNative.value;
            if (!v) return;
            var prevIni = startDateEl.value;
            var prevFim = endDateEl.value;
            var daySpan = Math.max(0, diffDaysYmd(prevIni, prevFim));
            startDateEl.value = v;
            if (!prevFim || prevFim < v || daySpan === 0) {
                endDateEl.value = v;
            } else if (daySpan > 0) {
                endDateEl.value = addDaysYmd(v, daySpan);
            }
            emitChange(startDateEl);
            emitChange(endDateEl);
            notifyChanged();
        });

        endDateNative.addEventListener('change', function () {
            var v = endDateNative.value;
            if (!v) return;
            if (startDateEl.value && v < startDateEl.value) {
                v = startDateEl.value;
                endDateNative.value = v;
            }
            endDateEl.value = v;
            emitChange(endDateEl);
            notifyChanged();
        });

        startDateBtn.addEventListener('click', function () {
            if (typeof startDateNative.showPicker === 'function') {
                try { startDateNative.showPicker(); return; } catch (e) {}
            }
            startDateNative.focus();
            startDateNative.click();
        });

        endDateBtn.addEventListener('click', function () {
            if (typeof endDateNative.showPicker === 'function') {
                try { endDateNative.showPicker(); return; } catch (e) {}
            }
            endDateNative.focus();
            endDateNative.click();
        });

        toggleEndDateBtn.addEventListener('click', function () {
            showEndDateManually = true;
            syncFromInputs();
        });

        removeEndDateBtn.addEventListener('click', function () {
            showEndDateManually = false;
            endDateEl.value = startDateEl.value;
            emitChange(endDateEl);
            notifyChanged();
        });

        function handleTimeTyping(inputEl, isStart) {
            var raw = inputEl.value;
            // Permite digitação natural de 4 dígitos (ex: 1651 -> 16:51)
            if (/^\d{4}$/.test(raw)) {
                raw = raw.slice(0, 2) + ':' + raw.slice(2, 4);
                inputEl.value = raw;
            }
            var norm = normalizeHhmm(raw);
            if (!norm) return;
            if (isStart) {
                startTimeEl.value = norm;
                emitChange(startTimeEl);
            } else {
                endTimeEl.value = norm;
                emitChange(endTimeEl);
            }
            // Atualiza apenas a badge sem reescrever o campo enquanto usuário digita
            var durMin = computeDurationMin();
            durPill.classList.remove('is-invalid', 'is-allday');
            if (durMin === null || durMin <= 0) {
                durPill.textContent = 'Ajustar horário';
                durPill.classList.add('is-invalid');
            } else {
                lastDurationMin = durMin;
                durPill.textContent = formatDuration(durMin);
            }
            var chipEls = chipsRow.querySelectorAll('.mtp-dur-chip');
            for (var i = 0; i < chipEls.length; i++) {
                var cv = parseInt(chipEls[i].getAttribute('data-mtp-dur'), 10);
                chipEls[i].classList.toggle('is-active', durMin === cv);
            }
            if (typeof options.onChange === 'function') options.onChange();
        }

        startTimeInput.addEventListener('input', function () { handleTimeTyping(startTimeInput, true); });
        endTimeInput.addEventListener('input', function () { handleTimeTyping(endTimeInput, false); });

        startTimeInput.addEventListener('blur', function () {
            var norm = normalizeHhmm(startTimeInput.value);
            if (norm) {
                applyStartTime(norm, false);
            } else {
                startTimeInput.value = normalizeHhmm(startTimeEl.value) || '09:00';
            }
        });
        endTimeInput.addEventListener('blur', function () {
            var norm = normalizeHhmm(endTimeInput.value);
            if (norm) {
                applyEndTime(norm);
            } else {
                endTimeInput.value = normalizeHhmm(endTimeEl.value) || '10:00';
            }
        });

        startTimeInput.addEventListener('keydown', function (ev) {
            if (ev.key === 'Enter') { ev.preventDefault(); startTimeInput.blur(); closePopover(); }
            if (ev.key === 'ArrowDown') { ev.preventDefault(); openStartPopover(); }
        });
        endTimeInput.addEventListener('keydown', function (ev) {
            if (ev.key === 'Enter') { ev.preventDefault(); endTimeInput.blur(); closePopover(); }
            if (ev.key === 'ArrowDown') { ev.preventDefault(); openEndPopover(); }
        });

        startTimeBtn.addEventListener('click', function (ev) {
            ev.stopPropagation();
            openStartPopover();
        });
        endTimeBtn.addEventListener('click', function (ev) {
            ev.stopPropagation();
            openEndPopover();
        });

        chipsRow.addEventListener('click', function (ev) {
            var btn = ev.target.closest ? ev.target.closest('.mtp-dur-chip') : null;
            if (!btn) return;
            var dur = parseInt(btn.getAttribute('data-mtp-dur'), 10);
            if (dur > 0) applyDuration(dur);
        });

        if (allDayEl) {
            allDayEl.addEventListener('change', syncFromInputs);
        }

        var api = {
            syncFromInputs: syncFromInputs,
            setMode: function (nextMode) {
                mode = nextMode || 'default';
                titleEl.textContent = mode === 'permanencia' ? 'Chegada e saída' : 'Data e horário';
            },
            close: closePopover,
            _clearOpenClass: function () {
                startTimeWrap.classList.remove('is-open');
                endTimeWrap.classList.remove('is-open');
            },
            _ownsTarget: function (t) {
                return root.contains(t);
            }
        };

        syncFromInputs();
        return api;
    }

    window.MaposTimePicker = {
        mount: mount,
        closeAll: closePopover,
        formatDuration: formatDuration
    };
})(window);
