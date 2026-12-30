<?php
$isDark = in_array((string) ($configuration['app_theme'] ?? ''), ['puredark', 'darkviolet', 'darkorange'], true);
$f = $filtros ?? [];
$rel = $relatorio ?? [];
$modo = (string) ($rel['modo'] ?? 'lista');
$per = $rel['periodo'] ?? ['periodo' => '30dias', 'dataInicial' => '', 'dataFinal' => '', 'label' => 'Últimos 30 dias'];
$k = $rel['kpis'] ?? [];
$categoriasLista = $rel['categorias_lista'] ?? [];
$sortAtivo = (string) ($rel['sort'] ?? ($f['sort'] ?? 'faturamento'));
$dirAtivo = (string) ($rel['dir'] ?? ($f['dir'] ?? 'desc'));
$totalReg = (int) ($rel['total_registros'] ?? 0);

$esc = static fn ($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
$fmtBrl = static fn ($v) => 'R$ ' . number_format((float) $v, 2, ',', '.');
$fmtPct = static fn ($v) => number_format((float) $v, 1, ',', '.') . '%';
$fmtQtd = static fn ($v) => fmod((float) $v, 1.0) == 0.0 ? number_format((float) $v, 0, ',', '.') : number_format((float) $v, 2, ',', '.');
$fmtData = static fn ($d) => ($d && $d !== '0000-00-00') ? date('d/m/Y', strtotime($d)) : '—';

$periodos = [
    'hoje' => 'Hoje',
    '7dias' => '7 dias',
    '30dias' => '30 dias',
    '90dias' => '90 dias',
    'mes' => 'Este mês',
    'mes_anterior' => 'Mês anterior',
    '12meses' => '12 meses',
    'todos' => 'Tudo',
];
$queryAtual = array_filter([
    'periodo' => $per['periodo'],
    'dataInicial' => $f['dataInicial'] ?? '',
    'dataFinal' => $f['dataFinal'] ?? '',
    'produto_id' => $f['produto_id'] ?? '',
    'busca' => $f['busca'] ?? '',
    'categoria' => $f['categoria'] ?? '',
    'estoque_status' => $f['estoque_status'] ?? '',
    'sort' => $sortAtivo,
    'dir' => $dirAtivo,
    'precoInicial' => $f['precoInicial'] ?? '',
    'precoFinal' => $f['precoFinal'] ?? '',
    'estoqueInicial' => $f['estoqueInicial'] ?? '',
    'estoqueFinal' => $f['estoqueFinal'] ?? '',
], static fn ($v) => $v !== '' && $v !== null && $v !== 0);
$sortUrl = static function (string $col) use ($queryAtual, $sortAtivo, $dirAtivo): string {
    $defaultDir = in_array($col, ['descricao', 'estoque'], true) ? 'asc' : 'desc';
    $nextDir = ($sortAtivo === $col) ? ($dirAtivo === 'asc' ? 'desc' : 'asc') : $defaultDir;
    return site_url('relatorios/produtos?' . http_build_query(array_merge($queryAtual, ['sort' => $col, 'dir' => $nextDir])));
};
$sortIcon = static function (string $col) use ($sortAtivo, $dirAtivo): string {
    if ($sortAtivo !== $col) {
        return 'bx bx-sort-alt-2';
    }
    return $dirAtivo === 'asc' ? 'bx bx-chevron-up' : 'bx bx-chevron-down';
};
$urlXls = site_url('relatorios/produtos?' . http_build_query(array_merge($queryAtual, ['format' => 'xls'])));
$urlPdfCustom = site_url('relatorios/produtosCustom?' . http_build_query([
    'descricao' => ($modo === 'produto_unico' ? ($rel['produto']['descricao'] ?? '') : ($f['busca'] ?? '')),
    'precoInicial' => $f['precoInicial'] ?? '',
    'precoFinal' => $f['precoFinal'] ?? '',
    'estoqueInicial' => $f['estoqueInicial'] ?? '',
    'estoqueFinal' => $f['estoqueFinal'] ?? '',
]));
?>
<link rel="stylesheet" href="<?= base_url('assets/js/jquery-ui/css/smoothness/jquery-ui-1.9.2.custom.css') ?>" />
<link rel="stylesheet" href="<?= base_url('assets/css/relatorios-erp.css?v=' . (@filemtime(FCPATH . 'assets/css/relatorios-erp.css') ?: '1')) ?>">

<div class="rerp-root<?= $isDark ? ' is-dark' : '' ?>">
    <div class="rerp-header">
        <div class="rerp-title-wrap">
            <span class="rerp-title-icon"><i class="bx bx-box"></i></span>
            <div>
                <h5><?= $modo === 'produto_unico' ? 'Raio-X do Produto' : 'Relatório de Produtos &amp; Estoque' ?></h5>
                <div class="rerp-title-sub">
                    <?= $esc($per['label']) ?><?= ($per['dataInicial'] || $per['dataFinal']) ? (' · ' . $fmtData($per['dataInicial']) . ' até ' . $fmtData($per['dataFinal'])) : '' ?>
                </div>
            </div>
        </div>
        <div class="rerp-header-actions">
            <a href="<?= site_url('relatorios') ?>" class="button btn btn-warning">
                <span class="button__icon"><i class="bx bx-arrow-back"></i></span>
                <span class="button__text2">Central</span>
            </a>
            <a href="<?= $urlXls ?>" class="button btn btn-success">
                <span class="button__icon"><i class="bx bx-spreadsheet"></i></span>
                <span class="button__text2">Excel</span>
            </a>
            <a target="_blank" href="<?= $urlPdfCustom ?>" class="button btn btn-inverse">
                <span class="button__icon"><i class="bx bxs-file-pdf"></i></span>
                <span class="button__text2">PDF</span>
            </a>
        </div>
    </div>

    <div class="rerp-card">
        <div class="rerp-pills js-rerp-scroll" style="margin-bottom:12px;">
            <?php foreach ($periodos as $pKey => $pLbl) :
                $qP = array_merge($queryAtual, ['periodo' => $pKey]);
                unset($qP['dataInicial'], $qP['dataFinal']);
            ?>
                <a href="<?= site_url('relatorios/produtos?' . http_build_query($qP)) ?>" class="rerp-pill<?= $per['periodo'] === $pKey ? ' is-active' : '' ?>"><?= $esc($pLbl) ?></a>
            <?php endforeach; ?>
        </div>
        <form action="<?= site_url('relatorios/produtos') ?>" method="get" id="formRelProdErp" style="margin:0;">
            <input type="hidden" name="periodo" value="<?= $esc($per['periodo'] === 'personalizado' ? 'personalizado' : $per['periodo']) ?>" id="relProdPeriodo" />
            <input type="hidden" name="produto_id" id="relProdId" value="<?= (int) ($f['produto_id'] ?? 0) ?>" />
            <input type="hidden" name="sort" id="relProdSort" value="<?= $esc($sortAtivo) ?>" />
            <input type="hidden" name="dir" id="relProdDir" value="<?= $esc($dirAtivo) ?>" />
            <div class="rerp-filter-card-grid">
                <div class="rerp-field rerp-span-2">
                    <label for="relProdBusca">Produto específico ou busca</label>
                    <input type="text" id="relProdBusca" name="busca" value="<?= $esc($modo === 'produto_unico' ? ($rel['produto']['descricao'] ?? '') : ($f['busca'] ?? '')) ?>" placeholder="Digite para abrir o Raio-X ou filtrar por nome / código..." autocomplete="off" />
                </div>
                <div class="rerp-field">
                    <label for="relProdDataIni">De</label>
                    <input type="date" id="relProdDataIni" name="dataInicial" value="<?= $esc($f['dataInicial'] ?? '') ?>" />
                </div>
                <div class="rerp-field">
                    <label for="relProdDataFim">Até</label>
                    <input type="date" id="relProdDataFim" name="dataFinal" value="<?= $esc($f['dataFinal'] ?? '') ?>" />
                </div>
                <?php if ($modo !== 'produto_unico') : ?>
                    <div class="rerp-field">
                        <label for="relProdCat">Categoria</label>
                        <select id="relProdCat" name="categoria">
                            <option value="">Todas</option>
                            <?php foreach ($categoriasLista as $catOpt) : ?>
                                <option value="<?= $esc($catOpt) ?>"<?= strcasecmp((string) ($f['categoria'] ?? ''), (string) $catOpt) === 0 ? ' selected' : '' ?>><?= $esc($catOpt) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="rerp-field">
                        <label for="relProdStatus">Situação no período</label>
                        <select id="relProdStatus" name="estoque_status">
                            <option value="todos"<?= ($f['estoque_status'] ?? 'todos') === 'todos' ? ' selected' : '' ?>>Todos os produtos</option>
                            <option value="com_saida"<?= ($f['estoque_status'] ?? '') === 'com_saida' ? ' selected' : '' ?>>Com vendas / saídas</option>
                            <option value="sem_saida"<?= ($f['estoque_status'] ?? '') === 'sem_saida' ? ' selected' : '' ?>>Sem saídas no período</option>
                            <option value="minimo"<?= ($f['estoque_status'] ?? '') === 'minimo' ? ' selected' : '' ?>>Estoque mínimo / crítico</option>
                        </select>
                    </div>
                <?php endif; ?>
            </div>
            <div class="rerp-filter-footer">
                <?php if ($modo !== 'produto_unico') : ?>
                    <a href="<?= site_url('relatorios/produtos') ?>" class="button btn btn-warning">
                        <span class="button__icon"><i class="bx bx-brush-alt"></i></span>
                        <span class="button__text2">Limpar</span>
                    </a>
                    <a target="_blank" href="<?= site_url('relatorios/produtosRapidMin') ?>" class="button btn btn-info">
                        <span class="button__icon"><i class="bx bx-error-circle"></i></span>
                        <span class="button__text2">PDF Mínimo</span>
                    </a>
                <?php endif; ?>
                <button type="submit" class="button btn btn-primary">
                    <span class="button__icon"><i class="bx bx-search"></i></span>
                    <span class="button__text2">Aplicar</span>
                </button>
            </div>
        </form>
    </div>

    <?php if ($modo === 'produto_unico') :
        $prod = $rel['produto'];
        $movs = $rel['movimentacoes'] ?? [];
        $evol = $rel['evolucao'] ?? [];
        $qVoltar = $queryAtual;
        unset($qVoltar['produto_id'], $qVoltar['busca']);
    ?>
        <div class="rerp-focus-banner">
            <div class="rerp-focus-main">
                <span class="rerp-focus-icon"><i class="bx bx-package"></i></span>
                <div style="min-width:0;">
                    <h6 class="rerp-focus-title"><?= $esc($prod['descricao']) ?></h6>
                    <div class="rerp-focus-meta">
                        <span><strong>ID:</strong> #<?= (int) $prod['idProdutos'] ?></span>
                        <?php if ($prod['codDeBarra'] !== '') : ?><span><strong>Código:</strong> <?= $esc($prod['codDeBarra']) ?></span><?php endif; ?>
                        <?php if (($prod['categoria'] ?? '') !== '') : ?><span><strong>Categoria:</strong> <?= $esc($prod['categoria']) ?></span><?php endif; ?>
                        <span><strong>Estoque atual:</strong> <?php if (! empty($prod['sempre_estoque'])) : ?><span class="rerp-badge is-inf" title="Sempre em estoque">∞</span><?php else : ?><?= $fmtQtd($prod['estoque']) ?> un.<?php endif; ?></span>
                        <span><strong>Custo:</strong> <?= $fmtBrl($prod['precoCompra']) ?></span>
                        <span><strong>Venda:</strong> <?= $fmtBrl($prod['precoVenda']) ?></span>
                        <span><strong>Margem cadastro:</strong> <?= $fmtPct($prod['margem_cadastro_pct']) ?></span>
                    </div>
                </div>
            </div>
            <div class="rerp-focus-actions">
                <a href="<?= site_url('produtos/visualizar/' . (int) $prod['idProdutos']) ?>" class="button btn btn-primary">
                    <span class="button__icon"><i class="bx bx-show"></i></span>
                    <span class="button__text2">Ver Cadastro</span>
                </a>
                <a href="<?= site_url('relatorios/produtos?' . http_build_query($qVoltar)) ?>" class="button btn btn-warning">
                    <span class="button__icon"><i class="bx bx-list-ul"></i></span>
                    <span class="button__text2">Todos</span>
                </a>
            </div>
        </div>

        <div class="rerp-kpis">
            <div class="rerp-kpi">
                <span class="rerp-kpi-lbl">Qtd Vendida</span>
                <span class="rerp-kpi-val is-accent"><?= $fmtQtd($k['qtd_vendida'] ?? 0) ?> un.</span>
                <span class="rerp-kpi-sub"><?= (int) ($k['qtd_vendas'] ?? 0) ?> vendas · <?= (int) ($k['qtd_os'] ?? 0) ?> O.S.</span>
            </div>
            <div class="rerp-kpi">
                <span class="rerp-kpi-lbl">Faturamento</span>
                <span class="rerp-kpi-val is-accent"><?= $fmtBrl($k['faturamento'] ?? 0) ?></span>
                <span class="rerp-kpi-sub">Preço médio: <?= $fmtBrl($k['preco_medio'] ?? 0) ?></span>
            </div>
            <div class="rerp-kpi">
                <span class="rerp-kpi-lbl">Custo Total</span>
                <span class="rerp-kpi-val"><?= $fmtBrl($k['custo_total'] ?? 0) ?></span>
                <span class="rerp-kpi-sub">CMV do período</span>
            </div>
            <div class="rerp-kpi">
                <span class="rerp-kpi-lbl">Lucro Líquido</span>
                <span class="rerp-kpi-val <?= (float) ($k['lucro'] ?? 0) >= 0 ? 'is-pos' : 'is-neg' ?>"><?= $fmtBrl($k['lucro'] ?? 0) ?></span>
                <span class="rerp-kpi-sub">Margem: <?= $fmtPct($k['margem_pct'] ?? 0) ?></span>
            </div>
            <div class="rerp-kpi">
                <span class="rerp-kpi-lbl">Última Saída</span>
                <span class="rerp-kpi-val" style="font-size:17px;"><?= $fmtData($k['ultima_saida'] ?? '') ?></span>
                <span class="rerp-kpi-sub">Data mais recente</span>
            </div>
        </div>

        <?php if (! empty($evol)) : ?>
            <div class="rerp-card">
                <h6 class="rerp-card-title" style="margin-bottom:10px;"><i class="bx bx-line-chart"></i> Evolução de Vendas e Lucro deste Produto</h6>
                <div class="rerp-chart-box" style="height:240px;"><canvas id="chartProdRaioX"></canvas></div>
            </div>
        <?php endif; ?>

        <div class="rerp-card">
            <h6 class="rerp-card-title" style="margin-bottom:10px;"><i class="bx bx-history"></i> Histórico de Saídas · <?= $totalReg ?> <?= $totalReg === 1 ? 'registro' : 'registros' ?></h6>
            <?php if ($totalReg > 250) : ?>
                <div class="rerp-limit-note"><i class="bx bx-info-circle"></i> Exibindo os 250 registros mais recentes em tela. KPIs e exportação Excel consideram todo o período filtrado.</div>
            <?php endif; ?>
            <?php if (empty($movs)) : ?>
                <div class="rerp-empty">Nenhuma venda ou O.S. com este produto no período selecionado.</div>
            <?php else : ?>
                <div class="rerp-desktop-view">
                    <div class="rerp-table-wrap">
                        <table class="rerp-table is-nowrap">
                            <thead>
                                <tr>
                                    <th>Data</th>
                                    <th>Documento</th>
                                    <th>Cliente</th>
                                    <th class="tc">Qtd</th>
                                    <th class="tr">Unitário</th>
                                    <th class="tr">Total</th>
                                    <th class="tr">Custo</th>
                                    <th class="tr">Lucro</th>
                                    <th class="tc">Margem</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($movs as $mv) :
                                    $docUrl = $mv['origem'] === 'venda' ? site_url('vendas/visualizar/' . (int) $mv['doc_id']) : site_url('os/visualizar/' . (int) $mv['doc_id']);
                                    $docLbl = ($mv['origem'] === 'venda' ? 'Venda #' : 'O.S. #') . (int) $mv['doc_id'];
                                    $cliTitle = $mv['cliente_nome'] . ($mv['variacao_nome'] !== '' ? (' · ' . $mv['variacao_nome']) : '');
                                ?>
                                    <tr>
                                        <td><?= $fmtData($mv['data']) ?></td>
                                        <td><a class="rerp-entity-link" href="<?= $docUrl ?>"><span class="rerp-badge <?= $mv['origem'] === 'venda' ? 'is-b' : 'is-warn' ?>"><?= $esc($docLbl) ?></span></a></td>
                                        <td class="rerp-prod-cell" title="<?= $esc($cliTitle) ?>">
                                            <?php if ((int) $mv['clientes_id'] > 0) : ?>
                                                <a class="rerp-entity-link" href="<?= site_url('clientes/visualizar/' . (int) $mv['clientes_id']) ?>"><?= $esc($mv['cliente_nome']) ?></a>
                                            <?php else : ?>
                                                <?= $esc($mv['cliente_nome']) ?>
                                            <?php endif; ?>
                                        </td>
                                        <td class="tc"><strong><?= $fmtQtd($mv['quantidade']) ?></strong></td>
                                        <td class="tr"><?= $fmtBrl($mv['preco_unit']) ?></td>
                                        <td class="tr"><strong><?= $fmtBrl($mv['total_liquido']) ?></strong></td>
                                        <td class="tr"><?= $fmtBrl($mv['custo_total']) ?></td>
                                        <td class="tr <?= $mv['lucro'] >= 0 ? 'rerp-val-pos' : 'rerp-val-neg' ?>"><?= $fmtBrl($mv['lucro']) ?></td>
                                        <td class="tc"><span class="rerp-badge <?= $mv['margem_pct'] < 0 ? 'is-neg' : ($mv['margem_pct'] < 15 ? 'is-warn' : 'is-a') ?>"><?= $fmtPct($mv['margem_pct']) ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="rerp-mobile-view">
                    <div class="rerp-mobile-grid">
                        <?php foreach ($movs as $mv) :
                            $docUrl = $mv['origem'] === 'venda' ? site_url('vendas/visualizar/' . (int) $mv['doc_id']) : site_url('os/visualizar/' . (int) $mv['doc_id']);
                            $docLbl = ($mv['origem'] === 'venda' ? 'Venda #' : 'O.S. #') . (int) $mv['doc_id'];
                        ?>
                            <div class="rerp-mcard">
                                <div class="rerp-mcard-title">
                                    <a class="rerp-entity-link" href="<?= $docUrl ?>"><?= $esc($docLbl) ?></a>
                                    <span class="rerp-badge <?= $mv['margem_pct'] < 0 ? 'is-neg' : 'is-a' ?>"><?= $fmtPct($mv['margem_pct']) ?></span>
                                </div>
                                <div class="rerp-mcard-sub"><?= $fmtData($mv['data']) ?><?= $mv['variacao_nome'] !== '' ? (' · ' . $esc($mv['variacao_nome'])) : '' ?></div>
                                <div class="rerp-mcard-row"><span>Cliente</span><strong><?php if ((int) $mv['clientes_id'] > 0) : ?><a class="rerp-entity-link" href="<?= site_url('clientes/visualizar/' . (int) $mv['clientes_id']) ?>"><?= $esc($mv['cliente_nome']) ?></a><?php else : ?><?= $esc($mv['cliente_nome']) ?><?php endif; ?></strong></div>
                                <div class="rerp-mcard-row"><span>Qtd / Total</span><strong><?= $fmtQtd($mv['quantidade']) ?> un. · <?= $fmtBrl($mv['total_liquido']) ?></strong></div>
                                <div class="rerp-mcard-row"><span>Lucro</span><strong class="<?= $mv['lucro'] >= 0 ? 'rerp-val-pos' : 'rerp-val-neg' ?>"><?= $fmtBrl($mv['lucro']) ?></strong></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>

    <?php else :
        $itens = $rel['itens'] ?? [];
    ?>
        <div class="rerp-kpis">
            <div class="rerp-kpi">
                <span class="rerp-kpi-lbl">Produtos Listados</span>
                <span class="rerp-kpi-val is-accent"><?= (int) ($k['total_produtos'] ?? 0) ?></span>
                <span class="rerp-kpi-sub">Filtro atual</span>
            </div>
            <div class="rerp-kpi">
                <span class="rerp-kpi-lbl">Estoque Crítico</span>
                <span class="rerp-kpi-val <?= (int) ($k['estoque_critico'] ?? 0) > 0 ? 'is-warn' : 'is-pos' ?>"><?= (int) ($k['estoque_critico'] ?? 0) ?></span>
                <span class="rerp-kpi-sub">Abaixo ou no mínimo</span>
            </div>
            <div class="rerp-kpi">
                <span class="rerp-kpi-lbl">Capital em Estoque</span>
                <span class="rerp-kpi-val"><?= $fmtBrl($k['capital_estoque'] ?? 0) ?></span>
                <span class="rerp-kpi-sub">A preço de custo</span>
            </div>
            <div class="rerp-kpi">
                <span class="rerp-kpi-lbl">Qtd Vendida</span>
                <span class="rerp-kpi-val is-accent"><?= $fmtQtd($k['qtd_vendida_periodo'] ?? 0) ?> un.</span>
                <span class="rerp-kpi-sub">No período</span>
            </div>
            <div class="rerp-kpi">
                <span class="rerp-kpi-lbl">Faturamento</span>
                <span class="rerp-kpi-val is-accent"><?= $fmtBrl($k['faturamento_periodo'] ?? 0) ?></span>
                <span class="rerp-kpi-sub">Vendas + O.S.</span>
            </div>
            <div class="rerp-kpi">
                <span class="rerp-kpi-lbl">Lucro Líquido</span>
                <span class="rerp-kpi-val <?= (float) ($k['lucro_periodo'] ?? 0) >= 0 ? 'is-pos' : 'is-neg' ?>"><?= $fmtBrl($k['lucro_periodo'] ?? 0) ?></span>
                <span class="rerp-kpi-sub">No período</span>
            </div>
        </div>

        <div class="rerp-card">
            <h6 class="rerp-card-title" style="margin-bottom:10px;"><i class="bx bx-list-check"></i> Desempenho por Produto · <?= $totalReg ?> <?= $totalReg === 1 ? 'item' : 'itens' ?></h6>
            <?php if ($totalReg > 250) : ?>
                <div class="rerp-limit-note"><i class="bx bx-info-circle"></i> Exibindo os 250 principais registros em tela. Use a busca ou ordenação para localizar itens específicos, ou exporte para Excel.</div>
            <?php endif; ?>
            <?php if (empty($itens)) : ?>
                <div class="rerp-empty">Nenhum produto encontrado com os filtros aplicados.</div>
            <?php else : ?>
                <div class="rerp-desktop-view">
                    <div class="rerp-table-wrap">
                        <table class="rerp-table is-nowrap">
                            <thead>
                                <tr>
                                    <th><a class="rerp-sort-link<?= $sortAtivo === 'descricao' ? ' is-active' : '' ?>" href="<?= $sortUrl('descricao') ?>">Produto <i class="<?= $sortIcon('descricao') ?>"></i></a></th>
                                    <th class="tc"><a class="rerp-sort-link<?= $sortAtivo === 'estoque' ? ' is-active' : '' ?>" href="<?= $sortUrl('estoque') ?>">Estoque <i class="<?= $sortIcon('estoque') ?>"></i></a></th>
                                    <th class="tr"><a class="rerp-sort-link<?= $sortAtivo === 'precoVenda' ? ' is-active' : '' ?>" href="<?= $sortUrl('precoVenda') ?>">Preço <i class="<?= $sortIcon('precoVenda') ?>"></i></a></th>
                                    <th class="tc"><a class="rerp-sort-link<?= $sortAtivo === 'qtd_vendida' ? ' is-active' : '' ?>" href="<?= $sortUrl('qtd_vendida') ?>">Vendidos <i class="<?= $sortIcon('qtd_vendida') ?>"></i></a></th>
                                    <th class="tr"><a class="rerp-sort-link<?= $sortAtivo === 'faturamento' ? ' is-active' : '' ?>" href="<?= $sortUrl('faturamento') ?>">Faturamento <i class="<?= $sortIcon('faturamento') ?>"></i></a></th>
                                    <th class="tr"><a class="rerp-sort-link<?= $sortAtivo === 'lucro' ? ' is-active' : '' ?>" href="<?= $sortUrl('lucro') ?>">Lucro <i class="<?= $sortIcon('lucro') ?>"></i></a></th>
                                    <th class="tc"><a class="rerp-sort-link<?= $sortAtivo === 'margem_pct' ? ' is-active' : '' ?>" href="<?= $sortUrl('margem_pct') ?>">Margem <i class="<?= $sortIcon('margem_pct') ?>"></i></a></th>
                                    <th class="tc"><a class="rerp-sort-link<?= $sortAtivo === 'ultima_saida' ? ' is-active' : '' ?>" href="<?= $sortUrl('ultima_saida') ?>">Última <i class="<?= $sortIcon('ultima_saida') ?>"></i></a></th>
                                    <th class="tc">Ação</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($itens as $it) :
                                    $pid = (int) $it['idProdutos'];
                                    $raioxUrl = site_url('relatorios/produtos?' . http_build_query(array_merge($queryAtual, ['produto_id' => $pid])));
                                    $metaProd = array_filter([$it['categoria'] ?? '', $it['codDeBarra'] ?? ''], static fn ($v) => $v !== '');
                                    $prodTitle = $it['descricao'] . (! empty($metaProd) ? (' · ' . implode(' · ', $metaProd)) : '');
                                    $isInf = ! empty($it['sempre_estoque']);
                                ?>
                                    <tr>
                                        <td class="rerp-prod-cell" title="<?= $esc($prodTitle) ?>">
                                            <a class="rerp-entity-link" href="<?= site_url('produtos/visualizar/' . $pid) ?>"><?= $esc($it['descricao']) ?></a>
                                        </td>
                                        <td class="tc">
                                            <?php if ($isInf) : ?>
                                                <span class="rerp-badge is-inf" title="Sempre em estoque">∞</span>
                                            <?php else : ?>
                                                <span class="rerp-badge <?= $it['estoque_critico'] ? 'is-neg' : 'is-a' ?>"><?= $fmtQtd($it['estoque']) ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="tr"><?= $fmtBrl($it['precoVenda']) ?></td>
                                        <td class="tc"><strong><?= $fmtQtd($it['qtd_vendida']) ?></strong></td>
                                        <td class="tr"><?= $fmtBrl($it['faturamento']) ?></td>
                                        <td class="tr <?= $it['lucro'] >= 0 ? 'rerp-val-pos' : 'rerp-val-neg' ?>"><?= $fmtBrl($it['lucro']) ?></td>
                                        <td class="tc"><?= $it['faturamento'] > 0 ? ('<span class="rerp-badge ' . ($it['margem_pct'] < 0 ? 'is-neg' : ($it['margem_pct'] < 15 ? 'is-warn' : 'is-a')) . '">' . $fmtPct($it['margem_pct']) . '</span>') : '—' ?></td>
                                        <td class="tc"><?= $fmtData($it['ultima_saida']) ?></td>
                                        <td class="tc">
                                            <a class="rerp-quick-action-btn" href="<?= $raioxUrl ?>"><i class="bx bx-search-alt"></i> Raio-X</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="rerp-mobile-view">
                    <?php
                        $sortOpts = [
                            'faturamento' => 'Ordenar: Faturamento',
                            'lucro' => 'Ordenar: Lucro',
                            'qtd_vendida' => 'Ordenar: Vendidos',
                            'estoque' => 'Ordenar: Estoque',
                            'precoVenda' => 'Ordenar: Preço',
                            'margem_pct' => 'Ordenar: Margem',
                            'ultima_saida' => 'Ordenar: Última saída',
                            'descricao' => 'Ordenar: Nome',
                        ];
                        $toggleDirUrl = site_url('relatorios/produtos?' . http_build_query(array_merge($queryAtual, ['sort' => $sortAtivo, 'dir' => $dirAtivo === 'asc' ? 'desc' : 'asc'])));
                    ?>
                    <div class="rerp-mobile-sort">
                        <select id="relProdSortMobile" aria-label="Ordenar produtos">
                            <?php foreach ($sortOpts as $sk => $sl) : ?>
                                <option value="<?= $esc($sk) ?>"<?= $sortAtivo === $sk ? ' selected' : '' ?>><?= $esc($sl) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <a href="<?= $toggleDirUrl ?>" class="rerp-mobile-sort-dir" title="Inverter ordem" aria-label="Inverter ordem">
                            <i class="bx <?= $dirAtivo === 'asc' ? 'bx-sort-up' : 'bx-sort-down' ?>"></i>
                        </a>
                    </div>
                    <div class="rerp-mobile-grid">
                        <?php foreach ($itens as $it) :
                            $pid = (int) $it['idProdutos'];
                            $raioxUrl = site_url('relatorios/produtos?' . http_build_query(array_merge($queryAtual, ['produto_id' => $pid])));
                            $isInf = ! empty($it['sempre_estoque']);
                        ?>
                            <div class="rerp-mcard">
                                <div class="rerp-mcard-title">
                                    <a class="rerp-entity-link" href="<?= site_url('produtos/visualizar/' . $pid) ?>"><?= $esc($it['descricao']) ?></a>
                                    <?php if ($isInf) : ?>
                                        <span class="rerp-badge is-inf" title="Sempre em estoque">∞</span>
                                    <?php else : ?>
                                        <span class="rerp-badge <?= $it['estoque_critico'] ? 'is-neg' : 'is-a' ?>"><?= $fmtQtd($it['estoque']) ?> un.</span>
                                    <?php endif; ?>
                                </div>
                                <?php if (($it['categoria'] ?? '') !== '') : ?><div class="rerp-mcard-sub"><?= $esc($it['categoria']) ?></div><?php endif; ?>
                                <div class="rerp-mcard-row"><span>Preço / Vendidos</span><strong><?= $fmtBrl($it['precoVenda']) ?> · <?= $fmtQtd($it['qtd_vendida']) ?> un.</strong></div>
                                <div class="rerp-mcard-row"><span>Faturamento</span><strong><?= $fmtBrl($it['faturamento']) ?></strong></div>
                                <div class="rerp-mcard-row"><span>Lucro</span><strong class="<?= $it['lucro'] >= 0 ? 'rerp-val-pos' : 'rerp-val-neg' ?>"><?= $fmtBrl($it['lucro']) ?></strong></div>
                                <div class="rerp-mcard-row"><span>Última saída</span><strong><?= $fmtData($it['ultima_saida']) ?></strong></div>
                                <div class="rerp-mcard-actions">
                                    <a class="rerp-quick-action-btn" href="<?= $raioxUrl ?>"><i class="bx bx-search-alt"></i> Raio-X</a>
                                    <a class="rerp-quick-action-btn" href="<?= site_url('produtos/visualizar/' . $pid) ?>"><i class="bx bx-show"></i> Cadastro</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<script src="<?= base_url('assets/js/jquery-ui/js/jquery-ui-1.9.2.custom.js') ?>"></script>
<?php if ($modo === 'produto_unico' && ! empty($evol)) : ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@3.7.0/dist/chart.min.js"></script>
<?php endif; ?>
<script>
$(document).ready(function () {
    var selectedLabel = $('#relProdId').val() > 0 ? ($('#relProdBusca').val() || '').trim() : '';
    $('#relProdBusca').autocomplete({
        source: <?= json_encode(site_url('os/autoCompleteProduto')) ?>,
        minLength: 2,
        select: function (event, ui) {
            $('#relProdId').val(ui.item.id || '');
            selectedLabel = (ui.item.value || ui.item.label || '').trim();
        }
    }).on('input', function () {
        if ($(this).val().trim() !== selectedLabel) {
            $('#relProdId').val('');
        }
    });

    $('#relProdDataIni, #relProdDataFim').on('change', function () {
        if ($('#relProdDataIni').val() || $('#relProdDataFim').val()) {
            $('#relProdPeriodo').val('personalizado');
        }
    });

    $('#relProdSortMobile').on('change', function () {
        var col = $(this).val() || 'faturamento';
        $('#relProdSort').val(col);
        $('#relProdDir').val((col === 'descricao' || col === 'estoque') ? 'asc' : 'desc');
        $('#formRelProdErp').trigger('submit');
    });

    <?php if ($modo === 'produto_unico' && ! empty($evol)) : ?>
    var evolData = <?= json_encode($evol, JSON_UNESCAPED_UNICODE) ?>;
    var canvas = document.getElementById('chartProdRaioX');
    if (canvas && typeof Chart !== 'undefined') {
        var isDark = document.documentElement.classList.contains('mapos-theme-dark') || <?= $isDark ? 'true' : 'false' ?>;
        var textColor = isDark ? '#cbd5e1' : '#334155';
        var gridColor = isDark ? 'rgba(148,163,184,0.14)' : 'rgba(15,23,42,0.08)';
        var ch = new Chart(canvas, {
            type: 'line',
            data: {
                labels: evolData.map(function (x) { return x.label; }),
                datasets: [
                    { label: 'Faturamento', data: evolData.map(function (x) { return x.faturamento; }), borderColor: '#0284c7', backgroundColor: 'rgba(2,132,199,0.14)', fill: true, tension: 0.3 },
                    { label: 'Lucro', data: evolData.map(function (x) { return x.lucro; }), borderColor: '#16a34a', backgroundColor: 'rgba(22,163,74,0.10)', fill: true, tension: 0.3 }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: { legend: { position: 'bottom', labels: { color: textColor } } },
                scales: {
                    x: { ticks: { color: textColor }, grid: { display: false } },
                    y: { beginAtZero: true, ticks: { color: textColor }, grid: { color: gridColor } }
                }
            }
        });
        if (window.MaposCharts) window.MaposCharts.register(ch);
    }
    <?php endif; ?>
});
</script>
