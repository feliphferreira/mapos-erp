<!DOCTYPE html>
<html lang="pt-br">
<head>
    <title><?= htmlspecialchars((string) ($title ?? 'Relatório Gerencial de Desempenho'), ENT_QUOTES, 'UTF-8') ?></title>
    <meta charset="UTF-8" />
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <style>
        body { font-family: Arial, Helvetica, sans-serif; font-size: 9.5px; color: #1e293b; margin: 0; padding: 0; }
        h4.pdf-title { text-align: center; font-size: 13.5px; margin: 6px 0 2px; color: #0f172a; }
        .pdf-sub { text-align: center; font-size: 10px; color: #64748b; margin-bottom: 10px; }
        h5.pdf-sec { font-size: 11px; color: #0f172a; margin: 12px 0 4px; padding-bottom: 2px; border-bottom: 1.5px solid #0284c7; }
        table.pdf-kpi { width: 100%; border-collapse: separate; border-spacing: 6px 0; margin: 4px 0 8px; }
        table.pdf-kpi td { border: 1px solid #cbd5e1; background: #f8fafc; padding: 6px 8px; text-align: center; width: 20%; }
        .kpi-lbl { font-size: 8px; color: #64748b; text-transform: uppercase; }
        .kpi-val { font-size: 11.5px; font-weight: bold; color: #0f172a; margin-top: 2px; }
        table.pdf-tbl { width: 100%; border-collapse: collapse; margin-top: 3px; }
        table.pdf-tbl th, table.pdf-tbl td { border: 1px solid #cbd5e1; padding: 4px 5px; font-size: 9px; }
        table.pdf-tbl th { background: #f1f5f9; color: #0f172a; font-weight: bold; text-align: left; }
        .tc { text-align: center !important; }
        .tr { text-align: right !important; }
        .pos { color: #15803d; font-weight: bold; }
        .neg { color: #b91c1c; font-weight: bold; }
        .pdf-foot { text-align: right; font-size: 9px; color: #64748b; margin-top: 10px; }
    </style>
</head>
<body>
<?php
$rel = $relatorio ?? [];
$res = $rel['resumo'] ?? [];
$f = $filtros ?? [];
$fmtBrl = static fn ($v) => 'R$ ' . number_format((float) $v, 2, ',', '.');
$fmtPct = static fn ($v) => number_format((float) $v, 1, ',', '.') . '%';
$fmtQtd = static fn ($v) => (floor((float) $v) == (float) $v) ? (string) (int) $v : rtrim(rtrim(number_format((float) $v, 2, ',', '.'), '0'), ',');
$esc = static fn ($v) => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
?>
    <?= $topo ?? '' ?>
    <h4 class="pdf-title"><?= $esc($title ?? 'Relatório Gerencial de Desempenho') ?></h4>
    <div class="pdf-sub">Período: <?= date('d/m/Y', strtotime((string) ($f['dataInicial'] ?? date('Y-m-01')))) ?> até <?= date('d/m/Y', strtotime((string) ($f['dataFinal'] ?? date('Y-m-d')))) ?></div>

    <table class="pdf-kpi">
        <tr>
            <td><div class="kpi-lbl">Faturamento Líquido</div><div class="kpi-val"><?= $fmtBrl($res['faturamento_liquido'] ?? 0) ?></div></td>
            <td><div class="kpi-lbl">Lucro Bruto</div><div class="kpi-val"><?= $fmtBrl($res['lucro_bruto'] ?? 0) ?> (<?= $fmtPct($res['margem_bruta_pct'] ?? 0) ?>)</div></td>
            <td><div class="kpi-lbl">Resultado Líquido</div><div class="kpi-val"><?= $fmtBrl($res['resultado_liquido'] ?? 0) ?></div></td>
            <td><div class="kpi-lbl">Ticket Médio</div><div class="kpi-val"><?= $fmtBrl($res['ticket_medio'] ?? 0) ?></div></td>
            <td><div class="kpi-lbl">Capital Parado</div><div class="kpi-val"><?= $fmtBrl($res['capital_parado_total'] ?? 0) ?></div></td>
        </tr>
    </table>

    <h5 class="pdf-sec">DRE Gerencial Simplificado</h5>
    <table class="pdf-tbl">
        <tbody>
            <?php foreach (($rel['dre'] ?? []) as $dr) : ?>
                <tr<?= in_array($dr['tipo'], ['subtotal', 'total'], true) ? ' style="background:#f1f5f9;font-weight:bold;"' : '' ?>>
                    <td><?= $esc($dr['label']) ?></td>
                    <td class="tr <?= ((float) $dr['valor'] < 0) ? 'neg' : 'pos' ?>" style="width:22%;"><?= $fmtBrl($dr['valor']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <h5 class="pdf-sec">Top 25 Produtos Mais Vendidos</h5>
    <table class="pdf-tbl">
        <thead>
            <tr>
                <th class="tc" style="width:5%;">#</th>
                <th style="width:36%;">Produto</th>
                <th style="width:14%;">Categoria</th>
                <th class="tc" style="width:7%;">Qtd</th>
                <th class="tr" style="width:11%;">Faturamento</th>
                <th class="tr" style="width:11%;">Lucro</th>
                <th class="tc" style="width:8%;">Margem</th>
                <th class="tc" style="width:8%;">Estoque</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach (array_slice($rel['mais_vendidos'] ?? [], 0, 25) as $i => $p) : ?>
                <tr>
                    <td class="tc"><?= $i + 1 ?></td>
                    <td><?= $esc($p['descricao'] . ($p['variacao_nome'] !== '' ? ' - ' . $p['variacao_nome'] : '')) ?></td>
                    <td><?= $esc($p['categoria']) ?></td>
                    <td class="tc"><?= $fmtQtd($p['qtd_vendida']) ?></td>
                    <td class="tr"><?= $fmtBrl($p['faturamento_liquido']) ?></td>
                    <td class="tr <?= $p['lucro'] >= 0 ? 'pos' : 'neg' ?>"><?= $fmtBrl($p['lucro']) ?></td>
                    <td class="tc"><?= $fmtPct($p['margem_pct']) ?></td>
                    <td class="tc"><?= (int) $p['estoque_atual'] ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <h5 class="pdf-sec">Top 25 Produtos Mais Lucrativos</h5>
    <table class="pdf-tbl">
        <thead>
            <tr>
                <th class="tc" style="width:5%;">#</th>
                <th style="width:39%;">Produto</th>
                <th class="tc" style="width:8%;">Qtd</th>
                <th class="tr" style="width:12%;">Faturamento</th>
                <th class="tr" style="width:12%;">Custo</th>
                <th class="tr" style="width:12%;">Lucro</th>
                <th class="tc" style="width:12%;">Margem</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach (array_slice($rel['mais_lucrativos'] ?? [], 0, 25) as $i => $p) : ?>
                <tr>
                    <td class="tc"><?= $i + 1 ?></td>
                    <td><?= $esc($p['descricao'] . ($p['variacao_nome'] !== '' ? ' - ' . $p['variacao_nome'] : '')) ?></td>
                    <td class="tc"><?= $fmtQtd($p['qtd_vendida']) ?></td>
                    <td class="tr"><?= $fmtBrl($p['faturamento_liquido']) ?></td>
                    <td class="tr"><?= $fmtBrl($p['custo_total']) ?></td>
                    <td class="tr <?= $p['lucro'] >= 0 ? 'pos' : 'neg' ?>"><?= $fmtBrl($p['lucro']) ?></td>
                    <td class="tc"><?= $fmtPct($p['margem_pct']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <?php if (! empty($rel['estoque_parado'])) : ?>
        <h5 class="pdf-sec">Estoque Parado (Top 25 por Capital Imobilizado)</h5>
        <table class="pdf-tbl">
            <thead>
                <tr>
                    <th style="width:42%;">Produto</th>
                    <th class="tc" style="width:9%;">Estoque</th>
                    <th class="tr" style="width:13%;">Custo Unit.</th>
                    <th class="tr" style="width:14%;">Capital Parado</th>
                    <th class="tc" style="width:12%;">Última Saída</th>
                    <th class="tc" style="width:10%;">Dias</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach (array_slice($rel['estoque_parado'], 0, 25) as $ep) : ?>
                    <tr>
                        <td><?= $esc($ep['descricao'] . ($ep['variacao_nome'] !== '' ? ' - ' . $ep['variacao_nome'] : '')) ?></td>
                        <td class="tc"><?= (int) $ep['estoque'] ?></td>
                        <td class="tr"><?= $fmtBrl($ep['custo_unitario']) ?></td>
                        <td class="tr neg"><?= $fmtBrl($ep['capital_imobilizado']) ?></td>
                        <td class="tc"><?= $ep['ultima_saida'] ? date('d/m/Y', strtotime($ep['ultima_saida'])) : 'Sem saída' ?></td>
                        <td class="tc"><?= $ep['dias_parado'] !== null ? ($ep['dias_parado'] . 'd') : 'Nunca' ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <div class="pdf-foot">Gerado em <?= date('d/m/Y H:i') ?></div>
</body>
</html>
