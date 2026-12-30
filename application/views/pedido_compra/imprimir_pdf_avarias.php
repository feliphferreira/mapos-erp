<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Relatório de Peças Avariadas</title>
    <style>
        body {
            font-family: DejaVu Sans, Arial, Helvetica, sans-serif;
            font-size: 10.5px;
            color: #1e293b;
            margin: 0;
            padding: 0;
        }
        .header-box {
            width: 100%;
            border-bottom: 2px solid #2D335B;
            padding-bottom: 8px;
            margin-bottom: 10px;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
        }
        .header-table td {
            vertical-align: middle;
            padding: 0;
        }
        .logo-img {
            max-width: 120px;
            max-height: 55px;
        }
        .empresa-nome {
            font-size: 13px;
            font-weight: bold;
            color: #0f172a;
        }
        .empresa-sub {
            font-size: 9.5px;
            color: #475569;
            margin-top: 2px;
        }
        .doc-title {
            text-align: right;
        }
        .doc-title h1 {
            margin: 0;
            font-size: 14px;
            color: #2D335B;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        .doc-date {
            font-size: 9px;
            color: #475569;
            margin-top: 3px;
        }
        .filtros-bar {
            background: #f1f5f9;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 6px 8px;
            margin-bottom: 10px;
            font-size: 9.5px;
            color: #334155;
        }
        .filtros-bar strong {
            color: #0f172a;
        }
        table.pdf-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        table.pdf-table th {
            background-color: #2D335B;
            color: #ffffff;
            font-weight: bold;
            font-size: 9.5px;
            text-transform: uppercase;
            padding: 6px 7px;
            border: 1px solid #1e293b;
            text-align: center;
        }
        table.pdf-table th.left,
        table.pdf-table td.left {
            text-align: left;
        }
        table.pdf-table th.right,
        table.pdf-table td.right {
            text-align: right;
        }
        table.pdf-table td {
            padding: 6px 7px;
            border: 1px solid #cbd5e1;
            font-size: 10px;
            text-align: center;
            vertical-align: middle;
        }
        table.pdf-table tbody tr:nth-child(even) {
            background: #f8fafc;
        }
        .resumo-footer {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
        }
        .resumo-footer td {
            background: #f1f5f9;
            border: 1px solid #cbd5e1;
            padding: 6px 8px;
            font-size: 10px;
            font-weight: bold;
            color: #0f172a;
        }
        .lote-card {
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 8px;
            margin-bottom: 10px;
        }
        .lote-head {
            background: #f1f5f9;
            padding: 5px 8px;
            margin-bottom: 6px;
            font-size: 10px;
            font-weight: bold;
        }
        .empty-msg {
            padding: 20px;
            text-align: center;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            color: #475569;
            font-size: 11px;
        }
    </style>
</head>
<body>
<?php
$fmtQtd = static function ($q) {
    $q = (float) $q;
    return floor($q) == $q ? (string) (int) $q : rtrim(rtrim(number_format($q, 2, ',', ''), '0'), ',');
};
$fmtBrl = static function ($v) {
    return 'R$ ' . number_format((float) $v, 2, ',', '.');
};
$tipoLabels = [
    '' => 'Todos',
    'avaria' => 'Avaria',
    'troca' => 'Troca',
    'devolucao' => 'Devolução',
];
$f = $filtros ?? [];
$visaoAtual = ($visao ?? 'pendentes') === 'historico' ? 'historico' : 'pendentes';
$fornFiltro = trim((string) ($f['fornecedor'] ?? ''));
$fornLabel = $fornFiltro === '' ? 'Todos' : ($fornFiltro === '__sem_fornecedor__' ? 'Sem fornecedor' : $fornFiltro);
$tipoLabel = $tipoLabels[(string) ($f['tipo'] ?? '')] ?? 'Todos';
$pesqLabel = trim((string) ($f['pesquisa'] ?? ''));
?>

<div class="header-box">
    <table class="header-table">
        <tr>
            <td style="width: 58%;">
                <table style="border-collapse:collapse;">
                    <tr>
                        <?php if (! empty($emitente) && ! empty($emitente->url_logo) && function_exists('convertUrlToUploadsPath') && file_exists(convertUrlToUploadsPath($emitente->url_logo))) : ?>
                            <td style="padding-right: 10px;">
                                <img class="logo-img" src="<?= htmlspecialchars(convertUrlToUploadsPath($emitente->url_logo), ENT_QUOTES, 'UTF-8') ?>" alt="Logo">
                            </td>
                        <?php endif; ?>
                        <td>
                            <div class="empresa-nome">
                                <?= ! empty($emitente->nome) ? htmlspecialchars((string) $emitente->nome, ENT_QUOTES, 'UTF-8') : htmlspecialchars((string) ($app_name ?? 'Map-OS'), ENT_QUOTES, 'UTF-8') ?>
                            </div>
                            <?php if (! empty($emitente)) : ?>
                                <div class="empresa-sub">
                                    <?php if (! empty($emitente->cnpj)) : ?>CNPJ: <?= htmlspecialchars((string) $emitente->cnpj, ENT_QUOTES, 'UTF-8') ?> <?php endif; ?>
                                    <?php if (! empty($emitente->telefone)) : ?> • Tel: <?= htmlspecialchars((string) $emitente->telefone, ENT_QUOTES, 'UTF-8') ?><?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </td>
                    </tr>
                </table>
            </td>
            <td class="doc-title" style="width: 42%;">
                <h1><?= $visaoAtual === 'historico' ? 'Histórico de Devoluções' : 'Peças Avariadas Pendentes' ?></h1>
                <div class="doc-date">Emitido em <?= date('d/m/Y H:i') ?></div>
            </td>
        </tr>
    </table>
</div>

<div class="filtros-bar">
    <strong>Visão:</strong> <?= $visaoAtual === 'historico' ? 'Histórico' : 'Pendentes' ?>
    &nbsp;&nbsp;|&nbsp;&nbsp;<strong>Fornecedor:</strong> <?= htmlspecialchars($fornLabel, ENT_QUOTES, 'UTF-8') ?>
    &nbsp;&nbsp;|&nbsp;&nbsp;<strong>Tipo:</strong> <?= htmlspecialchars($tipoLabel, ENT_QUOTES, 'UTF-8') ?>
    <?php if ($pesqLabel !== '') : ?>
        &nbsp;&nbsp;|&nbsp;&nbsp;<strong>Busca:</strong> "<?= htmlspecialchars($pesqLabel, ENT_QUOTES, 'UTF-8') ?>"
    <?php endif; ?>
    <?php if (! empty($ids_selecionados)) : ?>
        &nbsp;&nbsp;|&nbsp;&nbsp;<strong>Seleção:</strong> <?= count($ids_selecionados) === 1 ? '1 item' : count($ids_selecionados) . ' itens' ?>
    <?php endif; ?>
</div>

<?php if ($visaoAtual === 'pendentes') : ?>
    <?php if (empty($pendentes)) : ?>
        <div class="empty-msg">Nenhuma peça avariada pendente encontrada para os filtros selecionados.</div>
    <?php else : ?>
        <?php
        $totalUn = 0.0;
        $totalCusto = 0.0;
        ?>
        <table class="pdf-table">
            <thead>
                <tr>
                    <th class="left" width="34%">Peça / Produto</th>
                    <th width="14%">Origem</th>
                    <th width="16%">Fornecedor</th>
                    <th width="8%">Qtd.</th>
                    <th class="right" width="13%">Custo Un.</th>
                    <th class="right" width="15%">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($pendentes as $it) :
                    $q = (float) ($it['quantidade_pendente'] ?? 0);
                    $cUn = (float) ($it['custo_unitario'] ?? 0);
                    $sub = (float) ($it['custo_pendente'] ?? ($q * $cUn));
                    $totalUn += $q;
                    $totalCusto += $sub;
                    $nome = trim((string) ($it['produto_descricao'] ?? '') . (! empty($it['variacao_nome']) ? ' - ' . $it['variacao_nome'] : ''));
                    $origTipo = (string) ($it['origem_tipo'] ?? 'avulsa');
                    $origTxt = $origTipo === 'venda' && ! empty($it['origem_id'])
                        ? 'Venda #' . (int) $it['origem_id']
                        : ($origTipo === 'os' && ! empty($it['origem_id']) ? 'OS #' . (int) $it['origem_id'] : 'Avulsa');
                    $tipoTxt = $tipoLabels[(string) ($it['tipo_ocorrencia'] ?? 'avaria')] ?? 'Avaria';
                    $obs = trim((string) ($it['observacao_exibicao'] ?? ''));
                    ?>
                    <tr>
                        <td class="left">
                            <strong><?= htmlspecialchars($nome, ENT_QUOTES, 'UTF-8') ?></strong>
                            <?php if ($obs !== '') : ?>
                                <br><span style="font-size:8.5px; color:#475569;"><?= htmlspecialchars($obs, ENT_QUOTES, 'UTF-8') ?></span>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($origTxt . ' • ' . $tipoTxt, ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= ! empty($it['fornecedor']) ? htmlspecialchars((string) $it['fornecedor'], ENT_QUOTES, 'UTF-8') : 'Sem fornecedor' ?></td>
                        <td><strong><?= $fmtQtd($q) ?></strong></td>
                        <td class="right"><?= $fmtBrl($cUn) ?></td>
                        <td class="right"><strong><?= $fmtBrl($sub) ?></strong></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <table class="resumo-footer">
            <tr>
                <td style="width: 34%;">Itens: <?= count($pendentes) ?></td>
                <td style="width: 33%; text-align: center;">Total de Peças: <?= $fmtQtd($totalUn) ?></td>
                <td style="width: 33%; text-align: right;">Custo Total: <?= $fmtBrl($totalCusto) ?></td>
            </tr>
        </table>
    <?php endif; ?>
<?php else : ?>
    <?php if (empty($historico)) : ?>
        <div class="empty-msg">Nenhum lote de devolução encontrado para os filtros selecionados.</div>
    <?php else : ?>
        <?php
        $totalLotesQtd = 0.0;
        $totalLotesCusto = 0.0;
        foreach ($historico as $lote) :
            $itensLote = $lote['itens'] ?? [];
            $qtdLote = 0.0;
            $custoLote = 0.0;
            foreach ($itensLote as $itCalc) {
                $qtdLote += (float) ($itCalc['quantidade'] ?? 0);
                $custoLote += (float) ($itCalc['custo_total'] ?? 0);
            }
            $totalLotesQtd += $qtdLote;
            $totalLotesCusto += $custoLote;
            ?>
            <div class="lote-card">
                <div class="lote-head">
                    Lote #<?= (int) $lote['id'] ?> — <?= htmlspecialchars((string) $lote['fornecedor'], ENT_QUOTES, 'UTF-8') ?>
                    • <?= htmlspecialchars((string) ($lote['data_devolucao_br'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                    • <?= $fmtQtd($qtdLote) ?> peça(s) • <?= $fmtBrl($custoLote) ?>
                </div>
                <table class="pdf-table" style="margin-bottom:0;">
                    <thead>
                        <tr>
                            <th class="left" width="48%">Peça / Produto</th>
                            <th width="22%">Origem</th>
                            <th width="12%">Qtd.</th>
                            <th class="right" width="18%">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($itensLote as $it) :
                            $nome = trim((string) ($it['produto_descricao'] ?? '') . (! empty($it['variacao_nome']) ? ' - ' . $it['variacao_nome'] : ''));
                            $origTipo = (string) ($it['origem_tipo'] ?? 'avulsa');
                            $origTxt = $origTipo === 'venda' && ! empty($it['origem_id'])
                                ? 'Venda #' . (int) $it['origem_id']
                                : ($origTipo === 'os' && ! empty($it['origem_id']) ? 'OS #' . (int) $it['origem_id'] : 'Avulsa');
                            $tipoTxt = $tipoLabels[(string) ($it['tipo_ocorrencia'] ?? 'avaria')] ?? 'Avaria';
                            ?>
                            <tr>
                                <td class="left"><?= htmlspecialchars($nome, ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($origTxt . ' • ' . $tipoTxt, ENT_QUOTES, 'UTF-8') ?></td>
                                <td><strong><?= $fmtQtd($it['quantidade'] ?? 0) ?></strong></td>
                                <td class="right"><?= $fmtBrl($it['custo_total'] ?? 0) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endforeach; ?>
        <table class="resumo-footer">
            <tr>
                <td style="width: 34%;">Lotes: <?= count($historico) ?></td>
                <td style="width: 33%; text-align: center;">Total de Peças: <?= $fmtQtd($totalLotesQtd) ?></td>
                <td style="width: 33%; text-align: right;">Custo Total: <?= $fmtBrl($totalLotesCusto) ?></td>
            </tr>
        </table>
    <?php endif; ?>
<?php endif; ?>
</body>
</html>
