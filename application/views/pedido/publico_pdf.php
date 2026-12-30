<?php
$emitente = $emitente ?? null;
$resumo = $resumo ?? [];
$tipoDoc = $tipoDocumento ?? ($resumo['tipo_documento'] ?? 'venda');
$isOs = ($tipoDoc === 'os');
$docTitulo = $isOs ? 'ORDEM DE SERVIÇO' : 'PEDIDO DE VENDA';
$docNumero = (int) ($resumo['numero_documento'] ?? ($isOs ? ($resumo['os_id'] ?? 0) : ($resumo['venda_id'] ?? 0)));
$appName = isset($appName) && trim((string) $appName) !== '' ? (string) $appName : $docTitulo;
$lojaNome = ($emitente && ! empty($emitente->nome))
    ? trim(html_entity_decode(strip_tags((string) $emitente->nome), ENT_QUOTES, 'UTF-8'))
    : $appName;

$fmtBrl = function ($v) {
    return 'R$ ' . number_format((float) $v, 2, ',', '.');
};
$fmtQtd = function ($q) {
    $q = (float) $q;

    return floor($q) == $q ? (string) (int) $q : rtrim(rtrim(number_format($q, 2, ',', ''), '0'), ',');
};

$logoLocalPath = '';
if ($emitente && ! empty($emitente->url_logo)) {
    $logoUrl = trim((string) $emitente->url_logo);
    if (preg_match('#(?:^|/)(assets/.+)$#i', $logoUrl, $m)) {
        $candidate = rtrim(FCPATH, '/\\') . '/' . ltrim($m[1], '/\\');
        if (is_file($candidate)) {
            $logoLocalPath = $candidate;
        }
    } elseif (is_file($logoUrl)) {
        $logoLocalPath = $logoUrl;
    }
}

$statusLabel = (string) ($resumo['status'] ?? 'Aberto');
$statusStyle = 'background:#dbeafe;color:#1e40af;border:1px solid #93c5fd;';
if (! empty($resumo['is_cancelado'])) {
    $statusStyle = 'background:#fee2e2;color:#991b1b;border:1px solid #fca5a5;';
} elseif (! empty($resumo['is_pago'])) {
    $statusLabel = 'Pago';
    $statusStyle = 'background:#dcfce7;color:#166534;border:1px solid #86efac;';
} elseif (($resumo['valor_pago'] ?? 0) > 0 && ($resumo['valor_pendente'] ?? 0) > 0) {
    $statusLabel = 'Pagamento Parcial';
    $statusStyle = 'background:#fef3c7;color:#92400e;border:1px solid #fcd34d;';
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8" />
    <title><?= htmlspecialchars($docTitulo . ' #' . $docNumero, ENT_QUOTES, 'UTF-8') ?></title>
    <style>
        body {
            font-family: DejaVu Sans, Arial, Helvetica, sans-serif;
            font-size: 10.5pt;
            color: #1e293b;
            line-height: 1.45;
            margin: 0;
            padding: 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        .header-box {
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 12px 14px;
            margin-bottom: 12px;
            background: #f8fafc;
        }
        .loja-nome {
            font-size: 14pt;
            font-weight: bold;
            color: #0f172a;
            margin: 0 0 3px 0;
        }
        .loja-meta {
            font-size: 8.8pt;
            color: #475569;
            line-height: 1.4;
        }
        .doc-num {
            font-size: 12.5pt;
            font-weight: bold;
            color: #0f172a;
            text-align: right;
            margin-bottom: 5px;
        }
        .status-badge {
            display: inline-block;
            padding: 3px 9px;
            border-radius: 12px;
            font-size: 8.5pt;
            font-weight: bold;
            text-transform: uppercase;
        }
        .section-card {
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            margin-bottom: 12px;
            padding: 10px 12px;
        }
        .section-title {
            font-size: 9pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #475569;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 5px;
            margin: 0 0 8px 0;
        }
        .meta-table td {
            padding: 4px 6px;
            vertical-align: top;
            font-size: 9.5pt;
        }
        .meta-label {
            font-size: 7.8pt;
            font-weight: bold;
            text-transform: uppercase;
            color: #64748b;
            display: block;
            margin-bottom: 2px;
        }
        .tech-block {
            margin-top: 6px;
            padding: 7px 9px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            font-size: 9.3pt;
        }
        .items-table th {
            background: #f1f5f9;
            color: #334155;
            font-size: 8.3pt;
            font-weight: bold;
            text-transform: uppercase;
            text-align: left;
            padding: 6px 7px;
            border-bottom: 1px solid #cbd5e1;
        }
        .items-table td {
            padding: 6px 7px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 9.3pt;
            vertical-align: top;
        }
        .num { text-align: right; white-space: nowrap; }
        .center { text-align: center; }
        .old-price {
            font-size: 7.8pt;
            color: #94a3b8;
            text-decoration: line-through;
            display: block;
        }
        .totals-table {
            width: 56%;
            margin-left: 44%;
            margin-top: 8px;
        }
        .totals-table td {
            padding: 4px 6px;
            font-size: 9.5pt;
            border-bottom: 1px dashed #e2e8f0;
        }
        .totals-table tr.grand td {
            border-top: 1.5px solid #94a3b8;
            border-bottom: none;
            font-size: 11.5pt;
            font-weight: bold;
            color: #0f172a;
            padding-top: 7px;
        }
        .totals-table tr.grand td.val {
            color: #15803d;
        }
        .footer-note {
            margin-top: 14px;
            text-align: center;
            font-size: 8pt;
            color: #64748b;
            border-top: 1px solid #e2e8f0;
            padding-top: 7px;
        }
    </style>
</head>
<body>
    <div class="header-box">
        <table>
            <tr>
                <?php if ($logoLocalPath !== '') : ?>
                    <td style="width: 72px; vertical-align: middle; padding-right: 10px;">
                        <img src="<?= htmlspecialchars($logoLocalPath, ENT_QUOTES, 'UTF-8') ?>" style="max-width: 64px; max-height: 64px;" />
                    </td>
                <?php endif; ?>
                <td style="vertical-align: middle;">
                    <div class="loja-nome"><?= htmlspecialchars($lojaNome, ENT_QUOTES, 'UTF-8') ?></div>
                    <div class="loja-meta">
                        <?php if ($emitente && ! empty($emitente->cnpj)) : ?>
                            CNPJ: <?= htmlspecialchars($emitente->cnpj, ENT_QUOTES, 'UTF-8') ?><br />
                        <?php endif; ?>
                        <?php if ($emitente && (! empty($emitente->rua) || ! empty($emitente->cidade))) : ?>
                            <?= htmlspecialchars(trim(($emitente->rua ?? '') . (! empty($emitente->numero) ? ', ' . $emitente->numero : '') . (! empty($emitente->bairro) ? ' - ' . $emitente->bairro : '')), ENT_QUOTES, 'UTF-8') ?>
                            <?php if (! empty($emitente->cidade)) : ?>
                                • <?= htmlspecialchars($emitente->cidade . (! empty($emitente->uf) ? '/' . $emitente->uf : ''), ENT_QUOTES, 'UTF-8') ?>
                            <?php endif; ?>
                            <br />
                        <?php endif; ?>
                        <?php if ($emitente && (! empty($emitente->telefone) || ! empty($emitente->email))) : ?>
                            <?= ! empty($emitente->telefone) ? ('Tel: ' . htmlspecialchars($emitente->telefone, ENT_QUOTES, 'UTF-8')) : '' ?>
                            <?= (! empty($emitente->telefone) && ! empty($emitente->email)) ? ' • ' : '' ?>
                            <?= ! empty($emitente->email) ? htmlspecialchars($emitente->email, ENT_QUOTES, 'UTF-8') : '' ?>
                        <?php endif; ?>
                    </div>
                </td>
                <td style="width: 190px; vertical-align: middle; text-align: right;">
                    <div class="doc-num"><?= htmlspecialchars($docTitulo, ENT_QUOTES, 'UTF-8') ?> #<?= $docNumero ?></div>
                    <span class="status-badge" style="<?= $statusStyle ?>"><?= htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8') ?></span>
                </td>
            </tr>
        </table>
    </div>

    <div class="section-card">
        <div class="section-title">Dados Gerais</div>
        <table class="meta-table">
            <tr>
                <td style="width: 55%;">
                    <span class="meta-label">Cliente</span>
                    <strong><?= htmlspecialchars((string) ($resumo['cliente'] ?? ''), ENT_QUOTES, 'UTF-8') ?></strong>
                </td>
                <td style="width: 45%;">
                    <span class="meta-label"><?= $isOs ? 'Data Inicial' : 'Data' ?></span>
                    <strong><?= htmlspecialchars((string) ($resumo['data_inicial'] ?? ($resumo['data_venda'] ?? '')), ENT_QUOTES, 'UTF-8') ?></strong>
                </td>
            </tr>
            <?php if ($isOs) : ?>
                <?php if (! empty($resumo['modelo_aparelho'])) : ?>
                    <tr>
                        <td colspan="2">
                            <span class="meta-label">Modelo do Aparelho</span>
                            <strong><?= htmlspecialchars((string) $resumo['modelo_aparelho'], ENT_QUOTES, 'UTF-8') ?></strong>
                        </td>
                    </tr>
                <?php endif; ?>
                <tr>
                    <td>
                        <span class="meta-label">Técnico Responsável</span>
                        <strong><?= htmlspecialchars((string) (($resumo['tecnico'] ?? '') ?: '—'), ENT_QUOTES, 'UTF-8') ?></strong>
                    </td>
                    <td>
                        <span class="meta-label">Previsão / Entrega <?= ! empty($resumo['garantia']) ? '• Garantia' : '' ?></span>
                        <strong><?= htmlspecialchars((string) (($resumo['data_final'] ?? '') ?: '—'), ENT_QUOTES, 'UTF-8') ?><?= ! empty($resumo['garantia']) ? (' • ' . htmlspecialchars($resumo['garantia'], ENT_QUOTES, 'UTF-8')) : '' ?></strong>
                    </td>
                </tr>
            <?php elseif (! empty($resumo['garantia'])) : ?>
                <tr>
                    <td colspan="2">
                        <span class="meta-label">Garantia</span>
                        <strong><?= htmlspecialchars((string) $resumo['garantia'], ENT_QUOTES, 'UTF-8') ?> dia(s)</strong>
                    </td>
                </tr>
            <?php endif; ?>
        </table>

        <?php if ($isOs) : ?>
            <?php if (! empty($resumo['descricao_produto'])) : ?>
                <div class="tech-block">
                    <span class="meta-label">Equipamento / Descrição</span>
                    <?= nl2br(htmlspecialchars($resumo['descricao_produto'], ENT_QUOTES, 'UTF-8')) ?>
                </div>
            <?php endif; ?>
            <?php if (! empty($resumo['defeito'])) : ?>
                <div class="tech-block">
                    <span class="meta-label">Defeito Relatado</span>
                    <?= nl2br(htmlspecialchars($resumo['defeito'], ENT_QUOTES, 'UTF-8')) ?>
                </div>
            <?php endif; ?>
            <?php if (! empty($resumo['laudo_tecnico'])) : ?>
                <div class="tech-block">
                    <span class="meta-label">Laudo Técnico</span>
                    <?= nl2br(htmlspecialchars($resumo['laudo_tecnico'], ENT_QUOTES, 'UTF-8')) ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <?php if (! empty($resumo['observacoes_cliente'])) : ?>
            <div class="tech-block">
                <span class="meta-label">Observações</span>
                <?= nl2br(htmlspecialchars((string) $resumo['observacoes_cliente'], ENT_QUOTES, 'UTF-8')) ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="section-card">
        <div class="section-title"><?= $isOs ? 'Produtos e Serviços' : 'Itens do Pedido' ?> (<?= count($resumo['itens'] ?? []) ?>)</div>
        <?php if (empty($resumo['itens'])) : ?>
            <p style="margin: 6px 0; font-size: 9.5pt; color: #64748b;">Nenhum produto ou serviço lançado até o momento.</p>
        <?php else : ?>
            <table class="items-table">
                <thead>
                    <tr>
                        <th style="width: 28px;" class="center">#</th>
                        <?php if ($isOs) : ?><th style="width: 72px;">Tipo</th><?php endif; ?>
                        <th>Descrição</th>
                        <th style="width: 55px;" class="center">Qtd</th>
                        <th style="width: 85px;" class="num">Unitário</th>
                        <th style="width: 95px;" class="num">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($resumo['itens'] as $idx => $it) : ?>
                        <tr>
                            <td class="center"><?= $idx + 1 ?></td>
                            <?php if ($isOs) : ?><td><?= htmlspecialchars((string) ($it['tipo'] ?? 'Item'), ENT_QUOTES, 'UTF-8') ?></td><?php endif; ?>
                            <td>
                                <strong><?= htmlspecialchars((string) ($it['descricao'] ?? ''), ENT_QUOTES, 'UTF-8') ?></strong>
                                <?php if (($it['desconto_real'] ?? 0) > 0) : ?>
                                    <br /><span style="font-size:8pt;color:#b45309;">Desc.: <?= htmlspecialchars((string) ($it['desconto_texto'] ?: $fmtBrl($it['desconto_real'])), ENT_QUOTES, 'UTF-8') ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="center"><?= $fmtQtd($it['quantidade'] ?? 1) ?></td>
                            <td class="num"><?= $fmtBrl($it['preco_unitario'] ?? 0) ?></td>
                            <td class="num">
                                <?php if (($it['desconto_real'] ?? 0) > 0) : ?>
                                    <span class="old-price"><?= $fmtBrl($it['valor_bruto'] ?? 0) ?></span>
                                <?php endif; ?>
                                <strong><?= $fmtBrl($it['valor_liquido'] ?? 0) ?></strong>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <table class="totals-table">
            <?php if ($isOs && ($resumo['subtotal_produtos'] ?? 0) > 0 && ($resumo['subtotal_servicos'] ?? 0) > 0) : ?>
                <tr>
                    <td>Total de Produtos</td>
                    <td class="num"><?= $fmtBrl($resumo['subtotal_produtos']) ?></td>
                </tr>
                <tr>
                    <td>Total de Serviços</td>
                    <td class="num"><?= $fmtBrl($resumo['subtotal_servicos']) ?></td>
                </tr>
            <?php endif; ?>
            <?php if (($resumo['total_descontos'] ?? 0) > 0 || ($resumo['acrescimo_geral'] ?? 0) > 0) : ?>
                <tr>
                    <td>Subtotal dos itens</td>
                    <td class="num"><?= $fmtBrl($resumo['subtotal_bruto'] ?? 0) ?></td>
                </tr>
            <?php endif; ?>
            <?php if (($resumo['desconto_itens'] ?? 0) > 0) : ?>
                <tr>
                    <td style="color:#b45309;">Desconto nos itens</td>
                    <td class="num" style="color:#b45309;">-<?= $fmtBrl($resumo['desconto_itens']) ?></td>
                </tr>
            <?php endif; ?>
            <?php if (($resumo['desconto_geral'] ?? 0) > 0) : ?>
                <tr>
                    <td style="color:#b45309;">Desconto geral</td>
                    <td class="num" style="color:#b45309;">-<?= $fmtBrl($resumo['desconto_geral']) ?></td>
                </tr>
            <?php endif; ?>
            <?php if (($resumo['acrescimo_geral'] ?? 0) > 0) : ?>
                <tr>
                    <td>Acréscimo</td>
                    <td class="num">+<?= $fmtBrl($resumo['acrescimo_geral']) ?></td>
                </tr>
            <?php endif; ?>
            <tr class="grand">
                <td>Total Geral</td>
                <td class="num val"><?= $fmtBrl($resumo['total_final'] ?? 0) ?></td>
            </tr>
            <?php if (empty($resumo['is_cancelado']) && ($resumo['valor_pago'] ?? 0) > 0) : ?>
                <tr>
                    <td>Valor já pago</td>
                    <td class="num"><?= $fmtBrl($resumo['valor_pago']) ?></td>
                </tr>
            <?php endif; ?>
            <?php if (empty($resumo['is_cancelado']) && empty($resumo['is_pago']) && ($resumo['valor_pendente'] ?? 0) > 0) : ?>
                <tr>
                    <td style="color:#c2410c;font-weight:bold;">Saldo restante</td>
                    <td class="num" style="color:#c2410c;font-weight:bold;"><?= $fmtBrl($resumo['valor_pendente']) ?></td>
                </tr>
            <?php endif; ?>
            <?php if (! empty($resumo['formas_pagamento'])) : ?>
                <tr>
                    <td>Forma de pagamento</td>
                    <td class="num"><?= htmlspecialchars(implode(', ', $resumo['formas_pagamento']), ENT_QUOTES, 'UTF-8') ?></td>
                </tr>
            <?php endif; ?>
        </table>
    </div>

    <?php if (! empty($resumo['itens_cancelados'])) : ?>
        <div class="section-card">
            <div class="section-title" style="color:#b45309;">Itens Cancelados / Devolvidos</div>
            <table class="items-table">
                <thead>
                    <tr>
                        <th>Produto / Item</th>
                        <th style="width: 60px;" class="center">Qtd</th>
                        <th style="width: 95px;" class="num">Valor</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($resumo['itens_cancelados'] as $ic) : ?>
                        <tr>
                            <td><?= htmlspecialchars((string) ($ic['produto'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="center"><?= $fmtQtd($ic['quantidade'] ?? 1) ?></td>
                            <td class="num"><?= $fmtBrl($ic['valor_total'] ?? 0) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <div class="footer-note">
        Conferência online gerada em <?= date('d/m/Y H:i') ?> • <?= htmlspecialchars($lojaNome, ENT_QUOTES, 'UTF-8') ?>
    </div>
</body>
</html>
