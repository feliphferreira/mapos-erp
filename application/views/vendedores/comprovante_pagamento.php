<?php
$pg = $pagamento ?? null;
$itensLista = is_array($itens ?? null) ? $itens : [];
$emit = $emitente ?? null;
$esc = static function ($v): string {
    return htmlspecialchars(html_entity_decode((string) ($v ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'), ENT_QUOTES, 'UTF-8');
};
$fmtBrl = static function ($v): string {
    $n = (float) $v;
    return ($n < -0.004 ? '- ' : '') . 'R$ ' . number_format(abs($n), 2, ',', '.');
};
$pagoEmFmt = ($pg && ! empty($pg->pago_em)) ? date('d/m/Y H:i:s', strtotime((string) $pg->pago_em)) : '—';
$logoSrc = '';
if ($emit && ! empty($emit->url_logo)) {
    $rawLogo = (string) $emit->url_logo;
    $logoFile = '';
    $pos = strpos($rawLogo, 'assets/');
    if ($pos !== false) {
        $logoFile = FCPATH . str_replace('/', DIRECTORY_SEPARATOR, substr($rawLogo, $pos));
    }
    if ($logoFile !== '' && is_file($logoFile)) {
        $logoSrc = base_url(substr($rawLogo, $pos));
    } else {
        $logoSrc = $rawLogo;
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Comprovante #<?= (int) ($pg->id ?? 0) ?> — Carteira do Vendedor</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 18px 12px 32px;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
            background: #f1f5f9;
            color: #0f172a;
            line-height: 1.45;
        }
        .cp-actions {
            max-width: 780px;
            margin: 0 auto 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 8px;
        }
        .cp-actions-group {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
        }
        .cp-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            height: 36px;
            padding: 0 14px;
            border-radius: 8px;
            border: 1px solid transparent;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            white-space: nowrap;
        }
        .cp-btn-back { background: #ffffff; color: #334155; border-color: #cbd5e1; }
        .cp-btn-print { background: #2D335B; color: #ffffff; }
        .cp-btn-pdf { background: #dc2626; color: #ffffff; }
        .cp-btn-zap { background: #16a34a; color: #ffffff; }
        .cp-sheet {
            max-width: 780px;
            margin: 0 auto;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 12px;
            padding: 26px 28px;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.08);
        }
        .cp-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 16px;
            padding-bottom: 16px;
            border-bottom: 2px solid #e2e8f0;
            flex-wrap: wrap;
        }
        .cp-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
        }
        .cp-brand img {
            max-height: 52px;
            max-width: 140px;
            object-fit: contain;
        }
        .cp-brand-info strong {
            display: block;
            font-size: 16px;
            color: #0f172a;
        }
        .cp-brand-info small {
            display: block;
            font-size: 12px;
            color: #475569;
        }
        .cp-doc-id {
            text-align: right;
        }
        .cp-doc-id .cp-tag {
            display: inline-block;
            background: #e0f2fe;
            color: #0369a1;
            border: 1px solid #bae6fd;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }
        .cp-doc-id h1 {
            margin: 6px 0 2px;
            font-size: 20px;
            font-weight: 800;
        }
        .cp-doc-id small {
            color: #64748b;
            font-size: 12px;
        }
        .cp-amount-banner {
            margin: 18px 0;
            padding: 16px;
            border-radius: 10px;
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            text-align: center;
        }
        .cp-amount-banner small {
            display: block;
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            color: #15803d;
            letter-spacing: 0.05em;
        }
        .cp-amount-banner strong {
            display: block;
            font-size: 28px;
            font-weight: 800;
            color: #15803d;
            margin-top: 2px;
        }
        .cp-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
            margin-bottom: 18px;
        }
        .cp-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 9px 12px;
            min-width: 0;
        }
        .cp-box.is-full { grid-column: 1 / -1; }
        .cp-box small {
            display: block;
            font-size: 10.5px;
            font-weight: 700;
            text-transform: uppercase;
            color: #64748b;
        }
        .cp-box strong {
            display: block;
            font-size: 13.5px;
            color: #0f172a;
            margin-top: 2px;
            word-break: break-word;
        }
        .cp-sec-title {
            font-size: 12px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #475569;
            margin: 18px 0 8px;
        }
        .cp-table-wrap {
            width: 100%;
            overflow-x: auto;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12.5px;
        }
        th, td {
            padding: 8px 10px;
            border-bottom: 1px solid #e2e8f0;
            text-align: left;
            vertical-align: top;
        }
        th {
            background: #f8fafc;
            font-size: 11px;
            text-transform: uppercase;
            color: #475569;
            font-weight: 800;
        }
        tr:last-child td { border-bottom: 0; }
        .num { text-align: right; white-space: nowrap; font-weight: 700; }
        .neg { color: #dc2626; }
        .pos { color: #15803d; }
        .cp-sign {
            margin-top: 34px;
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 28px;
        }
        .cp-sign-line {
            border-top: 1px solid #334155;
            padding-top: 6px;
            text-align: center;
            font-size: 12px;
            color: #334155;
        }
        .cp-foot {
            margin-top: 20px;
            font-size: 11px;
            color: #64748b;
            text-align: center;
        }
        @media (max-width: 600px) {
            body { padding: 10px 8px 24px; }
            .cp-sheet { padding: 16px 14px; }
            .cp-doc-id { text-align: left; }
            .cp-grid, .cp-sign { grid-template-columns: minmax(0, 1fr); gap: 10px; }
            .cp-actions { flex-direction: column; align-items: stretch; }
            .cp-actions-group { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 6px; }
            .cp-btn { padding: 0 8px; font-size: 12px; }
        }
        @media print {
            body { background: #ffffff; padding: 0; }
            .cp-actions { display: none !important; }
            .cp-sheet { border: 0; box-shadow: none; padding: 0; max-width: 100%; }
        }
    </style>
</head>
<body>
    <div class="cp-actions">
        <a href="<?= $esc($voltar_url ?? site_url('vendedores')) ?>" class="cp-btn cp-btn-back">Voltar</a>
        <div class="cp-actions-group">
            <button type="button" class="cp-btn cp-btn-print" onclick="window.print()">Imprimir</button>
            <a href="<?= $esc($pdf_url ?? '#') ?>" class="cp-btn cp-btn-pdf" target="_blank" rel="noopener">Baixar PDF</a>
            <a href="<?= $esc($whatsapp_url ?? '#') ?>" class="cp-btn cp-btn-zap" target="_blank" rel="noopener">WhatsApp</a>
        </div>
    </div>

    <div class="cp-sheet">
        <div class="cp-head">
            <div class="cp-brand">
                <?php if ($logoSrc !== '') : ?>
                    <img src="<?= $esc($logoSrc) ?>" alt="Logo" onerror="this.style.display='none'">
                <?php endif; ?>
                <div class="cp-brand-info">
                    <strong><?= $esc($emit ? ($emit->nome ?? 'Empresa') : 'Empresa') ?></strong>
                    <?php if ($emit && ! empty($emit->cnpj)) : ?>
                        <small>CNPJ: <?= $esc($emit->cnpj) ?></small>
                    <?php endif; ?>
                    <?php if ($emit && ! empty($emit->telefone)) : ?>
                        <small>Tel.: <?= $esc($emit->telefone) ?></small>
                    <?php endif; ?>
                </div>
            </div>
            <div class="cp-doc-id">
                <span class="cp-tag">Recibo de Comissão</span>
                <h1>Pagamento #<?= (int) ($pg->id ?? 0) ?></h1>
                <small><?= $esc($pagoEmFmt) ?></small>
            </div>
        </div>

        <div class="cp-amount-banner">
            <small>Valor Total Pago ao Vendedor</small>
            <strong><?= $fmtBrl($pg->valor_pago ?? 0) ?></strong>
        </div>

        <div class="cp-grid">
            <div class="cp-box">
                <small>Vendedor</small>
                <strong><?= $esc($pg->vendedor_nome ?? '—') ?></strong>
            </div>
            <div class="cp-box">
                <small>Forma de Pagamento</small>
                <strong><?= $esc($pg->forma_pgto ?? '—') ?></strong>
            </div>
            <div class="cp-box">
                <small>Autorizado por</small>
                <strong><?= $esc($pg->pago_por_nome ?? '—') ?></strong>
            </div>
            <div class="cp-box">
                <small>Data e Hora</small>
                <strong><?= $esc($pagoEmFmt) ?></strong>
            </div>
            <?php if (! empty($pg->lancamentos_id)) : ?>
                <div class="cp-box">
                    <small>Lançamento Financeiro</small>
                    <strong>Despesa #<?= (int) $pg->lancamentos_id ?></strong>
                </div>
            <?php endif; ?>
            <?php if (! empty($pg->observacoes)) : ?>
                <div class="cp-box<?= empty($pg->lancamentos_id) ? ' is-full' : '' ?>">
                    <small>Observações</small>
                    <strong><?= $esc($pg->observacoes) ?></strong>
                </div>
            <?php endif; ?>
        </div>

        <div class="cp-sec-title">Documentos Quitados Neste Pagamento (<?= count($itensLista) ?>)</div>
        <div class="cp-table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Documento</th>
                        <th>Cliente</th>
                        <th>Data</th>
                        <th>Regra</th>
                        <th class="num">Comissão</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($itensLista)) : ?>
                        <tr><td colspan="5" style="text-align:center; padding:16px; color:#64748b;">Nenhum documento vinculado.</td></tr>
                    <?php else : ?>
                        <?php foreach ($itensLista as $it) : ?>
                            <?php
                            $isOs = ((string) $it->origem === 'os');
                            $isEst = ((string) ($it->tipo_movimento ?? 'comissao') === 'estorno');
                            $dtDoc = ! empty($it->data_documento) && $it->data_documento !== '0000-00-00' ? date('d/m/Y', strtotime((string) $it->data_documento)) : '—';
                            $valIt = (float) ($it->valor_comissao ?? 0);
                            ?>
                            <tr>
                                <td><strong><?= $isOs ? 'O.S.' : 'Venda' ?> #<?= (int) $it->doc_id ?></strong><?= $isEst ? ' <span class="neg">[Estorno]</span>' : '' ?></td>
                                <td><?= $esc($it->cliente_nome ?: 'Consumidor Final') ?></td>
                                <td><?= $esc($dtDoc) ?></td>
                                <td>
                                    <?= $esc($it->regra_resumo ?: '—') ?>
                                    <?php if (! empty($it->observacao)) : ?>
                                        <div style="font-size:11px; color:#64748b;"><?= $esc($it->observacao) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="num <?= $valIt < 0 ? 'neg' : 'pos' ?>"><?= $fmtBrl($valIt) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="cp-sign">
            <div class="cp-sign-line">Assinatura do Responsável<br><small><?= $esc($pg->pago_por_nome ?? '') ?></small></div>
            <div class="cp-sign-line">Assinatura do Vendedor<br><small><?= $esc($pg->vendedor_nome ?? '') ?></small></div>
        </div>

        <div class="cp-foot">Emitido em <?= date('d/m/Y H:i:s') ?></div>
    </div>
</body>
</html>
