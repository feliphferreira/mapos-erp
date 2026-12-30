<?php
$baseUrlServ = $url_servicos;
$sep = strpos($baseUrlServ, '?') !== false ? '&' : '?';
$mostrarPrecoCfg = isset($mostrar_preco) ? (bool) $mostrar_preco : ! empty($cfg['mostrar_preco']);
$temFiltro = $filtro_q !== '' || $filtro_cat !== '' || $filtro_ordem !== 'destaque';
$buildUrl = static function (array $params) use ($baseUrlServ, $sep) {
    $clean = array_filter($params, static function ($v) {
        return $v !== '' && $v !== null;
    });

    return empty($clean) ? $baseUrlServ : ($baseUrlServ . $sep . http_build_query($clean));
};
$curPg = max(1, (int) ($pg_atual ?? 1));
$totPg = max(1, (int) ($pg_total ?? 1));
$qtdTot = (int) ($servicos_total ?? count($servicos));
$itemIni = (int) ($item_inicio ?? 0);
$itemFim = (int) ($item_fim ?? 0);
?>
<div class="vit-container">
    <nav class="vit-breadcrumb">
        <a href="<?= htmlspecialchars($url_home, ENT_QUOTES, 'UTF-8') ?>">Início</a>
        <span>/</span>
        <strong>Serviços</strong>
    </nav>

    <section class="vit-dedicated-head vit-framed-block">
        <div class="vit-section-head" style="margin-bottom:14px;">
            <div>
                <h1 class="vit-dedicated-title"><i class="bx bx-wrench"></i> Serviços Especializados</h1>
            </div>
            <span class="vit-section-count"><?= $qtdTot ?> <?= $qtdTot === 1 ? 'serviço' : 'serviços' ?></span>
        </div>

        <form method="get" action="<?= htmlspecialchars($baseUrlServ, ENT_QUOTES, 'UTF-8') ?>" class="vit-search-form" id="vitDedServSearchForm">
            <input type="hidden" name="cat" value="<?= htmlspecialchars($filtro_cat, ENT_QUOTES, 'UTF-8') ?>">
            <div class="vit-search-box">
                <input type="search" id="vitDedServSearchInput" name="q" autocomplete="off" value="<?= htmlspecialchars($filtro_q, ENT_QUOTES, 'UTF-8') ?>" placeholder="Buscar serviços...">
            </div>
            <select name="ordem" id="vitDedServSort" class="vit-sort-select">
                <option value="destaque" <?= $filtro_ordem === 'destaque' ? 'selected' : '' ?>>Relevância</option>
                <?php if ($mostrarPrecoCfg) : ?>
                    <option value="menor_preco" <?= $filtro_ordem === 'menor_preco' ? 'selected' : '' ?>>Menor Preço</option>
                    <option value="maior_preco" <?= $filtro_ordem === 'maior_preco' ? 'selected' : '' ?>>Maior Preço</option>
                <?php endif; ?>
                <option value="az" <?= $filtro_ordem === 'az' ? 'selected' : '' ?>>A - Z</option>
            </select>
            <button type="submit" class="vit-search-submit"><i class="bx bx-search"></i> Buscar</button>
            <div class="vit-extra-filters">
                <a href="<?= htmlspecialchars($baseUrlServ, ENT_QUOTES, 'UTF-8') ?>" id="vitDedServClearLink" data-clear-live="1" class="vit-clear-filters"<?= $temFiltro ? '' : ' style="display:none;"' ?>>
                    <i class="bx bx-x-circle"></i> Limpar filtros
                </a>
            </div>
        </form>

        <?php if (! empty($categorias)) : ?>
            <div class="mapos-scroll-hint-wrap vit-pills-hint-wrap">
                <div class="vit-pills-bar" aria-label="Categorias de Serviços" data-mapos-scroll-hint="1" data-msh-cue="1" data-msh-distance="-20px">
                    <a href="<?= htmlspecialchars($buildUrl(['q' => $filtro_q, 'ordem' => $filtro_ordem !== 'destaque' ? $filtro_ordem : '']), ENT_QUOTES, 'UTF-8') ?>" class="vit-cat-pill <?= $filtro_cat === '' ? 'is-active' : '' ?>">Todos</a>
                    <?php foreach ($categorias as $catNome => $catQtd) : ?>
                        <a href="<?= htmlspecialchars($buildUrl(['cat' => $catNome, 'q' => $filtro_q, 'ordem' => $filtro_ordem !== 'destaque' ? $filtro_ordem : '']), ENT_QUOTES, 'UTF-8') ?>" class="vit-cat-pill <?= $filtro_cat === $catNome ? 'is-active' : '' ?>">
                            <?= htmlspecialchars($catNome, ENT_QUOTES, 'UTF-8') ?> (<?= (int) $catQtd ?>)
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </section>

    <div id="vitDedicatedServicesResults" class="vit-framed-block" style="margin-bottom:28px;">
        <?php if (! empty($servicos)) : ?>
            <div class="vit-grid">
                <?php foreach ($servicos as $s) : ?>
                    <?php $this->load->view('loja/partials/servico_card', ['s' => $s, 'mostrarPrecoCfg' => $mostrarPrecoCfg, 'cfg' => $cfg]); ?>
                <?php endforeach; ?>
            </div>

            <?php if ($totPg > 1) :
                $mkPgUrl = static function (int $pNum) use ($buildUrl, $filtro_cat, $filtro_q, $filtro_ordem) {
                    return $buildUrl([
                        'cat' => $filtro_cat,
                        'q' => $filtro_q,
                        'ordem' => $filtro_ordem !== 'destaque' ? $filtro_ordem : '',
                        'pg' => $pNum > 1 ? $pNum : '',
                    ]) . '#vitDedicatedServicesResults';
                };
                $winStart = max(2, $curPg - 1);
                $winEnd = min($totPg - 1, $curPg + 1);
            ?>
                <nav class="vit-pagination-bar" aria-label="Paginação de serviços">
                    <div class="vit-pag-info">Mostrando <strong><?= $itemIni ?>–<?= $itemFim ?></strong> de <strong><?= $qtdTot ?></strong> serviços</div>
                    <div class="vit-pag-controls">
                        <?php if ($curPg > 1) : ?>
                            <a href="<?= htmlspecialchars($mkPgUrl($curPg - 1), ENT_QUOTES, 'UTF-8') ?>" class="vit-pag-btn is-nav vit-ded-serv-page-link"><i class="bx bx-chevron-left"></i> <span>Anterior</span></a>
                        <?php else : ?>
                            <span class="vit-pag-btn is-nav is-disabled" aria-disabled="true"><i class="bx bx-chevron-left"></i> <span>Anterior</span></span>
                        <?php endif; ?>
                        <a href="<?= htmlspecialchars($mkPgUrl(1), ENT_QUOTES, 'UTF-8') ?>" class="vit-pag-btn vit-ded-serv-page-link<?= $curPg === 1 ? ' is-active' : '' ?>">1</a>
                        <?php if ($winStart > 2) : ?><span class="vit-pag-ellipsis">…</span><?php endif; ?>
                        <?php for ($iPg = $winStart; $iPg <= $winEnd; $iPg++) : ?>
                            <a href="<?= htmlspecialchars($mkPgUrl($iPg), ENT_QUOTES, 'UTF-8') ?>" class="vit-pag-btn vit-ded-serv-page-link<?= $iPg === $curPg ? ' is-active' : '' ?>"><?= $iPg ?></a>
                        <?php endfor; ?>
                        <?php if ($winEnd < $totPg - 1) : ?><span class="vit-pag-ellipsis">…</span><?php endif; ?>
                        <a href="<?= htmlspecialchars($mkPgUrl($totPg), ENT_QUOTES, 'UTF-8') ?>" class="vit-pag-btn vit-ded-serv-page-link<?= $curPg === $totPg ? ' is-active' : '' ?>"><?= $totPg ?></a>
                        <?php if ($curPg < $totPg) : ?>
                            <a href="<?= htmlspecialchars($mkPgUrl($curPg + 1), ENT_QUOTES, 'UTF-8') ?>" class="vit-pag-btn is-nav vit-ded-serv-page-link"><span>Próxima</span> <i class="bx bx-chevron-right"></i></a>
                        <?php else : ?>
                            <span class="vit-pag-btn is-nav is-disabled" aria-disabled="true"><span>Próxima</span> <i class="bx bx-chevron-right"></i></span>
                        <?php endif; ?>
                    </div>
                </nav>
            <?php endif; ?>
        <?php else : ?>
            <div style="text-align:center; padding:42px 16px;">
                <i class="bx bx-search-alt" style="font-size:38px; color:var(--vit-muted);"></i>
                <h3 style="margin:8px 0 6px;">Nenhum serviço encontrado</h3>
                <a href="<?= htmlspecialchars($baseUrlServ, ENT_QUOTES, 'UTF-8') ?>" class="vit-hero-cta" style="background:var(--vit-primary); color:#fff; margin-top:8px;">Limpar Filtros</a>
            </div>
        <?php endif; ?>
    </div>
</div>
