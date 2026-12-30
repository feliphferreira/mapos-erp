<!DOCTYPE html>
<html lang="pt-br">
<head>
    <title><?= htmlspecialchars((string) ($title ?? 'Relatório de Clientes'), ENT_QUOTES, 'UTF-8') ?></title>
    <meta charset="UTF-8" />
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <style>
        body { font-family: Arial, Helvetica, sans-serif; font-size: 11px; color: #1e293b; margin: 0; padding: 0; }
        h4.rel-pdf-title { text-align: center; font-size: 14px; margin: 8px 0 10px; color: #0f172a; }
        table.rel-pdf-tbl { width: 100%; border-collapse: collapse; margin-top: 4px; }
        table.rel-pdf-tbl th, table.rel-pdf-tbl td { border: 1px solid #cbd5e1; padding: 5px 6px; font-size: 10.5px; }
        table.rel-pdf-tbl th { background: #f1f5f9; color: #0f172a; font-weight: bold; text-align: left; }
        table.rel-pdf-tbl tr:nth-child(even) td { background: #f8fafc; }
        .tc { text-align: center; }
        .rel-pdf-foot { text-align: right; font-size: 10px; color: #64748b; margin-top: 10px; }
    </style>
</head>
<body>
    <?= $topo ?? '' ?>
    <h4 class="rel-pdf-title"><?= htmlspecialchars(ucfirst((string) ($title ?? 'Relatório de Clientes')), ENT_QUOTES, 'UTF-8') ?></h4>
    <table class="rel-pdf-tbl">
        <thead>
            <tr>
                <th style="width:32%;">Nome</th>
                <th class="tc" style="width:17%;">Documento</th>
                <th class="tc" style="width:15%;">Telefone</th>
                <th class="tc" style="width:23%;">Email</th>
                <th class="tc" style="width:13%;">Cadastro</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($clientes as $c) :
                $dataCad = ! empty($c->dataCadastro) && $c->dataCadastro !== '0000-00-00'
                    ? date('d/m/Y', strtotime((string) $c->dataCadastro))
                    : '—';
            ?>
                <tr>
                    <td><?= htmlspecialchars((string) ($c->nomeCliente ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="tc"><?= htmlspecialchars((string) ($c->documento ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="tc"><?= htmlspecialchars((string) ($c->telefone ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="tc"><?= htmlspecialchars((string) ($c->email ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="tc"><?= $dataCad ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <h5 class="rel-pdf-foot">Data do Relatório: <?= date('d/m/Y') ?></h5>
</body>
</html>
