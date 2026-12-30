<?php
$isDark = in_array((string) ($configuration['app_theme'] ?? ''), ['puredark', 'darkviolet', 'darkorange'], true);
$f = $filtros ?? [];
$rel = $relatorio ?? [];
$per = $rel['periodo'] ?? ['periodo' => '30dias', 'dataInicial' => '', 'dataFinal' => '', 'label' => 'Últimos 30 dias'];
$k = $rel['kpis'] ?? [];
$sortAtivo = (string) ($rel['sort'] ?? ($f['sort'] ?? 'dataInicial'));
$dirAtivo = (string) ($rel['dir'] ?? ($f['dir'] ?? 'desc'));
$itens = $rel['itens'] ?? [];
$podeServTab = $this->permission->checkPermission($this->session->userdata('permissao'), 'rServico');
$totalReg = (int) ($rel['total_registros'] ?? 0);
$statusList = $configuration['os_status_list_array'] ?? MY_Controller::getTodosStatusSistema();

$esc = static fn ($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
$fmtBrl = static fn ($v) => 'R$ ' . number_format((float) $v, 2, ',', '.');
$fmtData = static fn ($d) => ($d && $d !== '0000-00-00') ? date('d/m/Y', strtotime($d)) : '—';

$periodos = ['hoje' => 'Hoje', '7dias' => '7 dias', '30dias' => '30 dias', '90dias' => '90 dias', 'mes' => 'Este mês', 'mes_anterior' => 'Mês anterior', 'todos' => 'Tudo'];
$qBase = array_filter([
    'periodo' => $per['periodo'],
    'dataInicial' => $per['dataInicial'],
    'dataFinal' => $per['dataFinal'],
    'cliente' => $f['cliente'] ?? '',
    'responsavel' => $f['responsavel'] ?? '',
    'produto' => $f['produto'] ?? '',
    'servico' => $f['servico'] ?? '',
    'status' => $f['status'] ?? '',
], static fn ($v) => $v !== '' && $v !== null);
$qNav = array_merge($qBase, ['sort' => $sortAtivo, 'dir' => $dirAtivo]);
$sortUrl = static function (string $col) use ($qBase, $sortAtivo, $dirAtivo): string {
    $defaultDir = in_array($col, ['nomeCliente', 'tecnico', 'status'], true) ? 'asc' : 'desc';
    $nextDir = ($sortAtivo === $col) ? ($dirAtivo === 'asc' ? 'desc' : 'asc') : $defaultDir;
    return site_url('relatorios/os?' . http_build_query(array_merge($qBase, ['sort' => $col, 'dir' => $nextDir])));
};
$sortIcon = static function (string $col) use ($sortAtivo, $dirAtivo): string {
    if ($sortAtivo !== $col) {
        return 'bx bx-sort-alt-2';
    }
    return $dirAtivo === 'asc' ? 'bx bx-chevron-up' : 'bx bx-chevron-down';
};
$urlPdf = site_url('relatorios/osCustom?' . http_build_query($qBase));
$urlXls = site_url('relatorios/osCustom?' . http_build_query(array_merge($qBase, ['format' => 'xls'])));
?>
<link rel="stylesheet" href="<?= base_url('assets/js/jquery-ui/css/smoothness/jquery-ui-1.9.2.custom.css') ?>" />
<link rel="stylesheet" href="<?= base_url('assets/css/relatorios-erp.css?v=' . (@filemtime(FCPATH . 'assets/css/relatorios-erp.css') ?: '1')) ?>">

<div class="rerp-root<?= $isDark ? ' is-dark' : '' ?>">
    <div class="rerp-header">
        <div class="rerp-title-wrap">
            <span class="rerp-title-icon"><i class="bx bx-wrench"></i></span>
            <div>
                <h5>Relatório de Ordens de Serviço</h5>
                <div class="rerp-title-sub"><?= $esc($per['label']) ?><?= ($per['dataInicial'] || $per['dataFinal']) ? (' · ' . $fmtData($per['dataInicial']) . ' até ' . $fmtData($per['dataFinal'])) : '' ?></div>
            </div>
        </div>
        <div class="rerp-header-actions">
            <a href="<?= site_url('relatorios') ?>" class="button btn btn-warning"><span class="button__icon"><i class="bx bx-arrow-back"></i></span><span class="button__text2">Central</span></a>
            <a target="_blank" href="<?= $urlXls ?>" class="button btn btn-success"><span class="button__icon"><i class="bx bx-spreadsheet"></i></span><span class="button__text2">Excel</span></a>
            <a target="_blank" href="<?= $urlPdf ?>" class="button btn btn-inverse"><span class="button__icon"><i class="bx bxs-file-pdf"></i></span><span class="button__text2">PDF</span></a>
        </div>
    </div>

    <?php if ($podeServTab) : ?>
        <div class="rerp-section-tabs" role="tablist" style="margin-bottom:12px;">
            <a href="<?= site_url('relatorios/os?periodo=' . urlencode($per['periodo'])) ?>" class="rerp-section-tab is-active"><i class="bx bx-wrench"></i> Ordens de Serviço</a>
            <a href="<?= site_url('relatorios/servicos?periodo=' . urlencode($per['periodo'])) ?>" class="rerp-section-tab"><i class="bx bx-briefcase-alt-2"></i> Serviços</a>
        </div>
    <?php endif; ?>

    <div class="rerp-card">
        <div class="rerp-pills js-rerp-scroll" style="margin-bottom:12px;">
            <?php foreach ($periodos as $pKey => $pLbl) :
                $qP = array_merge($qNav, ['periodo' => $pKey]);
                unset($qP['dataInicial'], $qP['dataFinal']);
            ?>
                <a href="<?= site_url('relatorios/os?' . http_build_query($qP)) ?>" class="rerp-pill<?= $per['periodo'] === $pKey ? ' is-active' : '' ?>"><?= $esc($pLbl) ?></a>
            <?php endforeach; ?>
        </div>
        <form action="<?= site_url('relatorios/os') ?>" method="get" id="formRelOsErp" style="margin:0;">
            <input type="hidden" name="periodo" id="relOsPeriodo" value="<?= $esc($per['periodo']) ?>" />
            <input type="hidden" name="sort" id="relOsSort" value="<?= $esc($sortAtivo) ?>" />
            <input type="hidden" name="dir" id="relOsDir" value="<?= $esc($dirAtivo) ?>" />
            <div class="rerp-filter-card-grid">
                <div class="rerp-field"><label for="dataInicialOs">De</label><input id="dataInicialOs" type="date" name="dataInicial" value="<?= $esc($f['dataInicial'] ?? '') ?>" /></div>
                <div class="rerp-field"><label for="dataFinalOs">Até</label><input id="dataFinalOs" type="date" name="dataFinal" value="<?= $esc($f['dataFinal'] ?? '') ?>" /></div>
                <div class="rerp-field"><label for="cliente">Cliente</label><input type="text" id="cliente" name="cliente_nome" value="<?= $esc($f['cliente_nome'] ?? '') ?>" placeholder="Buscar cliente..." /><input type="hidden" name="cliente" id="clienteHide" value="<?= $esc($f['cliente'] ?? '') ?>" /></div>
                <div class="rerp-field"><label for="tecnico">Técnico</label><input type="text" id="tecnico" name="responsavel_nome" value="<?= $esc($f['responsavel_nome'] ?? '') ?>" placeholder="Buscar técnico..." /><input type="hidden" name="responsavel" id="responsavelHide" value="<?= $esc($f['responsavel'] ?? '') ?>" /></div>
                <div class="rerp-field"><label for="produtoRelOs">Produto / Peça</label><input type="text" id="produtoRelOs" name="produto_nome" value="<?= $esc($f['produto_nome'] ?? '') ?>" placeholder="Filtrar por peça..." /><input type="hidden" name="produto" id="produtoHide" value="<?= $esc($f['produto'] ?? '') ?>" /></div>
                <div class="rerp-field"><label for="servicoRelOs">Serviço</label><input type="text" id="servicoRelOs" name="servico_nome" value="<?= $esc($f['servico_nome'] ?? '') ?>" placeholder="Filtrar por serviço..." /><input type="hidden" name="servico" id="servicoHide" value="<?= $esc($f['servico'] ?? '') ?>" /></div>
                <div class="rerp-field">
                    <label for="statusRelOs">Status</label>
                    <select name="status" id="statusRelOs">
                        <option value="">Todos</option>
                        <?php foreach ($statusList as $stOpt) : ?>
                            <option value="<?= $esc($stOpt) ?>"<?= ($f['status'] ?? '') === $stOpt ? ' selected' : '' ?>><?= $esc($stOpt) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="rerp-filter-footer">
                <a href="<?= site_url('relatorios/os') ?>" class="button btn btn-warning"><span class="button__icon"><i class="bx bx-brush-alt"></i></span><span class="button__text2">Limpar</span></a>
                <button type="submit" class="button btn btn-primary"><span class="button__icon"><i class="bx bx-search"></i></span><span class="button__text2">Aplicar</span></button>
            </div>
        </form>
    </div>

    <div class="rerp-kpis">
        <div class="rerp-kpi"><span class="rerp-kpi-lbl">Ordens</span><span class="rerp-kpi-val is-accent"><?= (int) ($k['qtd_os'] ?? 0) ?></span><span class="rerp-kpi-sub"><?= (int) ($k['em_aberto'] ?? 0) ?> em aberto</span></div>
        <div class="rerp-kpi"><span class="rerp-kpi-lbl">Atrasadas</span><span class="rerp-kpi-val <?= (int) ($k['atrasadas'] ?? 0) > 0 ? 'is-neg' : 'is-pos' ?>"><?= (int) ($k['atrasadas'] ?? 0) ?></span><span class="rerp-kpi-sub">Prazo vencido</span></div>
        <div class="rerp-kpi"><span class="rerp-kpi-lbl">Faturamento</span><span class="rerp-kpi-val is-accent"><?= $fmtBrl($k['faturamento'] ?? 0) ?></span><span class="rerp-kpi-sub">Ticket: <?= $fmtBrl($k['ticket_medio'] ?? 0) ?></span></div>
        <div class="rerp-kpi"><span class="rerp-kpi-lbl">Peças / Produtos</span><span class="rerp-kpi-val"><?= $fmtBrl($k['total_pecas'] ?? 0) ?></span><span class="rerp-kpi-sub">Total bruto de peças</span></div>
        <div class="rerp-kpi"><span class="rerp-kpi-lbl">Serviços</span><span class="rerp-kpi-val is-pos"><?= $fmtBrl($k['total_servicos'] ?? 0) ?></span><span class="rerp-kpi-sub">Mão de obra</span></div>
    </div>

    <div class="rerp-card">
        <h6 class="rerp-card-title" style="margin-bottom:10px;"><i class="bx bx-file"></i> Listagem de Ordens · <?= $totalReg ?> <?= $totalReg === 1 ? 'registro' : 'registros' ?></h6>
        <?php if ($totalReg > 250) : ?><div class="rerp-limit-note"><i class="bx bx-info-circle"></i> Exibindo as 250 principais O.S. em tela. KPIs e exportação Excel consideram todo o período.</div><?php endif; ?>
        <?php if (empty($itens)) : ?>
            <div class="rerp-empty">Nenhuma O.S. encontrada com os filtros selecionados.</div>
        <?php else : ?>
            <div class="rerp-desktop-view">
                <div class="rerp-table-wrap">
                    <table class="rerp-table is-nowrap">
                        <thead><tr>
                            <th><a class="rerp-sort-link<?= $sortAtivo === 'idOs' ? ' is-active' : '' ?>" href="<?= $sortUrl('idOs') ?>">O.S. <i class="<?= $sortIcon('idOs') ?>"></i></a></th>
                            <th><a class="rerp-sort-link<?= $sortAtivo === 'dataInicial' ? ' is-active' : '' ?>" href="<?= $sortUrl('dataInicial') ?>">Entrada <i class="<?= $sortIcon('dataInicial') ?>"></i></a></th>
                            <th><a class="rerp-sort-link<?= $sortAtivo === 'dataFinal' ? ' is-active' : '' ?>" href="<?= $sortUrl('dataFinal') ?>">Prazo <i class="<?= $sortIcon('dataFinal') ?>"></i></a></th>
                            <th><a class="rerp-sort-link<?= $sortAtivo === 'nomeCliente' ? ' is-active' : '' ?>" href="<?= $sortUrl('nomeCliente') ?>">Cliente <i class="<?= $sortIcon('nomeCliente') ?>"></i></a></th>
                            <th><a class="rerp-sort-link<?= $sortAtivo === 'tecnico' ? ' is-active' : '' ?>" href="<?= $sortUrl('tecnico') ?>">Técnico <i class="<?= $sortIcon('tecnico') ?>"></i></a></th>
                            <th class="tc"><a class="rerp-sort-link<?= $sortAtivo === 'status' ? ' is-active' : '' ?>" href="<?= $sortUrl('status') ?>">Status <i class="<?= $sortIcon('status') ?>"></i></a></th>
                            <th class="tr"><a class="rerp-sort-link<?= $sortAtivo === 'total_pecas' ? ' is-active' : '' ?>" href="<?= $sortUrl('total_pecas') ?>">Peças <i class="<?= $sortIcon('total_pecas') ?>"></i></a></th>
                            <th class="tr"><a class="rerp-sort-link<?= $sortAtivo === 'total_servicos' ? ' is-active' : '' ?>" href="<?= $sortUrl('total_servicos') ?>">Serviços <i class="<?= $sortIcon('total_servicos') ?>"></i></a></th>
                            <th class="tr"><a class="rerp-sort-link<?= $sortAtivo === 'valor_liquido' ? ' is-active' : '' ?>" href="<?= $sortUrl('valor_liquido') ?>">Total Líq. <i class="<?= $sortIcon('valor_liquido') ?>"></i></a></th>
                        </tr></thead>
                        <tbody>
                            <?php foreach ($itens as $o) : ?>
                                <tr>
                                    <td><a class="rerp-entity-link" href="<?= site_url('os/visualizar/' . (int) $o['idOs']) ?>">#<?= (int) $o['idOs'] ?></a></td>
                                    <td><?= $fmtData($o['dataInicial']) ?></td>
                                    <td class="<?= $o['atrasada'] ? 'rerp-val-neg' : '' ?>"><?= $fmtData($o['dataFinal']) ?></td>
                                    <td class="rerp-prod-cell" title="<?= $esc($o['nomeCliente']) ?>"><?php if ((int) $o['clientes_id'] > 0) : ?><a class="rerp-entity-link" href="<?= site_url('clientes/visualizar/' . (int) $o['clientes_id']) ?>"><?= $esc($o['nomeCliente']) ?></a><?php else : ?><?= $esc($o['nomeCliente']) ?><?php endif; ?></td>
                                    <td class="rerp-prod-cell" title="<?= $esc($o['tecnico']) ?>"><?= $esc($o['tecnico']) ?></td>
                                    <td class="tc"><span class="rerp-badge <?= $o['atrasada'] ? 'is-neg' : ($o['faturado'] ? 'is-a' : 'is-b') ?>"><?= $esc($o['status'] ?: '—') ?></span></td>
                                    <td class="tr"><?= $fmtBrl($o['total_pecas']) ?></td>
                                    <td class="tr"><?= $fmtBrl($o['total_servicos']) ?></td>
                                    <td class="tr"><strong><?= $fmtBrl($o['valor_liquido']) ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="rerp-mobile-view">
                <?php
                    $sortOsOpts = [
                        'dataInicial' => 'Ordenar: Entrada',
                        'idOs' => 'Ordenar: Nº O.S.',
                        'dataFinal' => 'Ordenar: Prazo',
                        'valor_liquido' => 'Ordenar: Total Líquido',
                        'total_servicos' => 'Ordenar: Serviços',
                        'total_pecas' => 'Ordenar: Peças',
                        'nomeCliente' => 'Ordenar: Cliente',
                    ];
                    $toggleOsDir = site_url('relatorios/os?' . http_build_query(array_merge($qBase, ['sort' => $sortAtivo, 'dir' => $dirAtivo === 'asc' ? 'desc' : 'asc'])));
                ?>
                <div class="rerp-mobile-sort">
                    <select id="relOsSortMobile" aria-label="Ordenar ordens de serviço">
                        <?php foreach ($sortOsOpts as $sk => $sl) : ?>
                            <option value="<?= $esc($sk) ?>"<?= $sortAtivo === $sk ? ' selected' : '' ?>><?= $esc($sl) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <a href="<?= $toggleOsDir ?>" class="rerp-mobile-sort-dir" title="Inverter ordem" aria-label="Inverter ordem"><i class="bx <?= $dirAtivo === 'asc' ? 'bx-sort-up' : 'bx-sort-down' ?>"></i></a>
                </div>
                <div class="rerp-mobile-grid">
                    <?php foreach ($itens as $o) : ?>
                        <div class="rerp-mcard">
                            <div class="rerp-mcard-title"><a class="rerp-entity-link" href="<?= site_url('os/visualizar/' . (int) $o['idOs']) ?>">O.S. #<?= (int) $o['idOs'] ?></a><span class="rerp-badge <?= $o['atrasada'] ? 'is-neg' : ($o['faturado'] ? 'is-a' : 'is-b') ?>"><?= $esc($o['status'] ?: '—') ?></span></div>
                            <div class="rerp-mcard-row"><span>Cliente</span><strong><?php if ((int) $o['clientes_id'] > 0) : ?><a class="rerp-entity-link" href="<?= site_url('clientes/visualizar/' . (int) $o['clientes_id']) ?>"><?= $esc($o['nomeCliente']) ?></a><?php else : ?><?= $esc($o['nomeCliente']) ?><?php endif; ?></strong></div>
                            <div class="rerp-mcard-row"><span>Entrada / Prazo</span><strong><?= $fmtData($o['dataInicial']) ?> · <?= $fmtData($o['dataFinal']) ?></strong></div>
                            <div class="rerp-mcard-row"><span>Peças / Serviços</span><strong><?= $fmtBrl($o['total_pecas']) ?> / <?= $fmtBrl($o['total_servicos']) ?></strong></div>
                            <div class="rerp-mcard-row"><span>Total líquido</span><strong><?= $fmtBrl($o['valor_liquido']) ?></strong></div>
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
    bindAc('#produtoRelOs', '#produtoHide', <?= json_encode(site_url('os/autoCompleteProduto')) ?>);
    bindAc('#servicoRelOs', '#servicoHide', <?= json_encode(site_url('os/autoCompleteServico')) ?>);
    $('#dataInicialOs, #dataFinalOs').on('change', function () { if ($('#dataInicialOs').val() || $('#dataFinalOs').val()) $('#relOsPeriodo').val('personalizado'); });
    $('#relOsSortMobile').on('change', function () {
        var col = $(this).val() || 'dataInicial';
        $('#relOsSort').val(col);
        $('#relOsDir').val(col === 'nomeCliente' ? 'asc' : 'desc');
        $('#formRelOsErp').trigger('submit');
    });
});
</script>
