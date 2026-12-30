<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Pedido de Compra</title>
    <style>
        body {
            font-family: DejaVu Sans, Arial, Helvetica, sans-serif;
            font-size: 11px;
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
            font-size: 15px;
            color: #2D335B;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }
        .doc-date {
            font-size: 9.5px;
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
            font-size: 10px;
            text-transform: uppercase;
            padding: 7px 8px;
            border: 1px solid #1e293b;
            text-align: center;
        }
        table.pdf-table th.left,
        table.pdf-table td.left {
            text-align: left;
        }
        table.pdf-table td {
            padding: 6px 8px;
            border: 1px solid #cbd5e1;
            text-align: center;
            vertical-align: middle;
            font-size: 11px;
        }
        table.pdf-table tbody tr:nth-child(even) {
            background-color: #f8fafc;
        }
        .qtd-cell {
            font-weight: bold;
            font-size: 12px;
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
            font-size: 10.5px;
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
    $abaAtual = $aba ?? 'prioridades';
    $f = $filtros ?? [];
    $bandeiraLabels = [
        'todos' => 'Todas',
        'alerta' => 'Em Alerta',
        'vermelha' => 'Crítico',
        'amarela' => 'Atenção',
        'azul' => 'OK',
        'verde' => 'Bom',
        'arquivados' => 'Arquivados',
    ];
    $ordemLabels = [
        'prioridade' => 'Prioridade de Mínimo',
        'alfabetica_asc' => 'Alfabética (A-Z)',
        'alfabetica_desc' => 'Alfabética (Z-A)',
        'menor_estoque' => 'Menor Estoque',
        'maior_falta' => 'Maior Falta p/ Mínimo',
    ];
    $catFiltro = trim((string) ($f['categoria'] ?? ''));
    if ($catFiltro === '') {
        $catLabel = 'Todas';
    } elseif ($catFiltro === '__sem_categoria__') {
        $catLabel = 'Sem categoria';
    } else {
        $catLabel = $catFiltro;
    }
    $bandLabel = $bandeiraLabels[$f['bandeira'] ?? 'todos'] ?? 'Todas';
    $ordLabel = $ordemLabels[$f['ordem'] ?? 'prioridade'] ?? 'Prioridade de Mínimo';

    $linhasPdf = [];
    if ($abaAtual === 'pedidos') {
        foreach (($pedidos ?? []) as $ped) {
            $q = (int) ($ped->quantidade ?? 0);
            if ($q > 0) {
                $linhasPdf[] = [
                    'descricao' => (string) $ped->descricao,
                    'quantidade' => $q,
                ];
            }
        }
    } else {
        foreach (($itens ?? []) as $r) {
            $q = (int) ($r->qtd_comprar ?? 0);
            if ($q > 0) {
                $linhasPdf[] = [
                    'descricao' => (string) $r->descricao,
                    'quantidade' => $q,
                ];
            }
        }
    }
?>

<div class="header-box">
    <table class="header-table">
        <tr>
            <td style="width: 58%;">
                <table style="border-collapse:collapse;">
                    <tr>
                        <?php if (! empty($emitente) && ! empty($emitente->url_logo) && function_exists('convertUrlToUploadsPath') && file_exists(convertUrlToUploadsPath($emitente->url_logo))) : ?>
                            <td style="padding-right: 10px;">
                                <img class="logo-img" src="<?= convertUrlToUploadsPath($emitente->url_logo) ?>" alt="<?= htmlspecialchars((string) $emitente->nome) ?>">
                            </td>
                        <?php endif; ?>
                        <td>
                            <div class="empresa-nome">
                                <?= ! empty($emitente->nome) ? htmlspecialchars((string) $emitente->nome) : htmlspecialchars((string) ($app_name ?? 'Map-OS')) ?>
                            </div>
                            <?php if (! empty($emitente)) : ?>
                                <div class="empresa-sub">
                                    <?php if (! empty($emitente->cnpj)) : ?>CNPJ: <?= htmlspecialchars((string) $emitente->cnpj) ?> <?php endif; ?>
                                    <?php if (! empty($emitente->telefone)) : ?> • Tel: <?= htmlspecialchars((string) $emitente->telefone) ?><?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </td>
                    </tr>
                </table>
            </td>
            <td class="doc-title" style="width: 42%;">
                <h1>Pedido de Compra</h1>
                <div class="doc-date">
                    Emitido em <?= date('d/m/Y H:i') ?>
                </div>
            </td>
        </tr>
    </table>
</div>

<div class="filtros-bar">
    <strong>Categoria:</strong> <?= htmlspecialchars($catLabel) ?>
    <?php if ($abaAtual !== 'pedidos') : ?>
        &nbsp;&nbsp;|&nbsp;&nbsp;<strong>Filtro:</strong> <?= htmlspecialchars($bandLabel) ?>
        &nbsp;&nbsp;|&nbsp;&nbsp;<strong>Ordem:</strong> <?= htmlspecialchars($ordLabel) ?>
        <?php if (! empty($f['somente_inativos'])) : ?>
            &nbsp;&nbsp;|&nbsp;&nbsp;<strong>Status:</strong> Somente Inativos
        <?php elseif (! empty($f['inativos'])) : ?>
            &nbsp;&nbsp;|&nbsp;&nbsp;<strong>Inativos:</strong> Incluídos
        <?php endif; ?>
    <?php else :
        $dtIniRaw = trim((string) ($f['data_inicio'] ?? ''));
        $dtFimRaw = trim((string) ($f['data_fim'] ?? ''));
        $dtIniOk = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dtIniRaw) ? date('d/m/Y', strtotime($dtIniRaw)) : '';
        $dtFimOk = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dtFimRaw) ? date('d/m/Y', strtotime($dtFimRaw)) : '';
        if ($dtIniOk !== '' || $dtFimOk !== '') :
            $periodoTxt = ($dtIniOk !== '' && $dtFimOk !== '')
                ? ($dtIniOk . ' a ' . $dtFimOk)
                : ($dtIniOk !== '' ? ('A partir de ' . $dtIniOk) : ('Até ' . $dtFimOk));
            ?>
            &nbsp;&nbsp;|&nbsp;&nbsp;<strong>Período:</strong> <?= htmlspecialchars($periodoTxt) ?>
        <?php endif; ?>
    <?php endif; ?>
    <?php if (! empty($f['pesquisa'])) : ?>
        &nbsp;&nbsp;|&nbsp;&nbsp;<strong>Busca:</strong> "<?= htmlspecialchars((string) $f['pesquisa']) ?>"
    <?php endif; ?>
</div>

<?php if (empty($linhasPdf)) : ?>
    <div class="empty-msg">Nenhum item com quantidade informada para os filtros selecionados.</div>
<?php else : ?>
    <?php $totalUnidades = 0; ?>
    <table class="pdf-table">
        <thead>
            <tr>
                <th class="left">Descrição</th>
                <th style="width: 110px;">Quantidade</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($linhasPdf as $linha) :
                $totalUnidades += $linha['quantidade'];
                $descPdf = html_entity_decode((string) $linha['descricao'], ENT_QUOTES, 'UTF-8');
                ?>
                <tr>
                    <td class="left"><?= htmlspecialchars($descPdf, ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="qtd-cell"><?= $linha['quantidade'] ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <table class="resumo-footer">
        <tr>
            <td style="width: 50%;">Total de Itens: <?= count($linhasPdf) ?></td>
            <td style="width: 50%; text-align: right;">Total de Unidades: <?= $totalUnidades ?></td>
        </tr>
    </table>
<?php endif; ?>
</body>
</html>
