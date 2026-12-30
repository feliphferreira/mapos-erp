<?php
$isDark = in_array((string) ($configuration['app_theme'] ?? ''), ['puredark', 'darkviolet', 'darkorange'], true);
$f = $filtros ?? [];
$rel = $relatorio ?? [];
$per = $rel['periodo'] ?? ['periodo' => '30dias', 'dataInicial' => '', 'dataFinal' => '', 'label' => 'Últimos 30 dias'];
$k = $rel['kpis'] ?? [];
$sortAtivo = (string) ($rel['sort'] ?? ($f['sort'] ?? 'idVendas'));
$dirAtivo = (string) ($rel['dir'] ?? ($f['dir'] ?? 'desc'));
$itens = $rel['itens'] ?? [];
$totalReg = (int) ($rel['total_registros'] ?? 0);
$statusList = $configuration['vendas_status_list_array'] ?? ($configuration['os_status_list_array'] ?? MY_Controller::getTodosStatusSistema());

$esc = static fn ($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
$fmtBrl = static fn ($v) => 'R$ ' . number_format((float) $v, 2, ',', '.');
$fmtPct = static fn ($v) => number_format((float) $v, 1, ',', '.') . '%';
$fmtData = static fn ($d) => ($d && $d !== '0000-00-00') ? date('d/m/Y', strtotime($d)) : '—';

$periodos = ['hoje' => 'Hoje', '7dias' => '7 dias', '30dias' => '30 dias', '90dias' => '90 dias', 'mes' => 'Este mês', 'mes_anterior' => 'Mês anterior', 'todos' => 'Tudo'];
$qBase = array_filter([
    'periodo' => $per['periodo'],
    'dataInicial' => $per['dataInicial'],
    'dataFinal' => $per['dataFinal'],
    'cliente' => $f['cliente'] ?? '',
    'responsavel' => $f['responsavel'] ?? '',
    'produto' => $f['produto'] ?? '',
    'status' => $f['status'] ?? '',
], static fn ($v) => $v !== '' && $v !== null);
$qNav = array_merge($qBase, ['sort' => $sortAtivo, 'dir' => $dirAtivo]);
$sortUrl = static function (string $col) use ($qBase, $sortAtivo, $dirAtivo): string {
    $defaultDir = in_array($col, ['nomeCliente', 'vendedor', 'status'], true) ? 'asc' : 'desc';
    $nextDir = ($sortAtivo === $col) ? ($dirAtivo === 'asc' ? 'desc' : 'asc') : $defaultDir;
    return site_url('relatorios/vendas?' . http_build_query(array_merge($qBase, ['sort' => $col, 'dir' => $nextDir])));
};
$sortIcon = static function (string $col) use ($sortAtivo, $dirAtivo): string {
    if ($sortAtivo !== $col) {
        return 'bx bx-sort-alt-2';
    }
    return $dirAtivo === 'asc' ? 'bx bx-chevron-up' : 'bx bx-chevron-down';
};
$urlPdf = site_url('relatorios/vendasCustom?' . http_build_query($qBase));
$urlXls = site_url('relatorios/vendasCustom?' . http_build_query(array_merge($qBase, ['format' => 'xls'])));
?>
<link rel="stylesheet" href="<?= base_url('assets/js/jquery-ui/css/smoothness/jquery-ui-1.9.2.custom.css') ?>" />
<link rel="stylesheet" href="<?= base_url('assets/css/relatorios-erp.css?v=' . (@filemtime(FCPATH . 'assets/css/relatorios-erp.css') ?: '1')) ?>">

<div class="rerp-root<?= $isDark ? ' is-dark' : '' ?>">
    <div class="rerp-header">
        <div class="rerp-title-wrap">
            <span class="rerp-title-icon"><i class="bx bx-cart"></i></span>
            <div>
                <h5>Relatório de Vendas</h5>
                <div class="rerp-title-sub"><?= $esc($per['label']) ?><?= ($per['dataInicial'] || $per['dataFinal']) ? (' · ' . $fmtData($per['dataInicial']) . ' até ' . $fmtData($per['dataFinal'])) : '' ?></div>
            </div>
        </div>
        <div class="rerp-header-actions">
            <a href="<?= site_url('relatorios') ?>" class="button btn btn-warning"><span class="button__icon"><i class="bx bx-arrow-back"></i></span><span class="button__text2">Central</span></a>
            <a target="_blank" href="<?= $urlXls ?>" class="button btn btn-success"><span class="button__icon"><i class="bx bx-spreadsheet"></i></span><span class="button__text2">Excel</span></a>
            <a target="_blank" href="<?= $urlPdf ?>" class="button btn btn-inverse"><span class="button__icon"><i class="bx bxs-file-pdf"></i></span><span class="button__text2">PDF</span></a>
        </div>
    </div>

    <div class="rerp-card">
        <div class="rerp-pills js-rerp-scroll" style="margin-bottom:12px;">
            <?php foreach ($periodos as $pKey => $pLbl) :
                $qP = array_merge($qNav, ['periodo' => $pKey]);
                unset($qP['dataInicial'], $qP['dataFinal']);
            ?>
                <a href="<?= site_url('relatorios/vendas?' . http_build_query($qP)) ?>" class="rerp-pill<?= $per['periodo'] === $pKey ? ' is-active' : '' ?>"><?= $esc($pLbl) ?></a>
            <?php endforeach; ?>
        </div>
        <form action="<?= site_url('relatorios/vendas') ?>" method="get" id="formRelVndErp" style="margin:0;">
            <input type="hidden" name="periodo" id="relVndPeriodo" value="<?= $esc($per['periodo']) ?>" />
            <input type="hidden" name="sort" id="relVndSort" value="<?= $esc($sortAtivo) ?>" />
            <input type="hidden" name="dir" id="relVndDir" value="<?= $esc($dirAtivo) ?>" />
            <div class="rerp-filter-card-grid">
                <div class="rerp-field"><label for="dataInicialVendas">De</label><input id="dataInicialVendas" type="date" name="dataInicial" value="<?= $esc($f['dataInicial'] ?? '') ?>" /></div>
                <div class="rerp-field"><label for="dataFinalVendas">Até</label><input id="dataFinalVendas" type="date" name="dataFinal" value="<?= $esc($f['dataFinal'] ?? '') ?>" /></div>
                <div class="rerp-field"><label for="cliente">Cliente</label><input type="text" id="cliente" name="cliente_nome" value="<?= $esc($f['cliente_nome'] ?? '') ?>" placeholder="Buscar cliente..." /><input type="hidden" name="cliente" id="clienteHide" value="<?= $esc($f['cliente'] ?? '') ?>" /></div>
                <div class="rerp-field"><label for="tecnico">Vendedor</label><input type="text" id="tecnico" name="responsavel_nome" value="<?= $esc($f['responsavel_nome'] ?? '') ?>" placeholder="Buscar vendedor..." /><input type="hidden" name="responsavel" id="responsavelHide" value="<?= $esc($f['responsavel'] ?? '') ?>" /></div>
                <div class="rerp-field"><label for="produtoRelVendas">Produto</label><input type="text" id="produtoRelVendas" name="produto_nome" value="<?= $esc($f['produto_nome'] ?? '') ?>" placeholder="Filtrar por produto..." /><input type="hidden" name="produto" id="produtoVendasHide" value="<?= $esc($f['produto'] ?? '') ?>" /></div>
                <div class="rerp-field">
                    <label for="statusRelVendas">Status</label>
                    <select name="status" id="statusRelVendas">
                        <option value="">Todos</option>
                        <?php foreach ($statusList as $stOpt) : ?>
                            <option value="<?= $esc($stOpt) ?>"<?= ($f['status'] ?? '') === $stOpt ? ' selected' : '' ?>><?= $esc($stOpt) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="rerp-filter-footer">
                <a href="<?= site_url('relatorios/vendas') ?>" class="button btn btn-warning"><span class="button__icon"><i class="bx bx-brush-alt"></i></span><span class="button__text2">Limpar</span></a>
                <button type="submit" class="button btn btn-primary"><span class="button__icon"><i class="bx bx-search"></i></span><span class="button__text2">Aplicar</span></button>
            </div>
        </form>
    </div>

    <div class="rerp-kpis">
        <div class="rerp-kpi"><span class="rerp-kpi-lbl">Vendas</span><span class="rerp-kpi-val is-accent"><?= (int) ($k['qtd_vendas'] ?? 0) ?></span><span class="rerp-kpi-sub"><?= (int) ($k['faturadas'] ?? 0) ?> faturada(s)</span></div>
        <div class="rerp-kpi"><span class="rerp-kpi-lbl">Faturamento</span><span class="rerp-kpi-val is-accent"><?= $fmtBrl($k['faturamento'] ?? 0) ?></span><span class="rerp-kpi-sub">Descontos: <?= $fmtBrl($k['descontos'] ?? 0) ?></span></div>
        <div class="rerp-kpi"><span class="rerp-kpi-lbl">Lucro Bruto</span><span class="rerp-kpi-val <?= (float) ($k['lucro'] ?? 0) >= 0 ? 'is-pos' : 'is-neg' ?>"><?= $fmtBrl($k['lucro'] ?? 0) ?></span><span class="rerp-kpi-sub">Margem: <?= $fmtPct($k['margem_pct'] ?? 0) ?></span></div>
        <div class="rerp-kpi"><span class="rerp-kpi-lbl">Ticket Médio</span><span class="rerp-kpi-val"><?= $fmtBrl($k['ticket_medio'] ?? 0) ?></span><span class="rerp-kpi-sub">Custo: <?= $fmtBrl($k['custo_total'] ?? 0) ?></span></div>
    </div>

    <div class="rerp-card">
        <h6 class="rerp-card-title" style="margin-bottom:10px;"><i class="bx bx-receipt"></i> Listagem de Vendas · <?= $totalReg ?> <?= $totalReg === 1 ? 'registro' : 'registros' ?></h6>
        <?php if ($totalReg > 250) : ?><div class="rerp-limit-note"><i class="bx bx-info-circle"></i> Exibindo as 250 principais vendas em tela. KPIs e exportação Excel consideram todo o período.</div><?php endif; ?>
        <?php if (empty($itens)) : ?>
            <div class="rerp-empty">Nenhuma venda encontrada com os filtros selecionados.</div>
        <?php else : ?>
            <div class="rerp-desktop-view">
                <div class="rerp-table-wrap">
                    <table class="rerp-table is-nowrap">
                        <thead><tr>
                            <th><a class="rerp-sort-link<?= $sortAtivo === 'idVendas' ? ' is-active' : '' ?>" href="<?= $sortUrl('idVendas') ?>">Venda <i class="<?= $sortIcon('idVendas') ?>"></i></a></th>
                            <th><a class="rerp-sort-link<?= $sortAtivo === 'dataVenda' ? ' is-active' : '' ?>" href="<?= $sortUrl('dataVenda') ?>">Data <i class="<?= $sortIcon('dataVenda') ?>"></i></a></th>
                            <th><a class="rerp-sort-link<?= $sortAtivo === 'nomeCliente' ? ' is-active' : '' ?>" href="<?= $sortUrl('nomeCliente') ?>">Cliente <i class="<?= $sortIcon('nomeCliente') ?>"></i></a></th>
                            <th><a class="rerp-sort-link<?= $sortAtivo === 'vendedor' ? ' is-active' : '' ?>" href="<?= $sortUrl('vendedor') ?>">Vendedor <i class="<?= $sortIcon('vendedor') ?>"></i></a></th>
                            <th class="tc"><a class="rerp-sort-link<?= $sortAtivo === 'status' ? ' is-active' : '' ?>" href="<?= $sortUrl('status') ?>">Status <i class="<?= $sortIcon('status') ?>"></i></a></th>
                            <th class="tc"><a class="rerp-sort-link<?= $sortAtivo === 'qtd_itens' ? ' is-active' : '' ?>" href="<?= $sortUrl('qtd_itens') ?>">Itens <i class="<?= $sortIcon('qtd_itens') ?>"></i></a></th>
                            <th class="tr"><a class="rerp-sort-link<?= $sortAtivo === 'valor_liquido' ? ' is-active' : '' ?>" href="<?= $sortUrl('valor_liquido') ?>">Total Líq. <i class="<?= $sortIcon('valor_liquido') ?>"></i></a></th>
                            <th class="tr"><a class="rerp-sort-link<?= $sortAtivo === 'lucro' ? ' is-active' : '' ?>" href="<?= $sortUrl('lucro') ?>">Lucro <i class="<?= $sortIcon('lucro') ?>"></i></a></th>
                        </tr></thead>
                        <tbody>
                            <?php foreach ($itens as $v) : ?>
                                <tr>
                                    <td><a class="rerp-entity-link" href="<?= site_url('vendas/visualizar/' . (int) $v['idVendas']) ?>">#<?= (int) $v['idVendas'] ?></a></td>
                                    <td><?= $fmtData($v['dataVenda']) ?></td>
                                    <td class="rerp-prod-cell" title="<?= $esc($v['nomeCliente']) ?>"><?php if ((int) $v['clientes_id'] > 0) : ?><a class="rerp-entity-link" href="<?= site_url('clientes/visualizar/' . (int) $v['clientes_id']) ?>"><?= $esc($v['nomeCliente']) ?></a><?php else : ?><?= $esc($v['nomeCliente']) ?><?php endif; ?></td>
                                    <td class="rerp-prod-cell" title="<?= $esc($v['vendedor']) ?>"><?= $esc($v['vendedor']) ?></td>
                                    <td class="tc"><span class="rerp-badge <?= $v['faturado'] ? 'is-a' : 'is-b' ?>"><?= $esc($v['status'] ?: '—') ?></span></td>
                                    <td class="tc"><?= (int) $v['qtd_itens'] ?></td>
                                    <td class="tr"><strong><?= $fmtBrl($v['valor_liquido']) ?></strong></td>
                                    <td class="tr <?= $v['lucro'] >= 0 ? 'rerp-val-pos' : 'rerp-val-neg' ?>"><?= $fmtBrl($v['lucro']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="rerp-mobile-view">
                <?php
                    $sortVOpts = [
                        'idVendas' => 'Ordenar: Nº Venda',
                        'dataVenda' => 'Ordenar: Data',
                        'valor_liquido' => 'Ordenar: Total Líquido',
                        'lucro' => 'Ordenar: Lucro',
                        'qtd_itens' => 'Ordenar: Itens',
                        'nomeCliente' => 'Ordenar: Cliente',
                    ];
                    $toggleVDir = site_url('relatorios/vendas?' . http_build_query(array_merge($qBase, ['sort' => $sortAtivo, 'dir' => $dirAtivo === 'asc' ? 'desc' : 'asc'])));
                ?>
                <div class="rerp-mobile-sort">
                    <select id="relVndSortMobile" aria-label="Ordenar vendas">
                        <?php foreach ($sortVOpts as $sk => $sl) : ?>
                            <option value="<?= $esc($sk) ?>"<?= $sortAtivo === $sk ? ' selected' : '' ?>><?= $esc($sl) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <a href="<?= $toggleVDir ?>" class="rerp-mobile-sort-dir" title="Inverter ordem" aria-label="Inverter ordem"><i class="bx <?= $dirAtivo === 'asc' ? 'bx-sort-up' : 'bx-sort-down' ?>"></i></a>
                </div>
                <div class="rerp-mobile-grid">
                    <?php foreach ($itens as $v) : ?>
                        <div class="rerp-mcard">
                            <div class="rerp-mcard-title"><a class="rerp-entity-link" href="<?= site_url('vendas/visualizar/' . (int) $v['idVendas']) ?>">Venda #<?= (int) $v['idVendas'] ?></a><span class="rerp-badge <?= $v['faturado'] ? 'is-a' : 'is-b' ?>"><?= $esc($v['status'] ?: '—') ?></span></div>
                            <div class="rerp-mcard-row"><span>Cliente</span><strong><?php if ((int) $v['clientes_id'] > 0) : ?><a class="rerp-entity-link" href="<?= site_url('clientes/visualizar/' . (int) $v['clientes_id']) ?>"><?= $esc($v['nomeCliente']) ?></a><?php else : ?><?= $esc($v['nomeCliente']) ?><?php endif; ?></strong></div>
                            <div class="rerp-mcard-row"><span>Data / Total</span><strong><?= $fmtData($v['dataVenda']) ?> · <?= $fmtBrl($v['valor_liquido']) ?></strong></div>
                            <div class="rerp-mcard-row"><span>Lucro</span><strong class="<?= $v['lucro'] >= 0 ? 'rerp-val-pos' : 'rerp-val-neg' ?>"><?= $fmtBrl($v['lucro']) ?></strong></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
<script src="<?= base_url('assets/js/jquery-ui/js/jquery-ui-1.9.2.custom.js') ?>"></script>
<script>
$(document).ready(function () {
    function bindAc(inputSel, hiddenSel, url) {
        var sel = $(hiddenSel).val() ? ($(inputSel).val() || '').trim() : '';
        $(inputSel).autocomplete({
            source: url, minLength: 2,
            select: function (e, ui) { $(hiddenSel).val(ui.item.id || ''); sel = (ui.item.value || ui.item.label || '').trim(); }
        }).on('input', function () { if ($(this).val().trim() !== sel) $(hiddenSel).val(''); });
    }
    bindAc('#cliente', '#clienteHide', <?= json_encode(site_url('os/autoCompleteCliente')) ?>);
    bindAc('#tecnico', '#responsavelHide', <?= json_encode(site_url('os/autoCompleteUsuario')) ?>);
    bindAc('#produtoRelVendas', '#produtoVendasHide', <?= json_encode(site_url('os/autoCompleteProduto')) ?>);
    $('#dataInicialVendas, #dataFinalVendas').on('change', function () { if ($('#dataInicialVendas').val() || $('#dataFinalVendas').val()) $('#relVndPeriodo').val('personalizado'); });
    $('#relVndSortMobile').on('change', function () {
        var col = $(this).val() || 'idVendas';
        $('#relVndSort').val(col);
        $('#relVndDir').val(col === 'nomeCliente' ? 'asc' : 'desc');
        $('#formRelVndErp').trigger('submit');
    });
});
</script>
