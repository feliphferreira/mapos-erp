<!DOCTYPE html>
<html lang="pt-br">
<head>
    <title><?= htmlspecialchars((string) ($title ?? 'Relatório de OS'), ENT_QUOTES, 'UTF-8') ?></title>
    <meta charset="UTF-8" />
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <style>
        body { font-family: Arial, Helvetica, sans-serif; font-size: 10px; color: #1e293b; margin: 0; padding: 0; }
        h4.rel-pdf-title { text-align: center; font-size: 13.5px; margin: 8px 0 10px; color: #0f172a; }
        table.rel-pdf-tbl { width: 100%; border-collapse: collapse; margin-top: 4px; }
        table.rel-pdf-tbl th, table.rel-pdf-tbl td { border: 1px solid #cbd5e1; padding: 4px 5px; font-size: 9.5px; }
        table.rel-pdf-tbl th { background: #f1f5f9; color: #0f172a; font-weight: bold; }
        table.rel-pdf-tbl tr.tot-row td { background: #e2e8f0; font-weight: bold; }
        .tc { text-align: center; }
        .tr { text-align: right; }
        .rel-pdf-foot { text-align: right; font-size: 10px; color: #64748b; margin-top: 10px; }
    </style>
</head>
<body>
    <?= $topo ?? '' ?>
    <h4 class="rel-pdf-title"><?= htmlspecialchars(ucfirst((string) ($title ?? 'Relatório de OS')), ENT_QUOTES, 'UTF-8') ?></h4>
    <table class="rel-pdf-tbl">
        <thead>
            <tr>
                <th class="tc" style="width:5%;">OS</th>
                <th style="width:16%;text-align:left;">Cliente</th>
                <th class="tc" style="width:10%;">Status</th>
                <th class="tc" style="width:8%;">Data</th>
                <th style="width:21%;text-align:left;">Descrição</th>
                <th class="tr" style="width:8%;">Produtos</th>
                <th class="tr" style="width:8%;">Serviços</th>
                <th class="tr" style="width:8%;">Total</th>
                <th class="tc" style="width:8%;">Desconto</th>
                <th class="tr" style="width:8%;">Líquido</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($os as $c) :
                $tp = (float) ($c->total_produto ?? 0);
                $ts = (float) ($c->total_servico ?? 0);
                $br = $tp + $ts;
                $vd = (float) ($c->valor_desconto ?? 0);
                $liq = $vd > 0 ? $vd : $br;
                $dc = (float) ($c->desconto ?? 0);
                $dt = ! empty($c->dataInicial) && $c->dataInicial !== '0000-00-00' ? date('d/m/Y', strtotime((string) $c->dataInicial)) : '—';
                $descTxt = ($c->tipo_desconto ?? '') === 'porcento'
                    ? (number_format($dc, 2, ',', '.') . '%')
                    : ('R$ ' . number_format($dc, 2, ',', '.'));
            ?>
                <tr>
                    <td class="tc"><?= (int) ($c->idOs ?? 0) ?></td>
                    <td><?= htmlspecialchars((string) ($c->nomeCliente ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="tc"><?= htmlspecialchars((string) ($c->status ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="tc"><?= $dt ?></td>
                    <td><?= htmlspecialchars(strip_tags((string) ($c->descricaoProduto ?? '')), ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="tr">R$ <?= number_format($tp, 2, ',', '.') ?></td>
                    <td class="tr">R$ <?= number_format($ts, 2, ',', '.') ?></td>
                    <td class="tr">R$ <?= number_format($br, 2, ',', '.') ?></td>
                    <td class="tc"><?= $descTxt ?></td>
                    <td class="tr">R$ <?= number_format($liq, 2, ',', '.') ?></td>
                </tr>
            <?php endforeach; ?>
            <tr class="tot-row">
                <td colspan="5" class="tr">TOTAIS:</td>
                <td class="tr">R$ <?= number_format((float) ($total_produtos ?? 0), 2, ',', '.') ?></td>
                <td class="tr">R$ <?= number_format((float) ($total_servicos ?? 0), 2, ',', '.') ?></td>
                <td class="tr">R$ <?= number_format((float) ($total_produtos ?? 0) + (float) ($total_servicos ?? 0), 2, ',', '.') ?></td>
                <td class="tc">R$ <?= number_format((float) ($total_geral_desconto ?? 0), 2, ',', '.') ?></td>
                <td class="tr">R$ <?= number_format((float) ($total_geral ?? 0), 2, ',', '.') ?></td>
            </tr>
        </tbody>
    </table>
    <h5 class="rel-pdf-foot">Data do Relatório: <?= date('d/m/Y') ?></h5>
</body>
</html>
