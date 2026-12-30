<?php
$t = $turno ?? [];
$em = $emitente ?? [];
$isA4 = ($formato ?? '80mm') === 'a4';
$fmt = static function ($v): string {
    return 'R$ ' . number_format((float) $v, 2, ',', '.');
};
$labels = [
    'dinheiro' => 'Dinheiro',
    'pix' => 'PIX',
    'debito' => 'Cartão Débito',
    'credito' => 'Cartão Crédito',
    'outros' => 'Outros',
    'fiado' => 'A Receber',
];
$difTotal = (float) ($t['diferenca_total'] ?? 0);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Comprovante de Caixa #<?= (int) ($t['id'] ?? 0) ?></title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: <?= $isA4 ? "'Segoe UI', Arial, sans-serif" : "'Courier New', monospace" ?>;
            background: #f1f5f9;
            margin: 0;
            padding: 16px;
            color: #0f172a;
        }
        .sheet {
            margin: 0 auto;
            width: <?= $isA4 ? 'min(760px, 100%)' : '310px' ?>;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            padding: <?= $isA4 ? '24px' : '14px' ?>;
        }
        h1 { font-size: <?= $isA4 ? '20px' : '15px' ?>; margin: 0 0 4px; text-align: center; }
        .sub { text-align: center; font-size: 12px; color: #475569; margin-bottom: 12px; }
        .line { border-top: 1px dashed #94a3b8; margin: 10px 0; }
        .row { display: flex; justify-content: space-between; font-size: 12.5px; margin: 3px 0; gap: 8px; }
        table { width: 100%; border-collapse: collapse; font-size: 12px; margin-top: 6px; }
        th, td { padding: 5px 4px; border-bottom: 1px dashed #cbd5e1; text-align: left; }
        th.num, td.num { text-align: right; font-variant-numeric: tabular-nums; }
        .badge {
            display: inline-block; padding: 4px 10px; border-radius: 999px; font-weight: 800; font-size: 12px;
            background: <?= $difTotal == 0.0 ? '#dcfce7' : ($difTotal > 0 ? '#dbeafe' : '#fee2e2') ?>;
            color: <?= $difTotal == 0.0 ? '#15803d' : ($difTotal > 0 ? '#1d4ed8' : '#b91c1c') ?>;
        }
        .actions { text-align: center; margin-top: 16px; display: flex; gap: 8px; justify-content: center; flex-wrap: wrap; }
        .btn { padding: 8px 14px; border-radius: 8px; border: 1px solid #cbd5e1; background: #0f172a; color: #fff; font-weight: 700; cursor: pointer; text-decoration: none; font-size: 13px; }
        .btn.alt { background: #ffffff; color: #0f172a; }
        @media print {
            body { background: #fff; padding: 0; }
            .sheet { border: 0; width: 100%; padding: 0; }
            .actions { display: none !important; }
        }
    </style>
</head>
<body>
    <div class="sheet">
        <h1><?= htmlspecialchars((string) ($em['nome'] ?? 'Fechamento de Caixa'), ENT_QUOTES, 'UTF-8') ?></h1>
        <div class="sub">
            Comprovante de Turno #<?= (int) ($t['id'] ?? 0) ?> • <?= strtoupper((string) ($t['status'] ?? '')) ?>
            <?php if (! empty($em['cnpj'])) : ?><br />CNPJ: <?= htmlspecialchars((string) $em['cnpj'], ENT_QUOTES, 'UTF-8') ?><?php endif; ?>
        </div>
        <div class="line"></div>
        <div class="row"><span>Operador</span><strong><?= htmlspecialchars((string) ($t['operador_nome'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></strong></div>
        <?php if (! empty($t['conta_nome'])) : ?>
            <div class="row"><span>Carteira</span><strong><?= htmlspecialchars((string) $t['conta_nome'], ENT_QUOTES, 'UTF-8') ?></strong></div>
        <?php endif; ?>
        <div class="row"><span>Abertura</span><span><?= ! empty($t['aberto_em']) ? date('d/m/Y H:i', strtotime($t['aberto_em'])) : '-' ?></span></div>
        <div class="row"><span>Fechamento</span><span><?= ! empty($t['fechado_em']) ? date('d/m/Y H:i', strtotime($t['fechado_em'])) : 'Em aberto' ?></span></div>
        <div class="row"><span>Fundo de troco</span><strong><?= $fmt($t['saldo_abertura'] ?? 0) ?></strong></div>
        <div class="row"><span>Suprimentos</span><span>+ <?= $fmt($t['total_suprimentos'] ?? 0) ?></span></div>
        <div class="row"><span>Sangrias</span><span>- <?= $fmt($t['total_sangrias'] ?? 0) ?></span></div>

        <?php if (($t['status'] ?? '') === 'fechado') : ?>
            <div class="line"></div>
            <div class="row"><span>Total Vendas</span><strong><?= $fmt($t['total_vendas_esperado'] ?? 0) ?></strong></div>
            <table>
                <thead>
                    <tr>
                        <th>Forma</th>
                        <th class="num">Esperado</th>
                        <th class="num">Contado</th>
                        <th class="num">Dif.</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($labels as $k => $lbl) :
                        $esp = (float) ($t['esperado'][$k] ?? 0);
                        $cnt = (float) ($t['contado'][$k] ?? 0);
                        $dif = (float) ($t['diferenca'][$k] ?? 0);
                        if ($k === 'fiado' && $esp == 0.0) {
                            continue;
                        }
                    ?>
                        <tr>
                            <td><?= htmlspecialchars($lbl, ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="num"><?= $fmt($esp) ?></td>
                            <td class="num"><?= $fmt($cnt) ?></td>
                            <td class="num"><?= ($dif > 0 ? '+' : '') . $fmt($dif) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <div class="line"></div>
            <div style="text-align:center;">
                <span class="badge">
                    <?= $difTotal == 0.0 ? 'CAIXA CONFERIDO: SEM DIVERGÊNCIA' : ($difTotal > 0 ? 'SOBRA: +' . $fmt($difTotal) : 'QUEBRA: ' . $fmt($difTotal)) ?>
                </span>
            </div>
        <?php endif; ?>

        <?php if (! empty($t['movimentacoes'])) : ?>
            <div class="line"></div>
            <div style="font-weight:800;font-size:12px;margin-bottom:4px;">Sangrias e Suprimentos</div>
            <?php foreach ($t['movimentacoes'] as $m) : ?>
                <div class="row" style="font-size:11.5px;">
                    <span><?= strtoupper((string) $m['tipo']) ?> — <?= htmlspecialchars((string) $m['motivo'], ENT_QUOTES, 'UTF-8') ?></span>
                    <strong><?= $fmt($m['valor']) ?></strong>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <?php if (! empty($t['observacao_fechamento'])) : ?>
            <div class="line"></div>
            <div style="font-size:11.5px;"><strong>Obs.:</strong> <?= htmlspecialchars((string) $t['observacao_fechamento'], ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <div class="line"></div>
        <div style="text-align:center;font-size:11px;color:#64748b;">Emitido em <?= date('d/m/Y H:i') ?></div>

        <div class="actions">
            <button type="button" class="btn" onclick="window.print()">Imprimir</button>
            <a class="btn alt" href="<?= site_url('tesouraria/comprovanteTurno/' . (int) ($t['id'] ?? 0) . '?formato=' . ($isA4 ? '80mm' : 'a4')) ?>">
                Formato <?= $isA4 ? '80mm' : 'A4' ?>
            </a>
        </div>
    </div>
</body>
</html>
