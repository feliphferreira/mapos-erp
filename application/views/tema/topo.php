<!DOCTYPE html>
<?php
$isDarkGlobalTheme = in_array((string) ($configuration['app_theme'] ?? ''), ['puredark', 'darkviolet', 'darkorange'], true);
$isDarkHeaderBar = ! in_array((string) ($configuration['app_theme'] ?? 'default'), ['white', 'whitegreen', 'whiteblack'], true);
$isPdvPage = ! empty($menuPdv) || strtolower((string) $this->uri->segment(1)) === 'pdv';
$appTitle = ! empty($configuration['app_name']) ? (string) $configuration['app_name'] : 'Map-OS';
?>
<html lang="pt-br" class="<?= $isDarkGlobalTheme ? 'mapos-theme-dark' : 'mapos-theme-light' ?><?= $isPdvPage ? ' is-pdv-page' : '' ?>">

<head>
  <title><?= htmlspecialchars($isPdvPage ? ('Frente de Caixa — ' . $appTitle) : $appTitle, ENT_QUOTES, 'UTF-8') ?></title>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover<?= $isPdvPage ? ', interactive-widget=resizes-content' : '' ?>" />
  <meta name="csrf-token-name" content="<?= config_item("csrf_token_name") ?>">
  <meta name="csrf-cookie-name" content="<?= config_item("csrf_cookie_name") ?>">
  <meta name="mapos-keepalive-url" content="<?= site_url('mapos/manterSessao'); ?>">
  <meta name="mapos-loja-id" content="<?= function_exists('multilojas_loja_atual_id') ? (int) multilojas_loja_atual_id() : 1; ?>">
  <meta name="mapos-site-url" content="<?= htmlspecialchars(rtrim(site_url(), '/') . '/', ENT_QUOTES, 'UTF-8'); ?>">
  <meta name="mapos-login-date" content="<?= htmlspecialchars((string) ($this->session->userdata('login_data') ?: date('Y-m-d')), ENT_QUOTES, 'UTF-8'); ?>">
  <meta name="mapos-zxing-url" content="<?= base_url('assets/js/zxing-browser.min.js?v=' . (@filemtime(FCPATH . 'assets/js/zxing-browser.min.js') ?: '1')); ?>">
  <?php if ($isPdvPage) : ?>
    <?php
    $pdvIconVer = @filemtime(FCPATH . 'assets/img/pdv-icon-192.png') ?: '1';
    $pdvManifestVer = @filemtime(FCPATH . 'pdv-manifest.json') ?: '1';
    ?>
    <link rel="shortcut icon" type="image/png" sizes="32x32" href="<?= base_url('assets/img/pdv-favicon-32.png?v=' . $pdvIconVer) ?>" />
    <link rel="icon" type="image/png" sizes="192x192" href="<?= base_url('assets/img/pdv-icon-192.png?v=' . $pdvIconVer) ?>" />
    <link rel="apple-touch-icon" sizes="180x180" href="<?= base_url('assets/img/pdv-icon-180.png?v=' . $pdvIconVer) ?>" />
    <link rel="manifest" href="<?= base_url('pdv-manifest.json?v=' . $pdvManifestVer) ?>" crossorigin="use-credentials" />
    <meta name="theme-color" content="#2563eb" />
    <meta name="mobile-web-app-capable" content="yes" />
    <meta name="apple-mobile-web-app-capable" content="yes" />
    <meta name="apple-mobile-web-app-status-bar-style" content="default" />
    <meta name="apple-mobile-web-app-title" content="Frente de Caixa" />
  <?php else : ?>
    <link rel="shortcut icon" type="image/png" href="<?= base_url(); ?>assets/img/favicon.png" />
  <?php endif; ?>
  <link rel="stylesheet" href="<?= base_url(); ?>assets/css/bootstrap.min.css" />
  <link rel="stylesheet" href="<?= base_url(); ?>assets/css/bootstrap-responsive.min.css" />
  <link rel="stylesheet" href="<?= base_url(); ?>assets/css/matrix-style.css?v=<?= @filemtime(FCPATH . 'assets/css/matrix-style.css') ?: '1'; ?>" />
  <link rel="stylesheet" href="<?= base_url(); ?>assets/css/matrix-media.css" />
  <link href="<?= base_url(); ?>assets/font-awesome/css/font-awesome.css" rel="stylesheet" />
  <?php if ($configuration['app_theme'] == 'white') { ?>
    <link rel="stylesheet" href="<?= base_url(); ?>assets/css/tema-white.css" />
  <?php } ?>
  <?php if ($configuration['app_theme'] == 'puredark') { ?>
    <link rel="stylesheet" href="<?= base_url(); ?>assets/css/tema-pure-dark.css?v=<?= @filemtime(FCPATH . 'assets/css/tema-pure-dark.css') ?: '1'; ?>" />
  <?php } ?>
  <?php if ($configuration['app_theme'] == 'darkviolet') { ?>
    <link rel="stylesheet" href="<?= base_url(); ?>assets/css/tema-dark-violet.css?v=<?= @filemtime(FCPATH . 'assets/css/tema-dark-violet.css') ?: '1'; ?>" />
  <?php } ?>
  <?php if ($configuration['app_theme'] == 'darkorange') { ?>
    <link rel="stylesheet" href="<?= base_url(); ?>assets/css/tema-dark-orange.css?v=<?= @filemtime(FCPATH . 'assets/css/tema-dark-orange.css') ?: '1'; ?>" />
  <?php } ?>
  <?php if ($configuration['app_theme'] == 'whitegreen') { ?>
    <link rel="stylesheet" href="<?= base_url(); ?>assets/css/tema-white-green.css" />
  <?php } ?>
  <?php if ($configuration['app_theme'] == 'whiteblack') { ?>
    <link rel="stylesheet" href="<?= base_url(); ?>assets/css/tema-white-black.css" />
  <?php } ?>
  <link rel="stylesheet" href="<?= base_url(); ?>assets/css/mapos-dots-menu.css?v=<?= @filemtime(FCPATH . 'assets/css/mapos-dots-menu.css') ?: '1'; ?>" />
  <link rel="stylesheet" href="<?= base_url(); ?>assets/css/mapos-pill-tabs.css?v=<?= @filemtime(FCPATH . 'assets/css/mapos-pill-tabs.css') ?: '1'; ?>" />
  <link rel="stylesheet" href="<?= base_url(); ?>assets/css/mapos-ui-standard.css?v=<?= @filemtime(FCPATH . 'assets/css/mapos-ui-standard.css') ?: '1'; ?>" />
  <link rel="stylesheet" href="<?= base_url(); ?>assets/css/mapos-scroll-hint.css?v=<?= @filemtime(FCPATH . 'assets/css/mapos-scroll-hint.css') ?: '1'; ?>" />
  <?php if (! $isPdvPage) : ?>
    <link rel="stylesheet" href="<?= base_url(); ?>assets/css/mapos-notif-hub.css?v=<?= @filemtime(FCPATH . 'assets/css/mapos-notif-hub.css') ?: '1'; ?>" />
  <?php endif; ?>
  <link href='https://fonts.googleapis.com/css?family=Open+Sans:400,700,800' rel='stylesheet' type='text/css'>
  <link href='https://fonts.googleapis.com/css2?family=Roboto+Condensed:wght@300;400;500;700&display=swap' rel='stylesheet' type='text/css'>
  <link href='https://unpkg.com/boxicons@2.1.1/css/boxicons.min.css' rel='stylesheet'>
  <script type="text/javascript" src="<?= base_url(); ?>assets/js/jquery-1.12.4.min.js"></script>
  <script type="text/javascript" src="<?= base_url(); ?>assets/js/shortcut.js"></script>
  <script type="text/javascript" src="<?= base_url(); ?>assets/js/funcoesGlobal.js?v=<?= @filemtime(FCPATH . 'assets/js/funcoesGlobal.js') ?: '1'; ?>"></script>
  <script type="text/javascript" src="<?= base_url(); ?>assets/js/mapos-charts.js?v=<?= @filemtime(FCPATH . 'assets/js/mapos-charts.js') ?: '1'; ?>"></script>
  <script type="text/javascript" src="<?= base_url(); ?>assets/js/sweetalert.min.js"></script>
  <script type="text/javascript" src="<?= base_url(); ?>assets/js/csrf.js?v=<?= @filemtime(FCPATH . 'assets/js/csrf.js') ?: '1'; ?>"></script>
  <script type="text/javascript" src="<?= base_url(); ?>assets/js/money-input.js?v=<?= @filemtime(FCPATH . 'assets/js/money-input.js') ?: '1'; ?>"></script>
  <script type="text/javascript" src="<?= base_url(); ?>assets/js/barcode-scanner.js?v=<?= @filemtime(FCPATH . 'assets/js/barcode-scanner.js') ?: '1'; ?>"></script>
  <script type="text/javascript" src="<?= base_url(); ?>assets/js/mapos-scroll-hint.js?v=<?= @filemtime(FCPATH . 'assets/js/mapos-scroll-hint.js') ?: '1'; ?>"></script>
  <style>
    #mapos-toast-container {
      position: fixed;
      top: 14px;
      left: 50%;
      transform: translateX(-50%);
      z-index: 9999999;
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 8px;
      pointer-events: none;
      width: auto;
      max-width: calc(100vw - 24px);
    }
    .mapos-toast {
      pointer-events: auto;
      display: inline-flex;
      align-items: center;
      gap: 10px;
      background: rgba(15, 23, 42, 0.96);
      color: #f8fafc;
      padding: 10px 16px;
      border-radius: 10px;
      box-shadow: 0 10px 28px rgba(0, 0, 0, 0.35);
      border: 1px solid rgba(72, 192, 192, 0.45);
      border-left: 4px solid #48C0C0;
      font-size: 13.5px;
      font-weight: 500;
      line-height: 1.35;
      max-width: 460px;
      opacity: 0;
      transform: translateY(-14px) scale(0.97);
      transition: opacity 0.22s ease, transform 0.22s ease;
      backdrop-filter: blur(8px);
      word-break: break-word;
    }
    .mapos-toast.show {
      opacity: 1;
      transform: translateY(0) scale(1);
    }
    .mapos-toast .mapos-toast-icon {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 22px;
      height: 22px;
      border-radius: 50%;
      background: rgba(72, 192, 192, 0.18);
      color: #48C0C0;
      font-size: 15px;
      flex-shrink: 0;
    }
    .mapos-toast.mapos-toast-error {
      border-color: rgba(239, 68, 68, 0.45);
      border-left-color: #ef4444;
    }
    .mapos-toast.mapos-toast-error .mapos-toast-icon {
      background: rgba(239, 68, 68, 0.18);
      color: #ef4444;
    }
    @media (max-width: 768px) {
      #mapos-toast-container {
        top: 10px;
        width: calc(100vw - 20px);
      }
      .mapos-toast {
        width: 100%;
        max-width: 100%;
        box-sizing: border-box;
        padding: 9px 13px;
        font-size: 12.5px;
      }
    }

    /* Modal global elegante de Acesso Restrito */
    html.mapos-ar-open,
    body.mapos-ar-open {
      overflow: hidden !important;
      overscroll-behavior: none;
    }
    #mapos-acesso-restrito {
      position: fixed;
      inset: 0;
      z-index: 1000250;
      display: none;
      align-items: center;
      justify-content: center;
      padding: 16px;
      background: rgba(15, 23, 42, 0.56);
      backdrop-filter: blur(3px);
      -webkit-backdrop-filter: blur(3px);
      box-sizing: border-box;
    }
    #mapos-acesso-restrito.is-open {
      display: flex;
      animation: maposArFade 0.16s ease-out;
    }
    @keyframes maposArFade {
      from { opacity: 0; }
      to { opacity: 1; }
    }
    .mapos-ar-card {
      width: min(410px, calc(100vw - 24px));
      background: #ffffff;
      color: #1e293b;
      border: 1px solid #e2e8f0;
      border-radius: 16px;
      padding: 26px 24px 22px;
      box-shadow: 0 24px 60px rgba(15, 23, 42, 0.28);
      text-align: center;
      box-sizing: border-box;
      animation: maposArPop 0.18s ease-out;
    }
    @keyframes maposArPop {
      from { opacity: 0; transform: translateY(8px) scale(0.97); }
      to { opacity: 1; transform: translateY(0) scale(1); }
    }
    .mapos-ar-icon {
      width: 58px;
      height: 58px;
      margin: 0 auto 14px;
      border-radius: 50%;
      background: rgba(217, 119, 6, 0.14);
      color: #b45309;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 28px;
    }
    .mapos-ar-title {
      margin: 0 0 8px;
      font-size: 18px;
      font-weight: 800;
      color: #0f172a;
      line-height: 1.25;
    }
    .mapos-ar-msg {
      margin: 0 0 10px;
      font-size: 14px;
      font-weight: 600;
      color: #334155;
      line-height: 1.48;
      word-break: break-word;
    }
    .mapos-ar-hint {
      margin: 0 0 20px;
      font-size: 12.5px;
      color: #64748b;
      line-height: 1.45;
    }
    .mapos-ar-btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      min-width: 148px;
      height: 38px;
      padding: 0 22px;
      border: 0;
      border-radius: 9px;
      background: #2D335B;
      color: #ffffff;
      font-size: 13.5px;
      font-weight: 700;
      cursor: pointer;
      transition: background-color 0.15s, transform 0.12s;
    }
    .mapos-ar-btn:hover {
      background: #23284a;
    }
    .mapos-ar-btn:focus-visible {
      outline: 3px solid rgba(56, 189, 248, 0.45);
      outline-offset: 2px;
    }
    html.mapos-theme-dark .mapos-ar-card,
    body.dark .mapos-ar-card,
    body.puredark .mapos-ar-card,
    body.darkviolet .mapos-ar-card,
    body.darkorange .mapos-ar-card {
      background: #1e2433;
      border-color: #2f384c;
      color: #e2e8f0;
      box-shadow: 0 26px 64px rgba(0, 0, 0, 0.55);
    }
    html.mapos-theme-dark .mapos-ar-icon,
    body.dark .mapos-ar-icon,
    body.puredark .mapos-ar-icon,
    body.darkviolet .mapos-ar-icon,
    body.darkorange .mapos-ar-icon {
      background: rgba(251, 191, 36, 0.16);
      color: #fbbf24;
    }
    html.mapos-theme-dark .mapos-ar-title,
    body.dark .mapos-ar-title,
    body.puredark .mapos-ar-title,
    body.darkviolet .mapos-ar-title,
    body.darkorange .mapos-ar-title {
      color: #f8fafc;
    }
    html.mapos-theme-dark .mapos-ar-msg,
    body.dark .mapos-ar-msg,
    body.puredark .mapos-ar-msg,
    body.darkviolet .mapos-ar-msg,
    body.darkorange .mapos-ar-msg {
      color: #e2e8f0;
    }
    html.mapos-theme-dark .mapos-ar-hint,
    body.dark .mapos-ar-hint,
    body.puredark .mapos-ar-hint,
    body.darkviolet .mapos-ar-hint,
    body.darkorange .mapos-ar-hint {
      color: #94a3b8;
    }
    html.mapos-theme-dark .mapos-ar-btn,
    body.dark .mapos-ar-btn,
    body.puredark .mapos-ar-btn,
    body.darkviolet .mapos-ar-btn,
    body.darkorange .mapos-ar-btn {
      background: #0284c7;
    }
    html.mapos-theme-dark .mapos-ar-btn:hover,
    body.dark .mapos-ar-btn:hover,
    body.puredark .mapos-ar-btn:hover,
    body.darkviolet .mapos-ar-btn:hover,
    body.darkorange .mapos-ar-btn:hover {
      background: #0369a1;
    }
  </style>
  <script type="text/javascript">
    window.maposIsMensagemPermissao = function(message) {
      var s = String(message || '').toLowerCase();
      if (!s) return false;
      return s.indexOf('permiss') !== -1
        || s.indexOf('acesso restrito') !== -1
        || s.indexOf('excede o limite') !== -1
        || s.indexOf('somente administradores') !== -1
        || s.indexOf('não autorizado') !== -1
        || s.indexOf('nao autorizado') !== -1;
    };

    window.showMaposAcessoRestrito = function(message) {
      var msg = String(message || 'Você não possui permissão para realizar esta ação.');
      var now = Date.now();
      if (window.__maposArLastAt && (now - window.__maposArLastAt) < 600 && window.__maposArLastMsg === msg) {
        return;
      }
      window.__maposArLastAt = now;
      window.__maposArLastMsg = msg;

      var render = function() {
        var el = document.getElementById('mapos-acesso-restrito');
        if (!el) {
          el = document.createElement('div');
          el.id = 'mapos-acesso-restrito';
          el.setAttribute('role', 'dialog');
          el.setAttribute('aria-modal', 'true');
          el.setAttribute('aria-labelledby', 'maposArTitle');
          el.innerHTML = ''
            + '<div class="mapos-ar-card">'
            + '  <div class="mapos-ar-icon"><i class="bx bx-lock-alt"></i></div>'
            + '  <h4 class="mapos-ar-title" id="maposArTitle">Acesso restrito</h4>'
            + '  <p class="mapos-ar-msg" id="maposArMsg"></p>'
            + '  <p class="mapos-ar-hint">Caso precise deste recurso, solicite a liberação ao administrador.</p>'
            + '  <button type="button" class="mapos-ar-btn" id="maposArClose">Entendi</button>'
            + '</div>';
          document.body.appendChild(el);

          var closeFn = function() {
            el.classList.remove('is-open');
            document.documentElement.classList.remove('mapos-ar-open');
            document.body.classList.remove('mapos-ar-open');
          };
          el.addEventListener('click', function(ev) {
            if (ev.target === el) closeFn();
          });
          document.getElementById('maposArClose').addEventListener('click', closeFn);
          document.addEventListener('keydown', function(ev) {
            if (ev.key === 'Escape' && el.classList.contains('is-open')) {
              ev.preventDefault();
              ev.stopPropagation();
              closeFn();
            }
          }, true);
        }
        var msgEl = document.getElementById('maposArMsg');
        if (msgEl) msgEl.textContent = msg;
        el.classList.add('is-open');
        document.documentElement.classList.add('mapos-ar-open');
        document.body.classList.add('mapos-ar-open');
        var btn = document.getElementById('maposArClose');
        if (btn) setTimeout(function() { btn.focus(); }, 30);
      };

      if (document.body) {
        render();
      } else {
        document.addEventListener('DOMContentLoaded', render, { once: true });
      }
    };

    window.showMaposToast = function(message, type, duration) {
      if (!message) return;
      type = type || 'success';
      duration = duration || 2000;
      var render = function() {
        var container = document.getElementById('mapos-toast-container');
        if (!container) {
          container = document.createElement('div');
          container.id = 'mapos-toast-container';
          document.body.appendChild(container);
        }
        var toast = document.createElement('div');
        toast.className = 'mapos-toast' + (type === 'error' ? ' mapos-toast-error' : '');
        var iconClass = type === 'error' ? 'bx bx-error-circle' : 'bx bx-check';
        toast.innerHTML = '<span class="mapos-toast-icon"><i class="' + iconClass + '"></i></span>' +
          '<span class="mapos-toast-text"></span>';
        toast.querySelector('.mapos-toast-text').textContent = message;
        container.appendChild(toast);
        requestAnimationFrame(function() {
          requestAnimationFrame(function() {
            toast.classList.add('show');
          });
        });
        setTimeout(function() {
          toast.classList.remove('show');
          setTimeout(function() {
            if (toast.parentNode) toast.parentNode.removeChild(toast);
          }, 240);
        }, duration);
      };
      if (document.body) {
        render();
      } else {
        document.addEventListener('DOMContentLoaded', render);
      }
    };

    // Intercepta popups de sucesso do SweetAlert v1 para exibir o toast discreto de 2s sem exigir clique em OK
    (function() {
      var origSwal = window.swal;
      if (typeof origSwal === 'function') {
        var wrappedSwal = function(a, b, c) {
          if (typeof a === 'string' && c === 'success') {
            window.showMaposToast(b || a, 'success', 2000);
            return;
          }
          if (a && typeof a === 'object' && (a.type === 'success' || a.icon === 'success') && !a.showCancelButton) {
            window.showMaposToast(a.text || a.title || 'Ação realizada com sucesso!', 'success', 2000);
            return;
          }
          return origSwal.apply(this, arguments);
        };
        for (var k in origSwal) {
          if (Object.prototype.hasOwnProperty.call(origSwal, k)) {
            wrappedSwal[k] = origSwal[k];
          }
        }
        window.swal = wrappedSwal;
      }
    })();

    // Intercepta popups de sucesso do SweetAlert2 (Swal.fire) caso seja carregado na página
    document.addEventListener('DOMContentLoaded', function() {
      if (window.Swal && typeof window.Swal.fire === 'function' && !window.Swal.__maposWrapped) {
        var origFire = window.Swal.fire.bind(window.Swal);
        window.Swal.fire = function(a, b, c) {
          if (typeof a === 'string' && c === 'success') {
            if (window.Swal.close) window.Swal.close();
            window.showMaposToast(b || a, 'success', 2000);
            return Promise.resolve({ value: true, isConfirmed: true });
          }
          if (a && typeof a === 'object' && (a.type === 'success' || a.icon === 'success') && !a.showCancelButton) {
            if (window.Swal.close) window.Swal.close();
            window.showMaposToast(a.text || a.title || 'Ação realizada com sucesso!', 'success', 2000);
            return Promise.resolve({ value: true, isConfirmed: true });
          }
          return origFire.apply(this, arguments);
        };
        window.Swal.__maposWrapped = true;
      }
    });
  </script>
  <script type="text/javascript">
    <?php $isPdvPage = (strtolower((string) $this->uri->segment(1)) === 'pdv'); ?>
    <?php if (! $isPdvPage) : ?>
    shortcut.add("escape", function() {
      if (window.jQuery) {
        var $openNav = jQuery('#user-nav .dropdown.open');
        if ($openNav.length > 0) {
          $openNav.removeClass('open');
          return;
        }
        if (window.MaposNotifHub && window.MaposNotifHub.handleEscape && window.MaposNotifHub.handleEscape()) {
          return;
        }
        if (jQuery('.modal.in, .swal2-container:visible, .fat-cli-dropdown.open, .mapos-dots-menu.open, .prod-dots-menu.open, .vendas-dots-menu.open, .pos-dots-menu.open').length > 0) {
          return;
        }
      }
      location.href = '<?= base_url(); ?>';
    });
    shortcut.add("F1", function() {
      location.href = '<?= site_url('clientes'); ?>';
    });
    shortcut.add("F2", function() {
      location.href = '<?= site_url('produtos'); ?>';
    });
    shortcut.add("F3", function() {
      location.href = '<?= site_url('servicos'); ?>';
    });
    shortcut.add("F4", function() {
      location.href = '<?= site_url('os'); ?>';
    });
    //shortcut.add("F5", function() {});
    shortcut.add("F6", function() {
      location.href = '<?= site_url('vendas/adicionar'); ?>';
    });
    shortcut.add("F7", function() {
      location.href = '<?= site_url('financeiro/lancamentos'); ?>';
    });
    shortcut.add("F8", function() {});
    shortcut.add("F9", function() {});
    shortcut.add("F10", function() {});
    //shortcut.add("F11", function() {});
    shortcut.add("F12", function() {});
    <?php endif; ?>
    window.BaseUrl = "<?= base_url() ?>";

    // Disfarça parâmetros e tokens internos na barra de endereço, mantendo o endereço até o ID do registro (ex: /vendas/editar/411)
    (function() {
      if (!window.history || !window.history.replaceState) return;
      try {
        var fullHref = window.location.href;
        var hasFocusParam = /[?&](focus_id|focus_os|fallback_focus_id)=/i.test(window.location.search || '');
        if (hasFocusParam && 'scrollRestoration' in window.history) {
          window.history.scrollRestoration = 'manual';
        }
        var reloadHref = fullHref;
        try {
          var parsedUrl = new URL(fullHref);
          parsedUrl.searchParams.delete('focus_id');
          parsedUrl.searchParams.delete('focus_os');
          parsedUrl.searchParams.delete('fallback_focus_id');
          reloadHref = parsedUrl.toString();
        } catch (errUrl) {}
        window.__fullRealUrl = reloadHref;
        window.__initialHash = window.location.hash || '';
        window.__initialSearch = window.location.search || '';
        var baseUrl = "<?= rtrim(base_url(), '/') ?>";
        var seg1 = "<?= strtolower((string) $this->uri->segment(1)) ?>";
        var seg2 = "<?= strtolower((string) $this->uri->segment(2)) ?>";
        var seg3 = "<?= (string) $this->uri->segment(3) ?>";
        var indexPage = "<?= trim((string) config_item('index_page'), '/') ?>";
        var prefix = baseUrl + (indexPage ? '/' + indexPage : '');
        var cleanUrl = baseUrl + '/';

        if (seg1 && seg1 !== 'mapos') {
          cleanUrl = prefix + '/' + seg1;
          if (seg2 && seg2 !== 'index' && seg2 !== 'gerenciar') {
            cleanUrl += '/' + seg2;
            if (seg3) {
              cleanUrl += '/' + seg3;
            }
          } else if (seg2 === 'gerenciar' && seg3) {
            cleanUrl += '/gerenciar/' + seg3;
          }
        } else if (seg1 === 'mapos' && seg2 && seg2 !== 'index' && seg2 !== 'pesquisar') {
          cleanUrl = prefix + '/mapos/' + seg2;
          if (seg3) {
            cleanUrl += '/' + seg3;
          }
        }

        var cleanPath = cleanUrl.replace(/^https?:\/\/[^\/]+/i, '');
        var currentPathAndQuery = window.location.pathname + window.location.search + window.location.hash;

        if ((cleanPath && currentPathAndQuery !== cleanPath) || hasFocusParam) {
          var targetCleanPath = (cleanPath && currentPathAndQuery !== cleanPath)
            ? cleanPath
            : reloadHref.replace(/^https?:\/\/[^\/]+/i, '');
          window.history.replaceState({ fullUrl: reloadHref }, document.title, targetCleanPath);

          // Restaura a URL real imediatamente antes de atualizar a página (F5 / Ctrl+R / botão Recarregar)
          // para que o navegador recarregue a tela sem repetir parâmetros descartáveis de foco
          var restoreRealUrl = function() {
            try {
              window.history.replaceState({ fullUrl: reloadHref }, document.title, reloadHref);
            } catch (err) {}
          };

          window.addEventListener('beforeunload', restoreRealUrl);
          window.addEventListener('keydown', function(e) {
            var key = e.key || e.keyCode;
            var isF5 = (key === 'F5' || key === 116);
            var isCtrlR = ((e.ctrlKey || e.metaKey) && (key === 'r' || key === 'R' || key === 82));
            if (isF5 || isCtrlR) {
              restoreRealUrl();
            }
          }, true);
        }
      } catch (e) {}
    })();
    (function() {
      if (window.__maposVhSyncBound) return;
      window.__maposVhSyncBound = true;
      function syncMaposVh() {
        var h = Math.round((window.visualViewport ? window.visualViewport.height : window.innerHeight) || 0);
        if (h >= 240) {
          document.documentElement.style.setProperty('--mapos-vh', h + 'px');
        }
      }
      window.MaposSyncVh = syncMaposVh;
      syncMaposVh();
      window.addEventListener('resize', syncMaposVh, { passive: true });
      window.addEventListener('orientationchange', function() { setTimeout(syncMaposVh, 120); }, { passive: true });
      window.addEventListener('pageshow', syncMaposVh, { passive: true });
      if (window.visualViewport) {
        window.visualViewport.addEventListener('resize', syncMaposVh, { passive: true });
        window.visualViewport.addEventListener('scroll', syncMaposVh, { passive: true });
      }
    })();
  </script>
</head>

<body>
  <!--top-Header-menu-->
  <div class="navebarn">
    <div id="user-nav" class="navbar navbar-inverse">
      <ul class="nav">
        <li class="dropdown">
          <a href="#" class="tip-bottom dropdown-toggle" data-toggle="dropdown" title="Perfis"><i class='bx bx-user-circle iconN'></i><span class="text"></span></a>
          <ul class="dropdown-menu">
            <li class=""><a title="Área do Cliente" href="<?= site_url(); ?>/mine" target="_blank"> <span class="text">Área do Cliente</span></a></li>
            <li class=""><a title="Meu Perfil" href="<?= site_url('mapos/minhaConta'); ?>"><span class="text">Meu Perfil</span></a></li>
            <li class="divider"></li>
            <li class=""><a title="Sair do Sistema" href="<?= site_url('login/sair'); ?>"><i class='bx bx-log-out-circle'></i> <span class="text">Sair do Sistema</span></a></li>
          </ul>
        </li>
        <?php
        $permAtualNav = $this->session->userdata('permissao');
        $rCliNav = $this->permission->checkPermission($permAtualNav, 'rCliente');
        $rProdNav = $this->permission->checkPermission($permAtualNav, 'rProduto');
        $rServNav = $this->permission->checkPermission($permAtualNav, 'rServico');
        $rOsNav = $this->permission->checkPermission($permAtualNav, 'rOs');
        $rVendaNav = $this->permission->checkPermission($permAtualNav, 'rVenda');
        $rFinNav = $this->permission->checkPermission($permAtualNav, 'rFinanceiro');
        $rDesempNav = $this->permission->checkPermission($permAtualNav, 'rDesempenho');
        $rLucroNav = $rDesempNav;
        $rSkuNav = $rVendaNav && $rOsNav;
        $temAlgumRelNav = $rCliNav || $rProdNav || $rServNav || $rOsNav || $rVendaNav || $rFinNav || $rDesempNav;
        $cSisNav = $this->permission->checkPermission($permAtualNav, 'cSistema');
        $cUsrNav = $this->permission->checkPermission($permAtualNav, 'cUsuario');
        $vVendNav = $this->permission->checkPermission($permAtualNav, 'vVendedores')
            || $this->permission->checkPermission($permAtualNav, 'rDesempenho')
            || $cUsrNav
            || $cSisNav;
        $cEmitNav = $this->permission->checkPermission($permAtualNav, 'cEmitente');
        $cPermNav = $this->permission->checkPermission($permAtualNav, 'cPermissao');
        $cAudNav = $this->permission->checkPermission($permAtualNav, 'cAuditoria');
        $cEmailNav = $this->permission->checkPermission($permAtualNav, 'cEmail');
        $cBkpNav = $this->permission->checkPermission($permAtualNav, 'cBackup');
        $temAlgumaCfgNav = $cSisNav || $cUsrNav || $vVendNav || $cEmitNav || $cPermNav || $cAudNav || $cEmailNav || $cBkpNav;
        ?>
        <?php if ($temAlgumRelNav) : ?>
        <li class="dropdown">
          <a href="#" class="tip-bottom dropdown-toggle" data-toggle="dropdown" title="Relatórios"><i class='bx bx-pie-chart-alt-2 iconN'></i><span class="text"></span></a>
          <ul class="dropdown-menu mapos-rel-dropdown">
            <li><a href="<?= site_url('relatorios') ?>"><strong>Central de Relatórios</strong></a></li>
            <?php if ($rDesempNav) : ?>
              <li><a href="<?= site_url('relatorios/desempenho') ?>">Desempenho &amp; Mais Vendidos</a></li>
            <?php endif; ?>
            <li class="divider"></li>
            <?php if ($rCliNav) : ?><li><a href="<?= site_url('relatorios/clientes') ?>">Clientes</a></li><?php endif; ?>
            <?php if ($rProdNav) : ?><li><a href="<?= site_url('relatorios/produtos') ?>">Produtos</a></li><?php endif; ?>
            <?php if ($rOsNav || $rServNav) : ?><li><a href="<?= $rOsNav ? site_url('relatorios/os') : site_url('relatorios/servicos') ?>">Ordens de Serviço</a></li><?php endif; ?>
            <?php if ($rVendaNav) : ?><li><a href="<?= site_url('relatorios/vendas') ?>">Vendas</a></li><?php endif; ?>
            <?php if ($rFinNav) : ?><li><a href="<?= site_url('relatorios/financeiro') ?>">Financeiro</a></li><?php endif; ?>
            <?php if ($rLucroNav) : ?><li><a href="<?= site_url('relatorios/lucroComissoes') ?>">Lucro &amp; Comissões</a></li><?php endif; ?>
            <?php if ($rFinNav) : ?><li><a href="<?= site_url('relatorios/receitasBrutasMei') ?>">Receitas Brutas - MEI</a></li><?php endif; ?>
          </ul>
        </li>
        <?php endif; ?>
        <?php if ($temAlgumaCfgNav) :
          $ghNavCanUpdate = ! empty($github_can_update) && $cSisNav;
          $ghNavStatus = ($ghNavCanUpdate && is_array($github_update_status ?? null)) ? $github_update_status : [];
          $ghNavHasUpdate = $ghNavCanUpdate && ! empty($ghNavStatus['has_update']);
          $ghNavLatestTag = htmlspecialchars((string) ($ghNavStatus['latest_tag'] ?? ''), ENT_QUOTES, 'UTF-8');
        ?>
        <li class="dropdown">
          <a href="#" id="maposCfgNavToggle" class="tip-bottom dropdown-toggle mapos-cfg-toggle" data-toggle="dropdown" title="<?= $ghNavHasUpdate ? ('Configurações — Atualização disponível ' . $ghNavLatestTag) : 'Configurações' ?>">
            <i class='bx bx-cog iconN'></i>
            <?php if ($ghNavCanUpdate) : ?>
              <span class="mapos-gear-upd-dot<?= $ghNavHasUpdate ? ' is-visible' : '' ?>" id="maposGearUpdateDot" aria-hidden="true"></span>
            <?php endif; ?>
            <span class="text"></span>
          </a>
          <ul class="dropdown-menu">
            <?php if ($ghNavCanUpdate) : ?>
              <li id="maposGearUpdateItem" class="mapos-gear-upd-item<?= $ghNavHasUpdate ? ' is-visible' : '' ?>">
                <a href="<?= site_url('mapos/configurar?tab=atualizacoes') ?>" class="mapos-gear-upd-link">
                  <span class="mapos-gear-upd-label"><i class="bx bx-cloud-download"></i> Atualização disponível</span>
                  <span class="mapos-gear-upd-badge" id="maposGearUpdateBadge"><?= $ghNavLatestTag ?></span>
                </a>
              </li>
              <li id="maposGearUpdateSep" class="divider mapos-gear-upd-sep<?= $ghNavHasUpdate ? ' is-visible' : '' ?>"></li>
            <?php endif; ?>
            <?php if ($cSisNav) : ?><li><a href="<?= site_url('mapos/configurar') ?>">Sistema</a></li><?php endif; ?>
            <?php if ($cUsrNav) : ?><li><a href="<?= site_url('usuarios') ?>">Usuários</a></li><?php endif; ?>
            <?php if ($vVendNav) : ?><li><a href="<?= site_url('vendedores') ?>">Vendedores</a></li><?php endif; ?>
            <?php if ($cEmitNav) : ?><li><a href="<?= site_url('mapos/emitente') ?>">Emitente</a></li><?php endif; ?>
            <?php if ($cPermNav) : ?><li><a href="<?= site_url('permissoes') ?>">Permissões</a></li><?php endif; ?>
            <?php if ($cAudNav) : ?><li><a href="<?= site_url('auditoria') ?>">Auditoria</a></li><?php endif; ?>
            <?php if ($cEmailNav) : ?><li><a href="<?= site_url('mapos/emails') ?>">Emails</a></li><?php endif; ?>
            <?php if ($cBkpNav) : ?><li><a href="<?= site_url('mapos/backup') ?>">Backup</a></li><?php endif; ?>
          </ul>
        </li>
        <?php endif; ?>
      </ul>
    </div>
    <style>
      #user-nav .dropdown-menu {
        z-index: 100025 !important;
        min-width: 224px;
        max-width: calc(100vw - 16px);
        border-radius: 10px;
        padding: 6px;
        box-shadow: 0 12px 32px rgba(15, 23, 42, 0.22);
        border: 1px solid #cbd5e1;
      }
      #user-nav .dropdown-menu > li > a {
        border-radius: 7px;
        padding: 7px 11px;
        font-size: 13px;
        line-height: 1.35;
        white-space: nowrap;
      }
      #user-nav .dropdown-menu .divider {
        margin: 5px 4px;
      }
      /* Indicador de atualização disponível na engrenagem */
      #user-nav .mapos-cfg-toggle {
        position: relative;
      }
      .mapos-gear-upd-dot {
        display: none;
        position: absolute;
        top: 6px;
        right: 6px;
        width: 9px;
        height: 9px;
        border-radius: 999px;
        background: #ef4444;
        border: 2px solid <?= $isDarkHeaderBar ? '#333649' : '#ffffff' ?>;
        box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.7);
        animation: maposUpdPulse 2.1s infinite;
        pointer-events: none;
      }
      .mapos-gear-upd-dot.is-visible {
        display: block;
      }
      @keyframes maposUpdPulse {
        0% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.65); }
        70% { box-shadow: 0 0 0 6px rgba(239, 68, 68, 0); }
        100% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0); }
      }
      .mapos-gear-upd-item,
      .mapos-gear-upd-sep {
        display: none !important;
      }
      .mapos-gear-upd-item.is-visible,
      .mapos-gear-upd-sep.is-visible {
        display: block !important;
      }
      #user-nav .dropdown-menu > li.mapos-gear-upd-item > a.mapos-gear-upd-link {
        display: flex !important;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        background: #fef2f2;
        color: #b91c1c !important;
        font-weight: 700;
      }
      #user-nav .dropdown-menu > li.mapos-gear-upd-item > a.mapos-gear-upd-link:hover {
        background: #fee2e2;
        color: #991b1b !important;
      }
      .mapos-gear-upd-label {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        white-space: nowrap;
      }
      .mapos-gear-upd-badge {
        display: inline-flex;
        align-items: center;
        padding: 1px 7px;
        border-radius: 999px;
        background: #dc2626;
        color: #ffffff;
        font-size: 10.5px;
        font-weight: 800;
        line-height: 1.4;
      }
      html.mapos-theme-dark #user-nav .dropdown-menu > li.mapos-gear-upd-item > a.mapos-gear-upd-link,
      body.dark #user-nav .dropdown-menu > li.mapos-gear-upd-item > a.mapos-gear-upd-link {
        background: rgba(239, 68, 68, 0.18) !important;
        color: #fca5a5 !important;
      }
      html.mapos-theme-dark #user-nav .dropdown-menu > li.mapos-gear-upd-item > a.mapos-gear-upd-link:hover,
      body.dark #user-nav .dropdown-menu > li.mapos-gear-upd-item > a.mapos-gear-upd-link:hover {
        background: rgba(239, 68, 68, 0.28) !important;
        color: #fecaca !important;
      }
      @media (max-width: 680px) {
        .mapos-gear-upd-dot {
          top: 1px;
          right: 1px;
          width: 8px;
          height: 8px;
          border-width: 1.5px;
        }
      }
      html.mapos-theme-dark #user-nav .dropdown-menu,
      body.dark #user-nav .dropdown-menu {
        background: #1a2030 !important;
        border-color: #334155 !important;
        box-shadow: 0 16px 38px rgba(0, 0, 0, 0.55) !important;
      }
      html.mapos-theme-dark #user-nav .dropdown-menu > li > a,
      body.dark #user-nav .dropdown-menu > li > a {
        color: #e2e8f0 !important;
      }
      html.mapos-theme-dark #user-nav .dropdown-menu > li > a:hover,
      html.mapos-theme-dark #user-nav .dropdown-menu > li > a:focus,
      body.dark #user-nav .dropdown-menu > li > a:hover,
      body.dark #user-nav .dropdown-menu > li > a:focus {
        background: #273248 !important;
        color: #ffffff !important;
      }
      html.mapos-theme-dark #user-nav .dropdown-menu .divider,
      body.dark #user-nav .dropdown-menu .divider {
        background-color: #334155 !important;
        border-bottom-color: #334155 !important;
      }
      html.mapos-theme-dark #user-nav > ul > li.open > a,
      body.dark #user-nav > ul > li.open > a {
        color: #ffffff !important;
      }
      @media (max-width: 680px) {
        #user-nav .dropdown-menu {
          position: fixed !important;
          top: 52px !important;
          left: 90px !important;
          right: auto !important;
          width: max-content !important;
          min-width: 205px !important;
          max-width: min(260px, calc(100vw - 16px)) !important;
          max-height: calc(100dvh - 64px);
          overflow-y: auto;
          -webkit-overflow-scrolling: touch;
        }
        #user-nav .dropdown-menu::before,
        #user-nav .dropdown-menu::after {
          display: none !important;
        }
      }
      @media (max-width: 480px) {
        #user-nav .dropdown-menu {
          left: 8px !important;
          right: auto !important;
          max-width: min(260px, calc(100vw - 16px)) !important;
        }
      }
    </style>
    <script>
      if (window.jQuery) {
        window.jQuery(function($) {
          var $toggles = $('#user-nav .dropdown-toggle');
          function fecharMenusTopo() {
            $('#user-nav .dropdown.open').each(function() {
              this.classList.remove('open');
              var tg = this.querySelector('.dropdown-toggle');
              if (tg) tg.setAttribute('aria-expanded', 'false');
            });
            var mlWrap = document.getElementById('mlHeaderStoreWrap');
            if (mlWrap && mlWrap.classList.contains('is-open')) {
              mlWrap.classList.remove('is-open');
              var mlBtn = document.getElementById('btnMlHeaderToggle');
              if (mlBtn) mlBtn.setAttribute('aria-expanded', 'false');
            }
          }
          function fecharSidebarMobile() {
            if (window.innerWidth <= 480) {
              var sb = document.getElementById('sidebar');
              if (sb && sb.classList.contains('open')) {
                sb.classList.remove('open');
              }
            }
          }
          window.MaposFecharMenusTopo = fecharMenusTopo;
          window.MaposFecharSidebarMobile = fecharSidebarMobile;
          function fecharPopoversPdvSeAberto() {
            if (typeof window.MaposFecharPopoversPdv === 'function') {
              window.MaposFecharPopoversPdv();
            }
          }
          function posicionarMenuTopo(toggleEl, menuEl) {
            if (!toggleEl || !menuEl) return;
            if (window.innerWidth > 680) {
              menuEl.style.removeProperty('top');
              menuEl.style.removeProperty('left');
              return;
            }
            var rect = toggleEl.getBoundingClientRect();
            var vw = window.innerWidth || document.documentElement.clientWidth || 390;
            var minLeft = vw > 480 ? 90 : 8;
            var menuW = menuEl.offsetWidth || 220;
            var topPx = Math.max(8, Math.round(rect.bottom + 6));
            var leftPx = Math.max(minLeft, Math.min(Math.round(rect.left), vw - menuW - 8));
            menuEl.style.setProperty('top', topPx + 'px', 'important');
            menuEl.style.setProperty('left', leftPx + 'px', 'important');
          }
          function reposicionarMenusAbertos() {
            var openNavs = document.querySelectorAll('#user-nav .dropdown.open');
            Array.prototype.forEach.call(openNavs, function(el) {
              posicionarMenuTopo(el.querySelector('.dropdown-toggle'), el.querySelector('.dropdown-menu'));
            });
            var mlWrap = document.getElementById('mlHeaderStoreWrap');
            if (mlWrap && mlWrap.classList.contains('is-open')) {
              posicionarMenuTopo(document.getElementById('btnMlHeaderToggle'), document.getElementById('mlHeaderMenu'));
            }
          }
          window.addEventListener('resize', reposicionarMenusAbertos);
          $toggles.on('click', function() {
            var self = this;
            fecharSidebarMobile();
            fecharPopoversPdvSeAberto();
            if ($.fn.tooltip) {
              $(self).tooltip('hide');
            }
            window.requestAnimationFrame(function() {
              var li = self.closest('li.dropdown');
              if (li && li.classList.contains('open')) {
                posicionarMenuTopo(self, li.querySelector('.dropdown-menu'));
              }
            });
          });
          $(document).on('click', '#btnMlHeaderToggle', function() {
            var btn = this;
            fecharSidebarMobile();
            fecharPopoversPdvSeAberto();
            window.requestAnimationFrame(function() {
              var wrap = document.getElementById('mlHeaderStoreWrap');
              if (wrap && wrap.classList.contains('is-open')) {
                posicionarMenuTopo(btn, document.getElementById('mlHeaderMenu'));
              }
            });
          });
          $(document).on('click', '#sidebar .mode, #sidebar .toggle', function() {
            fecharPopoversPdvSeAberto();
            if (window.innerWidth <= 480) {
              fecharMenusTopo();
            }
          });
          $toggles.on('mouseenter focus', function() {
            if ($(this).closest('li.dropdown').hasClass('open') && $.fn.tooltip) {
              $(this).tooltip('hide');
            }
          });
          $(document).on('show.tooltip', '#user-nav .dropdown-toggle', function(e) {
            if ($(this).closest('li.dropdown').hasClass('open')) {
              e.preventDefault();
            }
          });
          document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' || e.keyCode === 27) {
              var openNav = document.querySelectorAll('#user-nav .dropdown.open');
              if (openNav && openNav.length) {
                e.preventDefault();
                e.stopPropagation();
                Array.prototype.forEach.call(openNav, function(el) {
                  el.classList.remove('open');
                  var tg = el.querySelector('.dropdown-toggle');
                  if (tg) tg.setAttribute('aria-expanded', 'false');
                });
              }
            }
          }, true);
        });
      }
    </script>

    <?php if (! empty($multilojas_header['ativo']) && ! empty($multilojas_header['loja_atual'])) :
      $mlHeadLoja = $multilojas_header['loja_atual'];
      $mlHeadPodeTrocar = ! empty($multilojas_header['pode_trocar']);
      $mlHeadIsAdmin = ! empty($multilojas_header['is_admin_mestre']);
      $mlHeadCor = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($mlHeadLoja['cor'] ?? '')) ? (string) $mlHeadLoja['cor'] : '#2563eb';
      $mlHeadManut = ! empty($mlHeadLoja['em_manutencao']);
      $mlHeadSiglaRaw = strtoupper((string) preg_replace('/[^a-zA-Z0-9]/', '', (string) ($mlHeadLoja['sigla'] ?? '')));
      if ($mlHeadSiglaRaw === '') {
          $mlHeadSiglaRaw = strtoupper(substr((string) preg_replace('/[^a-zA-Z0-9]/', '', (string) ($mlHeadLoja['nome'] ?? '')), 0, 4)) ?: 'LOJ';
      }
      $mlHeadSigla = substr($mlHeadSiglaRaw, 0, 6);
      $mlHeadUri = trim((string) uri_string(), '/');
      $mlHeadQuery = trim((string) ($_SERVER['QUERY_STRING'] ?? ''));
      $mlHeadRedirect = ($mlHeadUri !== '' ? $mlHeadUri : 'mapos') . ($mlHeadQuery !== '' ? '?' . $mlHeadQuery : '');
    ?>
    <style>
      .ml-header-store {
        position: relative;
        display: inline-flex;
        align-items: center;
        margin: 0 auto 0 10px;
        z-index: 1010;
        min-width: 0;
        max-width: 240px;
      }
      .ml-header-store.is-open {
        z-index: 100025 !important;
      }
      .ml-header-pill {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        height: 30px;
        padding: 0 11px;
        border-radius: 999px;
        background: rgba(15, 23, 42, 0.07);
        border: 1px solid rgba(15, 23, 42, 0.16);
        color: #0f172a !important;
        font-size: 12px;
        font-weight: 700;
        line-height: 1;
        max-width: 100%;
        box-sizing: border-box;
        white-space: nowrap;
        text-decoration: none !important;
      }
      .ml-header-pill.is-locked {
        cursor: default;
      }
      button.ml-header-pill {
        cursor: pointer;
        transition: background-color 0.15s ease, border-color 0.15s ease;
      }
      button.ml-header-pill:hover {
        background: rgba(37, 99, 235, 0.11);
        border-color: rgba(37, 99, 235, 0.35);
      }
      .ml-header-dot {
        width: 8px;
        height: 8px;
        border-radius: 999px;
        flex: 0 0 auto;
        background: <?= $mlHeadCor ?>;
      }
      .ml-header-name {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        max-width: 150px;
      }
      .ml-header-sigla-short {
        display: none !important;
        white-space: nowrap;
        letter-spacing: 0.4px;
      }
      .ml-header-icon-lock {
        font-size: 13px;
        opacity: 0.72;
        flex: 0 0 auto;
      }
      .ml-header-manut {
        width: 6px;
        height: 6px;
        border-radius: 999px;
        background: #f59e0b;
        flex: 0 0 auto;
      }
      .ml-header-menu {
        display: none;
        position: absolute;
        top: calc(100% + 6px);
        left: 0;
        min-width: 248px;
        max-width: min(300px, calc(100vw - 16px));
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 12px;
        box-shadow: 0 14px 32px rgba(15, 23, 42, 0.18);
        padding: 6px;
        z-index: 100025 !important;
        box-sizing: border-box;
      }
      .ml-header-store.is-open .ml-header-menu {
        display: block;
      }
      .ml-header-menu-title {
        padding: 6px 10px 5px;
        font-size: 10.5px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #64748b;
      }
      .ml-header-opt {
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        border: none;
        background: transparent;
        padding: 8px 10px;
        border-radius: 8px;
        cursor: pointer;
        text-align: left;
        color: #0f172a;
        font-size: 12.5px;
        box-sizing: border-box;
      }
      .ml-header-opt:hover {
        background: #eff6ff;
      }
      .ml-header-opt.is-current {
        background: #dbeafe;
        font-weight: 700;
      }
      .ml-header-opt-left {
        display: flex;
        align-items: center;
        gap: 8px;
        min-width: 0;
      }
      .ml-header-opt-txt {
        display: flex;
        flex-direction: column;
        min-width: 0;
      }
      .ml-header-opt-name {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        font-weight: 600;
      }
      .ml-header-opt-sub {
        font-size: 10.5px;
        font-weight: 600;
        color: #d97706;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
      }
      .ml-header-menu-sep {
        height: 1px;
        background: #e2e8f0;
        margin: 5px 4px;
      }
      .ml-header-cfg-link {
        display: flex;
        align-items: center;
        gap: 7px;
        padding: 8px 10px;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 600;
        color: #2563eb !important;
        text-decoration: none !important;
      }
      .ml-header-cfg-link:hover {
        background: #eff6ff;
      }
      .ml-header-store.is-dark-header .ml-header-pill,
      html.mapos-theme-dark .ml-header-pill,
      body.dark .ml-header-pill {
        background: rgba(255, 255, 255, 0.13) !important;
        border-color: rgba(255, 255, 255, 0.28) !important;
        color: #f8fafc !important;
      }
      .ml-header-store.is-dark-header .ml-header-pill .ml-header-name,
      .ml-header-store.is-dark-header .ml-header-pill i,
      html.mapos-theme-dark .ml-header-pill .ml-header-name,
      html.mapos-theme-dark .ml-header-pill i,
      body.dark .ml-header-pill .ml-header-name,
      body.dark .ml-header-pill i {
        color: #f8fafc !important;
      }
      .ml-header-store.is-dark-header .ml-header-dot,
      html.mapos-theme-dark .ml-header-dot,
      body.dark .ml-header-dot {
        box-shadow: 0 0 0 2px rgba(255, 255, 255, 0.22);
      }
      .ml-header-store.is-dark-header button.ml-header-pill:hover,
      html.mapos-theme-dark button.ml-header-pill:hover,
      body.dark button.ml-header-pill:hover {
        background: rgba(255, 255, 255, 0.22) !important;
        border-color: rgba(147, 197, 253, 0.65) !important;
        color: #ffffff !important;
      }
      .ml-header-store.is-dark-header .ml-header-menu,
      html.mapos-theme-dark .ml-header-menu,
      body.dark .ml-header-menu {
        background: #141925;
        border-color: #334155;
        box-shadow: 0 16px 36px rgba(0, 0, 0, 0.55);
      }
      .ml-header-store.is-dark-header .ml-header-menu-title,
      html.mapos-theme-dark .ml-header-menu-title,
      body.dark .ml-header-menu-title {
        color: #94a3b8;
      }
      .ml-header-store.is-dark-header .ml-header-opt-sub,
      html.mapos-theme-dark .ml-header-opt-sub,
      body.dark .ml-header-opt-sub {
        color: #fbbf24;
      }
      .ml-header-store.is-dark-header .ml-header-opt,
      html.mapos-theme-dark .ml-header-opt,
      body.dark .ml-header-opt {
        color: #f1f5f9;
      }
      .ml-header-store.is-dark-header .ml-header-opt:hover,
      html.mapos-theme-dark .ml-header-opt:hover,
      body.dark .ml-header-opt:hover {
        background: #1e293b;
      }
      .ml-header-store.is-dark-header .ml-header-opt.is-current,
      html.mapos-theme-dark .ml-header-opt.is-current,
      body.dark .ml-header-opt.is-current {
        background: rgba(37, 99, 235, 0.28);
      }
      .ml-header-store.is-dark-header .ml-header-menu-sep,
      html.mapos-theme-dark .ml-header-menu-sep,
      body.dark .ml-header-menu-sep {
        background: #334155;
      }
      .ml-header-store.is-dark-header .ml-header-cfg-link,
      html.mapos-theme-dark .ml-header-cfg-link,
      body.dark .ml-header-cfg-link {
        color: #60a5fa !important;
      }
      .ml-header-store.is-dark-header .ml-header-cfg-link:hover,
      html.mapos-theme-dark .ml-header-cfg-link:hover,
      body.dark .ml-header-cfg-link:hover {
        background: #1e293b;
      }
      @media (max-width: 680px) {
        .navebarn {
          display: flex !important;
          align-items: center !important;
          justify-content: space-between !important;
          gap: 6px;
          min-height: 36px;
          padding: 2px 8px 2px 6px !important;
          box-sizing: border-box;
        }
        #user-nav {
          width: auto !important;
          margin: 0 !important;
          flex: 0 0 auto;
        }
        #user-nav > ul {
          display: flex !important;
          align-items: center !important;
          gap: 4px;
          margin: 0 !important;
          top: 0 !important;
          position: static !important;
        }
        #user-nav > ul > li {
          left: 0 !important;
          float: none !important;
          display: inline-flex !important;
          align-items: center !important;
        }
        #user-nav > ul > li > a {
          padding: 4px 3px !important;
          display: inline-flex !important;
          align-items: center !important;
          justify-content: center !important;
          line-height: 1 !important;
        }
        #user-nav > ul > li > a > i {
          margin-top: 0 !important;
        }
        .ml-header-store {
          margin: 0 auto 0 2px !important;
          flex: 0 1 auto;
          min-width: 0;
          max-width: 165px;
        }
        .ml-header-pill {
          height: 24px !important;
          min-height: 24px !important;
          padding: 0 8px !important;
          gap: 5px !important;
          font-size: 11px !important;
          line-height: 1 !important;
        }
        .ml-header-dot {
          width: 6px !important;
          height: 6px !important;
        }
        .ml-header-icon-lock {
          font-size: 12px !important;
        }
        .ml-header-name {
          max-width: 112px !important;
        }
        #userr {
          position: relative !important;
          flex: 0 1 auto;
          min-width: 0;
          padding-right: 30px !important;
          margin: 0 !important;
          display: inline-flex !important;
          flex-direction: row !important;
          align-items: center !important;
          gap: 4px;
        }
        #userr > section {
          position: absolute !important;
          right: 0 !important;
          top: 50% !important;
          transform: translateY(-50%) !important;
          margin: 0 !important;
          line-height: 1 !important;
        }
        #userr .profile,
        #userr .profile-img {
          margin: 0 !important;
          width: 24px !important;
          height: 24px !important;
        }
        .ml-header-menu {
          position: fixed;
          top: 46px;
          left: 90px;
          right: auto;
          width: max-content;
          min-width: 215px;
          max-width: min(268px, calc(100vw - 16px));
          max-height: calc(100dvh - 64px);
          overflow-y: auto;
          -webkit-overflow-scrolling: touch;
        }
      }
      @media (max-width: 480px) {
        #userr .userT0 {
          display: none !important;
        }
        #userr .userT {
          max-width: 68px !important;
          font-size: 12px !important;
          line-height: 1.15 !important;
        }
        .ml-header-store {
          max-width: 155px !important;
        }
        .ml-header-pill {
          height: 24px !important;
          padding: 0 7px !important;
          gap: 4px !important;
          font-size: 11px !important;
        }
        .ml-header-name {
          max-width: 110px !important;
        }
        .ml-header-menu {
          left: 8px;
          right: auto;
          max-width: min(268px, calc(100vw - 16px));
        }
      }
      @media (max-width: 360px) {
        .ml-header-store {
          max-width: 96px !important;
        }
        .ml-header-name {
          display: none !important;
        }
        .ml-header-sigla-short {
          display: inline !important;
          font-size: 11px !important;
          font-weight: 800 !important;
        }
        #userr .userT {
          max-width: 68px !important;
        }
      }
    </style>
    <div class="ml-header-store<?= $isDarkHeaderBar ? ' is-dark-header' : '' ?>" id="mlHeaderStoreWrap">
      <?php if ($mlHeadPodeTrocar) : ?>
        <button type="button" class="ml-header-pill" id="btnMlHeaderToggle" aria-haspopup="true" aria-expanded="false" title="Unidade ativa: <?= htmlspecialchars((string) $mlHeadLoja['nome'], ENT_QUOTES, 'UTF-8') ?>">
          <span class="ml-header-dot"></span>
          <span class="ml-header-name"><?= htmlspecialchars((string) $mlHeadLoja['nome'], ENT_QUOTES, 'UTF-8') ?></span>
          <span class="ml-header-sigla-short"><?= htmlspecialchars($mlHeadSigla, ENT_QUOTES, 'UTF-8') ?></span>
          <?php if ($mlHeadManut) : ?><span class="ml-header-manut" title="Em manutenção"></span><?php endif; ?>
          <i class="bx bx-chevron-down" style="font-size:15px;flex:0 0 auto;"></i>
        </button>
        <div class="ml-header-menu" id="mlHeaderMenu" role="menu">
          <div class="ml-header-menu-title">Selecionar Unidade</div>
          <?php foreach ($multilojas_header['lojas_disponiveis'] as $mlOpt) :
            $optCor = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($mlOpt['cor'] ?? '')) ? (string) $mlOpt['cor'] : '#2563eb';
            $optAtual = (int) $mlOpt['id'] === (int) $mlHeadLoja['id'];
          ?>
            <button type="button" class="ml-header-opt <?= $optAtual ? 'is-current' : '' ?> btn-ml-hdr-switch" data-id="<?= (int) $mlOpt['id'] ?>" role="menuitem">
              <span class="ml-header-opt-left">
                <span class="ml-header-dot" style="background:<?= $optCor ?>;"></span>
                <span class="ml-header-opt-txt">
                  <span class="ml-header-opt-name"><?= htmlspecialchars((string) $mlOpt['nome'], ENT_QUOTES, 'UTF-8') ?></span>
                  <?php if (! empty($mlOpt['em_manutencao'])) : ?>
                    <span class="ml-header-opt-sub">Manutenção</span>
                  <?php endif; ?>
                </span>
              </span>
              <?php if ($optAtual) : ?><i class="bx bx-check" style="color:#2563eb;font-size:18px;flex:0 0 auto;"></i><?php endif; ?>
            </button>
          <?php endforeach; ?>
          <?php if ($mlHeadIsAdmin) : ?>
            <div class="ml-header-menu-sep"></div>
            <a class="ml-header-cfg-link" href="<?= site_url('mapos/configurar?tab=multilojas') ?>">
              <i class="bx bx-cog" style="font-size:15px;"></i>
              <span>Configurar Multi-Lojas</span>
            </a>
          <?php endif; ?>
        </div>
        <script>
          (function() {
            var wrap = document.getElementById('mlHeaderStoreWrap');
            var btn = document.getElementById('btnMlHeaderToggle');
            var menu = document.getElementById('mlHeaderMenu');
            if (!wrap || !btn) return;
            var mlRedirect = <?= json_encode($mlHeadRedirect) ?>;
            var mlAtualId = <?= (int) $mlHeadLoja['id'] ?>;
            var mlTrocarUrl = '<?= site_url('multilojas/trocar') ?>';
            var mlCfgUrl = '<?= site_url('mapos/configurar?tab=multilojas') ?>';
            var mlIsAdmin = <?= $mlHeadIsAdmin ? 'true' : 'false' ?>;

            function bindSwitchButtons() {
              var opts = wrap.querySelectorAll('.btn-ml-hdr-switch');
              Array.prototype.forEach.call(opts, function(el) {
                el.addEventListener('click', function() {
                  var id = el.getAttribute('data-id');
                  if (!id || el.classList.contains('is-current')) {
                    wrap.classList.remove('is-open');
                    return;
                  }
                  if (typeof jQuery === 'function') {
                    jQuery.post(mlTrocarUrl, {
                      loja_id: id,
                      redirect_to: mlRedirect
                    }, function(res) {
                      if (res && res.result && res.redirect) {
                        window.location.href = res.redirect;
                      } else if (typeof window.showMaposToast === 'function') {
                        window.showMaposToast((res && res.message) || 'Erro ao alternar unidade.', 'error', 2600);
                      }
                    }, 'json');
                  }
                });
              });
            }

            function escHtml(s) {
              return String(s === null || s === undefined ? '' : s)
                .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
            }

            window.MaposMlRebuildHeaderMenu = function(lojas) {
              if (!menu || !Array.isArray(lojas)) return;
              var html = '<div class="ml-header-menu-title">Selecionar Unidade</div>';
              lojas.forEach(function(l) {
                if (parseInt(l.ativo, 10) !== 1 && l.ativo !== undefined) return;
                var cor = /^#[0-9a-fA-F]{6}$/.test(String(l.cor || '')) ? String(l.cor) : '#2563eb';
                var isCur = parseInt(l.id, 10) === mlAtualId;
                var emManut = parseInt(l.em_manutencao, 10) === 1;
                html += '<button type="button" class="ml-header-opt' + (isCur ? ' is-current' : '') + ' btn-ml-hdr-switch" data-id="' + escHtml(l.id) + '" role="menuitem">' +
                  '<span class="ml-header-opt-left">' +
                  '<span class="ml-header-dot" style="background:' + cor + ';"></span>' +
                  '<span class="ml-header-opt-txt">' +
                  '<span class="ml-header-opt-name">' + escHtml(l.nome) + '</span>' +
                  (emManut ? '<span class="ml-header-opt-sub">Manutenção</span>' : '') +
                  '</span></span>' +
                  (isCur ? '<i class="bx bx-check" style="color:#2563eb;font-size:18px;flex:0 0 auto;"></i>' : '') +
                  '</button>';
              });
              if (mlIsAdmin) {
                html += '<div class="ml-header-menu-sep"></div>' +
                  '<a class="ml-header-cfg-link" href="' + mlCfgUrl + '">' +
                  '<i class="bx bx-cog" style="font-size:15px;"></i><span>Configurar Multi-Lojas</span></a>';
              }
              menu.innerHTML = html;
              bindSwitchButtons();
            };

            btn.addEventListener('click', function(e) {
              e.preventDefault();
              e.stopPropagation();
              var open = wrap.classList.toggle('is-open');
              btn.setAttribute('aria-expanded', open ? 'true' : 'false');
            });
            document.addEventListener('click', function(e) {
              if (!wrap.contains(e.target)) {
                wrap.classList.remove('is-open');
                btn.setAttribute('aria-expanded', 'false');
              }
            });
            document.addEventListener('keydown', function(e) {
              if (e.key === 'Escape') {
                wrap.classList.remove('is-open');
                btn.setAttribute('aria-expanded', 'false');
              }
            });
            bindSwitchButtons();
          })();
        </script>
      <?php else : ?>
        <span class="ml-header-pill is-locked" title="Unidade vinculada: <?= htmlspecialchars((string) $mlHeadLoja['nome'], ENT_QUOTES, 'UTF-8') ?>">
          <span class="ml-header-dot"></span>
          <span class="ml-header-name"><?= htmlspecialchars((string) $mlHeadLoja['nome'], ENT_QUOTES, 'UTF-8') ?></span>
          <span class="ml-header-sigla-short"><?= htmlspecialchars($mlHeadSigla, ENT_QUOTES, 'UTF-8') ?></span>
          <i class="bx bx-lock-alt ml-header-icon-lock"></i>
        </span>
      <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- New User -->
    <div id="userr" style="padding-right:45px;display:flex;flex-direction:column;align-items:flex-end;justify-content:center;">
      <div class="user-names userT0">
        <?php
        function saudacao()
        {
          $hora = date('H');
          if ($hora >= 00 && $hora < 12) {
            return 'Bom dia, ';
          } elseif ($hora >= 12 && $hora < 18) {
            return 'Boa tarde, ';
          } else {
            return 'Boa noite, ';
          }
        }

        $login = '';
        echo saudacao($login); // Irá retornar conforme o horário
        ?>
      </div>
      <div class="userT"><?= $this->session->userdata('nome_admin') ?></div>

      <section style="display:block;position:absolute;right:10px">
        <div class="profile">
          <div class="profile-img">
            <a href="<?= site_url('mapos/minhaConta'); ?>"><img src="<?= multilojas_user_image_url($this->session->userdata('url_image_user_admin')) ?>" alt=""></a>
          </div>
        </div>
      </section>

    </div>
  </div>
  <!-- End User -->

  <!--start-top-serch-->
  <div style="display: none" id="search">
    <form action="<?= site_url('mapos/pesquisar') ?>">
      <input type="text" name="termo" placeholder="Pesquisar..." />
      <button type="submit" class="tip-bottom" title="Pesquisar"><i class="fas fa-search fa-white"></i></button>
    </form>
  </div>
  <!--close-top-serch-->
