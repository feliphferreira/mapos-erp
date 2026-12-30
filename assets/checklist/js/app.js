// App Logic
document.addEventListener('DOMContentLoaded', function () {

    // --- DUAL SIGNATURE PADS (CLIENTE E TÉCNICO NA SAÍDA) ---
    function initDualSignaturePad(cfg) {
        const canvas = document.getElementById(cfg.canvasId);
        const input = document.getElementById(cfg.inputId);
        const statusEl = document.getElementById(cfg.statusId);
        const clearBtn = document.getElementById(cfg.clearBtnId);
        if (!canvas || !input) return null;

        let savedUrl = (input.value && input.value.indexOf('data:image/png;base64,') === 0) ? input.value : '';
        let padInstance = null;
        let lastCssWidth = 0;
        let isDrawingFallback = false;

        function setStatus(filled, text) {
            if (!statusEl) return;
            statusEl.textContent = text;
            statusEl.classList.toggle('is-filled', !!filled);
        }

        function drawSavedOnCanvas() {
            if (!savedUrl) return;
            const img = new Image();
            img.onload = function () {
                const ctx = canvas.getContext('2d');
                const cssW = canvas.offsetWidth || 300;
                const cssH = canvas.offsetHeight || 150;
                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, cssW, cssH);
                ctx.drawImage(img, 0, 0, cssW, cssH);
            };
            img.src = savedUrl;
        }

        function configureSize(force) {
            const cssW = canvas.offsetWidth || 300;
            const cssH = canvas.offsetHeight || 150;
            if (!force && cssW === lastCssWidth && canvas.width > 0) return;
            lastCssWidth = cssW;

            const ratio = Math.max(window.devicePixelRatio || 1, 1);
            canvas.width = Math.round(cssW * ratio);
            canvas.height = Math.round(cssH * ratio);
            const ctx = canvas.getContext('2d');
            ctx.setTransform(1, 0, 0, 1, 0, 0);
            ctx.scale(ratio, ratio);
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, cssW, cssH);
            drawSavedOnCanvas();
        }

        configureSize(true);

        function exportSignature() {
            const url = canvas.toDataURL('image/png');
            savedUrl = url;
            input.value = url;
            setStatus(true, 'Assinatura capturada');
        }

        if (typeof SignaturePad !== 'undefined') {
            padInstance = new SignaturePad(canvas, {
                backgroundColor: 'rgb(255, 255, 255)',
                penColor: '#0f172a',
                minWidth: 1.1,
                maxWidth: 2.6
            });
            padInstance.addEventListener('endStroke', function () {
                if (!padInstance.isEmpty()) {
                    exportSignature();
                }
            });
        } else {
            const fCtx = canvas.getContext('2d');
            fCtx.strokeStyle = '#0f172a';
            fCtx.lineWidth = 2.2;
            fCtx.lineCap = 'round';
            fCtx.lineJoin = 'round';

            function getPt(e) {
                const rect = canvas.getBoundingClientRect();
                const t = e.touches && e.touches[0] ? e.touches[0] : (e.changedTouches && e.changedTouches[0] ? e.changedTouches[0] : null);
                const cx = t ? t.clientX : e.clientX;
                const cy = t ? t.clientY : e.clientY;
                return { x: cx - rect.left, y: cy - rect.top };
            }
            function startFallback(e) {
                if (e.cancelable) e.preventDefault();
                isDrawingFallback = true;
                const pt = getPt(e);
                fCtx.beginPath();
                fCtx.moveTo(pt.x, pt.y);
            }
            function moveFallback(e) {
                if (!isDrawingFallback) return;
                if (e.cancelable) e.preventDefault();
                const pt = getPt(e);
                fCtx.lineTo(pt.x, pt.y);
                fCtx.stroke();
            }
            function stopFallback() {
                if (!isDrawingFallback) return;
                isDrawingFallback = false;
                exportSignature();
            }
            canvas.addEventListener('mousedown', startFallback);
            window.addEventListener('mousemove', moveFallback);
            window.addEventListener('mouseup', stopFallback);
            canvas.addEventListener('touchstart', startFallback, { passive: false });
            canvas.addEventListener('touchmove', moveFallback, { passive: false });
            canvas.addEventListener('touchend', stopFallback);
        }

        if (savedUrl) {
            drawSavedOnCanvas();
            setStatus(true, 'Assinatura salva carregada');
        } else {
            setStatus(false, 'Assine no quadro acima');
        }

        function clearAll() {
            savedUrl = '';
            input.value = '';
            if (padInstance) {
                padInstance.clear();
            } else {
                const ctx = canvas.getContext('2d');
                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, canvas.offsetWidth || 300, canvas.offsetHeight || 150);
            }
            setStatus(false, 'Assine no quadro acima');
        }

        if (clearBtn) {
            clearBtn.addEventListener('click', clearAll);
        }

        window.addEventListener('resize', function () {
            configureSize(false);
        });

        const form = canvas.closest('form');
        if (form) {
            form.addEventListener('submit', function () {
                if (padInstance && !padInstance.isEmpty()) {
                    savedUrl = canvas.toDataURL('image/png');
                }
                input.value = savedUrl;
            }, true);
        }

        return { clear: clearAll };
    }

    initDualSignaturePad({
        canvasId: 'clientSignaturePad',
        inputId: 'clientSignatureInput',
        statusId: 'clientSignatureStatus',
        clearBtnId: 'btnClearClientSig'
    });
    initDualSignaturePad({
        canvasId: 'techSignaturePad',
        inputId: 'techSignatureInput',
        statusId: 'techSignatureStatus',
        clearBtnId: 'btnClearTechSig'
    });

    // --- AUTO-FETCH OS & CLIENT DATA FROM MAPOS ---
    const osIdInput = document.getElementById('os_id_input');
    const btnFetchOs = document.getElementById('btnFetchOs');
    const osSyncBadge = document.getElementById('osSyncBadge');

    function fetchOsDataFromMapos(osId, forceOverwrite = false) {
        if (!osId || !window.ChecklistSiteUrl) return;
        const url = window.ChecklistSiteUrl + '/buscar_os?os_id=' + encodeURIComponent(osId);

        fetch(url)
            .then(res => res.json())
            .then(data => {
                if (data && data.found) {
                    const clientInput = document.getElementById('client_name') || document.getElementById('client_name_input');
                    const contactInput = document.getElementById('client_contact') || document.getElementById('contact_input');
                    const modelInput = document.getElementById('device_model_input');
                    const obsInput = document.getElementById('observations_input');

                    if (clientInput && (forceOverwrite || !clientInput.value.trim())) {
                        clientInput.value = data.client_name || '';
                    }
                    if (contactInput && (forceOverwrite || !contactInput.value.trim())) {
                        contactInput.value = data.contact || '';
                    }
                    if (modelInput && (forceOverwrite || !modelInput.value.trim())) {
                        modelInput.value = data.device_model || '';
                    }
                    if (obsInput && !obsInput.value.trim() && data.observations) {
                        obsInput.value = data.observations;
                    }
                    if (osSyncBadge) {
                        osSyncBadge.classList.remove('d-none');
                    }
                } else if (osSyncBadge) {
                    osSyncBadge.classList.add('d-none');
                }
            })
            .catch(err => console.error('Erro ao buscar OS no MapOS:', err));
    }

    if (osIdInput) {
        osIdInput.addEventListener('change', function () {
            fetchOsDataFromMapos(this.value, true);
        });
        const clientInput = document.getElementById('client_name') || document.getElementById('client_name_input');
        if (osIdInput.value && clientInput && !clientInput.value.trim()) {
            fetchOsDataFromMapos(osIdInput.value, false);
        } else if (osIdInput.value && clientInput && clientInput.value.trim() && osSyncBadge) {
            osSyncBadge.classList.remove('d-none');
        }
    }

    if (btnFetchOs && osIdInput) {
        btnFetchOs.addEventListener('click', function () {
            fetchOsDataFromMapos(osIdInput.value, true);
        });
    }

    // --- SECURITY INDICATORS & PASSWORD TEXT HELPERS ---
    const pCanvas = document.getElementById('patternLockCanvas');
    const pInput = document.getElementById('patternInput');
    const pStatusEl = document.getElementById('patternStatusText');
    const passTextInput = document.getElementById('passwordTextInput') || document.querySelector('input[name="password_text"]');
    const badgeTabPattern = document.getElementById('badgeTabPattern');
    const badgeTabPassword = document.getElementById('badgeTabPassword');

    function updateSecurityIndicators() {
        const hasPatternSaved = !!(pInput && pInput.value && pInput.value.indexOf('data:image/png;base64,') === 0);
        const hasTextSaved = !!(passTextInput && passTextInput.value.trim() !== '');

        if (badgeTabPattern) {
            badgeTabPattern.classList.toggle('is-active', hasPatternSaved);
            badgeTabPattern.title = hasPatternSaved ? 'Padrão preenchido' : '';
        }
        if (badgeTabPassword) {
            badgeTabPassword.classList.toggle('is-active', hasTextSaved);
            badgeTabPassword.title = hasTextSaved ? 'Senha em texto preenchida' : '';
        }
    }

    if (passTextInput) {
        passTextInput.addEventListener('input', updateSecurityIndicators);
    }

    window.clearPasswordText = function () {
        if (passTextInput) {
            passTextInput.value = '';
            passTextInput.focus();
            updateSecurityIndicators();
        }
    };

    window.togglePasswordTextVisibility = function (btn) {
        if (!passTextInput) return;
        const isPassword = passTextInput.type === 'password';
        passTextInput.type = isPassword ? 'text' : 'password';
        if (btn) {
            const icon = btn.querySelector('i');
            if (icon) {
                icon.className = isPassword ? 'bx bx-hide' : 'bx bx-show';
            }
        }
    };

    // --- PATTERN LOCK LOGIC ---
    let pCtx = null;
    let dots = [];
    let isDrawingPattern = false;
    let patternPath = [];
    let savedPatternDataUrl = (pInput && pInput.value && pInput.value.indexOf('data:image/png;base64,') === 0)
        ? pInput.value
        : '';

    function renderSavedPatternOnCanvas() {
        if (!pCanvas || !pCtx || !savedPatternDataUrl) return;
        const img = new Image();
        img.onload = function () {
            pCtx.clearRect(0, 0, pCanvas.width, pCanvas.height);
            pCtx.drawImage(img, 0, 0, pCanvas.width, pCanvas.height);
        };
        img.src = savedPatternDataUrl;
    }

    if (pCanvas && pInput) {
        pCtx = pCanvas.getContext('2d');
        const rows = 3;
        const cols = 3;
        const radius = 6;
        const gap = pCanvas.width / 4;

        for (let r = 1; r <= rows; r++) {
            for (let c = 1; c <= cols; c++) {
                dots.push({ x: c * gap, y: r * gap });
            }
        }

        function drawPatternGrid() {
            pCtx.clearRect(0, 0, pCanvas.width, pCanvas.height);

            if (patternPath.length > 1) {
                pCtx.beginPath();
                pCtx.lineWidth = 6;
                pCtx.strokeStyle = '#0f172a';
                pCtx.lineCap = 'round';
                pCtx.lineJoin = 'round';
                pCtx.moveTo(dots[patternPath[0]].x, dots[patternPath[0]].y);
                for (let i = 1; i < patternPath.length; i++) {
                    pCtx.lineTo(dots[patternPath[i]].x, dots[patternPath[i]].y);
                }
                pCtx.stroke();

                // Seta indicando a direção final do desenho
                const lastIdx = patternPath[patternPath.length - 1];
                const prevIdx = patternPath[patternPath.length - 2];
                const p1 = dots[prevIdx];
                const p2 = dots[lastIdx];
                const angle = Math.atan2(p2.y - p1.y, p2.x - p1.x);
                const headLen = 16;

                pCtx.beginPath();
                pCtx.moveTo(p2.x + 4 * Math.cos(angle), p2.y + 4 * Math.sin(angle));
                pCtx.lineTo(p2.x - headLen * Math.cos(angle - Math.PI / 5), p2.y - headLen * Math.sin(angle - Math.PI / 5));
                pCtx.lineTo(p2.x - headLen * Math.cos(angle + Math.PI / 5), p2.y - headLen * Math.sin(angle + Math.PI / 5));
                pCtx.closePath();
                pCtx.fillStyle = '#0f172a';
                pCtx.fill();
            }

            dots.forEach((dot, index) => {
                const isFirst = patternPath.length > 0 && patternPath[0] === index;
                const isSelected = patternPath.includes(index);

                pCtx.beginPath();
                pCtx.arc(dot.x, dot.y, isSelected ? 12 : 10, 0, Math.PI * 2);
                pCtx.strokeStyle = isFirst ? '#10b981' : (isSelected ? '#48C0C0' : '#cbd5e1');
                pCtx.lineWidth = 2;
                pCtx.stroke();

                pCtx.beginPath();
                pCtx.arc(dot.x, dot.y, isFirst ? radius + 1.5 : radius, 0, Math.PI * 2);
                pCtx.fillStyle = isFirst ? '#10b981' : (isSelected ? '#48C0C0' : '#94a3b8');
                pCtx.fill();
            });
        }

        function getDotIndex(x, y) {
            return dots.findIndex(dot => Math.hypot(x - dot.x, y - dot.y) < 22);
        }

        function getSkippedMiddleDot(prevIdx, nextIdx) {
            const r1 = Math.floor(prevIdx / 3);
            const c1 = prevIdx % 3;
            const r2 = Math.floor(nextIdx / 3);
            const c2 = nextIdx % 3;

            if ((r1 + r2) % 2 === 0 && (c1 + c2) % 2 === 0) {
                const mid = ((r1 + r2) / 2) * 3 + ((c1 + c2) / 2);
                if (mid !== prevIdx && mid !== nextIdx) {
                    return mid;
                }
            }
            return -1;
        }

        function getCanvasCoords(e) {
            const rect = pCanvas.getBoundingClientRect();
            const touch = e.touches && e.touches[0] ? e.touches[0] : (e.changedTouches && e.changedTouches[0] ? e.changedTouches[0] : null);
            const clientX = touch ? touch.clientX : e.clientX;
            const clientY = touch ? touch.clientY : e.clientY;
            const scaleX = rect.width > 0 ? (pCanvas.width / rect.width) : 1;
            const scaleY = rect.height > 0 ? (pCanvas.height / rect.height) : 1;
            return {
                x: (clientX - rect.left) * scaleX,
                y: (clientY - rect.top) * scaleY
            };
        }

        function updatePattern(e) {
            if (e.cancelable) {
                e.preventDefault();
            }
            const pt = getCanvasCoords(e);
            const index = getDotIndex(pt.x, pt.y);
            if (index !== -1 && !patternPath.includes(index)) {
                if (patternPath.length > 0) {
                    const prevIdx = patternPath[patternPath.length - 1];
                    const midIdx = getSkippedMiddleDot(prevIdx, index);
                    if (midIdx !== -1 && !patternPath.includes(midIdx)) {
                        patternPath.push(midIdx);
                    }
                }
                patternPath.push(index);
                drawPatternGrid();
                if (pStatusEl) {
                    pStatusEl.textContent = 'Sequência: ' + patternPath.map(i => i + 1).join(' → ');
                    pStatusEl.classList.add('is-filled');
                }
            }
        }

        function endPattern() {
            if (!isDrawingPattern) return;
            isDrawingPattern = false;

            if (patternPath.length >= 2) {
                savedPatternDataUrl = pCanvas.toDataURL('image/png');
                pInput.value = savedPatternDataUrl;
                if (pStatusEl) {
                    pStatusEl.textContent = 'Padrão pronto: ' + patternPath.map(i => i + 1).join(' → ');
                    pStatusEl.classList.add('is-filled');
                }
            } else {
                patternPath = [];
                drawPatternGrid();
                if (savedPatternDataUrl) {
                    pInput.value = savedPatternDataUrl;
                    renderSavedPatternOnCanvas();
                    if (pStatusEl) {
                        pStatusEl.textContent = 'Padrão salvo carregado';
                        pStatusEl.classList.add('is-filled');
                    }
                } else {
                    pInput.value = '';
                    if (pStatusEl) {
                        pStatusEl.textContent = 'Desenhe conectando ao menos 2 pontos';
                        pStatusEl.classList.remove('is-filled');
                    }
                }
            }
            updateSecurityIndicators();
        }

        pCanvas.addEventListener('mousedown', (e) => {
            isDrawingPattern = true;
            patternPath = [];
            drawPatternGrid();
            updatePattern(e);
        });
        window.addEventListener('mousemove', (e) => {
            if (isDrawingPattern) updatePattern(e);
        });
        window.addEventListener('mouseup', endPattern);

        pCanvas.addEventListener('touchstart', (e) => {
            isDrawingPattern = true;
            patternPath = [];
            drawPatternGrid();
            updatePattern(e);
        }, { passive: false });
        pCanvas.addEventListener('touchmove', (e) => {
            if (isDrawingPattern) updatePattern(e);
        }, { passive: false });
        window.addEventListener('touchend', endPattern);
        window.addEventListener('touchcancel', endPattern);

        drawPatternGrid();

        if (savedPatternDataUrl) {
            renderSavedPatternOnCanvas();
            if (pStatusEl) {
                pStatusEl.textContent = 'Padrão salvo carregado';
                pStatusEl.classList.add('is-filled');
            }
        } else if (pStatusEl) {
            pStatusEl.textContent = 'Desenhe conectando ao menos 2 pontos';
            pStatusEl.classList.remove('is-filled');
        }

        window.clearPattern = function () {
            patternPath = [];
            savedPatternDataUrl = '';
            pInput.value = '';
            drawPatternGrid();
            if (pStatusEl) {
                pStatusEl.textContent = 'Nenhum padrão desenhado';
                pStatusEl.classList.remove('is-filled');
            }
            updateSecurityIndicators();
        };
    }

    updateSecurityIndicators();

    // --- DEFECT PAD LOGIC ---
    const dCanvas = document.getElementById('defectPad');
    let defectPad;
    const bgImage = new Image();

    if (dCanvas) {
        const ratio = Math.max(window.devicePixelRatio || 1, 1);
        dCanvas.width = dCanvas.offsetWidth * ratio;
        dCanvas.height = dCanvas.offsetHeight * ratio;
        const ctx = dCanvas.getContext('2d');
        ctx.scale(ratio, ratio);

        bgImage.src = (window.MaposBaseUrl || '/') + 'assets/img/phone.svg';

        function drawBackground() {
            try {
                ctx.globalCompositeOperation = 'destination-over';
                ctx.drawImage(bgImage, 0, 0, 200, 300);
                ctx.globalCompositeOperation = 'source-over';
            } catch (e) { console.error('Error drawing bg', e); }
        }

        bgImage.onload = function () {
            const defectEl = document.getElementById('defectInput');
            const initialDefect = defectEl ? defectEl.value : '';
            if (initialDefect) {
                const savedImg = new Image();
                savedImg.onload = function () {
                    ctx.drawImage(savedImg, 0, 0, 200, 300);
                };
                savedImg.src = initialDefect;
            } else {
                drawBackground();
            }
        };

        defectPad = new SignaturePad(dCanvas, {
            backgroundColor: 'rgba(255, 255, 255, 0)',
            penColor: 'rgb(255, 0, 0)',
            minWidth: 2,
            maxWidth: 4
        });

        window.clearDefects = function () {
            defectPad.clear();
            drawBackground();
        };
    }

    // Sincroniza padrão e diagrama antes do envio em Entrada e Saída
    const checklistForm = document.getElementById('entryForm') || document.getElementById('exitForm');
    if (checklistForm) {
        checklistForm.addEventListener('submit', function () {
            if (isDrawingPattern && patternPath.length >= 2 && pCanvas && pInput) {
                isDrawingPattern = false;
                savedPatternDataUrl = pCanvas.toDataURL('image/png');
                pInput.value = savedPatternDataUrl;
            } else if (pInput && savedPatternDataUrl && !pInput.value) {
                pInput.value = savedPatternDataUrl;
            }

            if (defectPad && dCanvas) {
                const ctx = dCanvas.getContext('2d');
                ctx.globalCompositeOperation = 'destination-over';
                ctx.drawImage(bgImage, 0, 0, 200, 300);
                ctx.globalCompositeOperation = 'source-over';
                const defectEl = document.getElementById('defectInput');
                if (defectEl) {
                    defectEl.value = dCanvas.toDataURL('image/png');
                }
            }
        });
    }

    // --- TOGGLE CARDS DE AVARIAS (ESTADO FÍSICO) ---
    document.querySelectorAll('.chk-damage-toggle input[type="checkbox"]').forEach(function (chk) {
        const card = chk.closest('.chk-damage-toggle');
        if (card) {
            card.classList.toggle('is-checked', chk.checked);
            chk.addEventListener('change', function () {
                card.classList.toggle('is-checked', chk.checked);
            });
        }
    });

    // --- PÍLULAS INTERATIVAS DA TABELA DE TESTES (1 CLIQUE) ---
    let activeTestFilter = 'all';
    const testsCounterEl = document.getElementById('chkTestsVerifiedCounter');

    function isTestedStatus(st) {
        return st !== '' && st !== '-' && st !== 'não verificado';
    }

    function applyTestsFilterAndCounter() {
        const rows = document.querySelectorAll('.tests-table tbody tr[data-test-key]');
        let verifiedCount = 0;
        rows.forEach(function (row) {
            const st = row.getAttribute('data-test-status') || 'não verificado';
            if (isTestedStatus(st)) {
                verifiedCount++;
            }
            let visible = true;
            if (activeTestFilter === 'pending') {
                visible = !isTestedStatus(st);
            } else if (activeTestFilter === 'issues') {
                visible = (st === 'Não' || st === '+/-');
            }
            row.classList.toggle('is-hidden-by-filter', !visible);
        });
        if (testsCounterEl) {
            testsCounterEl.textContent = verifiedCount + ' / ' + rows.length + ' verificados';
        }
    }

    function setRowTestStatus(row, newStatus) {
        if (!row) return;
        const hiddenInput = row.querySelector('.chk-test-status-input');
        if (hiddenInput) {
            hiddenInput.value = newStatus;
        }
        row.setAttribute('data-test-status', newStatus);
        row.querySelectorAll('.chk-st-btn').forEach(function (btn) {
            btn.classList.toggle('is-active', btn.getAttribute('data-status') === newStatus);
        });
    }

    document.addEventListener('click', function (e) {
        const stBtn = e.target.closest('.chk-st-btn');
        if (stBtn) {
            const row = stBtn.closest('tr[data-test-key]');
            const newStatus = stBtn.getAttribute('data-status') || 'não verificado';
            setRowTestStatus(row, newStatus);
            applyTestsFilterAndCounter();
            return;
        }

        const filterPill = e.target.closest('.chk-filter-pill[data-filter]');
        if (filterPill) {
            const wrap = filterPill.closest('.chk-filter-pills');
            if (wrap) {
                wrap.querySelectorAll('.chk-filter-pill').forEach(function (p) {
                    p.classList.remove('is-active');
                });
            }
            filterPill.classList.add('is-active');
            activeTestFilter = filterPill.getAttribute('data-filter') || 'all';
            applyTestsFilterAndCounter();
        }
    });

    const btnMarkAllSim = document.getElementById('btnChkMarkAllSim');
    if (btnMarkAllSim) {
        btnMarkAllSim.addEventListener('click', function () {
            document.querySelectorAll('.tests-table tbody tr[data-test-key]').forEach(function (row) {
                setRowTestStatus(row, 'Sim');
            });
            applyTestsFilterAndCounter();
        });
    }

    const btnClearAllTests = document.getElementById('btnChkClearAllTests');
    if (btnClearAllTests) {
        btnClearAllTests.addEventListener('click', function () {
            document.querySelectorAll('.tests-table tbody tr[data-test-key]').forEach(function (row) {
                setRowTestStatus(row, 'não verificado');
            });
            applyTestsFilterAndCounter();
        });
    }

    if (document.querySelector('.tests-table tbody tr[data-test-key]')) {
        applyTestsFilterAndCounter();
    }

    // Arraste horizontal com mouse nas pílulas de filtro (desktop/touch)
    document.querySelectorAll('.chk-filter-pills, .chk-dash-pills').forEach(function (track) {
        let isDown = false;
        let startX = 0;
        let startScroll = 0;
        track.addEventListener('mousedown', function (e) {
            isDown = true;
            startX = e.pageX - track.offsetLeft;
            startScroll = track.scrollLeft;
        });
        window.addEventListener('mouseup', function () { isDown = false; });
        track.addEventListener('mousemove', function (e) {
            if (!isDown) return;
            const x = e.pageX - track.offsetLeft;
            if (Math.abs(x - startX) > 4) {
                e.preventDefault();
                track.scrollLeft = startScroll - (x - startX);
            }
        });
    });
});

// Funções compartilhadas pelos formulários de Entrada e Saída
window.maskCurrency = function (input) {
    let value = String(input.value || '').replace(/\D/g, '');
    if (value === '') {
        input.value = '';
        return;
    }
    value = parseInt(value, 10).toString();
    if (value === 'NaN') value = '0';
    if (value.length === 1) value = '00' + value;
    if (value.length === 2) value = '0' + value;

    const integerPart = value.slice(0, -2);
    const decimalPart = value.slice(-2);
    const formattedInteger = integerPart.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    input.value = formattedInteger + ',' + decimalPart;
};

window.escapeHtmlSafe = function (str) {
    return String(str).replace(/[&<>"']/g, function (ch) {
        return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch];
    });
};

window.copyImei = function (event, btn) {
    event.preventDefault();
    const imeiEl = document.getElementById('imei_entry');
    const imei = imeiEl ? imeiEl.value.trim() : '';
    const href = btn.getAttribute('href') || '#';

    if (imei) {
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(imei).catch(function () {});
        } else {
            const tempInput = document.createElement('input');
            tempInput.value = imei;
            document.body.appendChild(tempInput);
            tempInput.select();
            document.execCommand('copy');
            document.body.removeChild(tempInput);
        }
        const originalHtml = btn.innerHTML;
        btn.innerHTML = '<i class="bi bi-check2"></i> IMEI Copiado!';
        setTimeout(() => { btn.innerHTML = originalHtml; }, 2200);
    }

    window.open(href, '_blank', 'noopener');
};

window.addBudgetRow = function () {
    const container = document.getElementById('budgetsContainer');
    const tpl = document.getElementById('budgetRowTemplate');
    if (container && tpl) {
        container.appendChild(tpl.content.cloneNode(true));
    }
};

window.removeBudgetRow = function (btn) {
    const row = btn ? btn.closest('.budget-row') : null;
    if (row) row.remove();
};

window.openWhatsApp = function (inputId) {
    const el = document.getElementById(inputId);
    let phone = (el ? el.value : '').replace(/\D/g, '');
    if (phone.length < 10) {
        if (typeof Swal !== 'undefined') {
            Swal.fire('Atenção', 'Número de telefone inválido para WhatsApp.', 'warning');
        } else {
            alert('Número de telefone inválido para WhatsApp.');
        }
        return;
    }
    if (phone.length === 10 || phone.length === 11) {
        phone = '55' + phone;
    }
    window.open('https://api.whatsapp.com/send?phone=' + encodeURIComponent(phone), '_blank', 'noopener');
};
