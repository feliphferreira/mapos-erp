<?php
$naoEncontrado = ! empty($naoEncontrado);
$emitente = $emitente ?? null;
$resumo = $resumo ?? null;
$tipoDoc = $tipoDocumento ?? ($resumo['tipo_documento'] ?? 'venda');
$isOs = ($tipoDoc === 'os');
$docTitulo = $isOs ? 'Ordem de Serviço' : 'Pedido';
$docNumero = $resumo ? (int) ($resumo['numero_documento'] ?? ($isOs ? ($resumo['os_id'] ?? 0) : ($resumo['venda_id'] ?? 0))) : 0;
$urlPdf = isset($urlPdf) ? (string) $urlPdf : '';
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
$telLojaDigits = $emitente && ! empty($emitente->telefone) ? preg_replace('/\D/', '', (string) $emitente->telefone) : '';
if (strlen($telLojaDigits) === 10 || strlen($telLojaDigits) === 11) {
    $telLojaDigits = '55' . $telLojaDigits;
}
$faviconVer = @filemtime(FCPATH . 'assets/img/pdv-favicon-32.png') ?: '1';
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="robots" content="noindex, nofollow" />
    <title><?= $naoEncontrado ? ($docTitulo . ' não encontrado') : ($docTitulo . ' #' . $docNumero . ' — ' . htmlspecialchars($lojaNome, ENT_QUOTES, 'UTF-8')) ?></title>
    <link rel="shortcut icon" type="image/png" sizes="32x32" href="<?= base_url('assets/img/pdv-favicon-32.png?v=' . $faviconVer) ?>" />
    <link href="https://unpkg.com/boxicons@2.1.1/css/boxicons.min.css" rel="stylesheet" />
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        html, body {
            margin: 0;
            padding: 0;
            background: #f1f5f9;
            color: #0f172a;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            line-height: 1.45;
            -webkit-font-smoothing: antialiased;
        }
        .ped-wrap {
            width: 100%;
            max-width: 760px;
            margin: 0 auto;
            padding: 16px 12px 36px;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .ped-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 16px;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
            min-width: 0;
            max-width: 100%;
        }
        .ped-store-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
        }
        .ped-store-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
            flex: 1 1 260px;
        }
        .ped-store-logo {
            max-width: 64px;
            max-height: 64px;
            border-radius: 10px;
            object-fit: contain;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            padding: 4px;
            flex-shrink: 0;
        }
        .ped-store-info { min-width: 0; }
        .ped-store-info h1 {
            margin: 0 0 2px;
            font-size: 17px;
            font-weight: 800;
            color: #0f172a;
            word-break: break-word;
        }
        .ped-store-meta {
            font-size: 12px;
            color: #64748b;
            word-break: break-word;
        }
        .ped-order-badge-col {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 5px;
        }
        .ped-order-num {
            font-size: 15px;
            font-weight: 800;
            color: #0f172a;
        }
        .ped-status-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 11.5px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            white-space: nowrap;
        }
        .ped-status-pill.is-paid { background: #dcfce7; color: #166534; border: 1px solid #86efac; }
        .ped-status-pill.is-open { background: #dbeafe; color: #1e40af; border: 1px solid #93c5fd; }
        .ped-status-pill.is-warn { background: #fef3c7; color: #92400e; border: 1px solid #fcd34d; }
        .ped-status-pill.is-cancel { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
        .ped-meta-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
            padding-top: 12px;
            margin-top: 12px;
            border-top: 1px solid #e2e8f0;
        }
        .ped-meta-box {
            padding: 9px 11px;
            border-radius: 8px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            min-width: 0;
        }
        .ped-meta-box small {
            display: block;
            font-size: 10.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #64748b;
            margin-bottom: 2px;
        }
        .ped-meta-box strong {
            font-size: 13.5px;
            color: #0f172a;
            word-break: break-word;
        }
        .ped-obs-box {
            margin-top: 10px;
            padding: 10px 12px;
            border-radius: 8px;
            background: #f8fafc;
            border-left: 3px solid #2563eb;
            font-size: 12.5px;
            color: #334155;
            word-break: break-word;
        }
        .ped-section-title {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin: 0 0 10px;
            font-size: 13px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #475569;
        }
        .ped-items-list {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .ped-item-row {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            padding: 10px 12px;
            border-radius: 9px;
            border: 1px solid #e2e8f0;
            background: #ffffff;
        }
        .ped-item-left {
            display: flex;
            align-items: flex-start;
            gap: 9px;
            min-width: 0;
            flex: 1 1 auto;
        }
        .ped-item-idx {
            flex: 0 0 auto;
            min-width: 24px;
            height: 22px;
            padding: 0 6px;
            border-radius: 6px;
            background: #e2e8f0;
            color: #334155;
            font-size: 11px;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .ped-item-desc {
            font-size: 13.5px;
            font-weight: 700;
            color: #0f172a;
            word-break: break-word;
        }
        .ped-item-sub {
            margin-top: 2px;
            font-size: 12px;
            color: #64748b;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 6px;
        }
        .ped-desc-pill {
            display: inline-flex;
            align-items: center;
            gap: 3px;
            padding: 1px 7px;
            border-radius: 999px;
            background: #fef3c7;
            color: #92400e;
            font-size: 11px;
            font-weight: 700;
        }
        .ped-item-right {
            flex: 0 0 auto;
            text-align: right;
        }
        .ped-item-bruto-old {
            display: block;
            font-size: 11px;
            color: #94a3b8;
            text-decoration: line-through;
            white-space: nowrap;
        }
        .ped-item-liq {
            font-size: 14px;
            font-weight: 800;
            color: #0f172a;
            white-space: nowrap;
        }
        .ped-totals-box {
            margin-top: 12px;
            padding-top: 12px;
            border-top: 1px dashed #cbd5e1;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        .ped-total-line {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            font-size: 13px;
            color: #475569;
        }
        .ped-total-line.is-discount strong { color: #b45309; }
        .ped-total-line.is-grand {
            margin-top: 4px;
            padding-top: 8px;
            border-top: 1px solid #e2e8f0;
            font-size: 17px;
            font-weight: 800;
            color: #0f172a;
        }
        .ped-total-line.is-grand strong {
            font-size: 20px;
            color: #15803d;
        }
        .ped-total-line.is-pending strong {
            color: #c2410c;
            font-size: 15px;
        }
        /* Card PIX */
        .ped-pix-card {
            border-color: #93c5fd;
            background: linear-gradient(180deg, #eff6ff 0%, #ffffff 38%);
        }
        .ped-pix-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 12px;
        }
        .ped-pix-title {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            font-size: 15px;
            font-weight: 800;
            color: #1e3a8a;
        }
        .ped-pix-title i { font-size: 20px; color: #059669; }
        .ped-pix-valor-pill {
            padding: 4px 10px;
            border-radius: 999px;
            background: #dcfce7;
            border: 1px solid #86efac;
            color: #166534;
            font-size: 12.5px;
            font-weight: 800;
            white-space: nowrap;
        }
        .ped-pix-body {
            display: grid;
            grid-template-columns: 168px minmax(0, 1fr);
            gap: 14px;
            align-items: center;
        }
        .ped-pix-body.no-qr {
            grid-template-columns: minmax(0, 1fr);
        }
        .ped-pix-qr-box {
            padding: 10px;
            border-radius: 10px;
            background: #ffffff;
            border: 1px solid #dbeafe;
            text-align: center;
        }
        .ped-pix-qr-box img {
            width: 144px;
            height: 144px;
            display: block;
            margin: 0 auto;
        }
        .ped-pix-qr-box small {
            display: block;
            margin-top: 5px;
            font-size: 10.5px;
            color: #64748b;
        }
        .ped-pix-controls {
            display: flex;
            flex-direction: column;
            gap: 9px;
            min-width: 0;
        }
        .ped-pix-code-box {
            padding: 9px 10px;
            border-radius: 8px;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 11px;
            color: #334155;
            word-break: break-all;
            max-height: 76px;
            overflow-y: auto;
        }
        .ped-pix-key-line {
            font-size: 12.5px;
            color: #334155;
            word-break: break-word;
        }
        .ped-pix-btns {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }
        .ped-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            height: 40px;
            padding: 0 15px;
            border: none;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            color: #ffffff;
            max-width: 100%;
            min-width: 0;
            transition: opacity 0.15s ease, transform 0.1s ease;
        }
        .ped-btn:hover { opacity: 0.93; text-decoration: none; color: #ffffff; }
        .ped-btn.is-primary { background: #16a34a; flex: 1 1 220px; }
        .ped-btn.is-secondary { background: #2563eb; flex: 1 1 170px; }
        .ped-btn.is-dark { background: #1e293b; }
        .ped-btn.is-whatsapp { background: #16a34a; }
        .ped-btn.is-copied { background: #0f766e !important; }
        .ped-tech-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
            margin-top: 10px;
        }
        .ped-tech-box {
            padding: 10px 12px;
            border-radius: 8px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            min-width: 0;
        }
        .ped-tech-box.is-full { grid-column: 1 / -1; }
        .ped-tech-box small {
            display: block;
            font-size: 10.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #64748b;
            margin-bottom: 3px;
        }
        .ped-tech-box p {
            margin: 0;
            font-size: 13px;
            color: #1e293b;
            word-break: break-word;
        }
        .ped-tipo-badge {
            display: inline-flex;
            align-items: center;
            padding: 2px 7px;
            border-radius: 999px;
            font-size: 10.5px;
            font-weight: 700;
            background: #e0f2fe;
            color: #0369a1;
        }
        .ped-tipo-badge.is-servico {
            background: #ede9fe;
            color: #5b21b6;
        }
        .ped-empty-itens {
            padding: 16px 12px;
            border-radius: 9px;
            border: 1px dashed #cbd5e1;
            background: #f8fafc;
            text-align: center;
            font-size: 13px;
            color: #64748b;
        }
        .ped-footer-actions {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 8px;
        }
        .ped-footer-actions .ped-btn { flex: 1 1 190px; }
        details.ped-paid-pix > summary {
            cursor: pointer;
            font-size: 13px;
            font-weight: 700;
            color: #1d4ed8;
            list-style: none;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        details.ped-paid-pix > summary::-webkit-details-marker { display: none; }
        .ped-notfound {
            text-align: center;
            padding: 40px 20px;
        }
        .ped-notfound i { font-size: 46px; color: #ef4444; }
        .ped-notfound h2 { margin: 8px 0 6px; font-size: 20px; }
        .ped-notfound p { margin: 0; font-size: 14px; color: #64748b; }
        @media (max-width: 580px) {
            .ped-order-badge-col { align-items: flex-start; }
            .ped-meta-grid,
            .ped-tech-grid { grid-template-columns: minmax(0, 1fr); }
            .ped-pix-body { grid-template-columns: minmax(0, 1fr); }
            .ped-pix-btns .ped-btn { width: 100%; flex: none; }
            .ped-footer-actions .ped-btn { width: 100%; flex: none; }
        }
        @media print {
            body { background: #ffffff; }
            .ped-wrap { padding: 0; max-width: 100%; }
            .ped-card { box-shadow: none; border-color: #cbd5e1; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
<div class="ped-wrap">
    <?php if ($naoEncontrado || ! $resumo) : ?>
        <div class="ped-card ped-notfound">
            <i class='bx bx-error-circle'></i>
            <h2><?= htmlspecialchars($docTitulo, ENT_QUOTES, 'UTF-8') ?> não encontrado</h2>
            <p>O link informado é inválido ou este registro não está mais disponível para consulta.</p>
        </div>
    <?php else : ?>
        <?php
        $statusClass = 'is-open';
        $statusLabel = $resumo['status'];
        if ($resumo['is_cancelado']) {
            $statusClass = 'is-cancel';
        } elseif ($resumo['is_pago']) {
            $statusClass = 'is-paid';
            $statusLabel = 'Pago';
        } elseif ($resumo['valor_pago'] > 0 && $resumo['valor_pendente'] > 0) {
            $statusClass = 'is-warn';
            $statusLabel = 'Pagamento Parcial';
        } elseif (stripos($statusLabel, 'Orçamento') !== false || stripos($statusLabel, 'Aguardando') !== false) {
            $statusClass = 'is-warn';
        }
        ?>
        <div class="ped-card">
            <div class="ped-store-head">
                <div class="ped-store-brand">
                    <?php if ($emitente && ! empty($emitente->url_logo)) : ?>
                        <img src="<?= htmlspecialchars($emitente->url_logo, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($lojaNome, ENT_QUOTES, 'UTF-8') ?>" class="ped-store-logo" onerror="this.style.display='none'" />
                    <?php endif; ?>
                    <div class="ped-store-info">
                        <h1><?= htmlspecialchars($lojaNome, ENT_QUOTES, 'UTF-8') ?></h1>
                        <div class="ped-store-meta">
                            <?php if ($emitente && ! empty($emitente->cnpj)) : ?>
                                CNPJ: <?= htmlspecialchars($emitente->cnpj, ENT_QUOTES, 'UTF-8') ?><br />
                            <?php endif; ?>
                            <?php if ($emitente && (! empty($emitente->telefone) || ! empty($emitente->cidade))) : ?>
                                <?= ! empty($emitente->telefone) ? ('Fone: ' . htmlspecialchars($emitente->telefone, ENT_QUOTES, 'UTF-8')) : '' ?>
                                <?= (! empty($emitente->telefone) && ! empty($emitente->cidade)) ? ' • ' : '' ?>
                                <?= ! empty($emitente->cidade) ? htmlspecialchars($emitente->cidade . (! empty($emitente->uf) ? '/' . $emitente->uf : ''), ENT_QUOTES, 'UTF-8') : '' ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="ped-order-badge-col">
                    <span class="ped-order-num"><?= htmlspecialchars($docTitulo, ENT_QUOTES, 'UTF-8') ?> #<?= $docNumero ?></span>
                    <span class="ped-status-pill <?= $statusClass ?>"><?= htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8') ?></span>
                </div>
            </div>

            <div class="ped-meta-grid">
                <div class="ped-meta-box">
                    <small>Cliente</small>
                    <strong><?= htmlspecialchars($resumo['cliente'], ENT_QUOTES, 'UTF-8') ?></strong>
                </div>
                <?php if ($isOs) : ?>
                    <div class="ped-meta-box">
                        <small>Abertura <?= ! empty($resumo['data_final']) ? '• Previsão / Entrega' : '' ?></small>
                        <strong><?= htmlspecialchars($resumo['data_inicial'] ?? $resumo['data_venda'], ENT_QUOTES, 'UTF-8') ?><?= ! empty($resumo['data_final']) ? (' • ' . htmlspecialchars($resumo['data_final'], ENT_QUOTES, 'UTF-8')) : '' ?></strong>
                    </div>
                    <?php if (! empty($resumo['modelo_aparelho'])) : ?>
                        <div class="ped-meta-box">
                            <small>Modelo do Aparelho</small>
                            <strong><?= htmlspecialchars($resumo['modelo_aparelho'], ENT_QUOTES, 'UTF-8') ?></strong>
                        </div>
                    <?php endif; ?>
                    <?php if (! empty($resumo['tecnico'])) : ?>
                        <div class="ped-meta-box">
                            <small>Técnico Responsável</small>
                            <strong><?= htmlspecialchars($resumo['tecnico'], ENT_QUOTES, 'UTF-8') ?></strong>
                        </div>
                    <?php endif; ?>
                    <?php if (! empty($resumo['garantia'])) : ?>
                        <div class="ped-meta-box">
                            <small>Garantia</small>
                            <strong><?= htmlspecialchars($resumo['garantia'], ENT_QUOTES, 'UTF-8') ?></strong>
                        </div>
                    <?php endif; ?>
                <?php else : ?>
                    <div class="ped-meta-box">
                        <small>Data <?= $resumo['garantia'] !== '' ? '• Garantia' : '' ?></small>
                        <strong><?= htmlspecialchars($resumo['data_venda'], ENT_QUOTES, 'UTF-8') ?><?= $resumo['garantia'] !== '' ? (' • ' . htmlspecialchars($resumo['garantia'], ENT_QUOTES, 'UTF-8') . ' dia(s)') : '' ?></strong>
                    </div>
                <?php endif; ?>
            </div>

            <?php if ($isOs && (! empty($resumo['descricao_produto']) || ! empty($resumo['defeito']) || ! empty($resumo['laudo_tecnico']))) : ?>
                <div class="ped-tech-grid">
                    <?php if (! empty($resumo['descricao_produto'])) : ?>
                        <div class="ped-tech-box is-full">
                            <small>Equipamento / Descrição</small>
                            <p><?= nl2br(htmlspecialchars($resumo['descricao_produto'], ENT_QUOTES, 'UTF-8')) ?></p>
                        </div>
                    <?php endif; ?>
                    <?php if (! empty($resumo['defeito'])) : ?>
                        <div class="ped-tech-box">
                            <small>Defeito Relatado</small>
                            <p><?= nl2br(htmlspecialchars($resumo['defeito'], ENT_QUOTES, 'UTF-8')) ?></p>
                        </div>
                    <?php endif; ?>
                    <?php if (! empty($resumo['laudo_tecnico'])) : ?>
                        <div class="ped-tech-box">
                            <small>Laudo Técnico</small>
                            <p><?= nl2br(htmlspecialchars($resumo['laudo_tecnico'], ENT_QUOTES, 'UTF-8')) ?></p>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if (! empty($resumo['observacoes_cliente'])) : ?>
                <?php $obsLimpa = trim(strip_tags(html_entity_decode((string) $resumo['observacoes_cliente'], ENT_QUOTES, 'UTF-8'))); ?>
                <?php if ($obsLimpa !== '') : ?>
                    <div class="ped-obs-box">
                        <strong>Observações:</strong> <?= nl2br(htmlspecialchars($obsLimpa, ENT_QUOTES, 'UTF-8')) ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>

        <div class="ped-card">
            <div class="ped-section-title">
                <span><i class='bx bx-package'></i> <?= $isOs ? 'Produtos e Serviços' : 'Resumo dos Itens' ?> (<?= count($resumo['itens']) ?>)</span>
            </div>
            <?php if (empty($resumo['itens'])) : ?>
                <div class="ped-empty-itens">
                    Nenhum produto ou serviço lançado até o momento.
                </div>
            <?php else : ?>
                <div class="ped-items-list">
                    <?php foreach ($resumo['itens'] as $idx => $it) : ?>
                        <div class="ped-item-row">
                            <div class="ped-item-left">
                                <span class="ped-item-idx"><?= $idx + 1 ?></span>
                                <div>
                                    <div class="ped-item-desc"><?= htmlspecialchars($it['descricao'], ENT_QUOTES, 'UTF-8') ?></div>
                                    <div class="ped-item-sub">
                                        <?php if ($isOs && ! empty($it['tipo'])) : ?>
                                            <span class="ped-tipo-badge <?= $it['tipo'] === 'Serviço' ? 'is-servico' : '' ?>"><?= htmlspecialchars($it['tipo'], ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php endif; ?>
                                        <span><?= $fmtQtd($it['quantidade']) ?> × <?= $fmtBrl($it['preco_unitario']) ?></span>
                                        <?php if ($it['desconto_real'] > 0) : ?>
                                            <span class="ped-desc-pill"><i class='bx bxs-discount'></i> Desc. <?= htmlspecialchars($it['desconto_texto'] ?: $fmtBrl($it['desconto_real']), ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <div class="ped-item-right">
                                <?php if ($it['desconto_real'] > 0) : ?>
                                    <span class="ped-item-bruto-old"><?= $fmtBrl($it['valor_bruto']) ?></span>
                                <?php endif; ?>
                                <div class="ped-item-liq"><?= $fmtBrl($it['valor_liquido']) ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="ped-totals-box">
                <?php if ($isOs && ($resumo['subtotal_produtos'] ?? 0) > 0 && ($resumo['subtotal_servicos'] ?? 0) > 0) : ?>
                    <div class="ped-total-line">
                        <span>Total de Produtos</span>
                        <strong><?= $fmtBrl($resumo['subtotal_produtos']) ?></strong>
                    </div>
                    <div class="ped-total-line">
                        <span>Total de Serviços</span>
                        <strong><?= $fmtBrl($resumo['subtotal_servicos']) ?></strong>
                    </div>
                <?php endif; ?>
                <?php if ($resumo['total_descontos'] > 0 || $resumo['acrescimo_geral'] > 0) : ?>
                    <div class="ped-total-line">
                        <span>Subtotal dos itens</span>
                        <strong><?= $fmtBrl($resumo['subtotal_bruto']) ?></strong>
                    </div>
                <?php endif; ?>
                <?php if ($resumo['desconto_itens'] > 0) : ?>
                    <div class="ped-total-line is-discount">
                        <span>Desconto nos itens</span>
                        <strong>-<?= $fmtBrl($resumo['desconto_itens']) ?></strong>
                    </div>
                <?php endif; ?>
                <?php if ($resumo['desconto_geral'] > 0) : ?>
                    <div class="ped-total-line is-discount">
                        <span>Desconto geral</span>
                        <strong>-<?= $fmtBrl($resumo['desconto_geral']) ?></strong>
                    </div>
                <?php endif; ?>
                <?php if ($resumo['acrescimo_geral'] > 0) : ?>
                    <div class="ped-total-line">
                        <span>Acréscimo</span>
                        <strong>+<?= $fmtBrl($resumo['acrescimo_geral']) ?></strong>
                    </div>
                <?php endif; ?>
                <div class="ped-total-line is-grand">
                    <span><?= $isOs ? 'Total da Ordem de Serviço' : 'Total do Pedido' ?></span>
                    <strong><?= $fmtBrl($resumo['total_final']) ?></strong>
                </div>
                <?php if (! $resumo['is_cancelado'] && $resumo['valor_pago'] > 0) : ?>
                    <div class="ped-total-line">
                        <span>Valor já pago</span>
                        <strong><?= $fmtBrl($resumo['valor_pago']) ?></strong>
                    </div>
                <?php endif; ?>
                <?php if (! $resumo['is_cancelado'] && ! $resumo['is_pago'] && $resumo['valor_pendente'] > 0) : ?>
                    <div class="ped-total-line is-pending">
                        <span>Saldo restante a pagar</span>
                        <strong><?= $fmtBrl($resumo['valor_pendente']) ?></strong>
                    </div>
                <?php endif; ?>
            </div>

            <?php if (! empty($resumo['itens_cancelados'])) : ?>
                <div style="margin-top: 12px; padding-top: 10px; border-top: 1px dashed #cbd5e1;">
                    <div class="ped-section-title" style="margin-bottom: 8px; color: #b45309;">
                        <span><i class='bx bx-revision'></i> Itens Cancelados / Devolvidos</span>
                    </div>
                    <div class="ped-items-list">
                        <?php foreach ($resumo['itens_cancelados'] as $ic) :
                            $destMap = [
                                'credito' => 'Crédito ao cliente',
                                'devolucao_dinheiro' => 'Devolução em dinheiro',
                                'abatimento_debito' => 'Abatimento de débito',
                                'ajuste_pendente' => 'Abatido do saldo pendente',
                                'troca_peca' => 'Troca de peça',
                                'troca_credito' => 'Troca com crédito',
                                'troca_debito' => 'Troca com débito',
                                'troca_pago' => 'Troca paga',
                                'troca_abatimento' => 'Troca com abatimento',
                                'troca_devolucao' => 'Troca com devolução',
                                'troca_outro' => 'Troca por outro produto',
                            ];
                            $destTxt = $destMap[$ic['destino_financeiro'] ?? ''] ?? 'Cancelado';
                            $motTxt = $ic['motivo'] === 'avaria' ? 'Avaria' : ($ic['motivo'] === 'troca' ? 'Troca' : 'Devolução');
                            ?>
                            <div class="ped-item-row" style="background: #fffbeb; border-color: #fde68a;">
                                <div class="ped-item-left">
                                    <div>
                                        <div class="ped-item-desc"><?= htmlspecialchars($ic['produto'], ENT_QUOTES, 'UTF-8') ?></div>
                                        <div class="ped-item-sub">
                                            <span><?= $fmtQtd($ic['quantidade']) ?> un. • <?= $motTxt ?> • <?= htmlspecialchars($destTxt, ENT_QUOTES, 'UTF-8') ?></span>
                                        </div>
                                    </div>
                                </div>
                                <div class="ped-item-right">
                                    <div class="ped-item-liq"><?= $fmtBrl($ic['valor_total']) ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <?php if (! empty($resumo['pix_disponivel'])) : ?>
            <?php
            $renderPixInterno = function () use ($resumo, $fmtBrl) {
                $temQr = ! empty($resumo['pix_qr']);
                $temCopiaCola = trim((string) $resumo['pix_copia_cola']) !== '';
                $temChave = trim((string) $resumo['pix_chave_raw']) !== '';
                ?>
                <div class="ped-pix-head">
                    <div class="ped-pix-title"><i class='bx bx-qr'></i> Pagar via PIX</div>
                    <span class="ped-pix-valor-pill">Valor: <?= $fmtBrl($resumo['pix_valor']) ?></span>
                </div>
                <div class="ped-pix-body <?= $temQr ? '' : 'no-qr' ?>">
                    <?php if ($temQr) : ?>
                        <div class="ped-pix-qr-box">
                            <img src="<?= htmlspecialchars($resumo['pix_qr'], ENT_QUOTES, 'UTF-8') ?>" alt="QR Code PIX" />
                            <small>Aponte a câmera do app do banco</small>
                        </div>
                    <?php endif; ?>
                    <div class="ped-pix-controls">
                        <?php if ($temChave) : ?>
                            <div class="ped-pix-key-line">
                                <strong>Chave PIX:</strong> <span id="pedPixKeyTxt"><?= htmlspecialchars($resumo['pix_chave_formatada'] ?: $resumo['pix_chave_raw'], ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                        <?php endif; ?>
                        <?php if ($temCopiaCola) : ?>
                            <div class="ped-pix-code-box" id="pedPixPayloadBox"><?= htmlspecialchars($resumo['pix_copia_cola'], ENT_QUOTES, 'UTF-8') ?></div>
                        <?php endif; ?>
                        <div class="ped-pix-btns no-print">
                            <?php if ($temCopiaCola) : ?>
                                <button type="button" class="ped-btn is-primary js-ped-copy" data-copy-text="<?= htmlspecialchars($resumo['pix_copia_cola'], ENT_QUOTES, 'UTF-8') ?>" data-default-label="Copiar PIX Copia e Cola (<?= $fmtBrl($resumo['pix_valor']) ?>)">
                                    <i class='bx bx-copy'></i>
                                    <span>Copiar PIX Copia e Cola (<?= $fmtBrl($resumo['pix_valor']) ?>)</span>
                                </button>
                            <?php endif; ?>
                            <?php if ($temChave) : ?>
                                <button type="button" class="ped-btn is-secondary js-ped-copy" data-copy-text="<?= htmlspecialchars($resumo['pix_chave_raw'], ENT_QUOTES, 'UTF-8') ?>" data-default-label="Copiar Chave PIX">
                                    <i class='bx bx-key'></i>
                                    <span>Copiar Chave PIX</span>
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php
            };
            ?>
            <?php if (! $resumo['is_pago']) : ?>
                <div class="ped-card ped-pix-card">
                    <?php $renderPixInterno(); ?>
                </div>
            <?php else : ?>
                <div class="ped-card">
                    <details class="ped-paid-pix">
                        <summary><i class='bx bx-qr'></i> Ver dados do PIX <?= $isOs ? 'desta O.S.' : 'deste pedido' ?></summary>
                        <div style="margin-top:12px;">
                            <?php $renderPixInterno(); ?>
                        </div>
                    </details>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <div class="ped-card no-print">
            <div class="ped-footer-actions">
                <?php if ($urlPdf !== '') : ?>
                    <a href="<?= htmlspecialchars($urlPdf, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="ped-btn is-dark">
                        <i class='bx bxs-file-pdf'></i> Imprimir em PDF
                    </a>
                <?php else : ?>
                    <button type="button" class="ped-btn is-dark" onclick="window.print()">
                        <i class='bx bx-printer'></i> Imprimir
                    </button>
                <?php endif; ?>
                <?php if ($telLojaDigits !== '') : ?>
                    <?php $zapText = rawurlencode('Olá! Estou vendo ' . ($isOs ? 'a Ordem de Serviço #' : 'meu Pedido #') . $docNumero . ' em ' . $lojaNome . '.'); ?>
                    <a href="https://api.whatsapp.com/send?phone=<?= htmlspecialchars($telLojaDigits, ENT_QUOTES, 'UTF-8') ?>&text=<?= $zapText ?>" target="_blank" rel="noopener" class="ped-btn is-whatsapp">
                        <i class='bx bxl-whatsapp'></i> Falar com a loja no WhatsApp
                    </a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
(function () {
    function copyText(text) {
        if (navigator.clipboard && navigator.clipboard.writeText) {
            return navigator.clipboard.writeText(text);
        }
        return new Promise(function (resolve, reject) {
            try {
                var ta = document.createElement('textarea');
                ta.value = text;
                ta.style.position = 'fixed';
                ta.style.opacity = '0';
                document.body.appendChild(ta);
                ta.focus();
                ta.select();
                var ok = document.execCommand('copy');
                document.body.removeChild(ta);
                ok ? resolve() : reject(new Error('copy_failed'));
            } catch (e) {
                reject(e);
            }
        });
    }

    var btns = document.querySelectorAll('.js-ped-copy');
    for (var i = 0; i < btns.length; i++) {
        btns[i].addEventListener('click', function () {
            var btn = this;
            var txt = btn.getAttribute('data-copy-text') || '';
            var origLabel = btn.getAttribute('data-default-label') || 'Copiar';
            var span = btn.querySelector('span');
            if (!txt) return;
            copyText(txt).then(function () {
                btn.classList.add('is-copied');
                if (span) span.textContent = 'Copiado!';
                setTimeout(function () {
                    btn.classList.remove('is-copied');
                    if (span) span.textContent = origLabel;
                }, 2200);
            });
        });
    }
})();
</script>
</body>
</html>
