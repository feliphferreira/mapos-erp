<?php
$mostrarPrecoCfg = isset($mostrar_preco) ? (bool) $mostrar_preco : ! empty($cfg['mostrar_preco']);
$servSobConsulta = ! $mostrarPrecoCfg || ! empty($item['vitrine_sob_consulta']);
$servPayload = json_encode([
    'tipo' => 'servico',
    'id' => $item['id'],
    'nome' => $item['nome'],
    'variacao_id' => 0,
    'variacao_nome' => '',
    'preco' => $servSobConsulta ? 0 : $item['preco_efetivo'],
    'sob_consulta' => $servSobConsulta,
    'img' => $item['foto_capa'],
    'qtd' => 1,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
?>
<div class="vit-container">
    <nav class="vit-breadcrumb">
        <a href="<?= htmlspecialchars($url_home, ENT_QUOTES, 'UTF-8') ?>">Início</a>
        <span>/</span>
        <span>Serviços</span>
        <span>/</span>
        <strong><?= htmlspecialchars($item['nome'], ENT_QUOTES, 'UTF-8') ?></strong>
    </nav>

    <div class="vit-detail-grid">
        <div class="vit-gallery-main">
            <?php if ($item['foto_capa'] !== '') : ?>
                <img src="<?= htmlspecialchars($item['foto_capa'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($item['nome'], ENT_QUOTES, 'UTF-8') ?>">
            <?php else : ?>
                <div class="vit-card-no-img"><i class="bx bx-wrench"></i></div>
            <?php endif; ?>
        </div>

        <div class="vit-detail-info">
            <?php if ($item['categoria'] !== '') : ?>
                <div class="vit-card-cat"><?= htmlspecialchars($item['categoria'], ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>
            <h1 class="vit-detail-title"><?= htmlspecialchars($item['nome'], ENT_QUOTES, 'UTF-8') ?></h1>

            <?php if ($item['prazo'] !== '') : ?>
                <div style="font-size:13px; font-weight:700; color:#0284c7;">
                    <i class="bx bx-time-five"></i> Prazo estimado: <?= htmlspecialchars($item['prazo'], ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <?php if ($mostrarPrecoCfg) : ?>
                <div class="vit-price-block">
                    <?php if (! empty($item['vitrine_sob_consulta'])) : ?>
                        <div class="vit-price-now" style="font-size:28px;">Orçamento sob consulta</div>
                    <?php else : ?>
                        <?php if ($item['preco_antigo'] !== null) : ?>
                            <div class="vit-price-old">De R$ <?= number_format((float) $item['preco_antigo'], 2, ',', '.') ?></div>
                        <?php endif; ?>
                        <div class="vit-price-now" style="font-size:30px;">R$ <?= number_format((float) $item['preco_efetivo'], 2, ',', '.') ?></div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="vit-detail-cta-row">
                <a href="<?= htmlspecialchars($whats_servico_url, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="vit-btn-whats" style="height:46px; font-size:15px;">
                    <i class="bx bxl-whatsapp"></i> <?= $servSobConsulta ? 'Consultar Serviço' : 'Solicitar Serviço' ?>
                </a>
                <?php if (! empty($cfg['habilitar_sacola'])) : ?>
                    <button type="button" class="vit-btn-bag" style="height:46px; font-size:14px; gap:6px;" data-vit-add='<?= htmlspecialchars($servPayload, ENT_QUOTES, 'UTF-8') ?>'>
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

            <?php if ($item['descricao'] !== '') : ?>
                <div class="vit-detail-desc">
                    <strong style="display:block; color:var(--vit-text); margin-bottom:6px;">Descrição do Serviço</strong>
                    <?= htmlspecialchars($item['descricao'], ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
