<!DOCTYPE html>
<html lang="pt-br">
<head>
    <title><?= htmlspecialchars((string) ($title ?? 'Relatório SKU'), ENT_QUOTES, 'UTF-8') ?></title>
    <meta charset="UTF-8" />
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <style>
        body { font-family: Arial, Helvetica, sans-serif; font-size: 10px; color: #1e293b; margin: 0; padding: 0; }
        h4.rel-pdf-title { text-align: center; font-size: 14px; margin: 8px 0 10px; color: #0f172a; }
        table.rel-pdf-tbl { width: 100%; border-collapse: collapse; margin-top: 4px; }
        table.rel-pdf-tbl th, table.rel-pdf-tbl td { border: 1px solid #cbd5e1; padding: 4px 5px; font-size: 9.5px; }
        table.rel-pdf-tbl th { background: #f1f5f9; color: #0f172a; font-weight: bold; }
        table.rel-pdf-tbl tr:nth-child(even) td { background: #f8fafc; }
        .tc { text-align: center; }
        .tr { text-align: right; }
        .rel-pdf-foot { text-align: right; font-size: 10px; color: #64748b; margin-top: 10px; }
    </style>
</head>
<body>
    <?= $topo ?? '' ?>
    <h4 class="rel-pdf-title"><?= htmlspecialchars((string) ($title ?? 'Relatório SKU'), ENT_QUOTES, 'UTF-8') ?></h4>
    <table class="rel-pdf-tbl">
        <thead>
            <tr>
                <th class="tc" style="width:6%;">ID Cli.</th>
                <th style="width:17%;text-align:left;">Cliente</th>
                <th class="tc" style="width:6%;">ID Prod.</th>
                <th style="width:26%;text-align:left;">Descrição</th>
                <th class="tc" style="width:6%;">Qtd</th>
                <th class="tc" style="width:7%;">Doc.</th>
                <th class="tc" style="width:9%;">Data</th>
                <th class="tr" style="width:8%;">Unitário</th>
                <th class="tr" style="width:9%;">Total</th>
                <th class="tc" style="width:6%;">Origem</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($resultados as $r) :
                $dt = ! empty($r->dataOcorrencia) && $r->dataOcorrencia !== '0000-00-00' ? date('d/m/Y', strtotime((string) $r->dataOcorrencia)) : '—';
            ?>
                <tr>
                    <td class="tc"><?= (int) ($r->idClientes ?? 0) ?></td>
                    <td><?= htmlspecialchars((string) ($r->nomeCliente ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="tc"><?= (int) ($r->idProdutos ?? 0) ?></td>
                    <td><?= htmlspecialchars((string) ($r->descricao ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="tc"><?= htmlspecialchars((string) ($r->quantidade ?? 0), ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="tc"><?= (int) ($r->idRelacionado ?? 0) ?></td>
                    <td class="tc"><?= $dt ?></td>
                    <td class="tr">R$ <?= number_format((float) ($r->preco ?? 0), 2, ',', '.') ?></td>
                    <td class="tr">R$ <?= number_format((float) ($r->precoTotal ?? 0), 2, ',', '.') ?></td>
                    <td class="tc"><?= htmlspecialchars(strtoupper((string) ($r->origem ?? '')), ENT_QUOTES, 'UTF-8') ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <h5 class="rel-pdf-foot">Data do Relatório: <?= date('d/m/Y') ?></h5>
</body>
</html>
