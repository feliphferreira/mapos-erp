<?php
/**
 * Card reutilizável de Serviço na Vitrine Pública (Home e página dedicada /loja/servicos).
 * Variáveis esperadas: $s, $mostrarPrecoCfg, $cfg
 */
$servSobConsulta = ! $mostrarPrecoCfg || ! empty($s['vitrine_sob_consulta']);
$servPayload = json_encode([
    'tipo' => 'servico',
    'id' => $s['id'],
    'nome' => $s['nome'],
    'variacao_id' => 0,
    'variacao_nome' => '',
    'preco' => $servSobConsulta ? 0 : $s['preco_efetivo'],
    'sob_consulta' => $servSobConsulta,
    'img' => $s['foto_capa'],
    'qtd' => 1,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
?>
<article class="vit-item-card">
    <a href="<?= htmlspecialchars($s['url'], ENT_QUOTES, 'UTF-8') ?>" class="vit-card-img-wrap">
        <div class="vit-badge-row">
            <?php if ($s['prazo'] !== '') : ?>
                <span class="vit-badge vit-badge-prazo"><?= htmlspecialchars($s['prazo'], ENT_QUOTES, 'UTF-8') ?></span>
            <?php elseif (! empty($s['vitrine_destaque'])) : ?>
                <span class="vit-badge vit-badge-destaque">Destaque</span>
            <?php endif; ?>
        </div>
        <?php if ($s['foto_capa'] !== '') : ?>
            <img src="<?= htmlspecialchars($s['foto_capa'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($s['nome'], ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
        <?php else : ?>
            <div class="vit-card-no-img"><i class="bx bx-wrench"></i></div>
        <?php endif; ?>
    </a>

    <?php if ($s['categoria'] !== '') : ?>
        <div class="vit-card-cat"><?= htmlspecialchars($s['categoria'], ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <a href="<?= htmlspecialchars($s['url'], ENT_QUOTES, 'UTF-8') ?>" class="vit-card-title">
        <?= htmlspecialchars($s['nome'], ENT_QUOTES, 'UTF-8') ?>
    </a>

    <?php if ($mostrarPrecoCfg) : ?>
        <div class="vit-price-block">
            <?php if (! empty($s['vitrine_sob_consulta'])) : ?>
                <span class="vit-price-now">Sob consulta</span>
            <?php else : ?>
                <?php if ($s['preco_antigo'] !== null) : ?>
                    <span class="vit-price-old">R$ <?= number_format((float) $s['preco_antigo'], 2, ',', '.') ?></span>
                <?php endif; ?>
                <span class="vit-price-now">R$ <?= number_format((float) $s['preco_efetivo'], 2, ',', '.') ?></span>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="vit-card-actions">
        <button type="button" class="vit-btn-whats" data-vit-buy='<?= htmlspecialchars($servPayload, ENT_QUOTES, 'UTF-8') ?>'>
            <i class="bx bxl-whatsapp"></i> <?= $servSobConsulta ? 'Consultar' : 'Solicitar' ?>
        </button>
        <?php if (! empty($cfg['habilitar_sacola'])) : ?>
            <button type="button" class="vit-btn-bag" title="Adicionar à sacola" data-vit-add='<?= htmlspecialchars($servPayload, ENT_QUOTES, 'UTF-8') ?>'>
                <i class="bx bx-shopping-bag"></i>
            </button>
        <?php endif; ?>
    </div>
</article>
