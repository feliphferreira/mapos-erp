<?php
$isDark = in_array((string) ($configuration['app_theme'] ?? ''), ['puredark', 'darkviolet', 'darkorange'], true);
$f = $filtros ?? [];
$rel = $relatorio ?? [];
$per = $rel['periodo'] ?? ['periodo' => 'mes', 'dataInicial' => '', 'dataFinal' => '', 'label' => 'Este mês'];
$k = $rel['kpis'] ?? [];
$sortAtivo = (string) ($rel['sort'] ?? ($f['sort'] ?? 'data_vencimento'));
$dirAtivo = (string) ($rel['dir'] ?? ($f['dir'] ?? 'asc'));
$itens = $rel['itens'] ?? [];
$totalReg = (int) ($rel['total_registros'] ?? 0);

$esc = static fn ($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
$fmtBrl = static fn ($v) => 'R$ ' . number_format((float) $v, 2, ',', '.');
$fmtData = static fn ($d) => ($d && $d !== '0000-00-00') ? date('d/m/Y', strtotime($d)) : '—';

$periodos = ['hoje' => 'Hoje', '7dias' => '7 dias', '30dias' => '30 dias', 'mes' => 'Este mês', 'mes_anterior' => 'Mês anterior', '12meses' => '12 meses', 'todos' => 'Tudo'];
$qBase = array_filter([
    'periodo' => $per['periodo'],
    'dataInicial' => $per['dataInicial'],
    'dataFinal' => $per['dataFinal'],
    'tipo' => ($f['tipo'] ?? 'todos') !== 'todos' ? $f['tipo'] : '',
    'situacao' => ($f['situacao'] ?? 'todos') !== 'todos' ? ($f['situacao'] === 'vencido' ? 'pendente' : $f['situacao']) : '',
    'forma_pgto' => ($f['forma_pgto'] ?? 'todos') !== 'todos' ? $f['forma_pgto'] : '',
    'cliente' => $f['cliente'] ?? '',
    'somente_avaria' => ! empty($f['somente_avaria']) ? '1' : '',
], static fn ($v) => $v !== '' && $v !== null);
$qNav = array_merge($qBase, ['sort' => $sortAtivo, 'dir' => $dirAtivo]);
$sortUrl = static function (string $col) use ($qBase, $sortAtivo, $dirAtivo): string {
    $defaultDir = ($col === 'valor_liquido') ? 'desc' : 'asc';
    $nextDir = ($sortAtivo === $col) ? ($dirAtivo === 'asc' ? 'desc' : 'asc') : $defaultDir;
    return site_url('relatorios/financeiro?' . http_build_query(array_merge($qBase, ['sort' => $col, 'dir' => $nextDir])));
};
$sortIcon = static function (string $col) use ($sortAtivo, $dirAtivo): string {
    if ($sortAtivo !== $col) {
        return 'bx bx-sort-alt-2';
    }
    return $dirAtivo === 'asc' ? 'bx bx-chevron-up' : 'bx bx-chevron-down';
};
$urlPdf = site_url('relatorios/financeiroCustom?' . http_build_query($qBase));
$urlXls = site_url('relatorios/financeiroCustom?' . http_build_query(array_merge($qBase, ['format' => 'xls'])));
?>
<link rel="stylesheet" href="<?= base_url('assets/js/jquery-ui/css/smoothness/jquery-ui-1.9.2.custom.css') ?>" />
<link rel="stylesheet" href="<?= base_url('assets/css/relatorios-erp.css?v=' . (@filemtime(FCPATH . 'assets/css/relatorios-erp.css') ?: '1')) ?>">

<div class="rerp-root<?= $isDark ? ' is-dark' : '' ?>">
    <div class="rerp-header">
        <div class="rerp-title-wrap">
            <span class="rerp-title-icon"><i class="bx bx-wallet"></i></span>
            <div>
                <h5>Relatório Financeiro</h5>
                <div class="rerp-title-sub">Por vencimento · <?= $esc($per['label']) ?><?= ($per['dataInicial'] || $per['dataFinal']) ? (' · ' . $fmtData($per['dataInicial']) . ' até ' . $fmtData($per['dataFinal'])) : '' ?></div>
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
                <a href="<?= site_url('relatorios/financeiro?' . http_build_query($qP)) ?>" class="rerp-pill<?= $per['periodo'] === $pKey ? ' is-active' : '' ?>"><?= $esc($pLbl) ?></a>
            <?php endforeach; ?>
        </div>
        <form action="<?= site_url('relatorios/financeiro') ?>" method="get" id="formRelFinErp" style="margin:0;">
            <input type="hidden" name="periodo" id="relFinPeriodo" value="<?= $esc($per['periodo']) ?>" />
            <input type="hidden" name="sort" id="relFinSort" value="<?= $esc($sortAtivo) ?>" />
            <input type="hidden" name="dir" id="relFinDir" value="<?= $esc($dirAtivo) ?>" />
            <div class="rerp-filter-card-grid">
                <div class="rerp-field"><label for="dataInicialFin">Vencimento de</label><input id="dataInicialFin" type="date" name="dataInicial" value="<?= $esc($f['dataInicial'] ?? '') ?>" /></div>
                <div class="rerp-field"><label for="dataFinalFin">Até</label><input id="dataFinalFin" type="date" name="dataFinal" value="<?= $esc($f['dataFinal'] ?? '') ?>" /></div>
                <div class="rerp-field">
                    <label for="tipoFin">Tipo</label>
                    <select id="tipoFin" name="tipo">
                        <option value="todos"<?= ($f['tipo'] ?? 'todos') === 'todos' ? ' selected' : '' ?>>Todos</option>
                        <option value="receita"<?= ($f['tipo'] ?? '') === 'receita' ? ' selected' : '' ?>>Receita</option>
                        <option value="despesa"<?= ($f['tipo'] ?? '') === 'despesa' ? ' selected' : '' ?>>Despesa</option>
                    </select>
                </div>
                <div class="rerp-field">
                    <label for="situacaoFin">Situação</label>
                    <select id="situacaoFin" name="situacao">
                        <option value="todos"<?= ($f['situacao'] ?? 'todos') === 'todos' ? ' selected' : '' ?>>Todos</option>
                        <option value="pago"<?= ($f['situacao'] ?? '') === 'pago' ? ' selected' : '' ?>>Pago / Recebido</option>
                        <option value="pendente"<?= ($f['situacao'] ?? '') === 'pendente' ? ' selected' : '' ?>>Pendente</option>
                        <option value="vencido"<?= ($f['situacao'] ?? '') === 'vencido' ? ' selected' : '' ?>>Vencido</option>
                    </select>
                </div>
                <div class="rerp-field">
                    <label for="formaPgtoFin">Forma de Pagamento</label>
                    <select id="formaPgtoFin" name="forma_pgto">
                        <option value="todos">Todas</option>
                        <?php foreach (($formas_pagamento ?? []) as $fp) : ?>
                            <option value="<?= $esc($fp) ?>"<?= ($f['forma_pgto'] ?? '') === $fp ? ' selected' : '' ?>><?= $esc($fp) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="rerp-field"><label for="clienteFin">Cliente / Fornecedor</label><input type="text" id="clienteFin" name="cliente_nome" value="<?= $esc($f['cliente_nome'] ?? '') ?>" placeholder="Buscar nome..." /><input type="hidden" name="cliente" id="clienteFinHide" value="<?= $esc($f['cliente'] ?? '') ?>" /></div>
                <div class="rerp-field">
                    <label for="somenteAvariaFin">Avarias</label>
                    <select id="somenteAvariaFin" name="somente_avaria">
                        <option value="">Todos os lançamentos</option>
                        <option value="1"<?= ! empty($f['somente_avaria']) ? ' selected' : '' ?>>Somente avarias</option>
                    </select>
                </div>
            </div>
            <div class="rerp-filter-footer">
                <a href="<?= site_url('relatorios/financeiro') ?>" class="button btn btn-warning"><span class="button__icon"><i class="bx bx-brush-alt"></i></span><span class="button__text2">Limpar</span></a>
                <button type="submit" class="button btn btn-primary"><span class="button__icon"><i class="bx bx-search"></i></span><span class="button__text2">Aplicar</span></button>
            </div>
        </form>
    </div>

    <div class="rerp-kpis">
        <div class="rerp-kpi"><span class="rerp-kpi-lbl">Receitas</span><span class="rerp-kpi-val is-pos"><?= $fmtBrl($k['receitas'] ?? 0) ?></span><span class="rerp-kpi-sub">Total no período</span></div>
        <div class="rerp-kpi"><span class="rerp-kpi-lbl">Despesas</span><span class="rerp-kpi-val is-neg"><?= $fmtBrl($k['despesas'] ?? 0) ?></span><span class="rerp-kpi-sub">Avarias: <?= $fmtBrl($k['total_avarias'] ?? 0) ?></span></div>
        <div class="rerp-kpi"><span class="rerp-kpi-lbl">Resultado</span><span class="rerp-kpi-val <?= (float) ($k['resultado'] ?? 0) >= 0 ? 'is-pos' : 'is-neg' ?>"><?= $fmtBrl($k['resultado'] ?? 0) ?></span><span class="rerp-kpi-sub">Receitas - Despesas</span></div>
        <div class="rerp-kpi"><span class="rerp-kpi-lbl">Realizado</span><span class="rerp-kpi-val"><?= $fmtBrl($k['recebido_pago'] ?? 0) ?></span><span class="rerp-kpi-sub">Lançamentos baixados</span></div>
        <div class="rerp-kpi"><span class="rerp-kpi-lbl">Vencido</span><span class="rerp-kpi-val <?= (float) ($k['vencido'] ?? 0) > 0 ? 'is-neg' : 'is-pos' ?>"><?= $fmtBrl($k['vencido'] ?? 0) ?></span><span class="rerp-kpi-sub">Receitas em atraso</span></div>
    </div>

    <div class="rerp-card">
        <h6 class="rerp-card-title" style="margin-bottom:10px;"><i class="bx bx-list-ul"></i> Lançamentos · <?= $totalReg ?> <?= $totalReg === 1 ? 'registro' : 'registros' ?></h6>
        <?php if ($totalReg > 250) : ?><div class="rerp-limit-note"><i class="bx bx-info-circle"></i> Exibindo os 250 principais lançamentos em tela. KPIs e exportação Excel consideram todo o período.</div><?php endif; ?>
        <?php if (empty($itens)) : ?>
            <div class="rerp-empty">Nenhum lançamento encontrado com os filtros aplicados.</div>
        <?php else : ?>
            <div class="rerp-desktop-view">
                <div class="rerp-table-wrap">
                    <table class="rerp-table is-nowrap">
                        <thead><tr>
                            <th><a class="rerp-sort-link<?= $sortAtivo === 'data_vencimento' ? ' is-active' : '' ?>" href="<?= $sortUrl('data_vencimento') ?>">Vencimento <i class="<?= $sortIcon('data_vencimento') ?>"></i></a></th>
                            <th><a class="rerp-sort-link<?= $sortAtivo === 'descricao' ? ' is-active' : '' ?>" href="<?= $sortUrl('descricao') ?>">Descrição <i class="<?= $sortIcon('descricao') ?>"></i></a></th>
                            <th><a class="rerp-sort-link<?= $sortAtivo === 'cliente_fornecedor' ? ' is-active' : '' ?>" href="<?= $sortUrl('cliente_fornecedor') ?>">Cliente / Fornecedor <i class="<?= $sortIcon('cliente_fornecedor') ?>"></i></a></th>
                            <th>Origem</th>
                            <th class="tc"><a class="rerp-sort-link<?= $sortAtivo === 'forma_pgto' ? ' is-active' : '' ?>" href="<?= $sortUrl('forma_pgto') ?>">Forma <i class="<?= $sortIcon('forma_pgto') ?>"></i></a></th>
                            <th class="tc"><a class="rerp-sort-link<?= $sortAtivo === 'situacao_ord' ? ' is-active' : '' ?>" href="<?= $sortUrl('situacao_ord') ?>">Situação <i class="<?= $sortIcon('situacao_ord') ?>"></i></a></th>
                            <th class="tr"><a class="rerp-sort-link<?= $sortAtivo === 'valor_liquido' ? ' is-active' : '' ?>" href="<?= $sortUrl('valor_liquido') ?>">Valor Líq. <i class="<?= $sortIcon('valor_liquido') ?>"></i></a></th>
                        </tr></thead>
                        <tbody>
                            <?php foreach ($itens as $ln) :
                                $stLbl = $ln['baixado'] ? 'Pago' : ($ln['vencido'] ? 'Vencido' : 'Pendente');
                                $stCls = $ln['baixado'] ? 'is-a' : ($ln['vencido'] ? 'is-neg' : 'is-warn');
                            ?>
                                <tr>
                                    <td class="<?= $ln['vencido'] ? 'rerp-val-neg' : '' ?>"><?= $fmtData($ln['data_vencimento']) ?></td>
                                    <td class="rerp-prod-cell" title="<?= $esc($ln['descricao']) ?>"><?= $esc($ln['descricao']) ?></td>
                                    <td class="rerp-prod-cell" title="<?= $esc($ln['cliente_fornecedor'] ?: '—') ?>"><?php if ((int) $ln['clientes_id'] > 0) : ?><a class="rerp-entity-link" href="<?= site_url('clientes/visualizar/' . (int) $ln['clientes_id']) ?>"><?= $esc($ln['cliente_fornecedor'] ?: '—') ?></a><?php else : ?><?= $esc($ln['cliente_fornecedor'] ?: '—') ?><?php endif; ?></td>
                                    <td>
                                        <?php if ($ln['origem_tipo'] === 'os' && $ln['origem_id'] > 0) : ?>
                                            <a class="rerp-entity-link" href="<?= site_url('os/visualizar/' . (int) $ln['origem_id']) ?>">O.S. #<?= (int) $ln['origem_id'] ?></a>
                                        <?php elseif ($ln['origem_tipo'] === 'venda' && $ln['origem_id'] > 0) : ?>
                                            <a class="rerp-entity-link" href="<?= site_url('vendas/visualizar/' . (int) $ln['origem_id']) ?>">Venda #<?= (int) $ln['origem_id'] ?></a>
                                        <?php else : ?>—<?php endif; ?>
                                    </td>
                                    <td class="tc"><?= $esc($ln['forma_pgto'] ?: '—') ?></td>
                                    <td class="tc"><span class="rerp-badge <?= $stCls ?>"><?= $stLbl ?></span></td>
                                    <td class="tr <?= $ln['tipo'] === 'receita' ? 'rerp-val-pos' : 'rerp-val-neg' ?>"><strong><?= $fmtBrl($ln['valor_liquido']) ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="rerp-mobile-view">
                <?php
                    $sortFinOpts = [
                        'data_vencimento' => 'Ordenar: Vencimento',
                        'valor_liquido' => 'Ordenar: Valor',
                        'situacao_ord' => 'Ordenar: Situação',
                        'descricao' => 'Ordenar: Descrição',
                        'cliente_fornecedor' => 'Ordenar: Pessoa',
                        'forma_pgto' => 'Ordenar: Forma',
                    ];
                    $toggleFinDir = site_url('relatorios/financeiro?' . http_build_query(array_merge($qBase, ['sort' => $sortAtivo, 'dir' => $dirAtivo === 'asc' ? 'desc' : 'asc'])));
                ?>
                <div class="rerp-mobile-sort">
                    <select id="relFinSortMobile" aria-label="Ordenar lançamentos">
                        <?php foreach ($sortFinOpts as $sk => $sl) : ?>
                            <option value="<?= $esc($sk) ?>"<?= $sortAtivo === $sk ? ' selected' : '' ?>><?= $esc($sl) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <a href="<?= $toggleFinDir ?>" class="rerp-mobile-sort-dir" title="Inverter ordem" aria-label="Inverter ordem"><i class="bx <?= $dirAtivo === 'asc' ? 'bx-sort-up' : 'bx-sort-down' ?>"></i></a>
                </div>
                <div class="rerp-mobile-grid">
                    <?php foreach ($itens as $ln) :
                        $stLbl = $ln['baixado'] ? 'Pago' : ($ln['vencido'] ? 'Vencido' : 'Pendente');
                        $stCls = $ln['baixado'] ? 'is-a' : ($ln['vencido'] ? 'is-neg' : 'is-warn');
                    ?>
                        <div class="rerp-mcard">
                            <div class="rerp-mcard-title"><span><?= $esc($ln['descricao']) ?></span><span class="rerp-badge <?= $stCls ?>"><?= $stLbl ?></span></div>
                            <div class="rerp-mcard-row"><span>Vencimento</span><strong><?= $fmtData($ln['data_vencimento']) ?></strong></div>
                            <div class="rerp-mcard-row"><span>Pessoa</span><strong><?php if ((int) $ln['clientes_id'] > 0) : ?><a class="rerp-entity-link" href="<?= site_url('clientes/visualizar/' . (int) $ln['clientes_id']) ?>"><?= $esc($ln['cliente_fornecedor'] ?: '—') ?></a><?php else : ?><?= $esc($ln['cliente_fornecedor'] ?: '—') ?><?php endif; ?></strong></div>
                            <div class="rerp-mcard-row"><span>Valor</span><strong class="<?= $ln['tipo'] === 'receita' ? 'rerp-val-pos' : 'rerp-val-neg' ?>"><?= $fmtBrl($ln['valor_liquido']) ?></strong></div>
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
    var sel = $('#clienteFinHide').val() ? ($('#clienteFin').val() || '').trim() : '';
    $('#clienteFin').autocomplete({
        source: <?= json_encode(site_url('os/autoCompleteCliente')) ?>, minLength: 2,
        select: function (e, ui) { $('#clienteFinHide').val(ui.item.id || ''); sel = (ui.item.value || ui.item.label || '').trim(); }
    }).on('input', function () { if ($(this).val().trim() !== sel) $('#clienteFinHide').val(''); });
    $('#dataInicialFin, #dataFinalFin').on('change', function () { if ($('#dataInicialFin').val() || $('#dataFinalFin').val()) $('#relFinPeriodo').val('personalizado'); });
    $('#relFinSortMobile').on('change', function () {
        var col = $(this).val() || 'data_vencimento';
        $('#relFinSort').val(col);
        $('#relFinDir').val(col === 'valor_liquido' ? 'desc' : 'asc');
        $('#formRelFinErp').trigger('submit');
    });
});
</script>
