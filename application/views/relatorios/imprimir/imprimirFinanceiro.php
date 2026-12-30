<!DOCTYPE html>
<html lang="pt-br">
<head>
    <title><?= htmlspecialchars((string) ($title ?? 'Relatório Financeiro'), ENT_QUOTES, 'UTF-8') ?></title>
    <meta charset="UTF-8" />
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <style>
        body { font-family: Arial, Helvetica, sans-serif; font-size: 10px; color: #1e293b; margin: 0; padding: 0; }
        h4.rel-pdf-title { text-align: center; font-size: 14px; margin: 8px 0 10px; color: #0f172a; }
        table.rel-pdf-tbl { width: 100%; border-collapse: collapse; margin-top: 4px; }
        table.rel-pdf-tbl th, table.rel-pdf-tbl td { border: 1px solid #cbd5e1; padding: 4px 5px; font-size: 9.5px; }
        table.rel-pdf-tbl th { background: #f1f5f9; color: #0f172a; font-weight: bold; }
        table.rel-pdf-tbl tfoot td { background: #f8fafc; font-weight: bold; }
        .tc { text-align: center; }
        .tr { text-align: right; }
        .rel-pdf-foot { text-align: right; font-size: 10px; color: #64748b; margin-top: 10px; }
    </style>
</head>
<body>
    <?= $topo ?? '' ?>
    <h4 class="rel-pdf-title"><?= htmlspecialchars((string) ($title ?? 'Relatório Financeiro'), ENT_QUOTES, 'UTF-8') ?></h4>
    <table class="rel-pdf-tbl">
        <thead>
            <tr>
                <th style="width:22%;text-align:left;">Cliente/Fornecedor</th>
                <th class="tc" style="width:8%;">Tipo</th>
                <th class="tr" style="width:10%;">Valor</th>
                <th class="tc" style="width:9%;">Desconto</th>
                <th class="tr" style="width:10%;">Total</th>
                <th class="tc" style="width:10%;">Vencimento</th>
                <th class="tc" style="width:10%;">Pagamento</th>
                <th class="tc" style="width:12%;">Forma Pgto.</th>
                <th class="tc" style="width:9%;">Situação</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $totalReceita = 0.0;
            $totalDespesa = 0.0;
            $totalAvaria = 0.0;
            foreach ($lancamentos as $l) :
                $venc = ! empty($l->data_vencimento) && $l->data_vencimento !== '0000-00-00' ? date('d/m/Y', strtotime((string) $l->data_vencimento)) : '—';
                $pag = ! empty($l->data_pagamento) && $l->data_pagamento !== '0000-00-00' ? date('d/m/Y', strtotime((string) $l->data_pagamento)) : '—';
                $situacao = ((int) ($l->baixado ?? 0) === 1) ? 'Pago' : 'Pendente';
                $val = (float) ($l->valor ?? 0);
                $vDesc = (float) ($l->valor_desconto ?? 0);
                $liq = $vDesc > 0 ? $vDesc : $val;
                $dc = (float) ($l->desconto ?? 0);
                if (($l->tipo ?? '') === 'receita') {
                    $totalReceita += $liq;
                } else {
                    $totalDespesa += $liq;
                }
                $valAvaria = isset($l->valor_avaria) ? (float) $l->valor_avaria : 0.0;
                $temAvaria = (($l->tipo ?? '') === 'despesa') && ($valAvaria > 0.004 || stripos((string) ($l->observacoes ?? ''), 'avaria') !== false);
                if ($temAvaria) {
                    $totalAvaria += $valAvaria > 0.004 ? $valAvaria : $liq;
                }
                $descTxt = ($l->tipo_desconto ?? '') === 'porcento'
                    ? (number_format($dc, 2, ',', '.') . '%')
                    : ('R$ ' . number_format($dc, 2, ',', '.'));
            ?>
                <tr<?= $temAvaria ? ' style="background-color:#fffbeb;"' : '' ?>>
                    <td>
                        <?= htmlspecialchars((string) ($l->cliente_fornecedor ?? ''), ENT_QUOTES, 'UTF-8') ?>
                        <?php if ($temAvaria) : ?>
                            <br><small style="color:#b45309;font-weight:bold;">Avaria<?= $valAvaria > 0.004 ? ': R$ ' . number_format($valAvaria, 2, ',', '.') : '' ?></small>
                        <?php endif; ?>
                    </td>
                    <td class="tc"><?= htmlspecialchars(ucfirst((string) ($l->tipo ?? '')), ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="tr">R$ <?= number_format($val, 2, ',', '.') ?></td>
                    <td class="tc"><?= $descTxt ?></td>
                    <td class="tr">R$ <?= number_format($liq, 2, ',', '.') ?></td>
                    <td class="tc"><?= $venc ?></td>
                    <td class="tc"><?= $pag ?></td>
                    <td class="tc"><?= htmlspecialchars((string) ($l->forma_pgto ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="tc"><?= $situacao ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="4" class="tr" style="color:#15803d;">Total Receitas:</td>
                <td colspan="5" style="color:#15803d;">R$ <?= number_format($totalReceita, 2, ',', '.') ?></td>
            </tr>
            <tr>
                <td colspan="4" class="tr" style="color:#b91c1c;">Total Despesas:</td>
                <td colspan="5" style="color:#b91c1c;">R$ <?= number_format($totalDespesa, 2, ',', '.') ?></td>
            </tr>
            <?php if ($totalAvaria > 0.004) : ?>
                <tr>
                    <td colspan="4" class="tr" style="color:#b45309;">Total Perdas por Avaria:</td>
                    <td colspan="5" style="color:#b45309;">R$ <?= number_format($totalAvaria, 2, ',', '.') ?></td>
                </tr>
            <?php endif; ?>
            <tr>
                <td colspan="4" class="tr">Saldo:</td>
                <td colspan="5">R$ <?= number_format($totalReceita - $totalDespesa, 2, ',', '.') ?></td>
            </tr>
        </tfoot>
    </table>
    <h5 class="rel-pdf-foot">Data do Relatório: <?= date('d/m/Y') ?></h5>
</body>
</html>
