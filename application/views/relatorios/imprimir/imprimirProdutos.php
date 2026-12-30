<!DOCTYPE html>
<html lang="pt-br">
<head>
    <title><?= htmlspecialchars((string) ($title ?? 'Relatório de Produtos'), ENT_QUOTES, 'UTF-8') ?></title>
    <meta charset="UTF-8" />
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <style>
        body { font-family: Arial, Helvetica, sans-serif; font-size: 11px; color: #1e293b; margin: 0; padding: 0; }
        h4.rel-pdf-title { text-align: center; font-size: 14px; margin: 8px 0 10px; color: #0f172a; }
        table.rel-pdf-tbl { width: 100%; border-collapse: collapse; margin-top: 4px; }
        table.rel-pdf-tbl th, table.rel-pdf-tbl td { border: 1px solid #cbd5e1; padding: 5px 6px; font-size: 10px; }
        table.rel-pdf-tbl th { background: #f1f5f9; color: #0f172a; font-weight: bold; }
        table.rel-pdf-tbl tr.tot-row td { background: #e2e8f0; font-weight: bold; }
        .tc { text-align: center; }
        .tr { text-align: right; }
        .rel-pdf-foot { text-align: right; font-size: 10px; color: #64748b; margin-top: 10px; }
    </style>
</head>
<body>
    <?= $topo ?? '' ?>
    <h4 class="rel-pdf-title"><?= htmlspecialchars(ucfirst((string) ($title ?? 'Relatório de Produtos')), ENT_QUOTES, 'UTF-8') ?></h4>
    <table class="rel-pdf-tbl">
        <thead>
            <tr>
                <th style="width:36%;text-align:left;">Nome</th>
                <th class="tc" style="width:7%;">UN</th>
                <th class="tr" style="width:11%;">Compra</th>
                <th class="tr" style="width:11%;">Venda</th>
                <th class="tc" style="width:9%;">Estoque</th>
                <th class="tr" style="width:13%;">Valor Venda</th>
                <th class="tr" style="width:13%;">Valor Compra</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $totQtd = 0;
            $totVenda = 0.0;
            $totCompra = 0.0;
            foreach ($produtos as $p) :
                $est = (float) ($p->estoque ?? 0);
                $pc = (float) ($p->precoCompra ?? 0);
                $pv = (float) ($p->precoVenda ?? 0);
                $vEstVenda = isset($p->valorEstoque) ? (float) $p->valorEstoque : ($est * $pv);
                $vEstCompra = isset($p->valorEstoqueR) ? (float) $p->valorEstoqueR : ($est * $pc);
                $totQtd += $est;
                $totVenda += $vEstVenda;
                $totCompra += $vEstCompra;
            ?>
                <tr>
                    <td><?= htmlspecialchars((string) ($p->descricao ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="tc"><?= htmlspecialchars((string) ($p->unidade ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="tr">R$ <?= number_format($pc, 2, ',', '.') ?></td>
                    <td class="tr">R$ <?= number_format($pv, 2, ',', '.') ?></td>
                    <td class="tc"><?= $est == floor($est) ? (int) $est : number_format($est, 2, ',', '.') ?></td>
                    <td class="tr">R$ <?= number_format($vEstVenda, 2, ',', '.') ?></td>
                    <td class="tr">R$ <?= number_format($vEstCompra, 2, ',', '.') ?></td>
                </tr>
            <?php endforeach; ?>
            <tr>
                <td colspan="7">&nbsp;</td>
            </tr>
            <tr class="tot-row">
                <td colspan="4" class="tr">TOTAIS EM ESTOQUE:</td>
                <td class="tc"><?= $totQtd == floor($totQtd) ? (int) $totQtd : number_format($totQtd, 2, ',', '.') ?></td>
                <td class="tr">R$ <?= number_format($totVenda, 2, ',', '.') ?></td>
                <td class="tr">R$ <?= number_format($totCompra, 2, ',', '.') ?></td>
            </tr>
        </tbody>
    </table>
    <h5 class="rel-pdf-foot">Data do Relatório: <?= date('d/m/Y') ?></h5>
</body>
</html>
