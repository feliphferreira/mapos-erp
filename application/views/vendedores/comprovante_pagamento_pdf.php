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
$logoDataUri = '';
if ($emit && ! empty($emit->url_logo)) {
    $rawLogo = (string) $emit->url_logo;
    $pos = strpos($rawLogo, 'assets/');
    if ($pos !== false) {
        $localPath = FCPATH . str_replace('/', DIRECTORY_SEPARATOR, substr($rawLogo, $pos));
        if (is_file($localPath) && filesize($localPath) < 1024 * 1024) {
            $ext = strtolower(pathinfo($localPath, PATHINFO_EXTENSION));
            $mime = $ext === 'png' ? 'image/png' : ($ext === 'webp' ? 'image/webp' : ($ext === 'gif' ? 'image/gif' : 'image/jpeg'));
            $bin = @file_get_contents($localPath);
            if ($bin !== false) {
                $logoDataUri = 'data:' . $mime . ';base64,' . base64_encode($bin);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <title>Comprovante #<?= (int) ($pg->id ?? 0) ?></title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; color: #0f172a; font-size: 11px; margin: 0; padding: 0; }
        .head-table { width: 100%; border-collapse: collapse; border-bottom: 2px solid #cbd5e1; padding-bottom: 10px; margin-bottom: 14px; }
        .head-table td { vertical-align: top; padding: 4px 0 10px; }
        .badge { display: inline-block; background: #e0f2fe; color: #0369a1; padding: 2px 8px; border-radius: 10px; font-size: 9px; font-weight: bold; }
        .banner { background: #f0fdf4; border: 1px solid #86efac; border-radius: 6px; padding: 12px; text-align: center; margin-bottom: 14px; }
        .banner-lbl { font-size: 9px; font-weight: bold; color: #15803d; text-transform: uppercase; }
        .banner-val { font-size: 22px; font-weight: bold; color: #15803d; margin-top: 3px; }
        .meta-table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .meta-table td { width: 50%; background: #f8fafc; border: 1px solid #cbd5e1; padding: 7px 9px; vertical-align: top; }
        .meta-lbl { font-size: 8.5px; font-weight: bold; color: #64748b; text-transform: uppercase; }
        .meta-val { font-size: 11px; font-weight: bold; color: #0f172a; margin-top: 2px; }
        .sec-title { font-size: 10px; font-weight: bold; text-transform: uppercase; color: #475569; margin: 12px 0 6px; }
        .items-table { width: 100%; border-collapse: collapse; }
        .items-table th { background: #e2e8f0; color: #334155; font-size: 9.5px; text-transform: uppercase; padding: 6px 7px; border: 1px solid #cbd5e1; text-align: left; }
        .items-table td { padding: 6px 7px; border: 1px solid #cbd5e1; vertical-align: top; font-size: 10px; }
        .num { text-align: right; white-space: nowrap; font-weight: bold; }
        .pos { color: #15803d; }
        .neg { color: #dc2626; }
        .sign-table { width: 100%; border-collapse: collapse; margin-top: 40px; }
        .sign-table td { width: 46%; text-align: center; border-top: 1px solid #334155; padding-top: 5px; font-size: 10px; color: #334155; }
        .sign-gap { width: 8%; border: 0 !important; }
        .foot { margin-top: 18px; text-align: center; font-size: 9px; color: #64748b; }
    </style>
</head>
<body>
    <table class="head-table">
        <tr>
            <td style="width: 62%;">
                <?php if ($logoDataUri !== '') : ?>
                    <img src="<?= $logoDataUri ?>" style="max-height: 44px; max-width: 130px; margin-bottom: 4px;" alt="Logo"><br>
                <?php endif; ?>
                <strong style="font-size: 13px;"><?= $esc($emit ? ($emit->nome ?? 'Empresa') : 'Empresa') ?></strong>
                <?php if ($emit && ! empty($emit->cnpj)) : ?><br><span style="color:#475569;">CNPJ: <?= $esc($emit->cnpj) ?></span><?php endif; ?>
                <?php if ($emit && ! empty($emit->telefone)) : ?><br><span style="color:#475569;">Tel.: <?= $esc($emit->telefone) ?></span><?php endif; ?>
            </td>
            <td style="width: 38%; text-align: right;">
                <span class="badge">RECIBO DE COMISSÃO</span><br>
                <strong style="font-size: 16px;">Pagamento #<?= (int) ($pg->id ?? 0) ?></strong><br>
                <span style="color:#64748b; font-size: 10px;"><?= $esc($pagoEmFmt) ?></span>
            </td>
        </tr>
    </table>

    <div class="banner">
        <div class="banner-lbl">Valor Total Pago ao Vendedor</div>
        <div class="banner-val"><?= $fmtBrl($pg->valor_pago ?? 0) ?></div>
    </div>

    <table class="meta-table">
        <tr>
            <td>
                <div class="meta-lbl">Vendedor</div>
                <div class="meta-val"><?= $esc($pg->vendedor_nome ?? '—') ?></div>
            </td>
            <td>
                <div class="meta-lbl">Forma de Pagamento</div>
                <div class="meta-val"><?= $esc($pg->forma_pgto ?? '—') ?></div>
            </td>
        </tr>
        <tr>
            <td>
                <div class="meta-lbl">Autorizado por</div>
                <div class="meta-val"><?= $esc($pg->pago_por_nome ?? '—') ?></div>
            </td>
            <td>
                <div class="meta-lbl">Data e Hora</div>
                <div class="meta-val"><?= $esc($pagoEmFmt) ?></div>
            </td>
        </tr>
        <?php if (! empty($pg->lancamentos_id) || ! empty($pg->observacoes)) : ?>
        <tr>
            <td colspan="2">
                <div class="meta-lbl">Detalhes Adicionais</div>
                <div class="meta-val">
                    <?php if (! empty($pg->lancamentos_id)) : ?>Lançamento Financeiro: Despesa #<?= (int) $pg->lancamentos_id ?><?php endif; ?>
                    <?php if (! empty($pg->lancamentos_id) && ! empty($pg->observacoes)) : ?> · <?php endif; ?>
                    <?php if (! empty($pg->observacoes)) : ?><?= $esc($pg->observacoes) ?><?php endif; ?>
                </div>
            </td>
        </tr>
        <?php endif; ?>
    </table>

    <div class="sec-title">Documentos Quitados Neste Pagamento (<?= count($itensLista) ?>)</div>
    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 18%;">Documento</th>
                <th style="width: 28%;">Cliente</th>
                <th style="width: 13%;">Data</th>
                <th style="width: 24%;">Regra</th>
                <th style="width: 17%; text-align: right;">Comissão</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($itensLista)) : ?>
                <tr><td colspan="5" style="text-align:center; color:#64748b;">Nenhum documento vinculado.</td></tr>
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
                            <?php if (! empty($it->observacao)) : ?><br><span style="font-size:8.5px; color:#64748b;"><?= $esc($it->observacao) ?></span><?php endif; ?>
                        </td>
                        <td class="num <?= $valIt < 0 ? 'neg' : 'pos' ?>"><?= $fmtBrl($valIt) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <table class="sign-table">
        <tr>
            <td>Assinatura do Responsável<br><small><?= $esc($pg->pago_por_nome ?? '') ?></small></td>
            <td class="sign-gap"></td>
            <td>Assinatura do Vendedor<br><small><?= $esc($pg->vendedor_nome ?? '') ?></small></td>
        </tr>
    </table>

    <div class="foot">Emitido em <?= date('d/m/Y H:i:s') ?></div>
</body>
</html>
