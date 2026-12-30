<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars((string) ($titulo ?? 'Lista de Peças Conferidas'), ENT_QUOTES, 'UTF-8') ?></title>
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
            letter-spacing: 0.35px;
        }
        .doc-subtitle {
            font-size: 10px;
            color: #334155;
            margin-top: 2px;
            font-weight: bold;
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
            padding: 5px 8px;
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
            padding: 5.5px 7px;
            border: 1px solid #cbd5e1;
            text-align: center;
            vertical-align: middle;
            font-size: 10px;
        }
        table.pdf-table tbody tr:nth-child(even) {
            background-color: #f8fafc;
        }
        .qtd-cell {
            font-weight: bold;
            font-size: 11px;
            color: #0f172a;
        }
        .money-cell {
            white-space: nowrap;
            font-weight: bold;
            color: #0f172a;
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
    $dec = static function ($v) {
        return html_entity_decode(trim((string) $v), ENT_QUOTES, 'UTF-8');
    };

    $colsAtivas = is_array($colunas ?? null) ? $colunas : [];
    $hasCol = static function ($key) use ($colsAtivas) {
        return in_array($key, $colsAtivas, true);
    };

    $tituloDoc = $dec($titulo ?? 'Lista de Peças Conferidas');
    if ($tituloDoc === '') {
        $tituloDoc = 'Lista de Peças Conferidas';
    }
    $subtituloDoc = $dec($subtitulo ?? '');
    $exibirFiltros = ! empty($mostrar_filtros);
    $exibirTotais = ! isset($mostrar_totais) || ! empty($mostrar_totais);

    $f = $filtros ?? [];
    $catFiltro = trim((string) ($f['categoria'] ?? ''));
    if ($catFiltro === '') {
        $catLabel = 'Todas';
    } elseif ($catFiltro === '__sem_categoria__') {
        $catLabel = 'Sem categoria';
    } else {
        $catLabel = $dec($catFiltro);
    }

    $ordemLabels = [
        'conferido_desc' => 'Mais recentes',
        'conferido_asc' => 'Mais antigos',
        'descricao_asc' => 'Descrição (A-Z)',
        'descricao_desc' => 'Descrição (Z-A)',
        'categoria_asc' => 'Categoria (A-Z)',
    ];
    $ordLabel = $ordemLabels[$f['ordem'] ?? 'conferido_desc'] ?? 'Mais recentes';

    $lista = is_array($itens ?? null) ? $itens : [];
    $totalPecas = 0;
    $totalCusto = 0.0;
    $totalVenda = 0.0;

    $mostrarTotalCusto = $hasCol('custo') || $hasCol('subtotal_custo');
    $mostrarTotalVenda = $hasCol('venda') || $hasCol('subtotal_venda');
?>

<div class="header-box">
    <table class="header-table">
        <tr>
            <td style="width: 56%;">
                <table style="border-collapse:collapse;">
                    <tr>
                        <?php if (! empty($emitente) && ! empty($emitente->url_logo) && function_exists('convertUrlToUploadsPath') && file_exists(convertUrlToUploadsPath($emitente->url_logo))) : ?>
                            <td style="padding-right: 10px;">
                                <img class="logo-img" src="<?= convertUrlToUploadsPath($emitente->url_logo) ?>" alt="<?= htmlspecialchars($dec($emitente->nome ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                            </td>
                        <?php endif; ?>
                        <td>
                            <div class="empresa-nome">
                                <?= ! empty($emitente->nome) ? htmlspecialchars($dec($emitente->nome), ENT_QUOTES, 'UTF-8') : htmlspecialchars($dec($app_name ?? 'Map-OS'), ENT_QUOTES, 'UTF-8') ?>
                            </div>
                            <?php if (! empty($emitente)) : ?>
                                <div class="empresa-sub">
                                    <?php if (! empty($emitente->cnpj)) : ?>CNPJ: <?= htmlspecialchars($dec($emitente->cnpj), ENT_QUOTES, 'UTF-8') ?> <?php endif; ?>
                                    <?php if (! empty($emitente->telefone)) : ?> • Tel: <?= htmlspecialchars($dec($emitente->telefone), ENT_QUOTES, 'UTF-8') ?><?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </td>
                    </tr>
                </table>
            </td>
            <td class="doc-title" style="width: 44%;">
                <h1><?= htmlspecialchars($tituloDoc, ENT_QUOTES, 'UTF-8') ?></h1>
                <?php if ($subtituloDoc !== '') : ?>
                    <div class="doc-subtitle"><?= htmlspecialchars($subtituloDoc, ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>
                <div class="doc-date">
                    Emitido em <?= date('d/m/Y H:i') ?>
                </div>
            </td>
        </tr>
    </table>
</div>

<?php if ($exibirFiltros) : ?>
    <div class="filtros-bar">
        <strong>Categoria:</strong> <?= htmlspecialchars($catLabel, ENT_QUOTES, 'UTF-8') ?>
        &nbsp;&nbsp;|&nbsp;&nbsp;<strong>Ordem:</strong> <?= htmlspecialchars($ordLabel, ENT_QUOTES, 'UTF-8') ?>
        <?php if (! empty($f['fornecedor'])) : ?>
            &nbsp;&nbsp;|&nbsp;&nbsp;<strong>Fornecedor/Obs.:</strong> "<?= htmlspecialchars($dec($f['fornecedor']), ENT_QUOTES, 'UTF-8') ?>"
        <?php endif; ?>
        <?php if (! empty($f['data_inicio']) || ! empty($f['data_fim'])) : ?>
            &nbsp;&nbsp;|&nbsp;&nbsp;<strong>Período:</strong>
            <?= ! empty($f['data_inicio']) ? date('d/m/Y', strtotime($f['data_inicio'])) : 'Início' ?>
            até
            <?= ! empty($f['data_fim']) ? date('d/m/Y', strtotime($f['data_fim'])) : 'Hoje' ?>
        <?php endif; ?>
        <?php if (! empty($f['pesquisa'])) : ?>
            &nbsp;&nbsp;|&nbsp;&nbsp;<strong>Busca:</strong> "<?= htmlspecialchars($dec($f['pesquisa']), ENT_QUOTES, 'UTF-8') ?>"
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php if (empty($lista)) : ?>
    <div class="empty-msg">Nenhuma peça conferida encontrada para os filtros selecionados.</div>
<?php else : ?>
    <table class="pdf-table">
        <thead>
            <tr>
                <?php if ($hasCol('codigo')) : ?><th style="width: 46px;">Cód.</th><?php endif; ?>
                <?php if ($hasCol('codbar')) : ?><th style="width: 90px;">Cód. Barras</th><?php endif; ?>
                <th class="left">Descrição</th>
                <?php if ($hasCol('categoria')) : ?><th class="left" style="width: 82px;">Categoria</th><?php endif; ?>
                <?php if ($hasCol('marca')) : ?><th class="left" style="width: 88px;">Marca</th><?php endif; ?>
                <?php if ($hasCol('quantidade')) : ?><th style="width: 48px;">Qtd.</th><?php endif; ?>
                <?php if ($hasCol('estoque')) : ?><th style="width: 72px;">Estoque</th><?php endif; ?>
                <?php if ($hasCol('custo')) : ?><th class="right" style="width: 74px;">Custo</th><?php endif; ?>
                <?php if ($hasCol('subtotal_custo')) : ?><th class="right" style="width: 82px;">Subt. Custo</th><?php endif; ?>
                <?php if ($hasCol('lucro')) : ?><th style="width: 74px;">Lucro</th><?php endif; ?>
                <?php if ($hasCol('venda')) : ?><th class="right" style="width: 74px;">Venda</th><?php endif; ?>
                <?php if ($hasCol('subtotal_venda')) : ?><th class="right" style="width: 82px;">Subt. Venda</th><?php endif; ?>
                <?php if ($hasCol('fornecedor')) : ?><th class="left">Fornecedor / Obs.</th><?php endif; ?>
                <?php if ($hasCol('data')) : ?><th style="width: 86px;">Conferido em</th><?php endif; ?>
                <?php if ($hasCol('usuario')) : ?><th class="left" style="width: 84px;">Responsável</th><?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($lista as $item) :
                $qtd = max(1, (int) ($item->quantidade_comprada ?? 1));
                $custo = round((float) ($item->preco_compra ?? 0), 2);
                $venda = round((float) ($item->preco_venda ?? 0), 2);
                $subCusto = round($qtd * $custo, 2);
                $subVenda = round($qtd * $venda, 2);
                $totalPecas += $qtd;
                $totalCusto += $subCusto;
                $totalVenda += $subVenda;

                $marcaTxt = $dec($item->variacao_nome ?? '');
                if ($marcaTxt === '') {
                    $marcaTxt = $dec($item->nova_variacao_nome ?? '');
                }
                $lucroPct = number_format((float) ($item->lucro_percent ?? 0), 2, ',', '.');
                $lucroTipo = (($item->tipo_lucro ?? 'markup') === 'margemLucro') ? 'Margem' : 'Markup';
                $dataConf = ! empty($item->conferido_em)
                    ? date('d/m/Y H:i', strtotime($item->conferido_em))
                    : (! empty($item->created_at) ? date('d/m/Y H:i', strtotime($item->created_at)) : '—');
                $estAnt = (int) ($item->estoque_anterior ?? 0);
                $estNovo = (int) ($item->estoque_novo_calc ?? $item->estoque_novo ?? 0);
                ?>
                <tr>
                    <?php if ($hasCol('codigo')) : ?>
                        <td>#<?= (int) ($item->produtos_id ?? 0) ?></td>
                    <?php endif; ?>
                    <?php if ($hasCol('codbar')) : ?>
                        <td><?= htmlspecialchars($dec($item->codDeBarra ?? '') ?: '—', ENT_QUOTES, 'UTF-8') ?></td>
                    <?php endif; ?>
                    <td class="left"><?= htmlspecialchars($dec($item->descricao ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <?php if ($hasCol('categoria')) : ?>
                        <td class="left"><?= htmlspecialchars($dec($item->categoria ?? '') ?: '—', ENT_QUOTES, 'UTF-8') ?></td>
                    <?php endif; ?>
                    <?php if ($hasCol('marca')) : ?>
                        <td class="left"><?= htmlspecialchars($marcaTxt !== '' ? $marcaTxt : '—', ENT_QUOTES, 'UTF-8') ?></td>
                    <?php endif; ?>
                    <?php if ($hasCol('quantidade')) : ?>
                        <td class="qtd-cell"><?= $qtd ?></td>
                    <?php endif; ?>
                    <?php if ($hasCol('estoque')) : ?>
                        <td><?= $estAnt ?> &rarr; <?= $estNovo ?></td>
                    <?php endif; ?>
                    <?php if ($hasCol('custo')) : ?>
                        <td class="right money-cell">R$ <?= number_format($custo, 2, ',', '.') ?></td>
                    <?php endif; ?>
                    <?php if ($hasCol('subtotal_custo')) : ?>
                        <td class="right money-cell">R$ <?= number_format($subCusto, 2, ',', '.') ?></td>
                    <?php endif; ?>
                    <?php if ($hasCol('lucro')) : ?>
                        <td><?= $lucroPct ?>% <span style="font-size:8.5px;color:#475569;">(<?= $lucroTipo ?>)</span></td>
                    <?php endif; ?>
                    <?php if ($hasCol('venda')) : ?>
                        <td class="right money-cell">R$ <?= number_format($venda, 2, ',', '.') ?></td>
                    <?php endif; ?>
                    <?php if ($hasCol('subtotal_venda')) : ?>
                        <td class="right money-cell">R$ <?= number_format($subVenda, 2, ',', '.') ?></td>
                    <?php endif; ?>
                    <?php if ($hasCol('fornecedor')) : ?>
                        <td class="left"><?= htmlspecialchars($dec($item->fornecedor_obs ?? '') ?: '—', ENT_QUOTES, 'UTF-8') ?></td>
                    <?php endif; ?>
                    <?php if ($hasCol('data')) : ?>
                        <td><?= htmlspecialchars($dataConf, ENT_QUOTES, 'UTF-8') ?></td>
                    <?php endif; ?>
                    <?php if ($hasCol('usuario')) : ?>
                        <td class="left"><?= htmlspecialchars($dec($item->usuario_conferencia ?? '') ?: '—', ENT_QUOTES, 'UTF-8') ?></td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <?php if ($exibirTotais) : ?>
        <table class="resumo-footer">
            <tr>
                <td>Total de Itens: <?= count($lista) ?></td>
                <td style="text-align: <?= ($mostrarTotalCusto || $mostrarTotalVenda) ? 'center' : 'right' ?>;">Total de Peças: <?= $totalPecas ?></td>
                <?php if ($mostrarTotalCusto) : ?>
                    <td style="text-align: <?= $mostrarTotalVenda ? 'center' : 'right' ?>;">Total Custo: R$ <?= number_format($totalCusto, 2, ',', '.') ?></td>
                <?php endif; ?>
                <?php if ($mostrarTotalVenda) : ?>
                    <td style="text-align: right;">Total Venda: R$ <?= number_format($totalVenda, 2, ',', '.') ?></td>
                <?php endif; ?>
            </tr>
        </table>
    <?php endif; ?>
<?php endif; ?>
</body>
</html>
