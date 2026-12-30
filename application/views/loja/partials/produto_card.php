<?php
/**
 * Card reutilizável de Produto na Vitrine Pública (Home e página dedicada /loja/produtos).
 * Variáveis esperadas: $p, $mostrarPrecoCfg, $mostrarEstoqueCfg, $cfg
 */
$itemSobConsulta = ! $mostrarPrecoCfg || ! empty($p['vitrine_sob_consulta']);
$varsDisp = [];
if (! empty($p['tem_variacoes']) && ! empty($p['variacoes'])) {
    foreach ($p['variacoes'] as $vItem) {
        $vAtivo = ! isset($vItem['ativo']) || (int) $vItem['ativo'] === 1;
        $vCtrl = ! isset($vItem['controla_estoque']) || (int) $vItem['controla_estoque'] === 1;
        $vQtd = (int) ($vItem['estoque'] ?? 0);
        if ($vAtivo && (! $vCtrl || $vQtd > 0)) {
            $vItem['_v_ctrl'] = $vCtrl ? 1 : 0;
            $vItem['_v_qtd'] = $vQtd;
            $vItem['_v_preco'] = ($p['vitrine_preco'] === null && (float) ($vItem['precoVenda'] ?? 0) > 0)
                ? (float) $vItem['precoVenda']
                : (float) $p['preco_efetivo'];
            $vItem['_v_img'] = trim((string) ($vItem['imagem_url'] ?? ''));
            $varsDisp[] = $vItem;
        }
    }
}
$firstVarDisp = ! empty($varsDisp) ? $varsDisp[0] : null;
$precoCardInicial = ($firstVarDisp && $p['vitrine_preco'] === null) ? (float) $firstVarDisp['_v_preco'] : (float) $p['preco_efetivo'];
$imgCardInicial = ($firstVarDisp && $firstVarDisp['_v_img'] !== '') ? $firstVarDisp['_v_img'] : $p['foto_capa'];
$itemPayload = json_encode([
    'tipo' => 'produto',
    'id' => $p['id'],
    'nome' => $p['nome'],
    'variacao_id' => $firstVarDisp ? (int) $firstVarDisp['id'] : 0,
    'variacao_nome' => $firstVarDisp ? (string) ($firstVarDisp['nome'] ?? '') : '',
    'preco' => $itemSobConsulta ? 0 : $precoCardInicial,
    'sob_consulta' => $itemSobConsulta,
    'img' => $imgCardInicial,
    'qtd' => 1,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
?>
<article class="vit-item-card">
    <a href="<?= htmlspecialchars($p['url'], ENT_QUOTES, 'UTF-8') ?>" class="vit-card-img-wrap" data-default-img="<?= htmlspecialchars($p['foto_capa'], ENT_QUOTES, 'UTF-8') ?>">
        <div class="vit-badge-row">
            <?php if ($mostrarPrecoCfg && (int) $p['desconto_pct'] > 0) : ?>
                <span class="vit-badge vit-badge-promo">-<?= (int) $p['desconto_pct'] ?>%</span>
            <?php elseif (! empty($p['vitrine_destaque'])) : ?>
                <span class="vit-badge vit-badge-destaque">Destaque</span>
            <?php endif; ?>
        </div>
        <?php if ($imgCardInicial !== '') : ?>
            <img src="<?= htmlspecialchars($imgCardInicial, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($p['nome'], ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
        <?php else : ?>
            <div class="vit-card-no-img"><i class="bx bx-package"></i></div>
        <?php endif; ?>
    </a>

    <?php if ($p['categoria'] !== '' || ! empty($varsDisp)) : ?>
        <div class="vit-card-meta-row">
            <?php if ($p['categoria'] !== '') : ?>
                <span class="vit-card-cat" title="<?= htmlspecialchars($p['categoria'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($p['categoria'], ENT_QUOTES, 'UTF-8') ?></span>
            <?php endif; ?>
            <?php if (! empty($varsDisp)) : ?>
                <div class="mapos-scroll-hint-wrap vit-card-vars-wrap">
                    <div class="vit-card-vars-track" data-mapos-scroll-hint="1" data-msh-cue="1" data-msh-distance="-16px" role="listbox" aria-label="Opções disponíveis">
                        <?php foreach ($varsDisp as $vIdx => $vd) : ?>
                            <button type="button"
                                class="vit-card-var-pill<?= $vIdx === 0 ? ' is-active' : '' ?>"
                                role="option"
                                aria-selected="<?= $vIdx === 0 ? 'true' : 'false' ?>"
                                data-var-id="<?= (int) $vd['id'] ?>"
                                data-var-nome="<?= htmlspecialchars((string) ($vd['nome'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                <?= $mostrarEstoqueCfg ? 'data-controla-estoque="' . (int) $vd['_v_ctrl'] . '" data-estoque="' . (int) $vd['_v_qtd'] . '"' : '' ?>
                                data-img="<?= htmlspecialchars($vd['_v_img'], ENT_QUOTES, 'UTF-8') ?>"
                                <?= $mostrarPrecoCfg ? 'data-preco="' . number_format((float) $vd['_v_preco'], 2, '.', '') . '"' : '' ?>>
                                <?= htmlspecialchars((string) ($vd['nome'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <a href="<?= htmlspecialchars($p['url'], ENT_QUOTES, 'UTF-8') ?>" class="vit-card-title">
        <?= htmlspecialchars($p['nome'], ENT_QUOTES, 'UTF-8') ?>
    </a>

    <?php if ($mostrarEstoqueCfg) :
        $estDispInit = $firstVarDisp ? true : ! empty($p['disponivel']);
        $estCtrlInit = $firstVarDisp ? (int) $firstVarDisp['_v_ctrl'] : (int) $p['controla_estoque'];
        $estQtdInit = $firstVarDisp ? (int) $firstVarDisp['_v_qtd'] : (int) $p['estoque'];
    ?>
        <div class="vit-stock-pill <?= $estDispInit ? 'is-ok' : 'is-out' ?>">
            <i class="bx <?= $estDispInit ? 'bx-check-circle' : 'bx-x-circle' ?>"></i>
            <span>
            <?php if (! $estDispInit) : ?>
                Indisponível
            <?php elseif ($estCtrlInit === 1) : ?>
                Estoque: <?= $estQtdInit ?> un.
            <?php else : ?>
                Disponível
            <?php endif; ?>
            </span>
        </div>
    <?php endif; ?>

    <?php if ($mostrarPrecoCfg) : ?>
        <div class="vit-price-block">
            <?php if (! empty($p['vitrine_sob_consulta'])) : ?>
                <span class="vit-price-now" data-sob-consulta="1">Sob consulta</span>
            <?php else : ?>
                <?php if ($p['preco_antigo'] !== null) : ?>
                    <span class="vit-price-old">R$ <?= number_format((float) $p['preco_antigo'], 2, ',', '.') ?></span>
                <?php endif; ?>
                <span class="vit-price-now">R$ <?= number_format($precoCardInicial, 2, ',', '.') ?></span>
                <?php if (! empty($cfg['texto_parcelamento'])) : ?>
                    <span class="vit-price-sub"><?= htmlspecialchars($cfg['texto_parcelamento'], ENT_QUOTES, 'UTF-8') ?></span>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="vit-card-actions">
        <button type="button" class="vit-btn-whats" data-vit-buy='<?= htmlspecialchars($itemPayload, ENT_QUOTES, 'UTF-8') ?>'>
            <i class="bx bxl-whatsapp"></i> <?= $itemSobConsulta ? 'Consultar' : 'Comprar' ?>
        </button>
        <?php if (! empty($cfg['habilitar_sacola'])) : ?>
            <button type="button" class="vit-btn-bag" title="Adicionar à sacola" data-vit-add='<?= htmlspecialchars($itemPayload, ENT_QUOTES, 'UTF-8') ?>'>
                <i class="bx bx-shopping-bag"></i>
            </button>
        <?php endif; ?>
    </div>
</article>
