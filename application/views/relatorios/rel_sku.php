<?php
$isDark = in_array((string) ($configuration['app_theme'] ?? ''), ['puredark', 'darkviolet', 'darkorange'], true);
$f = $filtros ?? [];
$rel = $relatorio ?? [];
$per = $rel['periodo'] ?? ['periodo' => '30dias', 'dataInicial' => '', 'dataFinal' => '', 'label' => 'Últimos 30 dias'];
$k = $rel['kpis'] ?? [];
$itens = $rel['itens'] ?? [];
$totalReg = (int) ($rel['total_registros'] ?? 0);

$esc = static fn ($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
$fmtBrl = static fn ($v) => 'R$ ' . number_format((float) $v, 2, ',', '.');
$fmtQtd = static fn ($v) => fmod((float) $v, 1.0) == 0.0 ? number_format((float) $v, 0, ',', '.') : number_format((float) $v, 2, ',', '.');
$fmtData = static fn ($d) => ($d && $d !== '0000-00-00') ? date('d/m/Y', strtotime($d)) : '—';

$periodos = ['hoje' => 'Hoje', '7dias' => '7 dias', '30dias' => '30 dias', '90dias' => '90 dias', 'mes' => 'Este mês', 'todos' => 'Tudo'];
$qBase = array_filter([
    'periodo' => $per['periodo'],
    'dataInicial' => $per['dataInicial'],
    'dataFinal' => $per['dataFinal'],
    'clientes_id' => $f['clientes_id'] ?? '',
    'produto' => $f['produto'] ?? '',
    'origem' => $f['origem'] ?? '',
], static fn ($v) => $v !== '' && $v !== null);
$urlPdf = site_url('relatorios/skuCustom?' . http_build_query($qBase));
$urlXls = site_url('relatorios/skuCustom?' . http_build_query(array_merge($qBase, ['format' => 'xls'])));
?>
<link rel="stylesheet" href="<?= base_url('assets/js/jquery-ui/css/smoothness/jquery-ui-1.9.2.custom.css') ?>" />
<link rel="stylesheet" href="<?= base_url('assets/css/relatorios-erp.css?v=' . (@filemtime(FCPATH . 'assets/css/relatorios-erp.css') ?: '1')) ?>">

<div class="rerp-root<?= $isDark ? ' is-dark' : '' ?>">
    <div class="rerp-header">
        <div class="rerp-title-wrap">
            <span class="rerp-title-icon"><i class="bx bx-barcode"></i></span>
            <div>
                <h5>Relatório SKU</h5>
                <div class="rerp-title-sub">Saídas consolidadas entre Vendas e O.S. · <?= $esc($per['label']) ?></div>
            </div>
        </div>
        <div class="rerp-header-actions">
            <a href="<?= site_url('relatorios') ?>" class="button btn btn-warning"><span class="button__icon"><i class="bx bx-arrow-back"></i></span><span class="button__text2">Central</span></a>
            <a target="_blank" href="<?= $urlXls ?>" class="button btn btn-success"><span class="button__icon"><i class="bx bx-spreadsheet"></i></span><span class="button__text2">Excel</span></a>
            <a target="_blank" href="<?= $urlPdf ?>" class="button btn btn-inverse"><span class="button__icon"><i class="bx bxs-file-pdf"></i></span><span class="button__text2">PDF</span></a>
        </div>
    </div>

    <div class="rerp-card">
        <div class="rerp-pills js-rerp-scroll" style="margin-bottom:12px;">
            <?php foreach ($periodos as $pKey => $pLbl) :
                $qP = array_merge($qBase, ['periodo' => $pKey]);
                unset($qP['dataInicial'], $qP['dataFinal']);
            ?>
                <a href="<?= site_url('relatorios/sku?' . http_build_query($qP)) ?>" class="rerp-pill<?= $per['periodo'] === $pKey ? ' is-active' : '' ?>"><?= $esc($pLbl) ?></a>
            <?php endforeach; ?>
        </div>
        <form action="<?= site_url('relatorios/sku') ?>" method="get" style="margin:0;">
            <input type="hidden" name="periodo" id="relSkuPeriodo" value="<?= $esc($per['periodo']) ?>" />
            <div class="rerp-filter-card-grid">
                <div class="rerp-field"><label for="relSkuDataIni">De</label><input type="date" id="relSkuDataIni" name="dataInicial" value="<?= $esc($f['dataInicial'] ?? '') ?>" /></div>
                <div class="rerp-field"><label for="relSkuDataFim">Até</label><input type="date" id="relSkuDataFim" name="dataFinal" value="<?= $esc($f['dataFinal'] ?? '') ?>" /></div>
                <div class="rerp-field"><label for="skuProd">Produto</label><input id="skuProd" type="text" name="produto_nome" value="<?= $esc($f['produto_nome'] ?? '') ?>" placeholder="Filtrar por produto..." /><input type="hidden" name="produto" id="skuProdId" value="<?= $esc($f['produto'] ?? '') ?>"></div>
                <div class="rerp-field"><label for="cliente">Cliente</label><input id="cliente" type="text" name="cliente" value="<?= $esc($f['cliente'] ?? '') ?>" placeholder="Buscar cliente..." /><input type="hidden" name="clientes_id" id="clientes_id" value="<?= $esc($f['clientes_id'] ?? '') ?>"></div>
                <div class="rerp-field">
                    <label for="relSkuOrigem">Origem</label>
                    <select id="relSkuOrigem" name="origem">
                        <option value="">Todas</option>
                        <option value="venda"<?= ($f['origem'] ?? '') === 'venda' ? ' selected' : '' ?>>Venda</option>
                        <option value="os"<?= ($f['origem'] ?? '') === 'os' ? ' selected' : '' ?>>Ordem de Serviço</option>
                    </select>
                </div>
            </div>
            <div class="rerp-filter-footer">
                <a href="<?= site_url('relatorios/sku') ?>" class="button btn btn-warning"><span class="button__icon"><i class="bx bx-brush-alt"></i></span><span class="button__text2">Limpar</span></a>
                <button type="submit" class="button btn btn-primary"><span class="button__icon"><i class="bx bx-search"></i></span><span class="button__text2">Aplicar</span></button>
            </div>
        </form>
    </div>

    <div class="rerp-kpis">
        <div class="rerp-kpi"><span class="rerp-kpi-lbl">Movimentos</span><span class="rerp-kpi-val is-accent"><?= (int) ($k['total_movimentos'] ?? 0) ?></span><span class="rerp-kpi-sub"><?= (int) ($k['qtd_vendas'] ?? 0) ?> Vendas · <?= (int) ($k['qtd_os'] ?? 0) ?> O.S.</span></div>
        <div class="rerp-kpi"><span class="rerp-kpi-lbl">Unidades</span><span class="rerp-kpi-val"><?= $fmtQtd($k['qtd_unidades'] ?? 0) ?> un.</span><span class="rerp-kpi-sub">Total movimentado</span></div>
        <div class="rerp-kpi"><span class="rerp-kpi-lbl">Valor Total</span><span class="rerp-kpi-val is-pos"><?= $fmtBrl($k['faturamento'] ?? 0) ?></span><span class="rerp-kpi-sub">No período</span></div>
    </div>

    <div class="rerp-card">
        <h6 class="rerp-card-title" style="margin-bottom:10px;"><i class="bx bx-transfer"></i> Auditoria de Saídas (<?= $totalReg ?> registro(s))</h6>
        <?php if ($totalReg > 250) : ?><div class="rerp-limit-note"><i class="bx bx-info-circle"></i> Exibindo os 250 movimentos mais recentes em tela. KPIs e exportação Excel consideram todo o período.</div><?php endif; ?>
        <?php if (empty($itens)) : ?><div class="rerp-empty">Nenhuma saída registrada com os filtros aplicados.</div><?php else : ?>
            <div class="rerp-desktop-view"><div class="rerp-table-wrap"><table class="rerp-table">
                <thead><tr><th>Data</th><th class="tc">Origem</th><th>Documento</th><th>Produto</th><th>Cliente</th><th class="tc">Qtd</th><th class="tr">Unit.</th><th class="tr">Total</th></tr></thead>
                <tbody><?php foreach ($itens as $it) :
                    $docUrl = $it['origem'] === 'venda' ? site_url('vendas/visualizar/' . (int) $it['idRelacionado']) : site_url('os/visualizar/' . (int) $it['idRelacionado']);
                    $docLbl = ($it['origem'] === 'venda' ? 'Venda #' : 'O.S. #') . (int) $it['idRelacionado'];
                ?><tr>
                    <td><?= $fmtData($it['dataOcorrencia']) ?></td>
                    <td class="tc"><span class="rerp-badge <?= $it['origem'] === 'venda' ? 'is-b' : 'is-warn' ?>"><?= $it['origem'] === 'venda' ? 'Venda' : 'O.S.' ?></span></td>
                    <td><a class="rerp-entity-link" href="<?= $docUrl ?>"><?= $esc($docLbl) ?></a></td>
                    <td><a class="rerp-entity-link" href="<?= site_url('produtos/visualizar/' . (int) $it['idProdutos']) ?>"><?= $esc($it['descricao']) ?></a></td>
                    <td><?php if ((int) $it['idClientes'] > 0) : ?><a class="rerp-entity-link" href="<?= site_url('clientes/visualizar/' . (int) $it['idClientes']) ?>"><?= $esc($it['nomeCliente']) ?></a><?php else : ?><?= $esc($it['nomeCliente']) ?><?php endif; ?></td>
                    <td class="tc"><strong><?= $fmtQtd($it['quantidade']) ?></strong></td>
                    <td class="tr"><?= $fmtBrl($it['preco']) ?></td>
                    <td class="tr"><strong><?= $fmtBrl($it['precoTotal']) ?></strong></td>
                </tr><?php endforeach; ?></tbody>
            </table></div></div>
            <div class="rerp-mobile-view"><div class="rerp-mobile-grid"><?php foreach ($itens as $it) :
                $docUrl = $it['origem'] === 'venda' ? site_url('vendas/visualizar/' . (int) $it['idRelacionado']) : site_url('os/visualizar/' . (int) $it['idRelacionado']);
                $docLbl = ($it['origem'] === 'venda' ? 'Venda #' : 'O.S. #') . (int) $it['idRelacionado'];
            ?>
                <div class="rerp-mcard">
                    <div class="rerp-mcard-title"><a class="rerp-entity-link" href="<?= site_url('produtos/visualizar/' . (int) $it['idProdutos']) ?>"><?= $esc($it['descricao']) ?></a><span class="rerp-badge <?= $it['origem'] === 'venda' ? 'is-b' : 'is-warn' ?>"><?= $fmtQtd($it['quantidade']) ?> un.</span></div>
                    <div class="rerp-mcard-row"><span>Documento</span><strong><a class="rerp-entity-link" href="<?= $docUrl ?>"><?= $esc($docLbl) ?></a></strong></div>
                    <div class="rerp-mcard-row"><span>Cliente</span><strong><?= $esc($it['nomeCliente']) ?></strong></div>
                    <div class="rerp-mcard-row"><span>Data / Total</span><strong><?= $fmtData($it['dataOcorrencia']) ?> · <?= $fmtBrl($it['precoTotal']) ?></strong></div>
                </div>
            <?php endforeach; ?></div></div>
        <?php endif; ?>
    </div>
</div>
<script src="<?= base_url('assets/js/jquery-ui/js/jquery-ui-1.9.2.custom.js') ?>"></script>
<script>
$(document).ready(function () {
    function bindAc(inputSel, hiddenSel, url) {
        var sel = $(hiddenSel).val() ? ($(inputSel).val() || '').trim() : '';
        $(inputSel).autocomplete({
            source: url, minLength: 2,
            select: function (e, ui) { $(hiddenSel).val(ui.item.id || ''); sel = (ui.item.value || ui.item.label || '').trim(); }
        }).on('input', function () { if ($(this).val().trim() !== sel) $(hiddenSel).val(''); });
    }
    bindAc('#cliente', '#clientes_id', <?= json_encode(site_url('os/autoCompleteCliente')) ?>);
    bindAc('#skuProd', '#skuProdId', <?= json_encode(site_url('os/autoCompleteProduto')) ?>);
    $('#relSkuDataIni, #relSkuDataFim').on('change', function () { if ($('#relSkuDataIni').val() || $('#relSkuDataFim').val()) $('#relSkuPeriodo').val('personalizado'); });
});
</script>
