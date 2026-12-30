<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars((string) ($titulo ?? 'Lista de Produtos'), ENT_QUOTES, 'UTF-8') ?></title>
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
        .desc-sub {
            margin-top: 2px;
            font-size: 8.8px;
            color: #475569;
            line-height: 1.3;
        }
        .qtd-cell {
            font-weight: bold;
            font-size: 10.5px;
            color: #0f172a;
        }
        .money-cell {
            white-space: nowrap;
            font-weight: bold;
            color: #0f172a;
        }
        .status-inativo {
            color: #dc2626;
            font-weight: bold;
        }
        .status-ativo {
            color: #15803d;
            font-weight: bold;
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

    $tituloDoc = $dec($titulo ?? 'Lista de Produtos');
    if ($tituloDoc === '') {
        $tituloDoc = 'Lista de Produtos';
    }
    $subtituloDoc = $dec($subtitulo ?? '');
    $expandirVars = ! isset($expandir_variacoes) || ! empty($expandir_variacoes);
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

    $statusLabels = [
        'ativos' => 'Somente Ativos',
        'inativos' => 'Somente Inativos',
        'todos' => 'Ativos e Inativos',
    ];
    $statusLabel = $statusLabels[$f['status'] ?? 'ativos'] ?? 'Somente Ativos';

    $estoqueLabels = [
        'todos' => 'Todos',
        'com_estoque' => 'Com Estoque',
        'sem_estoque' => 'Sem Estoque (<= 0)',
        'abaixo_minimo' => 'Abaixo do Mínimo',
        'sempre_estoque' => 'Sempre em Estoque',
    ];
    $estoqueLabel = $estoqueLabels[$f['estoque'] ?? 'todos'] ?? 'Todos';

    $ordemLabels = [
        'descricao_asc' => 'Descrição (A-Z)',
        'descricao_desc' => 'Descrição (Z-A)',
        'id_desc' => 'Mais recentes (#ID)',
        'id_asc' => 'Mais antigos (#ID)',
        'categoria_asc' => 'Categoria (A-Z)',
        'menor_estoque' => 'Menor Estoque',
        'maior_estoque' => 'Maior Estoque',
        'menor_preco' => 'Menor Preço Venda',
        'maior_preco' => 'Maior Preço Venda',
    ];
    $ordLabel = $ordemLabels[$f['ordem'] ?? 'descricao_asc'] ?? 'Descrição (A-Z)';

    $fmtFaixa = static function (array $vals) {
        if (empty($vals)) {
            return 'R$ 0,00';
        }
        $min = min($vals);
        $max = max($vals);
        if (abs($max - $min) < 0.01) {
            return 'R$ ' . number_format($min, 2, ',', '.');
        }
        return 'R$ ' . number_format($min, 2, ',', '.') . ' – ' . number_format($max, 2, ',', '.');
    };

    $listaProdutos = is_array($itens ?? null) ? $itens : [];
    $linhasPdf = [];
    $totalProdutos = count($listaProdutos);
    $totalUnidadesEstoque = 0;
    $totalCustoEstoque = 0.0;
    $totalVendaEstoque = 0.0;

    foreach ($listaProdutos as $item) {
        $vars = (! empty($item->tem_variacoes) && ! empty($item->variacoes)) ? $item->variacoes : [];
        $prodAtivo = ! isset($item->ativo) || (int) $item->ativo === 1;
        $prodEstMin = (int) ($item->estoqueMinimo ?? 0);
        $descBase = $dec($item->descricao ?? '');
        $descDet = $dec(strip_tags((string) ($item->descricao_detalhada ?? '')));
        $catTxt = $dec($item->categoria ?? '');
        $unidTxt = $dec($item->unidade ?? '');

        if ($expandirVars && ! empty($vars)) {
            foreach ($vars as $v) {
                $ctrl = ! isset($v->controla_estoque) || (int) $v->controla_estoque === 1;
                $est = $ctrl ? (int) ($v->estoque ?? 0) : 0;
                $estContado = $ctrl ? max(0, $est) : 0;
                $custo = ($v->precoCompra !== null && $v->precoCompra !== '')
                    ? round((float) $v->precoCompra, 2)
                    : round((float) ($item->precoCompra ?? 0), 2);
                $venda = round((float) ($v->precoVenda ?? 0), 2);
                $subCusto = $ctrl ? round($estContado * $custo, 2) : 0.0;
                $subVenda = $ctrl ? round($estContado * $venda, 2) : 0.0;
                $lucroStr = ($custo > 0 && $venda > 0)
                    ? number_format((($venda / $custo) - 1) * 100, 2, ',', '.') . '%'
                    : '—';

                $totalUnidadesEstoque += $estContado;
                $totalCustoEstoque += $subCusto;
                $totalVendaEstoque += $subVenda;

                $linhasPdf[] = [
                    'codigo' => (int) $item->idProdutos,
                    'codbar' => $dec($item->codDeBarra ?? ''),
                    'descricao' => $descBase,
                    'descricao_detalhada' => $descDet,
                    'categoria' => $catTxt,
                    'marca' => $dec($v->nome ?? ''),
                    'unidade' => $unidTxt,
                    'controla_estoque' => $ctrl,
                    'estoque' => $est,
                    'estoque_minimo' => $ctrl ? (string) $prodEstMin : '—',
                    'custo_fmt' => 'R$ ' . number_format($custo, 2, ',', '.'),
                    'sub_custo_fmt' => $ctrl ? ('R$ ' . number_format($subCusto, 2, ',', '.')) : '—',
                    'lucro_fmt' => $lucroStr,
                    'venda_fmt' => 'R$ ' . number_format($venda, 2, ',', '.'),
                    'sub_venda_fmt' => $ctrl ? ('R$ ' . number_format($subVenda, 2, ',', '.')) : '—',
                    'ativo' => $prodAtivo,
                ];
            }
        } else {
            if (! empty($vars)) {
                $marcasArr = [];
                $custosArr = [];
                $vendasArr = [];
                $ctrlAlgum = false;
                $estSoma = 0;
                $subCustoProd = 0.0;
                $subVendaProd = 0.0;

                foreach ($vars as $v) {
                    $vn = $dec($v->nome ?? '');
                    if ($vn !== '') {
                        $marcasArr[] = $vn;
                    }
                    $vc = ($v->precoCompra !== null && $v->precoCompra !== '')
                        ? round((float) $v->precoCompra, 2)
                        : round((float) ($item->precoCompra ?? 0), 2);
                    $vv = round((float) ($v->precoVenda ?? 0), 2);
                    $custosArr[] = $vc;
                    $vendasArr[] = $vv;

                    $vCtrl = ! isset($v->controla_estoque) || (int) $v->controla_estoque === 1;
                    if ($vCtrl) {
                        $ctrlAlgum = true;
                        $vEst = (int) ($v->estoque ?? 0);
                        $estSoma += $vEst;
                        $vEstPos = max(0, $vEst);
                        $subCustoProd += ($vEstPos * $vc);
                        $subVendaProd += ($vEstPos * $vv);
                    }
                }

                $subCustoProd = round($subCustoProd, 2);
                $subVendaProd = round($subVendaProd, 2);
                if ($ctrlAlgum) {
                    $totalUnidadesEstoque += max(0, $estSoma);
                }
                $totalCustoEstoque += $subCustoProd;
                $totalVendaEstoque += $subVendaProd;

                $cMin = ! empty($custosArr) ? min($custosArr) : 0.0;
                $cMax = ! empty($custosArr) ? max($custosArr) : 0.0;
                $vMin = ! empty($vendasArr) ? min($vendasArr) : 0.0;
                $vMax = ! empty($vendasArr) ? max($vendasArr) : 0.0;
                $lucroStr = (abs($cMax - $cMin) < 0.01 && abs($vMax - $vMin) < 0.01 && $cMin > 0 && $vMin > 0)
                    ? number_format((($vMin / $cMin) - 1) * 100, 2, ',', '.') . '%'
                    : '—';

                $linhasPdf[] = [
                    'codigo' => (int) $item->idProdutos,
                    'codbar' => $dec($item->codDeBarra ?? ''),
                    'descricao' => $descBase,
                    'descricao_detalhada' => $descDet,
                    'categoria' => $catTxt,
                    'marca' => implode(', ', $marcasArr),
                    'unidade' => $unidTxt,
                    'controla_estoque' => $ctrlAlgum,
                    'estoque' => $estSoma,
                    'estoque_minimo' => $ctrlAlgum ? (string) $prodEstMin : '—',
                    'custo_fmt' => $fmtFaixa($custosArr),
                    'sub_custo_fmt' => $ctrlAlgum ? ('R$ ' . number_format($subCustoProd, 2, ',', '.')) : '—',
                    'lucro_fmt' => $lucroStr,
                    'venda_fmt' => $fmtFaixa($vendasArr),
                    'sub_venda_fmt' => $ctrlAlgum ? ('R$ ' . number_format($subVendaProd, 2, ',', '.')) : '—',
                    'ativo' => $prodAtivo,
                ];
            } else {
                $ctrl = ! isset($item->controla_estoque) || (int) $item->controla_estoque === 1;
                $est = $ctrl ? (int) ($item->estoque ?? 0) : 0;
                $estContado = $ctrl ? max(0, $est) : 0;
                $custo = round((float) ($item->precoCompra ?? 0), 2);
                $venda = round((float) ($item->precoVenda ?? 0), 2);
                $subCusto = $ctrl ? round($estContado * $custo, 2) : 0.0;
                $subVenda = $ctrl ? round($estContado * $venda, 2) : 0.0;
                $lucroStr = ($custo > 0 && $venda > 0)
                    ? number_format((($venda / $custo) - 1) * 100, 2, ',', '.') . '%'
                    : '—';

                $totalUnidadesEstoque += $estContado;
                $totalCustoEstoque += $subCusto;
                $totalVendaEstoque += $subVenda;

                $linhasPdf[] = [
                    'codigo' => (int) $item->idProdutos,
                    'codbar' => $dec($item->codDeBarra ?? ''),
                    'descricao' => $descBase,
                    'descricao_detalhada' => $descDet,
                    'categoria' => $catTxt,
                    'marca' => '',
                    'unidade' => $unidTxt,
                    'controla_estoque' => $ctrl,
                    'estoque' => $est,
                    'estoque_minimo' => $ctrl ? (string) $prodEstMin : '—',
                    'custo_fmt' => 'R$ ' . number_format($custo, 2, ',', '.'),
                    'sub_custo_fmt' => $ctrl ? ('R$ ' . number_format($subCusto, 2, ',', '.')) : '—',
                    'lucro_fmt' => $lucroStr,
                    'venda_fmt' => 'R$ ' . number_format($venda, 2, ',', '.'),
                    'sub_venda_fmt' => $ctrl ? ('R$ ' . number_format($subVenda, 2, ',', '.')) : '—',
                    'ativo' => $prodAtivo,
                ];
            }
        }
    }

    $mostrarTotalEstoque = $hasCol('estoque') || $hasCol('subtotal_custo') || $hasCol('subtotal_venda');
    $mostrarTotalCusto = $hasCol('subtotal_custo') || ($hasCol('custo') && $hasCol('estoque'));
    $mostrarTotalVenda = $hasCol('subtotal_venda') || ($hasCol('venda') && $hasCol('estoque'));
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
        &nbsp;&nbsp;|&nbsp;&nbsp;<strong>Status:</strong> <?= htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8') ?>
        &nbsp;&nbsp;|&nbsp;&nbsp;<strong>Estoque:</strong> <?= htmlspecialchars($estoqueLabel, ENT_QUOTES, 'UTF-8') ?>
        &nbsp;&nbsp;|&nbsp;&nbsp;<strong>Ordem:</strong> <?= htmlspecialchars($ordLabel, ENT_QUOTES, 'UTF-8') ?>
        <?php if (! empty($f['marca'])) : ?>
            &nbsp;&nbsp;|&nbsp;&nbsp;<strong>Marca:</strong> "<?= htmlspecialchars($dec($f['marca']), ENT_QUOTES, 'UTF-8') ?>"
        <?php endif; ?>
        <?php if (! empty($f['pesquisa'])) : ?>
            &nbsp;&nbsp;|&nbsp;&nbsp;<strong>Busca:</strong> "<?= htmlspecialchars($dec($f['pesquisa']), ENT_QUOTES, 'UTF-8') ?>"
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php if (empty($linhasPdf)) : ?>
    <div class="empty-msg">Nenhum produto encontrado para os filtros selecionados.</div>
<?php else : ?>
    <table class="pdf-table">
        <thead>
            <tr>
                <?php if ($hasCol('codigo')) : ?><th style="width: 46px;">Cód.</th><?php endif; ?>
                <?php if ($hasCol('codbar')) : ?><th style="width: 90px;">Cód. Barras</th><?php endif; ?>
                <th class="left">Descrição</th>
                <?php if ($hasCol('categoria')) : ?><th class="left" style="width: 86px;">Categoria</th><?php endif; ?>
                <?php if ($hasCol('marca')) : ?><th class="left" style="width: 92px;">Marca</th><?php endif; ?>
                <?php if ($hasCol('unidade')) : ?><th style="width: 48px;">Un.</th><?php endif; ?>
                <?php if ($hasCol('estoque')) : ?><th style="width: 58px;">Estoque</th><?php endif; ?>
                <?php if ($hasCol('estoque_minimo')) : ?><th style="width: 54px;">Mín.</th><?php endif; ?>
                <?php if ($hasCol('custo')) : ?><th class="right" style="width: 78px;">Custo</th><?php endif; ?>
                <?php if ($hasCol('subtotal_custo')) : ?><th class="right" style="width: 84px;">Subt. Custo</th><?php endif; ?>
                <?php if ($hasCol('lucro')) : ?><th style="width: 62px;">Lucro</th><?php endif; ?>
                <?php if ($hasCol('venda')) : ?><th class="right" style="width: 78px;">Venda</th><?php endif; ?>
                <?php if ($hasCol('subtotal_venda')) : ?><th class="right" style="width: 84px;">Subt. Venda</th><?php endif; ?>
                <?php if ($hasCol('status')) : ?><th style="width: 58px;">Status</th><?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($linhasPdf as $linha) : ?>
                <tr>
                    <?php if ($hasCol('codigo')) : ?>
                        <td>#<?= $linha['codigo'] ?></td>
                    <?php endif; ?>
                    <?php if ($hasCol('codbar')) : ?>
                        <td><?= htmlspecialchars($linha['codbar'] !== '' ? $linha['codbar'] : '—', ENT_QUOTES, 'UTF-8') ?></td>
                    <?php endif; ?>
                    <td class="left">
                        <strong><?= htmlspecialchars($linha['descricao'], ENT_QUOTES, 'UTF-8') ?></strong>
                        <?php if ($hasCol('descricao_detalhada') && $linha['descricao_detalhada'] !== '') : ?>
                            <div class="desc-sub"><?= nl2br(htmlspecialchars($linha['descricao_detalhada'], ENT_QUOTES, 'UTF-8')) ?></div>
                        <?php endif; ?>
                    </td>
                    <?php if ($hasCol('categoria')) : ?>
                        <td class="left"><?= htmlspecialchars($linha['categoria'] !== '' ? $linha['categoria'] : '—', ENT_QUOTES, 'UTF-8') ?></td>
                    <?php endif; ?>
                    <?php if ($hasCol('marca')) : ?>
                        <td class="left"><?= htmlspecialchars($linha['marca'] !== '' ? $linha['marca'] : '—', ENT_QUOTES, 'UTF-8') ?></td>
                    <?php endif; ?>
                    <?php if ($hasCol('unidade')) : ?>
                        <td><?= htmlspecialchars($linha['unidade'] !== '' ? $linha['unidade'] : '—', ENT_QUOTES, 'UTF-8') ?></td>
                    <?php endif; ?>
                    <?php if ($hasCol('estoque')) : ?>
                        <td class="qtd-cell"><?= $linha['controla_estoque'] ? $linha['estoque'] : '&infin;' ?></td>
                    <?php endif; ?>
                    <?php if ($hasCol('estoque_minimo')) : ?>
                        <td><?= htmlspecialchars($linha['estoque_minimo'], ENT_QUOTES, 'UTF-8') ?></td>
                    <?php endif; ?>
                    <?php if ($hasCol('custo')) : ?>
                        <td class="right money-cell"><?= htmlspecialchars($linha['custo_fmt'], ENT_QUOTES, 'UTF-8') ?></td>
                    <?php endif; ?>
                    <?php if ($hasCol('subtotal_custo')) : ?>
                        <td class="right money-cell"><?= htmlspecialchars($linha['sub_custo_fmt'], ENT_QUOTES, 'UTF-8') ?></td>
                    <?php endif; ?>
                    <?php if ($hasCol('lucro')) : ?>
                        <td><?= htmlspecialchars($linha['lucro_fmt'], ENT_QUOTES, 'UTF-8') ?></td>
                    <?php endif; ?>
                    <?php if ($hasCol('venda')) : ?>
                        <td class="right money-cell"><?= htmlspecialchars($linha['venda_fmt'], ENT_QUOTES, 'UTF-8') ?></td>
                    <?php endif; ?>
                    <?php if ($hasCol('subtotal_venda')) : ?>
                        <td class="right money-cell"><?= htmlspecialchars($linha['sub_venda_fmt'], ENT_QUOTES, 'UTF-8') ?></td>
                    <?php endif; ?>
                    <?php if ($hasCol('status')) : ?>
                        <td class="<?= $linha['ativo'] ? 'status-ativo' : 'status-inativo' ?>"><?= $linha['ativo'] ? 'Ativo' : 'Inativo' ?></td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <?php if ($exibirTotais) : ?>
        <table class="resumo-footer">
            <tr>
                <td>
                    Total de Produtos: <?= $totalProdutos ?>
                    <?php if (count($linhasPdf) !== $totalProdutos) : ?>
                        (<?= count($linhasPdf) ?> linhas/marcas)
                    <?php endif; ?>
                </td>
                <?php if ($mostrarTotalEstoque) : ?>
                    <td style="text-align: <?= ($mostrarTotalCusto || $mostrarTotalVenda) ? 'center' : 'right' ?>;">
                        Total em Estoque: <?= $totalUnidadesEstoque ?> un.
                    </td>
                <?php endif; ?>
                <?php if ($mostrarTotalCusto) : ?>
                    <td style="text-align: <?= $mostrarTotalVenda ? 'center' : 'right' ?>;">
                        Total Custo (Est.): R$ <?= number_format($totalCustoEstoque, 2, ',', '.') ?>
                    </td>
                <?php endif; ?>
                <?php if ($mostrarTotalVenda) : ?>
                    <td style="text-align: right;">
                        Total Venda (Est.): R$ <?= number_format($totalVendaEstoque, 2, ',', '.') ?>
                    </td>
                <?php endif; ?>
            </tr>
        </table>
    <?php endif; ?>
<?php endif; ?>
</body>
</html>
