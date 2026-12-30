(function (window, document, $) {
    'use strict';

    function getCsrfPayload() {
        var out = {};
        var tokenMeta = document.querySelector('meta[name="csrf-token-name"]');
        var cookieMeta = document.querySelector('meta[name="csrf-cookie-name"]');
        if (tokenMeta && cookieMeta) {
            var tn = tokenMeta.getAttribute('content');
            var cn = cookieMeta.getAttribute('content');
            if (tn && cn) {
                var m = document.cookie.match(new RegExp('(?:^|; )' + cn.replace(/([.$?*|{}()[\]\\/+^])/g, '\\$1') + '=([^;]*)'));
                if (m) {
                    out[tn] = decodeURIComponent(m[1]);
                    return out;
                }
            }
        }
        var hiddenToken = document.querySelector('input[type="hidden"][name*="csrf" i], input[type="hidden"][name="MAPOS_CSRF_TOKEN"]');
        if (hiddenToken && hiddenToken.name && hiddenToken.value) {
            out[hiddenToken.name] = hiddenToken.value;
        }
        return out;
    }

    function syncCsrfFromResponse() {
        var tm = document.querySelector('meta[name="csrf-token-name"]');
        var cm = document.querySelector('meta[name="csrf-cookie-name"]');
        if (tm && cm && typeof window.setCsrfTokenInAllForms === 'function') {
            window.setCsrfTokenInAllForms(tm.getAttribute('content'), cm.getAttribute('content'));
        }
    }

    function escHtml(s) {
        return String(s || '').replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    var state = {
        targetType: 'produto',
        targetId: 0,
        tempToken: '',
        tituloSugerido: '',
        onSaved: null,
        originalImg: null,
        baseForBgImg: null,
        currentImg: null,
        isBanner: false,
        bgOutput: 'white', // 'white' | 'transparent'
        bgMode: 'ai',      // 'ai' | 'fast' | 'api'
        cropActive: false,
        cropRatio: 'free',
        cropRect: { x: 0.08, y: 0.08, w: 0.84, h: 0.84 },
        cropStageBox: { x: 0, y: 0, w: 0, h: 0 },
        lastSourceLabel: '',
        busy: false,
        lastSearchSeq: 0,
        iaModulePromise: null
    };

    var $modal = null;
    var canvas = null;
    var ctx = null;

    function baseAdminUrl() {
        if (window.VitrineAdminBaseUrl) {
            return String(window.VitrineAdminBaseUrl).replace(/\/+$/, '');
        }
        var metaBase = document.querySelector('meta[name="base-url"]');
        var root = metaBase ? String(metaBase.getAttribute('content') || '').replace(/\/+$/, '') : '';
        return root + '/index.php/vitrine_admin';
    }

    function setProgress(msg, isErr, pct) {
        var el = document.getElementById('vitEstProgress');
        var barWrap = document.getElementById('vitEstBarWrap');
        var bar = document.getElementById('vitEstBar');
        if (el) {
            el.textContent = msg || '';
            el.style.color = isErr ? '#dc2626' : '';
        }
        if (barWrap && bar) {
            if (typeof pct === 'number' && pct >= 0 && pct <= 100) {
                barWrap.classList.add('is-active');
                bar.style.width = Math.round(pct) + '%';
            } else {
                barWrap.classList.remove('is-active');
                bar.style.width = '0%';
            }
        }
    }

    function syncMaposModalVh() {
        if (typeof window.MaposSyncVh === 'function') {
            window.MaposSyncVh();
            return;
        }
        var h = Math.round(window.visualViewport ? window.visualViewport.height : window.innerHeight);
        if (h >= 240) {
            document.documentElement.style.setProperty('--mapos-vh', h + 'px');
        }
    }

    function updateActionButtons() {
        var hasImg = !!state.currentImg && !state.busy;
        ['vitEstBtnRemoveBg', 'vitEstBtnResetOrig', 'vitEstBtnCropToggle'].forEach(function (id) {
            var b = document.getElementById(id);
            if (b) b.disabled = !hasImg || (id === 'vitEstBtnCropToggle' && state.cropActive);
        });
        var saveBtn = document.getElementById('vitEstBtnSave');
        if (saveBtn) saveBtn.disabled = !hasImg || state.cropActive;
        var cropBtn = document.getElementById('vitEstBtnCropToggle');
        if (cropBtn) cropBtn.classList.toggle('is-active', !!state.cropActive);
        var prevTab = document.getElementById('vitEstTabPreview');
        if (prevTab) prevTab.classList.toggle('has-image', !!state.currentImg);
    }

    function updateGoogleLink() {
        var a = document.getElementById('vitEstExtGoogleLink');
        var qEl = document.getElementById('vitEstSearchQuery');
        if (!a) return;
        var q = qEl ? qEl.value.trim() : '';
        var fb = document.getElementById('vitEstFundoBrancoCheck');
        var term = (q || state.tituloSugerido || 'produto') + ((fb && fb.checked) ? ' fundo branco' : '');
        a.href = 'https://www.google.com/search?tbm=isch&hl=pt-BR&gl=BR&q=' + encodeURIComponent(term);
    }

    function parseCropRatio(ratioStr) {
        if (ratioStr === '1:1') return 1;
        if (ratioStr === '4:3') return 4 / 3;
        if (ratioStr === '16:9') return 16 / 9;
        return 0;
    }

    function getImgAspect() {
        var img = state.currentImg;
        if (!img) return 1;
        var w = img.naturalWidth || img.width || 1;
        var h = img.naturalHeight || img.height || 1;
        return Math.max(0.01, w / Math.max(1, h));
    }

    function drawCropPreview() {
        if (!state.cropActive || !canvas || !ctx || !state.currentImg) return;
        var frame = document.getElementById('vitEstCanvasFrame');
        if (!frame) return;
        var img = state.currentImg;
        var iw = img.naturalWidth || img.width || 1;
        var ih = img.naturalHeight || img.height || 1;
        var maxSide = 1000;
        var scale = Math.min(1, maxSide / Math.max(iw, ih));
        var cw = Math.max(1, Math.round(iw * scale));
        var ch = Math.max(1, Math.round(ih * scale));

        canvas.width = cw;
        canvas.height = ch;
        canvas.style.display = 'block';
        ctx.clearRect(0, 0, cw, ch);
        if (state.bgOutput === 'white' || state.isBanner) {
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, cw, ch);
        }
        ctx.imageSmoothingEnabled = true;
        ctx.imageSmoothingQuality = 'high';
        ctx.drawImage(img, 0, 0, cw, ch);

        var fr = frame.getBoundingClientRect();
        var cr = canvas.getBoundingClientRect();
        if (cr.width > 0 && cr.height > 0 && fr.width > 0 && fr.height > 0) {
            state.cropStageBox = {
                x: cr.left - fr.left,
                y: cr.top - fr.top,
                w: cr.width,
                h: cr.height
            };
        }
    }

    function renderCropOverlay() {
        var box = document.getElementById('vitEstCropBox');
        if (!box || !state.cropActive) return;
        var sb = state.cropStageBox;
        var r = state.cropRect;
        if (sb.w <= 0 || sb.h <= 0) return;
        box.style.left = Math.round(sb.x + r.x * sb.w) + 'px';
        box.style.top = Math.round(sb.y + r.y * sb.h) + 'px';
        box.style.width = Math.max(12, Math.round(r.w * sb.w)) + 'px';
        box.style.height = Math.max(12, Math.round(r.h * sb.h)) + 'px';
    }

    function setCropRatio(ratio) {
        state.cropRatio = ratio || 'free';
        document.querySelectorAll('#vitEstCropRatioToggle button').forEach(function (btn) {
            btn.classList.toggle('is-active', btn.getAttribute('data-crop-ratio') === state.cropRatio);
        });
        var target = parseCropRatio(state.cropRatio);
        if (target > 0 && state.currentImg) {
            var imgAspect = getImgAspect();
            var normRatio = target / imgAspect;
            var nw = 0.88;
            var nh = nw / normRatio;
            if (nh > 0.88) {
                nh = 0.88;
                nw = nh * normRatio;
            }
            nw = Math.max(0.12, Math.min(1, nw));
            nh = Math.max(0.12, Math.min(1, nh));
            state.cropRect = {
                x: (1 - nw) / 2,
                y: (1 - nh) / 2,
                w: nw,
                h: nh
            };
        }
        renderCropOverlay();
    }

    function enterCropMode() {
        if (!state.currentImg || state.busy || state.cropActive) return;
        state.cropActive = true;
        var panel = document.getElementById('vitEstStagePanel');
        if (panel) panel.classList.add('is-cropping');
        state.cropRect = { x: 0.06, y: 0.06, w: 0.88, h: 0.88 };
        setCropRatio(state.isBanner ? '16:9' : 'free');
        updateActionButtons();
        setProgress('Ajuste a área e clique em Aplicar Recorte.', false);
        requestAnimationFrame(function () {
            drawCropPreview();
            renderCropOverlay();
        });
    }

    function exitCropMode(redrawStage) {
        state.cropActive = false;
        var panel = document.getElementById('vitEstStagePanel');
        if (panel) panel.classList.remove('is-cropping');
        if (redrawStage && state.currentImg) {
            drawImageOnStage(state.currentImg, state.currentImg !== state.originalImg);
        }
        updateActionButtons();
    }

    function rotateCurrentImage90() {
        if (!state.cropActive || !state.currentImg || state.busy) return;
        var img = state.currentImg;
        var iw = img.naturalWidth || img.width || 1;
        var ih = img.naturalHeight || img.height || 1;
        var out = document.createElement('canvas');
        out.width = ih;
        out.height = iw;
        var octx = out.getContext('2d');
        octx.imageSmoothingEnabled = true;
        octx.imageSmoothingQuality = 'high';
        octx.translate(ih / 2, iw / 2);
        octx.rotate(Math.PI / 2);
        octx.drawImage(img, -iw / 2, -ih / 2, iw, ih);
        var dataUrl = out.toDataURL('image/png');

        var rotImg = new Image();
        rotImg.onload = function () {
            state.currentImg = rotImg;
            state.baseForBgImg = rotImg;
            state.cropRect = { x: 0.06, y: 0.06, w: 0.88, h: 0.88 };
            drawCropPreview();
            setCropRatio(state.cropRatio);
            renderCropOverlay();
            setProgress('Imagem girada 90°.', false);
        };
        rotImg.src = dataUrl;
    }

    function applyCrop() {
        if (!state.cropActive || !state.currentImg || state.busy) return;
        var img = state.currentImg;
        var iw = img.naturalWidth || img.width || 1;
        var ih = img.naturalHeight || img.height || 1;
        var r = state.cropRect;
        var sx = Math.max(0, Math.min(iw - 1, Math.round(r.x * iw)));
        var sy = Math.max(0, Math.min(ih - 1, Math.round(r.y * ih)));
        var sw = Math.max(10, Math.min(iw - sx, Math.round(r.w * iw)));
        var sh = Math.max(10, Math.min(ih - sy, Math.round(r.h * ih)));

        var out = document.createElement('canvas');
        out.width = sw;
        out.height = sh;
        var octx = out.getContext('2d');
        octx.imageSmoothingEnabled = true;
        octx.imageSmoothingQuality = 'high';
        octx.drawImage(img, sx, sy, sw, sh, 0, 0, sw, sh);
        var dataUrl = out.toDataURL('image/png');

        exitCropMode(false);
        loadSrcIntoStage(dataUrl, false).then(function (croppedImg) {
            state.baseForBgImg = croppedImg;
            setProgress('Recorte aplicado.', false);
        }).catch(function () {
            setProgress('Falha ao aplicar recorte.', true);
        });
    }

    function drawImageOnStage(img, trimAlpha) {
        if (!canvas || !ctx || !img) return;
        var outW = state.isBanner ? 1400 : 1000;
        var outH = state.isBanner ? 600 : 1000;
        var padEl = document.getElementById('vitEstPadRange');
        var padPct = padEl ? (parseInt(padEl.value, 10) || 0) / 100 : 0.08;
        if (state.isBanner) padPct = 0;

        canvas.width = outW;
        canvas.height = outH;
        canvas.style.display = 'block';
        var ph = document.getElementById('vitEstPlaceholder');
        if (ph) ph.style.display = 'none';

        ctx.clearRect(0, 0, outW, outH);
        if (state.bgOutput === 'white' || state.isBanner) {
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, outW, outH);
        }

        var sx = 0, sy = 0, sw = img.naturalWidth || img.width, sh = img.naturalHeight || img.height;

        if (trimAlpha && sw > 0 && sh > 0) {
            var tmp = document.createElement('canvas');
            tmp.width = sw;
            tmp.height = sh;
            var tctx = tmp.getContext('2d');
            tctx.drawImage(img, 0, 0);
            var px = tctx.getImageData(0, 0, sw, sh).data;
            var minX = sw, minY = sh, maxX = -1, maxY = -1;
            for (var y = 0; y < sh; y++) {
                var rowOff = y * sw;
                for (var x = 0; x < sw; x++) {
                    if (px[(rowOff + x) * 4 + 3] > 18) {
                        if (x < minX) minX = x;
                        if (x > maxX) maxX = x;
                        if (y < minY) minY = y;
                        if (y > maxY) maxY = y;
                    }
                }
            }
            if (maxX >= minX && maxY >= minY) {
                sx = minX;
                sy = minY;
                sw = maxX - minX + 1;
                sh = maxY - minY + 1;
            }
        }

        var availW = Math.max(10, outW * (1 - padPct * 2));
        var availH = Math.max(10, outH * (1 - padPct * 2));
        var ratio = state.isBanner
            ? Math.max(outW / Math.max(1, sw), outH / Math.max(1, sh))
            : Math.min(availW / Math.max(1, sw), availH / Math.max(1, sh));

        var dw = sw * ratio;
        var dh = sh * ratio;
        var dx = (outW - dw) / 2;
        var dy = (outH - dh) / 2;

        ctx.imageSmoothingEnabled = true;
        ctx.imageSmoothingQuality = 'high';
        ctx.drawImage(img, sx, sy, sw, sh, dx, dy, dw, dh);
    }

    function loadSrcIntoStage(src, isOriginal) {
        return new Promise(function (resolve, reject) {
            var img = new Image();
            img.onload = function () {
                if (state.cropActive) {
                    exitCropMode(false);
                }
                if (isOriginal) {
                    state.originalImg = img;
                    state.baseForBgImg = img;
                }
                state.currentImg = img;
                drawImageOnStage(img, !isOriginal);
                updateActionButtons();
                resolve(img);
            };
            img.onerror = function () {
                reject(new Error('Falha ao carregar imagem para prévia.'));
            };
            img.src = src;
        });
    }

    function loadCrossOriginIntoStage(url) {
        return new Promise(function (resolve, reject) {
            var img = new Image();
            img.crossOrigin = 'anonymous';
            img.onload = function () {
                if (state.cropActive) {
                    exitCropMode(false);
                }
                state.originalImg = img;
                state.baseForBgImg = img;
                state.currentImg = img;
                drawImageOnStage(img, false);
                updateActionButtons();
                resolve(img);
            };
            img.onerror = function () {
                reject(new Error('Não foi possível baixar a imagem diretamente pelo navegador.'));
            };
            img.src = url;
        });
    }

    function resizeImageToCanvas(img, maxDim) {
        var sw = img.naturalWidth || img.width;
        var sh = img.naturalHeight || img.height;
        var scale = Math.min(1, maxDim / Math.max(1, Math.max(sw, sh)));
        var w = Math.max(1, Math.round(sw * scale));
        var h = Math.max(1, Math.round(sh * scale));
        var tmp = document.createElement('canvas');
        tmp.width = w;
        tmp.height = h;
        var tctx = tmp.getContext('2d');
        tctx.imageSmoothingEnabled = true;
        tctx.imageSmoothingQuality = 'high';
        tctx.drawImage(img, 0, 0, w, h);
        return tmp;
    }

    function estimarCorFundoDominante(data, w, h) {
        var samples = [];
        var stepX = Math.max(1, Math.floor(w / 4));
        var stepY = Math.max(1, Math.floor(h / 4));
        var pushSample = function (x, y) {
            var p = (y * w + x) * 4;
            var lum = 0.299 * data[p] + 0.587 * data[p + 1] + 0.114 * data[p + 2];
            samples.push({ r: data[p], g: data[p + 1], b: data[p + 2], lum: lum });
        };
        for (var x = 0; x < w; x += stepX) {
            pushSample(x, 0);
            pushSample(x, h - 1);
        }
        pushSample(w - 1, 0);
        pushSample(w - 1, h - 1);
        for (var y = stepY; y < h - 1; y += stepY) {
            pushSample(0, y);
            pushSample(w - 1, y);
        }
        // Ordena por luminosidade e tira média dos 60% mais claros (evita cantos com sombra/objeto)
        samples.sort(function (a, b) { return b.lum - a.lum; });
        var take = Math.max(4, Math.ceil(samples.length * 0.6));
        var r = 0, g = 0, b = 0;
        for (var i = 0; i < take; i++) {
            r += samples[i].r;
            g += samples[i].g;
            b += samples[i].b;
        }
        return {
            r: Math.round(r / take),
            g: Math.round(g / take),
            b: Math.round(b / take)
        };
    }

    function fastFloodWhiteClean() {
        var srcImg = state.baseForBgImg || state.originalImg;
        if (!srcImg) return;
        var tolEl = document.getElementById('vitEstTolRange');
        var tol = tolEl ? (parseInt(tolEl.value, 10) || 28) : 28;
        var featherMax = tol * 1.48;
        var tolSq = tol * tol;
        var featherMaxSq = featherMax * featherMax;

        var tmp = resizeImageToCanvas(srcImg, 1024);
        var w = tmp.width;
        var h = tmp.height;
        var tctx = tmp.getContext('2d');
        var imgData = tctx.getImageData(0, 0, w, h);
        var data = imgData.data;

        var bg = estimarCorFundoDominante(data, w, h);
        var visited = new Uint8Array(w * h);
        var queue = new Int32Array(w * h);
        var head = 0, tail = 0;

        function distSqAt(pos) {
            var p = pos * 4;
            var dr = data[p] - bg.r;
            var dg = data[p + 1] - bg.g;
            var db = data[p + 2] - bg.b;
            return dr * dr + dg * dg + db * db;
        }

        function pushIfBg(x, y) {
            if (x < 0 || x >= w || y < 0 || y >= h) return;
            var pos = y * w + x;
            if (visited[pos]) return;
            if (distSqAt(pos) <= tolSq) {
                visited[pos] = 1;
                queue[tail++] = pos;
            }
        }

        for (var x = 0; x < w; x++) {
            pushIfBg(x, 0);
            pushIfBg(x, h - 1);
        }
        for (var y = 0; y < h; y++) {
            pushIfBg(0, y);
            pushIfBg(w - 1, y);
        }

        while (head < tail) {
            var cur = queue[head++];
            data[cur * 4 + 3] = 0;
            var cx = cur % w;
            var cy = (cur - cx) / w;
            pushIfBg(cx + 1, cy);
            pushIfBg(cx - 1, cy);
            pushIfBg(cx, cy + 1);
            pushIfBg(cx, cy - 1);
        }

        // Feathering suave nas bordas adjacentes ao fundo removido
        var span = Math.max(1, featherMax - tol);
        for (var fy = 1; fy < h - 1; fy++) {
            var frow = fy * w;
            for (var fx = 1; fx < w - 1; fx++) {
                var fpos = frow + fx;
                if (visited[fpos]) continue;
                if (visited[fpos - 1] || visited[fpos + 1] || visited[fpos - w] || visited[fpos + w]) {
                    var dSq = distSqAt(fpos);
                    if (dSq < featherMaxSq) {
                        var dist = Math.sqrt(dSq);
                        var alphaFactor = Math.max(0, Math.min(1, (dist - tol) / span));
                        var ap = fpos * 4 + 3;
                        data[ap] = Math.round(data[ap] * alphaFactor);
                    }
                }
            }
        }

        tctx.putImageData(imgData, 0, 0);
        loadSrcIntoStage(tmp.toDataURL('image/png'), false).then(function () {
            setProgress('Fundo removido com suavização.', false);
        });
    }

    async function aiRemoveBackgroundClient() {
        var srcImg = state.baseForBgImg || state.originalImg;
        if (!srcImg || state.busy) return;
        state.busy = true;
        updateActionButtons();
        setProgress('Preparando IA...', false, 8);

        try {
            var tmp = resizeImageToCanvas(srcImg, 1024);
            var blobIn = await new Promise(function (resolve) {
                tmp.toBlob(resolve, 'image/png');
            });

            if (!state.iaModulePromise) {
                state.iaModulePromise = import('https://cdn.jsdelivr.net/npm/@imgly/background-removal@1.7.0/+esm');
            }
            var mod = await state.iaModulePromise;
            var outBlob = await mod.removeBackground(blobIn, {
                model: 'isnet_quint8',
                output: { format: 'image/png', quality: 0.9 },
                progress: function (key, cur, total) {
                    if (total > 0) {
                        var pct = Math.min(96, Math.max(10, Math.round((cur / total) * 100)));
                        setProgress('Removendo fundo: ' + pct + '%', false, pct);
                    }
                }
            });

            var reader = new FileReader();
            var rawDataUrl = await new Promise(function (resolve, reject) {
                reader.onload = function () { resolve(reader.result); };
                reader.onerror = reject;
                reader.readAsDataURL(outBlob);
            });

            // Pós-processamento: limpa halo residual de alfa muito baixo antes do auto-trim
            var cleanedUrl = await new Promise(function (resolve) {
                var tmpImg = new Image();
                tmpImg.onload = function () {
                    var c = document.createElement('canvas');
                    c.width = tmpImg.naturalWidth || tmpImg.width;
                    c.height = tmpImg.naturalHeight || tmpImg.height;
                    var cx = c.getContext('2d');
                    cx.drawImage(tmpImg, 0, 0);
                    var id = cx.getImageData(0, 0, c.width, c.height);
                    var d = id.data;
                    for (var i = 3; i < d.length; i += 4) {
                        if (d[i] < 14) d[i] = 0;
                        else if (d[i] > 245) d[i] = 255;
                    }
                    cx.putImageData(id, 0, 0);
                    resolve(c.toDataURL('image/png'));
                };
                tmpImg.onerror = function () { resolve(rawDataUrl); };
                tmpImg.src = rawDataUrl;
            });

            await loadSrcIntoStage(cleanedUrl, false);
            setProgress('Fundo removido com IA.', false);
        } catch (err) {
            setProgress('IA indisponível no navegador. Aplicando remoção rápida...', true);
            fastFloodWhiteClean();
        } finally {
            state.busy = false;
            updateActionButtons();
        }
    }

    function removeBgViaServerApi() {
        if (!canvas || state.busy) return;
        state.busy = true;
        updateActionButtons();
        setProgress('Processando via remove.bg...', false, 35);

        var payload = Object.assign({
            imagem_base64: canvas.toDataURL('image/png')
        }, getCsrfPayload());

        $.ajax({
            url: baseAdminUrl() + '/remover_fundo_api',
            type: 'POST',
            dataType: 'json',
            data: payload
        }).done(function (res) {
            syncCsrfFromResponse(res);
            if (res && res.ok && res.data_uri) {
                loadSrcIntoStage(res.data_uri, false).then(function () {
                    setProgress(res.rotacionou ? 'Fundo removido (chave alternativa).' : 'Fundo removido via remove.bg.', false);
                });
            } else if (res && res.fallback_local) {
                setProgress((res.erro || 'Limite atingido.') + ' Usando IA local...', true);
                state.busy = false;
                aiRemoveBackgroundClient();
            } else {
                setProgress((res && res.erro) || 'Erro na API remove.bg.', true);
            }
        }).fail(function (xhr) {
            var msg = 'Falha ao chamar API remove.bg.';
            if (xhr.responseJSON && xhr.responseJSON.erro) msg = xhr.responseJSON.erro;
            setProgress(msg + ' Tentando IA local...', true);
            state.busy = false;
            aiRemoveBackgroundClient();
        }).always(function () {
            state.busy = false;
            updateActionButtons();
        });
    }

    function runSelectedBgRemoval() {
        if (!(state.baseForBgImg || state.originalImg) || state.busy || state.cropActive) return;
        if (state.bgMode === 'fast') {
            fastFloodWhiteClean();
        } else if (state.bgMode === 'api') {
            removeBgViaServerApi();
        } else {
            aiRemoveBackgroundClient();
        }
    }

    function switchTab(tabName) {
        var targetTab = tabName || 'pesquisa';
        if (targetTab === 'preview' && window.innerWidth > 760) {
            targetTab = 'pesquisa';
        }
        var modalEl = document.getElementById('vitrineEstudioModal');
        if (modalEl) {
            modalEl.classList.toggle('is-mob-preview', targetTab === 'preview');
        }
        document.querySelectorAll('#vitEstTabs .vit-est-pill').forEach(function (btn) {
            var isAct = btn.getAttribute('data-est-tab') === targetTab;
            btn.classList.toggle('is-active', isAct);
            if (isAct && typeof btn.scrollIntoView === 'function') {
                try {
                    btn.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'nearest' });
                } catch (e) {
                    btn.scrollIntoView(false);
                }
            }
        });
        if (targetTab !== 'preview') {
            document.querySelectorAll('#vitrineEstudioModal .vit-est-pane').forEach(function (pane) {
                pane.classList.toggle('is-active', pane.getAttribute('data-est-pane') === targetTab);
            });
        }
    }

    function setBgOutput(mode) {
        state.bgOutput = mode === 'transparent' ? 'transparent' : 'white';
        var frame = document.getElementById('vitEstCanvasFrame');
        if (frame) frame.classList.toggle('is-transparent-bg', state.bgOutput === 'transparent' && !state.isBanner);
        document.querySelectorAll('#vitEstBgOutputToggle button').forEach(function (btn) {
            btn.classList.toggle('is-active', btn.getAttribute('data-bg-out') === state.bgOutput);
        });
        if (state.currentImg) {
            drawImageOnStage(state.currentImg, state.currentImg !== state.originalImg);
        }
    }

    function setBgMode(mode) {
        state.bgMode = (mode === 'fast' || mode === 'api') ? mode : 'ai';
        document.querySelectorAll('#vitEstBgModeToggle button').forEach(function (btn) {
            btn.classList.toggle('is-active', btn.getAttribute('data-bg-mode') === state.bgMode);
        });
        var tolWrap = document.getElementById('vitEstTolWrap');
        if (tolWrap) tolWrap.style.display = state.bgMode === 'fast' ? '' : 'none';
    }

    function normalizeTextForMatch(str) {
        var s = String(str || '').toLowerCase();
        if (typeof s.normalize === 'function') {
            s = s.normalize('NFD').replace(/[\u0300-\u036f]/g, '');
        }
        return s.replace(/[^a-z0-9]+/g, ' ').trim();
    }

    function filterRelevantClientItems(itens, query) {
        var stops = {
            para: 1, com: 1, sem: 1, por: 1, das: 1, dos: 1, uma: 1, uns: 1, umas: 1, que: 1,
            mini: 1, micro: 1, super: 1, ultra: 1, pro: 1, max: 1, plus: 1, kit: 1, novo: 1, nova: 1,
            original: 1, fundo: 1, branco: 1, branca: 1, preto: 1, preta: 1, azul: 1, verde: 1,
            rosa: 1, ouro: 1, prata: 1, grande: 1, pequeno: 1, pequena: 1, portatil: 1,
            eletrico: 1, eletrica: 1, digital: 1, usb: 1, led: 1, full: 1, tipo: 1, modelo: 1
        };
        var tokens = normalizeTextForMatch(query).split(' ').filter(function (w) {
            return w.length >= 3 && !stops[w];
        });
        if (!tokens.length) return itens;
        return itens.filter(function (it) {
            var hay = ' ' + normalizeTextForMatch((it.titulo || '') + ' ' + (it.url || '')) + ' ';
            return tokens.some(function (tk) { return hay.indexOf(tk) !== -1; });
        });
    }

    function renderSearchResults(itens, statusText, fonteLabel) {
        var statusEl = document.getElementById('vitEstSearchStatus');
        var gridEl = document.getElementById('vitEstResultsGrid');
        if (!gridEl) return;
        gridEl.innerHTML = '';
        state.lastSourceLabel = fonteLabel || '';
        if (statusEl) {
            var fonteSuffix = fonteLabel ? ' via ' + fonteLabel : '';
            statusEl.textContent = statusText || (itens.length
                ? itens.length + ' resultado(s)' + fonteSuffix + '. Clique para selecionar.'
                : 'Nenhuma foto encontrada. Tente outro termo ou use o link acima.');
        }
        itens.forEach(function (item) {
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'vit-est-thumb-btn';
            btn.title = item.titulo || 'Importar imagem';
            var img = document.createElement('img');
            img.src = item.thumb || item.url;
            img.alt = item.titulo || '';
            img.loading = 'lazy';
            img.onerror = function () {
                if (this.src !== item.url && item.url) {
                    this.src = item.url;
                } else {
                    btn.style.display = 'none';
                }
            };
            btn.appendChild(img);
            btn.addEventListener('click', function () {
                gridEl.querySelectorAll('.vit-est-thumb-btn').forEach(function (b) { b.classList.remove('is-selected'); });
                btn.classList.add('is-selected');
                importImageUrl(item.url, item.thumb || '');
            });
            gridEl.appendChild(btn);
        });
    }

    function simplifySearchTerm(raw) {
        var clean = String(raw || '').replace(/[,;|]+/g, ' ').replace(/\s+/g, ' ').trim();
        var parts = clean.split(' ').filter(Boolean);
        return parts.slice(0, 3).join(' ') || clean;
    }

    function fallbackWikimediaClient(query, seq, serverBlocked) {
        var terms = [String(query || '').replace(/[,;|]+/g, ' ').replace(/\s+/g, ' ').trim()];
        var shortTerm = simplifySearchTerm(query);
        if (shortTerm && terms.indexOf(shortTerm) === -1) terms.push(shortTerm);

        function tryTerm(idx) {
            if (seq !== state.lastSearchSeq) return;
            if (idx >= terms.length) {
                renderSearchResults(
                    [],
                    serverBlocked
                        ? 'A hospedagem bloqueou a busca externa. Use o link do Google Imagens acima e cole com Ctrl+V.'
                        : 'Nenhuma foto encontrada. Tente um termo mais curto ou use o link acima.'
                );
                return;
            }
            var qTry = terms[idx];
            var url = 'https://commons.wikimedia.org/w/api.php?action=query&generator=search&gsrsearch='
                + encodeURIComponent(qTry + ' filetype:bitmap')
                + '&gsrnamespace=6&gsrlimit=14&prop=imageinfo&iiprop=url|mime&iiurlwidth=600&format=json&origin=*';
            fetch(url)
                .then(function (r) { return r.ok ? r.json() : null; })
                .then(function (json) {
                    if (seq !== state.lastSearchSeq) return;
                    var pages = (json && json.query && json.query.pages) ? Object.values(json.query.pages) : [];
                    var itens = [];
                    pages.forEach(function (pg) {
                        var ii = pg && pg.imageinfo && pg.imageinfo[0];
                        if (ii && ii.url) {
                            itens.push({
                                url: ii.url,
                                thumb: ii.thumburl || ii.url,
                                titulo: String(pg.title || qTry).replace(/^File:/i, ''),
                                fonte: 'Wikimedia'
                            });
                        }
                    });
                    var itensFiltrados = filterRelevantClientItems(itens, query);
                    if (itensFiltrados.length > 0) {
                        renderSearchResults(itensFiltrados, '', 'Wikimedia');
                    } else {
                        tryTerm(idx + 1);
                    }
                })
                .catch(function () {
                    if (seq !== state.lastSearchSeq) return;
                    tryTerm(idx + 1);
                });
        }
        tryTerm(0);
    }

    function fallbackOpenverseClient(query, seq, serverBlocked) {
        var statusEl = document.getElementById('vitEstSearchStatus');
        if (statusEl) statusEl.textContent = 'Buscando em fonte alternativa...';
        var terms = [String(query || '').replace(/[,;|]+/g, ' ').replace(/\s+/g, ' ').trim()];
        var shortTerm = simplifySearchTerm(query);
        if (shortTerm && terms.indexOf(shortTerm) === -1) terms.push(shortTerm);

        function tryTerm(idx) {
            if (seq !== state.lastSearchSeq) return;
            if (idx >= terms.length) {
                fallbackWikimediaClient(query, seq, serverBlocked);
                return;
            }
            fetch('https://api.openverse.org/v1/images/?q=' + encodeURIComponent(terms[idx]) + '&page_size=16')
                .then(function (r) { return r.ok ? r.json() : null; })
                .then(function (json) {
                    if (seq !== state.lastSearchSeq) return;
                    var results = (json && Array.isArray(json.results)) ? json.results : [];
                    var itens = results.filter(function (x) { return x && x.url; }).map(function (x) {
                        return {
                            url: x.url,
                            thumb: x.thumbnail || x.url,
                            titulo: x.title || terms[idx],
                            fonte: 'Openverse'
                        };
                    });
                    var itensFiltrados = filterRelevantClientItems(itens, query);
                    if (itensFiltrados.length > 0) {
                        renderSearchResults(itensFiltrados, '', 'Openverse');
                    } else {
                        tryTerm(idx + 1);
                    }
                })
                .catch(function () {
                    if (seq !== state.lastSearchSeq) return;
                    fallbackWikimediaClient(query, seq, serverBlocked);
                });
        }
        tryTerm(0);
    }

    function searchPhotosOnline() {
        var qEl = document.getElementById('vitEstSearchQuery');
        var q = qEl ? qEl.value.trim() : '';
        if (!q) {
            setProgress('Digite um termo para pesquisar.', true);
            if (qEl) qEl.focus();
            return;
        }
        updateGoogleLink();
        var seq = ++state.lastSearchSeq;
        var fb = document.getElementById('vitEstFundoBrancoCheck');
        var statusEl = document.getElementById('vitEstSearchStatus');
        var gridEl = document.getElementById('vitEstResultsGrid');
        if (statusEl) statusEl.textContent = 'Buscando fotos...';
        if (gridEl) gridEl.innerHTML = '';

        $.ajax({
            url: baseAdminUrl() + '/buscar_fotos_online',
            type: 'GET',
            dataType: 'json',
            timeout: 18000,
            data: { q: q, fundo_branco: (fb && fb.checked) ? 1 : 0 }
        }).done(function (res) {
            if (seq !== state.lastSearchSeq) return;
            syncCsrfFromResponse(res);
            var serverBlocked = !!(res && res.diagnostico === 'server_network_error');
            if (!res || !res.ok) {
                fallbackOpenverseClient(q, seq, serverBlocked);
                return;
            }
            var itens = Array.isArray(res.itens) ? res.itens : [];
            if (itens.length > 0) {
                var fonteMain = res.fonte_principal || res.fonte || (itens[0] && itens[0].fonte) || '';
                renderSearchResults(itens, '', fonteMain);
            } else {
                fallbackOpenverseClient(q, seq, serverBlocked);
            }
        }).fail(function () {
            if (seq !== state.lastSearchSeq) return;
            fallbackOpenverseClient(q, seq, false);
        });
    }

    function importImageUrl(url, thumbUrl) {
        if (!url || state.busy) return;
        state.busy = true;
        updateActionButtons();
        setProgress('Carregando imagem...', false, 30);

        var payload = Object.assign({ url: url, thumb_url: thumbUrl || '' }, getCsrfPayload());
        $.ajax({
            url: baseAdminUrl() + '/importar_foto_url',
            type: 'POST',
            dataType: 'json',
            timeout: 18000,
            data: payload
        }).done(function (res) {
            syncCsrfFromResponse(res);
            if (res && res.ok && res.data_uri) {
                loadSrcIntoStage(res.data_uri, true).then(function () {
                    setProgress('Foto pronta. Remova o fundo ou salve.', false);
                    if (window.innerWidth <= 760) switchTab('preview');
                });
            } else {
                loadCrossOriginIntoStage(thumbUrl || url).then(function () {
                    setProgress('Foto pronta. Remova o fundo ou salve.', false);
                    if (window.innerWidth <= 760) switchTab('preview');
                }).catch(function () {
                    setProgress((res && res.erro) || 'Não foi possível importar esta imagem.', true);
                });
            }
        }).fail(function (xhr) {
            loadCrossOriginIntoStage(thumbUrl || url).then(function () {
                setProgress('Foto pronta. Remova o fundo ou salve.', false);
                if (window.innerWidth <= 760) switchTab('preview');
            }).catch(function () {
                var msg = 'Falha ao importar imagem.';
                if (xhr.responseJSON && xhr.responseJSON.erro) msg = xhr.responseJSON.erro;
                setProgress(msg, true);
            });
        }).always(function () {
            state.busy = false;
            updateActionButtons();
        });
    }

    function generateAiImage() {
        var promptEl = document.getElementById('vitEstAiPrompt');
        var styleEl = document.getElementById('vitEstAiStyle');
        var prompt = promptEl ? promptEl.value.trim() : '';
        var estilo = styleEl ? styleEl.value : 'produto';
        if (!prompt || state.busy) {
            setProgress('Descreva o item para gerar a imagem.', true);
            return;
        }
        state.busy = true;
        updateActionButtons();
        setProgress('Gerando imagem...', false, 40);

        var payload = Object.assign({ prompt: prompt, estilo: estilo }, getCsrfPayload());
        $.ajax({
            url: baseAdminUrl() + '/gerar_imagem_ia',
            type: 'POST',
            dataType: 'json',
            timeout: 30000,
            data: payload
        }).done(function (res) {
            syncCsrfFromResponse(res);
            if (res && res.ok && res.data_uri) {
                loadSrcIntoStage(res.data_uri, true).then(function () {
                    setProgress('Imagem gerada. Ajuste ou salve.', false);
                });
            } else if (res && res.ok && res.direct_url) {
                loadCrossOriginIntoStage(res.direct_url).then(function () {
                    setProgress('Imagem gerada. Clique em Salvar.', false);
                }).catch(function (err) {
                    setProgress(err.message, true);
                });
            } else {
                setProgress((res && res.erro) || 'Falha ao gerar imagem.', true);
            }
        }).fail(function () {
            setProgress('Não foi possível conectar ao gerador de IA.', true);
        }).always(function () {
            state.busy = false;
            updateActionButtons();
        });
    }

    function handleFileBlob(file) {
        if (!file || !file.type || file.type.indexOf('image/') !== 0) {
            setProgress('Selecione uma imagem JPG, PNG ou WebP.', true);
            return;
        }
        var reader = new FileReader();
        reader.onload = function (ev) {
            loadSrcIntoStage(ev.target.result, true).then(function () {
                setProgress('Foto carregada. Remova o fundo ou salve.', false);
                if (window.innerWidth <= 760) switchTab('preview');
            });
        };
        reader.readAsDataURL(file);
    }

    function renderSavedStrip(fotos) {
        var strip = document.getElementById('vitEstSavedStrip');
        var list = document.getElementById('vitEstSavedList');
        if (!strip || !list) return;
        if (state.targetType !== 'produto' || !Array.isArray(fotos) || !fotos.length) {
            strip.style.display = 'none';
            list.innerHTML = '';
            return;
        }
        strip.style.display = 'block';
        list.innerHTML = fotos.map(function (f) {
            var isCapa = parseInt(f.principal, 10) === 1;
            return '<div class="vit-est-saved-item' + (isCapa ? ' is-capa' : '') + '">'
                + '<img src="' + escHtml(f.url) + '" alt="" class="vit-est-saved-preview" data-url="' + escHtml(f.url) + '">'
                + '<div class="vit-est-saved-actions">'
                + (isCapa
                    ? '<button type="button" class="is-capa-btn" disabled>Capa</button>'
                    : '<button type="button" class="vit-est-set-capa" data-id="' + f.id + '">Capa</button>')
                + '<button type="button" class="is-del vit-est-del-saved" data-id="' + f.id + '" title="Excluir"><i class="bx bx-trash"></i></button>'
                + '</div></div>';
        }).join('');
    }

    function loadSavedStripIfNeeded() {
        if (state.targetType !== 'produto') {
            renderSavedStrip([]);
            return;
        }
        $.getJSON(baseAdminUrl() + '/listar_fotos_produto', {
            produtos_id: state.targetId,
            temp_token: state.tempToken || ''
        }).done(function (res) {
            if (res && res.ok) {
                renderSavedStrip(res.fotos || []);
                if (typeof window.VitrineProdutoGaleriaRefresh === 'function') {
                    window.VitrineProdutoGaleriaRefresh(res.fotos || []);
                }
            }
        });
    }

    function saveStageToVitrine() {
        if (!canvas || !state.currentImg || state.busy) return;
        state.busy = true;
        updateActionButtons();
        setProgress('Salvando...', false, 60);

        var payload = Object.assign({
            target_type: state.targetType,
            target_id: state.targetId,
            temp_token: state.tempToken || '',
            imagem_base64: canvas.toDataURL('image/png')
        }, getCsrfPayload());

        $.ajax({
            url: baseAdminUrl() + '/salvar_midia_base64',
            type: 'POST',
            dataType: 'json',
            data: payload
        }).done(function (res) {
            syncCsrfFromResponse(res);
            if (res && res.ok) {
                setProgress('Foto salva!', false);
                if (Array.isArray(res.fotos)) {
                    renderSavedStrip(res.fotos);
                }
                if (typeof state.onSaved === 'function') {
                    state.onSaved(res);
                }
                if ($modal) $modal.modal('hide');
            } else {
                setProgress((res && res.erro) || 'Erro ao salvar imagem.', true);
            }
        }).fail(function (xhr) {
            var msg = 'Erro ao salvar foto.';
            if (xhr.responseJSON && xhr.responseJSON.erro) msg = xhr.responseJSON.erro;
            setProgress(msg, true);
        }).always(function () {
            state.busy = false;
            updateActionButtons();
        });
    }

    function bindModalEvents() {
        var modalEl = document.getElementById('vitrineEstudioModal');
        if (!modalEl || modalEl.getAttribute('data-estudio-bound') === '1') return;
        modalEl.setAttribute('data-estudio-bound', '1');

        if (modalEl.parentNode !== document.body) {
            document.body.appendChild(modalEl);
        }
        $modal = $(modalEl);
        canvas = document.getElementById('vitEstCanvas');
        ctx = canvas ? canvas.getContext('2d') : null;

        $modal.on('show', function () {
            syncMaposModalVh();
            $('html, body').addClass('vit-modal-open');
        });
        $modal.on('hidden', function () {
            $('html, body').removeClass('vit-modal-open');
        });
        window.addEventListener('resize', function () {
            syncMaposModalVh();
            if (window.innerWidth > 760 && modalEl.classList.contains('is-mob-preview')) {
                switchTab('pesquisa');
            }
            if (state.cropActive) {
                drawCropPreview();
                renderCropOverlay();
            }
        }, { passive: true });
        window.addEventListener('orientationchange', function () { setTimeout(syncMaposModalVh, 120); }, { passive: true });
        window.addEventListener('pageshow', syncMaposModalVh, { passive: true });
        if (window.visualViewport) {
            window.visualViewport.addEventListener('resize', syncMaposModalVh, { passive: true });
            window.visualViewport.addEventListener('scroll', syncMaposModalVh, { passive: true });
        }
        syncMaposModalVh();

        var tabsWrap = document.getElementById('vitEstTabs');
        var tabsDragged = false;
        if (tabsWrap && !tabsWrap.__dragBound) {
            tabsWrap.__dragBound = true;
            var isDown = false;
            var startX = 0;
            var startScroll = 0;
            tabsWrap.addEventListener('mousedown', function (e) {
                if (e.button !== 0) return;
                isDown = true;
                tabsDragged = false;
                startX = e.pageX;
                startScroll = tabsWrap.scrollLeft;
                tabsWrap.classList.add('is-dragging');
            });
            window.addEventListener('mousemove', function (e) {
                if (!isDown) return;
                var dx = e.pageX - startX;
                if (Math.abs(dx) > 5) tabsDragged = true;
                if (tabsDragged) {
                    tabsWrap.scrollLeft = startScroll - dx;
                }
            });
            window.addEventListener('mouseup', function () {
                if (!isDown) return;
                isDown = false;
                tabsWrap.classList.remove('is-dragging');
                if (tabsDragged) {
                    setTimeout(function () { tabsDragged = false; }, 0);
                }
            });
        }

        modalEl.querySelectorAll('.vit-est-pill').forEach(function (pill) {
            pill.addEventListener('click', function (e) {
                if (tabsDragged) {
                    e.preventDefault();
                    e.stopPropagation();
                    return;
                }
                switchTab(this.getAttribute('data-est-tab'));
            });
        });

        document.querySelectorAll('#vitEstBgOutputToggle button').forEach(function (btn) {
            btn.addEventListener('click', function () {
                setBgOutput(this.getAttribute('data-bg-out'));
            });
        });

        document.querySelectorAll('#vitEstBgModeToggle button').forEach(function (btn) {
            btn.addEventListener('click', function () {
                setBgMode(this.getAttribute('data-bg-mode'));
            });
        });

        var dz = document.getElementById('vitEstDropzone');
        var fileInp = document.getElementById('vitEstFileInput');
        if (dz && fileInp) {
            dz.addEventListener('click', function () { fileInp.click(); });
            dz.addEventListener('dragover', function (e) { e.preventDefault(); dz.classList.add('is-dragover'); });
            dz.addEventListener('dragleave', function () { dz.classList.remove('is-dragover'); });
            dz.addEventListener('drop', function (e) {
                e.preventDefault();
                dz.classList.remove('is-dragover');
                if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0]) {
                    handleFileBlob(e.dataTransfer.files[0]);
                }
            });
            fileInp.addEventListener('change', function () {
                if (this.files && this.files[0]) {
                    handleFileBlob(this.files[0]);
                    this.value = '';
                }
            });
        }

        document.addEventListener('paste', function (e) {
            if (!$modal.hasClass('in') || !e.clipboardData || !e.clipboardData.items) return;
            for (var i = 0; i < e.clipboardData.items.length; i++) {
                var item = e.clipboardData.items[i];
                if (item.type && item.type.indexOf('image/') === 0) {
                    handleFileBlob(item.getAsFile());
                    break;
                }
            }
        });

        var btnImport = document.getElementById('vitEstBtnImportUrl');
        var inpImport = document.getElementById('vitEstImportUrl');
        if (btnImport && inpImport) {
            btnImport.addEventListener('click', function () { importImageUrl(inpImport.value.trim(), ''); });
        }

        var btnSearch = document.getElementById('vitEstBtnSearch');
        var inpSearch = document.getElementById('vitEstSearchQuery');
        var fbCheck = document.getElementById('vitEstFundoBrancoCheck');
        if (btnSearch && inpSearch) {
            btnSearch.addEventListener('click', searchPhotosOnline);
            inpSearch.addEventListener('keydown', function (e) {
                if (e.key === 'Enter') { e.preventDefault(); searchPhotosOnline(); }
            });
            inpSearch.addEventListener('input', updateGoogleLink);
        }
        if (fbCheck) {
            fbCheck.addEventListener('change', function () {
                updateGoogleLink();
                var searchPane = modalEl.querySelector('.vit-est-pane[data-est-pane="pesquisa"]');
                var isSearchActive = searchPane && searchPane.classList.contains('is-active') && !modalEl.classList.contains('is-mob-preview');
                if (isSearchActive && inpSearch && inpSearch.value.trim() && !state.busy) {
                    searchPhotosOnline();
                }
            });
        }

        var btnAi = document.getElementById('vitEstBtnGenerateAi');
        if (btnAi) btnAi.addEventListener('click', generateAiImage);

        var btnRemoveBg = document.getElementById('vitEstBtnRemoveBg');
        if (btnRemoveBg) btnRemoveBg.addEventListener('click', runSelectedBgRemoval);

        var btnCropToggle = document.getElementById('vitEstBtnCropToggle');
        if (btnCropToggle) btnCropToggle.addEventListener('click', enterCropMode);

        var btnCropCancel = document.getElementById('vitEstBtnCropCancel');
        if (btnCropCancel) btnCropCancel.addEventListener('click', function () {
            exitCropMode(true);
            setProgress('Recorte cancelado.', false);
        });

        var btnCropApply = document.getElementById('vitEstBtnCropApply');
        if (btnCropApply) btnCropApply.addEventListener('click', applyCrop);

        var btnCropRotate = document.getElementById('vitEstBtnCropRotate');
        if (btnCropRotate) btnCropRotate.addEventListener('click', rotateCurrentImage90);

        document.querySelectorAll('#vitEstCropRatioToggle button').forEach(function (btn) {
            btn.addEventListener('click', function () {
                setCropRatio(this.getAttribute('data-crop-ratio'));
            });
        });

        var cropOverlay = document.getElementById('vitEstCropOverlay');
        if (cropOverlay && !cropOverlay.__cropBound) {
            cropOverlay.__cropBound = true;
            var drag = null;

            cropOverlay.addEventListener('pointerdown', function (e) {
                if (!state.cropActive || state.cropStageBox.w <= 0 || state.cropStageBox.h <= 0) return;
                var hEl = e.target.closest('.vit-est-crop-h');
                var bEl = e.target.closest('#vitEstCropBox');
                if (!hEl && !bEl) return;
                e.preventDefault();
                e.stopPropagation();
                drag = {
                    mode: hEl ? hEl.getAttribute('data-handle') : 'move',
                    startX: e.clientX,
                    startY: e.clientY,
                    orig: Object.assign({}, state.cropRect),
                    pid: e.pointerId
                };
                if (typeof cropOverlay.setPointerCapture === 'function') {
                    try { cropOverlay.setPointerCapture(e.pointerId); } catch (err) {}
                }
            });

            cropOverlay.addEventListener('pointermove', function (e) {
                if (!drag || !state.cropActive) return;
                var sb = state.cropStageBox;
                if (sb.w <= 0 || sb.h <= 0) return;
                var dx = (e.clientX - drag.startX) / sb.w;
                var dy = (e.clientY - drag.startY) / sb.h;
                var o = drag.orig;
                var minSz = 0.10;
                var target = parseCropRatio(state.cropRatio);
                var normRatio = target > 0 ? (target / getImgAspect()) : 0;

                if (drag.mode === 'move') {
                    state.cropRect = {
                        x: Math.max(0, Math.min(1 - o.w, o.x + dx)),
                        y: Math.max(0, Math.min(1 - o.h, o.y + dy)),
                        w: o.w,
                        h: o.h
                    };
                } else {
                    var l = o.x;
                    var t = o.y;
                    var r = o.x + o.w;
                    var b = o.y + o.h;
                    var m = drag.mode;
                    if (m.indexOf('w') !== -1) l = Math.max(0, Math.min(r - minSz, o.x + dx));
                    if (m.indexOf('e') !== -1) r = Math.min(1, Math.max(l + minSz, o.x + o.w + dx));
                    if (m.indexOf('n') !== -1) t = Math.max(0, Math.min(b - minSz, o.y + dy));
                    if (m.indexOf('s') !== -1) b = Math.min(1, Math.max(t + minSz, o.y + o.h + dy));

                    if (normRatio > 0) {
                        var nw = r - l;
                        var nh = b - t;
                        if (m === 'n' || m === 's') {
                            nw = nh * normRatio;
                            var cx = (l + r) / 2;
                            l = cx - nw / 2;
                            r = cx + nw / 2;
                        } else if (m === 'e' || m === 'w') {
                            nh = nw / normRatio;
                            var cy = (t + b) / 2;
                            t = cy - nh / 2;
                            b = cy + nh / 2;
                        } else {
                            if (nw / nh > normRatio) {
                                nh = nw / normRatio;
                            } else {
                                nw = nh * normRatio;
                            }
                            if (m.indexOf('w') !== -1) l = r - nw; else r = l + nw;
                            if (m.indexOf('n') !== -1) t = b - nh; else b = t + nh;
                        }
                        if (l < 0 || r > 1 || t < 0 || b > 1) {
                            var clampedW = Math.min(1, r - l);
                            var clampedH = clampedW / normRatio;
                            if (clampedH > 1) {
                                clampedH = 1;
                                clampedW = clampedH * normRatio;
                            }
                            if (l < 0) { l = 0; r = clampedW; }
                            if (r > 1) { r = 1; l = 1 - clampedW; }
                            if (t < 0) { t = 0; b = clampedH; }
                            if (b > 1) { b = 1; t = 1 - clampedH; }
                        }
                    }
                    state.cropRect = {
                        x: Math.max(0, l),
                        y: Math.max(0, t),
                        w: Math.max(minSz, Math.min(1, r - l)),
                        h: Math.max(minSz, Math.min(1, b - t))
                    };
                }
                renderCropOverlay();
            });

            var endDrag = function () { drag = null; };
            cropOverlay.addEventListener('pointerup', endDrag);
            cropOverlay.addEventListener('pointercancel', endDrag);
        }

        document.addEventListener('keydown', function (e) {
            if (!state.cropActive || !$modal || !$modal.hasClass('in')) return;
            if (e.key === 'Escape') {
                e.preventDefault();
                e.stopPropagation();
                exitCropMode(true);
                setProgress('Recorte cancelado.', false);
            } else if (e.key === 'Enter' && document.activeElement && document.activeElement.tagName !== 'INPUT' && document.activeElement.tagName !== 'TEXTAREA') {
                e.preventDefault();
                applyCrop();
            }
        }, true);

        var btnReset = document.getElementById('vitEstBtnResetOrig');
        if (btnReset) {
            btnReset.addEventListener('click', function () {
                if (state.originalImg) {
                    if (state.cropActive) exitCropMode(false);
                    state.baseForBgImg = state.originalImg;
                    state.currentImg = state.originalImg;
                    drawImageOnStage(state.originalImg, false);
                    setProgress('Original restaurada.', false);
                }
            });
        }

        var padRange = document.getElementById('vitEstPadRange');
        var padVal = document.getElementById('vitEstPadVal');
        if (padRange) {
            padRange.addEventListener('input', function () {
                if (padVal) padVal.textContent = this.value + '%';
                if (state.currentImg) {
                    drawImageOnStage(state.currentImg, state.currentImg !== state.originalImg);
                }
            });
        }

        var tolRange = document.getElementById('vitEstTolRange');
        var tolVal = document.getElementById('vitEstTolVal');
        if (tolRange) {
            tolRange.addEventListener('input', function () {
                if (tolVal) tolVal.textContent = this.value;
            });
        }

        var savedList = document.getElementById('vitEstSavedList');
        if (savedList) {
            savedList.addEventListener('click', function (e) {
                var capaBtn = e.target.closest('.vit-est-set-capa');
                if (capaBtn) {
                    $.post(baseAdminUrl() + '/definir_foto_principal', Object.assign({
                        foto_id: capaBtn.getAttribute('data-id'),
                        produtos_id: state.targetId,
                        temp_token: state.tempToken || ''
                    }, getCsrfPayload()), function (res) {
                        if (res && res.ok) {
                            renderSavedStrip(res.fotos || []);
                            if (typeof window.VitrineProdutoGaleriaRefresh === 'function') {
                                window.VitrineProdutoGaleriaRefresh(res.fotos || []);
                            }
                        }
                    }, 'json');
                    return;
                }
                var delBtn = e.target.closest('.vit-est-del-saved');
                if (delBtn) {
                    $.post(baseAdminUrl() + '/excluir_foto_produto', Object.assign({
                        foto_id: delBtn.getAttribute('data-id'),
                        produtos_id: state.targetId,
                        temp_token: state.tempToken || ''
                    }, getCsrfPayload()), function (res) {
                        if (res && res.ok) {
                            renderSavedStrip(res.fotos || []);
                            if (typeof window.VitrineProdutoGaleriaRefresh === 'function') {
                                window.VitrineProdutoGaleriaRefresh(res.fotos || []);
                            }
                        }
                    }, 'json');
                    return;
                }
                var prevImg = e.target.closest('.vit-est-saved-preview');
                if (prevImg) {
                    var u = prevImg.getAttribute('data-url');
                    if (u) {
                        loadSrcIntoStage(u, true).then(function () {
                            setProgress('Foto carregada para edição.', false);
                            if (window.innerWidth <= 760) switchTab('preview');
                        });
                    }
                }
            });
        }

        var btnSave = document.getElementById('vitEstBtnSave');
        if (btnSave) btnSave.addEventListener('click', saveStageToVitrine);
    }

    window.VitrineEstudio = {
        abrir: function (opts) {
            bindModalEvents();
            opts = opts || {};
            state.targetType = opts.targetType || 'produto';
            state.targetId = parseInt(opts.targetId || 0, 10) || 0;
            state.tempToken = opts.tempToken || '';
            state.tituloSugerido = opts.titulo || '';
            state.onSaved = typeof opts.onSaved === 'function' ? opts.onSaved : null;
            state.isBanner = state.targetType === 'banner';
            state.originalImg = null;
            state.baseForBgImg = null;
            state.currentImg = null;
            state.cropActive = false;
            state.busy = false;
            var stagePanelInit = document.getElementById('vitEstStagePanel');
            if (stagePanelInit) stagePanelInit.classList.remove('is-cropping');

            var frame = document.getElementById('vitEstCanvasFrame');
            if (frame) frame.classList.toggle('is-banner', state.isBanner);

            var bgOutWrap = document.getElementById('vitEstBgOutputToggle');
            if (bgOutWrap) bgOutWrap.style.display = state.isBanner ? 'none' : 'inline-flex';
            setBgOutput('white');
            setBgMode('ai');

            if (canvas) canvas.style.display = 'none';
            var ph = document.getElementById('vitEstPlaceholder');
            if (ph) ph.style.display = 'flex';

            var qInp = document.getElementById('vitEstSearchQuery');
            if (qInp) qInp.value = state.tituloSugerido;
            var aiInp = document.getElementById('vitEstAiPrompt');
            if (aiInp) aiInp.value = state.tituloSugerido;
            var aiStyle = document.getElementById('vitEstAiStyle');
            if (aiStyle) aiStyle.value = state.isBanner ? 'banner' : (state.targetType === 'servico' ? 'servico' : 'produto');

            var resGrid = document.getElementById('vitEstResultsGrid');
            if (resGrid) resGrid.innerHTML = '';
            var resStatus = document.getElementById('vitEstSearchStatus');
            if (resStatus) resStatus.textContent = '';

            updateGoogleLink();
            setProgress('', false);
            switchTab(opts.abaInicial || 'pesquisa');
            updateActionButtons();
            loadSavedStripIfNeeded();

            if (opts.imagemInicialUrl) {
                importImageUrl(opts.imagemInicialUrl, '');
            } else if (opts.autoSearch && state.tituloSugerido) {
                searchPhotosOnline();
            }
            if ($modal) {
                $modal.modal('show');
            }
        }
    };

    $(document).ready(bindModalEvents);
})(window, document, window.jQuery);
