(function (window, document, $) {
    'use strict';

    var state = {
        active: false,
        stream: null,
        detector: null,
        zxingReader: null,
        zxingPromise: null,
        rafId: 0,
        facingMode: 'environment',
        torchOn: false,
        lastCode: '',
        lastAt: 0,
        targetInput: null,
        triggerSearch: false,
        onDetected: null
    };

    var modalEl = null;
    var $modal = null;

    function getZxingUrl() {
        var meta = document.querySelector('meta[name="mapos-zxing-url"]');
        return meta ? String(meta.getAttribute('content') || '').trim() : '';
    }

    function setStatus(msg, isErr) {
        var el = document.getElementById('maposScanStatus');
        if (!el) return;
        el.textContent = msg || '';
        el.classList.toggle('is-error', !!isErr);
    }

    function beepOk() {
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

    function stopCamera() {
        state.active = false;
        state.torchOn = false;
        if (state.rafId) {
            cancelAnimationFrame(state.rafId);
            state.rafId = 0;
        }
        if (state.zxingReader) {
            try { state.zxingReader.reset(); } catch (e) {}
            state.zxingReader = null;
        }
        if (state.stream) {
            try {
                state.stream.getTracks().forEach(function (t) {
                    try { t.stop(); } catch (e) {}
                });
            } catch (e) {}
            state.stream = null;
        }
        var video = document.getElementById('maposScanVideo');
        if (video) {
            try { video.pause(); } catch (e) {}
            video.srcObject = null;
        }
        var torchBtn = document.getElementById('maposScanTorchBtn');
        if (torchBtn) {
            torchBtn.classList.add('is-hidden');
            torchBtn.classList.remove('is-on');
        }
    }

    function flashTarget(input) {
        if (!input) return;
        input.classList.remove('is-scan-flash');
        void input.offsetWidth;
        input.classList.add('is-scan-flash');
        setTimeout(function () {
            input.classList.remove('is-scan-flash');
        }, 900);
    }

    function applyCode(code) {
        var clean = String(code || '').trim();
        if (!clean) return;
        stopCamera();
        if ($modal) {
            $modal.modal('hide');
        }

        var inp = state.targetInput;
        var trig = state.triggerSearch;
        var cb = state.onDetected;

        if (inp) {
            inp.value = clean;
            inp.dispatchEvent(new Event('input', { bubbles: true }));
            inp.dispatchEvent(new Event('change', { bubbles: true }));
            try {
                inp.dispatchEvent(new CustomEvent('mapos:barcode-scanned', {
                    bubbles: true,
                    detail: { code: clean, triggerSearch: !!trig }
                }));
            } catch (e) {
                if ($) {
                    $(inp).trigger('mapos:barcode-scanned', [{ code: clean, triggerSearch: !!trig }]);
                }
            }
            flashTarget(inp);
            try { inp.focus(); } catch (e) {}
        }

        if (typeof cb === 'function') {
            cb(clean);
        }
    }

    function loadZxing() {
        if (window.ZXing && typeof window.ZXing.BrowserMultiFormatReader === 'function') {
            return Promise.resolve(window.ZXing);
        }
        if (state.zxingPromise) {
            return state.zxingPromise;
        }
        var url = getZxingUrl();
        if (!url) {
            return Promise.reject(new Error('Leitor alternativo indisponível.'));
        }
        state.zxingPromise = new Promise(function (resolve, reject) {
            var script = document.createElement('script');
            script.src = url;
            script.async = true;
            script.onload = function () {
                if (window.ZXing && typeof window.ZXing.BrowserMultiFormatReader === 'function') {
                    resolve(window.ZXing);
                } else {
                    state.zxingPromise = null;
                    reject(new Error('Biblioteca ZXing inválida.'));
                }
            };
            script.onerror = function () {
                state.zxingPromise = null;
                reject(new Error('Falha ao carregar leitor alternativo.'));
            };
            document.head.appendChild(script);
        });
        return state.zxingPromise;
    }

    function startZxingFallback(stream, video) {
        setStatus('Ativando leitor alternativo...', false);
        loadZxing().then(function (ZX) {
            if (!state.active || !video) return;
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
            state.zxingReader = reader;
            setStatus('Aponte a câmera para o código de barras.', false);
            reader.decodeFromStream(stream, video, function (result) {
                if (!state.active || !result) return;
                var val = String(typeof result.getText === 'function' ? result.getText() : (result.text || '')).trim();
                var now = Date.now();
                if (val && (val !== state.lastCode || now - state.lastAt > 1500)) {
                    state.lastCode = val;
                    state.lastAt = now;
                    beepOk();
                    applyCode(val);
                }
            }).catch(function () {
                if (state.active) {
                    setStatus('Não foi possível iniciar o leitor automático. Digite o código abaixo.', true);
                }
            });
        }).catch(function () {
            if (state.active) {
                setStatus('Este navegador não possui leitura automática nativa. Digite ou cole o código abaixo.', true);
            }
        });
    }

    function loopBarcode() {
        if (!state.active || !state.detector) return;
        var video = document.getElementById('maposScanVideo');
        if (!video || video.readyState < 2) {
            state.rafId = requestAnimationFrame(loopBarcode);
            return;
        }
        state.detector.detect(video).then(function (codes) {
            if (!state.active) return;
            if (Array.isArray(codes) && codes.length > 0) {
                var val = String(codes[0].rawValue || '').trim();
                var now = Date.now();
                if (val && (val !== state.lastCode || now - state.lastAt > 1500)) {
                    state.lastCode = val;
                    state.lastAt = now;
                    beepOk();
                    applyCode(val);
                    return;
                }
            }
            state.rafId = requestAnimationFrame(loopBarcode);
        }).catch(function () {
            if (state.active) {
                state.rafId = requestAnimationFrame(loopBarcode);
            }
        });
    }

    function requestCameraStream(facingMode) {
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

    function startCamera() {
        stopCamera();
        state.active = true;
        if (!window.isSecureContext) {
            setStatus('A câmera exige conexão segura HTTPS. Digite o código abaixo.', true);
            return;
        }
        if (!navigator.mediaDevices || typeof navigator.mediaDevices.getUserMedia !== 'function') {
            setStatus('Câmera indisponível neste navegador. Digite o código abaixo.', true);
            return;
        }
        setStatus('Solicitando acesso à câmera...', false);
        requestCameraStream(state.facingMode).then(function (stream) {
            if (!state.active) {
                stream.getTracks().forEach(function (t) { t.stop(); });
                return;
            }
            state.stream = stream;
            var video = document.getElementById('maposScanVideo');
            if (video) {
                video.srcObject = stream;
                video.play().catch(function () {});
            }
            try {
                var track = stream.getVideoTracks()[0];
                var caps = (track && typeof track.getCapabilities === 'function') ? track.getCapabilities() : null;
                var torchBtn = document.getElementById('maposScanTorchBtn');
                if (torchBtn) torchBtn.classList.toggle('is-hidden', !(caps && caps.torch));
            } catch (e) {}

            if ('BarcodeDetector' in window) {
                var prepare = (typeof window.BarcodeDetector.getSupportedFormats === 'function')
                    ? window.BarcodeDetector.getSupportedFormats().catch(function () { return ['ean_13', 'ean_8', 'code_128', 'code_39', 'qr_code']; })
                    : Promise.resolve(['ean_13', 'ean_8', 'code_128', 'code_39', 'upc_a', 'upc_e', 'qr_code']);
                prepare.then(function (fmts) {
                    if (!state.active) return;
                    try {
                        state.detector = new window.BarcodeDetector({ formats: fmts });
                        setStatus('Aponte a câmera para o código de barras.', false);
                        loopBarcode();
                    } catch (err) {
                        startZxingFallback(stream, video);
                    }
                });
            } else {
                startZxingFallback(stream, video);
            }
        }).catch(function (err) {
            if (!state.active) return;
            var name = (err && err.name) ? err.name : '';
            if (name === 'NotAllowedError' || name === 'PermissionDeniedError' || name === 'SecurityError') {
                setStatus('Permissão de câmera bloqueada. Autorize o acesso no navegador ou digite o código abaixo.', true);
            } else if (name === 'NotFoundError' || name === 'DevicesNotFoundError') {
                setStatus('Nenhuma câmera encontrada neste dispositivo. Digite o código abaixo.', true);
            } else if (name === 'NotReadableError' || name === 'TrackStartError') {
                setStatus('A câmera está em uso por outro aplicativo. Feche o outro app ou digite o código abaixo.', true);
            } else {
                setStatus('Não foi possível iniciar a câmera (' + (name || 'erro') + '). Digite o código abaixo.', true);
            }
        });
    }

    function ensureModal() {
        if (modalEl && modalEl.parentNode) {
            return modalEl;
        }
        var wrap = document.createElement('div');
        wrap.innerHTML = ''
            + '<div id="maposBarcodeScannerModal" class="modal hide fade mapos-barcode-modal mapos-modal-zeroscroll" tabindex="-1" role="dialog" aria-labelledby="maposScanTitle" aria-hidden="true">'
            + '  <div class="modal-header">'
            + '    <h5 id="maposScanTitle"><i class="bx bx-barcode-reader"></i> Leitor pela Câmera</h5>'
            + '    <button type="button" class="close" data-dismiss="modal" aria-label="Fechar">×</button>'
            + '  </div>'
            + '  <div class="modal-body">'
            + '    <div class="mapos-modal-scroll-area mapos-scan-body">'
            + '      <div class="mapos-scan-stage" id="maposScanStage">'
            + '        <video id="maposScanVideo" playsinline muted autoplay></video>'
            + '        <div class="mapos-scan-reticle" aria-hidden="true"><div class="mapos-scan-laser"></div></div>'
            + '      </div>'
            + '      <div class="mapos-scan-status" id="maposScanStatus">Iniciando câmera...</div>'
            + '      <div class="mapos-scan-controls">'
            + '        <button type="button" class="button btn btn-inverse" id="maposScanSwitchBtn">'
            + '          <span class="button__icon"><i class="bx bx-refresh"></i></span>'
            + '          <span class="button__text2">Alternar câmera</span>'
            + '        </button>'
            + '        <button type="button" class="button btn btn-warning is-hidden" id="maposScanTorchBtn">'
            + '          <span class="button__icon"><i class="bx bx-bulb"></i></span>'
            + '          <span class="button__text2">Lanterna</span>'
            + '        </button>'
            + '      </div>'
            + '      <div class="mapos-scan-manual-wrap">'
            + '        <label for="maposScanManualInput">Digitar ou colar código manualmente</label>'
            + '        <div class="mapos-scan-manual-row">'
            + '          <input type="text" id="maposScanManualInput" placeholder="EAN / código de barras..." autocomplete="off" />'
            + '          <button type="button" class="button btn btn-success" id="maposScanManualBtn">'
            + '            <span class="button__icon"><i class="bx bx-check"></i></span>'
            + '            <span class="button__text2">Aplicar</span>'
            + '          </button>'
            + '        </div>'
            + '      </div>'
            + '    </div>'
            + '  </div>'
            + '  <div class="modal-footer">'
            + '    <button type="button" class="button btn btn-inverse" data-dismiss="modal" aria-hidden="true">'
            + '      <span class="button__icon"><i class="bx bx-x"></i></span>'
            + '      <span class="button__text2">Fechar</span>'
            + '    </button>'
            + '  </div>'
            + '</div>';
        modalEl = wrap.firstElementChild;
        document.body.appendChild(modalEl);
        $modal = $(modalEl);

        $modal.on('show', function () {
            if (typeof window.MaposSyncVh === 'function') window.MaposSyncVh();
            $('html, body').addClass('mapos-scan-open');
        });
        $modal.on('hide hidden', function () {
            stopCamera();
            $('html, body').removeClass('mapos-scan-open');
        });

        var switchBtn = document.getElementById('maposScanSwitchBtn');
        if (switchBtn) {
            switchBtn.addEventListener('click', function () {
                state.facingMode = state.facingMode === 'environment' ? 'user' : 'environment';
                startCamera();
            });
        }

        var torchBtn = document.getElementById('maposScanTorchBtn');
        if (torchBtn) {
            torchBtn.addEventListener('click', function () {
                if (!state.stream) return;
                try {
                    var track = state.stream.getVideoTracks()[0];
                    if (track && typeof track.applyConstraints === 'function') {
                        state.torchOn = !state.torchOn;
                        track.applyConstraints({ advanced: [{ torch: state.torchOn }] }).then(function () {
                            torchBtn.classList.toggle('is-on', state.torchOn);
                        }).catch(function () {
                            state.torchOn = false;
                        });
                    }
                } catch (e) {}
            });
        }

        var manualInp = document.getElementById('maposScanManualInput');
        var manualBtn = document.getElementById('maposScanManualBtn');
        if (manualBtn && manualInp) {
            manualBtn.addEventListener('click', function () {
                var val = manualInp.value.trim();
                if (!val) {
                    setStatus('Digite ou cole um código antes de aplicar.', true);
                    manualInp.focus();
                    return;
                }
                beepOk();
                applyCode(val);
            });
            manualInp.addEventListener('keydown', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    manualBtn.click();
                }
            });
        }

        window.addEventListener('pagehide', stopCamera);
        window.addEventListener('beforeunload', stopCamera);

        return modalEl;
    }

    function openScanner(opts) {
        opts = opts || {};
        ensureModal();
        if (typeof window.MaposSyncVh === 'function') window.MaposSyncVh();

        var target = opts.targetInput || null;
        if (typeof target === 'string') {
            target = document.querySelector(target);
        }
        state.targetInput = target || null;
        state.triggerSearch = !!opts.triggerSearch;
        state.onDetected = typeof opts.onDetected === 'function' ? opts.onDetected : null;
        state.lastCode = '';
        state.lastAt = 0;

        var titleEl = document.getElementById('maposScanTitle');
        if (titleEl) {
            var ttl = String(opts.title || 'Leitor pela Câmera').trim();
            titleEl.innerHTML = '<i class="bx bx-barcode-reader"></i> ';
            titleEl.appendChild(document.createTextNode(ttl));
        }
        var manualInp = document.getElementById('maposScanManualInput');
        if (manualInp) manualInp.value = '';

        if ($modal) {
            $modal.modal('show');
        }
        startCamera();
    }

    $(document).on('click', '[data-mapos-barcode-btn]', function (e) {
        e.preventDefault();
        e.stopPropagation();
        var btn = this;
        var sel = btn.getAttribute('data-target') || '';
        var target = sel ? document.querySelector(sel) : null;
        if (!target) {
            var wrap = btn.closest('.mapos-barcode-field');
            if (wrap) target = wrap.querySelector('input');
        }
        openScanner({
            targetInput: target,
            triggerSearch: btn.getAttribute('data-trigger-search') === '1',
            title: btn.getAttribute('data-title') || 'Leitor pela Câmera'
        });
    });

    function getOrCreateDupAlert(inp) {
        var anchor = inp.closest('.mapos-barcode-field') || inp;
        var next = anchor.nextElementSibling;
        if (next && next.classList && next.classList.contains('mapos-barcode-dup-alert')) {
            return next;
        }
        var box = document.createElement('div');
        box.className = 'mapos-barcode-dup-alert';
        box.setAttribute('role', 'status');
        box.style.display = 'none';
        if (anchor.parentNode) {
            anchor.parentNode.insertBefore(box, anchor.nextSibling);
        }
        return box;
    }

    function hideDupAlert(inp) {
        inp.classList.remove('is-dup-warn');
        var anchor = inp.closest('.mapos-barcode-field') || inp;
        var next = anchor.nextElementSibling;
        if (next && next.classList && next.classList.contains('mapos-barcode-dup-alert')) {
            next.style.display = 'none';
            next.textContent = '';
        }
    }

    function renderDupAlert(inp, itens) {
        var box = getOrCreateDupAlert(inp);
        box.innerHTML = '';
        var first = itens[0];
        var icon = document.createElement('i');
        icon.className = 'bx bx-error-circle';
        box.appendChild(icon);

        var txt = document.createElement('span');
        txt.className = 'mapos-barcode-dup-text';
        var label = 'Código já usado em #' + first.id + (first.descricao ? ' — ' + first.descricao : '');
        if (itens.length > 1) {
            var extra = itens.length - 1;
            label += ' (+' + extra + (extra === 1 ? ' outro' : ' outros') + ')';
        }
        txt.textContent = label + ' ';
        if (first.url) {
            var link = document.createElement('a');
            link.href = first.url;
            link.target = '_blank';
            link.rel = 'noopener noreferrer';
            link.textContent = 'Abrir';
            txt.appendChild(link);
        }
        box.appendChild(txt);
        box.style.display = 'flex';
        inp.classList.add('is-dup-warn');
    }

    function runDupCheck(inp) {
        var url = String(inp.getAttribute('data-dup-check-url') || '').trim();
        if (!url) return;
        var cod = String(inp.value || '').trim();
        var seq = (parseInt(inp.getAttribute('data-dup-seq') || '0', 10) || 0) + 1;
        inp.setAttribute('data-dup-seq', String(seq));
        if (cod.length < 3) {
            hideDupAlert(inp);
            return;
        }
        var excl = String(inp.getAttribute('data-dup-exclude-id') || '0').trim();
        var sep = url.indexOf('?') === -1 ? '?' : '&';
        var fullUrl = url + sep + 'cod=' + encodeURIComponent(cod) + '&excluir_id=' + encodeURIComponent(excl);

        if (typeof window.fetch === 'function') {
            window.fetch(fullUrl, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
                .then(function (r) { return r.ok ? r.json() : null; })
                .then(function (res) {
                    if (parseInt(inp.getAttribute('data-dup-seq') || '0', 10) !== seq) return;
                    if (res && res.ok && res.duplicado && Array.isArray(res.itens) && res.itens.length > 0) {
                        renderDupAlert(inp, res.itens);
                    } else {
                        hideDupAlert(inp);
                    }
                })
                .catch(function () {});
        } else if ($ && typeof $.getJSON === 'function') {
            $.getJSON(fullUrl, function (res) {
                if (parseInt(inp.getAttribute('data-dup-seq') || '0', 10) !== seq) return;
                if (res && res.ok && res.duplicado && Array.isArray(res.itens) && res.itens.length > 0) {
                    renderDupAlert(inp, res.itens);
                } else {
                    hideDupAlert(inp);
                }
            });
        }
    }

    var dupTimers = new WeakMap();
    function scheduleDupCheck(inp, delayMs) {
        if (!inp || !inp.getAttribute || !inp.getAttribute('data-dup-check-url')) return;
        var prev = dupTimers.get(inp);
        if (prev) clearTimeout(prev);
        if (!delayMs) {
            runDupCheck(inp);
            return;
        }
        dupTimers.set(inp, setTimeout(function () {
            runDupCheck(inp);
        }, delayMs));
    }

    document.addEventListener('mapos:barcode-scanned', function (e) {
        var inp = e.target;
        if (inp && inp.getAttribute && inp.getAttribute('data-dup-check-url')) {
            scheduleDupCheck(inp, 0);
        }
    }, true);

    document.addEventListener('input', function (e) {
        var inp = e.target;
        if (inp && inp.getAttribute && inp.getAttribute('data-dup-check-url')) {
            scheduleDupCheck(inp, 350);
        }
    }, true);

    document.addEventListener('change', function (e) {
        var inp = e.target;
        if (inp && inp.getAttribute && inp.getAttribute('data-dup-check-url')) {
            scheduleDupCheck(inp, 100);
        }
    }, true);

    window.MaposBarcodeScanner = {
        open: openScanner,
        close: function () {
            stopCamera();
            if ($modal) $modal.modal('hide');
        }
    };
})(window, document, window.jQuery);
