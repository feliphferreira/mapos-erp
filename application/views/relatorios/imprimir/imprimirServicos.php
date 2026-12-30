<!DOCTYPE html>
<html lang="pt-br">
<head>
    <title><?= htmlspecialchars((string) ($title ?? 'Relatório de Serviços'), ENT_QUOTES, 'UTF-8') ?></title>
    <meta charset="UTF-8" />
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <style>
        body { font-family: Arial, Helvetica, sans-serif; font-size: 11px; color: #1e293b; margin: 0; padding: 0; }
        h4.rel-pdf-title { text-align: center; font-size: 14px; margin: 8px 0 10px; color: #0f172a; }
        table.rel-pdf-tbl { width: 100%; border-collapse: collapse; margin-top: 4px; }
        table.rel-pdf-tbl th, table.rel-pdf-tbl td { border: 1px solid #cbd5e1; padding: 5px 6px; font-size: 10.5px; }
        table.rel-pdf-tbl th { background: #f1f5f9; color: #0f172a; font-weight: bold; }
        table.rel-pdf-tbl tr:nth-child(even) td { background: #f8fafc; }
        .tr { text-align: right; }
        .rel-pdf-foot { text-align: right; font-size: 10px; color: #64748b; margin-top: 10px; }
    </style>
</head>
<body>
    <?= $topo ?? '' ?>
    <h4 class="rel-pdf-title"><?= htmlspecialchars(ucfirst((string) ($title ?? 'Relatório de Serviços')), ENT_QUOTES, 'UTF-8') ?></h4>
    <div class="widget-content">
        <table class="rel-pdf-tbl">
            <thead>
                <tr>
                    <th style="width:30%;text-align:left;">Nome</th>
                    <th style="width:55%;text-align:left;">Descrição</th>
                    <th class="tr" style="width:15%;">Preço</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($servicos as $s) : ?>
                    <tr>
                        <td><?= htmlspecialchars((string) ($s->nome ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) ($s->descricao ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="tr">R$ <?= number_format((float) ($s->preco ?? 0), 2, ',', '.') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <h5 class="rel-pdf-foot">Data do Relatório: <?= date('d/m/Y') ?></h5>
</body>
</html>
