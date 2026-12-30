<?php
$mostrarPrecoCfg = isset($mostrar_preco) ? (bool) $mostrar_preco : ! empty($cfg['mostrar_preco']);
$mostrarEstoqueCfg = isset($mostrar_estoque) ? (bool) $mostrar_estoque : ! empty($cfg['mostrar_estoque_qtd']);
$itemSobConsulta = ! $mostrarPrecoCfg || ! empty($item['vitrine_sob_consulta']);
$firstVarId = (! empty($item['tem_variacoes']) && ! empty($item['variacoes'])) ? (int) $item['variacoes'][0]['id'] : 0;
$firstVarNome = (! empty($item['tem_variacoes']) && ! empty($item['variacoes'])) ? (string) $item['variacoes'][0]['nome'] : '';
$firstVarPreco = $item['preco_efetivo'];
if ($firstVarId > 0 && $item['vitrine_preco'] === null && (float) ($item['variacoes'][0]['precoVenda'] ?? 0) > 0) {
    $firstVarPreco = (float) $item['variacoes'][0]['precoVenda'];
}

$firstVarImg = (! empty($item['tem_variacoes']) && ! empty($item['variacoes']) && ! empty($item['variacoes'][0]['imagem_url']))
    ? (string) $item['variacoes'][0]['imagem_url']
    : (string) $item['foto_capa'];
$detailPayload = json_encode([
    'tipo' => 'produto',
    'id' => $item['id'],
    'nome' => $item['nome'],
    'variacao_id' => $firstVarId,
    'variacao_nome' => $firstVarNome,
    'preco' => $itemSobConsulta ? 0 : $firstVarPreco,
    'sob_consulta' => $itemSobConsulta,
    'img' => $firstVarImg,
    'qtd' => 1,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
?>
<div class="vit-container">
    <nav class="vit-breadcrumb">
        <a href="<?= htmlspecialchars($url_home, ENT_QUOTES, 'UTF-8') ?>">Início</a>
        <span>/</span>
        <?php if ($item['categoria'] !== '') : ?>
            <span><?= htmlspecialchars($item['categoria'], ENT_QUOTES, 'UTF-8') ?></span>
            <span>/</span>
        <?php endif; ?>
        <strong><?= htmlspecialchars($item['nome'], ENT_QUOTES, 'UTF-8') ?></strong>
    </nav>

    <div class="vit-detail-grid">
        <div>
            <div class="vit-gallery-main">
                <?php if ($firstVarImg !== '') : ?>
                    <img id="vitDetailMainImg" data-default-img="<?= htmlspecialchars($item['foto_capa'], ENT_QUOTES, 'UTF-8') ?>" src="<?= htmlspecialchars($firstVarImg, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($item['nome'], ENT_QUOTES, 'UTF-8') ?>">
                <?php else : ?>
                    <div class="vit-card-no-img" id="vitDetailMainNoImg" data-default-img=""><i class="bx bx-package"></i></div>
                <?php endif; ?>
            </div>
            <?php if (count($item['fotos']) > 1) : ?>
                <div class="vit-gallery-thumbs">
                    <?php foreach ($item['fotos'] as $idx => $foto) : ?>
                        <button type="button" class="vit-thumb-item <?= $idx === 0 ? 'is-active' : '' ?>" data-img="<?= htmlspecialchars($foto['url'], ENT_QUOTES, 'UTF-8') ?>">
                            <img src="<?= htmlspecialchars($foto['url'], ENT_QUOTES, 'UTF-8') ?>" alt="">
                        </button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="vit-detail-info">
            <?php if ($item['categoria'] !== '') : ?>
                <div class="vit-card-cat"><?= htmlspecialchars($item['categoria'], ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>
            <h1 class="vit-detail-title"><?= htmlspecialchars($item['nome'], ENT_QUOTES, 'UTF-8') ?></h1>

            <?php if (! empty($cfg['mostrar_codigo']) && $item['codigo'] !== '') : ?>
                <div style="font-size:12.5px; color:var(--vit-muted);">Código: <?= htmlspecialchars($item['codigo'], ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <?php if ($mostrarPrecoCfg) : ?>
                <div class="vit-price-block">
                    <?php if (! empty($item['vitrine_sob_consulta'])) : ?>
                        <div class="vit-price-now" id="vitDetailPrice" data-sob-consulta="1" style="font-size:28px;">Sob consulta</div>
                    <?php else : ?>
                        <?php if ($item['preco_antigo'] !== null) : ?>
                            <div class="vit-price-old">De R$ <?= number_format((float) $item['preco_antigo'], 2, ',', '.') ?></div>
                        <?php endif; ?>
                        <div class="vit-price-now" id="vitDetailPrice" style="font-size:30px;">R$ <?= number_format((float) $firstVarPreco, 2, ',', '.') ?></div>
                        <?php if (! empty($cfg['texto_parcelamento'])) : ?>
                            <div class="vit-price-sub"><?= htmlspecialchars($cfg['texto_parcelamento'], ENT_QUOTES, 'UTF-8') ?></div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if ($mostrarEstoqueCfg) : ?>
                <div id="vitDetailStockBadge" class="vit-stock-pill is-lg <?= $item['disponivel'] ? 'is-ok' : 'is-out' ?>">
                    <i class="bx <?= $item['disponivel'] ? 'bx-check-circle' : 'bx-x-circle' ?>"></i>
                    <span><?= $item['disponivel'] ? ((int) $item['controla_estoque'] === 1 ? 'Disponível: ' . (int) $item['estoque'] . ' un.' : 'Disponível para encomenda ou entrega') : 'Indisponível no momento' ?></span>
                </div>
            <?php endif; ?>

            <?php if (! empty($item['tem_variacoes']) && ! empty($item['variacoes'])) :
                $varsExibir = array_values(array_filter($item['variacoes'], static function ($vv) {
                    return ! empty($vv['disponivel']);
                }));
                if (empty($varsExibir)) {
                    $varsExibir = $item['variacoes'];
                }
            ?>
                <div>
                    <div style="font-size:13px; font-weight:700; margin-bottom:8px;">Selecione a opção ou marca:</div>
                    <div class="vit-var-list">
                        <?php foreach ($varsExibir as $vIdx => $v) :
                            $vP = ($item['vitrine_preco'] === null && (float) ($v['precoVenda'] ?? 0) > 0) ? (float) $v['precoVenda'] : (float) $item['preco_efetivo'];
                            $vCtrl = ! isset($v['controla_estoque']) || (int) $v['controla_estoque'] === 1 ? 1 : 0;
                            $vEst = (int) ($v['estoque'] ?? 0);
                        ?>
                            <button type="button"
                                class="vit-var-pill <?= $vIdx === 0 ? 'is-active' : '' ?>"
                                data-var-id="<?= (int) $v['id'] ?>"
                                data-var-nome="<?= htmlspecialchars($v['nome'], ENT_QUOTES, 'UTF-8') ?>"
                                <?= $mostrarEstoqueCfg ? 'data-controla-estoque="' . $vCtrl . '" data-estoque="' . $vEst . '"' : '' ?>
                                data-img="<?= htmlspecialchars((string) ($v['imagem_url'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                <?= $mostrarPrecoCfg ? 'data-preco="' . number_format($vP, 2, '.', '') . '"' : '' ?>>
                                <?= htmlspecialchars($v['nome'], ENT_QUOTES, 'UTF-8') ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <div class="vit-detail-cta-row">
                <button type="button" id="vitDetailBuyBtn" class="vit-btn-whats" style="height:46px; font-size:15px;" data-vit-buy='<?= htmlspecialchars($detailPayload, ENT_QUOTES, 'UTF-8') ?>'>
                    <i class="bx bxl-whatsapp"></i> <?= $itemSobConsulta ? 'Consultar no WhatsApp' : 'Comprar no WhatsApp' ?>
                </button>
                <?php if (! empty($cfg['habilitar_sacola'])) : ?>
                    <button type="button" id="vitDetailAddBtn" class="vit-btn-bag" style="height:46px; font-size:14px; gap:6px;" data-vit-add='<?= htmlspecialchars($detailPayload, ENT_QUOTES, 'UTF-8') ?>'>
                        <i class="bx bx-shopping-bag"></i> Adicionar à Sacola
                    </button>
                <?php endif; ?>
            </div>

            <?php
            $catalogoPag = Vitrine_model::catalogoFormasPagamento();
            $formasAtivas = array_values(array_intersect(array_keys($catalogoPag), (array) ($cfg['formas_pagamento'] ?? [])));
            $extraPag = trim((string) ($cfg['formas_pagamento_extra'] ?? ''));
            if (! empty($cfg['exibir_formas_pagamento']) && (! empty($formasAtivas) || $extraPag !== '')) :
            ?>
                <div class="vit-detail-payments">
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

            <?php if ($item['descricao_detalhada'] !== '') : ?>
                <div class="vit-detail-desc">
                    <strong style="display:block; color:var(--vit-text); margin-bottom:6px;">Detalhes e Especificações</strong>
                    <?= htmlspecialchars($item['descricao_detalhada'], ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php if (! empty($relacionados)) : ?>
        <div class="vit-section-head">
            <h2>Produtos Relacionados</h2>
        </div>
        <div class="vit-grid">
            <?php foreach ($relacionados as $rel) : ?>
                <article class="vit-item-card">
                    <a href="<?= htmlspecialchars($rel['url'], ENT_QUOTES, 'UTF-8') ?>" class="vit-card-img-wrap">
                        <?php if ($rel['foto_capa'] !== '') : ?>
                            <img src="<?= htmlspecialchars($rel['foto_capa'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($rel['nome'], ENT_QUOTES, 'UTF-8') ?>">
                        <?php else : ?>
                            <div class="vit-card-no-img"><i class="bx bx-package"></i></div>
                        <?php endif; ?>
                    </a>
                    <a href="<?= htmlspecialchars($rel['url'], ENT_QUOTES, 'UTF-8') ?>" class="vit-card-title"><?= htmlspecialchars($rel['nome'], ENT_QUOTES, 'UTF-8') ?></a>
                    <?php if ($mostrarEstoqueCfg) : ?>
                        <div class="vit-stock-pill <?= ! empty($rel['disponivel']) ? 'is-ok' : 'is-out' ?>">
                            <?= empty($rel['disponivel']) ? 'Indisponível' : ((int) $rel['controla_estoque'] === 1 ? 'Estoque: ' . (int) $rel['estoque'] . ' un.' : 'Disponível') ?>
                        </div>
                    <?php endif; ?>
                    <?php if ($mostrarPrecoCfg) : ?>
                        <div class="vit-price-now"><?= ! empty($rel['vitrine_sob_consulta']) ? 'Sob consulta' : ('R$ ' . number_format((float) $rel['preco_efetivo'], 2, ',', '.')) ?></div>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
