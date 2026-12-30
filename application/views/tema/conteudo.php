<style>
  #content-header .mapos-topbar-row {
    display: flex;
    align-items: center;
    justify-content: flex-start;
    gap: 10px;
    padding-right: 14px;
    flex: 1 1 auto;
    min-width: 0;
    position: relative;
    z-index: 30;
    box-sizing: border-box;
  }
  #content-header .mapos-topbar-row #breadcrumb {
    flex: 0 1 auto;
    min-width: 0;
    overflow: hidden;
    white-space: nowrap;
    text-overflow: ellipsis;
  }
  #btn-busca-rapida-top {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    flex-shrink: 0;
    padding: 4px 10px;
    border-radius: 8px;
    border: 1px solid rgba(148, 163, 184, 0.42);
    background: rgba(255, 255, 255, 0.9);
    color: #334155;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    line-height: 1.2;
    position: relative;
    z-index: 31;
    transition: background 0.15s ease, border-color 0.15s ease;
  }
  #btn-busca-rapida-top:hover {
    background: #ffffff;
    border-color: #0284c7;
    color: #0284c7;
  }
  #btn-busca-rapida-top kbd {
    background: #f1f5f9;
    border: 1px solid #cbd5e1;
    border-radius: 4px;
    padding: 1px 5px;
    font-size: 10.5px;
    color: #475569;
    font-family: inherit;
    box-shadow: none;
  }
  html.mapos-theme-dark #btn-busca-rapida-top {
    background: #1e2336;
    border-color: #334155;
    color: #e2e8f0;
  }
  html.mapos-theme-dark #btn-busca-rapida-top:hover {
    background: #273049;
    border-color: #38bdf8;
    color: #7dd3fc;
  }
  html.mapos-theme-dark #btn-busca-rapida-top kbd {
    background: #171b2b;
    border-color: #334155;
    color: #cbd5e1;
  }
  @media (max-width: 640px) {
    #content-header .mapos-topbar-row {
      padding-right: 8px;
      gap: 6px;
    }
    #btn-busca-rapida-top {
      padding: 4px 8px;
    }
    #btn-busca-rapida-top kbd {
      display: none;
    }
  }
</style>
<div id="content">
<!--start-top-serch-->
  <div id="content-header">
   <div></div>
      <div class="mapos-topbar-row">
        <div id="breadcrumb">
          <a href="<?= site_url('mapos') ?>" title="Dashboard" class="tip-bottom"> Início</a>
          <?php if ($this->uri->segment(1) != null) {
              $seg1Raw = (string) $this->uri->segment(1);
              $seg1Label = $seg1Raw === 'vitrine_admin' ? 'Vitrine' : ucfirst(str_replace('_', ' ', $seg1Raw));
          ?>
              <a href="<?= base_url() . 'index.php/' . $seg1Raw ?>" class="tip-bottom" title="<?= htmlspecialchars($seg1Label, ENT_QUOTES, 'UTF-8'); ?>">
                <?= htmlspecialchars($seg1Label, ENT_QUOTES, 'UTF-8'); ?>
              </a>
            <?php if ($this->uri->segment(2) != null) { ?>
              <a href="<?= base_url() . 'index.php/' . $this->uri->segment(1) . '/' . $this->uri->segment(2) . '/' . $this->uri->segment(3) ?>" class="current tip-bottom" title="<?= ucfirst($this->uri->segment(2)); ?>">
                <?= ucfirst($this->uri->segment(2));
            } ?>
              </a>
            <?php } ?>
        </div>
        <button type="button" id="btn-busca-rapida-top" class="js-open-quick-search" title="Busca Rápida Global (Ctrl+K)">
          <i class="bx bx-search"></i>
          <span>Buscar</span>
          <kbd>Ctrl+K</kbd>
        </button>
      </div>
    </div>
    <div class="container-flu">
      <div class="row-fluid">
        <div class="span12">
          <?php if ($var = $this->session->flashdata('success')): ?><script>window.showMaposToast(<?= json_encode($var, JSON_UNESCAPED_UNICODE) ?>, "success", 2000);</script><?php endif; ?>
          <?php if ($var = $this->session->flashdata('error')): ?><script>(function(m){if(window.maposIsMensagemPermissao&&window.maposIsMensagemPermissao(m)&&window.showMaposAcessoRestrito){window.showMaposAcessoRestrito(m);}else{swal("Falha!",m,"error");}})(<?= json_encode($var, JSON_UNESCAPED_UNICODE) ?>);</script><?php endif; ?>
          <?php
          $ghTopIsPdv = strtolower((string) $this->uri->segment(1)) === 'pdv' || ! empty($menuPdv);
          $ghTopCanUpdate = ! empty($github_can_update);
          $ghTopStatus = ($ghTopCanUpdate && is_array($github_update_status ?? null)) ? $github_update_status : [];
          $ghTopHasUpdate = $ghTopCanUpdate && ! empty($ghTopStatus['has_update']);
          $ghTopIsPainel = (strtolower((string) $this->uri->segment(1)) === '' || strtolower((string) $this->uri->segment(1)) === 'mapos')
              && in_array(strtolower((string) $this->uri->segment(2)), ['', 'index'], true);
          $ghTopIsConfigurar = strtolower((string) $this->uri->segment(1)) === 'mapos'
              && strtolower((string) $this->uri->segment(2)) === 'configurar';
          $ghTopTheme = (string) ($configuration['app_theme'] ?? 'default');
          $ghTopChannel = (string) ($ghTopStatus['release_channel'] ?? 'stable');
          $ghTopChannelLabel = (string) ($ghTopStatus['release_channel_label'] ?? 'Estável');
          $ghTopTag = (string) ($ghTopStatus['latest_tag'] ?? '');
          $ghTopCurTag = (string) ($ghTopStatus['current_tag'] ?? ('v' . ltrim((string) $this->config->item('app_version'), 'vV')));
          $ghTopUrl = site_url('mapos/configurar?tab=atualizacoes');
          ?>
          <?php if ($ghTopCanUpdate) : ?>
            <?php if (! $ghTopIsPdv && ! $ghTopIsPainel && ! $ghTopIsConfigurar) : ?>
              <style>
                .mapos-gh-top-notice {
                  display: none;
                  align-items: center;
                  justify-content: space-between;
                  gap: 12px;
                  margin: 0 0 12px 0;
                  padding: 10px 14px;
                  border-radius: 12px;
                  border: 1px solid #bfdbfe;
                  border-left: 4px solid #2563eb;
                  background: #eff6ff;
                  color: #0f172a;
                  box-shadow: 0 4px 14px rgba(15, 23, 42, 0.08);
                  box-sizing: border-box;
                }
                .mapos-gh-top-notice.is-visible {
                  display: flex;
                }
                .mapos-gh-top-left {
                  display: flex;
                  align-items: center;
                  gap: 10px;
                  min-width: 0;
                  flex: 1 1 auto;
                }
                .mapos-gh-top-icon {
                  width: 34px;
                  height: 34px;
                  border-radius: 10px;
                  background: #2563eb;
                  color: #ffffff;
                  display: inline-flex;
                  align-items: center;
                  justify-content: center;
                  font-size: 19px;
                  flex: 0 0 auto;
                }
                .mapos-gh-top-copy {
                  min-width: 0;
                  font-size: 13px;
                  line-height: 1.35;
                  color: #0f172a;
                }
                .mapos-gh-top-copy strong {
                  font-weight: 800;
                }
                .mapos-gh-top-ver-pill {
                  display: inline-flex;
                  align-items: center;
                  padding: 1px 7px;
                  border-radius: 999px;
                  font-size: 11px;
                  font-weight: 700;
                  background: #dbeafe;
                  color: #1d4ed8;
                  margin-left: 4px;
                  white-space: nowrap;
                }
                .mapos-gh-top-ver-pill.is-beta {
                  background: #fef3c7;
                  color: #b45309;
                }
                .mapos-gh-top-ver-pill.is-canary {
                  background: #f3e8ff;
                  color: #7e22ce;
                }
                .mapos-gh-top-actions {
                  display: flex;
                  align-items: center;
                  gap: 8px;
                  flex: 0 0 auto;
                }
                .mapos-gh-top-btn {
                  display: inline-flex;
                  align-items: center;
                  gap: 6px;
                  height: 32px;
                  padding: 0 12px;
                  border-radius: 8px;
                  border: 1px solid #1d4ed8;
                  background: #2563eb;
                  color: #ffffff !important;
                  font-size: 12.5px;
                  font-weight: 700;
                  text-decoration: none !important;
                  white-space: nowrap;
                  box-sizing: border-box;
                }
                .mapos-gh-top-btn:hover {
                  background: #1d4ed8;
                }
                .mapos-gh-top-close {
                  width: 30px;
                  height: 30px;
                  border-radius: 8px;
                  border: 1px solid #cbd5e1;
                  background: #ffffff;
                  color: #475569;
                  display: inline-flex;
                  align-items: center;
                  justify-content: center;
                  cursor: pointer;
                  font-size: 17px;
                  line-height: 1;
                  padding: 0;
                }
                .mapos-gh-top-close:hover {
                  background: #f1f5f9;
                  color: #0f172a;
                }
                html.mapos-theme-dark .mapos-gh-top-notice,
                body.dark .mapos-gh-top-notice,
                .mapos-gh-top-notice.is-default-dark {
                  background: #1e293b;
                  border-color: #334155;
                  border-left-color: #38bdf8;
                  color: #f1f5f9;
                  box-shadow: 0 8px 24px rgba(0, 0, 0, 0.35);
                }
                html.mapos-theme-dark .mapos-gh-top-copy,
                body.dark .mapos-gh-top-copy,
                .mapos-gh-top-notice.is-default-dark .mapos-gh-top-copy {
                  color: #f1f5f9;
                }
                html.mapos-theme-dark .mapos-gh-top-icon,
                body.dark .mapos-gh-top-icon,
                .mapos-gh-top-notice.is-default-dark .mapos-gh-top-icon {
                  background: #0284c7;
                }
                html.mapos-theme-dark .mapos-gh-top-ver-pill,
                body.dark .mapos-gh-top-ver-pill,
                .mapos-gh-top-notice.is-default-dark .mapos-gh-top-ver-pill {
                  background: rgba(56, 189, 248, 0.2);
                  color: #7dd3fc;
                }
                html.mapos-theme-dark .mapos-gh-top-ver-pill.is-beta,
                body.dark .mapos-gh-top-ver-pill.is-beta,
                .mapos-gh-top-notice.is-default-dark .mapos-gh-top-ver-pill.is-beta {
                  background: rgba(251, 191, 36, 0.2);
                  color: #fcd34d;
                }
                html.mapos-theme-dark .mapos-gh-top-ver-pill.is-canary,
                body.dark .mapos-gh-top-ver-pill.is-canary,
                .mapos-gh-top-notice.is-default-dark .mapos-gh-top-ver-pill.is-canary {
                  background: rgba(192, 132, 252, 0.22);
                  color: #e9d5ff;
                }
                html.mapos-theme-dark .mapos-gh-top-close,
                body.dark .mapos-gh-top-close,
                .mapos-gh-top-notice.is-default-dark .mapos-gh-top-close {
                  background: #0f172a;
                  border-color: #475569;
                  color: #cbd5e1;
                }
                html.mapos-theme-dark .mapos-gh-top-close:hover,
                body.dark .mapos-gh-top-close:hover,
                .mapos-gh-top-notice.is-default-dark .mapos-gh-top-close:hover {
                  background: #334155;
                  color: #ffffff;
                }
                @media (max-width: 680px) {
                  .mapos-gh-top-notice {
                    flex-direction: column;
                    align-items: stretch;
                    gap: 9px;
                    padding: 10px 12px;
                  }
                  .mapos-gh-top-actions {
                    width: 100%;
                    display: grid;
                    grid-template-columns: minmax(0, 1fr) 34px;
                    gap: 8px;
                  }
                  .mapos-gh-top-btn {
                    width: 100%;
                    justify-content: center;
                    height: 34px;
                  }
                  .mapos-gh-top-close {
                    width: 34px;
                    height: 34px;
                  }
                }
              </style>
              <div
                id="maposGhTopNotice"
                class="mapos-gh-top-notice<?= $ghTopTheme === 'default' ? ' is-default-dark' : '' ?><?= $ghTopHasUpdate ? ' is-visible' : '' ?>"
                data-latest-tag="<?= htmlspecialchars($ghTopTag, ENT_QUOTES, 'UTF-8') ?>"
                role="status">
                <div class="mapos-gh-top-left">
                  <span class="mapos-gh-top-icon"><i class="bx bx-cloud-download"></i></span>
                  <div class="mapos-gh-top-copy">
                    <strong>Nova atualização disponível</strong>
                    <span id="maposGhTopVerText">
                      <?= htmlspecialchars($ghTopCurTag, ENT_QUOTES, 'UTF-8') ?> → <?= htmlspecialchars($ghTopTag, ENT_QUOTES, 'UTF-8') ?>
                    </span>
                    <span id="maposGhTopChannelPill" class="mapos-gh-top-ver-pill<?= $ghTopChannel === 'beta' ? ' is-beta' : ($ghTopChannel === 'canary' ? ' is-canary' : '') ?>"<?= $ghTopChannel === 'stable' ? ' style="display:none;"' : '' ?>>
                      <?= htmlspecialchars($ghTopChannelLabel, ENT_QUOTES, 'UTF-8') ?>
                    </span>
                  </div>
                </div>
                <div class="mapos-gh-top-actions">
                  <a href="<?= $ghTopUrl ?>" class="mapos-gh-top-btn">
                    <i class="bx bx-sync"></i>
                    <span>Ver e atualizar</span>
                  </a>
                  <button type="button" id="maposGhTopDismiss" class="mapos-gh-top-close" title="Ocultar aviso para esta versão" aria-label="Fechar aviso">×</button>
                </div>
              </div>
            <?php endif; ?>
            <script>
              (function() {
                var initStatus = <?= json_encode($ghTopStatus, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
                var checkUrl = <?= json_encode(site_url('mapos/verificarAtualizacaoGithub')) ?>;
                var dismissKeyPrefix = 'mapos_gh_dismiss_top_';

                function isTopDismissed(tag) {
                  if (!tag) return false;
                  try { return window.localStorage.getItem(dismissKeyPrefix + tag) === '1'; } catch (e) { return false; }
                }

                window.MaposApplyGithubUpdateUI = function(st) {
                  if (!st) return;
                  var has = !!st.has_update && !!st.latest_tag;
                  var dot = document.getElementById('maposGearUpdateDot');
                  var item = document.getElementById('maposGearUpdateItem');
                  var sep = document.getElementById('maposGearUpdateSep');
                  var badge = document.getElementById('maposGearUpdateBadge');
                  var cfgToggle = document.getElementById('maposCfgNavToggle');
                  var tabDot = document.getElementById('cfgTabAtualizacoesDot');

                  if (dot) dot.classList.toggle('is-visible', has);
                  if (item) item.classList.toggle('is-visible', has);
                  if (sep) sep.classList.toggle('is-visible', has);
                  if (badge) badge.textContent = st.latest_tag || '';
                  if (cfgToggle) cfgToggle.setAttribute('title', has ? ('Configurações — Atualização disponível ' + st.latest_tag) : 'Configurações');
                  if (tabDot) tabDot.classList.toggle('is-visible', has);

                  var topBar = document.getElementById('maposGhTopNotice');
                  if (topBar) {
                    topBar.setAttribute('data-latest-tag', st.latest_tag || '');
                    var verText = document.getElementById('maposGhTopVerText');
                    if (verText && has) {
                      verText.textContent = (st.current_tag || '') + ' → ' + (st.latest_tag || '');
                    }
                    var pill = document.getElementById('maposGhTopChannelPill');
                    if (pill) {
                      var ch = String(st.release_channel || 'stable');
                      pill.classList.remove('is-beta', 'is-canary');
                      if (ch === 'beta') {
                        pill.classList.add('is-beta');
                        pill.textContent = 'Beta';
                        pill.style.display = 'inline-flex';
                      } else if (ch === 'canary') {
                        pill.classList.add('is-canary');
                        pill.textContent = 'Canary';
                        pill.style.display = 'inline-flex';
                      } else {
                        pill.style.display = 'none';
                      }
                    }
                    topBar.classList.toggle('is-visible', has && !isTopDismissed(st.latest_tag));
                  }

                  try {
                    window.dispatchEvent(new CustomEvent('mapos:githubUpdateStatus', { detail: st }));
                  } catch (e) {}
                };

                var topBarEl = document.getElementById('maposGhTopNotice');
                if (topBarEl && initStatus && initStatus.latest_tag && isTopDismissed(initStatus.latest_tag)) {
                  topBarEl.classList.remove('is-visible');
                }
                var dismissBtn = document.getElementById('maposGhTopDismiss');
                if (dismissBtn) {
                  dismissBtn.addEventListener('click', function() {
                    var bar = document.getElementById('maposGhTopNotice');
                    if (!bar) return;
                    var tag = bar.getAttribute('data-latest-tag') || '';
                    if (tag) {
                      try { window.localStorage.setItem(dismissKeyPrefix + tag, '1'); } catch (e) {}
                    }
                    bar.classList.remove('is-visible');
                  });
                }

                // Checagem silenciosa em segundo plano apenas quando o cache estiver vencido
                if (initStatus && initStatus.auto_check && initStatus.is_stale && window.jQuery) {
                  window.setTimeout(function() {
                    window.jQuery.ajax({
                      url: checkUrl,
                      type: 'GET',
                      dataType: 'json',
                      cache: false,
                      timeout: 12000,
                      success: function(res) {
                        if (res && typeof res.has_update !== 'undefined') {
                          window.MaposApplyGithubUpdateUI(res);
                        }
                      }
                    });
                  }, 1400);
                }
              })();
            </script>
          <?php endif; ?>
          <?php if (isset($view)) {
              echo $this->load->view($view, null, true);
          } ?>
        </div>
      </div>
    </div>
  </div>
