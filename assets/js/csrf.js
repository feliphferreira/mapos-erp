function getCookie(name) {
    if (!name) {
        return undefined;
    }
    var escaped = String(name).replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    var match = document.cookie.match(new RegExp('(?:^|; )' + escaped + '=([^;]*)'));
    if (match) {
        return decodeURIComponent(match[1]);
    }
    return undefined;
}

function setCsrfTokenInAllForms(csrfTokenName, csrfCookieName) {
    if (!csrfTokenName || !csrfCookieName) {
        return;
    }
    var tokenVal = getCookie(csrfCookieName);
    if (!tokenVal) {
        return;
    }
    var forms = document.querySelectorAll('form');
    forms.forEach(function (form) {
        var existing = form.querySelectorAll('input[name="' + csrfTokenName + '"]');
        if (existing.length > 0) {
            existing.forEach(function (inp) {
                inp.value = tokenVal;
            });
            return;
        }
        var csrfInput = document.createElement('input');
        csrfInput.type = 'hidden';
        csrfInput.name = csrfTokenName;
        csrfInput.value = tokenVal;
        form.appendChild(csrfInput);
    });
}

function maposHandleAuthExpired(redirectUrl, message) {
    if (window.__maposAuthRedirecting) {
        return;
    }
    window.__maposAuthRedirecting = true;
    var metaSiteUrl = (typeof $ === 'function') ? ($('meta[name="mapos-site-url"]').attr('content') || '') : '';
    var target = redirectUrl || (metaSiteUrl ? (metaSiteUrl + 'login') : ((window.BaseUrl || '/') + 'index.php/login'));
    var toastMsg = message || 'Sua sessão expirou. Redirecionando para o login...';
    if (window.showMaposToast) {
        window.showMaposToast(toastMsg, 'warning', 2400);
    }
    setTimeout(function () {
        window.location.href = target;
    }, 650);
}

$(document).ready(function () {
    var csrfTokenName = $('meta[name="csrf-token-name"]').attr('content');
    var csrfCookieName = $('meta[name="csrf-cookie-name"]').attr('content');
    var maposLojaId = parseInt($('meta[name="mapos-loja-id"]').attr('content') || '1', 10) || 1;

    setCsrfTokenInAllForms(csrfTokenName, csrfCookieName);

    function isSameOriginAjaxUrl(rawUrl) {
        if (!rawUrl || typeof rawUrl !== 'string') {
            return true;
        }
        if (/^https?:\/\//i.test(rawUrl)) {
            try {
                return new URL(rawUrl, window.location.href).origin === window.location.origin;
            } catch (e) {
                return false;
            }
        }
        return true;
    }

    $.ajaxSetup({
        credentials: 'include',
        beforeSend: function (jqXHR, settings) {
            if (settings && typeof settings.url === 'string' && isSameOriginAjaxUrl(settings.url)) {
                if (maposLojaId > 1) {
                    settings.url = settings.url.replace(/\/index\.php\/(?!\d+(?:\/|$)|multilojas(?:\/|$))/i, '/index.php/' + maposLojaId + '/');
                }
                if (maposLojaId > 0 && jqXHR && typeof jqXHR.setRequestHeader === 'function') {
                    try {
                        jqXHR.setRequestHeader('X-Mapos-Loja-Id', String(maposLojaId));
                    } catch (eHdr) {}
                }
            }
            var method = String((settings && (settings.type || settings.method)) || 'GET').toUpperCase();
            if (!csrfTokenName || !csrfCookieName || method === 'GET' || method === 'HEAD' || method === 'OPTIONS') {
                return true;
            }
            var tokenVal = getCookie(csrfCookieName);
            if (!tokenVal) {
                return true;
            }
            if (typeof FormData !== 'undefined' && settings.data instanceof FormData) {
                if (typeof settings.data.set === 'function') {
                    settings.data.set(csrfTokenName, tokenVal);
                } else {
                    settings.data.append(csrfTokenName, tokenVal);
                }
            } else if (settings.data && typeof settings.data === 'object') {
                settings.data[csrfTokenName] = tokenVal;
            } else if (typeof settings.data === 'string' && settings.data.length > 0) {
                settings.data += '&' + $.param({ [csrfTokenName]: tokenVal });
            } else {
                settings.data = $.param({ [csrfTokenName]: tokenVal });
            }

            return true;
        },
        complete: function () {
            setCsrfTokenInAllForms(csrfTokenName, csrfCookieName);
        }
    });

    $(document).ajaxError(function (_event, jqXHR, settings, thrownError) {
        if (!jqXHR || jqXHR.statusText === 'abort' || thrownError === 'abort') {
            return;
        }
        var dataType = String((settings && settings.dataType) || '').toLowerCase();
        if (jqXHR.status === 401 && jqXHR.responseJSON && jqXHR.responseJSON.auth_expired) {
            maposHandleAuthExpired(jqXHR.responseJSON.redirect, jqXHR.responseJSON.message);
            return;
        }
        if (jqXHR.status === 401 && typeof jqXHR.responseText === 'string' && jqXHR.responseText.indexOf('"auth_expired":true') !== -1) {
            try {
                var parsed401 = JSON.parse(jqXHR.responseText);
                if (parsed401 && parsed401.auth_expired) {
                    maposHandleAuthExpired(parsed401.redirect, parsed401.message);
                    return;
                }
            } catch (e) {}
        }
        if (jqXHR.status === 403 && typeof window.showMaposAcessoRestrito === 'function' && typeof window.maposIsMensagemPermissao === 'function') {
            var json403 = jqXHR.responseJSON;
            if (!json403 && typeof jqXHR.responseText === 'string' && jqXHR.responseText.trim().charAt(0) === '{') {
                try {
                    json403 = JSON.parse(jqXHR.responseText);
                } catch (e403) {}
            }
            var msg403 = json403 && (json403.message || json403.messages || json403.erro || json403.error);
            if (typeof msg403 === 'string' && window.maposIsMensagemPermissao(msg403)) {
                window.showMaposAcessoRestrito(msg403);
                return;
            }
        }
        if (dataType === 'json' && thrownError === 'parsererror' && typeof jqXHR.responseText === 'string') {
            var txt = jqXHR.responseText.trim().toLowerCase();
            if (txt.indexOf('<!doctype') === 0 || txt.indexOf('<html') !== -1) {
                if (txt.indexOf('login') !== -1 || txt.indexOf('acessar') !== -1 || txt.indexOf('senha') !== -1) {
                    maposHandleAuthExpired();
                }
            }
        }
    });

    var keepaliveUrl = $('meta[name="mapos-keepalive-url"]').attr('content') || '';
    if (keepaliveUrl) {
        var loginDateMeta = $('meta[name="mapos-login-date"]').attr('content') || '';
        var lastPingAt = Date.now();

        function getLocalYmd() {
            var d = new Date();
            var m = d.getMonth() + 1;
            var day = d.getDate();
            return d.getFullYear() + '-' + (m < 10 ? '0' + m : m) + '-' + (day < 10 ? '0' + day : day);
        }

        function pingSessao() {
            if (window.__maposAuthRedirecting) {
                return;
            }
            $.ajax({
                type: 'GET',
                url: keepaliveUrl,
                dataType: 'json',
                cache: false,
                timeout: 10000
            }).done(function (res) {
                lastPingAt = Date.now();
                if (res && res.data) {
                    loginDateMeta = String(res.data);
                }
                setCsrfTokenInAllForms(csrfTokenName, csrfCookieName);
            });
        }

        setInterval(function () {
            if (!window.__maposAuthRedirecting) {
                pingSessao();
            }
        }, 10 * 60 * 1000);

        document.addEventListener('visibilitychange', function () {
            if (document.hidden || window.__maposAuthRedirecting) {
                return;
            }
            var virouDia = loginDateMeta && getLocalYmd() !== loginDateMeta;
            if (virouDia || (Date.now() - lastPingAt >= 5 * 60 * 1000)) {
                pingSessao();
            }
        });
    }
});
