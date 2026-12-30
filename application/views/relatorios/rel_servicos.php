<?php
$isDark = in_array((string) ($configuration['app_theme'] ?? ''), ['puredark', 'darkviolet', 'darkorange'], true);
$f = $filtros ?? [];
$rel = $relatorio ?? [];
$modo = (string) ($rel['modo'] ?? 'lista');
$per = $rel['periodo'] ?? ['periodo' => '30dias', 'dataInicial' => '', 'dataFinal' => '', 'label' => 'Últimos 30 dias'];
$k = $rel['kpis'] ?? [];
$sortAtivo = (string) ($rel['sort'] ?? ($f['sort'] ?? 'faturamento'));
$dirAtivo = (string) ($rel['dir'] ?? ($f['dir'] ?? 'desc'));
$totalReg = (int) ($rel['total_registros'] ?? 0);
$podeOsTab = $this->permission->checkPermission($this->session->userdata('permissao'), 'rOs');

$esc = static fn ($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
$fmtBrl = static fn ($v) => 'R$ ' . number_format((float) $v, 2, ',', '.');
$fmtQtd = static fn ($v) => fmod((float) $v, 1.0) == 0.0 ? number_format((float) $v, 0, ',', '.') : number_format((float) $v, 2, ',', '.');
$fmtData = static fn ($d) => ($d && $d !== '0000-00-00') ? date('d/m/Y', strtotime($d)) : '—';

$periodos = ['7dias' => '7 dias', '30dias' => '30 dias', '90dias' => '90 dias', 'mes' => 'Este mês', 'mes_anterior' => 'Mês anterior', '12meses' => '12 meses', 'todos' => 'Tudo'];
$qBase = array_filter([
    'periodo' => $per['periodo'],
    'dataInicial' => $f['dataInicial'] ?? '',
    'dataFinal' => $f['dataFinal'] ?? '',
    'servico_id' => $f['servico_id'] ?? '',
    'busca' => $f['busca'] ?? '',
    'sort' => $sortAtivo,
    'dir' => $dirAtivo,
], static fn ($v) => $v !== '' && $v !== null && $v !== 0);
$sortUrl = static function (string $col) use ($qBase, $sortAtivo, $dirAtivo): string {
    $defaultDir = ($col === 'nome') ? 'asc' : 'desc';
    $nextDir = ($sortAtivo === $col) ? ($dirAtivo === 'asc' ? 'desc' : 'asc') : $defaultDir;
    return site_url('relatorios/servicos?' . http_build_query(array_merge($qBase, ['sort' => $col, 'dir' => $nextDir])));
};
$sortIcon = static function (string $col) use ($sortAtivo, $dirAtivo): string {
    if ($sortAtivo !== $col) {
        return 'bx bx-sort-alt-2';
    }
    return $dirAtivo === 'asc' ? 'bx bx-chevron-up' : 'bx bx-chevron-down';
};
$urlXls = site_url('relatorios/servicos?' . http_build_query(array_merge($qBase, ['format' => 'xls'])));
?>
<link rel="stylesheet" href="<?= base_url('assets/js/jquery-ui/css/smoothness/jquery-ui-1.9.2.custom.css') ?>" />
<link rel="stylesheet" href="<?= base_url('assets/css/relatorios-erp.css?v=' . (@filemtime(FCPATH . 'assets/css/relatorios-erp.css') ?: '1')) ?>">

<div class="rerp-root<?= $isDark ? ' is-dark' : '' ?>">
    <div class="rerp-header">
        <div class="rerp-title-wrap">
            <span class="rerp-title-icon"><i class="bx bx-briefcase-alt-2"></i></span>
            <div>
                <h5><?= $modo === 'servico_unico' ? 'Raio-X do Serviço' : 'Relatório de Serviços' ?></h5>
                <div class="rerp-title-sub"><?= $esc($per['label']) ?><?= ($per['dataInicial'] || $per['dataFinal']) ? (' · ' . $fmtData($per['dataInicial']) . ' até ' . $fmtData($per['dataFinal'])) : '' ?></div>
            </div>
        </div>
        <div class="rerp-header-actions">
            <a href="<?= site_url('relatorios') ?>" class="button btn btn-warning"><span class="button__icon"><i class="bx bx-arrow-back"></i></span><span class="button__text2">Central</span></a>
            <?php if ($modo === 'lista') : ?>
                <a href="<?= $urlXls ?>" class="button btn btn-success"><span class="button__icon"><i class="bx bx-spreadsheet"></i></span><span class="button__text2">Excel</span></a>
            <?php endif; ?>
            <a target="_blank" href="<?= site_url('relatorios/servicosRapid') ?>" class="button btn btn-inverse"><span class="button__icon"><i class="bx bxs-file-pdf"></i></span><span class="button__text2">PDF</span></a>
        </div>
    </div>

    <?php if ($podeOsTab) : ?>
        <div class="rerp-section-tabs" role="tablist" style="margin-bottom:12px;">
            <a href="<?= site_url('relatorios/os?periodo=' . urlencode($per['periodo'])) ?>" class="rerp-section-tab"><i class="bx bx-wrench"></i> Ordens de Serviço</a>
            <a href="<?= site_url('relatorios/servicos?periodo=' . urlencode($per['periodo'])) ?>" class="rerp-section-tab is-active"><i class="bx bx-briefcase-alt-2"></i> Serviços</a>
        </div>
    <?php endif; ?>

    <div class="rerp-card">
        <div class="rerp-pills js-rerp-scroll" style="margin-bottom:12px;">
            <?php foreach ($periodos as $pKey => $pLbl) :
                $qP = array_merge($qBase, ['periodo' => $pKey]);
                unset($qP['dataInicial'], $qP['dataFinal']);
            ?>
                <a href="<?= site_url('relatorios/servicos?' . http_build_query($qP)) ?>" class="rerp-pill<?= $per['periodo'] === $pKey ? ' is-active' : '' ?>"><?= $esc($pLbl) ?></a>
            <?php endforeach; ?>
        </div>
        <form action="<?= site_url('relatorios/servicos') ?>" method="get" id="formRelSrvErp" style="margin:0;">
            <input type="hidden" name="periodo" id="relSrvPeriodo" value="<?= $esc($per['periodo']) ?>" />
            <input type="hidden" name="servico_id" id="relSrvId" value="<?= (int) ($f['servico_id'] ?? 0) ?>" />
            <input type="hidden" name="sort" id="relSrvSort" value="<?= $esc($sortAtivo) ?>" />
            <input type="hidden" name="dir" id="relSrvDir" value="<?= $esc($dirAtivo) ?>" />
            <div class="rerp-filter-card-grid">
                <div class="rerp-field rerp-span-2"><label for="relSrvBusca">Serviço específico ou busca</label><input type="text" id="relSrvBusca" name="busca" value="<?= $esc($modo === 'servico_unico' ? ($rel['servico']['nome'] ?? '') : ($f['busca'] ?? '')) ?>" placeholder="Buscar serviço..." autocomplete="off" /></div>
                <div class="rerp-field"><label for="relSrvDataIni">De</label><input type="date" id="relSrvDataIni" name="dataInicial" value="<?= $esc($f['dataInicial'] ?? '') ?>" /></div>
                <div class="rerp-field"><label for="relSrvDataFim">Até</label><input type="date" id="relSrvDataFim" name="dataFinal" value="<?= $esc($f['dataFinal'] ?? '') ?>" /></div>
            </div>
            <div class="rerp-filter-footer">
                <?php if ($modo !== 'servico_unico') : ?>
                    <a href="<?= site_url('relatorios/servicos') ?>" class="button btn btn-warning"><span class="button__icon"><i class="bx bx-brush-alt"></i></span><span class="button__text2">Limpar</span></a>
                <?php endif; ?>
                <button type="submit" class="button btn btn-primary"><span class="button__icon"><i class="bx bx-search"></i></span><span class="button__text2">Aplicar</span></button>
            </div>
        </form>
    </div>

    <?php if ($modo === 'servico_unico') :
        $srv = $rel['servico'];
        $execs = $rel['execucoes'] ?? [];
        $qVoltar = $qBase;
        unset($qVoltar['servico_id'], $qVoltar['busca']);
    ?>
        <div class="rerp-focus-banner">
            <div class="rerp-focus-main">
                <span class="rerp-focus-icon"><i class="bx bx-wrench"></i></span>
                <div>
                    <h6 class="rerp-focus-title"><?= $esc($srv['nome']) ?></h6>
                    <div class="rerp-focus-meta"><span><strong>ID:</strong> #<?= (int) $srv['idServicos'] ?></span><span><strong>Preço cadastro:</strong> <?= $fmtBrl($srv['preco']) ?></span></div>
                </div>
            </div>
            <div class="rerp-focus-actions">
                <a href="<?= site_url('servicos/editar/' . (int) $srv['idServicos']) ?>" class="button btn btn-primary"><span class="button__icon"><i class="bx bx-edit"></i></span><span class="button__text2">Editar</span></a>
                <a href="<?= site_url('relatorios/servicos?' . http_build_query($qVoltar)) ?>" class="button btn btn-warning"><span class="button__icon"><i class="bx bx-list-ul"></i></span><span class="button__text2">Todos</span></a>
            </div>
        </div>

        <div class="rerp-kpis">
            <div class="rerp-kpi"><span class="rerp-kpi-lbl">Execuções</span><span class="rerp-kpi-val is-accent"><?= $fmtQtd($k['qtd_exec'] ?? 0) ?>x</span><span class="rerp-kpi-sub">No período</span></div>
            <div class="rerp-kpi"><span class="rerp-kpi-lbl">Faturamento</span><span class="rerp-kpi-val is-pos"><?= $fmtBrl($k['faturamento'] ?? 0) ?></span><span class="rerp-kpi-sub">Ticket médio: <?= $fmtBrl($k['ticket_medio'] ?? 0) ?></span></div>
            <div class="rerp-kpi"><span class="rerp-kpi-lbl">Última Execução</span><span class="rerp-kpi-val" style="font-size:17px;"><?= $fmtData($k['ultima'] ?? '') ?></span><span class="rerp-kpi-sub">Data mais recente</span></div>
        </div>

        <?php $evolSrv = $rel['evolucao'] ?? []; ?>
        <?php if (! empty($evolSrv)) : ?>
            <div class="rerp-card">
                <h6 class="rerp-card-title" style="margin-bottom:10px;"><i class="bx bx-line-chart"></i> Evolução de Faturamento deste Serviço</h6>
                <div class="rerp-chart-box" style="height:240px;"><canvas id="chartSrvRaioX"></canvas></div>
            </div>
        <?php endif; ?>

        <div class="rerp-card">
            <h6 class="rerp-card-title" style="margin-bottom:10px;"><i class="bx bx-history"></i> Execuções em O.S. (<?= $totalReg ?>)</h6>
            <?php if (empty($execs)) : ?><div class="rerp-empty">Nenhuma O.S. com este serviço no período.</div><?php else : ?>
                <div class="rerp-desktop-view"><div class="rerp-table-wrap"><table class="rerp-table">
                    <thead><tr><th>Data</th><th>O.S.</th><th>Cliente</th><th class="tc">Status</th><th class="tc">Qtd</th><th class="tr">Total</th></tr></thead>
                    <tbody><?php foreach ($execs as $ex) : ?><tr>
                        <td><?= $fmtData($ex['data']) ?></td>
                        <td><a class="rerp-entity-link" href="<?= site_url('os/visualizar/' . (int) $ex['os_id']) ?>">O.S. #<?= (int) $ex['os_id'] ?></a></td>
                        <td><?php if ((int) $ex['clientes_id'] > 0) : ?><a class="rerp-entity-link" href="<?= site_url('clientes/visualizar/' . (int) $ex['clientes_id']) ?>"><?= $esc($ex['cliente_nome']) ?></a><?php else : ?><?= $esc($ex['cliente_nome']) ?><?php endif; ?></td>
                        <td class="tc"><?= $esc($ex['status'] ?: '—') ?></td>
                        <td class="tc"><?= $fmtQtd($ex['quantidade']) ?></td>
                        <td class="tr"><strong><?= $fmtBrl($ex['total']) ?></strong></td>
                    </tr><?php endforeach; ?></tbody>
                </table></div></div>
                <div class="rerp-mobile-view"><div class="rerp-mobile-grid"><?php foreach ($execs as $ex) : ?>
                    <div class="rerp-mcard">
                        <div class="rerp-mcard-title"><a class="rerp-entity-link" href="<?= site_url('os/visualizar/' . (int) $ex['os_id']) ?>">O.S. #<?= (int) $ex['os_id'] ?></a><span class="rerp-badge is-b"><?= $esc($ex['status'] ?: '—') ?></span></div>
                        <div class="rerp-mcard-row"><span>Cliente</span><strong><?= $esc($ex['cliente_nome']) ?></strong></div>
                        <div class="rerp-mcard-row"><span>Data / Total</span><strong><?= $fmtData($ex['data']) ?> · <?= $fmtBrl($ex['total']) ?></strong></div>
                    </div>
                <?php endforeach; ?></div></div>
            <?php endif; ?>
        </div>
    <?php else :
        $itens = $rel['itens'] ?? [];
    ?>
        <div class="rerp-kpis">
            <div class="rerp-kpi"><span class="rerp-kpi-lbl">Serviços</span><span class="rerp-kpi-val is-accent"><?= (int) ($k['total_servicos'] ?? 0) ?></span><span class="rerp-kpi-sub">No catálogo</span></div>
            <div class="rerp-kpi"><span class="rerp-kpi-lbl">Execuções</span><span class="rerp-kpi-val"><?= $fmtQtd($k['qtd_exec'] ?? 0) ?>x</span><span class="rerp-kpi-sub">No período</span></div>
            <div class="rerp-kpi"><span class="rerp-kpi-lbl">Faturamento</span><span class="rerp-kpi-val is-pos"><?= $fmtBrl($k['faturamento'] ?? 0) ?></span><span class="rerp-kpi-sub">Somente O.S.</span></div>
        </div>
        <div class="rerp-card">
            <h6 class="rerp-card-title" style="margin-bottom:10px;"><i class="bx bx-list-check"></i> Desempenho por Serviço · <?= $totalReg ?> <?= $totalReg === 1 ? 'item' : 'itens' ?></h6>
            <?php if (empty($itens)) : ?><div class="rerp-empty">Nenhum serviço encontrado.</div><?php else : ?>
                <div class="rerp-desktop-view"><div class="rerp-table-wrap"><table class="rerp-table is-nowrap">
                    <thead><tr>
                        <th><a class="rerp-sort-link<?= $sortAtivo === 'nome' ? ' is-active' : '' ?>" href="<?= $sortUrl('nome') ?>">Serviço <i class="<?= $sortIcon('nome') ?>"></i></a></th>
                        <th class="tr"><a class="rerp-sort-link<?= $sortAtivo === 'preco' ? ' is-active' : '' ?>" href="<?= $sortUrl('preco') ?>">Preço <i class="<?= $sortIcon('preco') ?>"></i></a></th>
                        <th class="tc"><a class="rerp-sort-link<?= $sortAtivo === 'qtd_exec' ? ' is-active' : '' ?>" href="<?= $sortUrl('qtd_exec') ?>">Execuções <i class="<?= $sortIcon('qtd_exec') ?>"></i></a></th>
                        <th class="tr"><a class="rerp-sort-link<?= $sortAtivo === 'faturamento' ? ' is-active' : '' ?>" href="<?= $sortUrl('faturamento') ?>">Faturamento <i class="<?= $sortIcon('faturamento') ?>"></i></a></th>
                        <th class="tc"><a class="rerp-sort-link<?= $sortAtivo === 'ultima' ? ' is-active' : '' ?>" href="<?= $sortUrl('ultima') ?>">Última <i class="<?= $sortIcon('ultima') ?>"></i></a></th>
                        <th class="tc">Ação</th>
                    </tr></thead>
                    <tbody><?php foreach ($itens as $it) : $sid = (int) $it['idServicos']; ?><tr>
                        <td class="rerp-prod-cell" title="<?= $esc($it['nome']) ?>"><a class="rerp-entity-link" href="<?= site_url('servicos/editar/' . $sid) ?>"><?= $esc($it['nome']) ?></a></td>
                        <td class="tr"><?= $fmtBrl($it['preco']) ?></td>
                        <td class="tc"><strong><?= $fmtQtd($it['qtd_exec']) ?>x</strong></td>
                        <td class="tr"><strong><?= $fmtBrl($it['faturamento']) ?></strong></td>
                        <td class="tc"><?= $fmtData($it['ultima']) ?></td>
                        <td class="tc"><a class="rerp-quick-action-btn" href="<?= site_url('relatorios/servicos?' . http_build_query(array_merge($qBase, ['servico_id' => $sid]))) ?>"><i class="bx bx-search-alt"></i> Raio-X</a></td>
                    </tr><?php endforeach; ?></tbody>
                </table></div></div>
                <div class="rerp-mobile-view">
                    <?php
                        $sortSrvOpts = [
                            'faturamento' => 'Ordenar: Faturamento',
                            'qtd_exec' => 'Ordenar: Execuções',
                            'preco' => 'Ordenar: Preço',
                            'ultima' => 'Ordenar: Última execução',
                            'nome' => 'Ordenar: Nome',
                        ];
                        $toggleSrvDir = site_url('relatorios/servicos?' . http_build_query(array_merge($qBase, ['sort' => $sortAtivo, 'dir' => $dirAtivo === 'asc' ? 'desc' : 'asc'])));
                    ?>
                    <div class="rerp-mobile-sort">
                        <select id="relSrvSortMobile" aria-label="Ordenar serviços">
                            <?php foreach ($sortSrvOpts as $sk => $sl) : ?>
                                <option value="<?= $esc($sk) ?>"<?= $sortAtivo === $sk ? ' selected' : '' ?>><?= $esc($sl) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <a href="<?= $toggleSrvDir ?>" class="rerp-mobile-sort-dir" title="Inverter ordem" aria-label="Inverter ordem"><i class="bx <?= $dirAtivo === 'asc' ? 'bx-sort-up' : 'bx-sort-down' ?>"></i></a>
                    </div>
                    <div class="rerp-mobile-grid"><?php foreach ($itens as $it) : $sid = (int) $it['idServicos']; ?>
                    <div class="rerp-mcard">
                        <div class="rerp-mcard-title"><a class="rerp-entity-link" href="<?= site_url('servicos/editar/' . $sid) ?>"><?= $esc($it['nome']) ?></a><span class="rerp-badge is-a"><?= $fmtQtd($it['qtd_exec']) ?>x</span></div>
                        <div class="rerp-mcard-row"><span>Preço / Fat.</span><strong><?= $fmtBrl($it['preco']) ?> · <?= $fmtBrl($it['faturamento']) ?></strong></div>
                        <div class="rerp-mcard-actions"><a class="rerp-quick-action-btn" href="<?= site_url('relatorios/servicos?' . http_build_query(array_merge($qBase, ['servico_id' => $sid]))) ?>"><i class="bx bx-search-alt"></i> Raio-X</a></div>
                    </div>
                <?php endforeach; ?></div></div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>
<script src="<?= base_url('assets/js/jquery-ui/js/jquery-ui-1.9.2.custom.js') ?>"></script>
<?php if ($modo === 'servico_unico' && ! empty($evolSrv)) : ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@3.7.0/dist/chart.min.js"></script>
<?php endif; ?>
<script>
$(document).ready(function () {
    var sel = $('#relSrvId').val() > 0 ? ($('#relSrvBusca').val() || '').trim() : '';
    $('#relSrvBusca').autocomplete({
        source: <?= json_encode(site_url('os/autoCompleteServico')) ?>, minLength: 2,
        select: function (e, ui) { $('#relSrvId').val(ui.item.id || ''); sel = (ui.item.value || ui.item.label || '').trim(); }
    }).on('input', function () { if ($(this).val().trim() !== sel) $('#relSrvId').val(''); });
    $('#relSrvDataIni, #relSrvDataFim').on('change', function () { if ($('#relSrvDataIni').val() || $('#relSrvDataFim').val()) $('#relSrvPeriodo').val('personalizado'); });
    $('#relSrvSortMobile').on('change', function () {
        var col = $(this).val() || 'faturamento';
        $('#relSrvSort').val(col);
        $('#relSrvDir').val(col === 'nome' ? 'asc' : 'desc');
        $('#formRelSrvErp').trigger('submit');
    });
    <?php if ($modo === 'servico_unico' && ! empty($evolSrv)) : ?>
    var evolSrv = <?= json_encode($evolSrv, JSON_UNESCAPED_UNICODE) ?>;
    var canvasSrv = document.getElementById('chartSrvRaioX');
    if (canvasSrv && typeof Chart !== 'undefined') {
        var isDarkSrv = document.documentElement.classList.contains('mapos-theme-dark') || <?= $isDark ? 'true' : 'false' ?>;
        var textColorSrv = isDarkSrv ? '#cbd5e1' : '#334155';
        var gridColorSrv = isDarkSrv ? 'rgba(148,163,184,0.14)' : 'rgba(15,23,42,0.08)';
        var chSrv = new Chart(canvasSrv, {
            type: 'line',
            data: {
                labels: evolSrv.map(function (x) { return x.label; }),
                datasets: [{ label: 'Faturamento', data: evolSrv.map(function (x) { return x.faturamento; }), borderColor: '#16a34a', backgroundColor: 'rgba(22,163,74,0.12)', fill: true, tension: 0.3 }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: { legend: { position: 'bottom', labels: { color: textColorSrv } } },
                scales: {
                    x: { ticks: { color: textColorSrv }, grid: { display: false } },
                    y: { beginAtZero: true, ticks: { color: textColorSrv }, grid: { color: gridColorSrv } }
                }
            }
        });
        if (window.MaposCharts) window.MaposCharts.register(chSrv);
    }
    <?php endif; ?>
});
</script>
