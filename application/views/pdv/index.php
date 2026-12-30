<?php
$consumidorFinal = $consumidorFinal ?? ['id' => 0, 'nome' => 'Consumidor Final'];
$podeVender = ! empty($podeVender);
$podeEditar = ! empty($podeEditar);
$podeExcluir = ! empty($podeExcluir);
$podeFaturar = ! empty($podeFaturar);
$podeDesconto = ! empty($podeDesconto);
$maxDescontoPct = isset($maxDescontoPct) && $maxDescontoPct !== null ? (float) $maxDescontoPct : null;
$podeCriarCliente = $this->permission->checkPermission($this->session->userdata('permissao'), 'aCliente');
$usuarioId = (int) ($usuarioId ?? 0);
$hasVendedores = ! empty($vendedoresAtivos);
$hasMultilojasNetStock = ! empty($multilojas_header['ver_estoque_rede']);
$pdvCssVer = @filemtime(FCPATH . 'assets/css/pdv.css') ?: '1';
$pdvJsVer = @filemtime(FCPATH . 'assets/js/pdv.js') ?: '1';
$zxingVer = @filemtime(FCPATH . 'assets/js/zxing-browser.min.js') ?: '1';
$pdvIconVer = @filemtime(FCPATH . 'assets/img/pdv-icon-192.png') ?: '1';
$podeExecutarVendaNova = $podeVender && $podeFaturar;
$podeSalvarVendaNova = $podeVender;
?>
<link rel="stylesheet" href="<?= base_url('assets/css/pdv.css?v=' . $pdvCssVer) ?>" />
<script src="<?= base_url('assets/js/sweetalert2.all.min.js') ?>"></script>
<script>
(function () {
    try {
        document.documentElement.classList.add('is-pdv-page');
        var s = (window.location.search || '') + '&' + String(window.__initialSearch || '').replace(/^\?/, '');
        var p = /(?:^\?|&)pwa=1(?:&|$)/.test(s);
        if (p && window.sessionStorage) window.sessionStorage.setItem('mapos_pdv_pwa', '1');
        var m = p ||
            (window.sessionStorage && window.sessionStorage.getItem('mapos_pdv_pwa') === '1') ||
            (window.navigator && window.navigator.standalone === true) ||
            (document.referrer && document.referrer.indexOf('android-app://') === 0) ||
            (window.matchMedia && ['standalone', 'minimal-ui', 'fullscreen', 'window-controls-overlay'].some(function (k) {
                return window.matchMedia('(display-mode:' + k + ')').matches;
            }));
        if (m) document.documentElement.classList.add('is-pdv-pwa');
        function syncPdvVh() {
            var h = Math.round(window.visualViewport ? window.visualViewport.height : window.innerHeight);
            if (h >= 200) {
                document.documentElement.style.setProperty('--pdv-vh', h + 'px');
            }
        }
        syncPdvVh();
        window.addEventListener('resize', syncPdvVh, { passive: true });
        window.addEventListener('pageshow', syncPdvVh, { passive: true });
        window.addEventListener('orientationchange', function () { setTimeout(syncPdvVh, 120); }, { passive: true });
        if (window.visualViewport) {
            window.visualViewport.addEventListener('resize', syncPdvVh, { passive: true });
            window.visualViewport.addEventListener('scroll', syncPdvVh, { passive: true });
        }
    } catch (e) {}
})();
</script>

<div class="pdv-root" id="pdvRoot">
    <!-- Topbar compacta de linha única -->
    <header class="pdv-topbar">
        <div class="pdv-topbar-left">
            <div class="pdv-title-wrap">
                <i class='bx bx-store-alt'></i>
                <h5>Frente de Caixa</h5>
            </div>
            <span class="pdv-status-badge is-free" id="pdvCaixaBadge">
                <span class="pdv-status-dot"></span>
                <span id="pdvCaixaBadgeText">Livre</span>
            </span>
            <button type="button" class="pdv-turno-chip <?= ! empty($caixaAberto) ? 'is-open' : 'is-closed' ?>" id="pdvBtnTurnoCaixa" title="Controle de turno de caixa">
                <i class="bx <?= ! empty($caixaAberto) ? 'bx-lock-open-alt' : 'bx-lock-alt' ?>"></i>
                <span id="pdvBtnTurnoText"><?= ! empty($caixaAberto) ? ('Caixa #' . (int) $caixaAberto['id']) : 'Abrir Caixa' ?></span>
            </button>
            <span class="pdv-operator-chip pdv-desk-only" title="Operador logado">
                <i class='bx bx-id-card'></i>
                <span><?= htmlspecialchars($operadorNome, ENT_QUOTES, 'UTF-8') ?></span>
            </span>
        </div>

        <div class="pdv-topbar-right" id="pdvTopbarActions">
            <!-- Desktop -->
            <button type="button" class="button btn btn-inverse pdv-top-action pdv-desk-only js-pdv-open-recentes" id="pdvBtnTopRecentes" title="Últimas vendas">
                <span class="button__icon"><i class='bx bx-history'></i></span>
                <span class="button__text2">Recentes</span>
            </button>
            <a href="<?= site_url('vendas') ?>" class="button btn btn-primary pdv-top-action pdv-desk-only" title="Listagem de vendas">
                <span class="button__icon"><i class='bx bx-list-ul'></i></span>
                <span class="button__text2">Vendas</span>
            </a>
            <button type="button" class="pdv-icon-btn pdv-desk-only js-pdv-open-instalar" id="pdvBtnInstalarApp" title="Instalar aplicativo" aria-label="Instalar aplicativo">
                <i class='bx bx-download'></i>
            </button>
            <button type="button" class="pdv-icon-btn pdv-desk-only js-pdv-open-shortcuts" id="pdvBtnShortcuts" title="Atalhos de teclado" aria-label="Atalhos de teclado">
                <i class='far fa-keyboard'></i>
            </button>
            <button type="button" class="pdv-icon-btn is-accent pdv-desk-only js-pdv-open-config" id="pdvBtnConfig" title="Preferências de impressão" aria-label="Preferências de impressão">
                <i class='bx bx-printer'></i>
                <span class="pdv-cfg-dot" id="pdvCfgAutoDot" style="display:none;" title="Impressão automática ativa"></span>
            </button>

            <!-- Mobile / estreito -->
            <button type="button" class="pdv-icon-btn pdv-mob-only js-pdv-open-recentes" id="pdvBtnTopRecentesMob" title="Últimas vendas" aria-label="Últimas vendas">
                <i class='bx bx-history'></i>
            </button>
            <div class="pdv-top-menu-wrap pdv-mob-only">
                <button type="button" class="pdv-icon-btn" id="pdvBtnTopMenu" aria-expanded="false" aria-controls="pdvTopPopover" title="Mais opções" aria-label="Mais opções">
                    <i class='bx bx-dots-vertical-rounded'></i>
                    <span class="pdv-cfg-dot" id="pdvCfgAutoDotMob" style="display:none;" aria-hidden="true"></span>
                </button>
                <div class="pdv-top-popover" id="pdvTopPopover" role="menu" aria-hidden="true">
                    <button type="button" class="pdv-pop-item js-pdv-open-turno" role="menuitem">
                        <i class='bx bx-wallet-alt'></i><span>Controle de Caixa</span>
                    </button>
                    <button type="button" class="pdv-pop-item js-pdv-open-recentes" role="menuitem">
                        <i class='bx bx-history'></i><span>Últimas Vendas</span>
                    </button>
                    <a href="<?= site_url('vendas') ?>" class="pdv-pop-item" role="menuitem">
                        <i class='bx bx-list-ul'></i><span>Lista de Vendas</span>
                    </a>
                    <button type="button" class="pdv-pop-item js-pdv-open-config" role="menuitem">
                        <i class='bx bx-printer'></i>
                        <span>Preferências de Impressão</span>
                        <span class="pdv-pop-dot" id="pdvCfgAutoDotPop" style="display:none;" title="Automática ativa"></span>
                    </button>
                    <button type="button" class="pdv-pop-item js-pdv-open-shortcuts" role="menuitem">
                        <i class='far fa-keyboard'></i><span>Atalhos de Teclado</span>
                    </button>
                    <button type="button" class="pdv-pop-item js-pdv-open-instalar" id="pdvBtnInstalarAppPop" role="menuitem">
                        <i class='bx bx-download'></i><span>Instalar Aplicativo</span>
                    </button>
                    <div class="pdv-pop-divider"></div>
                    <div class="pdv-pop-operator">
                        <i class='bx bx-id-card'></i>
                        <span><?= htmlspecialchars($operadorNome, ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Corpo principal viewport-locked -->
    <div class="pdv-main-grid">
        <!-- Coluna principal: Busca + Contexto mobile + Lista rolável de itens -->
        <section class="pdv-card pdv-main-card">
            <div class="pdv-search-wrap" id="pdvSearchWrap">
                <div class="pdv-search-grid<?= $hasMultilojasNetStock ? ' has-net-stock' : '' ?>">
                    <div class="pdv-search-field pdv-search-field-prod">
                        <div class="pdv-input-icon-wrap">
                            <i class='bx bx-barcode-reader pdv-input-icon'></i>
                            <input type="text" id="pdv-busca-produto" placeholder="Bipe o código ou busque produto..." autocomplete="off" aria-label="Produto ou código de barras" />
                            <button type="button" class="pdv-scan-cam-btn" id="pdvBtnScanCam" title="Ler código de barras pela câmera" aria-label="Ler código de barras pela câmera">
                                <i class='bx bx-camera'></i>
                            </button>
                        </div>
                        <div class="pdv-prod-dropdown" id="pdv-prod-dropdown" role="listbox" aria-label="Produtos encontrados"></div>
                    </div>
                    <?php if ($hasMultilojasNetStock) : ?>
                        <button type="button" class="ml-net-stock-trigger pdv-net-stock-btn" data-source="#pdv-busca-produto" title="Consultar saldo nas outras lojas" aria-label="Estoque na rede">
                            <i class='bx bx-buildings'></i>
                            <span class="pdv-desk-only">Rede</span>
                        </button>
                    <?php endif; ?>
                    <div class="pdv-search-field">
                        <input type="text" id="pdv-qtd-rapida" value="1" inputmode="decimal" title="Quantidade" aria-label="Quantidade" />
                    </div>
                    <button type="button" class="button btn btn-success pdv-search-add-btn" id="pdvBtnAddFirst" title="Adicionar item" aria-label="Adicionar item">
                        <span class="button__icon"><i class='bx bx-plus' id="pdvBtnAddIcon"></i></span>
                        <span class="button__text2 pdv-add-lbl">Adicionar</span>
                    </button>
                </div>
                <div class="pdv-staged-bar is-hidden" id="pdvStagedBar">
                    <span class="pdv-staged-pill"><i class='bx bx-check-circle'></i> <span id="pdvStagedName"></span></span>
                    <button type="button" class="pdv-staged-clear" id="pdvBtnClearStaged" title="Cancelar seleção" aria-label="Cancelar seleção">
                        <i class='bx bx-x'></i>
                    </button>
                </div>
            </div>

            <!-- Faixa expansível compacta de Cliente e Vendedor (somente <= 960px) -->
            <div class="pdv-mobile-ctx-bar pdv-mob-only<?= $hasVendedores ? ' has-vend' : '' ?>">
                <button type="button" class="pdv-ctx-chip" id="pdvMobileCliChip" aria-expanded="false" aria-controls="pdvCtxDrawer">
                    <i class='bx bx-user'></i>
                    <span id="pdvMobileCliNome"><?= htmlspecialchars($consumidorFinal['nome'], ENT_QUOTES, 'UTF-8') ?></span>
                    <i class='bx bx-chevron-down pdv-ctx-chev'></i>
                </button>
                <?php if ($hasVendedores) : ?>
                    <button type="button" class="pdv-ctx-chip" id="pdvMobileVendChip" aria-expanded="false" aria-controls="pdvCtxDrawer">
                        <i class='bx bx-user-check'></i>
                        <span id="pdvMobileVendNome">Vendedor</span>
                        <i class='bx bx-chevron-down pdv-ctx-chev'></i>
                    </button>
                <?php endif; ?>
            </div>

            <div class="pdv-empty-state" id="pdvEmptyState">
                <div class="pdv-empty-icon"><i class='bx bx-cart'></i></div>
                <h3 class="pdv-empty-title">Nenhum item no caixa</h3>
                <p class="pdv-empty-sub">Bipe um código ou busque um produto acima para iniciar a venda.</p>
            </div>

            <div class="pdv-cart-wrap is-hidden" id="pdvCartWrap">
                <div class="pdv-cart-list-head">
                    <span class="pdv-cart-head-title"><i class='bx bx-receipt'></i> Itens da venda</span>
                    <span class="pdv-cart-count-badge" id="pdvCartCountBadge">0 itens</span>
                </div>
                <div class="pdv-cart-list" id="pdvCartList"></div>
            </div>
        </section>

        <!-- Painel lateral: Cliente/Vendedor (vira drawer em <= 960px) + Total + Ações -->
        <aside class="pdv-side-col">
            <div class="pdv-ctx-backdrop" id="pdvCtxBackdrop" aria-hidden="true"></div>

            <div class="pdv-card pdv-card-pad pdv-cli-card" id="pdvCtxDrawer" role="region" aria-label="Cliente e vendedor">
                <div class="pdv-drawer-head pdv-mob-only">
                    <strong><i class='bx bx-user-pin'></i> Cliente e Vendedor</strong>
                    <button type="button" class="pdv-drawer-close" id="pdvBtnCloseCtxDrawer" aria-label="Fechar">
                        <i class='bx bx-x'></i>
                    </button>
                </div>

                <div class="pdv-cli-top">
                    <span class="pdv-section-label"><i class='bx bx-user'></i> Cliente</span>
                    <div class="pdv-cli-btns">
                        <button type="button" class="fat-cli-toggle-btn pdv-cli-action-btn" id="pdvBtnTrocarCliente"><i class='bx bx-transfer-alt'></i> Trocar</button>
                        <?php if ($podeCriarCliente) : ?>
                            <button type="button" class="btn-novo-cliente-inline pdv-cli-action-btn js-open-cadastro-rapido-cliente" data-cr-target="pdv"><i class="bx bx-user-plus"></i> Novo</button>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="pdv-cli-display">
                    <div class="pdv-cli-display-info">
                        <strong id="pdvClienteNome"><?= htmlspecialchars($consumidorFinal['nome'], ENT_QUOTES, 'UTF-8') ?></strong>
                        <div class="pdv-cli-sub" id="pdvClienteInfo">Cliente padrão do caixa</div>
                    </div>
                    <button type="button" class="pdv-mini-pill-btn is-hidden" id="pdvBtnResetCliente" title="Voltar para Consumidor Final">Padrão</button>
                </div>

                <div class="pdv-cli-picker-wrap" id="pdvCliPickerWrap">
                    <div class="pdv-cli-recents-strip is-hidden" id="pdvCliRecentsStrip" aria-label="Clientes recentes"></div>
                    <div class="pdv-cli-picker-head">
                        <input type="text" id="pdvCliSearchInput" placeholder="Buscar por nome, celular ou CPF/CNPJ..." autocomplete="off" />
                        <button type="button" class="pdv-cli-picker-close" id="pdvBtnCloseCliPicker" aria-label="Fechar busca de cliente"><i class='bx bx-x'></i></button>
                    </div>
                    <div class="pdv-cli-dropdown" id="pdvCliDropdown"></div>
                </div>

                <?php if ($hasVendedores) : ?>
                    <div class="pdv-vend-block">
                        <div class="pdv-vend-head">
                            <label for="pdvVendedorSelect" class="pdv-vend-label">
                                <i class='bx bx-user-check'></i>
                                <span>Vendedor</span>
                            </label>
                            <?php if (! empty($permitirAjusteComissao)) : ?>
                                <button type="button" id="pdvBtnToggleComissaoAj" class="pdv-mini-pill-btn" title="Ajustar comissão deste movimento">
                                    <i class='bx bx-slider-alt'></i> Ajustar
                                </button>
                            <?php endif; ?>
                        </div>
                        <select id="pdvVendedorSelect" class="pdv-select" data-default-vendedor="<?= (int) ($vendedorPadraoId ?? 0) ?>">
                            <option value="0">Sem vendedor</option>
                            <?php foreach ($vendedoresAtivos as $vendPdv) : ?>
                                <option value="<?= (int) $vendPdv->id ?>" <?= (int) ($vendedorPadraoId ?? 0) === (int) $vendPdv->id ? 'selected' : '' ?>>
                                    <?= htmlspecialchars((string) $vendPdv->nome, ENT_QUOTES, 'UTF-8') ?> — <?= htmlspecialchars(Vendedores_model::formatarRegraComissao($vendPdv), ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (! empty($permitirAjusteComissao)) : ?>
                            <div id="pdvComissaoAjPanel" class="pdv-com-panel">
                                <label class="pdv-com-chk-label" for="pdvComPersChk">
                                    <input type="checkbox" id="pdvComPersChk" value="1" />
                                    <span>Ajustar regra neste movimento</span>
                                </label>
                                <div class="pdv-com-grid">
                                    <select id="pdvComTipo" class="pdv-select is-sm" disabled>
                                        <option value="porcentagem">Porcentagem</option>
                                        <option value="valor">Valor Fixo</option>
                                    </select>
                                    <select id="pdvComBase" class="pdv-select is-sm" disabled>
                                        <option value="lucro">Sobre Lucro</option>
                                        <option value="total">Sobre Total</option>
                                    </select>
                                </div>
                                <input type="text" id="pdvComValor" class="pdv-input is-sm" inputmode="decimal" disabled placeholder="0" />
                                <input type="text" id="pdvComObsManual" class="pdv-input is-sm" maxlength="255" placeholder="Observação da comissão" />
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <div class="pdv-obs-block">
                    <button type="button" class="pdv-obs-toggle" id="pdvBtnToggleObs" aria-expanded="false" aria-controls="pdvObsBody">
                        <span class="pdv-obs-toggle-left">
                            <i class='bx bx-note'></i>
                            <span>Observação da venda</span>
                            <span class="pdv-obs-badge is-hidden" id="pdvObsBadge">Preenchida</span>
                        </span>
                        <i class='bx bx-chevron-down pdv-obs-chev'></i>
                    </button>
                    <div class="pdv-obs-body is-hidden" id="pdvObsBody">
                        <textarea id="pdvObsRapida" rows="2" class="pdv-textarea" placeholder="Anotação interna da venda..."></textarea>
                    </div>
                </div>
            </div>

            <!-- Total (desktop) -->
            <div class="pdv-card pdv-card-pad pdv-total-card pdv-desk-only">
                <div class="pdv-total-meta">
                    <span>Itens: <strong id="pdvTotalItens">0</strong> • Volumes: <strong id="pdvTotalVolumes">0</strong></span>
                    <button type="button" class="pdv-global-desc-btn<?= $podeDesconto ? '' : ' is-disabled-action' ?>" id="pdvBtnDescGlobal" title="<?= $podeDesconto ? 'Aplicar desconto global na venda' : 'Sem permissão para aplicar descontos' ?>"<?= $podeDesconto ? '' : ' disabled aria-disabled="true"' ?>>
                        <i class='bx bxs-discount'></i>
                        <span id="pdvGlobalDescLbl">Desconto</span>
                    </button>
                </div>
                <div class="pdv-total-desc-line is-hidden" id="pdvTotalDescontosTxt"></div>
                <div class="pdv-total-main">
                    <span>Total</span>
                    <strong id="pdvTotalGeral">R$ 0,00</strong>
                </div>
            </div>

            <!-- Ações principais sem redundância (desktop) -->
            <div class="pdv-card pdv-card-pad pdv-actions-card pdv-desk-only">
                <div class="pdv-actions-grid">
                    <button type="button" class="button btn btn-success pdv-btn-action is-primary-wide<?= $podeExecutarVendaNova ? '' : ' is-disabled-action' ?>" id="pdvBtnFaturar"<?= $podeExecutarVendaNova ? '' : ' disabled aria-disabled="true" title="Sem permissão para faturar vendas"' ?>>
                        <span class="button__icon"><i class='bx bx-dollar-circle'></i></span>
                        <span class="button__text2">Faturar / Receber</span>
                    </button>
                    <button type="button" class="button btn btn-primary pdv-btn-action<?= $podeSalvarVendaNova ? '' : ' is-disabled-action' ?>" id="pdvBtnSalvarAberta" title="<?= $podeSalvarVendaNova ? 'Salvar venda em aberto' : 'Sem permissão para salvar vendas' ?>"<?= $podeSalvarVendaNova ? '' : ' disabled aria-disabled="true"' ?>>
                        <span class="button__icon"><i class='bx bx-save'></i></span>
                        <span class="button__text2">Salvar Aberta</span>
                    </button>
                    <button type="button" class="button btn btn-warning pdv-btn-action" id="pdvBtnNovaVenda" title="Limpar itens e reiniciar o caixa">
                        <span class="button__icon"><i class='bx bx-refresh'></i></span>
                        <span class="button__text2">Limpar Caixa</span>
                    </button>
                </div>
            </div>
        </aside>
    </div>

    <!-- Barra inferior integrada no flex (somente <= 960px): Total + Faturar 1-toque + Menu expansível -->
    <div class="pdv-bottom-bar pdv-mob-only" id="pdvMobileDock">
        <div class="pdv-expand-tray" id="pdvFabTray" aria-hidden="true">
            <div class="pdv-expand-grid">
                <button type="button" class="pdv-expand-item<?= $podeDesconto ? '' : ' is-disabled-action' ?>" data-pdv-fab-action="descglobal" id="pdvTrayBtnDescGlobal"<?= $podeDesconto ? '' : ' disabled aria-disabled="true" title="Sem permissão para aplicar descontos"' ?>>
                    <span class="pdv-expand-ico is-desc"><i class='bx bxs-discount'></i></span>
                    <span>Desconto</span>
                </button>
                <button type="button" class="pdv-expand-item<?= $podeSalvarVendaNova ? '' : ' is-disabled-action' ?>" data-pdv-fab-action="salvar" id="pdvTrayBtnSalvar"<?= $podeSalvarVendaNova ? '' : ' disabled aria-disabled="true" title="Sem permissão para salvar vendas"' ?>>
                    <span class="pdv-expand-ico is-salvar"><i class='bx bx-save'></i></span>
                    <span>Salvar Aberta</span>
                </button>
                <button type="button" class="pdv-expand-item" data-pdv-fab-action="limpar">
                    <span class="pdv-expand-ico is-limpar"><i class='bx bx-refresh'></i></span>
                    <span>Limpar Caixa</span>
                </button>
                <button type="button" class="pdv-expand-item" data-pdv-fab-action="cliente">
                    <span class="pdv-expand-ico is-cli"><i class='bx bx-user'></i></span>
                    <span>Cliente</span>
                </button>
                <button type="button" class="pdv-expand-item" data-pdv-fab-action="recentes">
                    <span class="pdv-expand-ico is-rec"><i class='bx bx-history'></i></span>
                    <span>Recentes</span>
                </button>
                <button type="button" class="pdv-expand-item" data-pdv-fab-action="config">
                    <span class="pdv-expand-ico is-cfg"><i class='bx bx-printer'></i></span>
                    <span>Impressão</span>
                </button>
            </div>
        </div>
        <div class="pdv-bottom-bar-inner" id="pdvMobileTotalBar">
            <div class="pdv-dock-total-info">
                <div class="pdv-dock-meta">
                    <span><strong id="pdvDockItens">0</strong> itens • <strong id="pdvDockVolumes">0</strong> vol</span>
                    <span class="pdv-dock-desc" id="pdvDockDesc"></span>
                </div>
                <strong class="pdv-dock-total" id="pdvDockTotal">R$ 0,00</strong>
            </div>
            <div class="pdv-dock-actions">
                <button type="button" class="button btn btn-success pdv-dock-faturar<?= $podeExecutarVendaNova ? '' : ' is-disabled-action' ?>" id="pdvMobileBtnFaturar"<?= $podeExecutarVendaNova ? '' : ' disabled aria-disabled="true" title="Sem permissão para faturar vendas"' ?>>
                    <span class="button__icon"><i class='bx bx-dollar-circle'></i></span>
                    <span class="button__text2">Faturar</span>
                </button>
                <button type="button" class="pdv-dock-more" id="pdvFabToggle" aria-expanded="false" aria-controls="pdvFabTray" title="Mais ações" aria-label="Mais ações">
                    <i class='bx bx-grid-alt'></i>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Atalhos de Teclado -->
<div id="modal-pdv-atalhos" class="modal hide fade pdv-modal" tabindex="-1" role="dialog" aria-labelledby="pdvAtalhosTitulo" aria-hidden="true">
    <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
        <h3 id="pdvAtalhosTitulo"><i class='far fa-keyboard'></i> Atalhos de Teclado</h3>
    </div>
    <div class="modal-body pdv-modal-body-pad">
        <div class="pdv-shortcuts-modal-grid">
            <div class="pdv-sc-row"><kbd>F2</kbd><span>Limpar caixa e nova venda</span></div>
            <div class="pdv-sc-row"><kbd>F3</kbd><span>Faturar e receber venda</span></div>
            <div class="pdv-sc-row"><kbd>F4</kbd><span>Buscar produto</span></div>
            <div class="pdv-sc-row"><kbd>F6</kbd><span>Trocar cliente</span></div>
            <div class="pdv-sc-row"><kbd>F7</kbd><span>Alterar quantidade do item</span></div>
            <div class="pdv-sc-row"><kbd>F8</kbd><span>Desconto no item selecionado</span></div>
            <div class="pdv-sc-row"><kbd>F9</kbd><span>Salvar venda em aberto</span></div>
            <div class="pdv-sc-row"><kbd>F10</kbd><span>Abrir últimas vendas</span></div>
            <div class="pdv-sc-row"><kbd>Esc</kbd><span>Fechar painel ou cancelar</span></div>
            <div class="pdv-sc-row"><kbd>2*termo</kbd><span>Multiplicar quantidade na busca</span></div>
        </div>
    </div>
    <div class="modal-footer pdv-modal-footer-end">
        <button type="button" class="button btn btn-inverse pdv-modal-btn" data-dismiss="modal" aria-hidden="true">
            <span class="button__icon"><i class='bx bx-x'></i></span>
            <span class="button__text2">Fechar</span>
        </button>
    </div>
</div>

<!-- Modal Salvar Venda sem Faturar -->
<div id="modal-pdv-salvar-aberta" class="modal hide fade pdv-modal" tabindex="-1" role="dialog" aria-labelledby="pdvSalvarTitulo" aria-hidden="true">
    <form id="formPdvSalvarAberta" class="pdv-modal-form">
        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
            <h3 id="pdvSalvarTitulo"><i class='bx bx-save'></i> Salvar venda sem faturar</h3>
        </div>
        <div class="modal-body pdv-modal-body-pad">
            <p class="pdv-modal-lead">Escolha como deseja registrar este atendimento antes de limpar o caixa:</p>
            <div class="pdv-status-choices" id="pdvStatusChoices">
                <label class="pdv-status-option is-active">
                    <input type="radio" name="pdvSalvarStatus" value="Aberto" checked />
                    <div class="pdv-status-opt-title"><i class='bx bx-box'></i> Aberto</div>
                    <div class="pdv-status-opt-desc">Reserva os produtos no estoque para faturar depois.</div>
                </label>
                <label class="pdv-status-option">
                    <input type="radio" name="pdvSalvarStatus" value="Orçamento" />
                    <div class="pdv-status-opt-title"><i class='bx bx-file'></i> Orçamento</div>
                    <div class="pdv-status-opt-desc">Salva como cotação para o cliente selecionado.</div>
                </label>
            </div>
            <div class="pdv-field-group">
                <label for="pdvSalvarObs" class="pdv-field-label">Observações</label>
                <textarea id="pdvSalvarObs" rows="2" class="pdv-textarea" placeholder="Anotação interna ou detalhe do pedido..."></textarea>
            </div>
        </div>
        <div class="modal-footer pdv-modal-footer-end">
            <button type="button" class="button btn btn-inverse pdv-modal-btn" data-dismiss="modal" aria-hidden="true">
                <span class="button__icon"><i class='bx bx-x'></i></span>
                <span class="button__text2">Cancelar</span>
            </button>
            <button type="submit" class="button btn btn-primary pdv-modal-btn" id="pdvBtnConfirmarSalvarAberta">
                <span class="button__icon"><i class='bx bx-check'></i></span>
                <span class="button__text2">Salvar venda</span>
            </button>
        </div>
    </form>
</div>

<!-- Modal Desconto do Item -->
<div id="modal-pdv-desconto-item" class="modal hide fade pdv-modal" tabindex="-1" role="dialog" aria-labelledby="pdvDescTitulo" aria-hidden="true">
    <form id="formPdvDescontoItem" class="pdv-modal-form">
        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
            <h3 id="pdvDescTitulo"><i class="bx bxs-discount"></i> Desconto no Item</h3>
        </div>
        <div class="modal-body pdv-modal-body-pad">
            <input type="hidden" id="pdvDescIdx" value="-1" />
            <input type="hidden" id="pdvDescBruto" value="0" />
            <p class="pdv-modal-kv"><strong>Item:</strong> <span id="pdvDescNome">—</span></p>
            <p class="pdv-modal-kv is-last"><strong>Valor bruto:</strong> <span id="pdvDescBrutoTxt">R$ 0,00</span></p>
            <div class="pdv-desc-grid">
                <div>
                    <label for="pdvDescTipo" class="pdv-field-label">Tipo</label>
                    <select id="pdvDescTipo" class="pdv-select">
                        <option value="real">R$</option>
                        <option value="porcento">%</option>
                    </select>
                </div>
                <div>
                    <label for="pdvDescValor" class="pdv-field-label">Desconto</label>
                    <input type="text" id="pdvDescValor" class="pdv-input" placeholder="0,00" inputmode="numeric" />
                </div>
            </div>
            <div class="pdv-desc-limit-hint is-hidden" id="pdvDescLimitHint"></div>
            <div class="desc-item-preview-box">
                <strong>Novo subtotal:</strong> <span id="pdvDescPreview">R$ 0,00</span>
            </div>
        </div>
        <div class="modal-footer pdv-modal-footer-split">
            <button type="button" class="button btn btn-warning pdv-modal-btn" id="pdvBtnRemoverDescItem">
                <span class="button__icon"><i class='bx bx-undo'></i></span>
                <span class="button__text2">Remover</span>
            </button>
            <div class="pdv-modal-footer-group">
                <button type="button" class="button btn btn-inverse pdv-modal-btn" data-dismiss="modal" aria-hidden="true">
                    <span class="button__icon"><i class='bx bx-x'></i></span>
                    <span class="button__text2">Cancelar</span>
                </button>
                <button type="submit" class="button btn btn-primary pdv-modal-btn">
                    <span class="button__icon"><i class='bx bx-check'></i></span>
                    <span class="button__text2">Aplicar</span>
                </button>
            </div>
        </div>
    </form>
</div>

<!-- Modal Desconto Global da Venda -->
<div id="modal-pdv-desconto-global" class="modal hide fade pdv-modal" tabindex="-1" role="dialog" aria-labelledby="pdvDescGlobTitulo" aria-hidden="true">
    <form id="formPdvDescontoGlobal" class="pdv-modal-form">
        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
            <h3 id="pdvDescGlobTitulo"><i class="bx bxs-discount"></i> Desconto na Venda</h3>
        </div>
        <div class="modal-body pdv-modal-body-pad">
            <p class="pdv-modal-kv is-last"><strong>Subtotal dos itens:</strong> <span id="pdvDescGlobBrutoTxt">R$ 0,00</span></p>
            <div class="pdv-desc-grid">
                <div>
                    <label for="pdvDescGlobTipo" class="pdv-field-label">Tipo</label>
                    <select id="pdvDescGlobTipo" class="pdv-select">
                        <option value="real">R$</option>
                        <option value="porcento">%</option>
                    </select>
                </div>
                <div>
                    <label for="pdvDescGlobValor" class="pdv-field-label">Desconto</label>
                    <input type="text" id="pdvDescGlobValor" class="pdv-input" placeholder="0,00" inputmode="numeric" />
                </div>
            </div>
            <div class="pdv-desc-limit-hint is-hidden" id="pdvDescGlobLimitHint"></div>
            <div class="desc-item-preview-box">
                <strong>Total com desconto:</strong> <span id="pdvDescGlobPreview">R$ 0,00</span>
            </div>
        </div>
        <div class="modal-footer pdv-modal-footer-split">
            <button type="button" class="button btn btn-warning pdv-modal-btn" id="pdvBtnRemoverDescGlobal">
                <span class="button__icon"><i class='bx bx-undo'></i></span>
                <span class="button__text2">Remover</span>
            </button>
            <div class="pdv-modal-footer-group">
                <button type="button" class="button btn btn-inverse pdv-modal-btn" data-dismiss="modal" aria-hidden="true">
                    <span class="button__icon"><i class='bx bx-x'></i></span>
                    <span class="button__text2">Cancelar</span>
                </button>
                <button type="submit" class="button btn btn-primary pdv-modal-btn">
                    <span class="button__icon"><i class='bx bx-check'></i></span>
                    <span class="button__text2">Aplicar</span>
                </button>
            </div>
        </div>
    </form>
</div>

<!-- Modal Leitor de Código de Barras pela Câmera -->
<div id="modal-pdv-scanner" class="modal hide fade pdv-modal" tabindex="-1" role="dialog" aria-labelledby="pdvScanTitulo" aria-hidden="true">
    <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
        <h3 id="pdvScanTitulo"><i class='bx bx-barcode-reader'></i> Leitor pela Câmera</h3>
    </div>
    <div class="modal-body pdv-modal-body-pad">
        <div class="pdv-scan-stage" id="pdvScanStage">
            <video id="pdvScanVideo" playsinline muted autoplay></video>
            <div class="pdv-scan-reticle" aria-hidden="true">
                <div class="pdv-scan-laser"></div>
            </div>
        </div>
        <div class="pdv-scan-status" id="pdvScanStatus">Iniciando câmera...</div>
        <div class="pdv-scan-controls">
            <button type="button" class="button btn btn-inverse pdv-modal-btn" id="pdvScanSwitchBtn">
                <span class="button__icon"><i class='bx bx-refresh'></i></span>
                <span class="button__text2">Alternar câmera</span>
            </button>
            <button type="button" class="button btn btn-warning pdv-modal-btn is-hidden" id="pdvScanTorchBtn">
                <span class="button__icon"><i class='bx bx-bulb'></i></span>
                <span class="button__text2">Lanterna</span>
            </button>
        </div>
        <div class="pdv-scan-manual-wrap" id="pdvScanManualWrap">
            <label for="pdvScanManualInput" class="pdv-field-label">Digitar ou colar código manualmente</label>
            <div class="pdv-scan-manual-row">
                <input type="text" id="pdvScanManualInput" class="pdv-input" placeholder="EAN / código de barras..." autocomplete="off" />
                <button type="button" class="button btn btn-success pdv-modal-btn" id="pdvScanManualBtn">
                    <span class="button__icon"><i class='bx bx-search'></i></span>
                    <span class="button__text2">Buscar</span>
                </button>
            </div>
        </div>
    </div>
    <div class="modal-footer pdv-modal-footer-end">
        <button type="button" class="button btn btn-inverse pdv-modal-btn" data-dismiss="modal" aria-hidden="true">
            <span class="button__icon"><i class='bx bx-x'></i></span>
            <span class="button__text2">Fechar</span>
        </button>
    </div>
</div>

<!-- Modal Preferências de Impressão -->
<div id="modal-pdv-config" class="modal hide fade pdv-modal" tabindex="-1" role="dialog" aria-labelledby="pdvCfgTitulo" aria-hidden="true">
    <form id="formPdvConfig" class="pdv-modal-form">
        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
            <h3 id="pdvCfgTitulo"><i class='bx bx-printer'></i> Preferências de Impressão</h3>
        </div>
        <div class="modal-body pdv-modal-body-pad">
            <label class="pdv-switch-row" for="pdvCfgAutoPrint">
                <div class="pdv-switch-info">
                    <strong>Imprimir automaticamente ao finalizar</strong>
                    <span>Envia o comprovante para impressão assim que a venda for concluída.</span>
                </div>
                <span class="pdv-switch">
                    <input type="checkbox" id="pdvCfgAutoPrint" />
                    <span class="pdv-switch-slider"></span>
                </span>
            </label>

            <div class="pdv-field-group">
                <div class="pdv-field-label is-caps">Formato padrão</div>
                <div class="pdv-status-choices" id="pdvCfgFormatChoices">
                    <label class="pdv-status-option is-active">
                        <input type="radio" name="pdvCfgFormat" value="80mm" checked />
                        <div class="pdv-status-opt-title"><i class='bx bx-receipt'></i> Cupom 80mm</div>
                        <div class="pdv-status-opt-desc">Impressora térmica ou cupom não fiscal.</div>
                    </label>
                    <label class="pdv-status-option">
                        <input type="radio" name="pdvCfgFormat" value="a4" />
                        <div class="pdv-status-opt-title"><i class='bx bx-file'></i> Papel A4</div>
                        <div class="pdv-status-opt-desc">Folha A4 detalhada da venda.</div>
                    </label>
                </div>
            </div>
        </div>
        <div class="modal-footer pdv-modal-footer-end">
            <button type="button" class="button btn btn-inverse pdv-modal-btn" data-dismiss="modal" aria-hidden="true">
                <span class="button__icon"><i class='bx bx-x'></i></span>
                <span class="button__text2">Cancelar</span>
            </button>
            <button type="submit" class="button btn btn-primary pdv-modal-btn" id="pdvBtnSalvarConfig">
                <span class="button__icon"><i class='bx bx-check'></i></span>
                <span class="button__text2">Salvar preferências</span>
            </button>
        </div>
    </form>
</div>

<!-- Modal Instalar Aplicativo -->
<div id="modal-pdv-instalar" class="modal hide fade pdv-modal" tabindex="-1" role="dialog" aria-labelledby="pdvInstalarTitulo" aria-hidden="true">
    <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
        <h3 id="pdvInstalarTitulo"><i class='bx bx-store-alt'></i> Instalar Frente de Caixa</h3>
    </div>
    <div class="modal-body pdv-modal-body-pad">
        <div class="pdv-install-preview">
            <img src="<?= base_url('assets/img/pdv-icon-192.png?v=' . $pdvIconVer) ?>" alt="Ícone Frente de Caixa" class="pdv-install-preview-icon" />
            <div class="pdv-install-preview-info">
                <strong>Frente de Caixa</strong>
                <span>Adicione o atalho direto na área de trabalho ou tela inicial para abrir em janela própria.</span>
            </div>
        </div>
        <div class="pdv-install-https-note" id="pdvInstallHttpsNote" style="display:none;">
            <i class='bx bx-shield-quarter'></i>
            <span>A instalação automática fica disponível quando o sistema é acessado via <strong>HTTPS</strong>. Você ainda pode criar o atalho pelo menu do navegador:</span>
        </div>
        <div class="pdv-install-steps">
            <div class="pdv-install-step">
                <i class='bx bxl-android'></i>
                <div>
                    <strong>Android</strong>
                    <span>Toque no menu <strong>⋮</strong> do Chrome ou Edge e escolha <strong>Instalar aplicativo</strong> ou <strong>Adicionar à tela inicial</strong>.</span>
                </div>
            </div>
            <div class="pdv-install-step">
                <i class='bx bxl-apple'></i>
                <div>
                    <strong>iPhone e iPad</strong>
                    <span>Toque em <strong>Compartilhar</strong> no Safari e selecione <strong>Adicionar à Tela de Início</strong>.</span>
                </div>
            </div>
            <div class="pdv-install-step">
                <i class='bx bx-desktop'></i>
                <div>
                    <strong>Computador</strong>
                    <span>Clique no ícone de instalação na barra de endereços do Chrome ou Edge.</span>
                </div>
            </div>
        </div>
    </div>
    <div class="modal-footer pdv-modal-footer-end">
        <button type="button" class="button btn btn-inverse pdv-modal-btn" data-dismiss="modal" aria-hidden="true">
            <span class="button__icon"><i class='bx bx-x'></i></span>
            <span class="button__text2">Fechar</span>
        </button>
    </div>
</div>

<!-- Modal Venda Concluída -->
<div id="modal-pdv-sucesso" class="modal hide fade pdv-modal" tabindex="-1" role="dialog" aria-labelledby="pdvSucessoTitulo" aria-hidden="true">
    <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
        <h3 id="pdvSucessoTitulo"><i class='bx bx-check-circle is-ok'></i> <span id="pdvSucessoTituloTxt">Venda Concluída</span></h3>
    </div>
    <div class="modal-body pdv-modal-body-pad">
        <div class="pdv-suc-hero">
            <div class="pdv-suc-hero-icon"><i class='bx bx-check'></i></div>
            <div class="pdv-suc-hero-text">
                <div class="pdv-suc-hero-title" id="pdvSucHeroTitle">Venda <strong id="pdvSucVendaId">#0</strong> registrada com sucesso</div>
                <div class="pdv-suc-hero-sub"><i class='bx bx-user'></i> Cliente: <strong id="pdvSucCliente">—</strong></div>
                <div class="pdv-suc-auto-badge" id="pdvSucAutoPrintNotice" style="display:none;">
                    <i class='bx bx-printer'></i> Impressão automática: <span id="pdvSucAutoPrintFmt">Cupom 80mm</span>
                </div>
            </div>
        </div>

        <div class="pdv-sucesso-resumo">
            <div class="pdv-sucesso-box">
                <small id="pdvSucLiquidoLbl">Total Líquido</small>
                <strong id="pdvSucLiquido">R$ 0,00</strong>
            </div>
            <div class="pdv-sucesso-box">
                <small>Valor Pago</small>
                <strong id="pdvSucPago">R$ 0,00</strong>
            </div>
            <div class="pdv-sucesso-box is-troco" id="pdvSucTrocoBox" style="display:none;">
                <small>Troco a Devolver</small>
                <strong id="pdvSucTroco">R$ 0,00</strong>
            </div>
            <div class="pdv-sucesso-box is-pendente" id="pdvSucPendBox" style="display:none;">
                <small>Saldo Pendente</small>
                <strong id="pdvSucPend">R$ 0,00</strong>
            </div>
            <div class="pdv-sucesso-box is-credito" id="pdvSucCreditoBox" style="display:none;">
                <small>Crédito Utilizado</small>
                <strong id="pdvSucCredito">R$ 0,00</strong>
            </div>
        </div>

        <div class="pdv-suc-actions-label">Comprovantes e envio • <span id="pdvSucPrefLabel">Padrão: Cupom 80mm</span></div>
        <div class="pdv-suc-actions-grid">
            <a href="#" target="_blank" class="button btn btn-info pdv-suc-btn" id="pdvSucCupom">
                <span class="button__icon"><i class='bx bx-receipt'></i></span>
                <span class="button__text2">Cupom 80mm</span>
            </a>
            <a href="#" target="_blank" class="button btn btn-inverse pdv-suc-btn" id="pdvSucA4">
                <span class="button__icon"><i class='bx bx-printer'></i></span>
                <span class="button__text2">Papel A4</span>
            </a>
            <button type="button" class="button btn btn-success pdv-suc-btn" id="pdvSucWhatsapp" data-venda-id="0">
                <span class="button__icon"><i class='bx bxl-whatsapp'></i></span>
                <span class="button__text2">WhatsApp / Link</span>
            </button>
            <a href="#" class="button btn btn-primary pdv-suc-btn is-view-btn" id="pdvSucVer">
                <span class="button__icon"><i class='bx bx-show'></i></span>
                <span class="button__text2">Ver Venda</span>
            </a>
        </div>
    </div>
    <div class="modal-footer pdv-suc-footer">
        <button type="button" class="button btn btn-inverse pdv-modal-btn" data-dismiss="modal" aria-hidden="true">
            <span class="button__icon"><i class='bx bx-x'></i></span>
            <span class="button__text2">Fechar</span>
        </button>
        <button type="button" class="button btn btn-success pdv-modal-btn" id="pdvSucNovaBtn">
            <span class="button__icon"><i class='bx bx-plus-circle'></i></span>
            <span class="button__text2">Nova Venda</span>
        </button>
    </div>
</div>

<iframe id="pdvAutoPrintFrame" title="Impressão automática PDV" style="position:fixed;width:0;height:0;border:0;opacity:0;pointer-events:none;" aria-hidden="true"></iframe>

<!-- Modal Últimas Vendas (tabela desktop + cards mobile) -->
<div id="modal-pdv-recentes" class="modal hide fade pdv-modal" tabindex="-1" role="dialog" aria-labelledby="pdvRecTitulo" aria-hidden="true">
    <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
        <h3 id="pdvRecTitulo"><i class='bx bx-history'></i> Últimas Vendas</h3>
    </div>
    <div class="modal-body pdv-modal-body-rec">
        <div class="table-responsive pdv-rec-desktop">
            <table class="table table-bordered pdv-rec-table">
                <thead>
                    <tr>
                        <th>Nº</th>
                        <th>Cliente</th>
                        <th>Status</th>
                        <th style="text-align:right;">Total</th>
                        <th style="text-align:center;">Ações</th>
                    </tr>
                </thead>
                <tbody id="pdvRecentesBody">
                    <tr><td colspan="5" style="text-align:center;">Carregando...</td></tr>
                </tbody>
            </table>
        </div>
        <div class="pdv-rec-mobile" id="pdvRecentesMobile"></div>
    </div>
    <div class="modal-footer pdv-modal-footer-end">
        <button type="button" class="button btn btn-inverse pdv-modal-btn" data-dismiss="modal" aria-hidden="true">
            <span class="button__icon"><i class='bx bx-x'></i></span>
            <span class="button__text2">Fechar</span>
        </button>
    </div>
</div>

<!-- Modal Controle de Caixa por Turno (Zero-Scroll + Conferência Cega) -->
<div id="pdvModalCaixa" class="modal hide fade pdv-modal pdv-caixa-modal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
        <h3><i class='bx bx-wallet-alt'></i> <span id="pdvCxModalTitle">Controle de Caixa</span></h3>
    </div>
    <div class="modal-body pdv-cx-body">
        <!-- Estado: Fechado (Abrir turno) -->
        <div id="pdvCxPaneAbrir">
            <div class="pdv-cx-card">
                <div class="pdv-cx-info">
                    <i class="bx bx-info-circle"></i>
                    <span>Informe o fundo de troco inicial da gaveta para iniciar o turno.</span>
                </div>
                <div class="pdv-cx-grid">
                    <div class="pdv-cx-field">
                        <label for="pdvCxFundo">Fundo de Troco</label>
                        <input type="text" id="pdvCxFundo" class="money" data-money-input="1" data-allow-zero="1" inputmode="numeric" value="0,00" />
                    </div>
                    <div class="pdv-cx-field">
                        <label for="pdvCxConta">Carteira / Gaveta</label>
                        <select id="pdvCxConta">
                            <?php foreach (($contasAtivas ?? []) as $ctPdv) : ?>
                                <option value="<?= (int) $ctPdv['id'] ?>" <?= ($ctPdv['tipo'] ?? '') === 'caixa' ? 'selected' : '' ?>><?= htmlspecialchars((string) $ctPdv['nome'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="pdv-cx-field is-full">
                        <label for="pdvCxObsAbrir">Observação</label>
                        <input type="text" id="pdvCxObsAbrir" placeholder="Opcional" />
                    </div>
                </div>
            </div>
        </div>

        <!-- Estado: Aberto (Abas Sangria/Suprimento e Fechamento Cego) -->
        <div id="pdvCxPaneAberto" style="display:none;">
            <div class="pdv-cx-tabs">
                <button type="button" class="pdv-cx-tab is-active" data-cx-tab="mov">
                    <i class="bx bx-transfer-alt"></i> Sangria / Suprimento
                </button>
                <button type="button" class="pdv-cx-tab" data-cx-tab="fechar">
                    <i class="bx bx-lock-alt"></i> Fechar Caixa
                </button>
            </div>

            <div class="pdv-cx-subpane is-active" data-cx-pane="mov">
                <div class="pdv-cx-card">
                    <div class="pdv-cx-summary" id="pdvCxOpenSummary"></div>
                    <div class="pdv-cx-grid">
                        <div class="pdv-cx-field">
                            <label for="pdvCxMovTipo">Tipo</label>
                            <select id="pdvCxMovTipo">
                                <option value="sangria">Sangria — Retirada</option>
                                <option value="suprimento">Suprimento — Reforço</option>
                            </select>
                        </div>
                        <div class="pdv-cx-field">
                            <label for="pdvCxMovValor">Valor *</label>
                            <input type="text" id="pdvCxMovValor" class="money" data-money-input="1" inputmode="numeric" placeholder="0,00" />
                        </div>
                        <div class="pdv-cx-field">
                            <label for="pdvCxMovForma">Forma</label>
                            <select id="pdvCxMovForma">
                                <option value="Dinheiro">Dinheiro</option>
                                <option value="PIX">PIX</option>
                            </select>
                        </div>
                        <div class="pdv-cx-field">
                            <label for="pdvCxMovMotivo">Motivo obrigatório *</label>
                            <input type="text" id="pdvCxMovMotivo" placeholder="Ex.: Pagamento motoboy, reforço troco" />
                        </div>
                    </div>
                </div>
                <div class="pdv-cx-card" id="pdvCxMovHistCard" style="margin-top:10px;">
                    <div class="pdv-cx-sec-title">Movimentações do turno</div>
                    <div id="pdvCxMovList" class="pdv-cx-mov-list"></div>
                </div>
            </div>

            <div class="pdv-cx-subpane" data-cx-pane="fechar">
                <div class="pdv-cx-card">
                    <div class="pdv-cx-info is-warn">
                        <i class="bx bx-hide"></i>
                        <span>Conferência cega: informe o valor contado por forma de pagamento. O saldo esperado será revelado ao confirmar o fechamento.</span>
                    </div>
                    <div class="pdv-cx-grid">
                        <div class="pdv-cx-field"><label for="pdvCntDinheiro">Dinheiro contado</label><input type="text" id="pdvCntDinheiro" class="money" data-money-input="1" data-allow-zero="1" inputmode="numeric" value="0,00" /></div>
                        <div class="pdv-cx-field"><label for="pdvCntPix">PIX contado</label><input type="text" id="pdvCntPix" class="money" data-money-input="1" data-allow-zero="1" inputmode="numeric" value="0,00" /></div>
                        <div class="pdv-cx-field"><label for="pdvCntDebito">Débito contado</label><input type="text" id="pdvCntDebito" class="money" data-money-input="1" data-allow-zero="1" inputmode="numeric" value="0,00" /></div>
                        <div class="pdv-cx-field"><label for="pdvCntCredito">Crédito contado</label><input type="text" id="pdvCntCredito" class="money" data-money-input="1" data-allow-zero="1" inputmode="numeric" value="0,00" /></div>
                        <div class="pdv-cx-field"><label for="pdvCntOutros">Outros</label><input type="text" id="pdvCntOutros" class="money" data-money-input="1" data-allow-zero="1" inputmode="numeric" value="0,00" /></div>
                        <div class="pdv-cx-field"><label for="pdvCxObsFechar">Observação</label><input type="text" id="pdvCxObsFechar" placeholder="Opcional" /></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Estado: Resultado pós-fechamento cego -->
        <div id="pdvCxPaneResultado" style="display:none;">
            <div class="pdv-cx-card" id="pdvCxResultContent"></div>
        </div>
    </div>
    <div class="modal-footer pdv-cx-footer">
        <button type="button" class="button btn btn-inverse pdv-modal-btn" data-dismiss="modal">
            <span class="button__icon"><i class='bx bx-x'></i></span>
            <span class="button__text2">Fechar</span>
        </button>
        <button type="button" class="button btn btn-success pdv-modal-btn" id="pdvCxBtnAbrir">
            <span class="button__icon"><i class='bx bx-lock-open-alt'></i></span>
            <span class="button__text2">Abrir Caixa</span>
        </button>
        <button type="button" class="button btn btn-primary pdv-modal-btn" id="pdvCxBtnMov" style="display:none;">
            <span class="button__icon"><i class='bx bx-check'></i></span>
            <span class="button__text2">Registrar</span>
        </button>
        <button type="button" class="button btn btn-danger pdv-modal-btn" id="pdvCxBtnFechar" style="display:none;">
            <span class="button__icon"><i class='bx bx-lock-alt'></i></span>
            <span class="button__text2">Confirmar Fechamento</span>
        </button>
        <a href="#" target="_blank" class="button btn btn-info pdv-modal-btn" id="pdvCxBtnComp" style="display:none;">
            <span class="button__icon"><i class='bx bx-printer'></i></span>
            <span class="button__text2">Comprovante</span>
        </a>
    </div>
</div>

<?php
$fat = [
    'modo' => 'pdv',
    'tipo' => 'venda',
    'id' => 0,
    'id_field' => 'vendas_id',
    'titulo' => 'Faturar Venda — Frente de Caixa',
    'descricao' => 'Venda PDV',
    'cliente' => $consumidorFinal['nome'],
    'clientes_id' => $consumidorFinal['id'],
    'total' => 0,
    'tipo_desconto' => 'real',
    'desconto' => 0,
    'url_faturar' => site_url('pdv/finalizar'),
    'url_dados' => '',
];
$this->load->view('faturamento/modal_faturar', ['fat' => $fat]);
$this->load->view('clientes/partials/modal_cadastro_rapido');
$this->load->view('vendas/partials/modal_whatsapp_pedido');
?>

<script>
window.MAPOS_PDV_CONFIG = {
    urlBuscarProdutos: <?= json_encode(site_url('pdv/buscarProdutos')) ?>,
    urlBuscarClientes: <?= json_encode(site_url('clientes/buscarParaModal')) ?>,
    urlUltimosClientes: <?= json_encode(site_url('pdv/ultimosClientes')) ?>,
    urlFinalizar: <?= json_encode(site_url('pdv/finalizar')) ?>,
    urlSalvarAberta: <?= json_encode(site_url('pdv/salvarAberta')) ?>,
    urlCarregarVenda: <?= json_encode(site_url('pdv/carregarVenda')) ?>,
    urlExcluirVenda: <?= json_encode(site_url('pdv/excluirVenda')) ?>,
    urlUltimasVendas: <?= json_encode(site_url('pdv/ultimasVendas')) ?>,
    urlSalvarConfig: <?= json_encode(site_url('pdv/salvarConfig')) ?>,
    urlCaixaStatus: <?= json_encode(site_url('pdv/caixaStatus')) ?>,
    urlAbrirCaixa: <?= json_encode(site_url('pdv/abrirCaixa')) ?>,
    urlMovimentarCaixa: <?= json_encode(site_url('pdv/movimentarCaixa')) ?>,
    urlFecharCaixa: <?= json_encode(site_url('pdv/fecharCaixa')) ?>,
    caixaAberto: <?= json_encode($caixaAberto ?? null) ?>,
    exigirCaixaAberto: <?= json_encode(! empty($exigirCaixaAberto)) ?>,
    urlSw: <?= json_encode(base_url('pdv-sw.js')) ?>,
    urlBarcodeFallback: <?= json_encode(base_url('assets/js/zxing-browser.min.js?v=' . $zxingVer)) ?>,
    swScope: <?= json_encode(base_url()) ?>,
    prefs: <?= json_encode($pdvPrefs ?? ['auto_print' => false, 'print_format' => '80mm']) ?>,
    consumidorFinal: <?= json_encode($consumidorFinal) ?>,
    controlEstoque: <?= json_encode((bool) $controlEstoque) ?>,
    podeVender: <?= json_encode((bool) $podeVender) ?>,
    podeEditar: <?= json_encode((bool) $podeEditar) ?>,
    podeExcluir: <?= json_encode((bool) $podeExcluir) ?>,
    podeFaturar: <?= json_encode((bool) $podeFaturar) ?>,
    podeDesconto: <?= json_encode((bool) $podeDesconto) ?>,
    maxDescontoPct: <?= json_encode($maxDescontoPct) ?>,
    usuarioId: <?= json_encode($usuarioId) ?>
};
</script>
<script src="<?= base_url('assets/js/pdv.js?v=' . $pdvJsVer) ?>"></script>
