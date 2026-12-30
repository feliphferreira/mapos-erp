<?php
$temaCfg = $cfg['tema_vitrine'] ?? 'light';
$htmlTemaClass = $temaCfg === 'dark' ? 'vit-theme-dark' : '';
$estiloCardClass = 'vit-style-' . ($cfg['estilo_card'] ?? 'modern');
$whatsClean = preg_replace('/\D+/', '', (string) ($cfg['whatsapp_numero'] ?? ''));
if (strlen($whatsClean) === 10 || strlen($whatsClean) === 11) {
    $whatsClean = '55' . $whatsClean;
}
$cssVer = @filemtime(FCPATH . 'assets/css/vitrine-loja.css') ?: '1';
$jsVer = @filemtime(FCPATH . 'assets/js/vitrine-loja.js') ?: '1';
$mshCssVer = @filemtime(FCPATH . 'assets/css/mapos-scroll-hint.css') ?: '1';
$mshJsVer = @filemtime(FCPATH . 'assets/js/mapos-scroll-hint.js') ?: '1';
$mostrarPrecoCfg = isset($mostrar_preco) ? (bool) $mostrar_preco : ! empty($cfg['mostrar_preco']);
$mostrarEstoqueCfg = isset($mostrar_estoque) ? (bool) $mostrar_estoque : ! empty($cfg['mostrar_estoque_qtd']);
$menusHeaderList = is_array($menus_header ?? null) ? $menus_header : [];
$menusFooterList = is_array($menus_footer ?? null) ? $menus_footer : [];
$curContentView = (string) ($content_view ?? '');
$curFiltroTipo = (string) ($filtro_tipo ?? 'todos');
$curFiltroCat = (string) ($filtro_cat ?? '');
$curPaginaSlug = (string) ($pagina_slug_atual ?? '');
$menuIsActive = static function (array $m) use ($curContentView, $curFiltroTipo, $curFiltroCat, $curPaginaSlug): bool {
    $mk = (string) ($m['match_key'] ?? '');
    $mv = (string) ($m['match_val'] ?? '');
    if ($mk === 'inicio') {
        return $curContentView === 'loja/index';
    }
    if ($mk === 'catalogo') {
        return $curContentView === 'loja/produtos' || $curContentView === 'loja/produto';
    }
    if ($mk === 'servicos') {
        return $curContentView === 'loja/servicos' || $curContentView === 'loja/servico';
    }
    if ($mk === 'contato') {
        return $curContentView === 'loja/contato';
    }
    if ($mk === 'pagina') {
        return $curContentView === 'loja/pagina' && $mv !== '' && $curPaginaSlug === $mv;
    }
    if ($mk === 'categoria') {
        return $curContentView === 'loja/index' && $mv !== '' && $curFiltroCat === $mv;
    }

    return false;
};
?>
<!DOCTYPE html>
<html lang="pt-BR" class="<?= $htmlTemaClass ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') ?></title>
    <?php if (! empty($og_description)) : ?>
        <meta name="description" content="<?= htmlspecialchars((string) $og_description, ENT_QUOTES, 'UTF-8') ?>">
        <meta property="og:description" content="<?= htmlspecialchars((string) $og_description, ENT_QUOTES, 'UTF-8') ?>">
    <?php endif; ?>
    <meta property="og:title" content="<?= htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:type" content="website">
    <?php if (! empty($canonical_url)) : ?>
        <link rel="canonical" href="<?= htmlspecialchars((string) $canonical_url, ENT_QUOTES, 'UTF-8') ?>">
    <?php endif; ?>
    <?php if (! empty($og_image)) : ?>
        <meta property="og:image" content="<?= htmlspecialchars((string) $og_image, ENT_QUOTES, 'UTF-8') ?>">
    <?php endif; ?>
    <meta name="csrf-token-name" content="<?= htmlspecialchars($this->security->get_csrf_token_name(), ENT_QUOTES, 'UTF-8') ?>">
    <meta name="csrf-cookie-name" content="<?= htmlspecialchars($this->config->item('csrf_cookie_name'), ENT_QUOTES, 'UTF-8') ?>">
    <meta name="csrf-hash" content="<?= htmlspecialchars($this->security->get_csrf_hash(), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="https://unpkg.com/boxicons@2.1.1/css/boxicons.min.css">
    <link rel="stylesheet" href="<?= base_url('assets/css/mapos-scroll-hint.css?v=' . $mshCssVer) ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/vitrine-loja.css?v=' . $cssVer) ?>">
    <style>
        :root {
            --vit-primary: <?= htmlspecialchars((string) ($cfg['cor_primaria'] ?? '#0f766e'), ENT_QUOTES, 'UTF-8') ?>;
            --vit-secondary: <?= htmlspecialchars((string) ($cfg['cor_secundaria'] ?? '#0f172a'), ENT_QUOTES, 'UTF-8') ?>;
        }
    </style>
    <?php if ($temaCfg === 'auto') : ?>
        <script>
            if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
                document.documentElement.classList.add('vit-theme-dark');
            }
        </script>
    <?php endif; ?>
    <?php if (empty($safe_mode) && ! empty($cfg['custom_css'])) : ?>
        <style id="vitrine-custom-css"><?= $cfg['custom_css'] ?></style>
    <?php endif; ?>
    <?php if (empty($safe_mode) && ! empty($cfg['custom_head_html'])) : ?>
        <?= $cfg['custom_head_html'] ?>
    <?php endif; ?>
</head>
<body class="<?= htmlspecialchars($estiloCardClass, ENT_QUOTES, 'UTF-8') ?>">

    <?php if (! empty($is_admin_logado) && empty($cfg['vitrine_ativa'])) : ?>
        <div class="vit-admin-preview-bar">
            <span>Pré-visualização administrativa: a vitrine está oculta para visitantes.</span>
            <a href="<?= htmlspecialchars($url_painel, ENT_QUOTES, 'UTF-8') ?>">Voltar ao Painel</a>
        </div>
    <?php endif; ?>

    <?php if (! empty($cfg['aviso_topo'])) : ?>
        <div class="vit-top-notice"><?= htmlspecialchars((string) $cfg['aviso_topo'], ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <header class="vit-header">
        <div class="vit-container vit-header-inner">
            <a href="<?= htmlspecialchars($url_home, ENT_QUOTES, 'UTF-8') ?>" class="vit-brand">
                <img src="<?= htmlspecialchars($logo_url, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($cfg['nome_loja'], ENT_QUOTES, 'UTF-8') ?>" class="vit-brand-logo" onerror="this.onerror=null;this.src='<?= htmlspecialchars(base_url('assets/img/logo.png'), ENT_QUOTES, 'UTF-8') ?>';">
                <span class="vit-brand-name"><?= htmlspecialchars($cfg['nome_loja'], ENT_QUOTES, 'UTF-8') ?></span>
            </a>

            <nav class="vit-nav-links" aria-label="Menu principal">
                <?php foreach ($menusHeaderList as $mh) : ?>
                    <a href="<?= htmlspecialchars($mh['href'], ENT_QUOTES, 'UTF-8') ?>"
                       class="<?= $menuIsActive($mh) ? 'is-active' : '' ?>"
                       <?= ! empty($mh['nova_aba']) ? 'target="_blank" rel="noopener"' : '' ?>>
                        <?php if (! empty($mh['icone'])) : ?><i class="bx <?= htmlspecialchars($mh['icone'], ENT_QUOTES, 'UTF-8') ?>"></i><?php endif; ?>
                        <span><?= htmlspecialchars($mh['titulo'], ENT_QUOTES, 'UTF-8') ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>

            <div class="vit-header-actions">
                <?php if (! empty($cfg['habilitar_sacola'])) : ?>
                    <button type="button" class="vit-icon-btn is-primary" id="vitOpenBagBtn">
                        <i class="bx bx-shopping-bag"></i> <span>Sacola</span>
                        <span class="vit-bag-count" id="vitBagCountBadge">0</span>
                    </button>
                <?php endif; ?>
            </div>
        </div>
        <?php if (! empty($menusHeaderList)) : ?>
            <nav class="vit-mobile-nav-strip" aria-label="Menu mobile">
                <?php foreach ($menusHeaderList as $mh) : ?>
                    <a href="<?= htmlspecialchars($mh['href'], ENT_QUOTES, 'UTF-8') ?>"
                       class="vit-mobile-nav-pill <?= $menuIsActive($mh) ? 'is-active' : '' ?>"
                       <?= ! empty($mh['nova_aba']) ? 'target="_blank" rel="noopener"' : '' ?>>
                        <?php if (! empty($mh['icone'])) : ?><i class="bx <?= htmlspecialchars($mh['icone'], ENT_QUOTES, 'UTF-8') ?>"></i><?php endif; ?>
                        <span><?= htmlspecialchars($mh['titulo'], ENT_QUOTES, 'UTF-8') ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>
    </header>

    <main>
        <?php if (! empty($manutencao)) : ?>
            <div class="vit-container" style="padding: 64px 18px; text-align: center;">
                <div style="max-width: 520px; margin: 0 auto; background: var(--vit-surface); border: 1px solid var(--vit-border); border-radius: 16px; padding: 32px 24px;">
                    <i class="bx bx-store" style="font-size: 48px; color: var(--vit-primary);"></i>
                    <h2 style="margin: 10px 0 8px;">Vitrine em Atualização</h2>
                    <p style="color: var(--vit-muted); margin-bottom: 18px;">Estamos atualizando nosso catálogo. Você pode falar diretamente com nossa equipe pelo WhatsApp.</p>
                    <a href="<?= htmlspecialchars($whatsapp_url_geral, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="vit-btn-whats" style="display:inline-flex;">
                        <i class="bx bxl-whatsapp"></i> Chamar no WhatsApp
                    </a>
                </div>
            </div>
        <?php elseif (! empty($content_view)) : ?>
            <?php $this->load->view($content_view); ?>
        <?php endif; ?>
    </main>

    <footer class="vit-footer">
        <div class="vit-container vit-footer-inner">
            <div>
                <strong><?= htmlspecialchars($cfg['nome_loja'], ENT_QUOTES, 'UTF-8') ?></strong>
                <?php if (! empty($cfg['horario_atendimento'])) : ?>
                    <span> • <?= htmlspecialchars($cfg['horario_atendimento'], ENT_QUOTES, 'UTF-8') ?></span>
                <?php endif; ?>
            </div>
            <div class="vit-footer-links">
                <?php if (! empty($menusFooterList)) : ?>
                    <?php foreach ($menusFooterList as $mf) : ?>
                        <a href="<?= htmlspecialchars($mf['href'], ENT_QUOTES, 'UTF-8') ?>" <?= ! empty($mf['nova_aba']) ? 'target="_blank" rel="noopener"' : '' ?>>
                            <?= htmlspecialchars($mf['titulo'], ENT_QUOTES, 'UTF-8') ?>
                        </a>
                    <?php endforeach; ?>
                <?php else : ?>
                    <a href="<?= htmlspecialchars($url_contato, ENT_QUOTES, 'UTF-8') ?>">Contato e Localização</a>
                <?php endif; ?>
            </div>
        </div>
        <?php
        $catalogoPag = Vitrine_model::catalogoFormasPagamento();
        $formasAtivas = array_values(array_intersect(array_keys($catalogoPag), (array) ($cfg['formas_pagamento'] ?? [])));
        $extraPag = trim((string) ($cfg['formas_pagamento_extra'] ?? ''));
        if (! empty($cfg['exibir_formas_pagamento']) && (! empty($formasAtivas) || $extraPag !== '')) :
        ?>
            <div class="vit-container vit-footer-payments">
                <span class="vit-pay-title">Formas de pagamento aceitas:</span>
                <div class="vit-pay-badges">
                    <?php foreach ($formasAtivas as $fk) : ?>
                        <span class="vit-pay-badge"><i class="bx <?= htmlspecialchars($catalogoPag[$fk]['icon'], ENT_QUOTES, 'UTF-8') ?>"></i> <?= htmlspecialchars($catalogoPag[$fk]['label'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endforeach; ?>
                    <?php if ($extraPag !== '') : ?>
                        <span class="vit-pay-extra"><?= htmlspecialchars($extraPag, ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </footer>

    <?php if (! empty($cfg['habilitar_sacola'])) : ?>
        <div class="vit-drawer-backdrop" id="vitBagBackdrop"></div>
        <aside class="vit-drawer" id="vitBagDrawer" aria-label="Sacola de Pedido">
            <div class="vit-drawer-head">
                <strong style="font-size: 16px;"><i class="bx bx-shopping-bag"></i> Minha Sacola</strong>
                <button type="button" class="vit-icon-btn" id="vitCloseBagBtn" style="height:32px; padding:0 10px;">&times;</button>
            </div>
            <div class="vit-drawer-body" id="vitBagBody"></div>
            <div class="vit-drawer-foot">
                <?php if ($mostrarPrecoCfg) : ?>
                    <div style="display:flex; justify-content:space-between; align-items:center; font-size:15px;">
                        <span>Total estimado:</span>
                        <strong id="vitBagTotalTxt" style="color: var(--vit-primary);">R$ 0,00</strong>
                    </div>
                <?php endif; ?>
                <input type="text" id="vitBagNome" placeholder="Seu nome" style="width:100%; height:36px; border-radius:8px; border:1px solid var(--vit-border); background:var(--vit-bg); color:var(--vit-text); padding:0 10px;">
                <input type="text" id="vitBagWhats" placeholder="Seu WhatsApp" style="width:100%; height:36px; border-radius:8px; border:1px solid var(--vit-border); background:var(--vit-bg); color:var(--vit-text); padding:0 10px;">
                <input type="text" id="vitBagObs" placeholder="Observação ou modelo do aparelho" style="width:100%; height:36px; border-radius:8px; border:1px solid var(--vit-border); background:var(--vit-bg); color:var(--vit-text); padding:0 10px;">
                <p class="vit-lgpd-note" style="margin:2px 0 0; font-size:11.5px; line-height:1.35; color:var(--vit-muted); text-align:center;">Seus dados são usados apenas para atendimento deste pedido pelo WhatsApp (LGPD).</p>
                <button type="button" class="vit-btn-whats" id="vitBagSendBtn" style="width:100%; height:44px; font-size:14.5px;">
                    <i class="bx bxl-whatsapp"></i> <?= $mostrarPrecoCfg ? 'Finalizar Pedido no WhatsApp' : 'Solicitar Orçamento no WhatsApp' ?>
                </button>
            </div>
        </aside>
    <?php endif; ?>

    <a href="<?= htmlspecialchars($whatsapp_url_geral, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="vit-whats-float" title="Falar no WhatsApp" aria-label="Falar no WhatsApp">
        <i class="bx bxl-whatsapp"></i>
    </a>

    <script>
        window.VitrineLojaCfg = {
            storeKey: <?= json_encode(preg_replace('/[^a-z0-9]+/i', '_', strtolower((string) $cfg['nome_loja']))) ?>,
            nomeLoja: <?= json_encode((string) $cfg['nome_loja']) ?>,
            whatsapp: <?= json_encode($whatsClean) ?>,
            mostrarPreco: <?= $mostrarPrecoCfg ? 'true' : 'false' ?>,
            mostrarEstoque: <?= $mostrarEstoqueCfg ? 'true' : 'false' ?>,
            registrarOrcamento: <?= ! empty($cfg['registrar_orcamento_vendas']) ? 'true' : 'false' ?>,
            endpointPedido: <?= json_encode($endpoint_pedido ?? site_url('loja/pedido_whatsapp')) ?>
        };
    </script>
    <script src="<?= base_url('assets/js/mapos-scroll-hint.js?v=' . $mshJsVer) ?>"></script>
    <script src="<?= base_url('assets/js/vitrine-loja.js?v=' . $jsVer) ?>"></script>
    <?php if (empty($safe_mode) && ! empty($cfg['custom_body_js'])) : ?>
        <?= $cfg['custom_body_js'] ?>
    <?php endif; ?>
</body>
</html>
