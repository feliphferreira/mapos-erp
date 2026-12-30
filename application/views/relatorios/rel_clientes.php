<?php
$isDark = in_array((string) ($configuration['app_theme'] ?? ''), ['puredark', 'darkviolet', 'darkorange'], true);
$f = $filtros ?? [];
$rel = $relatorio ?? [];
$modo = (string) ($rel['modo'] ?? 'lista');
$per = $rel['periodo'] ?? ['periodo' => '90dias', 'dataInicial' => '', 'dataFinal' => '', 'label' => 'Últimos 90 dias'];
$k = $rel['kpis'] ?? [];
$sortAtivo = (string) ($rel['sort'] ?? ($f['sort'] ?? 'total_gasto'));
$dirAtivo = (string) ($rel['dir'] ?? ($f['dir'] ?? 'desc'));
$totalReg = (int) ($rel['total_registros'] ?? 0);

$esc = static fn ($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
$fmtBrl = static fn ($v) => 'R$ ' . number_format((float) $v, 2, ',', '.');
$fmtQtd = static fn ($v) => fmod((float) $v, 1.0) == 0.0 ? number_format((float) $v, 0, ',', '.') : number_format((float) $v, 2, ',', '.');
$fmtData = static fn ($d) => ($d && $d !== '0000-00-00') ? date('d/m/Y', strtotime($d)) : '—';

$periodos = [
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
    'cliente_id' => $f['cliente_id'] ?? '',
    'busca' => $f['busca'] ?? '',
    'tipocliente' => ($f['tipocliente'] ?? 'todos') !== 'todos' ? $f['tipocliente'] : '',
    'situacao' => ($f['situacao'] ?? 'todos') !== 'todos' ? $f['situacao'] : '',
    'sort' => $sortAtivo,
    'dir' => $dirAtivo,
], static fn ($v) => $v !== '' && $v !== null && $v !== 0);
$sortUrl = static function (string $col) use ($queryAtual, $sortAtivo, $dirAtivo): string {
    $defaultDir = ($col === 'nomeCliente') ? 'asc' : 'desc';
    $nextDir = ($sortAtivo === $col) ? ($dirAtivo === 'asc' ? 'desc' : 'asc') : $defaultDir;
    return site_url('relatorios/clientes?' . http_build_query(array_merge($queryAtual, ['sort' => $col, 'dir' => $nextDir])));
};
$sortIcon = static function (string $col) use ($sortAtivo, $dirAtivo): string {
    if ($sortAtivo !== $col) {
        return 'bx bx-sort-alt-2';
    }
    return $dirAtivo === 'asc' ? 'bx bx-chevron-up' : 'bx bx-chevron-down';
};
$urlXls = site_url('relatorios/clientes?' . http_build_query(array_merge($queryAtual, ['format' => 'xls'])));
?>
<link rel="stylesheet" href="<?= base_url('assets/js/jquery-ui/css/smoothness/jquery-ui-1.9.2.custom.css') ?>" />
<link rel="stylesheet" href="<?= base_url('assets/css/relatorios-erp.css?v=' . (@filemtime(FCPATH . 'assets/css/relatorios-erp.css') ?: '1')) ?>">

<div class="rerp-root<?= $isDark ? ' is-dark' : '' ?>">
    <div class="rerp-header">
        <div class="rerp-title-wrap">
            <span class="rerp-title-icon"><i class="bx bx-user"></i></span>
            <div>
                <h5><?= $modo === 'cliente_unico' ? 'Raio-X do Cliente' : 'Relatório de Clientes &amp; Fornecedores' ?></h5>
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
            <?php if ($modo === 'lista') : ?>
                <a href="<?= $urlXls ?>" class="button btn btn-success">
                    <span class="button__icon"><i class="bx bx-spreadsheet"></i></span>
                    <span class="button__text2">Excel</span>
                </a>
            <?php endif; ?>
            <a target="_blank" href="<?= site_url('relatorios/clientesRapid') ?>" class="button btn btn-inverse">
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
                <a href="<?= site_url('relatorios/clientes?' . http_build_query($qP)) ?>" class="rerp-pill<?= $per['periodo'] === $pKey ? ' is-active' : '' ?>"><?= $esc($pLbl) ?></a>
            <?php endforeach; ?>
        </div>
        <form action="<?= site_url('relatorios/clientes') ?>" method="get" id="formRelCliErp" style="margin:0;">
            <input type="hidden" name="periodo" id="relCliPeriodo" value="<?= $esc($per['periodo']) ?>" />
            <input type="hidden" name="cliente_id" id="relCliId" value="<?= (int) ($f['cliente_id'] ?? 0) ?>" />
            <input type="hidden" name="sort" id="relCliSort" value="<?= $esc($sortAtivo) ?>" />
            <input type="hidden" name="dir" id="relCliDir" value="<?= $esc($dirAtivo) ?>" />
            <div class="rerp-filter-card-grid">
                <div class="rerp-field rerp-span-2">
                    <label for="relCliBusca">Cliente específico ou busca</label>
                    <input type="text" id="relCliBusca" name="busca" value="<?= $esc($modo === 'cliente_unico' ? ($rel['cliente']['nomeCliente'] ?? '') : ($f['busca'] ?? '')) ?>" placeholder="Digite para abrir o Raio-X ou filtrar por nome / CPF / email..." autocomplete="off" />
                </div>
                <div class="rerp-field">
                    <label for="relCliDataIni">De</label>
                    <input type="date" id="relCliDataIni" name="dataInicial" value="<?= $esc($f['dataInicial'] ?? '') ?>" />
                </div>
                <div class="rerp-field">
                    <label for="relCliDataFim">Até</label>
                    <input type="date" id="relCliDataFim" name="dataFinal" value="<?= $esc($f['dataFinal'] ?? '') ?>" />
                </div>
                <?php if ($modo !== 'cliente_unico') : ?>
                    <div class="rerp-field">
                        <label for="relCliTipo">Tipo</label>
                        <select id="relCliTipo" name="tipocliente">
                            <option value="todos"<?= ($f['tipocliente'] ?? 'todos') === 'todos' ? ' selected' : '' ?>>Todos</option>
                            <option value="0"<?= ($f['tipocliente'] ?? '') === '0' ? ' selected' : '' ?>>Cliente</option>
                            <option value="1"<?= ($f['tipocliente'] ?? '') === '1' ? ' selected' : '' ?>>Fornecedor</option>
                        </select>
                    </div>
                    <div class="rerp-field">
                        <label for="relCliSit">Situação</label>
                        <select id="relCliSit" name="situacao">
                            <option value="todos"<?= ($f['situacao'] ?? 'todos') === 'todos' ? ' selected' : '' ?>>Todos</option>
                            <option value="com_compras"<?= ($f['situacao'] ?? '') === 'com_compras' ? ' selected' : '' ?>>Com compras / O.S.</option>
                            <option value="sem_compras"<?= ($f['situacao'] ?? '') === 'sem_compras' ? ' selected' : '' ?>>Sem compras no período</option>
                            <option value="com_pendencia"<?= ($f['situacao'] ?? '') === 'com_pendencia' ? ' selected' : '' ?>>Com valor em aberto</option>
                        </select>
                    </div>
                <?php endif; ?>
            </div>
            <div class="rerp-filter-footer">
                <?php if ($modo !== 'cliente_unico') : ?>
                    <a href="<?= site_url('relatorios/clientes') ?>" class="button btn btn-warning">
                        <span class="button__icon"><i class="bx bx-brush-alt"></i></span>
                        <span class="button__text2">Limpar</span>
                    </a>
                <?php endif; ?>
                <button type="submit" class="button btn btn-primary">
                    <span class="button__icon"><i class="bx bx-search"></i></span>
                    <span class="button__text2">Aplicar</span>
                </button>
            </div>
        </form>
    </div>

    <?php if ($modo === 'cliente_unico') :
        $cli = $rel['cliente'];
        $docs = $rel['documentos'] ?? [];
        $prods = $rel['produtos_comprados'] ?? [];
        $lancs = $rel['lancamentos'] ?? [];
        $qVoltar = $queryAtual;
        unset($qVoltar['cliente_id'], $qVoltar['busca']);
    ?>
        <div class="rerp-focus-banner">
            <div class="rerp-focus-main">
                <span class="rerp-focus-icon"><i class="bx bx-user-check"></i></span>
                <div style="min-width:0;">
                    <h6 class="rerp-focus-title"><?= $esc($cli['nomeCliente']) ?></h6>
                    <div class="rerp-focus-meta">
                        <span><strong>ID:</strong> #<?= (int) $cli['idClientes'] ?></span>
                        <?php if (! empty($cli['documento'])) : ?><span><strong>Doc:</strong> <?= $esc($cli['documento']) ?></span><?php endif; ?>
                        <?php if (! empty($cli['celular']) || ! empty($cli['telefone'])) : ?><span><strong>Tel:</strong> <?= $esc($cli['celular'] ?: $cli['telefone']) ?></span><?php endif; ?>
                        <?php if (! empty($cli['cidade'])) : ?><span><?= $esc($cli['cidade'] . (! empty($cli['estado']) ? '/' . $cli['estado'] : '')) ?></span><?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="rerp-focus-actions">
                <a href="<?= site_url('clientes/visualizar/' . (int) $cli['idClientes']) ?>" class="button btn btn-primary">
                    <span class="button__icon"><i class="bx bx-show"></i></span>
                    <span class="button__text2">Ver Cadastro</span>
                </a>
                <a href="<?= site_url('relatorios/clientes?' . http_build_query($qVoltar)) ?>" class="button btn btn-warning">
                    <span class="button__icon"><i class="bx bx-list-ul"></i></span>
                    <span class="button__text2">Todos</span>
                </a>
            </div>
        </div>

        <div class="rerp-kpis">
            <div class="rerp-kpi">
                <span class="rerp-kpi-lbl">Total Gasto</span>
                <span class="rerp-kpi-val is-accent"><?= $fmtBrl($k['total_gasto'] ?? 0) ?></span>
                <span class="rerp-kpi-sub">No período</span>
            </div>
            <div class="rerp-kpi">
                <span class="rerp-kpi-lbl">Vendas / O.S.</span>
                <span class="rerp-kpi-val"><?= (int) ($k['qtd_vendas'] ?? 0) ?> / <?= (int) ($k['qtd_os'] ?? 0) ?></span>
                <span class="rerp-kpi-sub"><?= (int) ($k['qtd_docs'] ?? 0) ?> documento(s)</span>
            </div>
            <div class="rerp-kpi">
                <span class="rerp-kpi-lbl">Ticket Médio</span>
                <span class="rerp-kpi-val"><?= $fmtBrl($k['ticket_medio'] ?? 0) ?></span>
                <span class="rerp-kpi-sub">Média por doc.</span>
            </div>
            <div class="rerp-kpi">
                <span class="rerp-kpi-lbl">Em Aberto</span>
                <span class="rerp-kpi-val <?= (float) ($k['em_aberto'] ?? 0) > 0 ? 'is-warn' : 'is-pos' ?>"><?= $fmtBrl($k['em_aberto'] ?? 0) ?></span>
                <span class="rerp-kpi-sub">Vencido: <?= $fmtBrl($k['atrasado'] ?? 0) ?></span>
            </div>
            <div class="rerp-kpi">
                <span class="rerp-kpi-lbl">Última Compra</span>
                <span class="rerp-kpi-val" style="font-size:17px;"><?= $fmtData($k['ultima_compra'] ?? '') ?></span>
                <span class="rerp-kpi-sub">Data mais recente</span>
            </div>
        </div>

        <?php $evolCli = $rel['evolucao'] ?? []; ?>
        <?php if (! empty($evolCli)) : ?>
            <div class="rerp-card">
                <h6 class="rerp-card-title" style="margin-bottom:10px;"><i class="bx bx-line-chart"></i> Evolução de Compras deste Cliente</h6>
                <div class="rerp-chart-box" style="height:240px;"><canvas id="chartCliRaioX"></canvas></div>
            </div>
        <?php endif; ?>

        <div class="rerp-card">
            <div class="rerp-section-tabs" role="tablist">
                <button type="button" class="rerp-section-tab is-active js-cli-tab" data-tab="docs"><i class="bx bx-receipt"></i> Vendas &amp; O.S. (<?= count($docs) ?>)</button>
                <button type="button" class="rerp-section-tab js-cli-tab" data-tab="prods"><i class="bx bx-package"></i> Produtos Comprados (<?= count($prods) ?>)</button>
                <button type="button" class="rerp-section-tab js-cli-tab" data-tab="fin"><i class="bx bx-wallet"></i> Financeiro (<?= count($lancs) ?>)</button>
            </div>

            <div class="rerp-section-pane is-active" data-cli-pane="docs">
                <?php if (empty($docs)) : ?>
                    <div class="rerp-empty">Nenhuma venda ou O.S. neste período.</div>
                <?php else : ?>
                    <div class="rerp-desktop-view">
                        <div class="rerp-table-wrap">
                            <table class="rerp-table is-nowrap">
                                <thead><tr><th>Data</th><th>Documento</th><th class="tc">Status</th><th class="tr">Valor</th></tr></thead>
                                <tbody>
                                    <?php foreach ($docs as $dc) :
                                        $url = $dc['origem'] === 'venda' ? site_url('vendas/visualizar/' . (int) $dc['doc_id']) : site_url('os/visualizar/' . (int) $dc['doc_id']);
                                        $lbl = ($dc['origem'] === 'venda' ? 'Venda #' : 'O.S. #') . (int) $dc['doc_id'];
                                    ?>
                                        <tr>
                                            <td><?= $fmtData($dc['data']) ?></td>
                                            <td><a class="rerp-entity-link" href="<?= $url ?>"><span class="rerp-badge <?= $dc['origem'] === 'venda' ? 'is-b' : 'is-warn' ?>"><?= $esc($lbl) ?></span></a></td>
                                            <td class="tc"><?= $esc($dc['status'] ?: '—') ?></td>
                                            <td class="tr"><strong><?= $fmtBrl($dc['total']) ?></strong></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="rerp-mobile-view">
                        <div class="rerp-mobile-grid">
                            <?php foreach ($docs as $dc) :
                                $url = $dc['origem'] === 'venda' ? site_url('vendas/visualizar/' . (int) $dc['doc_id']) : site_url('os/visualizar/' . (int) $dc['doc_id']);
                                $lbl = ($dc['origem'] === 'venda' ? 'Venda #' : 'O.S. #') . (int) $dc['doc_id'];
                            ?>
                                <div class="rerp-mcard">
                                    <div class="rerp-mcard-title"><a class="rerp-entity-link" href="<?= $url ?>"><?= $esc($lbl) ?></a><span class="rerp-badge is-b"><?= $esc($dc['status'] ?: '—') ?></span></div>
                                    <div class="rerp-mcard-row"><span>Data</span><strong><?= $fmtData($dc['data']) ?></strong></div>
                                    <div class="rerp-mcard-row"><span>Valor</span><strong><?= $fmtBrl($dc['total']) ?></strong></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <div class="rerp-section-pane" data-cli-pane="prods">
                <?php if (empty($prods)) : ?>
                    <div class="rerp-empty">Nenhum produto adquirido neste período.</div>
                <?php else : ?>
                    <div class="rerp-desktop-view">
                        <div class="rerp-table-wrap">
                            <table class="rerp-table is-nowrap">
                                <thead><tr><th>Produto</th><th class="tc">Qtd</th><th class="tr">Total</th><th class="tc">Ação</th></tr></thead>
                                <tbody>
                                    <?php foreach ($prods as $pr) :
                                        $pid = (int) $pr['produtos_id'];
                                    ?>
                                        <tr>
                                            <td><a class="rerp-entity-link" href="<?= site_url('produtos/visualizar/' . $pid) ?>"><?= $esc($pr['descricao']) ?></a></td>
                                            <td class="tc"><strong><?= $fmtQtd($pr['qtd']) ?></strong></td>
                                            <td class="tr"><strong><?= $fmtBrl($pr['total']) ?></strong></td>
                                            <td class="tc"><a class="rerp-quick-action-btn" href="<?= site_url('relatorios/produtos?produto_id=' . $pid . '&periodo=' . urlencode($per['periodo'])) ?>"><i class="bx bx-search-alt"></i> Raio-X</a></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="rerp-mobile-view">
                        <div class="rerp-mobile-grid">
                            <?php foreach ($prods as $pr) : $pid = (int) $pr['produtos_id']; ?>
                                <div class="rerp-mcard">
                                    <div class="rerp-mcard-title"><a class="rerp-entity-link" href="<?= site_url('produtos/visualizar/' . $pid) ?>"><?= $esc($pr['descricao']) ?></a><span class="rerp-badge is-a"><?= $fmtQtd($pr['qtd']) ?> un.</span></div>
                                    <div class="rerp-mcard-row"><span>Total</span><strong><?= $fmtBrl($pr['total']) ?></strong></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <div class="rerp-section-pane" data-cli-pane="fin">
                <?php if (empty($lancs)) : ?>
                    <div class="rerp-empty">Nenhum lançamento financeiro vinculado a este cliente.</div>
                <?php else : ?>
                    <div class="rerp-desktop-view">
                        <div class="rerp-table-wrap">
                            <table class="rerp-table is-nowrap">
                                <thead><tr><th>Vencimento</th><th>Descrição</th><th class="tc">Forma</th><th class="tc">Situação</th><th class="tr">Valor</th></tr></thead>
                                <tbody>
                                    <?php foreach ($lancs as $ln) :
                                        $stLbl = $ln['baixado'] ? 'Pago' : ($ln['vencido'] ? 'Vencido' : 'Pendente');
                                        $stCls = $ln['baixado'] ? 'is-a' : ($ln['vencido'] ? 'is-neg' : 'is-warn');
                                    ?>
                                        <tr>
                                            <td><?= $fmtData($ln['data_vencimento']) ?></td>
                                            <td><?= $esc($ln['descricao']) ?></td>
                                            <td class="tc"><?= $esc($ln['forma_pgto'] ?: '—') ?></td>
                                            <td class="tc"><span class="rerp-badge <?= $stCls ?>"><?= $stLbl ?></span></td>
                                            <td class="tr <?= $ln['tipo'] === 'receita' ? 'rerp-val-pos' : 'rerp-val-neg' ?>"><?= $fmtBrl($ln['valor_liquido']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="rerp-mobile-view">
                        <div class="rerp-mobile-grid">
                            <?php foreach ($lancs as $ln) :
                                $stLbl = $ln['baixado'] ? 'Pago' : ($ln['vencido'] ? 'Vencido' : 'Pendente');
                                $stCls = $ln['baixado'] ? 'is-a' : ($ln['vencido'] ? 'is-neg' : 'is-warn');
                            ?>
                                <div class="rerp-mcard">
                                    <div class="rerp-mcard-title"><span><?= $esc($ln['descricao']) ?></span><span class="rerp-badge <?= $stCls ?>"><?= $stLbl ?></span></div>
                                    <div class="rerp-mcard-row"><span>Vencimento</span><strong><?= $fmtData($ln['data_vencimento']) ?></strong></div>
                                    <div class="rerp-mcard-row"><span>Valor</span><strong class="<?= $ln['tipo'] === 'receita' ? 'rerp-val-pos' : 'rerp-val-neg' ?>"><?= $fmtBrl($ln['valor_liquido']) ?></strong></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    <?php else :
        $itens = $rel['itens'] ?? [];
    ?>
        <div class="rerp-kpis">
            <div class="rerp-kpi"><span class="rerp-kpi-lbl">Cadastros</span><span class="rerp-kpi-val is-accent"><?= (int) ($k['total_clientes'] ?? 0) ?></span><span class="rerp-kpi-sub">Filtro atual</span></div>
            <div class="rerp-kpi"><span class="rerp-kpi-lbl">Com Compras</span><span class="rerp-kpi-val is-pos"><?= (int) ($k['clientes_ativos'] ?? 0) ?></span><span class="rerp-kpi-sub">No período</span></div>
            <div class="rerp-kpi"><span class="rerp-kpi-lbl">Faturamento</span><span class="rerp-kpi-val is-accent"><?= $fmtBrl($k['faturamento_periodo'] ?? 0) ?></span><span class="rerp-kpi-sub">Vendas + O.S.</span></div>
            <div class="rerp-kpi"><span class="rerp-kpi-lbl">Em Aberto</span><span class="rerp-kpi-val <?= (float) ($k['em_aberto_total'] ?? 0) > 0 ? 'is-warn' : 'is-pos' ?>"><?= $fmtBrl($k['em_aberto_total'] ?? 0) ?></span><span class="rerp-kpi-sub">Atrasado: <?= $fmtBrl($k['atrasado_total'] ?? 0) ?></span></div>
        </div>

        <div class="rerp-card">
            <h6 class="rerp-card-title" style="margin-bottom:10px;"><i class="bx bx-group"></i> Ranking de Clientes · <?= $totalReg ?> <?= $totalReg === 1 ? 'registro' : 'registros' ?></h6>
            <?php if ($totalReg > 250) : ?>
                <div class="rerp-limit-note"><i class="bx bx-info-circle"></i> Exibindo os 250 principais registros em tela. Use a busca ou ordenação para localizar um cliente, ou exporte para Excel.</div>
            <?php endif; ?>
            <?php if (empty($itens)) : ?>
                <div class="rerp-empty">Nenhum cliente encontrado com os filtros aplicados.</div>
            <?php else : ?>
                <div class="rerp-desktop-view">
                    <div class="rerp-table-wrap">
                        <table class="rerp-table is-nowrap">
                            <thead><tr>
                                <th><a class="rerp-sort-link<?= $sortAtivo === 'nomeCliente' ? ' is-active' : '' ?>" href="<?= $sortUrl('nomeCliente') ?>">Cliente <i class="<?= $sortIcon('nomeCliente') ?>"></i></a></th>
                                <th class="tc"><a class="rerp-sort-link<?= $sortAtivo === 'fornecedor' ? ' is-active' : '' ?>" href="<?= $sortUrl('fornecedor') ?>">Tipo <i class="<?= $sortIcon('fornecedor') ?>"></i></a></th>
                                <th class="tc"><a class="rerp-sort-link<?= $sortAtivo === 'qtd_docs' ? ' is-active' : '' ?>" href="<?= $sortUrl('qtd_docs') ?>">Compras <i class="<?= $sortIcon('qtd_docs') ?>"></i></a></th>
                                <th class="tr"><a class="rerp-sort-link<?= $sortAtivo === 'total_gasto' ? ' is-active' : '' ?>" href="<?= $sortUrl('total_gasto') ?>">Total Gasto <i class="<?= $sortIcon('total_gasto') ?>"></i></a></th>
                                <th class="tr"><a class="rerp-sort-link<?= $sortAtivo === 'ticket_medio' ? ' is-active' : '' ?>" href="<?= $sortUrl('ticket_medio') ?>">Ticket Médio <i class="<?= $sortIcon('ticket_medio') ?>"></i></a></th>
                                <th class="tr"><a class="rerp-sort-link<?= $sortAtivo === 'em_aberto' ? ' is-active' : '' ?>" href="<?= $sortUrl('em_aberto') ?>">Em Aberto <i class="<?= $sortIcon('em_aberto') ?>"></i></a></th>
                                <th class="tc"><a class="rerp-sort-link<?= $sortAtivo === 'ultima_compra' ? ' is-active' : '' ?>" href="<?= $sortUrl('ultima_compra') ?>">Última <i class="<?= $sortIcon('ultima_compra') ?>"></i></a></th>
                                <th class="tc">Ação</th>
                            </tr></thead>
                            <tbody>
                                <?php foreach ($itens as $it) :
                                    $cid = (int) $it['idClientes'];
                                    $raioxUrl = site_url('relatorios/clientes?' . http_build_query(array_merge($queryAtual, ['cliente_id' => $cid])));
                                    $cliTitle = $it['nomeCliente'] . ($it['celular'] !== '' ? (' · ' . $it['celular']) : '');
                                ?>
                                    <tr>
                                        <td class="rerp-prod-cell" title="<?= $esc($cliTitle) ?>">
                                            <a class="rerp-entity-link" href="<?= site_url('clientes/visualizar/' . $cid) ?>"><?= $esc($it['nomeCliente']) ?></a>
                                        </td>
                                        <td class="tc"><span class="rerp-badge <?= $it['fornecedor'] ? 'is-warn' : 'is-b' ?>"><?= $it['fornecedor'] ? 'Fornecedor' : 'Cliente' ?></span></td>
                                        <td class="tc"><strong><?= (int) $it['qtd_docs'] ?></strong></td>
                                        <td class="tr"><strong><?= $fmtBrl($it['total_gasto']) ?></strong></td>
                                        <td class="tr"><?= $fmtBrl($it['ticket_medio']) ?></td>
                                        <td class="tr <?= $it['em_aberto'] > 0 ? ($it['atrasado'] > 0 ? 'rerp-val-neg' : 'rerp-val-warn') : '' ?>"><?= $it['em_aberto'] > 0 ? $fmtBrl($it['em_aberto']) : '—' ?></td>
                                        <td class="tc"><?= $fmtData($it['ultima_compra']) ?></td>
                                        <td class="tc"><a class="rerp-quick-action-btn" href="<?= $raioxUrl ?>"><i class="bx bx-search-alt"></i> Raio-X</a></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="rerp-mobile-view">
                    <?php
                        $sortCliOpts = [
                            'total_gasto' => 'Ordenar: Total Gasto',
                            'qtd_docs' => 'Ordenar: Compras',
                            'ticket_medio' => 'Ordenar: Ticket Médio',
                            'em_aberto' => 'Ordenar: Em Aberto',
                            'ultima_compra' => 'Ordenar: Última compra',
                            'nomeCliente' => 'Ordenar: Nome',
                        ];
                        $toggleCliDir = site_url('relatorios/clientes?' . http_build_query(array_merge($queryAtual, ['sort' => $sortAtivo, 'dir' => $dirAtivo === 'asc' ? 'desc' : 'asc'])));
                    ?>
                    <div class="rerp-mobile-sort">
                        <select id="relCliSortMobile" aria-label="Ordenar clientes">
                            <?php foreach ($sortCliOpts as $sk => $sl) : ?>
                                <option value="<?= $esc($sk) ?>"<?= $sortAtivo === $sk ? ' selected' : '' ?>><?= $esc($sl) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <a href="<?= $toggleCliDir ?>" class="rerp-mobile-sort-dir" title="Inverter ordem" aria-label="Inverter ordem"><i class="bx <?= $dirAtivo === 'asc' ? 'bx-sort-up' : 'bx-sort-down' ?>"></i></a>
                    </div>
                    <div class="rerp-mobile-grid">
                        <?php foreach ($itens as $it) :
                            $cid = (int) $it['idClientes'];
                            $raioxUrl = site_url('relatorios/clientes?' . http_build_query(array_merge($queryAtual, ['cliente_id' => $cid])));
                        ?>
                            <div class="rerp-mcard">
                                <div class="rerp-mcard-title">
                                    <a class="rerp-entity-link" href="<?= site_url('clientes/visualizar/' . $cid) ?>"><?= $esc($it['nomeCliente']) ?></a>
                                    <span class="rerp-badge is-b"><?= (int) $it['qtd_docs'] ?>x</span>
                                </div>
                                <div class="rerp-mcard-row"><span>Total gasto</span><strong><?= $fmtBrl($it['total_gasto']) ?></strong></div>
                                <div class="rerp-mcard-row"><span>Em aberto</span><strong class="<?= $it['em_aberto'] > 0 ? 'rerp-val-neg' : '' ?>"><?= $it['em_aberto'] > 0 ? $fmtBrl($it['em_aberto']) : '—' ?></strong></div>
                                <div class="rerp-mcard-row"><span>Última compra</span><strong><?= $fmtData($it['ultima_compra']) ?></strong></div>
                                <div class="rerp-mcard-actions">
                                    <a class="rerp-quick-action-btn" href="<?= $raioxUrl ?>"><i class="bx bx-search-alt"></i> Raio-X</a>
                                    <a class="rerp-quick-action-btn" href="<?= site_url('clientes/visualizar/' . $cid) ?>"><i class="bx bx-show"></i> Cadastro</a>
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
<?php if ($modo === 'cliente_unico' && ! empty($evolCli)) : ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@3.7.0/dist/chart.min.js"></script>
<?php endif; ?>
<script>
$(document).ready(function () {
    var selCli = $('#relCliId').val() > 0 ? ($('#relCliBusca').val() || '').trim() : '';
    $('#relCliBusca').autocomplete({
        source: <?= json_encode(site_url('os/autoCompleteCliente')) ?>,
        minLength: 2,
        select: function (event, ui) {
            $('#relCliId').val(ui.item.id || '');
            selCli = (ui.item.value || ui.item.label || '').trim();
        }
    }).on('input', function () {
        if ($(this).val().trim() !== selCli) {
            $('#relCliId').val('');
        }
    });
    $('#relCliDataIni, #relCliDataFim').on('change', function () {
        if ($('#relCliDataIni').val() || $('#relCliDataFim').val()) $('#relCliPeriodo').val('personalizado');
    });
    $('#relCliSortMobile').on('change', function () {
        var col = $(this).val() || 'total_gasto';
        $('#relCliSort').val(col);
        $('#relCliDir').val(col === 'nomeCliente' ? 'asc' : 'desc');
        $('#formRelCliErp').trigger('submit');
    });
    $('.js-cli-tab').on('click', function () {
        var t = $(this).attr('data-tab');
        $('.js-cli-tab').removeClass('is-active');
        $(this).addClass('is-active');
        $('.rerp-section-pane').removeClass('is-active');
        $('.rerp-section-pane[data-cli-pane="' + t + '"]').addClass('is-active');
    });
    <?php if ($modo === 'cliente_unico' && ! empty($evolCli)) : ?>
    var evolCli = <?= json_encode($evolCli, JSON_UNESCAPED_UNICODE) ?>;
    var canvasCli = document.getElementById('chartCliRaioX');
    if (canvasCli && typeof Chart !== 'undefined') {
        var isDarkCli = document.documentElement.classList.contains('mapos-theme-dark') || <?= $isDark ? 'true' : 'false' ?>;
        var textColorCli = isDarkCli ? '#cbd5e1' : '#334155';
        var gridColorCli = isDarkCli ? 'rgba(148,163,184,0.14)' : 'rgba(15,23,42,0.08)';
        var chCli = new Chart(canvasCli, {
            type: 'line',
            data: {
                labels: evolCli.map(function (x) { return x.label; }),
                datasets: [{ label: 'Total Gasto', data: evolCli.map(function (x) { return x.total; }), borderColor: '#0284c7', backgroundColor: 'rgba(2,132,199,0.14)', fill: true, tension: 0.3 }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: { legend: { position: 'bottom', labels: { color: textColorCli } } },
                scales: {
                    x: { ticks: { color: textColorCli }, grid: { display: false } },
                    y: { beginAtZero: true, ticks: { color: textColorCli }, grid: { color: gridColorCli } }
                }
            }
        });
        if (window.MaposCharts) window.MaposCharts.register(chCli);
    }
    <?php endif; ?>
});
</script>
