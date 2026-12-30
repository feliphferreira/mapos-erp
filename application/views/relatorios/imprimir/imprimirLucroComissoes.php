<?php
$res = $relatorio['resumo'] ?? [];
$porVendedor = $relatorio['por_vendedor'] ?? [];
$itens = $relatorio['itens'] ?? [];
$avarias = $relatorio['avarias'] ?? [];
$fmtBrl = static fn ($v) => 'R$ ' . number_format((float) $v, 2, ',', '.');
$fmtPct = static fn ($v) => number_format((float) $v, 1, ',', '.') . '%';
$fmtQtd = static fn ($v) => (floor((float) $v) == (float) $v) ? (string) (int) $v : rtrim(rtrim(number_format((float) $v, 2, ',', '.'), '0'), ',');
$esc = static fn ($v) => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
$metasAtivoPdf = ! empty($metasAtivo);
$abaterLucroPdf = isset($abaterLucroComissao) ? ! empty($abaterLucroComissao) : ! empty($res['abater_lucro_comissao']);
?>
<!DOCTYPE html>
<html>
<head>
    <title><?= $esc($title ?? 'Relatório de Lucro e Comissões') ?></title>
    <meta charset="UTF-8" />
    <style>
        body { font-family: Arial, sans-serif; font-size: 9.5px; color: #1e293b; margin: 0; padding: 8px; }
        h4 { margin: 8px 0 4px; font-size: 12px; color: #0f172a; border-bottom: 1px solid #cbd5e1; padding-bottom: 3px; }
        .sub { font-size: 9.5px; color: #475569; margin-bottom: 8px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        th, td { border: 1px solid #cbd5e1; padding: 4px 5px; text-align: left; }
        th { background: #f1f5f9; font-size: 8.5px; text-transform: uppercase; color: #334155; }
        .num { text-align: right; white-space: nowrap; }
        .pos { color: #15803d; font-weight: bold; }
        .neg { color: #b91c1c; font-weight: bold; }
        .kpi-tbl td { text-align: center; background: #f8fafc; padding: 6px; }
        .kpi-tbl strong { display: block; font-size: 11px; margin-top: 2px; }
    </style>
</head>
<body>
    <?= $topo ?? '' ?>
    <div style="text-align:center; margin-top:6px;">
        <h4 style="border:none; font-size:14px; margin:0;"><?= $esc($title ?? 'Relatório de Lucro & Comissões') ?></h4>
        <div class="sub">
            Período: <strong><?= date('d/m/Y', strtotime((string) ($filtros['dataInicial'] ?? date('Y-m-01')))) ?></strong>
            a <strong><?= date('d/m/Y', strtotime((string) ($filtros['dataFinal'] ?? date('Y-m-d')))) ?></strong>
            · Emitido em <?= date('d/m/Y H:i') ?>
        </div>
    </div>

    <table class="kpi-tbl">
        <tr>
            <td>Faturamento Líquido<strong><?= $fmtBrl($res['faturamento_liquido'] ?? 0) ?></strong></td>
            <td>Custo Total<strong><?= $fmtBrl($res['custo_total'] ?? 0) ?> (<?= $fmtPct($res['custo_pct'] ?? 0) ?>)</strong></td>
            <td>Lucro dos Itens<strong class="pos"><?= $fmtBrl($res['lucro_itens'] ?? 0) ?> (<?= $fmtPct($res['margem_itens_pct'] ?? 0) ?>)</strong></td>
            <td>Descontos<strong><?= $fmtBrl($res['descontos_total'] ?? 0) ?> (<?= $fmtPct($res['desconto_pct'] ?? 0) ?>)</strong></td>
            <td>Avarias<strong class="neg"><?= $fmtBrl($res['avarias_total'] ?? 0) ?></strong></td>
            <td>Comissão Devida<strong class="pos"><?= $fmtBrl($res['comissao_total'] ?? 0) ?></strong></td>
            <td>Lucro Líq. Loja<strong><?= $fmtBrl($res['lucro_liquido_loja'] ?? 0) ?> (<?= $fmtPct($res['margem_final_pct'] ?? 0) ?>)</strong></td>
        </tr>
    </table>

    <h4>Resumo por Vendedor</h4>
    <table>
        <thead>
            <tr>
                <th>Vendedor</th>
                <th>Regra</th>
                <th class="num">Docs</th>
                <th class="num">Itens</th>
                <th class="num">Faturamento Líq.</th>
                <th class="num">Custo</th>
                <th class="num">Lucro Itens</th>
                <th class="num">Margem</th>
                <th class="num">Descontos</th>
                <th class="num">Avarias</th>
                <th class="num">Comissão Devida</th>
                <th class="num">Lucro Líq.</th>
                <?php if ($metasAtivoPdf) : ?><th class="num">Meta</th><?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($porVendedor)) : ?>
                <tr><td colspan="<?= $metasAtivoPdf ? 13 : 12 ?>" style="text-align:center;">Nenhum movimento no período.</td></tr>
            <?php else : ?>
                <?php foreach ($porVendedor as $pv) : ?>
                    <tr>
                        <td><?= $esc($pv['nome']) ?></td>
                        <td><?= $esc($pv['regra']) ?></td>
                        <td class="num"><?= (int) $pv['qtd_docs'] ?></td>
                        <td class="num"><?= (int) $pv['qtd_itens'] ?></td>
                        <td class="num"><?= $fmtBrl($pv['faturamento_liquido']) ?></td>
                        <td class="num"><?= $fmtBrl($pv['custo_total']) ?></td>
                        <td class="num <?= $pv['lucro_itens'] >= 0 ? 'pos' : 'neg' ?>"><?= $fmtBrl($pv['lucro_itens']) ?></td>
                        <td class="num"><?= $fmtPct($pv['margem_pct']) ?></td>
                        <td class="num"><?= $fmtBrl($pv['descontos']) ?></td>
                        <td class="num"><?= $fmtBrl($pv['avarias_total']) ?></td>
                        <td class="num pos"><?= $fmtBrl($pv['comissao_devida']) ?></td>
                        <td class="num <?= ((float) ($pv['lucro_liquido_loja'] ?? 0)) >= 0 ? 'pos' : 'neg' ?>"><?= $fmtBrl($pv['lucro_liquido_loja'] ?? 0) ?></td>
                        <?php if ($metasAtivoPdf) : ?>
                            <td class="num"><?= (float) ($pv['meta_valor'] ?? 0) > 0 ? ($fmtPct($pv['meta_pct'] ?? 0) . ' de ' . $fmtBrl($pv['meta_valor'])) : '—' ?></td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <h4>Itens Detalhados (<?= count($itens) ?>)</h4>
    <table>
        <thead>
            <tr>
                <th>Data</th>
                <th>Doc.</th>
                <th>Vendedor</th>
                <th>Tipo</th>
                <th>Item</th>
                <th class="num">Qtd</th>
                <th class="num">Líquido</th>
                <th class="num">Desc.</th>
                <th class="num">Custo</th>
                <th class="num">Lucro</th>
                <th class="num">Margem</th>
                <th class="num">Comissão</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($itens)) : ?>
                <tr><td colspan="12" style="text-align:center;">Nenhum item no período.</td></tr>
            <?php else : ?>
                <?php foreach ($itens as $it) : ?>
                    <tr>
                        <td><?= $it['data'] !== '' ? date('d/m/Y', strtotime($it['data'])) : '—' ?></td>
                        <td><?= $esc($it['doc_label']) ?></td>
                        <td><?= $esc($it['vendedor_nome']) ?></td>
                        <td><?= $it['tipo_item'] === 'servico' ? 'Serviço' : 'Produto' ?></td>
                        <td><?= $esc($it['item']) ?></td>
                        <td class="num"><?= $fmtQtd($it['quantidade']) ?></td>
                        <td class="num"><?= $fmtBrl($it['liquido']) ?></td>
                        <td class="num"><?= $fmtBrl($it['desconto']) ?></td>
                        <td class="num"><?= $fmtBrl($it['custo']) ?></td>
                        <td class="num <?= $it['lucro'] >= 0 ? 'pos' : 'neg' ?>"><?= $fmtBrl($it['lucro']) ?></td>
                        <td class="num"><?= $fmtPct($it['margem_pct']) ?></td>
                        <td class="num pos"><?= $fmtBrl($it['comissao']) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <?php if (! empty($avarias)) : ?>
        <h4>Avarias no Período (<?= count($avarias) ?>)</h4>
        <table>
            <thead>
                <tr>
                    <th>Data</th>
                    <th>Doc.</th>
                    <th>Vendedor</th>
                    <th>Produto</th>
                    <th class="num">Qtd</th>
                    <th>Motivo</th>
                    <th class="num">Custo Perda</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($avarias as $av) : ?>
                    <tr>
                        <td><?= $av['data'] !== '' ? date('d/m/Y', strtotime($av['data'])) : '—' ?></td>
                        <td><?= $esc($av['doc_label']) ?></td>
                        <td><?= $esc($av['vendedor_nome']) ?></td>
                        <td><?= $esc($av['produto']) ?></td>
                        <td class="num"><?= $fmtQtd($av['quantidade']) ?></td>
                        <td><?= $esc(ucfirst($av['motivo'])) ?></td>
                        <td class="num neg"><?= $fmtBrl($av['custo_total']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</body>
</html>
