(function (window, document, $) {
    'use strict';

    var cfg = window.VitrineAdminCfg || {};
    var adminUrl = cfg.adminUrl || '';
    var pageTemplates = cfg.pageTemplates || {};
    var savedScrollY = 0;

    function getCsrf() {
        var out = {};
        var tm = document.querySelector('meta[name="csrf-token-name"]');
        var cm = document.querySelector('meta[name="csrf-cookie-name"]');
        if (tm && cm) {
            var m = document.cookie.match(new RegExp('(?:^|; )' + cm.content.replace(/([.$?*|{}()[\]\\/+^])/g, '\\$1') + '=([^;]*)'));
            if (m) {
                out[tm.content] = decodeURIComponent(m[1]);
                return out;
            }
        }
        return out;
    }

    function syncToken() {
        var tm = document.querySelector('meta[name="csrf-token-name"]');
        var cm = document.querySelector('meta[name="csrf-cookie-name"]');
        if (tm && cm && typeof window.setCsrfTokenInAllForms === 'function') {
            window.setCsrfTokenInAllForms(tm.content, cm.content);
        }
    }

    function notify(msg, tipo) {
        var t = tipo || 'success';
        if (typeof window.showMaposToast === 'function') {
            window.showMaposToast(msg, t, 2200);
            return;
        }
        if (typeof Swal !== 'undefined') {
            Swal.fire({ type: t === 'error' ? 'error' : t, title: msg, timer: 2000, showConfirmButton: false });
            return;
        }
        alert(msg);
    }

    function confirmAction(title, text, onConfirm) {
        if (typeof Swal !== 'undefined' && Swal.fire) {
            Swal.fire({
                title: title,
                text: text,
                type: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Confirmar',
                cancelButtonText: 'Cancelar'
            }).then(function (r) {
                if (r && (r.value || r.isConfirmed)) onConfirm();
            });
            return;
        }
        if (window.confirm(text || title)) onConfirm();
    }

    function slugify(str) {
        return String(str || '')
            .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
            .toLowerCase()
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '')
            .slice(0, 100);
    }

    function syncViewportVar() {
        var vh = Math.round(window.visualViewport ? window.visualViewport.height : window.innerHeight);
        document.documentElement.style.setProperty('--mapos-vh', vh + 'px');
    }

    function lockModalScroll(lock) {
        if (lock) {
            if (!document.documentElement.classList.contains('vit-pm-open')) {
                savedScrollY = window.scrollY || window.pageYOffset || 0;
            }
            syncViewportVar();
            document.documentElement.classList.add('vit-pm-open');
            document.body.classList.add('vit-pm-open');
        } else if (!$('.vit-modal.modal.in').length) {
            document.documentElement.classList.remove('vit-pm-open');
            document.body.classList.remove('vit-pm-open');
            window.scrollTo(0, savedScrollY);
        }
    }

    function setupDraggableTrack(track) {
        var isDown = false, startX = 0, startScroll = 0, dragged = false;
        track.addEventListener('mousedown', function (e) {
            isDown = true;
            dragged = false;
            track.classList.add('is-dragging');
            startX = e.pageX - track.offsetLeft;
            startScroll = track.scrollLeft;
        });
        window.addEventListener('mouseup', function () {
            isDown = false;
            track.classList.remove('is-dragging');
        });
        track.addEventListener('mousemove', function (e) {
            if (!isDown) return;
            var x = e.pageX - track.offsetLeft;
            if (Math.abs(x - startX) > 5) {
                dragged = true;
                track.scrollLeft = startScroll - (x - startX);
            }
        });
        track.addEventListener('click', function (e) {
            if (dragged) {
                e.preventDefault();
                e.stopPropagation();
                dragged = false;
            }
        }, true);
    }

    function setMainTab(tab) {
        if (typeof fecharVitPop === 'function') fecharVitPop();
        document.querySelectorAll('#vitMainTabs .vit-pill-tab').forEach(function (b) {
            var active = b.getAttribute('data-vit-tab') === tab;
            b.classList.toggle('is-active', active);
            if (active && b.scrollIntoView) {
                b.scrollIntoView({ behavior: 'smooth', inline: 'nearest', block: 'nearest' });
            }
        });
        document.querySelectorAll('.vit-tab-pane').forEach(function (p) {
            p.classList.toggle('is-active', p.getAttribute('data-vit-pane') === tab);
        });
        if (window.history && window.history.replaceState) {
            try {
                var u = new URL(window.location.href);
                u.searchParams.set('aba', tab);
                window.history.replaceState(null, '', u.toString());
            } catch (e) {}
        }
    }

    document.querySelectorAll('.vit-pills-track').forEach(function (track) {
        if (!track.hasAttribute('data-mapos-scroll-hint')) {
            setupDraggableTrack(track);
        }
    });

    document.querySelectorAll('#vitMainTabs .vit-pill-tab').forEach(function (btn) {
        btn.addEventListener('click', function () {
            setMainTab(this.getAttribute('data-vit-tab'));
        });
    });

    // Sincronização do código hex nos color pickers compactos
    document.querySelectorAll('.vit-color-input-wrap input[type="color"]').forEach(function (inp) {
        var hexEl = inp.parentNode.querySelector('.vit-color-hex');
        var updateHex = function () {
            if (hexEl) hexEl.textContent = String(inp.value || '').toUpperCase();
        };
        inp.addEventListener('input', updateHex);
        inp.addEventListener('change', updateHex);
        updateHex();
    });

    // Botão Publicar / Despublicar Vitrine exposto no topo
    $(document).on('click', '#vitBtnTogglePublicar', function () {
        var $btn = $(this);
        if ($btn.prop('disabled')) return;
        var atual = $btn.attr('data-ativa') === '1' ? 1 : 0;
        var novo = atual === 1 ? 0 : 1;
        $btn.prop('disabled', true);
        $.ajax({
            url: adminUrl + '/toggle_vitrine_publicada',
            type: 'POST',
            dataType: 'json',
            data: Object.assign({ ativa: novo }, getCsrf())
        }).done(function (res) {
            syncToken();
            if (!res || !res.ok) {
                notify((res && res.erro) || 'Não foi possível alterar o status da vitrine.', 'error');
                return;
            }
            var on = Number(res.vitrine_ativa) === 1;
            $btn.attr('data-ativa', on ? '1' : '0')
                .toggleClass('btn-warning', on)
                .toggleClass('btn-success', !on);
            $btn.find('.button__icon i').attr('class', 'bx ' + (on ? 'bx-hide' : 'bx-globe'));
            $btn.find('.button__text2').text(on ? 'Despublicar' : 'Publicar Vitrine');
            var badge = document.getElementById('vitHeroStatusBadge');
            if (badge) {
                badge.classList.toggle('is-online', on);
                badge.classList.toggle('is-off', !on);
                var sp = badge.querySelector('span:last-child');
                if (sp) sp.textContent = on ? 'Vitrine Publicada' : 'Vitrine Oculta';
            }
            if (res.url_publica) {
                var urlEl = document.getElementById('vitPublicUrlTxt');
                if (urlEl) urlEl.textContent = res.url_publica;
            }
            notify(res.mensagem || (on ? 'Vitrine publicada!' : 'Vitrine ocultada.'), 'success');
        }).fail(function () {
            notify('Erro de comunicação ao alterar status.', 'error');
        }).always(function () {
            $btn.prop('disabled', false);
        });
    });

    // Copiar URL pública
    var btnCopy = document.getElementById('vitBtnCopyPublicUrl');
    if (btnCopy) {
        btnCopy.addEventListener('click', function () {
            var txt = ((document.getElementById('vitPublicUrlTxt') || {}).textContent || '').trim();
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(txt);
            }
            notify('Link copiado!', 'success');
        });
    }

    // Filtros produtos e serviços
    var prodSearch = document.getElementById('vitProdSearch');
    var prodCat = document.getElementById('vitProdCatFilter');
    if (prodSearch) {
        prodSearch.addEventListener('input', function () {
            var q = this.value.trim().toLowerCase();
            document.querySelectorAll('.vit-prod-row').forEach(function (row) {
                var nome = row.getAttribute('data-nome') || '';
                row.style.display = (!q || nome.indexOf(q) !== -1) ? '' : 'none';
            });
        });
    }
    if (prodCat) {
        prodCat.addEventListener('change', function () {
            if (this.form) this.form.submit();
        });
    }
    var servSearch = document.getElementById('vitServSearch');
    if (servSearch) {
        servSearch.addEventListener('input', function () {
            var q = this.value.trim().toLowerCase();
            document.querySelectorAll('.vit-serv-row').forEach(function (row) {
                var nome = row.getAttribute('data-nome') || '';
                row.style.display = (!q || nome.indexOf(q) !== -1) ? '' : 'none';
            });
        });
    }

    // Sincronizar checkboxes desktop/mobile
    $(document).on('change', '.vit-prod-chk', function () {
        $('.vit-prod-chk[value="' + $(this).val() + '"]').prop('checked', $(this).is(':checked'));
    });
    $('#vitProdCheckAll').on('change', function () {
        $('.vit-prod-row:visible .vit-prod-chk').prop('checked', $(this).is(':checked'));
    });
    $(document).on('change', '.vit-serv-chk', function () {
        $('.vit-serv-chk[value="' + $(this).val() + '"]').prop('checked', $(this).is(':checked'));
    });
    $('#vitServCheckAll').on('change', function () {
        $('.vit-serv-row:visible .vit-serv-chk').prop('checked', $(this).is(':checked'));
    });

    // Toggles 1-clique (Produtos/Serviços)
    $(document).on('click', '.vit-toggle-btn', function () {
        var btn = $(this);
        var tipo = btn.attr('data-tipo');
        var id = btn.attr('data-id');
        var campo = btn.attr('data-campo');
        var novoVal = btn.attr('data-val') === '1' ? 0 : 1;

        $.post(adminUrl + '/toggle_item_ajax', Object.assign({ tipo: tipo, id: id, campo: campo, valor: novoVal }, getCsrf()), function (res) {
            syncToken();
            if (!res || !res.ok) return;
            $('.vit-toggle-btn[data-tipo="' + tipo + '"][data-id="' + id + '"][data-campo="' + campo + '"]').each(function () {
                var $b = $(this);
                $b.attr('data-val', String(novoVal)).toggleClass('is-on', novoVal === 1);
                if (campo === 'vitrine_ativo') $b.text(novoVal === 1 ? 'Visível' : 'Oculto');
                else if (campo === 'vitrine_destaque') $b.text(novoVal === 1 ? 'Destaque' : 'Normal');
                else $b.text(novoVal === 1 ? 'Sim' : 'Não');
            });
        }, 'json');
    });

    // Preço rápido
    $(document).on('click', '.vit-save-quick', function () {
        var tipo = $(this).attr('data-tipo');
        var id = $(this).attr('data-id');
        var inp = document.getElementById((tipo === 'servico' ? 'vitServPrecoDesk-' : 'vitProdPrecoDesk-') + id);
        var preco = inp ? inp.value : '';
        $.post(adminUrl + '/atualizar_item_rapido', Object.assign({ tipo: tipo, id: id, vitrine_preco: preco }, getCsrf()), function (res) {
            syncToken();
            if (res && res.ok) notify('Preço atualizado!', 'success');
        }, 'json');
    });

    function buildTabUrl(tab) {
        var sep = adminUrl.indexOf('?') !== -1 ? '&' : '?';
        return adminUrl + sep + 'aba=' + encodeURIComponent(tab || 'produtos');
    }

    function addCacheBust(url) {
        if (!url) return '';
        var sep = url.indexOf('?') !== -1 ? '&' : '?';
        return url + sep + 't=' + Date.now();
    }

    // Ações em massa sem sair da aba nem perder filtros/scroll
    $(document).on('click', '.vit-bulk-btn', function () {
        var tipo = $(this).attr('data-tipo');
        var acao = $(this).attr('data-acao');
        var cls = tipo === 'servico' ? '.vit-serv-chk:checked' : '.vit-prod-chk:checked';
        var seen = {};
        var ids = [];
        $(cls).each(function () {
            var v = $(this).val();
            if (!seen[v]) { seen[v] = true; ids.push(v); }
        });
        if (!ids.length) {
            notify('Selecione ao menos um item na lista.', 'warning');
            return;
        }
        var novoVal = acao === 'publicar' ? 1 : 0;
        $.post(adminUrl + '/acao_massa_ajax', Object.assign({ tipo: tipo, acao: acao, ids: ids }, getCsrf()), function (res) {
            syncToken();
            if (res && res.ok) {
                ids.forEach(function (id) {
                    $('.vit-toggle-btn[data-tipo="' + tipo + '"][data-id="' + id + '"][data-campo="vitrine_ativo"]').each(function () {
                        $(this).attr('data-val', String(novoVal))
                            .toggleClass('is-on', novoVal === 1)
                            .text(novoVal === 1 ? 'Visível' : 'Oculto');
                    });
                });
                $(cls).prop('checked', false);
                $('#vitProdCheckAll, #vitServCheckAll').prop('checked', false);
                notify(novoVal === 1 ? 'Itens publicados na vitrine!' : 'Itens ocultados da vitrine!', 'success');
            }
        }, 'json');
    });

    // Estúdio de Fotos e IA (atualização in-place sem redirecionar)
    $(document).on('click', '.vit-adm-open-studio', function () {
        if (!window.VitrineEstudio) return;
        var targetType = $(this).attr('data-target-type');
        var targetId = $(this).attr('data-target-id');
        var titulo = $(this).attr('data-titulo') || '';

        window.VitrineEstudio.abrir({
            targetType: targetType,
            targetId: targetId,
            titulo: titulo,
            abaInicial: 'upload',
            onSaved: function (res) {
                var imgUrl = (res && res.url) ? addCacheBust(res.url) : '';
                if ((targetType === 'produto' || targetType === 'servico') && imgUrl) {
                    var prefix = targetType === 'servico' ? 'vitServThumb' : 'vitProdThumb';
                    ['Desk-' + targetId, 'Mob-' + targetId].forEach(function (suf) {
                        var el = document.getElementById(prefix + suf);
                        if (el) el.innerHTML = '<img src="' + imgUrl + '" alt="">';
                    });
                    notify('Imagem atualizada!', 'success');
                } else if (targetType === 'logo' && imgUrl) {
                    var apLogo = document.getElementById('vitApLogoImg');
                    var lpLogo = document.getElementById('vitLpLogoImg');
                    if (apLogo) apLogo.src = imgUrl;
                    if (lpLogo) lpLogo.src = imgUrl;
                    notify('Logo atualizada!', 'success');
                } else if (targetType === 'banner' && imgUrl) {
                    var bp = document.getElementById('vitBannerPreview-' + targetId);
                    if (bp) {
                        bp.style.backgroundImage = "linear-gradient(90deg, rgba(15,23,42,0.82), rgba(15,23,42,0.35)), url('" + imgUrl.replace(/'/g, '%27') + "')";
                    }
                    notify('Imagem do banner atualizada!', 'success');
                }
            }
        });
    });

    // Banners (toggle e exclusão in-place sem redirecionar)
    $(document).on('click', '.vit-toggle-banner', function () {
        var $b = $(this);
        var id = $b.attr('data-id');
        var novo = $b.attr('data-val') === '1' ? 0 : 1;
        $.post(adminUrl + '/toggle_banner', Object.assign({ id: id, ativo: novo }, getCsrf()), function (res) {
            syncToken();
            if (res && res.ok) {
                $b.attr('data-val', String(novo)).toggleClass('is-on', novo === 1).text(novo === 1 ? 'Ativo' : 'Oculto');
            }
        }, 'json');
    });
    $(document).on('click', '.vit-del-banner', function () {
        var id = $(this).attr('data-id');
        confirmAction('Excluir banner?', 'Esta ação remove o banner da vitrine.', function () {
            $.post(adminUrl + '/excluir_banner', Object.assign({ id: id }, getCsrf()), function (res) {
                syncToken();
                if (res && res.ok) {
                    var card = document.querySelector('.vit-banner-card[data-banner-id="' + id + '"]');
                    if (card && card.parentNode) card.parentNode.removeChild(card);
                    var badge = document.getElementById('vitBannersCountBadge');
                    if (badge) {
                        var rest = document.querySelectorAll('#vitBannersList .vit-banner-card').length;
                        badge.textContent = String(rest);
                    }
                    notify('Banner excluído!', 'success');
                }
            }, 'json');
        });
    });

    // ==================== PÁGINAS CUSTOMIZADAS E TEMPLATES ====================

    var pageModal = document.getElementById('vitPageModal');
    var menuModal = document.getElementById('vitMenuModal');
    var pageSlugEdited = false;
    var codeUserTouched = false;
    var lastAutoTitle = '';
    var lastAutoSlug = '';
    var lastAutoResumo = '';
    var previewSizeMode = 'desktop';

    function syncPreviewFrameScale() {
        var wrap = pageModal ? pageModal.querySelector('.vit-preview-frame-wrap') : null;
        var frame = document.getElementById('vitPagePreviewFrame');
        if (!wrap || !frame) return;
        var wrapW = wrap.clientWidth;
        var wrapH = wrap.clientHeight;
        if (wrapW <= 0 || wrapH <= 0) return;

        if (previewSizeMode === 'mobile') {
            frame.classList.add('is-mobile');
            if (wrapW < 390) {
                var scM = wrapW / 390;
                frame.classList.add('is-scaled');
                frame.style.width = '390px';
                frame.style.height = Math.ceil(wrapH / scM) + 'px';
                frame.style.transform = 'scale(' + scM + ')';
                frame.style.left = '0px';
            } else {
                frame.classList.remove('is-scaled');
                frame.style.width = '390px';
                frame.style.height = '100%';
                frame.style.transform = '';
                frame.style.left = '';
            }
            return;
        }

        // Modo Desktop real: mantém largura virtual de 1200px mesmo em janelas estreitas
        frame.classList.remove('is-mobile');
        var desktopVirtualW = 1200;
        if (wrapW < desktopVirtualW) {
            var scD = wrapW / desktopVirtualW;
            frame.classList.add('is-scaled');
            frame.style.width = desktopVirtualW + 'px';
            frame.style.height = Math.ceil(wrapH / scD) + 'px';
            frame.style.transform = 'scale(' + scD + ')';
            frame.style.left = '0px';
        } else {
            frame.classList.remove('is-scaled');
            frame.style.width = '100%';
            frame.style.height = '100%';
            frame.style.transform = '';
            frame.style.left = '';
        }
    }

    window.addEventListener('resize', function () {
        if (pageModal && pageModal.classList.contains('is-previewing')) {
            syncPreviewFrameScale();
        }
    });
    if (window.ResizeObserver && pageModal) {
        var prevWrapObs = pageModal.querySelector('.vit-preview-frame-wrap');
        if (prevWrapObs) {
            new ResizeObserver(function () {
                if (pageModal.classList.contains('is-previewing')) {
                    syncPreviewFrameScale();
                }
            }).observe(prevWrapObs);
        }
    }

    $(document).on('mousedown keydown', '#vitPgCodigo', function () {
        codeUserTouched = true;
    });

    [pageModal, menuModal].forEach(function (m) {
        if (!m) return;
        $(m).on('show show.bs.modal', function () {
            if (m.parentNode !== document.body) document.body.appendChild(m);
            lockModalScroll(true);
        });
        $(m).on('hidden hidden.bs.modal', function () {
            lockModalScroll(false);
        });
    });

    window.addEventListener('resize', function () {
        if (document.documentElement.classList.contains('vit-pm-open')) syncViewportVar();
    });

    // Suporte a tecla Tab dentro das textareas de código
    document.querySelectorAll('.vit-code-area').forEach(function (ta) {
        ta.addEventListener('keydown', function (e) {
            if (e.key === 'Tab') {
                e.preventDefault();
                var start = this.selectionStart;
                var end = this.selectionEnd;
                this.value = this.value.substring(0, start) + '  ' + this.value.substring(end);
                this.selectionStart = this.selectionEnd = start + 2;
            }
        });
    });

    function resetPageModalScroll() {
        var mb = pageModal ? pageModal.querySelector('.modal-body') : null;
        var ea = pageModal ? pageModal.querySelector('.vit-page-editor-area') : null;
        if (mb) mb.scrollTop = 0;
        if (ea) ea.scrollTop = 0;
        if (pageModal) {
            pageModal.querySelectorAll('.vit-page-pane').forEach(function (p) { p.scrollTop = 0; });
        }
    }

    function setPageEditorTab(tab) {
        document.querySelectorAll('#vitPageEditorTabs .vit-pill-tab').forEach(function (b) {
            b.classList.toggle('is-active', b.getAttribute('data-editor-tab') === tab);
        });
        document.querySelectorAll('.vit-page-pane').forEach(function (p) {
            p.classList.toggle('is-active', p.getAttribute('data-editor-pane') === tab);
        });
        if (pageModal) {
            pageModal.classList.toggle('is-previewing', tab === 'preview');
        }
        resetPageModalScroll();
        if (tab === 'preview') {
            var tplSel = document.getElementById('vitPreviewTplSwitch');
            if (tplSel) tplSel.value = $('#vitPgTemplateChave').val() || 'personalizado';
            if (window.requestAnimationFrame) {
                window.requestAnimationFrame(renderPagePreview);
            } else {
                renderPagePreview();
            }
        }
    }

    function buildSingleFileCode(pg) {
        if (!pg) return '';
        if (typeof pg.codigo_completo === 'string' && pg.codigo_completo !== '') {
            return pg.codigo_completo;
        }
        var parts = [];
        var css = (pg.conteudo_css || '').trim();
        var html = pg.conteudo_html || '';
        var js = (pg.conteudo_js || '').trim();
        if (css) parts.push(/<style/i.test(css) ? css : '<style>\n' + css + '\n</style>');
        if (html.trim()) parts.push(html);
        if (js) parts.push(/<script/i.test(js) ? js : '<script>\n' + js + '\n<\/script>');
        return parts.join('\n\n');
    }

    function insertAtCursor(el, snippet) {
        if (!el) return;
        resetPageModalScroll();
        var val = el.value || '';
        var start = codeUserTouched && typeof el.selectionStart === 'number' ? el.selectionStart : val.length;
        var end = codeUserTouched && typeof el.selectionEnd === 'number' ? el.selectionEnd : val.length;
        var prefix = start > 0 && val.slice(start - 1, start) !== '\n' ? '\n\n' : '';
        var text = prefix + snippet;
        el.value = val.slice(0, start) + text + val.slice(end);
        var pos = start + text.length;
        el.selectionStart = el.selectionEnd = pos;
        codeUserTouched = true;
        try {
            el.focus({ preventScroll: true });
        } catch (e) {
            el.focus();
        }
        // Rola apenas internamente na textarea, mantendo a barra de botões sempre visível
        el.scrollTop = el.scrollHeight;
        resetPageModalScroll();
    }

    function renderPagePreview() {
        var frame = document.getElementById('vitPagePreviewFrame');
        if (!frame) return;
        var raw = (document.getElementById('vitPgCodigo') || {}).value || '';
        var extractedStyles = '';
        var bodyContent = raw;

        if (/<body\b/i.test(raw)) {
            var mHead = raw.match(/<head\b[^>]*>([\s\S]*?)<\/head>/i);
            if (mHead) {
                var styles = mHead[1].match(/<style\b[^>]*>[\s\S]*?<\/style>/gi);
                if (styles) extractedStyles = styles.join('\n');
            }
            var mBody = raw.match(/<body\b[^>]*>([\s\S]*?)<\/body>/i);
            if (mBody) bodyContent = mBody[1];
        }

        var primary = (document.getElementById('vitApCorPrimaria') || {}).value || cfg.corPrimaria || '#0f766e';
        var secondary = (document.getElementById('vitApCorSecundaria') || {}).value || cfg.corSecundaria || '#0f172a';
        var temaLive = (document.getElementById('vitApTema') || {}).value || cfg.temaVitrine || 'light';
        var isDarkPreview = (temaLive === 'dark');

        var doc = '<!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8">'
            + '<meta name="viewport" content="width=device-width,initial-scale=1">'
            + '<link rel="stylesheet" href="https://unpkg.com/boxicons@2.1.1/css/boxicons.min.css">'
            + '<style>'
            + ':root{--vit-primary:' + primary + ';--vit-secondary:' + secondary + ';'
            + '--vit-bg:' + (isDarkPreview ? '#0f172a' : '#f8fafc') + ';'
            + '--vit-surface:' + (isDarkPreview ? '#1e293b' : '#ffffff') + ';'
            + '--vit-surface-soft:' + (isDarkPreview ? '#172033' : '#f1f5f9') + ';'
            + '--vit-text:' + (isDarkPreview ? '#f8fafc' : '#0f172a') + ';'
            + '--vit-muted:' + (isDarkPreview ? '#94a3b8' : '#475569') + ';'
            + '--vit-border:' + (isDarkPreview ? '#334155' : '#e2e8f0') + ';}'
            + '*{box-sizing:border-box}html,body{margin:0;padding:14px;background:var(--vit-bg);color:var(--vit-text);font-family:Inter,-apple-system,Segoe UI,Roboto,sans-serif;line-height:1.5}a{color:inherit;text-decoration:none}img{max-width:100%}'
            + '</style>'
            + extractedStyles
            + '</head><body>'
            + bodyContent
            + '</body></html>';

        try {
            frame.srcdoc = doc;
        } catch (e) {
            frame.setAttribute('srcdoc', doc);
        }
        // Fallback para navegadores/contextos onde srcdoc não hidrata imediatamente
        setTimeout(function () {
            try {
                var cd = frame.contentDocument || (frame.contentWindow && frame.contentWindow.document);
                if (cd && (!cd.body || !cd.body.innerHTML.trim()) && bodyContent.trim()) {
                    cd.open();
                    cd.write(doc);
                    cd.close();
                }
            } catch (err) {}
        }, 120);
        resetPageModalScroll();
        syncPreviewFrameScale();
    }

    function applyTemplate(tplKey, overwriteText) {
        var tpl = pageTemplates[tplKey];
        if (!tpl) return;
        document.querySelectorAll('.vit-tpl-card').forEach(function (c) {
            c.classList.toggle('is-selected', c.getAttribute('data-tpl') === tplKey);
        });
        $('#vitPgTemplateChave').val(tplKey);
        $('#vitPgLayoutModo').val(tpl.layout_modo || 'container');
        $('#vitPgCodigo').val(tpl.codigo || '');
        codeUserTouched = false;
        var tplSel = document.getElementById('vitPreviewTplSwitch');
        if (tplSel) tplSel.value = tplKey;

        if (overwriteText) {
            var curTitle = $('#vitPgTitulo').val().trim();
            var curSlug = $('#vitPgSlug').val().trim();
            var curResumo = $('#vitPgResumo').val().trim();
            var isNew = $('#vitPgId').val() === '0';

            if (isNew && (curTitle === '' || curTitle === lastAutoTitle)) {
                var nextTitle = tplKey === 'personalizado' ? '' : (tpl.nome || '');
                $('#vitPgTitulo').val(nextTitle);
                lastAutoTitle = nextTitle;
            }
            if (isNew && !pageSlugEdited && (curSlug === '' || curSlug === lastAutoSlug)) {
                var nextSlug = tplKey === 'personalizado' ? '' : slugify(tpl.nome || '');
                $('#vitPgSlug').val(nextSlug);
                lastAutoSlug = nextSlug;
            }
            if (isNew && (curResumo === '' || curResumo === lastAutoResumo)) {
                var nextRes = tpl.resumo || '';
                $('#vitPgResumo').val(nextRes);
                lastAutoResumo = nextRes;
            }
        }
        if ($('.vit-page-pane[data-editor-pane="preview"]').hasClass('is-active')) {
            renderPagePreview();
        }
    }

    function openNewPageModal(tplKey) {
        pageSlugEdited = false;
        codeUserTouched = false;
        lastAutoTitle = '';
        lastAutoSlug = '';
        lastAutoResumo = '';
        $('#vitPageModalTitle').text('Nova Página da Vitrine');
        $('#vitPgId').val('0');
        $('#vitPgTitulo').val('');
        $('#vitPgSlug').val('');
        $('#vitPgResumo').val('');
        $('#vitPgMetaTitle').val('');
        $('#vitPgMetaDesc').val('');
        $('#vitPgOgImage').val('');
        $('#vitPgOrdem').val('0');
        $('#vitPgAtivo').val('1');
        $('#vitPgAddMenuWrap').show();
        $('#vitPgAddMenu').prop('checked', true);
        applyTemplate(tplKey || 'personalizado', true);
        setPageEditorTab('codigo');
        if (pageModal && $) $(pageModal).modal('show');
    }

    $(document).on('change', '#vitPreviewTplSwitch', function () {
        var key = $(this).val();
        if (!key) return;
        applyTemplate(key, $('#vitPgId').val() === '0');
    });

    $(document).on('click', '#vitBtnNovaPagina, .vit-quick-tpl-btn', function () {
        openNewPageModal($(this).attr('data-tpl') || 'personalizado');
    });

    $(document).on('click', '#vitBtnInsertStyle', function () {
        insertAtCursor(document.getElementById('vitPgCodigo'), '<style>\n  /* Estilos da página */\n  \n</style>');
    });
    $(document).on('click', '#vitBtnInsertScript', function () {
        insertAtCursor(document.getElementById('vitPgCodigo'), '<script>\n  // Interatividade da página\n  \n<\/script>');
    });
    $(document).on('click', '#vitBtnClearCode', function () {
        var el = document.getElementById('vitPgCodigo');
        if (!el || !el.value.trim()) return;
        confirmAction('Limpar código?', 'Todo o conteúdo atual do editor será apagado.', function () {
            el.value = '';
            el.focus();
        });
    });

    $(document).on('click', '.vit-tpl-card', function () {
        var key = $(this).attr('data-tpl');
        var hasContent = ($('#vitPgCodigo').val() || '').trim() !== '' && $('#vitPgId').val() !== '0';
        if (hasContent) {
            confirmAction('Aplicar template?', 'O código atual desta página será substituído pelo modelo selecionado.', function () {
                applyTemplate(key, false);
            });
            return;
        }
        applyTemplate(key, true);
    });

    $(document).on('input', '#vitPgTitulo', function () {
        if (!pageSlugEdited && $('#vitPgId').val() === '0') {
            $('#vitPgSlug').val(slugify(this.value));
        }
    });
    $(document).on('input', '#vitPgSlug', function () {
        pageSlugEdited = true;
    });

    $(document).on('click', '#vitPageEditorTabs .vit-pill-tab', function () {
        setPageEditorTab($(this).attr('data-editor-tab'));
    });

    $(document).on('click', '.vit-preview-size-btn', function () {
        previewSizeMode = $(this).attr('data-size') === 'mobile' ? 'mobile' : 'desktop';
        $('.vit-preview-size-btn').removeClass('is-active');
        $(this).addClass('is-active');
        syncPreviewFrameScale();
    });

    $(document).on('click', '.vit-edit-page-btn', function () {
        var id = $(this).attr('data-id');
        $.getJSON(adminUrl + '/obter_pagina', { id: id }, function (res) {
            if (!res || !res.ok || !res.pagina) {
                notify('Não foi possível carregar a página.', 'error');
                return;
            }
            var pg = res.pagina;
            pageSlugEdited = true;
            $('#vitPageModalTitle').text('Editar Página');
            $('#vitPgId').val(String(pg.id));
            $('#vitPgTitulo').val(pg.titulo || '');
            $('#vitPgSlug').val(pg.slug || '');
            $('#vitPgResumo').val(pg.resumo || '');
            $('#vitPgMetaTitle').val(pg.meta_title || '');
            $('#vitPgMetaDesc').val(pg.meta_description || '');
            $('#vitPgOgImage').val(pg.og_image || '');
            $('#vitPgOrdem').val(String(pg.ordem || 0));
            $('#vitPgAtivo').val(String(pg.ativo ? 1 : 0));
            $('#vitPgLayoutModo').val(pg.layout_modo || 'container');
            $('#vitPgTemplateChave').val(pg.template_chave || 'personalizado');
            $('#vitPgCodigo').val(buildSingleFileCode(pg));
            $('#vitPgAddMenuWrap').hide();
            $('#vitPgAddMenu').prop('checked', false);
            document.querySelectorAll('.vit-tpl-card').forEach(function (c) {
                c.classList.toggle('is-selected', c.getAttribute('data-tpl') === (pg.template_chave || 'personalizado'));
            });
            setPageEditorTab('codigo');
            if (pageModal && $) $(pageModal).modal('show');
        }).fail(function () {
            notify('Erro ao buscar dados da página.', 'error');
        });
    });

    $(document).on('click', '#vitBtnSalvarPagina', function () {
        var $btn = $(this);
        var titulo = ($('#vitPgTitulo').val() || '').trim();
        if (!titulo) {
            notify('Informe o título da página.', 'warning');
            $('#vitPgTitulo').focus();
            return;
        }
        $btn.prop('disabled', true);
        var payload = Object.assign({
            id: $('#vitPgId').val() || '0',
            titulo: titulo,
            slug: $('#vitPgSlug').val() || '',
            resumo: $('#vitPgResumo').val() || '',
            meta_title: $('#vitPgMetaTitle').val() || '',
            meta_description: $('#vitPgMetaDesc').val() || '',
            og_image: $('#vitPgOgImage').val() || '',
            template_chave: $('#vitPgTemplateChave').val() || 'personalizado',
            layout_modo: $('#vitPgLayoutModo').val() || 'container',
            conteudo_codigo: $('#vitPgCodigo').val() || '',
            ativo: $('#vitPgAtivo').val() === '1' ? 1 : 0,
            ordem: $('#vitPgOrdem').val() || 0,
            adicionar_ao_menu: $('#vitPgAddMenu').is(':checked') ? 1 : 0
        }, getCsrf());

        $.ajax({
            url: adminUrl + '/salvar_pagina',
            type: 'POST',
            dataType: 'json',
            data: payload
        }).done(function (res) {
            syncToken();
            if (!res || !res.ok) {
                notify((res && res.erro) || 'Erro ao salvar página.', 'error');
                return;
            }
            notify(res.mensagem || 'Página salva!', 'success');
            if (pageModal && $) $(pageModal).modal('hide');
            setTimeout(function () {
                window.location.href = buildTabUrl('paginas');
            }, 350);
        }).fail(function () {
            notify('Falha de comunicação ao salvar página.', 'error');
        }).always(function () {
            $btn.prop('disabled', false);
        });
    });

    $(document).on('click', '.vit-toggle-page-btn', function () {
        var $b = $(this);
        var id = $b.attr('data-id');
        var novo = $b.attr('data-val') === '1' ? 0 : 1;
        $.post(adminUrl + '/toggle_pagina', Object.assign({ id: id, ativo: novo }, getCsrf()), function (res) {
            syncToken();
            if (!res || !res.ok) return;
            $('.vit-toggle-page-btn[data-id="' + id + '"]').each(function () {
                $(this).attr('data-val', String(novo))
                    .toggleClass('is-on', novo === 1)
                    .text(novo === 1 ? 'Publicada' : 'Rascunho');
            });
        }, 'json');
    });

    $(document).on('click', '.vit-del-page-btn', function () {
        var id = $(this).attr('data-id');
        confirmAction('Excluir página?', 'Os links de menu vinculados a esta página também serão removidos.', function () {
            $.post(adminUrl + '/excluir_pagina', Object.assign({ id: id }, getCsrf()), function (res) {
                syncToken();
                if (res && res.ok) {
                    notify('Página excluída.', 'success');
                    setTimeout(function () { window.location.href = buildTabUrl('paginas'); }, 300);
                }
            }, 'json');
        });
    });

    // Duplicar página com 1 clique
    $(document).on('click', '.vit-dup-page-btn', function () {
        var $b = $(this);
        var id = $b.attr('data-id');
        if ($b.prop('disabled')) return;
        $b.prop('disabled', true);
        $.post(adminUrl + '/duplicar_pagina', Object.assign({ id: id }, getCsrf()), function (res) {
            syncToken();
            if (res && res.ok) {
                notify(res.mensagem || 'Página duplicada como rascunho!', 'success');
                setTimeout(function () { window.location.href = buildTabUrl('paginas'); }, 350);
            } else {
                notify((res && res.erro) || 'Não foi possível duplicar a página.', 'error');
                $b.prop('disabled', false);
            }
        }, 'json').fail(function () {
            notify('Erro de comunicação ao duplicar página.', 'error');
            $b.prop('disabled', false);
        });
    });

    // Copiar link direto da página
    function copyTextFallback(text) {
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).catch(function () {});
            return;
        }
        var ta = document.createElement('textarea');
        ta.value = text;
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.select();
        try { document.execCommand('copy'); } catch (e) {}
        ta.remove();
    }
    $(document).on('click', '.vit-copy-page-url-btn', function () {
        var url = $(this).attr('data-url') || '';
        if (!url) return;
        copyTextFallback(url);
        notify('Link da página copiado!', 'success');
    });

    // Seletor visual de ícones no modal de Menu
    function syncIconPicker() {
        var val = ($('#vitMenuIcone').val() || '').trim();
        document.querySelectorAll('#vitIconPicker .vit-icon-pick-btn').forEach(function (b) {
            b.classList.toggle('is-selected', (b.getAttribute('data-icon') || '') === val);
        });
    }
    $(document).on('click', '#vitIconPicker .vit-icon-pick-btn', function () {
        $('#vitMenuIcone').val($(this).attr('data-icon') || '');
        syncIconPicker();
    });
    $(document).on('input', '#vitMenuIcone', syncIconPicker);

    // ==================== MENUS DINÂMICOS ====================

    function syncMenuTipoFields() {
        var tipo = $('#vitMenuTipo').val() || 'url';
        $('#vitMenuPaginaWrap').toggle(tipo === 'pagina');
        $('#vitMenuCategoriaWrap').toggle(tipo === 'categoria');
        $('#vitMenuUrlWrap').toggle(tipo === 'url');
    }

    $(document).on('change', '#vitMenuTipo', syncMenuTipoFields);

    $(document).on('click', '#vitBtnNovoMenu', function () {
        $('#vitMenuModalTitle').text('Novo Item de Menu');
        $('#vitMenuId').val('0');
        $('#vitMenuTitulo').val('');
        $('#vitMenuLocal').val('header');
        $('#vitMenuTipo').val($('#vitMenuPaginaId option').length ? 'pagina' : 'url');
        $('#vitMenuPaginaId').val($('#vitMenuPaginaId option:first').val() || '');
        $('#vitMenuCategoria').val('');
        $('#vitMenuDestinoUrl').val('');
        $('#vitMenuIcone').val('bx-file');
        syncIconPicker();
        $('#vitMenuOrdem').val('0');
        $('#vitMenuAtivo').prop('checked', true);
        $('#vitMenuNovaAba').prop('checked', false);
        syncMenuTipoFields();
        if (menuModal && $) $(menuModal).modal('show');
    });

    $(document).on('click', '.vit-edit-menu-btn', function () {
        var $btn = $(this);
        $('#vitMenuModalTitle').text('Editar Item de Menu');
        $('#vitMenuId').val($btn.attr('data-id') || '0');
        $('#vitMenuTitulo').val($btn.attr('data-titulo') || '');
        $('#vitMenuLocal').val($btn.attr('data-local') || 'header');
        var tipo = $btn.attr('data-tipo') || 'url';
        $('#vitMenuTipo').val(tipo);
        $('#vitMenuPaginaId').val($btn.attr('data-pagina-id') || '');
        $('#vitMenuCategoria').val(tipo === 'categoria' ? ($btn.attr('data-destino') || '') : '');
        $('#vitMenuDestinoUrl').val(tipo === 'url' ? ($btn.attr('data-destino') || '') : '');
        $('#vitMenuIcone').val($btn.attr('data-icone') || '');
        syncIconPicker();
        $('#vitMenuOrdem').val($btn.attr('data-ordem') || '0');
        $('#vitMenuAtivo').prop('checked', $btn.attr('data-ativo') === '1');
        $('#vitMenuNovaAba').prop('checked', $btn.attr('data-nova-aba') === '1');
        syncMenuTipoFields();
        if (menuModal && $) $(menuModal).modal('show');
    });

    $(document).on('click', '#vitBtnSalvarMenu', function () {
        var $btn = $(this);
        var tipo = $('#vitMenuTipo').val() || 'url';
        var destino = tipo === 'categoria'
            ? ($('#vitMenuCategoria').val() || '')
            : (tipo === 'url' ? ($('#vitMenuDestinoUrl').val() || '') : '');
        var titulo = ($('#vitMenuTitulo').val() || '').trim();
        if (!titulo) {
            notify('Informe o título do item de menu.', 'warning');
            return;
        }
        $btn.prop('disabled', true);
        $.ajax({
            url: adminUrl + '/salvar_menu',
            type: 'POST',
            dataType: 'json',
            data: Object.assign({
                id: $('#vitMenuId').val() || '0',
                titulo: titulo,
                localizacao: $('#vitMenuLocal').val() || 'header',
                tipo: tipo,
                pagina_id: tipo === 'pagina' ? ($('#vitMenuPaginaId').val() || 0) : 0,
                destino: destino,
                icone: $('#vitMenuIcone').val() || '',
                ordem: $('#vitMenuOrdem').val() || 0,
                ativo: $('#vitMenuAtivo').is(':checked') ? 1 : 0,
                nova_aba: $('#vitMenuNovaAba').is(':checked') ? 1 : 0
            }, getCsrf())
        }).done(function (res) {
            syncToken();
            if (!res || !res.ok) {
                notify((res && res.erro) || 'Não foi possível salvar o item de menu.', 'error');
                return;
            }
            notify(res.mensagem || 'Menu salvo!', 'success');
            if (menuModal && $) $(menuModal).modal('hide');
            setTimeout(function () { window.location.href = buildTabUrl('menus'); }, 350);
        }).fail(function () {
            notify('Erro de comunicação ao salvar menu.', 'error');
        }).always(function () {
            $btn.prop('disabled', false);
        });
    });

    $(document).on('click', '.vit-toggle-menu-btn', function () {
        var $b = $(this);
        var id = $b.attr('data-id');
        var novo = $b.attr('data-val') === '1' ? 0 : 1;
        $.post(adminUrl + '/toggle_menu', Object.assign({ id: id, ativo: novo }, getCsrf()), function (res) {
            syncToken();
            if (!res || !res.ok) return;
            $('.vit-toggle-menu-btn[data-id="' + id + '"]').each(function () {
                $(this).attr('data-val', String(novo))
                    .toggleClass('is-on', novo === 1)
                    .text(novo === 1 ? 'Ativo' : 'Oculto');
            });
        }, 'json');
    });

    $(document).on('click', '.vit-move-menu-btn', function () {
        var id = $(this).attr('data-id');
        var dir = $(this).attr('data-dir');
        $.post(adminUrl + '/reordenar_menu', Object.assign({ id: id, direcao: dir }, getCsrf()), function (res) {
            syncToken();
            if (res && res.ok) {
                window.location.href = buildTabUrl('menus');
            }
        }, 'json');
    });

    $(document).on('click', '.vit-del-menu-btn', function () {
        var id = $(this).attr('data-id');
        confirmAction('Excluir item de menu?', 'O link será removido da navegação da vitrine.', function () {
            $.post(adminUrl + '/excluir_menu', Object.assign({ id: id }, getCsrf()), function (res) {
                syncToken();
                if (res && res.ok) {
                    window.location.href = buildTabUrl('menus');
                }
            }, 'json');
        });
    });

    $(document).on('click', '#vitMenuFilterTrack .vit-filter-pill', function () {
        var loc = $(this).attr('data-loc') || 'todos';
        $('#vitMenuFilterTrack .vit-filter-pill').removeClass('is-active');
        $(this).addClass('is-active');
        document.querySelectorAll('.vit-menu-row').forEach(function (row) {
            var rLoc = row.getAttribute('data-loc') || 'header';
            var match = loc === 'todos' || rLoc === 'ambos' || rLoc === loc;
            row.style.display = match ? '' : 'none';
        });
    });

    // Popover de dicas ?
    var $vitPop = $('#vitHelpPopover');
    function fecharVitPop() { $vitPop.hide(); }
    $(document).on('click', '.vit-help-btn', function (e) {
        e.preventDefault();
        e.stopPropagation();
        if ($vitPop.is(':visible') && $vitPop.data('owner') === this) {
            fecharVitPop();
            return;
        }
        var txt = this.getAttribute('data-help') || '';
        if (!txt) return;
        $vitPop.data('owner', this).text(txt).css({ display: 'block', top: '0px', left: '0px' });
        var r = this.getBoundingClientRect();
        var pw = $vitPop.outerWidth() || 280;
        var ph = $vitPop.outerHeight() || 80;
        var left = Math.max(12, Math.min(r.left, window.innerWidth - pw - 12));
        var top = (r.bottom + ph + 10 <= window.innerHeight) ? (r.bottom + 8) : Math.max(12, r.top - ph - 8);
        $vitPop.css({ left: left + 'px', top: top + 'px' });
    });
    $(document).on('click', function (e) {
        if (!$(e.target).closest('#vitHelpPopover, .vit-help-btn').length) fecharVitPop();
    });
    $(document).on('keydown', function (e) { if (e.key === 'Escape') fecharVitPop(); });
    window.addEventListener('scroll', fecharVitPop, { passive: true, capture: true });
    window.addEventListener('resize', fecharVitPop, { passive: true });

    // Presets CSS/JS
    var presetsCodigo = {
        whats_pulse: {
            campo: 'custom_css',
            texto: '\n/* Animação pulsante no botão flutuante do WhatsApp */\n@keyframes vitWhatsPulse {\n  0%, 100% { transform: scale(1); box-shadow: 0 8px 24px rgba(22, 163, 74, 0.35); }\n  50% { transform: scale(1.07); box-shadow: 0 12px 30px rgba(22, 163, 74, 0.55); }\n}\n.vit-whats-float { animation: vitWhatsPulse 2.4s infinite; }\n'
        },
        selo_confianca: {
            campo: 'custom_css',
            texto: '\n/* Selo de confiança no rodapé */\n.vit-selo-confianca { margin-top: 8px; display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border-radius: 999px; background: rgba(15, 118, 110, 0.12); color: #0f766e; font-weight: 700; font-size: 12px; }\n',
            extraCampo: 'custom_body_js',
            extraTexto: '\n<script>\ndocument.addEventListener("DOMContentLoaded", function () {\n  var f = document.querySelector(".vit-footer-inner");\n  if (f && !document.querySelector(".vit-selo-confianca")) {\n    var d = document.createElement("div");\n    d.className = "vit-selo-confianca";\n    d.textContent = "Atendimento verificado • Garantia e suporte pelo WhatsApp";\n    f.appendChild(d);\n  }\n});\n<\/script>\n'
        },
        ga4: {
            campo: 'custom_head_html',
            texto: '\n<!-- Google Analytics GA4 -->\n<script async src="https://www.googletagmanager.com/gtag/js?id=G-XXXXXXXXXX"><\/script>\n<script>\nwindow.dataLayer = window.dataLayer || [];\nfunction gtag(){dataLayer.push(arguments);}\ngtag("js", new Date());\ngtag("config", "G-XXXXXXXXXX");\n<\/script>\n'
        },
        meta_pixel: {
            campo: 'custom_head_html',
            texto: '\n<!-- Meta Pixel -->\n<script>\n!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version="2.0";n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,"script","https://connect.facebook.net/en_US/fbevents.js");\nfbq("init", "SEU_PIXEL_ID");\nfbq("track", "PageView");\n<\/script>\n'
        }
    };

    $(document).on('click', '.vit-preset-btn', function () {
        var key = $(this).attr('data-preset');
        var p = presetsCodigo[key];
        if (!p) return;
        [p.campo, p.extraCampo].forEach(function (nm) {
            if (!nm) return;
            var ta = document.querySelector('textarea[name="' + nm + '"]');
            var det = ta ? ta.closest('details') : null;
            if (det) det.open = true;
        });
        var el = document.querySelector('textarea[name="' + p.campo + '"]');
        if (el) {
            el.value = (el.value ? el.value.replace(/\s+$/, '') + '\n' : '') + p.texto.replace(/^\n/, '');
            el.focus();
        }
        if (p.extraCampo) {
            var el2 = document.querySelector('textarea[name="' + p.extraCampo + '"]');
            if (el2) {
                el2.value = (el2.value ? el2.value.replace(/\s+$/, '') + '\n' : '') + p.extraTexto.replace(/^\n/, '');
            }
        }
        notify('Modelo inserido! Revise e clique em Salvar.', 'info');
    });

    $(document).on('click', '#btnVitZerarCooldown', function () {
        var $btn = $(this);
        if ($btn.prop('disabled')) return;
        $btn.prop('disabled', true);
        $.ajax({
            url: adminUrl + '/zerar_cooldown_midia',
            type: 'POST',
            dataType: 'json',
            data: getCsrf()
        }).done(function (res) {
            syncToken();
            notify((res && (res.msg || res.erro)) || 'Cooldown atualizado.', res && res.ok ? 'success' : 'error');
        }).fail(function () {
            notify('Erro ao zerar cooldown.', 'error');
        }).always(function () {
            $btn.prop('disabled', false);
        });
    });

    // ==================== PRÉVIA AO VIVO EM APARÊNCIA & BANNERS ====================

    function updateAparenciaPreview() {
        var stage = document.getElementById('vitLpStage');
        if (!stage) return;
        var primary = (document.getElementById('vitApCorPrimaria') || {}).value || '#0f766e';
        var secondary = (document.getElementById('vitApCorSecundaria') || {}).value || '#0f172a';
        var tema = (document.getElementById('vitApTema') || {}).value || 'light';
        var estilo = (document.getElementById('vitApEstiloCard') || {}).value || 'modern';
        var nomeLoja = (document.getElementById('vitApNomeLoja') || {}).value || 'Minha Loja';
        var aviso = ((document.getElementById('vitApAvisoTopo') || {}).value || '').trim();
        var parcel = ((document.getElementById('vitApParcelamento') || {}).value || '').trim();
        var showPreco = !!(document.getElementById('vitApMostrarPreco') || {}).checked;
        var showEstoque = !!(document.getElementById('vitApMostrarEstoque') || {}).checked;
        var showCodigo = !!(document.getElementById('vitApMostrarCodigo') || {}).checked;

        stage.style.setProperty('--lp-primary', primary);
        stage.style.setProperty('--lp-secondary', secondary);
        stage.classList.toggle('is-dark', tema === 'dark');
        stage.classList.remove('style-modern', 'style-minimal', 'style-bordered');
        stage.classList.add('style-' + estilo);

        var pill = document.getElementById('vitLpThemePill');
        var resumo = document.getElementById('vitApTemaResumo');
        if (pill) pill.textContent = tema === 'dark' ? 'Escuro' : (tema === 'auto' ? 'Auto' : 'Claro');
        if (resumo) resumo.textContent = tema === 'dark' ? 'Tema Escuro' : (tema === 'auto' ? 'Tema Automático' : 'Tema Claro');

        var elNome = document.getElementById('vitLpStoreName');
        var elAviso = document.getElementById('vitLpAviso');
        var elParcel = document.getElementById('vitLpParcel');
        var elCode = document.getElementById('vitLpCode');
        var elStock = document.getElementById('vitLpStock');
        var elPriceWrap = document.getElementById('vitLpPriceWrap');
        var elConsult = document.getElementById('vitLpConsult');

        if (elNome) elNome.textContent = nomeLoja;
        if (elAviso) { elAviso.textContent = aviso; elAviso.style.display = aviso ? '' : 'none'; }
        if (elParcel) elParcel.textContent = parcel;
        if (elCode) elCode.style.display = showCodigo ? '' : 'none';
        if (elStock) elStock.style.display = showEstoque ? '' : 'none';
        if (elPriceWrap) elPriceWrap.style.display = showPreco ? '' : 'none';
        if (elConsult) elConsult.style.display = showPreco ? 'none' : '';
    }

    $(document).on(
        'input change',
        '#vitApCorPrimaria, #vitApCorSecundaria, #vitApTema, #vitApEstiloCard, #vitApNomeLoja, #vitApAvisoTopo, #vitApParcelamento, #vitApMostrarPreco, #vitApMostrarEstoque, #vitApMostrarCodigo',
        updateAparenciaPreview
    );
    updateAparenciaPreview();

    $(document).on('click', '#vitBtnToggleAddBanner', function () {
        var box = document.getElementById('vitAddBannerBox');
        if (!box) return;
        var open = box.style.display === 'none' || box.style.display === '';
        box.style.display = open ? 'block' : 'none';
        $(this).html(open ? '<i class="bx bx-x"></i> Fechar' : '<i class="bx bx-plus"></i> Novo Banner');
    });

    // Salvar configurações via AJAX para permanecer na aba atual e na mesma posição de scroll
    $(document).on('submit', '#vitAparenciaForm, #vitContatoForm, #vitCodigoForm', function (e) {
        e.preventDefault();
        var $form = $(this);
        var $btn = $form.find('button[type="submit"]').first();
        if ($btn.prop('disabled')) return;
        var action = $form.attr('action') || (adminUrl + '/salvar_config');
        var dataStr = $form.serialize();
        var csrf = getCsrf();
        Object.keys(csrf).forEach(function (k) {
            if (dataStr.indexOf(encodeURIComponent(k) + '=') === -1) {
                dataStr += (dataStr ? '&' : '') + encodeURIComponent(k) + '=' + encodeURIComponent(csrf[k]);
            }
        });
        $btn.prop('disabled', true);
        $.ajax({
            url: action,
            type: 'POST',
            dataType: 'json',
            data: dataStr,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        }).done(function (res) {
            syncToken();
            if (!res || !res.ok) {
                notify((res && res.erro) || 'Não foi possível salvar as configurações.', 'error');
                return;
            }
            if (res.config) {
                cfg.corPrimaria = res.config.cor_primaria || cfg.corPrimaria;
                cfg.corSecundaria = res.config.cor_secundaria || cfg.corSecundaria;
                cfg.temaVitrine = res.config.tema_vitrine || cfg.temaVitrine;
                if (res.config.produtos_por_pagina) {
                    cfg.produtosPorPagina = res.config.produtos_por_pagina;
                }
                if (res.config.exibir_servicos !== undefined) {
                    var exServ = Number(res.config.exibir_servicos) === 1;
                    $('#vitServExibirSwitch').prop('checked', exServ);
                    $('#vitServOpenPageBtn').toggle(exServ);
                }
            }
            if (Array.isArray(res.blocos)) {
                renderBlocksList(res.blocos);
            }
            if (res.url_publica) {
                var urlEl = document.getElementById('vitPublicUrlTxt');
                if (urlEl) urlEl.textContent = res.url_publica;
            }
            notify(res.mensagem || 'Configurações salvas!', 'success');
        }).fail(function () {
            notify('Erro de comunicação ao salvar configurações.', 'error');
        }).always(function () {
            $btn.prop('disabled', false);
        });
    });

    // Inicializa máscara monetária centavos nos inputs rápidos de preço (§2.24)
    if (window.MaposMoneyInput && typeof window.MaposMoneyInput.attach === 'function') {
        document.querySelectorAll('.vit-inline-price.money').forEach(function (inp) {
            window.MaposMoneyInput.attach(inp);
        });
    }

    // ==================== ABA BLOCOS (ESTILO SHOPIFY) ====================
    var tiposBlocos = cfg.tiposBlocos || {};
    var $blockModal = $('#vitBlockModal');
    if ($blockModal.length && $blockModal.parent()[0] !== document.body) {
        $blockModal.appendTo(document.body);
    }

    function escBlk(s) {
        return String(s || '').replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    function renderBlocksList(blocos) {
        var listEl = document.getElementById('vitBlocksList');
        var badgeEl = document.getElementById('vitBlocosTabBadge');
        if (badgeEl) badgeEl.textContent = String((blocos || []).length);
        if (!listEl || !Array.isArray(blocos)) return;
        var canEdit = !!document.getElementById('vitBtnNovoBloco');
        var total = blocos.length;

        listEl.innerHTML = blocos.map(function (b, idx) {
            var isFirst = idx === 0;
            var isLast = idx === total - 1;
            var isCat = b.tipo === 'catalogo';
            var on = Number(b.ativo) === 1;
            return '<div class="vit-block-row' + (on ? '' : ' is-inactive') + '" draggable="' + (canEdit ? 'true' : 'false') + '" data-id="' + b.id + '" data-tipo="' + escBlk(b.tipo) + '">'
                + '<div class="vit-block-main">'
                + (canEdit ? '<button type="button" class="vit-drag-handle" title="Arrastar para reordenar" aria-label="Arrastar para reordenar"><i class="bx bx-grid-vertical"></i></button>' : '')
                + '<span class="vit-block-order">#' + (idx + 1) + '</span>'
                + '<span class="vit-block-icon" style="--blk-color:' + escBlk(b.tipo_color || '#0f766e') + ';"><i class="bx ' + escBlk(b.tipo_icon || 'bx-layout') + '"></i></span>'
                + '<div class="vit-block-info">'
                + '<div class="vit-block-title-row"><strong>' + escBlk(b.titulo) + '</strong><span class="vit-block-type-pill">' + escBlk(b.tipo_label) + '</span></div>'
                + '<div class="vit-block-summary">' + escBlk(b.resumo_admin || '') + '</div>'
                + '</div></div>'
                + '<div class="vit-block-actions">'
                + '<button type="button" class="vit-chip-toggle ' + (on ? 'is-on' : '') + ' vit-toggle-block-btn" data-id="' + b.id + '" data-val="' + (on ? '1' : '0') + '"' + (canEdit ? '' : ' disabled') + '>' + (on ? 'Ativo' : 'Oculto') + '</button>'
                + (canEdit
                    ? '<div class="vit-order-group">'
                    + '<button type="button" class="vit-act-btn is-icon is-soft vit-move-block-btn" data-id="' + b.id + '" data-dir="up" title="Subir"' + (isFirst ? ' disabled' : '') + '><i class="bx bx-up-arrow-alt"></i></button>'
                    + '<button type="button" class="vit-act-btn is-icon is-soft vit-move-block-btn" data-id="' + b.id + '" data-dir="down" title="Descer"' + (isLast ? ' disabled' : '') + '><i class="bx bx-down-arrow-alt"></i></button>'
                    + '</div>'
                    + '<button type="button" class="vit-act-btn is-primary vit-edit-block-btn" data-id="' + b.id + '" title="Editar bloco"><i class="bx bx-edit"></i> Editar</button>'
                    + (!b.is_core ? '<button type="button" class="vit-act-btn is-icon is-soft vit-dup-block-btn" data-id="' + b.id + '" title="Duplicar bloco"><i class="bx bx-copy"></i></button>' : '')
                    + '<button type="button" class="vit-act-btn is-icon is-danger vit-del-block-btn' + (isCat ? ' is-disabled-action' : '') + '" data-id="' + b.id + '"' + (isCat ? ' disabled aria-disabled="true" title="Catálogo principal não pode ser excluído. Desative a chave para ocultar."' : ' title="Excluir bloco"') + '><i class="bx bx-trash"></i></button>'
                    : '')
                + '</div></div>';
        }).join('');
    }

    function setBlkImgThumb(el, url) {
        if (!el) return;
        if (url) {
            el.innerHTML = '<img src="' + escBlk(url) + '" alt="">';
        } else {
            el.innerHTML = '<i class="bx bx-image"></i>';
        }
    }

    function createGaleriaRow(it) {
        it = it || {};
        var $row = $('<div class="vit-blk-repeat-item"></div>');
        var $picker = $('<div class="vit-blk-img-picker-row"></div>');
        var thumbUrl = it.img_url || (/^https?:\/\//i.test(it.img || '') ? it.img : '');
        var $thumb = $('<div class="vit-blk-img-thumb"></div>');
        setBlkImgThumb($thumb[0], thumbUrl);
        var $imgInp = $('<input type="text" class="blk-gal-img" placeholder="URL https:// ou envie pelo Estúdio">').val(it.img || '');
        var $pickBtn = $('<button type="button" class="vit-act-btn is-soft blk-pick-img-btn"><i class="bx bx-image-add"></i> Estúdio</button>');
        var $rmBtn = $('<button type="button" class="vit-act-btn is-icon is-danger blk-rm-repeat-btn" title="Remover item"><i class="bx bx-trash"></i></button>');
        $picker.append($thumb, $imgInp, $pickBtn, $rmBtn);

        var $grid = $('<div class="vit-form-grid-2" style="margin-bottom:0;"></div>');
        $grid.append($('<input type="text" class="blk-gal-titulo" placeholder="Legenda da foto">').val(it.titulo || ''));
        $grid.append($('<input type="text" class="blk-gal-link" placeholder="Link opcional (https:// ou #catalogo)">').val(it.link || ''));
        $row.append($picker, $grid);
        return $row;
    }

    function createInstaRow(pt) {
        pt = pt || {};
        var $row = $('<div class="vit-blk-repeat-item"></div>');
        var $picker = $('<div class="vit-blk-img-picker-row"></div>');
        var thumbUrl = pt.img_url || (/^https?:\/\//i.test(pt.img || '') ? pt.img : '');
        var $thumb = $('<div class="vit-blk-img-thumb"></div>');
        setBlkImgThumb($thumb[0], thumbUrl);
        var $imgInp = $('<input type="text" class="blk-inst-img" placeholder="Imagem da postagem ou Estúdio">').val(pt.img || '');
        var $pickBtn = $('<button type="button" class="vit-act-btn is-soft blk-pick-img-btn"><i class="bx bx-image-add"></i> Estúdio</button>');
        var $rmBtn = $('<button type="button" class="vit-act-btn is-icon is-danger blk-rm-repeat-btn" title="Remover postagem"><i class="bx bx-trash"></i></button>');
        $picker.append($thumb, $imgInp, $pickBtn, $rmBtn);

        var $grid = $('<div class="vit-form-grid-2" style="margin-bottom:0;"></div>');
        $grid.append($('<input type="text" class="blk-inst-legenda" placeholder="Legenda curta do post">').val(pt.legenda || ''));
        $grid.append($('<input type="text" class="blk-inst-url" placeholder="Link do post ou reel no Instagram">').val(pt.url || ''));
        $row.append($picker, $grid);
        return $row;
    }

    function updateRepeatEmpty($list, emptyText) {
        $list.find('.vit-blk-repeat-empty').remove();
        if (!$list.find('.vit-blk-repeat-item').length) {
            $list.append('<div class="vit-blk-repeat-empty">' + escBlk(emptyText) + '</div>');
        }
    }

    function syncBlockModalTypeUI(tipo) {
        $('#vitBlkTipo').val(tipo);
        $('#vitBlkTypeGrid .vit-blk-type-card').each(function () {
            $(this).toggleClass('is-active', $(this).attr('data-tipo') === tipo);
        });
        $('.vit-blk-fields-group').hide();
        $('.vit-blk-fields-group[data-block-fields="' + tipo + '"]').show();
        var meta = tiposBlocos[tipo];
        if (meta) {
            $('#vitBlkSelectedTypeBadge').html('<i class="bx ' + escBlk(meta.icon) + '" style="color:' + escBlk(meta.color) + ';"></i> ' + escBlk(meta.label));
        }
    }

    function openBlockModal(bloco, defaultTipo) {
        var isEdit = !!(bloco && bloco.id);
        var tipo = isEdit ? bloco.tipo : (defaultTipo || 'banner_promo');
        var bcfg = (isEdit && bloco.config) ? bloco.config : {};

        $('#vitBlkId').val(isEdit ? bloco.id : 0);
        $('#vitBlockModalTitle').text(isEdit ? ('Editar: ' + (bloco.titulo || 'Bloco')) : 'Novo Bloco da Vitrine');
        $('#vitBlkTipoPickerWrap').toggle(!isEdit);
        $('#vitBlkSelectedTypeBadge').toggle(isEdit);

        var meta = tiposBlocos[tipo] || {};
        $('#vitBlkTitulo').val(isEdit ? (bloco.titulo || '') : (meta.label || ''));
        $('#vitBlkSubtitulo').val(isEdit ? (bloco.subtitulo || '') : '');
        $('#vitBlkAtivo').prop('checked', isEdit ? (Number(bloco.ativo) === 1) : true);

        // Banners
        $('#vitBlkBannerAutoplay').val(String(bcfg.autoplay_seg !== undefined ? bcfg.autoplay_seg : 6));

        // Catálogo
        $('#vitBlkCatLayout').val(bcfg.layout || 'grid');
        $('#vitBlkCatLimite').val(String(bcfg.limite_home !== undefined ? bcfg.limite_home : 0));
        $('#vitBlkCatEnquadrado').prop('checked', bcfg.enquadrado === undefined ? true : Number(bcfg.enquadrado) === 1);
        $('#vitBlkCatPaginacao').prop('checked', bcfg.mostrar_paginacao === undefined ? true : Number(bcfg.mostrar_paginacao) === 1);
        $('#vitBlkCatVerTodos').prop('checked', bcfg.mostrar_ver_todos === undefined ? true : Number(bcfg.mostrar_ver_todos) === 1);
        $('#vitBlkCatBusca').prop('checked', bcfg.mostrar_busca === undefined ? true : Number(bcfg.mostrar_busca) === 1);

        // Serviços
        $('#vitBlkServLayout').val(bcfg.layout || 'grid');
        $('#vitBlkServLimite').val(String(bcfg.limite_home !== undefined ? bcfg.limite_home : 4));
        $('#vitBlkServEnquadrado').prop('checked', bcfg.enquadrado === undefined ? true : Number(bcfg.enquadrado) === 1);
        $('#vitBlkServPaginacao').prop('checked', bcfg.mostrar_paginacao === undefined ? true : Number(bcfg.mostrar_paginacao) === 1);
        $('#vitBlkServVerTodos').prop('checked', bcfg.mostrar_ver_todos === undefined ? true : Number(bcfg.mostrar_ver_todos) === 1);

        // Banner Promo
        $('#vitBlkPromoBtnTxt').val(bcfg.texto_botao || (isEdit ? '' : 'Ver Ofertas'));
        $('#vitBlkPromoBtnLink').val(bcfg.link_botao || '#catalogo');
        $('#vitBlkPromoAlign').val(bcfg.alinhamento || 'left');
        $('#vitBlkPromoHeight').val(bcfg.altura || 'normal');
        var cIni = bcfg.cor_inicio || cfg.corSecundaria || '#0f172a';
        var cFim = bcfg.cor_fim || cfg.corPrimaria || '#0f766e';
        $('#vitBlkPromoCorIni').val(cIni).trigger('change');
        $('#vitBlkPromoCorFim').val(cFim).trigger('change');
        $('#vitBlkPromoImg').val(bcfg.imagem || '');
        setBlkImgThumb(document.getElementById('vitBlkPromoImgThumb'), bcfg.imagem_url || (/^https?:\/\//i.test(bcfg.imagem || '') ? bcfg.imagem : ''));

        // Galeria
        $('#vitBlkGaleriaLayout').val(bcfg.layout || 'grid-3');
        var $galList = $('#vitBlkGaleriaItems').empty();
        if (Array.isArray(bcfg.itens) && bcfg.itens.length) {
            bcfg.itens.forEach(function (it) { $galList.append(createGaleriaRow(it)); });
        }
        updateRepeatEmpty($galList, 'Nenhuma foto adicionada ainda. Clique em Adicionar Foto.');

        // Mapa
        $('#vitBlkMapaEndereco').val(isEdit ? (bcfg.endereco || '') : (cfg.enderecoPadrao || ''));
        $('#vitBlkMapaUrl').val(isEdit ? (bcfg.maps_url || '') : (cfg.mapsPadrao || ''));
        $('#vitBlkMapaHorario').val(isEdit ? (bcfg.horario || '') : (cfg.horarioPadrao || ''));
        $('#vitBlkMapaAltura').val(String(bcfg.altura_px || 340));
        $('#vitBlkMapaCard').prop('checked', bcfg.exibir_card === undefined ? true : Number(bcfg.exibir_card) === 1);
        $('#vitBlkMapaWhats').prop('checked', bcfg.exibir_whatsapp === undefined ? true : Number(bcfg.exibir_whatsapp) === 1);

        // Instagram
        var defInsta = cfg.instagramPadrao || '';
        var defHandle = '';
        if (defInsta && defInsta.indexOf('instagram.com/') !== -1) {
            defHandle = defInsta.split('instagram.com/')[1].split(/[/?#]/)[0] || '';
        }
        $('#vitBlkInstaHandle').val(isEdit ? (bcfg.handle || '') : defHandle);
        $('#vitBlkInstaPerfilUrl').val(isEdit ? (bcfg.perfil_url || '') : defInsta);
        $('#vitBlkInstaLayout').val(bcfg.layout || 'grid-4');
        $('#vitBlkInstaBtnTxt').val(bcfg.texto_botao || 'Seguir no Instagram');
        $('#vitBlkInstaEmbed').val(bcfg.embed_html || '');
        var $instList = $('#vitBlkInstaPosts').empty();
        if (Array.isArray(bcfg.posts) && bcfg.posts.length) {
            bcfg.posts.forEach(function (pt) { $instList.append(createInstaRow(pt)); });
        }
        updateRepeatEmpty($instList, 'Nenhuma postagem adicionada. Adicione fotos com o link do post ou cole o código embed abaixo.');

        // HTML
        $('#vitBlkHtmlLargura').val(bcfg.largura || 'container');
        $('#vitBlkHtmlCodigo').val(bcfg.codigo || '');

        syncBlockModalTypeUI(tipo);
        renderBlockPromoPreview(bcfg.imagem_url || '');
        if (tipo === 'html') {
            renderBlockHtmlPreview();
        }
        if ($blockModal.modal) {
            $blockModal.modal('show');
        }
    }

    var blkPromoPreviewImgUrl = '';
    var blkHtmlPrevTimer = null;

    function renderBlockPromoPreview(overrideUrl) {
        var el = document.getElementById('vitBlkPromoPreview');
        if (!el) return;
        if (typeof overrideUrl === 'string') {
            blkPromoPreviewImgUrl = overrideUrl;
        }
        var rawImg = ($('#vitBlkPromoImg').val() || '').trim();
        var bgUrl = '';
        if (rawImg) {
            bgUrl = /^https?:\/\//i.test(rawImg) ? rawImg : blkPromoPreviewImgUrl;
        }
        var cIni = $('#vitBlkPromoCorIni').val() || '#0f172a';
        var cFim = $('#vitBlkPromoCorFim').val() || '#0f766e';
        var align = $('#vitBlkPromoAlign').val() === 'center' ? 'is-center' : 'is-left';
        var height = $('#vitBlkPromoHeight').val() || 'normal';
        var title = ($('#vitBlkTitulo').val() || '').trim() || 'Título do Banner Promocional';
        var sub = ($('#vitBlkSubtitulo').val() || '').trim();
        var btnTxt = ($('#vitBlkPromoBtnTxt').val() || '').trim();

        el.className = 'vit-blk-promo-preview ' + align + ' is-' + height;
        if (bgUrl) {
            el.style.backgroundImage = 'linear-gradient(90deg, rgba(15,23,42,0.82), rgba(15,23,42,0.38)), url("' + bgUrl.replace(/"/g, '&quot;') + '")';
            el.style.backgroundColor = cIni;
        } else {
            el.style.backgroundImage = 'linear-gradient(135deg, ' + cIni + ', ' + cFim + ')';
        }
        el.innerHTML = '<h4>' + escBlk(title) + '</h4>'
            + (sub ? '<p>' + escBlk(sub) + '</p>' : '')
            + (btnTxt ? '<span class="vit-blk-prev-cta">' + escBlk(btnTxt) + ' <i class="bx bx-right-arrow-alt"></i></span>' : '');
    }

    function renderBlockHtmlPreview() {
        var frame = document.getElementById('vitBlkHtmlPreviewFrame');
        if (!frame) return;
        var code = ($('#vitBlkHtmlCodigo').val() || '').trim();
        var isDarkPrev = cfg.temaVitrine === 'dark';
        var bg = isDarkPrev ? '#0f172a' : '#ffffff';
        var fg = isDarkPrev ? '#f1f5f9' : '#0f172a';
        var docHtml = '<!DOCTYPE html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            + '<style>body{margin:0;padding:12px;font-family:system-ui,-apple-system,sans-serif;background:' + bg + ';color:' + fg + ';box-sizing:border-box;}*,*::before,*::after{box-sizing:inherit;max-width:100%;}</style>'
            + '</head><body>'
            + (code || '<div style="text-align:center;padding:28px 12px;opacity:.55;font-size:13px;">Digite ou cole HTML/CSS/JS acima para visualizar aqui.</div>')
            + '</body></html>';
        frame.srcdoc = docHtml;
    }

    function collectBlockConfig(tipo) {
        if (tipo === 'banners') {
            return { autoplay_seg: parseInt($('#vitBlkBannerAutoplay').val() || '6', 10) };
        }
        if (tipo === 'catalogo') {
            return {
                layout: $('#vitBlkCatLayout').val() || 'grid',
                limite_home: parseInt($('#vitBlkCatLimite').val() || '0', 10) || 0,
                enquadrado: $('#vitBlkCatEnquadrado').is(':checked') ? 1 : 0,
                mostrar_paginacao: $('#vitBlkCatPaginacao').is(':checked') ? 1 : 0,
                mostrar_ver_todos: $('#vitBlkCatVerTodos').is(':checked') ? 1 : 0,
                mostrar_busca: $('#vitBlkCatBusca').is(':checked') ? 1 : 0
            };
        }
        if (tipo === 'servicos') {
            return {
                layout: $('#vitBlkServLayout').val() || 'grid',
                limite_home: parseInt($('#vitBlkServLimite').val() || '4', 10) || 4,
                enquadrado: $('#vitBlkServEnquadrado').is(':checked') ? 1 : 0,
                mostrar_paginacao: $('#vitBlkServPaginacao').is(':checked') ? 1 : 0,
                mostrar_ver_todos: $('#vitBlkServVerTodos').is(':checked') ? 1 : 0
            };
        }
        if (tipo === 'banner_promo') {
            return {
                texto_botao: $('#vitBlkPromoBtnTxt').val().trim(),
                link_botao: $('#vitBlkPromoBtnLink').val().trim(),
                alinhamento: $('#vitBlkPromoAlign').val(),
                altura: $('#vitBlkPromoHeight').val(),
                cor_inicio: $('#vitBlkPromoCorIni').val(),
                cor_fim: $('#vitBlkPromoCorFim').val(),
                imagem: $('#vitBlkPromoImg').val().trim()
            };
        }
        if (tipo === 'galeria') {
            var itens = [];
            $('#vitBlkGaleriaItems .vit-blk-repeat-item').each(function () {
                var img = $(this).find('.blk-gal-img').val().trim();
                if (!img) return;
                itens.push({
                    img: img,
                    titulo: $(this).find('.blk-gal-titulo').val().trim(),
                    link: $(this).find('.blk-gal-link').val().trim()
                });
            });
            return { layout: $('#vitBlkGaleriaLayout').val(), itens: itens };
        }
        if (tipo === 'mapa') {
            return {
                endereco: $('#vitBlkMapaEndereco').val().trim(),
                maps_url: $('#vitBlkMapaUrl').val().trim(),
                horario: $('#vitBlkMapaHorario').val().trim(),
                altura_px: parseInt($('#vitBlkMapaAltura').val() || '340', 10),
                exibir_card: $('#vitBlkMapaCard').is(':checked') ? 1 : 0,
                exibir_whatsapp: $('#vitBlkMapaWhats').is(':checked') ? 1 : 0
            };
        }
        if (tipo === 'instagram') {
            var posts = [];
            $('#vitBlkInstaPosts .vit-blk-repeat-item').each(function () {
                var img = $(this).find('.blk-inst-img').val().trim();
                if (!img) return;
                posts.push({
                    img: img,
                    legenda: $(this).find('.blk-inst-legenda').val().trim(),
                    url: $(this).find('.blk-inst-url').val().trim()
                });
            });
            return {
                handle: $('#vitBlkInstaHandle').val().trim(),
                perfil_url: $('#vitBlkInstaPerfilUrl').val().trim(),
                texto_botao: $('#vitBlkInstaBtnTxt').val().trim() || 'Seguir no Instagram',
                layout: $('#vitBlkInstaLayout').val(),
                posts: posts,
                embed_html: $('#vitBlkInstaEmbed').val()
            };
        }
        if (tipo === 'html') {
            return {
                largura: $('#vitBlkHtmlLargura').val(),
                codigo: $('#vitBlkHtmlCodigo').val()
            };
        }
        return {};
    }

    if ($blockModal.length) {
        $blockModal.on('show shown', function () { lockModalScroll(true); });
        $blockModal.on('hidden', function () { lockModalScroll(false); });
    }

    $(document).on('click', '#vitBtnNovoBloco', function () {
        openBlockModal(null, 'banner_promo');
    });
    $(document).on('click', '.vit-quick-blk-btn', function () {
        openBlockModal(null, $(this).attr('data-add-block-tipo') || 'banner_promo');
    });
    $(document).on('click', '#vitBlkTypeGrid .vit-blk-type-card', function () {
        var tipo = $(this).attr('data-tipo');
        var prevMeta = tiposBlocos[$('#vitBlkTipo').val()];
        var nextMeta = tiposBlocos[tipo];
        var curTitle = ($('#vitBlkTitulo').val() || '').trim();
        if (!curTitle || (prevMeta && curTitle === prevMeta.label)) {
            $('#vitBlkTitulo').val((nextMeta && nextMeta.label) || '');
        }
        syncBlockModalTypeUI(tipo);
        if (tipo === 'banner_promo') renderBlockPromoPreview();
        if (tipo === 'html') renderBlockHtmlPreview();
    });
    $(document).on('input change', '#vitBlkTitulo, #vitBlkSubtitulo, #vitBlkPromoBtnTxt, #vitBlkPromoAlign, #vitBlkPromoHeight, #vitBlkPromoCorIni, #vitBlkPromoCorFim', function () {
        if ($('#vitBlkTipo').val() === 'banner_promo') {
            renderBlockPromoPreview();
        }
    });
    $(document).on('input', '#vitBlkHtmlCodigo', function () {
        if (blkHtmlPrevTimer) clearTimeout(blkHtmlPrevTimer);
        blkHtmlPrevTimer = setTimeout(renderBlockHtmlPreview, 320);
    });
    $(document).on('click', '#vitBlkHtmlRefreshPreview', function () {
        renderBlockHtmlPreview();
    });
    $(document).on('click', '#vitBlkAddGaleriaItem', function () {
        var $list = $('#vitBlkGaleriaItems');
        $list.find('.vit-blk-repeat-empty').remove();
        $list.append(createGaleriaRow({}));
    });
    $(document).on('click', '#vitBlkAddInstaPost', function () {
        var $list = $('#vitBlkInstaPosts');
        $list.find('.vit-blk-repeat-empty').remove();
        $list.append(createInstaRow({}));
    });
    $(document).on('click', '.blk-rm-repeat-btn', function () {
        var $list = $(this).closest('.vit-blk-repeat-list');
        $(this).closest('.vit-blk-repeat-item').remove();
        if ($list.attr('id') === 'vitBlkGaleriaItems') {
            updateRepeatEmpty($list, 'Nenhuma foto adicionada ainda. Clique em Adicionar Foto.');
        } else {
            updateRepeatEmpty($list, 'Nenhuma postagem adicionada. Adicione fotos com o link do post ou cole o código embed abaixo.');
        }
    });
    $(document).on('click', '#vitBlkPromoPickImg', function () {
        if (!window.VitrineEstudio) return;
        window.VitrineEstudio.abrir({
            targetType: 'bloco',
            targetId: 0,
            titulo: $('#vitBlkTitulo').val() || 'Banner promocional',
            abaInicial: 'upload',
            onSaved: function (res) {
                if (res && res.arquivo) {
                    $('#vitBlkPromoImg').val(res.arquivo);
                    setBlkImgThumb(document.getElementById('vitBlkPromoImgThumb'), res.url || '');
                    renderBlockPromoPreview(res.url || '');
                }
            }
        });
    });
    $(document).on('click', '#vitBlkPromoClearImg', function () {
        $('#vitBlkPromoImg').val('');
        setBlkImgThumb(document.getElementById('vitBlkPromoImgThumb'), '');
        renderBlockPromoPreview('');
    });
    $(document).on('input', '#vitBlkPromoImg', function () {
        var v = $(this).val().trim();
        if (/^https?:\/\//i.test(v)) {
            setBlkImgThumb(document.getElementById('vitBlkPromoImgThumb'), v);
            renderBlockPromoPreview(v);
        } else if (!v) {
            setBlkImgThumb(document.getElementById('vitBlkPromoImgThumb'), '');
            renderBlockPromoPreview('');
        }
    });
    $(document).on('click', '.blk-pick-img-btn', function () {
        if (!window.VitrineEstudio) return;
        var $item = $(this).closest('.vit-blk-repeat-item');
        window.VitrineEstudio.abrir({
            targetType: 'bloco',
            targetId: 0,
            titulo: $('#vitBlkTitulo').val() || 'Imagem do bloco',
            abaInicial: 'upload',
            onSaved: function (res) {
                if (res && res.arquivo) {
                    $item.find('input[type="text"]').first().val(res.arquivo);
                    setBlkImgThumb($item.find('.vit-blk-img-thumb')[0], res.url || '');
                }
            }
        });
    });
    $(document).on('click', '[data-blk-insert]', function () {
        var ta = document.getElementById('vitBlkHtmlCodigo');
        if (!ta) return;
        var act = $(this).attr('data-blk-insert');
        if (act === 'clear') {
            ta.value = '';
            ta.focus({ preventScroll: true });
            renderBlockHtmlPreview();
            return;
        }
        var snippet = act === 'style'
            ? "\n<style>\n  .meu-bloco { padding: 24px; border-radius: 14px; background: #f8fafc; }\n</style>\n"
            : "\n<script>\n  console.log('Bloco personalizado ativo');\n</script>\n";
        var s = ta.selectionStart || ta.value.length;
        var e = ta.selectionEnd || ta.value.length;
        ta.value = ta.value.slice(0, s) + snippet + ta.value.slice(e);
        ta.focus({ preventScroll: true });
        ta.setSelectionRange(s + snippet.length, s + snippet.length);
        renderBlockHtmlPreview();
    });

    $(document).on('click', '.vit-edit-block-btn', function () {
        var id = $(this).attr('data-id');
        $.getJSON(adminUrl + '/obter_bloco/' + id, function (res) {
            if (!res || !res.ok || !res.bloco) {
                notify((res && res.erro) || 'Não foi possível carregar o bloco.', 'error');
                return;
            }
            openBlockModal(res.bloco, res.bloco.tipo);
        }).fail(function () {
            notify('Erro ao carregar dados do bloco.', 'error');
        });
    });

    $(document).on('click', '#vitBtnSalvarBloco', function () {
        var $btn = $(this);
        if ($btn.prop('disabled')) return;
        var tipo = $('#vitBlkTipo').val() || 'banner_promo';
        var payload = Object.assign({
            id: $('#vitBlkId').val() || 0,
            tipo: tipo,
            titulo: $('#vitBlkTitulo').val().trim(),
            subtitulo: $('#vitBlkSubtitulo').val().trim(),
            ativo: $('#vitBlkAtivo').is(':checked') ? 1 : 0,
            config_json: JSON.stringify(collectBlockConfig(tipo))
        }, getCsrf());
        $btn.prop('disabled', true);
        $.post(adminUrl + '/salvar_bloco', payload, function (res) {
            syncToken();
            if (!res || !res.ok) {
                notify((res && res.erro) || 'Não foi possível salvar o bloco.', 'error');
                return;
            }
            if (Array.isArray(res.blocos)) renderBlocksList(res.blocos);
            if ($blockModal.modal) $blockModal.modal('hide');
            notify(res.mensagem || 'Bloco salvo com sucesso!', 'success');
        }, 'json').fail(function () {
            notify('Erro de comunicação ao salvar o bloco.', 'error');
        }).always(function () {
            $btn.prop('disabled', false);
        });
    });

    $(document).on('click', '.vit-toggle-block-btn', function () {
        var $btn = $(this);
        if ($btn.prop('disabled')) return;
        var id = $btn.attr('data-id');
        var novo = $btn.attr('data-val') === '1' ? 0 : 1;
        $.post(adminUrl + '/toggle_bloco', Object.assign({ id: id, ativo: novo }, getCsrf()), function (res) {
            syncToken();
            if (!res || !res.ok) {
                notify((res && res.erro) || 'Falha ao atualizar bloco.', 'error');
                return;
            }
            if (Array.isArray(res.blocos)) renderBlocksList(res.blocos);
            notify(novo ? 'Bloco exibido na vitrine!' : 'Bloco ocultado da vitrine.', 'success');
        }, 'json');
    });

    $(document).on('click', '.vit-move-block-btn', function () {
        var $btn = $(this);
        if ($btn.prop('disabled')) return;
        var id = $btn.attr('data-id');
        var dir = $btn.attr('data-dir');
        $.post(adminUrl + '/reordenar_blocos', Object.assign({ id: id, direcao: dir }, getCsrf()), function (res) {
            syncToken();
            if (res && res.ok && Array.isArray(res.blocos)) {
                renderBlocksList(res.blocos);
            }
        }, 'json');
    });

    $(document).on('click', '.vit-dup-block-btn', function () {
        var id = $(this).attr('data-id');
        $.post(adminUrl + '/duplicar_bloco', Object.assign({ id: id }, getCsrf()), function (res) {
            syncToken();
            if (!res || !res.ok) {
                notify((res && res.erro) || 'Não foi possível duplicar o bloco.', 'error');
                return;
            }
            if (Array.isArray(res.blocos)) renderBlocksList(res.blocos);
            notify(res.mensagem || 'Bloco duplicado!', 'success');
        }, 'json');
    });

    $(document).on('click', '.vit-del-block-btn', function () {
        if ($(this).prop('disabled') || $(this).hasClass('is-disabled-action')) return;
        var id = $(this).attr('data-id');
        confirmAction('Excluir bloco?', 'Este bloco será removido da página inicial da vitrine.', function () {
            $.post(adminUrl + '/excluir_bloco', Object.assign({ id: id }, getCsrf()), function (res) {
                syncToken();
                if (!res || !res.ok) {
                    notify((res && res.erro) || 'Não foi possível excluir o bloco.', 'error');
                    return;
                }
                if (Array.isArray(res.blocos)) renderBlocksList(res.blocos);
                notify(res.mensagem || 'Bloco excluído.', 'success');
            }, 'json');
        });
    });

    // Interruptor rápido de exibir serviços na aba Serviços
    $(document).on('change', '#vitServExibirSwitch', function () {
        var $sw = $(this);
        var ativo = $sw.is(':checked') ? 1 : 0;
        $sw.prop('disabled', true);
        $.post(adminUrl + '/toggle_exibir_servicos', Object.assign({ exibir_servicos: ativo }, getCsrf()), function (res) {
            syncToken();
            if (!res || !res.ok) {
                $sw.prop('checked', !ativo);
                notify((res && res.erro) || 'Não foi possível atualizar a exibição de serviços.', 'error');
                return;
            }
            var on = Number(res.exibir_servicos) === 1;
            $sw.prop('checked', on);
            $('#vitApExibirServicos').prop('checked', on);
            $('#vitServOpenPageBtn').toggle(on);
            if (Array.isArray(res.blocos)) renderBlocksList(res.blocos);
            notify(res.mensagem || 'Configuração atualizada!', 'success');
        }, 'json').fail(function () {
            $sw.prop('checked', !ativo);
            notify('Erro de comunicação ao atualizar serviços.', 'error');
        }).always(function () {
            $sw.prop('disabled', false);
        });
    });

    // Drag-and-drop nativo na lista de blocos
    var draggedBlkRow = null;
    var blocksListEl = document.getElementById('vitBlocksList');
    if (blocksListEl) {
        blocksListEl.addEventListener('dragstart', function (e) {
            var row = e.target.closest ? e.target.closest('.vit-block-row') : null;
            if (!row || row.getAttribute('draggable') !== 'true') return;
            draggedBlkRow = row;
            row.classList.add('is-dragging');
            if (e.dataTransfer) {
                e.dataTransfer.effectAllowed = 'move';
                try { e.dataTransfer.setData('text/plain', row.getAttribute('data-id') || ''); } catch (err) {}
            }
        });
        blocksListEl.addEventListener('dragover', function (e) {
            if (!draggedBlkRow) return;
            e.preventDefault();
            var target = e.target.closest ? e.target.closest('.vit-block-row') : null;
            blocksListEl.querySelectorAll('.vit-block-row.is-drag-over').forEach(function (r) { r.classList.remove('is-drag-over'); });
            if (target && target !== draggedBlkRow) {
                target.classList.add('is-drag-over');
            }
        });
        blocksListEl.addEventListener('drop', function (e) {
            if (!draggedBlkRow) return;
            e.preventDefault();
            var target = e.target.closest ? e.target.closest('.vit-block-row') : null;
            if (target && target !== draggedBlkRow) {
                var rect = target.getBoundingClientRect();
                var insertAfter = (e.clientY - rect.top) > (rect.height / 2);
                if (insertAfter) {
                    target.parentNode.insertBefore(draggedBlkRow, target.nextSibling);
                } else {
                    target.parentNode.insertBefore(draggedBlkRow, target);
                }
                var ids = Array.prototype.slice.call(blocksListEl.querySelectorAll('.vit-block-row')).map(function (r) {
                    return r.getAttribute('data-id');
                });
                $.post(adminUrl + '/reordenar_blocos', Object.assign({ ids: ids }, getCsrf()), function (res) {
                    syncToken();
                    if (res && res.ok && Array.isArray(res.blocos)) {
                        renderBlocksList(res.blocos);
                        notify('Ordem dos blocos salva!', 'success');
                    }
                }, 'json');
            }
            blocksListEl.querySelectorAll('.is-drag-over, .is-dragging').forEach(function (r) {
                r.classList.remove('is-drag-over', 'is-dragging');
            });
            draggedBlkRow = null;
        });
        blocksListEl.addEventListener('dragend', function () {
            blocksListEl.querySelectorAll('.is-drag-over, .is-dragging').forEach(function (r) {
                r.classList.remove('is-drag-over', 'is-dragging');
            });
            draggedBlkRow = null;
        });
    }
})(window, document, window.jQuery);
