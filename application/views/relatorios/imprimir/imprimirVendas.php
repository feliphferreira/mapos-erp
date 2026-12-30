<!DOCTYPE html>
<html lang="pt-br">
<head>
    <title><?= htmlspecialchars((string) ($title ?? 'Relatório de Vendas'), ENT_QUOTES, 'UTF-8') ?></title>
    <meta charset="UTF-8" />
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <style>
        body { font-family: Arial, Helvetica, sans-serif; font-size: 11px; color: #1e293b; margin: 0; padding: 0; }
        h4.rel-pdf-title { text-align: center; font-size: 14px; margin: 8px 0 10px; color: #0f172a; }
        table.rel-pdf-tbl { width: 100%; border-collapse: collapse; margin-top: 4px; }
        table.rel-pdf-tbl th, table.rel-pdf-tbl td { border: 1px solid #cbd5e1; padding: 5px 6px; font-size: 10.5px; }
        table.rel-pdf-tbl th { background: #f1f5f9; color: #0f172a; font-weight: bold; }
        table.rel-pdf-tbl tr.tot-row td { background: #e2e8f0; font-weight: bold; }
        .tc { text-align: center; }
        .tr { text-align: right; }
        .rel-pdf-foot { text-align: right; font-size: 10px; color: #64748b; margin-top: 10px; }
    </style>
</head>
<body>
    <?= $topo ?? '' ?>
    <h4 class="rel-pdf-title"><?= htmlspecialchars(ucfirst((string) ($title ?? 'Relatório de Vendas')), ENT_QUOTES, 'UTF-8') ?></h4>
    <div class="widget-content">
        <table class="rel-pdf-tbl">
            <thead>
                <tr>
                    <th class="tc" style="width:7%;">#</th>
                    <th style="width:31%;text-align:left;">Cliente</th>
                    <th style="width:18%;text-align:left;">Vendedor</th>
                    <th class="tc" style="width:11%;">Data</th>
                    <th class="tr" style="width:11%;">Total</th>
                    <th class="tc" style="width:10%;">Desconto</th>
                    <th class="tr" style="width:12%;">Líquido</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $sumBruto = 0.0;
                $sumLiq = 0.0;
                foreach ($vendas as $v) :
                    $br = (float) ($v->valorTotal ?? 0);
                    $vd = (float) ($v->valor_desconto ?? 0);
                    $liq = $vd > 0 ? $vd : $br;
                    $dc = (float) ($v->desconto ?? 0);
                    $sumBruto += $br;
                    $sumLiq += $liq;
                    $dt = ! empty($v->dataVenda) && $v->dataVenda !== '0000-00-00' ? date('d/m/Y', strtotime((string) $v->dataVenda)) : '—';
                    $descTxt = ($v->tipo_desconto ?? '') === 'porcento'
                        ? (number_format($dc, 2, ',', '.') . '%')
                        : ('R$ ' . number_format($dc, 2, ',', '.'));
                ?>
                    <tr>
                        <td class="tc"><?= (int) ($v->idVendas ?? 0) ?></td>
                        <td><?= htmlspecialchars((string) ($v->nomeCliente ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) ($v->nome ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="tc"><?= $dt ?></td>
                        <td class="tr">R$ <?= number_format($br, 2, ',', '.') ?></td>
                        <td class="tc"><?= $descTxt ?></td>
                        <td class="tr">R$ <?= number_format($liq, 2, ',', '.') ?></td>
                    </tr>
                <?php endforeach; ?>
                <tr class="tot-row">
                    <td colspan="4" class="tr">TOTAIS:</td>
                    <td class="tr">R$ <?= number_format($sumBruto, 2, ',', '.') ?></td>
                    <td class="tc">R$ <?= number_format(max(0.0, $sumBruto - $sumLiq), 2, ',', '.') ?></td>
                    <td class="tr">R$ <?= number_format($sumLiq, 2, ',', '.') ?></td>
                </tr>
            </tbody>
        </table>
    </div>
    <h5 class="rel-pdf-foot">Data do Relatório: <?= date('d/m/Y') ?></h5>
</body>
</html>
