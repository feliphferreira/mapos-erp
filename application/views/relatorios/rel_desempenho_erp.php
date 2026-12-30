<?php
$isDark = in_array((string) ($configuration['app_theme'] ?? ''), ['puredark', 'darkviolet', 'darkorange'], true);
$f = $filtros ?? [];
$rel = $relatorio ?? [];
$res = $rel['resumo'] ?? [];
$maisVendidos = $rel['mais_vendidos'] ?? [];
$maisLucrativos = $rel['mais_lucrativos'] ?? [];
$curvaAbc = $rel['curva_abc'] ?? [];
$abcResumo = $rel['abc_resumo'] ?? [];
$estoqueParado = $rel['estoque_parado'] ?? [];
$topClientes = $rel['top_clientes'] ?? [];
$formasPgto = $rel['formas_pagamento'] ?? [];
$evolucao = $rel['evolucao_diaria'] ?? [];
$dre = $rel['dre'] ?? [];
$cats = $rel['categorias_lista'] ?? [];

$abaAtual = (string) ($f['aba'] ?? 'resumo');
$periodoAtual = (string) ($f['periodo'] ?? 'mes');
$dataInicial = (string) ($f['dataInicial'] ?? date('Y-m-01'));
$dataFinal = (string) ($f['dataFinal'] ?? date('Y-m-d'));
$origem = (string) ($f['origem'] ?? '');
$situacao = (string) ($f['situacao'] ?? 'todos_ativos');
$categoria = (string) ($f['categoria'] ?? '');
$diasParado = (int) ($f['dias_parado'] ?? 30);
$busca = (string) ($f['busca'] ?? '');
$ordenarMv = (string) ($f['ordenar_mv'] ?? 'qtd');
$ordenarLucro = (string) ($f['ordenar_lucro'] ?? 'lucro');
$filtroMargem = (string) ($f['filtro_margem'] ?? '');
$qtdMargemTotal = (int) ($rel['qtd_margem_total'] ?? count($maisLucrativos));
$qtdMargemBaixa = (int) ($rel['qtd_margem_baixa'] ?? 0);
$qtdMargemNegativa = (int) ($rel['qtd_margem_negativa'] ?? 0);

$baseQuery = http_build_query([
    'periodo' => $periodoAtual,
    'dataInicial' => $dataInicial,
    'dataFinal' => $dataFinal,
    'origem' => $origem,
    'situacao' => $situacao,
    'categoria' => $categoria,
    'dias_parado' => $diasParado,
    'busca' => $busca,
    'ordenar_mv' => $ordenarMv,
    'ordenar_lucro' => $ordenarLucro,
    'filtro_margem' => $filtroMargem,
]);
$urlPdf = site_url('relatorios/desempenho?' . $baseQuery . '&format=pdf');
$urlXls = site_url('relatorios/desempenho?' . $baseQuery . '&format=xls');

$fmtBrl = static fn ($v) => 'R$ ' . number_format((float) $v, 2, ',', '.');
$fmtPct = static fn ($v) => number_format((float) $v, 1, ',', '.') . '%';
$fmtQtd = static fn ($v) => (floor((float) $v) == (float) $v) ? (string) (int) $v : rtrim(rtrim(number_format((float) $v, 2, ',', '.'), '0'), ',');
$esc = static fn ($v) => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');

$periodos = [
    'hoje' => 'Hoje',
    'ontem' => 'Ontem',
    '7dias' => '7 dias',
    '30dias' => '30 dias',
    'mes' => 'Este mês',
    'mes_anterior' => 'Mês anterior',
    'ano' => 'Este ano',
    'personalizado' => 'Personalizado',
];
$abas = [
    'resumo' => ['lbl' => 'Resumo & DRE', 'icon' => 'bx-line-chart'],
    'mais_vendidos' => ['lbl' => 'Mais Vendidos', 'icon' => 'bx-trophy'],
    'mais_lucrativos' => ['lbl' => 'Mais Lucrativos', 'icon' => 'bx-trending-up'],
    'curva_abc' => ['lbl' => 'Curva ABC', 'icon' => 'bx-layer'],
    'estoque_parado' => ['lbl' => 'Estoque Parado', 'icon' => 'bx-time-five'],
    'clientes_pagamentos' => ['lbl' => 'Clientes & Pagamentos', 'icon' => 'bx-group'],
];
?>
<link rel="stylesheet" href="<?= base_url('assets/css/relatorios-erp.css?v=' . (@filemtime(FCPATH . 'assets/css/relatorios-erp.css') ?: '1')) ?>">
<style>
.rerp-prod-link {
    color: inherit;
    text-decoration: none;
    transition: color 0.15s ease;
}
.rerp-prod-link:hover {
    color: var(--rerp-accent, #0284c7);
    text-decoration: underline;
}
</style>

<div class="rerp-root<?= $isDark ? ' is-dark' : '' ?>">
    <div class="rerp-header">
        <div class="rerp-title-wrap">
            <span class="rerp-title-icon"><i class="bx bx-trending-up"></i></span>
            <div>
                <h5>Desempenho Gerencial</h5>
                <div class="rerp-title-sub"><?= date('d/m/Y', strtotime($dataInicial)) ?> até <?= date('d/m/Y', strtotime($dataFinal)) ?></div>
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
            <a href="<?= $urlPdf ?>" target="_blank" class="button btn btn-primary">
                <span class="button__icon"><i class="bx bxs-file-pdf"></i></span>
                <span class="button__text2">PDF</span>
            </a>
        </div>
    </div>

    <!-- Filtros -->
    <form method="get" action="<?= site_url('relatorios/desempenho') ?>" class="rerp-card" id="rerpFilterForm">
        <input type="hidden" name="aba" id="rerpAbaInput" value="<?= $esc($abaAtual) ?>">
        <input type="hidden" name="periodo" id="rerpPeriodoInput" value="<?= $esc($periodoAtual) ?>">
        <input type="hidden" name="filtro_margem" value="<?= $esc($filtroMargem) ?>">
        <div class="rerp-pills js-rerp-scroll">
            <?php foreach ($periodos as $pKey => $pLbl) : ?>
                <button type="button" class="rerp-pill js-rerp-periodo<?= $periodoAtual === $pKey ? ' is-active' : '' ?>" data-periodo="<?= $esc($pKey) ?>">
                    <?= $esc($pLbl) ?>
                </button>
            <?php endforeach; ?>
        </div>
        <div class="rerp-filter-grid">
            <div class="rerp-field">
                <label for="rerpDataIni">Data inicial</label>
                <input type="date" id="rerpDataIni" name="dataInicial" value="<?= $esc($dataInicial) ?>">
            </div>
            <div class="rerp-field">
                <label for="rerpDataFim">Data final</label>
                <input type="date" id="rerpDataFim" name="dataFinal" value="<?= $esc($dataFinal) ?>">
            </div>
            <div class="rerp-field">
                <label for="rerpOrigem">Origem</label>
                <select id="rerpOrigem" name="origem">
                    <option value="">Vendas e O.S.</option>
                    <option value="venda" <?= $origem === 'venda' ? 'selected' : '' ?>>Somente Vendas</option>
                    <option value="os" <?= $origem === 'os' ? 'selected' : '' ?>>Somente O.S.</option>
                </select>
            </div>
            <div class="rerp-field">
                <label for="rerpSituacao">Situação</label>
                <select id="rerpSituacao" name="situacao">
                    <option value="todos_ativos" <?= $situacao === 'todos_ativos' ? 'selected' : '' ?>>Sem cancelados</option>
                    <option value="faturados" <?= $situacao === 'faturados' ? 'selected' : '' ?>>Faturados</option>
                </select>
            </div>
            <div class="rerp-field">
                <label for="rerpCategoria">Categoria</label>
                <select id="rerpCategoria" name="categoria">
                    <option value="">Todas</option>
                    <?php foreach ($cats as $cOpt) : ?>
                        <option value="<?= $esc($cOpt) ?>" <?= strcasecmp($categoria, $cOpt) === 0 ? 'selected' : '' ?>><?= $esc($cOpt) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="rerp-field">
                <label for="rerpDiasParado">Sem saída há</label>
                <select id="rerpDiasParado" name="dias_parado">
                    <?php foreach ([15, 30, 60, 90, 180] as $dp) : ?>
                        <option value="<?= $dp ?>" <?= $diasParado === $dp ? 'selected' : '' ?>><?= $dp ?> dias</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="rerp-field">
                <label for="rerpBusca">Buscar produto</label>
                <input type="text" id="rerpBusca" name="busca" placeholder="Descrição ou marca..." value="<?= $esc($busca) ?>">
            </div>
            <div class="rerp-field">
                <label>&nbsp;</label>
                <button type="submit" class="button btn btn-primary" style="width:100%;">
                    <span class="button__icon"><i class="bx bx-filter-alt"></i></span>
                    <span class="button__text2">Aplicar</span>
                </button>
            </div>
        </div>
    </form>

    <!-- KPIs -->
    <div class="rerp-kpis">
        <div class="rerp-kpi">
            <span class="rerp-kpi-lbl">Faturamento Líquido</span>
            <span class="rerp-kpi-val is-accent"><?= $fmtBrl($res['faturamento_liquido'] ?? 0) ?></span>
            <span class="rerp-kpi-sub">Descontos: <?= $fmtBrl($res['descontos'] ?? 0) ?></span>
        </div>
        <div class="rerp-kpi">
            <span class="rerp-kpi-lbl">Lucro Bruto</span>
            <span class="rerp-kpi-val <?= (float) ($res['lucro_bruto'] ?? 0) >= 0 ? 'is-pos' : 'is-neg' ?>"><?= $fmtBrl($res['lucro_bruto'] ?? 0) ?></span>
            <span class="rerp-kpi-sub">Margem: <?= $fmtPct($res['margem_bruta_pct'] ?? 0) ?></span>
        </div>
        <div class="rerp-kpi">
            <span class="rerp-kpi-lbl">Resultado Líquido</span>
            <span class="rerp-kpi-val <?= (float) ($res['resultado_liquido'] ?? 0) >= 0 ? 'is-pos' : 'is-neg' ?>"><?= $fmtBrl($res['resultado_liquido'] ?? 0) ?></span>
            <span class="rerp-kpi-sub">Margem: <?= $fmtPct($res['margem_liquida_pct'] ?? 0) ?></span>
        </div>
        <div class="rerp-kpi">
            <span class="rerp-kpi-lbl">Ticket Médio</span>
            <span class="rerp-kpi-val"><?= $fmtBrl($res['ticket_medio'] ?? 0) ?></span>
            <span class="rerp-kpi-sub"><?= (int) ($res['qtd_documentos'] ?? 0) ?> doc. · <?= $fmtQtd($res['qtd_itens'] ?? 0) ?> itens</span>
        </div>
        <div class="rerp-kpi">
            <span class="rerp-kpi-lbl">Capital Parado</span>
            <span class="rerp-kpi-val <?= (float) ($res['capital_parado_total'] ?? 0) > 0 ? 'is-warn' : '' ?>"><?= $fmtBrl($res['capital_parado_total'] ?? 0) ?></span>
            <span class="rerp-kpi-sub"><?= (int) ($res['qtd_produtos_parados'] ?? 0) ?> itens há <?= $diasParado ?>+ dias</span>
        </div>
    </div>

    <!-- Abas em pílulas arrastáveis -->
    <div class="rerp-card" style="padding: 10px 12px;">
        <div class="rerp-pills js-rerp-scroll" id="rerpTabsNav">
            <?php foreach ($abas as $aKey => $aInfo) : ?>
                <button type="button" class="rerp-pill js-rerp-tab<?= $abaAtual === $aKey ? ' is-active' : '' ?>" data-aba="<?= $esc($aKey) ?>">
                    <i class="bx <?= $esc($aInfo['icon']) ?>"></i> <?= $esc($aInfo['lbl']) ?>
                </button>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- ABA: Resumo & DRE -->
    <div class="rerp-pane<?= $abaAtual === 'resumo' ? ' is-active' : '' ?>" data-pane="resumo">
        <div class="rerp-charts-grid">
            <div class="rerp-card" style="margin-bottom:0;">
                <h6 class="rerp-card-title" style="margin-bottom:10px;"><i class="bx bx-line-chart"></i> Evolução Faturamento × Lucro</h6>
                <div class="rerp-chart-box"><canvas id="chartEvolucao"></canvas></div>
            </div>
            <div class="rerp-card" style="margin-bottom:0;">
                <h6 class="rerp-card-title" style="margin-bottom:10px;"><i class="bx bx-credit-card"></i> Formas de Pagamento</h6>
                <div class="rerp-chart-box"><canvas id="chartFormasPgto"></canvas></div>
            </div>
            <div class="rerp-card" style="margin-bottom:0;">
                <h6 class="rerp-card-title" style="margin-bottom:10px;"><i class="bx bx-trophy"></i> Top 10 Mais Vendidos</h6>
                <div class="rerp-chart-box"><canvas id="chartMaisVendidos"></canvas></div>
            </div>
            <div class="rerp-card" style="margin-bottom:0;">
                <h6 class="rerp-card-title" style="margin-bottom:10px;"><i class="bx bx-trending-up"></i> Top 10 Mais Lucrativos</h6>
                <div class="rerp-chart-box"><canvas id="chartMaisLucrativos"></canvas></div>
            </div>
        </div>

        <div class="rerp-card">
            <h6 class="rerp-card-title" style="margin-bottom:10px;"><i class="bx bx-spreadsheet"></i> DRE Gerencial Simplificado</h6>
            <?php foreach ($dre as $dr) :
                $cls = $dr['tipo'] === 'total' ? 'is-total' : ($dr['tipo'] === 'subtotal' ? 'is-subtotal' : '');
                $vCls = ((float) $dr['valor'] < 0) ? 'rerp-val-neg' : 'rerp-val-pos';
            ?>
                <div class="rerp-dre-row <?= $cls ?>">
                    <span><?= $esc($dr['label']) ?></span>
                    <span class="<?= $vCls ?>"><?= $fmtBrl($dr['valor']) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- ABA: Mais Vendidos -->
    <div class="rerp-pane<?= $abaAtual === 'mais_vendidos' ? ' is-active' : '' ?>" data-pane="mais_vendidos">
        <div class="rerp-card">
            <div class="rerp-card-head">
                <h6 class="rerp-card-title"><i class="bx bx-trophy"></i> Produtos Mais Vendidos</h6>
                <div class="rerp-pills">
                    <a href="<?= site_url('relatorios/desempenho?' . http_build_query(array_merge($f, ['aba' => 'mais_vendidos', 'ordenar_mv' => 'qtd']))) ?>" class="rerp-pill<?= $ordenarMv === 'qtd' ? ' is-active' : '' ?>">Por Quantidade</a>
                    <a href="<?= site_url('relatorios/desempenho?' . http_build_query(array_merge($f, ['aba' => 'mais_vendidos', 'ordenar_mv' => 'faturamento']))) ?>" class="rerp-pill<?= $ordenarMv === 'faturamento' ? ' is-active' : '' ?>">Por Faturamento</a>
                </div>
            </div>
            <?php if (empty($maisVendidos)) : ?>
                <div class="rerp-empty">Nenhum produto vendido no período selecionado.</div>
            <?php else : ?>
                <div class="rerp-desktop-view">
                    <div class="rerp-table-wrap">
                        <table class="rerp-table">
                            <thead>
                                <tr>
                                    <th class="tc">#</th>
                                    <th>Produto</th>
                                    <th>Categoria</th>
                                    <th class="tc">Qtd</th>
                                    <th class="tc">Vendas / OS</th>
                                    <th class="tr">Faturamento</th>
                                    <th class="tr">Lucro</th>
                                    <th class="tc">Margem</th>
                                    <th class="tc">Part.</th>
                                    <th class="tc">Estoque</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($maisVendidos as $idx => $p) :
                                    $pidMv = (int) ($p['produtos_id'] ?? 0);
                                ?>
                                    <tr>
                                        <td class="tc"><strong><?= $idx + 1 ?></strong></td>
                                        <td>
                                            <?php if ($pidMv > 0) : ?>
                                                <a class="rerp-prod-link" href="<?= site_url('produtos/visualizar/' . $pidMv) ?>" title="Abrir produto"><strong><?= $esc($p['descricao']) ?></strong></a>
                                            <?php else : ?>
                                                <strong><?= $esc($p['descricao']) ?></strong>
                                            <?php endif; ?>
                                            <?php if ($p['variacao_nome'] !== '') : ?><div style="font-size:11px;color:var(--rerp-muted);"><?= $esc($p['variacao_nome']) ?></div><?php endif; ?>
                                        </td>
                                        <td><?= $esc($p['categoria']) ?></td>
                                        <td class="tc"><strong><?= $fmtQtd($p['qtd_vendida']) ?></strong></td>
                                        <td class="tc"><?= $fmtQtd($p['origem_vendas']) ?> / <?= $fmtQtd($p['origem_os']) ?></td>
                                        <td class="tr"><?= $fmtBrl($p['faturamento_liquido']) ?></td>
                                        <td class="tr <?= $p['lucro'] >= 0 ? 'rerp-val-pos' : 'rerp-val-neg' ?>"><?= $fmtBrl($p['lucro']) ?></td>
                                        <td class="tc"><?= $fmtPct($p['margem_pct']) ?></td>
                                        <td class="tc"><?= $fmtPct($p['participacao_pct']) ?></td>
                                        <td class="tc"><?= (int) $p['estoque_atual'] ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="rerp-mobile-view">
                    <div class="rerp-mobile-grid">
                        <?php foreach ($maisVendidos as $idx => $p) :
                            $pidMv = (int) ($p['produtos_id'] ?? 0);
                        ?>
                            <div class="rerp-mcard">
                                <div class="rerp-mcard-title">
                                    <span>#<?= $idx + 1 ?> · <?php if ($pidMv > 0) : ?><a class="rerp-prod-link" href="<?= site_url('produtos/visualizar/' . $pidMv) ?>"><?= $esc($p['descricao']) ?></a><?php else : ?><?= $esc($p['descricao']) ?><?php endif; ?></span>
                                    <span class="rerp-badge is-b"><?= $fmtQtd($p['qtd_vendida']) ?> un.</span>
                                </div>
                                <?php if ($p['variacao_nome'] !== '') : ?><div class="rerp-mcard-sub"><?= $esc($p['variacao_nome']) ?></div><?php endif; ?>
                                <div class="rerp-mcard-row"><span>Faturamento</span><strong><?= $fmtBrl($p['faturamento_liquido']) ?></strong></div>
                                <div class="rerp-mcard-row"><span>Lucro</span><strong class="<?= $p['lucro'] >= 0 ? 'rerp-val-pos' : 'rerp-val-neg' ?>"><?= $fmtBrl($p['lucro']) ?></strong></div>
                                <div class="rerp-mcard-row"><span>Margem</span><strong><?= $fmtPct($p['margem_pct']) ?></strong></div>
                                <div class="rerp-mcard-row"><span>Estoque atual</span><strong><?= (int) $p['estoque_atual'] ?></strong></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ABA: Mais Lucrativos -->
    <div class="rerp-pane<?= $abaAtual === 'mais_lucrativos' ? ' is-active' : '' ?>" data-pane="mais_lucrativos">
        <div class="rerp-card">
            <div class="rerp-card-head">
                <h6 class="rerp-card-title"><i class="bx bx-trending-up"></i> Produtos Mais Lucrativos</h6>
                <div class="rerp-pills">
                    <a href="<?= site_url('relatorios/desempenho?' . http_build_query(array_merge($f, ['aba' => 'mais_lucrativos', 'ordenar_lucro' => 'lucro']))) ?>" class="rerp-pill<?= $ordenarLucro === 'lucro' ? ' is-active' : '' ?>">Por Lucro</a>
                    <a href="<?= site_url('relatorios/desempenho?' . http_build_query(array_merge($f, ['aba' => 'mais_lucrativos', 'ordenar_lucro' => 'margem']))) ?>" class="rerp-pill<?= $ordenarLucro === 'margem' ? ' is-active' : '' ?>">Por Margem %</a>
                </div>
            </div>
            <div class="rerp-pills js-rerp-scroll" style="margin-bottom:10px;">
                <a href="<?= site_url('relatorios/desempenho?' . http_build_query(array_merge($f, ['aba' => 'mais_lucrativos', 'filtro_margem' => '']))) ?>" class="rerp-pill<?= $filtroMargem === '' ? ' is-active' : '' ?>">
                    Todas<?php if ($qtdMargemTotal > 0) : ?> <span class="rerp-pill-cnt"><?= $qtdMargemTotal ?></span><?php endif; ?>
                </a>
                <a href="<?= site_url('relatorios/desempenho?' . http_build_query(array_merge($f, ['aba' => 'mais_lucrativos', 'filtro_margem' => 'baixa']))) ?>" class="rerp-pill<?= $filtroMargem === 'baixa' ? ' is-active' : '' ?>">
                    Margem &lt; 15%<?php if ($qtdMargemBaixa > 0) : ?> <span class="rerp-pill-cnt is-warn"><?= $qtdMargemBaixa ?></span><?php endif; ?>
                </a>
                <a href="<?= site_url('relatorios/desempenho?' . http_build_query(array_merge($f, ['aba' => 'mais_lucrativos', 'filtro_margem' => 'negativa']))) ?>" class="rerp-pill<?= $filtroMargem === 'negativa' ? ' is-active' : '' ?>">
                    Margem negativa<?php if ($qtdMargemNegativa > 0) : ?> <span class="rerp-pill-cnt is-neg"><?= $qtdMargemNegativa ?></span><?php endif; ?>
                </a>
            </div>
            <?php if (empty($maisLucrativos)) : ?>
                <div class="rerp-empty">
                    <?php if ($filtroMargem === 'negativa') : ?>
                        Nenhum produto com margem negativa no período selecionado.
                    <?php elseif ($filtroMargem === 'baixa') : ?>
                        Nenhum produto com margem abaixo de 15% no período selecionado.
                    <?php else : ?>
                        Nenhum produto encontrado no período selecionado.
                    <?php endif; ?>
                </div>
            <?php else : ?>
                <div class="rerp-desktop-view">
                    <div class="rerp-table-wrap">
                        <table class="rerp-table">
                            <thead>
                                <tr>
                                    <th class="tc">#</th>
                                    <th>Produto</th>
                                    <th class="tc">Qtd</th>
                                    <th class="tr">Preço Médio</th>
                                    <th class="tr">Faturamento</th>
                                    <th class="tr">Custo</th>
                                    <th class="tr">Lucro</th>
                                    <th class="tc">Margem</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($maisLucrativos as $idx => $p) :
                                    $pidLuc = (int) ($p['produtos_id'] ?? 0);
                                ?>
                                    <tr>
                                        <td class="tc"><strong><?= $idx + 1 ?></strong></td>
                                        <td>
                                            <?php if ($pidLuc > 0) : ?>
                                                <a class="rerp-prod-link" href="<?= site_url('produtos/visualizar/' . $pidLuc) ?>" title="Abrir produto"><strong><?= $esc($p['descricao']) ?></strong></a>
                                            <?php else : ?>
                                                <strong><?= $esc($p['descricao']) ?></strong>
                                            <?php endif; ?>
                                            <?php if ($p['variacao_nome'] !== '') : ?><div style="font-size:11px;color:var(--rerp-muted);"><?= $esc($p['variacao_nome']) ?></div><?php endif; ?>
                                        </td>
                                        <td class="tc"><?= $fmtQtd($p['qtd_vendida']) ?></td>
                                        <td class="tr"><?= $fmtBrl($p['preco_medio']) ?></td>
                                        <td class="tr"><?= $fmtBrl($p['faturamento_liquido']) ?></td>
                                        <td class="tr"><?= $fmtBrl($p['custo_total']) ?></td>
                                        <td class="tr <?= $p['lucro'] >= 0 ? 'rerp-val-pos' : 'rerp-val-neg' ?>"><?= $fmtBrl($p['lucro']) ?></td>
                                        <td class="tc">
                                            <span class="rerp-badge <?= $p['margem_pct'] < 0 ? 'is-neg' : ($p['margem_pct'] < 15 ? 'is-warn' : 'is-a') ?>"><?= $fmtPct($p['margem_pct']) ?></span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="rerp-mobile-view">
                    <div class="rerp-mobile-grid">
                        <?php foreach ($maisLucrativos as $idx => $p) :
                            $pidLuc = (int) ($p['produtos_id'] ?? 0);
                        ?>
                            <div class="rerp-mcard">
                                <div class="rerp-mcard-title">
                                    <span>#<?= $idx + 1 ?> · <?php if ($pidLuc > 0) : ?><a class="rerp-prod-link" href="<?= site_url('produtos/visualizar/' . $pidLuc) ?>"><?= $esc($p['descricao']) ?></a><?php else : ?><?= $esc($p['descricao']) ?><?php endif; ?></span>
                                    <span class="rerp-badge <?= $p['margem_pct'] < 0 ? 'is-neg' : ($p['margem_pct'] < 15 ? 'is-warn' : 'is-a') ?>"><?= $fmtPct($p['margem_pct']) ?></span>
                                </div>
                                <?php if ($p['variacao_nome'] !== '') : ?><div class="rerp-mcard-sub"><?= $esc($p['variacao_nome']) ?></div><?php endif; ?>
                                <div class="rerp-mcard-row"><span>Lucro</span><strong class="<?= $p['lucro'] >= 0 ? 'rerp-val-pos' : 'rerp-val-neg' ?>"><?= $fmtBrl($p['lucro']) ?></strong></div>
                                <div class="rerp-mcard-row"><span>Faturamento</span><strong><?= $fmtBrl($p['faturamento_liquido']) ?></strong></div>
                                <div class="rerp-mcard-row"><span>Custo</span><strong><?= $fmtBrl($p['custo_total']) ?></strong></div>
                                <div class="rerp-mcard-row"><span>Qtd vendida</span><strong><?= $fmtQtd($p['qtd_vendida']) ?></strong></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ABA: Curva ABC -->
    <div class="rerp-pane<?= $abaAtual === 'curva_abc' ? ' is-active' : '' ?>" data-pane="curva_abc">
        <div class="rerp-kpis">
            <?php foreach (['A' => ['is-pos', 'Até 80% do faturamento'], 'B' => ['is-accent', 'De 80% a 95%'], 'C' => ['', 'Acima de 95%']] as $cl => $meta) :
                $ar = $abcResumo[$cl] ?? ['qtd' => 0, 'faturamento' => 0, 'pct' => 0];
            ?>
                <div class="rerp-kpi">
                    <span class="rerp-kpi-lbl">Classe <?= $cl ?></span>
                    <span class="rerp-kpi-val <?= $meta[0] ?>"><?= $fmtBrl($ar['faturamento']) ?></span>
                    <span class="rerp-kpi-sub"><?= (int) $ar['qtd'] ?> itens · <?= $fmtPct($ar['pct']) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="rerp-card">
            <h6 class="rerp-card-title" style="margin-bottom:10px;"><i class="bx bx-layer"></i> Distribuição Curva ABC</h6>
            <?php if (empty($curvaAbc)) : ?>
                <div class="rerp-empty">Sem faturamento de produtos no período para classificar.</div>
            <?php else : ?>
                <div class="rerp-desktop-view">
                    <div class="rerp-table-wrap">
                        <table class="rerp-table">
                            <thead>
                                <tr>
                                    <th class="tc">Classe</th>
                                    <th>Produto</th>
                                    <th>Categoria</th>
                                    <th class="tr">Faturamento</th>
                                    <th class="tc">Part.</th>
                                    <th class="tc">Acumulado</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($curvaAbc as $p) :
                                    $bCls = $p['classe_abc'] === 'A' ? 'is-a' : ($p['classe_abc'] === 'B' ? 'is-b' : 'is-c');
                                    $pidAbc = (int) ($p['produtos_id'] ?? 0);
                                ?>
                                    <tr>
                                        <td class="tc"><span class="rerp-badge <?= $bCls ?>">Classe <?= $esc($p['classe_abc']) ?></span></td>
                                        <td>
                                            <?php if ($pidAbc > 0) : ?>
                                                <a class="rerp-prod-link" href="<?= site_url('produtos/visualizar/' . $pidAbc) ?>"><strong><?= $esc($p['descricao']) ?></strong></a>
                                            <?php else : ?>
                                                <strong><?= $esc($p['descricao']) ?></strong>
                                            <?php endif; ?>
                                            <?php if ($p['variacao_nome'] !== '') : ?><div style="font-size:11px;color:var(--rerp-muted);"><?= $esc($p['variacao_nome']) ?></div><?php endif; ?>
                                        </td>
                                        <td><?= $esc($p['categoria']) ?></td>
                                        <td class="tr"><?= $fmtBrl($p['faturamento_liquido']) ?></td>
                                        <td class="tc"><?= $fmtPct($p['participacao_pct']) ?></td>
                                        <td class="tc"><strong><?= $fmtPct($p['acumulado_pct']) ?></strong></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="rerp-mobile-view">
                    <div class="rerp-mobile-grid">
                        <?php foreach ($curvaAbc as $p) :
                            $bCls = $p['classe_abc'] === 'A' ? 'is-a' : ($p['classe_abc'] === 'B' ? 'is-b' : 'is-c');
                            $pidAbc = (int) ($p['produtos_id'] ?? 0);
                        ?>
                            <div class="rerp-mcard">
                                <div class="rerp-mcard-title">
                                    <span><?php if ($pidAbc > 0) : ?><a class="rerp-prod-link" href="<?= site_url('produtos/visualizar/' . $pidAbc) ?>"><?= $esc($p['descricao']) ?></a><?php else : ?><?= $esc($p['descricao']) ?><?php endif; ?></span>
                                    <span class="rerp-badge <?= $bCls ?>"><?= $esc($p['classe_abc']) ?></span>
                                </div>
                                <div class="rerp-mcard-row"><span>Faturamento</span><strong><?= $fmtBrl($p['faturamento_liquido']) ?></strong></div>
                                <div class="rerp-mcard-row"><span>Participação</span><strong><?= $fmtPct($p['participacao_pct']) ?></strong></div>
                                <div class="rerp-mcard-row"><span>Acumulado</span><strong><?= $fmtPct($p['acumulado_pct']) ?></strong></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ABA: Estoque Parado -->
    <div class="rerp-pane<?= $abaAtual === 'estoque_parado' ? ' is-active' : '' ?>" data-pane="estoque_parado">
        <div class="rerp-card">
            <h6 class="rerp-card-title" style="margin-bottom:10px;"><i class="bx bx-time-five"></i> Estoque Parado há <?= $diasParado ?>+ dias</h6>
            <?php if (empty($estoqueParado)) : ?>
                <div class="rerp-empty">Nenhum produto ativo com estoque parado acima de <?= $diasParado ?> dias.</div>
            <?php else : ?>
                <div class="rerp-desktop-view">
                    <div class="rerp-table-wrap">
                        <table class="rerp-table">
                            <thead>
                                <tr>
                                    <th>Produto</th>
                                    <th>Categoria</th>
                                    <th class="tc">Estoque</th>
                                    <th class="tr">Custo Unit.</th>
                                    <th class="tr">Capital Parado</th>
                                    <th class="tr">Venda Potencial</th>
                                    <th class="tc">Última Saída</th>
                                    <th class="tc">Dias</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($estoqueParado as $ep) :
                                    $pidEp = (int) ($ep['produtos_id'] ?? 0);
                                ?>
                                    <tr>
                                        <td>
                                            <?php if ($pidEp > 0) : ?>
                                                <a class="rerp-prod-link" href="<?= site_url('produtos/visualizar/' . $pidEp) ?>"><strong><?= $esc($ep['descricao']) ?></strong></a>
                                            <?php else : ?>
                                                <strong><?= $esc($ep['descricao']) ?></strong>
                                            <?php endif; ?>
                                            <?php if ($ep['variacao_nome'] !== '') : ?><div style="font-size:11px;color:var(--rerp-muted);"><?= $esc($ep['variacao_nome']) ?></div><?php endif; ?>
                                        </td>
                                        <td><?= $esc($ep['categoria']) ?></td>
                                        <td class="tc"><strong><?= (int) $ep['estoque'] ?></strong></td>
                                        <td class="tr"><?= $fmtBrl($ep['custo_unitario']) ?></td>
                                        <td class="tr rerp-val-neg"><?= $fmtBrl($ep['capital_imobilizado']) ?></td>
                                        <td class="tr"><?= $fmtBrl($ep['valor_venda_potencial']) ?></td>
                                        <td class="tc"><?= $ep['ultima_saida'] ? date('d/m/Y', strtotime($ep['ultima_saida'])) : 'Sem saída' ?></td>
                                        <td class="tc"><span class="rerp-badge is-warn"><?= $ep['dias_parado'] !== null ? ($ep['dias_parado'] . 'd') : 'Nunca' ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="rerp-mobile-view">
                    <div class="rerp-mobile-grid">
                        <?php foreach ($estoqueParado as $ep) :
                            $pidEp = (int) ($ep['produtos_id'] ?? 0);
                        ?>
                            <div class="rerp-mcard">
                                <div class="rerp-mcard-title">
                                    <span><?php if ($pidEp > 0) : ?><a class="rerp-prod-link" href="<?= site_url('produtos/visualizar/' . $pidEp) ?>"><?= $esc($ep['descricao']) ?></a><?php else : ?><?= $esc($ep['descricao']) ?><?php endif; ?></span>
                                    <span class="rerp-badge is-warn"><?= $ep['dias_parado'] !== null ? ($ep['dias_parado'] . 'd') : 'Nunca' ?></span>
                                </div>
                                <?php if ($ep['variacao_nome'] !== '') : ?><div class="rerp-mcard-sub"><?= $esc($ep['variacao_nome']) ?></div><?php endif; ?>
                                <div class="rerp-mcard-row"><span>Estoque</span><strong><?= (int) $ep['estoque'] ?> un.</strong></div>
                                <div class="rerp-mcard-row"><span>Capital parado</span><strong class="rerp-val-neg"><?= $fmtBrl($ep['capital_imobilizado']) ?></strong></div>
                                <div class="rerp-mcard-row"><span>Venda potencial</span><strong><?= $fmtBrl($ep['valor_venda_potencial']) ?></strong></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ABA: Clientes & Pagamentos -->
    <div class="rerp-pane<?= $abaAtual === 'clientes_pagamentos' ? ' is-active' : '' ?>" data-pane="clientes_pagamentos">
        <div class="rerp-card">
            <h6 class="rerp-card-title" style="margin-bottom:10px;"><i class="bx bx-group"></i> Melhores Clientes no Período</h6>
            <?php if (empty($topClientes)) : ?>
                <div class="rerp-empty">Nenhum cliente com movimentação no período.</div>
            <?php else : ?>
                <div class="rerp-desktop-view">
                    <div class="rerp-table-wrap">
                        <table class="rerp-table">
                            <thead>
                                <tr>
                                    <th class="tc">#</th>
                                    <th>Cliente</th>
                                    <th class="tc">Compras / OS</th>
                                    <th class="tr">Faturamento</th>
                                    <th class="tr">Lucro</th>
                                    <th class="tr">Ticket Médio</th>
                                    <th class="tc">Última Compra</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($topClientes as $idx => $tc) :
                                    $cidTc = (int) ($tc['clientes_id'] ?? 0);
                                ?>
                                    <tr>
                                        <td class="tc"><strong><?= $idx + 1 ?></strong></td>
                                        <td>
                                            <?php if ($cidTc > 0) : ?>
                                                <a class="rerp-entity-link" href="<?= site_url('clientes/visualizar/' . $cidTc) ?>"><?= $esc($tc['nome']) ?></a>
                                                <a class="rerp-quick-action-btn" style="margin-left:6px;" href="<?= site_url('relatorios/clientes?cliente_id=' . $cidTc) ?>">Raio-X</a>
                                            <?php else : ?>
                                                <strong><?= $esc($tc['nome']) ?></strong>
                                            <?php endif; ?>
                                        </td>
                                        <td class="tc"><?= (int) $tc['qtd_compras'] ?></td>
                                        <td class="tr"><?= $fmtBrl($tc['faturamento_liquido']) ?></td>
                                        <td class="tr <?= $tc['lucro'] >= 0 ? 'rerp-val-pos' : 'rerp-val-neg' ?>"><?= $fmtBrl($tc['lucro']) ?></td>
                                        <td class="tr"><?= $fmtBrl($tc['ticket_medio']) ?></td>
                                        <td class="tc"><?= $tc['ultima_compra'] ? date('d/m/Y', strtotime($tc['ultima_compra'])) : '—' ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="rerp-mobile-view">
                    <div class="rerp-mobile-grid">
                        <?php foreach ($topClientes as $idx => $tc) :
                            $cidTc = (int) ($tc['clientes_id'] ?? 0);
                        ?>
                            <div class="rerp-mcard">
                                <div class="rerp-mcard-title">
                                    <span>#<?= $idx + 1 ?> · <?php if ($cidTc > 0) : ?><a class="rerp-entity-link" href="<?= site_url('clientes/visualizar/' . $cidTc) ?>"><?= $esc($tc['nome']) ?></a><?php else : ?><?= $esc($tc['nome']) ?><?php endif; ?></span>
                                    <span class="rerp-badge is-b"><?= (int) $tc['qtd_compras'] ?>x</span>
                                </div>
                                <div class="rerp-mcard-row"><span>Faturamento</span><strong><?= $fmtBrl($tc['faturamento_liquido']) ?></strong></div>
                                <div class="rerp-mcard-row"><span>Lucro</span><strong class="<?= $tc['lucro'] >= 0 ? 'rerp-val-pos' : 'rerp-val-neg' ?>"><?= $fmtBrl($tc['lucro']) ?></strong></div>
                                <div class="rerp-mcard-row"><span>Ticket médio</span><strong><?= $fmtBrl($tc['ticket_medio']) ?></strong></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div class="rerp-card">
            <h6 class="rerp-card-title" style="margin-bottom:10px;"><i class="bx bx-credit-card"></i> Recebimentos por Forma de Pagamento</h6>
            <?php if (empty($formasPgto)) : ?>
                <div class="rerp-empty">Nenhum recebimento baixado no período.</div>
            <?php else : ?>
                <div class="rerp-table-wrap">
                    <table class="rerp-table">
                        <thead>
                            <tr>
                                <th>Forma de Pagamento</th>
                                <th class="tc">Recebimentos</th>
                                <th class="tr">Total Recebido</th>
                                <th class="tc">Participação</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($formasPgto as $fp) : ?>
                                <tr>
                                    <td><strong><?= $esc($fp['forma']) ?></strong></td>
                                    <td class="tc"><?= (int) $fp['qtd'] ?></td>
                                    <td class="tr rerp-val-pos"><?= $fmtBrl($fp['valor_total']) ?></td>
                                    <td class="tc"><?= $fmtPct($fp['participacao_pct']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@3.7.0/dist/chart.min.js"></script>
<script>
(function () {
    var evolucao = <?= json_encode($evolucao, JSON_UNESCAPED_UNICODE) ?>;
    var formas = <?= json_encode($formasPgto, JSON_UNESCAPED_UNICODE) ?>;
    var topMv = <?= json_encode(array_slice($maisVendidos, 0, 10), JSON_UNESCAPED_UNICODE) ?>;
    var topLuc = <?= json_encode(array_slice($maisLucrativos, 0, 10), JSON_UNESCAPED_UNICODE) ?>;
    var prodVerBase = <?= json_encode(site_url('produtos/visualizar/')) ?>;
    var isDark = document.documentElement.classList.contains('mapos-theme-dark') || <?= $isDark ? 'true' : 'false' ?>;

    function getProductIdxAtEvent(chart, evt, list) {
        if (!chart || !list || !list.length) return -1;
        var nativeEvt = (evt && evt.native) ? evt.native : evt;
        var elems = chart.getElementsAtEventForMode(nativeEvt, 'nearest', { axis: 'y', intersect: false }, true);
        if (elems && elems.length > 0 && elems[0].index >= 0 && elems[0].index < list.length) {
            return elems[0].index;
        }
        if (chart.scales && chart.scales.y && nativeEvt && typeof nativeEvt.clientY === 'number') {
            var rect = chart.canvas.getBoundingClientRect();
            var y = nativeEvt.clientY - rect.top;
            var x = nativeEvt.clientX - rect.left;
            if (x >= 0 && x <= rect.width && y >= chart.chartArea.top && y <= chart.chartArea.bottom) {
                var idx = Math.round(chart.scales.y.getValueForPixel(y));
                if (idx >= 0 && idx < list.length) return idx;
            }
        }
        return -1;
    }

    function bindProductBarClick(chart, list) {
        if (!chart || !chart.canvas || !list || !list.length) return;
        chart.canvas.addEventListener('mousemove', function (e) {
            var idx = getProductIdxAtEvent(chart, e, list);
            var pid = idx >= 0 ? parseInt(list[idx].produtos_id || list[idx].idProdutos || 0, 10) : 0;
            chart.canvas.style.cursor = pid > 0 ? 'pointer' : 'default';
        });
        chart.canvas.addEventListener('click', function (e) {
            var idx = getProductIdxAtEvent(chart, e, list);
            if (idx < 0) return;
            var pid = parseInt(list[idx].produtos_id || list[idx].idProdutos || 0, 10);
            if (pid > 0) {
                window.location.href = prodVerBase + pid;
            }
        });
    }

    // Pílulas arrastáveis
    document.querySelectorAll('.js-rerp-scroll').forEach(function (track) {
        var down = false, startX = 0, scrollLeft = 0;
        track.addEventListener('mousedown', function (e) { down = true; startX = e.pageX - track.offsetLeft; scrollLeft = track.scrollLeft; });
        window.addEventListener('mouseup', function () { down = false; });
        track.addEventListener('mousemove', function (e) {
            if (!down) return;
            e.preventDefault();
            track.scrollLeft = scrollLeft - ((e.pageX - track.offsetLeft) - startX);
        });
        var act = track.querySelector('.is-active');
        if (act && act.scrollIntoView) act.scrollIntoView({ inline: 'nearest', block: 'nearest' });
    });

    // Troca de aba instantânea
    document.querySelectorAll('.js-rerp-tab').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var aba = this.getAttribute('data-aba');
            document.querySelectorAll('.js-rerp-tab').forEach(function (b) { b.classList.toggle('is-active', b === btn); });
            document.querySelectorAll('.rerp-pane').forEach(function (p) { p.classList.toggle('is-active', p.getAttribute('data-pane') === aba); });
            var inp = document.getElementById('rerpAbaInput');
            if (inp) inp.value = aba;
            if (history && history.replaceState) {
                var u = new URL(window.location.href);
                u.searchParams.set('aba', aba);
                history.replaceState({}, '', u.toString());
            }
        });
    });

    // Atalhos de período
    document.querySelectorAll('.js-rerp-periodo').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var p = this.getAttribute('data-periodo');
            document.getElementById('rerpPeriodoInput').value = p;
            if (p !== 'personalizado') {
                document.getElementById('rerpFilterForm').submit();
            } else {
                document.querySelectorAll('.js-rerp-periodo').forEach(function (b) { b.classList.toggle('is-active', b === btn); });
                document.getElementById('rerpDataIni').focus();
            }
        });
    });

    if (typeof window.Chart === 'undefined') return;
    var textColor = isDark ? '#cbd5e1' : '#334155';
    var gridColor = isDark ? 'rgba(148,163,184,0.14)' : 'rgba(15,23,42,0.08)';
    var shortLabel = function (s) {
        s = String(s || '');
        return s.length > 22 ? s.slice(0, 21) + '…' : s;
    };

    var elEv = document.getElementById('chartEvolucao');
    if (elEv) {
        var chEv = new Chart(elEv, {
            type: 'line',
            data: {
                labels: evolucao.map(function (x) { var p = x.data.split('-'); return p[2] + '/' + p[1]; }),
                datasets: [
                    { label: 'Faturamento', data: evolucao.map(function (x) { return x.faturamento; }), borderColor: '#0284c7', backgroundColor: 'rgba(2,132,199,0.12)', tension: 0.3, fill: true },
                    { label: 'Lucro Bruto', data: evolucao.map(function (x) { return x.lucro; }), borderColor: '#16a34a', backgroundColor: 'rgba(22,163,74,0.10)', tension: 0.3, fill: true }
                ]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { labels: { color: textColor } } },
                scales: {
                    x: { ticks: { color: textColor }, grid: { color: gridColor } },
                    y: { ticks: { color: textColor }, grid: { color: gridColor } }
                }
            }
        });
        if (window.MaposCharts) window.MaposCharts.register(chEv);
    }

    var elFp = document.getElementById('chartFormasPgto');
    if (elFp && formas.length) {
        var chFp = new Chart(elFp, {
            type: 'doughnut',
            data: {
                labels: formas.map(function (x) { return x.forma; }),
                datasets: [{
                    data: formas.map(function (x) { return x.valor_total; }),
                    backgroundColor: ['#0284c7', '#16a34a', '#d97706', '#7c3aed', '#0d9488', '#e11d48', '#64748b']
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom', labels: { color: textColor, boxWidth: 12 } } }
            }
        });
        if (window.MaposCharts) window.MaposCharts.register(chFp);
    }

    var elMv = document.getElementById('chartMaisVendidos');
    if (elMv && topMv.length) {
        var chMv = new Chart(elMv, {
            type: 'bar',
            data: {
                labels: topMv.map(function (x) { return shortLabel(x.descricao + (x.variacao_nome ? ' - ' + x.variacao_nome : '')); }),
                datasets: [{ label: 'Qtd', data: topMv.map(function (x) { return x.qtd_vendida; }), backgroundColor: '#0284c7', borderRadius: 6 }]
            },
            options: {
                indexAxis: 'y', responsive: true, maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { ticks: { color: textColor }, grid: { color: gridColor } },
                    y: { ticks: { color: textColor, font: { size: 11 } }, grid: { display: false } }
                }
            }
        });
        if (window.MaposCharts) window.MaposCharts.register(chMv);
        bindProductBarClick(chMv, topMv);
    }

    var elLuc = document.getElementById('chartMaisLucrativos');
    if (elLuc && topLuc.length) {
        var chLuc = new Chart(elLuc, {
            type: 'bar',
            data: {
                labels: topLuc.map(function (x) { return shortLabel(x.descricao + (x.variacao_nome ? ' - ' + x.variacao_nome : '')); }),
                datasets: [{ label: 'Lucro (R$)', data: topLuc.map(function (x) { return x.lucro; }), backgroundColor: topLuc.map(function (x) { return x.lucro >= 0 ? '#16a34a' : '#dc2626'; }), borderRadius: 6 }]
            },
            options: {
                indexAxis: 'y', responsive: true, maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { ticks: { color: textColor }, grid: { color: gridColor } },
                    y: { ticks: { color: textColor, font: { size: 11 } }, grid: { display: false } }
                }
            }
        });
        if (window.MaposCharts) window.MaposCharts.register(chLuc);
        bindProductBarClick(chLuc, topLuc);
    }
})();
</script>
