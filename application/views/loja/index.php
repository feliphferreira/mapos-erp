<?php
$baseUrlLoja = $url_home;
$sep = strpos($baseUrlLoja, '?') !== false ? '&' : '?';
$mostrarPrecoCfg = isset($mostrar_preco) ? (bool) $mostrar_preco : ! empty($cfg['mostrar_preco']);
$mostrarEstoqueCfg = isset($mostrar_estoque) ? (bool) $mostrar_estoque : ! empty($cfg['mostrar_estoque_qtd']);
$temFiltroExtra = ($mostrarEstoqueCfg && ! empty($filtro_estoque)) || ($mostrarPrecoCfg && (($filtro_min ?? '') !== '' || ($filtro_max ?? '') !== ''));
$temQualquerFiltro = $filtro_q !== '' || $filtro_cat !== '' || $filtro_tipo !== 'todos' || $filtro_ordem !== 'destaque' || $temFiltroExtra;
$buildFilterUrl = static function (array $params) use ($baseUrlLoja, $sep, $filtro_estoque, $filtro_min, $filtro_max, $mostrarPrecoCfg, $mostrarEstoqueCfg) {
    $merged = array_merge([
        'estoque' => ($mostrarEstoqueCfg && ! empty($filtro_estoque)) ? '1' : '',
        'min' => $mostrarPrecoCfg ? ($filtro_min ?? '') : '',
        'max' => $mostrarPrecoCfg ? ($filtro_max ?? '') : '',
    ], $params);
    $clean = array_filter($merged, static function ($v) {
        return $v !== '' && $v !== null;
    });

    return empty($clean) ? $baseUrlLoja : ($baseUrlLoja . $sep . http_build_query($clean));
};
$blocosRender = ! empty($blocos) && is_array($blocos) ? $blocos : [
    ['id' => 0, 'tipo' => 'banners', 'titulo' => 'Banners Principais', 'subtitulo' => '', 'config' => ['autoplay_seg' => 6]],
    ['id' => 0, 'tipo' => 'catalogo', 'titulo' => 'Catálogo de Produtos', 'subtitulo' => '', 'config' => []],
    ['id' => 0, 'tipo' => 'servicos', 'titulo' => 'Serviços Especializados', 'subtitulo' => '', 'config' => []],
];
$curPg = max(1, (int) ($pg_atual ?? 1));
$totPg = max(1, (int) ($pg_total ?? 1));
$qtdProdTot = (int) ($produtos_total ?? count($produtos));
$itemIni = (int) ($item_inicio ?? ($qtdProdTot > 0 ? 1 : 0));
$itemFim = (int) ($item_fim ?? count($produtos));
$servCurPg = max(1, (int) ($servicos_pg_atual ?? 1));
$servTotPg = max(1, (int) ($servicos_pg_total ?? 1));
$servTotAll = (int) ($servicos_total ?? count($servicos));
$servIni = (int) ($servicos_item_inicio ?? ($servTotAll > 0 ? 1 : 0));
$servFim = (int) ($servicos_item_fim ?? count($servicos));
$exibirServicosCfg = ! empty($cfg['exibir_servicos']);
$urlProdutosLink = $url_produtos ?? $url_home;
$urlServicosLink = $url_servicos ?? ($url_home . $sep . 'tipo=servicos');
?>
<div class="vit-container">
<?php
$renderServicosSection = function (array $servBlk = [], bool $inFilteredWrap = false) use ($servicos, $servTotAll, $servCurPg, $servTotPg, $servIni, $servFim, $mostrarPrecoCfg, $cfg, $buildFilterUrl, $filtro_tipo, $filtro_cat, $filtro_q, $filtro_ordem, $exibirServicosCfg, $urlServicosLink) {
    if (! $exibirServicosCfg || empty($servicos)) {
        return;
    }
    $sCfg = is_array($servBlk['config'] ?? null) ? $servBlk['config'] : [];
    $sLayout = (! $inFilteredWrap && ($sCfg['layout'] ?? 'grid') === 'carousel') ? 'carousel' : 'grid';
    $sEnquadrado = ! $inFilteredWrap && (! isset($sCfg['enquadrado']) || ! empty($sCfg['enquadrado']));
    $sMostrarPag = ! isset($sCfg['mostrar_paginacao']) || ! empty($sCfg['mostrar_paginacao']);
    $sMostrarVerTodos = ! isset($sCfg['mostrar_ver_todos']) || ! empty($sCfg['mostrar_ver_todos']);
    $sTitulo = trim((string) ($servBlk['titulo'] ?? '')) ?: 'Serviços Especializados';
    $sSub = trim((string) ($servBlk['subtitulo'] ?? ''));
    $sRestantes = max(0, $servTotAll - count($servicos));
    $secId = $inFilteredWrap ? 'vitFilteredServicesSection' : 'servicos';
    $resId = $inFilteredWrap ? 'vitFilteredServicesResults' : 'vitServicesResults';
    $hideAttr = $inFilteredWrap ? '' : ' data-vit-hide-on-filter="1"';
    ?>
    <section class="vit-block-section vit-services-section<?= $sEnquadrado ? ' vit-framed-block' : '' ?>" id="<?= $secId ?>" data-vit-block-tipo="servicos"<?= $hideAttr ?>>
        <div id="<?= $resId ?>">
            <div class="vit-section-head">
                <div class="vit-section-head-left">
                    <h2><?= htmlspecialchars($sTitulo, ENT_QUOTES, 'UTF-8') ?></h2>
                    <?php if ($sSub !== '') : ?>
                        <p class="vit-section-sub"><?= htmlspecialchars($sSub, ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                </div>
                <div class="vit-section-head-actions">
                    <span class="vit-section-count"><?= $servTotAll ?> <?= $servTotAll === 1 ? 'serviço' : 'serviços' ?></span>
                    <?php if ($sLayout === 'carousel' && count($servicos) > 1) : ?>
                        <div class="vit-carousel-nav-group">
                            <button type="button" class="vit-carousel-nav-btn" data-carousel-dir="-1" aria-label="Rolar serviços para a esquerda"><i class="bx bx-chevron-left"></i></button>
                            <button type="button" class="vit-carousel-nav-btn" data-carousel-dir="1" aria-label="Rolar serviços para a direita"><i class="bx bx-chevron-right"></i></button>
                        </div>
                    <?php endif; ?>
                    <?php if ($sMostrarVerTodos) : ?>
                        <a href="<?= htmlspecialchars($urlServicosLink, ENT_QUOTES, 'UTF-8') ?>" class="vit-see-all-link">Ver todos <i class="bx bx-right-arrow-alt"></i></a>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($sLayout === 'carousel') : ?>
                <div class="mapos-scroll-hint-wrap vit-cards-carousel-wrap">
                    <div class="vit-cards-carousel" data-mapos-scroll-hint="1" data-msh-nudge="0">
                        <?php foreach ($servicos as $s) : ?>
                            <?php $this->load->view('loja/partials/servico_card', ['s' => $s, 'mostrarPrecoCfg' => $mostrarPrecoCfg, 'cfg' => $cfg]); ?>
                        <?php endforeach; ?>
                        <?php if ($sMostrarVerTodos && $sRestantes > 0) : ?>
                            <a href="<?= htmlspecialchars($urlServicosLink, ENT_QUOTES, 'UTF-8') ?>" class="vit-carousel-more-card">
                                <span class="vit-more-ic"><i class="bx bx-right-arrow-alt"></i></span>
                                <strong>Ver todos os serviços</strong>
                                <span>+<?= $sRestantes ?> disponíveis</span>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php else : ?>
                <div class="vit-grid">
                    <?php foreach ($servicos as $s) : ?>
                        <?php $this->load->view('loja/partials/servico_card', ['s' => $s, 'mostrarPrecoCfg' => $mostrarPrecoCfg, 'cfg' => $cfg]); ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if ($sMostrarPag && $servTotPg > 1) :
                $mkServPgUrl = static function (int $pNum) use ($buildFilterUrl, $filtro_tipo, $filtro_cat, $filtro_q, $filtro_ordem) {
                    return $buildFilterUrl([
                        'tipo' => $filtro_tipo !== 'todos' ? $filtro_tipo : '',
                        'cat' => $filtro_cat,
                        'q' => $filtro_q,
                        'ordem' => $filtro_ordem !== 'destaque' ? $filtro_ordem : '',
                        'spg' => $pNum > 1 ? $pNum : '',
                    ]) . '#servicos';
                };
                $swStart = max(2, $servCurPg - 1);
                $swEnd = min($servTotPg - 1, $servCurPg + 1);
            ?>
                <nav class="vit-pagination-bar is-compact" aria-label="Paginação de serviços">
                    <div class="vit-pag-info">Mostrando <strong><?= $servIni ?>–<?= $servFim ?></strong> de <strong><?= $servTotAll ?></strong> serviços</div>
                    <div class="vit-pag-controls">
                        <?php if ($servCurPg > 1) : ?>
                            <a href="<?= htmlspecialchars($mkServPgUrl($servCurPg - 1), ENT_QUOTES, 'UTF-8') ?>" class="vit-pag-btn is-nav vit-serv-page-link"><i class="bx bx-chevron-left"></i> <span>Anterior</span></a>
                        <?php else : ?>
                            <span class="vit-pag-btn is-nav is-disabled" aria-disabled="true"><i class="bx bx-chevron-left"></i> <span>Anterior</span></span>
                        <?php endif; ?>
                        <a href="<?= htmlspecialchars($mkServPgUrl(1), ENT_QUOTES, 'UTF-8') ?>" class="vit-pag-btn vit-serv-page-link<?= $servCurPg === 1 ? ' is-active' : '' ?>">1</a>
                        <?php if ($swStart > 2) : ?><span class="vit-pag-ellipsis">…</span><?php endif; ?>
                        <?php for ($isPg = $swStart; $isPg <= $swEnd; $isPg++) : ?>
                            <a href="<?= htmlspecialchars($mkServPgUrl($isPg), ENT_QUOTES, 'UTF-8') ?>" class="vit-pag-btn vit-serv-page-link<?= $isPg === $servCurPg ? ' is-active' : '' ?>"><?= $isPg ?></a>
                        <?php endfor; ?>
                        <?php if ($swEnd < $servTotPg - 1) : ?><span class="vit-pag-ellipsis">…</span><?php endif; ?>
                        <a href="<?= htmlspecialchars($mkServPgUrl($servTotPg), ENT_QUOTES, 'UTF-8') ?>" class="vit-pag-btn vit-serv-page-link<?= $servCurPg === $servTotPg ? ' is-active' : '' ?>"><?= $servTotPg ?></a>
                        <?php if ($servCurPg < $servTotPg) : ?>
                            <a href="<?= htmlspecialchars($mkServPgUrl($servCurPg + 1), ENT_QUOTES, 'UTF-8') ?>" class="vit-pag-btn is-nav vit-serv-page-link"><span>Próxima</span> <i class="bx bx-chevron-right"></i></a>
                        <?php else : ?>
                            <span class="vit-pag-btn is-nav is-disabled" aria-disabled="true"><span>Próxima</span> <i class="bx bx-chevron-right"></i></span>
                        <?php endif; ?>
                    </div>
                </nav>
            <?php endif; ?>
        </div>
    </section>
    <?php
};

foreach ($blocosRender as $bloco) :
    $bTipoAtual = (string) ($bloco['tipo'] ?? '');
    if ($bTipoAtual === 'servicos') {
        if ($exibirServicosCfg && (! $temQualquerFiltro || $filtro_tipo === 'servicos')) {
            $renderServicosSection($bloco);
        }
        continue;
    }
    if ($bTipoAtual !== 'catalogo') {
        $this->load->view('loja/partials/bloco_render', [
            'bloco' => $bloco,
            'banners' => $banners ?? [],
            'cfg' => $cfg,
            'temQualquerFiltro' => $temQualquerFiltro,
            'safe_mode' => $safe_mode ?? false,
            'whatsapp_url_geral' => $whatsapp_url_geral ?? '',
        ]);
        continue;
    }
    $cCfg = is_array($bloco['config'] ?? null) ? $bloco['config'] : [];
    $cLayout = (! $temQualquerFiltro && ($cCfg['layout'] ?? 'grid') === 'carousel') ? 'carousel' : 'grid';
    $cEnquadrado = ! isset($cCfg['enquadrado']) || ! empty($cCfg['enquadrado']);
    $cMostrarBusca = ! isset($cCfg['mostrar_busca']) || ! empty($cCfg['mostrar_busca']);
    $cMostrarPag = ! isset($cCfg['mostrar_paginacao']) || ! empty($cCfg['mostrar_paginacao']);
    $cMostrarVerTodos = ! isset($cCfg['mostrar_ver_todos']) || ! empty($cCfg['mostrar_ver_todos']);
    $cTitulo = trim((string) ($bloco['titulo'] ?? '')) ?: 'Produtos';
    $cSub = trim((string) ($bloco['subtitulo'] ?? ''));
    $cRestantes = max(0, $qtdProdTot - count($produtos));
?>
    <section class="vit-block-section vit-catalog-block<?= $cEnquadrado ? ' vit-framed-block' : '' ?>" id="catalogo" data-vit-block-tipo="catalogo">
        <?php if ($cMostrarBusca || $temQualquerFiltro) : ?>
        <div class="vit-catalog-controls">
            <form method="get" action="<?= htmlspecialchars($url_home, ENT_QUOTES, 'UTF-8') ?>" class="vit-search-form" id="vitSearchForm">
                <input type="hidden" name="tipo" value="<?= htmlspecialchars($filtro_tipo, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="cat" value="<?= htmlspecialchars($filtro_cat, ENT_QUOTES, 'UTF-8') ?>">
                <div class="vit-search-box">
                    <input type="search" id="vitLiveSearchInput" name="q" autocomplete="off" value="<?= htmlspecialchars($filtro_q, ENT_QUOTES, 'UTF-8') ?>" placeholder="Buscar produtos, peças, serviços ou modelos...">
                </div>
                <select name="ordem" id="vitLiveSort" class="vit-sort-select">
                    <option value="destaque" <?= $filtro_ordem === 'destaque' ? 'selected' : '' ?>>Relevância</option>
                    <?php if ($mostrarPrecoCfg) : ?>
                        <option value="menor_preco" <?= $filtro_ordem === 'menor_preco' ? 'selected' : '' ?>>Menor Preço</option>
                        <option value="maior_preco" <?= $filtro_ordem === 'maior_preco' ? 'selected' : '' ?>>Maior Preço</option>
                    <?php endif; ?>
                    <option value="az" <?= $filtro_ordem === 'az' ? 'selected' : '' ?>>A - Z</option>
                </select>
                <button type="submit" class="vit-search-submit">
                    <i class="bx bx-search"></i> Buscar
                </button>

                <?php if ($mostrarPrecoCfg || $mostrarEstoqueCfg || $temQualquerFiltro) : ?>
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
                        <a href="<?= htmlspecialchars($url_home, ENT_QUOTES, 'UTF-8') ?>" id="vitClearFiltersLink" data-clear-live="1" class="vit-clear-filters" <?= $temQualquerFiltro ? '' : 'style="display:none;"' ?>>
                            <i class="bx bx-x-circle"></i> Limpar filtros
                        </a>
                    </div>
                <?php endif; ?>
            </form>

            <div class="mapos-scroll-hint-wrap vit-pills-hint-wrap">
                <div class="vit-pills-bar" aria-label="Categorias e Filtros" data-mapos-scroll-hint="1" data-msh-cue="1" data-msh-distance="-20px">
                    <a href="<?= htmlspecialchars($buildFilterUrl(['q' => $filtro_q, 'ordem' => $filtro_ordem]), ENT_QUOTES, 'UTF-8') ?>"
                       class="vit-cat-pill <?= ($filtro_tipo === 'todos' && $filtro_cat === '') ? 'is-active' : '' ?>">Todos</a>
                    <a href="<?= htmlspecialchars($buildFilterUrl(['tipo' => 'destaques', 'q' => $filtro_q, 'ordem' => $filtro_ordem]), ENT_QUOTES, 'UTF-8') ?>"
                       class="vit-cat-pill <?= $filtro_tipo === 'destaques' ? 'is-active' : '' ?>">Destaques</a>
                    <a href="<?= htmlspecialchars($buildFilterUrl(['tipo' => 'produtos', 'q' => $filtro_q, 'ordem' => $filtro_ordem]), ENT_QUOTES, 'UTF-8') ?>"
                       class="vit-cat-pill <?= ($filtro_tipo === 'produtos' && $filtro_cat === '') ? 'is-active' : '' ?>">Produtos</a>
                    <?php if ($exibirServicosCfg) : ?>
                        <a href="<?= htmlspecialchars($urlServicosLink, ENT_QUOTES, 'UTF-8') ?>"
                           class="vit-cat-pill <?= ($filtro_tipo === 'servicos' && $filtro_cat === '') ? 'is-active' : '' ?>">Serviços</a>
                    <?php endif; ?>
                    <?php foreach ($categorias as $catNome => $catQtd) : ?>
                        <a href="<?= htmlspecialchars($buildFilterUrl(['cat' => $catNome, 'q' => $filtro_q, 'ordem' => $filtro_ordem]), ENT_QUOTES, 'UTF-8') ?>"
                           class="vit-cat-pill <?= $filtro_cat === $catNome ? 'is-active' : '' ?>">
                            <?= htmlspecialchars($catNome, ENT_QUOTES, 'UTF-8') ?> (<?= (int) $catQtd ?>)
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <div id="vitCatalogResults">
        <?php if (! empty($produtos)) : ?>
            <div class="vit-section-head">
                <div class="vit-section-head-left">
                    <h2><?= htmlspecialchars($cTitulo, ENT_QUOTES, 'UTF-8') ?></h2>
                    <?php if ($cSub !== '') : ?>
                        <p class="vit-section-sub"><?= htmlspecialchars($cSub, ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                </div>
                <div class="vit-section-head-actions">
                    <span class="vit-section-count"><?= $qtdProdTot ?> <?= $qtdProdTot === 1 ? 'item' : 'itens' ?></span>
                    <?php if ($cLayout === 'carousel' && count($produtos) > 1) : ?>
                        <div class="vit-carousel-nav-group">
                            <button type="button" class="vit-carousel-nav-btn" data-carousel-dir="-1" aria-label="Rolar produtos para a esquerda"><i class="bx bx-chevron-left"></i></button>
                            <button type="button" class="vit-carousel-nav-btn" data-carousel-dir="1" aria-label="Rolar produtos para a direita"><i class="bx bx-chevron-right"></i></button>
                        </div>
                    <?php endif; ?>
                    <?php if ($cMostrarVerTodos) : ?>
                        <a href="<?= htmlspecialchars($urlProdutosLink, ENT_QUOTES, 'UTF-8') ?>" class="vit-see-all-link">Ver todos <i class="bx bx-right-arrow-alt"></i></a>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($cLayout === 'carousel') : ?>
                <div class="mapos-scroll-hint-wrap vit-cards-carousel-wrap">
                    <div class="vit-cards-carousel" data-mapos-scroll-hint="1" data-msh-nudge="0">
                        <?php foreach ($produtos as $p) : ?>
                            <?php $this->load->view('loja/partials/produto_card', ['p' => $p, 'mostrarPrecoCfg' => $mostrarPrecoCfg, 'mostrarEstoqueCfg' => $mostrarEstoqueCfg, 'cfg' => $cfg]); ?>
                        <?php endforeach; ?>
                        <?php if ($cMostrarVerTodos && $cRestantes > 0) : ?>
                            <a href="<?= htmlspecialchars($urlProdutosLink, ENT_QUOTES, 'UTF-8') ?>" class="vit-carousel-more-card">
                                <span class="vit-more-ic"><i class="bx bx-right-arrow-alt"></i></span>
                                <strong>Ver todos os produtos</strong>
                                <span>+<?= $cRestantes ?> no catálogo</span>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php else : ?>
                <div class="vit-grid">
                    <?php foreach ($produtos as $p) : ?>
                        <?php $this->load->view('loja/partials/produto_card', ['p' => $p, 'mostrarPrecoCfg' => $mostrarPrecoCfg, 'mostrarEstoqueCfg' => $mostrarEstoqueCfg, 'cfg' => $cfg]); ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if ($cMostrarPag && $totPg > 1) :
                $mkPgUrl = static function (int $pNum) use ($buildFilterUrl, $filtro_tipo, $filtro_cat, $filtro_q, $filtro_ordem) {
                    return $buildFilterUrl([
                        'tipo' => $filtro_tipo !== 'todos' ? $filtro_tipo : '',
                        'cat' => $filtro_cat,
                        'q' => $filtro_q,
                        'ordem' => $filtro_ordem !== 'destaque' ? $filtro_ordem : '',
                        'pg' => $pNum > 1 ? $pNum : '',
                    ]) . '#catalogo';
                };
                $winStart = max(2, $curPg - 1);
                $winEnd = min($totPg - 1, $curPg + 1);
            ?>
                <nav class="vit-pagination-bar<?= $cLayout === 'carousel' ? ' is-compact' : '' ?>" aria-label="Paginação do catálogo">
                    <div class="vit-pag-info">Mostrando <strong><?= $itemIni ?>–<?= $itemFim ?></strong> de <strong><?= $qtdProdTot ?></strong> produtos</div>
                    <div class="vit-pag-controls">
                        <?php if ($curPg > 1) : ?>
                            <a href="<?= htmlspecialchars($mkPgUrl($curPg - 1), ENT_QUOTES, 'UTF-8') ?>" class="vit-pag-btn is-nav vit-page-link" data-pg="<?= $curPg - 1 ?>"><i class="bx bx-chevron-left"></i> <span>Anterior</span></a>
                        <?php else : ?>
                            <span class="vit-pag-btn is-nav is-disabled" aria-disabled="true"><i class="bx bx-chevron-left"></i> <span>Anterior</span></span>
                        <?php endif; ?>
                        <a href="<?= htmlspecialchars($mkPgUrl(1), ENT_QUOTES, 'UTF-8') ?>" class="vit-pag-btn vit-page-link<?= $curPg === 1 ? ' is-active' : '' ?>" data-pg="1">1</a>
                        <?php if ($winStart > 2) : ?><span class="vit-pag-ellipsis">…</span><?php endif; ?>
                        <?php for ($iPg = $winStart; $iPg <= $winEnd; $iPg++) : ?>
                            <a href="<?= htmlspecialchars($mkPgUrl($iPg), ENT_QUOTES, 'UTF-8') ?>" class="vit-pag-btn vit-page-link<?= $iPg === $curPg ? ' is-active' : '' ?>" data-pg="<?= $iPg ?>"><?= $iPg ?></a>
                        <?php endfor; ?>
                        <?php if ($winEnd < $totPg - 1) : ?><span class="vit-pag-ellipsis">…</span><?php endif; ?>
                        <?php if ($totPg > 1) : ?>
                            <a href="<?= htmlspecialchars($mkPgUrl($totPg), ENT_QUOTES, 'UTF-8') ?>" class="vit-pag-btn vit-page-link<?= $curPg === $totPg ? ' is-active' : '' ?>" data-pg="<?= $totPg ?>"><?= $totPg ?></a>
                        <?php endif; ?>
                        <?php if ($curPg < $totPg) : ?>
                            <a href="<?= htmlspecialchars($mkPgUrl($curPg + 1), ENT_QUOTES, 'UTF-8') ?>" class="vit-pag-btn is-nav vit-page-link" data-pg="<?= $curPg + 1 ?>"><span>Próxima</span> <i class="bx bx-chevron-right"></i></a>
                        <?php else : ?>
                            <span class="vit-pag-btn is-nav is-disabled" aria-disabled="true"><span>Próxima</span> <i class="bx bx-chevron-right"></i></span>
                        <?php endif; ?>
                    </div>
                </nav>
            <?php endif; ?>
        <?php endif; ?>

        <?php if ($temQualquerFiltro && $exibirServicosCfg && $filtro_tipo !== 'produtos' && ! empty($servicos)) : ?>
            <?php $renderServicosSection([], true); ?>
        <?php endif; ?>

        <?php if (empty($produtos) && empty($servicos)) : ?>
            <div style="text-align:center; padding:48px 16px;">
                <i class="bx bx-search-alt" style="font-size:40px; color:var(--vit-muted);"></i>
                <h3 style="margin:8px 0 6px;">Nenhum item encontrado</h3>
                <p style="color:var(--vit-muted); margin-bottom:14px;">Tente outro termo na busca ou fale direto com nossa equipe no WhatsApp.</p>
                <a href="<?= htmlspecialchars($url_home, ENT_QUOTES, 'UTF-8') ?>" class="vit-hero-cta" style="background:var(--vit-primary); color:#fff;">Limpar Filtros</a>
            </div>
        <?php endif; ?>
        </div>
    </section>
<?php endforeach; ?>
</div>
