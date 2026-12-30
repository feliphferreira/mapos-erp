<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Comprovante de Devolução #<?= (int) $lote->id ?></title>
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
            margin-bottom: 12px;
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
            font-size: 13.5px;
            color: #2D335B;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        .doc-subtitle {
            font-size: 10px;
            color: #334155;
            margin-top: 3px;
            font-weight: bold;
        }
        .doc-date {
            font-size: 9px;
            color: #475569;
            margin-top: 3px;
        }
        .meta-box {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 8px 10px;
            margin-bottom: 12px;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
        }
        .meta-table td {
            padding: 3px 6px;
            font-size: 10px;
            vertical-align: top;
        }
        .meta-label {
            color: #475569;
            font-weight: bold;
        }
        table.pdf-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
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
        .totais-box {
            width: 100%;
            background: #f1f5f9;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 8px 10px;
            margin-bottom: 16px;
            font-size: 10.5px;
        }
        .totais-table {
            width: 100%;
            border-collapse: collapse;
        }
        .totais-table td {
            padding: 2px 4px;
        }
        .assinaturas-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 32px;
        }
        .assinaturas-table td {
            width: 50%;
            text-align: center;
            padding: 0 18px;
            font-size: 9.5px;
            color: #334155;
        }
        .assinatura-linha {
            border-top: 1px solid #334155;
            padding-top: 4px;
            margin-top: 26px;
        }
        .obs-box {
            border: 1px dashed #94a3b8;
            background: #ffffff;
            border-radius: 4px;
            padding: 7px 10px;
            margin-bottom: 14px;
            font-size: 9.5px;
            color: #334155;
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
$dataDevolBr = ! empty($lote->data_devolucao) ? date('d/m/Y H:i', strtotime((string) $lote->data_devolucao)) : date('d/m/Y H:i');
?>
<div class="header-box">
    <table class="header-table">
        <tr>
            <td width="58%">
                <?php if (! empty($emitente->url_logo) && function_exists('convertUrlToUploadsPath') && file_exists(convertUrlToUploadsPath($emitente->url_logo))) : ?>
                    <img src="<?= htmlspecialchars(convertUrlToUploadsPath($emitente->url_logo), ENT_QUOTES, 'UTF-8') ?>" class="logo-img" alt="Logo"><br>
                <?php endif; ?>
                <div class="empresa-nome"><?= htmlspecialchars((string) ($emitente->nome ?? $app_name ?? 'Map-OS'), ENT_QUOTES, 'UTF-8') ?></div>
                <div class="empresa-sub">
                    <?php if (! empty($emitente->cnpj)) : ?>
                        CNPJ: <?= htmlspecialchars((string) $emitente->cnpj, ENT_QUOTES, 'UTF-8') ?>
                    <?php endif; ?>
                    <?php if (! empty($emitente->telefone)) : ?>
                        • Tel: <?= htmlspecialchars((string) $emitente->telefone, ENT_QUOTES, 'UTF-8') ?>
                    <?php endif; ?>
                    <?php if (! empty($emitente->email)) : ?>
                        • <?= htmlspecialchars((string) $emitente->email, ENT_QUOTES, 'UTF-8') ?>
                    <?php endif; ?>
                </div>
            </td>
            <td width="42%" class="doc-title">
                <h1>Devolução de Peças Avariadas</h1>
                <div class="doc-subtitle">Lote Nº #<?= str_pad((string) (int) $lote->id, 4, '0', STR_PAD_LEFT) ?></div>
                <div class="doc-date">Data da Devolução: <strong><?= $dataDevolBr ?></strong></div>
            </td>
        </tr>
    </table>
</div>

<div class="meta-box">
    <table class="meta-table">
        <tr>
            <td width="55%"><span class="meta-label">Fornecedor:</span> <?= htmlspecialchars((string) $lote->fornecedor, ENT_QUOTES, 'UTF-8') ?></td>
            <td width="45%"><span class="meta-label">Responsável:</span> <?= htmlspecialchars((string) ($lote->usuario_nome ?: '—'), ENT_QUOTES, 'UTF-8') ?></td>
        </tr>
    </table>
</div>

<table class="pdf-table">
    <thead>
        <tr>
            <th width="6%">#</th>
            <th class="left" width="38%">Peça / Produto</th>
            <th width="16%">Origem</th>
            <th width="10%">Qtd.</th>
            <th class="right" width="14%">Custo Un.</th>
            <th class="right" width="16%">Subtotal</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($itens)) : ?>
            <tr>
                <td colspan="6">Nenhum item registrado neste lote.</td>
            </tr>
        <?php else : ?>
            <?php foreach ($itens as $idx => $it) :
                $nomeItem = trim((string) $it->produto_descricao . (! empty($it->variacao_nome) ? ' - ' . $it->variacao_nome : ''));
                $origTipo = (string) ($it->origem_tipo ?? 'avulsa');
                if ($origTipo === 'venda' && ! empty($it->origem_id)) {
                    $origTxt = 'Venda #' . (int) $it->origem_id;
                } elseif ($origTipo === 'os' && ! empty($it->origem_id)) {
                    $origTxt = 'OS #' . (int) $it->origem_id;
                } else {
                    $origTxt = 'Avulsa';
                }
                ?>
                <tr>
                    <td><?= $idx + 1 ?></td>
                    <td class="left">
                        <strong><?= htmlspecialchars($nomeItem, ENT_QUOTES, 'UTF-8') ?></strong>
                        <?php if (! empty($it->observacao)) : ?>
                            <br><span style="font-size: 8.5px; color: #475569;"><?= htmlspecialchars((string) $it->observacao, ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($origTxt, ENT_QUOTES, 'UTF-8') ?></td>
                    <td><strong><?= $fmtQtd($it->quantidade) ?></strong></td>
                    <td class="right"><?= $fmtBrl($it->custo_unitario) ?></td>
                    <td class="right"><strong><?= $fmtBrl($it->custo_total) ?></strong></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<?php if (! empty($lote->observacao)) : ?>
    <div class="obs-box">
        <strong>Observações do Lote:</strong> <?= htmlspecialchars((string) $lote->observacao, ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php endif; ?>

<div class="totais-box">
    <table class="totais-table">
        <tr>
            <td><strong>Itens distintos:</strong> <?= (int) $lote->total_itens ?></td>
            <td style="text-align: center;"><strong>Quantidade total de peças:</strong> <?= $fmtQtd($lote->total_quantidade) ?></td>
            <td style="text-align: right;"><strong>Valor total de custo:</strong> <?= $fmtBrl($lote->total_custo) ?></td>
        </tr>
    </table>
</div>

<table class="assinaturas-table">
    <tr>
        <td>
            <div class="assinatura-linha">
                Responsável pela Entrega<br>
                <strong><?= htmlspecialchars((string) ($emitente->nome ?? $app_name ?? ''), ENT_QUOTES, 'UTF-8') ?></strong>
            </div>
        </td>
        <td>
            <div class="assinatura-linha">
                Recebido pelo Fornecedor<br>
                <strong><?= htmlspecialchars((string) $lote->fornecedor, ENT_QUOTES, 'UTF-8') ?></strong>
            </div>
        </td>
    </tr>
</table>
</body>
</html>
