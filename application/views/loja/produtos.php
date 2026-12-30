<?php
$baseUrlProd = $url_produtos;
$sep = strpos($baseUrlProd, '?') !== false ? '&' : '?';
$mostrarPrecoCfg = isset($mostrar_preco) ? (bool) $mostrar_preco : ! empty($cfg['mostrar_preco']);
$mostrarEstoqueCfg = isset($mostrar_estoque) ? (bool) $mostrar_estoque : ! empty($cfg['mostrar_estoque_qtd']);
$temFiltro = $filtro_q !== '' || $filtro_cat !== '' || $filtro_ordem !== 'destaque' || ! empty($filtro_estoque) || ($filtro_min ?? '') !== '' || ($filtro_max ?? '') !== '';
$buildUrl = static function (array $params) use ($baseUrlProd, $sep, $filtro_estoque, $filtro_min, $filtro_max, $mostrarPrecoCfg, $mostrarEstoqueCfg) {
    $merged = array_merge([
        'estoque' => ($mostrarEstoqueCfg && ! empty($filtro_estoque)) ? '1' : '',
        'min' => $mostrarPrecoCfg ? ($filtro_min ?? '') : '',
        'max' => $mostrarPrecoCfg ? ($filtro_max ?? '') : '',
    ], $params);
    $clean = array_filter($merged, static function ($v) {
        return $v !== '' && $v !== null;
    });

    return empty($clean) ? $baseUrlProd : ($baseUrlProd . $sep . http_build_query($clean));
};
$curPg = max(1, (int) ($pg_atual ?? 1));
$totPg = max(1, (int) ($pg_total ?? 1));
$qtdTot = (int) ($produtos_total ?? count($produtos));
$itemIni = (int) ($item_inicio ?? 0);
$itemFim = (int) ($item_fim ?? 0);
?>
<div class="vit-container">
    <nav class="vit-breadcrumb">
        <a href="<?= htmlspecialchars($url_home, ENT_QUOTES, 'UTF-8') ?>">Início</a>
        <span>/</span>
        <strong>Catálogo</strong>
    </nav>

    <section class="vit-dedicated-head vit-framed-block">
        <div class="vit-section-head" style="margin-bottom:14px;">
            <div>
                <h1 class="vit-dedicated-title"><i class="bx bx-store-alt"></i> Catálogo de Produtos</h1>
            </div>
            <span class="vit-section-count"><?= $qtdTot ?> <?= $qtdTot === 1 ? 'produto' : 'produtos' ?></span>
        </div>

        <form method="get" action="<?= htmlspecialchars($baseUrlProd, ENT_QUOTES, 'UTF-8') ?>" class="vit-search-form" id="vitSearchForm">
            <input type="hidden" name="cat" value="<?= htmlspecialchars($filtro_cat, ENT_QUOTES, 'UTF-8') ?>">
            <div class="vit-search-box">
                <input type="search" id="vitLiveSearchInput" name="q" autocomplete="off" value="<?= htmlspecialchars($filtro_q, ENT_QUOTES, 'UTF-8') ?>" placeholder="Buscar produtos, peças ou modelos...">
            </div>
            <select name="ordem" id="vitLiveSort" class="vit-sort-select">
                <option value="destaque" <?= $filtro_ordem === 'destaque' ? 'selected' : '' ?>>Relevância</option>
                <?php if ($mostrarPrecoCfg) : ?>
                    <option value="menor_preco" <?= $filtro_ordem === 'menor_preco' ? 'selected' : '' ?>>Menor Preço</option>
                    <option value="maior_preco" <?= $filtro_ordem === 'maior_preco' ? 'selected' : '' ?>>Maior Preço</option>
                <?php endif; ?>
                <option value="az" <?= $filtro_ordem === 'az' ? 'selected' : '' ?>>A - Z</option>
            </select>
            <button type="submit" class="vit-search-submit"><i class="bx bx-search"></i> Buscar</button>

            <?php if ($mostrarPrecoCfg || $mostrarEstoqueCfg || $temFiltro) : ?>
                <div class="vit-extra-filters">
                    <?php if ($mostrarPrecoCfg) : ?>
                        <input type="text" inputmode="decimal" id="vitLiveMin" name="min" class="vit-price-input" placeholder="Mín. R$" value="<?= htmlspecialchars((string) ($filtro_min ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                        <input type="text" inputmode="decimal" id="vitLiveMax" name="max" class="vit-price-input" placeholder="Máx. R$" value="<?= htmlspecialchars((string) ($filtro_max ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                    <?php endif; ?>
                    <?php if ($mostrarEstoqueCfg) : ?>
                        <label class="vit-stock-check">
                            <input type="checkbox" id="vitLiveEstoque" name="estoque" value="1" <?= ! empty($filtro_estoque) ? 'checked' : '' ?>>
                            <span>Somente em estoque</span>
                        </label>
                    <?php endif; ?>
                    <a href="<?= htmlspecialchars($baseUrlProd, ENT_QUOTES, 'UTF-8') ?>" id="vitClearFiltersLink" data-clear-live="1" class="vit-clear-filters" <?= $temFiltro ? '' : 'style="display:none;"' ?>>
                        <i class="bx bx-x-circle"></i> Limpar filtros
                    </a>
                </div>
            <?php endif; ?>
        </form>

        <div class="mapos-scroll-hint-wrap vit-pills-hint-wrap">
            <div class="vit-pills-bar" aria-label="Categorias de Produtos" data-mapos-scroll-hint="1" data-msh-cue="1" data-msh-distance="-20px">
                <a href="<?= htmlspecialchars($buildUrl(['q' => $filtro_q, 'ordem' => $filtro_ordem]), ENT_QUOTES, 'UTF-8') ?>" class="vit-cat-pill <?= $filtro_cat === '' ? 'is-active' : '' ?>">Todos</a>
                <?php foreach ($categorias as $catNome => $catQtd) : ?>
                    <a href="<?= htmlspecialchars($buildUrl(['cat' => $catNome, 'q' => $filtro_q, 'ordem' => $filtro_ordem]), ENT_QUOTES, 'UTF-8') ?>" class="vit-cat-pill <?= $filtro_cat === $catNome ? 'is-active' : '' ?>">
                        <?= htmlspecialchars($catNome, ENT_QUOTES, 'UTF-8') ?> (<?= (int) $catQtd ?>)
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <div id="vitCatalogResults" class="vit-framed-block" style="margin-bottom:28px;">
        <?php if (! empty($produtos)) : ?>
            <div class="vit-grid">
                <?php foreach ($produtos as $p) : ?>
                    <?php $this->load->view('loja/partials/produto_card', ['p' => $p, 'mostrarPrecoCfg' => $mostrarPrecoCfg, 'mostrarEstoqueCfg' => $mostrarEstoqueCfg, 'cfg' => $cfg]); ?>
                <?php endforeach; ?>
            </div>

            <?php if ($totPg > 1) :
                $mkPgUrl = static function (int $pNum) use ($buildUrl, $filtro_cat, $filtro_q, $filtro_ordem) {
                    return $buildUrl([
                        'cat' => $filtro_cat,
                        'q' => $filtro_q,
                        'ordem' => $filtro_ordem !== 'destaque' ? $filtro_ordem : '',
                        'pg' => $pNum > 1 ? $pNum : '',
                    ]) . '#vitCatalogResults';
                };
                $winStart = max(2, $curPg - 1);
                $winEnd = min($totPg - 1, $curPg + 1);
            ?>
                <nav class="vit-pagination-bar" aria-label="Paginação de produtos">
                    <div class="vit-pag-info">Mostrando <strong><?= $itemIni ?>–<?= $itemFim ?></strong> de <strong><?= $qtdTot ?></strong> produtos</div>
                    <div class="vit-pag-controls">
                        <?php if ($curPg > 1) : ?>
                            <a href="<?= htmlspecialchars($mkPgUrl($curPg - 1), ENT_QUOTES, 'UTF-8') ?>" class="vit-pag-btn is-nav vit-page-link"><i class="bx bx-chevron-left"></i> <span>Anterior</span></a>
                        <?php else : ?>
                            <span class="vit-pag-btn is-nav is-disabled" aria-disabled="true"><i class="bx bx-chevron-left"></i> <span>Anterior</span></span>
                        <?php endif; ?>
                        <a href="<?= htmlspecialchars($mkPgUrl(1), ENT_QUOTES, 'UTF-8') ?>" class="vit-pag-btn vit-page-link<?= $curPg === 1 ? ' is-active' : '' ?>">1</a>
                        <?php if ($winStart > 2) : ?><span class="vit-pag-ellipsis">…</span><?php endif; ?>
                        <?php for ($iPg = $winStart; $iPg <= $winEnd; $iPg++) : ?>
                            <a href="<?= htmlspecialchars($mkPgUrl($iPg), ENT_QUOTES, 'UTF-8') ?>" class="vit-pag-btn vit-page-link<?= $iPg === $curPg ? ' is-active' : '' ?>"><?= $iPg ?></a>
                        <?php endfor; ?>
                        <?php if ($winEnd < $totPg - 1) : ?><span class="vit-pag-ellipsis">…</span><?php endif; ?>
                        <a href="<?= htmlspecialchars($mkPgUrl($totPg), ENT_QUOTES, 'UTF-8') ?>" class="vit-pag-btn vit-page-link<?= $curPg === $totPg ? ' is-active' : '' ?>"><?= $totPg ?></a>
                        <?php if ($curPg < $totPg) : ?>
                            <a href="<?= htmlspecialchars($mkPgUrl($curPg + 1), ENT_QUOTES, 'UTF-8') ?>" class="vit-pag-btn is-nav vit-page-link"><span>Próxima</span> <i class="bx bx-chevron-right"></i></a>
                        <?php else : ?>
                            <span class="vit-pag-btn is-nav is-disabled" aria-disabled="true"><span>Próxima</span> <i class="bx bx-chevron-right"></i></span>
                        <?php endif; ?>
                    </div>
                </nav>
            <?php endif; ?>
        <?php else : ?>
            <div style="text-align:center; padding:42px 16px;">
                <i class="bx bx-search-alt" style="font-size:38px; color:var(--vit-muted);"></i>
                <h3 style="margin:8px 0 6px;">Nenhum produto encontrado</h3>
                <a href="<?= htmlspecialchars($baseUrlProd, ENT_QUOTES, 'UTF-8') ?>" class="vit-hero-cta" style="background:var(--vit-primary); color:#fff; margin-top:8px;">Limpar Filtros</a>
            </div>
        <?php endif; ?>
    </div>
</div>
